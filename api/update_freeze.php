<?php
require __DIR__ . '/config.php';

apiCors();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'POST required'], 405);
}

$userId = requireAuth();
$body = readJsonBody();

$symbol = strtoupper(trim((string) ($body['symbol'] ?? '')));
$action = strtolower(trim((string) ($body['action'] ?? '')));
$amount = (float) ($body['amount'] ?? 0);

if ($symbol === '' || !in_array($action, ['freeze', 'unfreeze'], true)) {
    jsonResponse(['status' => 'error', 'message' => 'Invalid symbol or action (freeze/unfreeze).'], 400);
}
if ($amount <= 0) {
    jsonResponse(['status' => 'error', 'message' => 'Amount must be greater than 0.'], 400);
}

try {
    $db = getDb();
    $db->beginTransaction();

    $stmt = $db->prepare(
        'SELECT available, freeze FROM user_balances WHERE user_id = ? AND symbol = ? FOR UPDATE'
    );
    $stmt->execute([$userId, $symbol]);
    $row = $stmt->fetch();

    if (!$row) {
        $db->rollBack();
        jsonResponse(['status' => 'error', 'message' => 'Coin not found.'], 404);
    }

    $available = (float) $row['available'];
    $freeze = (float) $row['freeze'];

    if ($action === 'freeze') {
        if ($amount > $available) {
            $db->rollBack();
            jsonResponse(['status' => 'error', 'message' => 'Insufficient available balance.'], 400);
        }
        $available -= $amount;
        $freeze += $amount;
    } else {
        if ($amount > $freeze) {
            $db->rollBack();
            jsonResponse(['status' => 'error', 'message' => 'Insufficient frozen balance.'], 400);
        }
        $available += $amount;
        $freeze -= $amount;
    }

    $upd = $db->prepare(
        'UPDATE user_balances SET available = ?, freeze = ? WHERE user_id = ? AND symbol = ?'
    );
    $upd->execute([$available, $freeze, $userId, $symbol]);
    $db->commit();

    $data = fetchUserBalances($db, $userId);
    jsonResponse([
        'status' => 'success',
        'message' => ucfirst($action) . ' successful',
        'balances' => $data['balances'],
        'total_usdt' => $data['total_usdt'],
        'total_fiat' => $data['total_fiat'],
    ]);
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
