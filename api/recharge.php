<?php
require __DIR__ . '/config.php';

apiCors();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $userId = requireAuth();
    try {
        $db = getDb();
        $stmt = $db->prepare(
            'SELECT id, amount_inr, payment_method, status, created_at
             FROM recharge_orders WHERE user_id = ? ORDER BY id DESC LIMIT 20'
        );
        $stmt->execute([$userId]);
        $inrStmt = $db->prepare('SELECT inr_balance FROM users WHERE id = ?');
        $inrStmt->execute([$userId]);
        jsonResponse([
            'status' => 'success',
            'inr_balance' => (float) $inrStmt->fetchColumn(),
            'orders' => $stmt->fetchAll(),
        ]);
    } catch (Throwable $e) {
        jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'GET or POST required'], 405);
}

$userId = requireAuth();
$body = readJsonBody();
$amount = (float) ($body['amount'] ?? 0);
$method = trim((string) ($body['payment_method'] ?? 'Bank Card'));

if ($amount <= 0) {
    jsonResponse(['status' => 'error', 'message' => 'Invalid recharge amount.'], 400);
}

try {
    $db = getDb();
    $db->beginTransaction();

    $ins = $db->prepare(
        'INSERT INTO recharge_orders (user_id, amount_inr, payment_method, status) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$userId, $amount, $method, 'completed']);

    $upd = $db->prepare('UPDATE users SET inr_balance = inr_balance + ? WHERE id = ?');
    $upd->execute([$amount, $userId]);

    $db->commit();

    $inrStmt = $db->prepare('SELECT inr_balance FROM users WHERE id = ?');
    $inrStmt->execute([$userId]);

    jsonResponse([
        'status' => 'success',
        'message' => 'Recharge submitted successfully',
        'inr_balance' => (float) $inrStmt->fetchColumn(),
    ]);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
