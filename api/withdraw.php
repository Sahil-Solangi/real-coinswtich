<?php
require __DIR__ . '/config.php';

apiCors();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $userId = requireAuth();
    try {
        $db = getDb();
        $stmt = $db->prepare(
            'SELECT id, amount_inr, bank_name, account_name, status, created_at
             FROM withdraw_orders WHERE user_id = ? ORDER BY id DESC LIMIT 20'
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
$bankName = trim((string) ($body['bank_name'] ?? ''));
$accountName = trim((string) ($body['account_name'] ?? ''));
$accountNumber = trim((string) ($body['account_number'] ?? ''));
$ifsc = trim((string) ($body['ifsc'] ?? ''));

if ($amount <= 0) {
    jsonResponse(['status' => 'error', 'message' => 'Invalid withdrawal amount.'], 400);
}
if ($bankName === '' || $accountName === '' || $accountNumber === '' || $ifsc === '') {
    jsonResponse(['status' => 'error', 'message' => 'All bank details are required.'], 400);
}

try {
    $db = getDb();
    $db->beginTransaction();

    $balStmt = $db->prepare('SELECT inr_balance FROM users WHERE id = ? FOR UPDATE');
    $balStmt->execute([$userId]);
    $balance = (float) $balStmt->fetchColumn();

    if ($amount > $balance) {
        $db->rollBack();
        jsonResponse(['status' => 'error', 'message' => 'Insufficient INR balance.'], 400);
    }

    $upd = $db->prepare('UPDATE users SET inr_balance = inr_balance - ? WHERE id = ?');
    $upd->execute([$amount, $userId]);

    $ins = $db->prepare(
        'INSERT INTO withdraw_orders (user_id, amount_inr, bank_name, account_name, account_number, ifsc, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([$userId, $amount, $bankName, $accountName, $accountNumber, $ifsc, 'pending']);

    $db->commit();

    $inrStmt = $db->prepare('SELECT inr_balance FROM users WHERE id = ?');
    $inrStmt->execute([$userId]);

    jsonResponse([
        'status' => 'success',
        'message' => 'Withdrawal request submitted',
        'inr_balance' => (float) $inrStmt->fetchColumn(),
    ]);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
