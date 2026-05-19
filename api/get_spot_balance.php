<?php
require __DIR__ . '/config.php';

apiCors();

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'GET or POST required'], 405);
}

$userId = requireAuth();

try {
    $db = getDb();
    $data = fetchUserBalances($db, $userId);

    $inrStmt = $db->prepare('SELECT inr_balance FROM users WHERE id = ?');
    $inrStmt->execute([$userId]);
    $inr = (float) ($inrStmt->fetchColumn() ?: 0);

    jsonResponse([
        'status' => 'success',
        'balances' => $data['balances'],
        'total_usdt' => $data['total_usdt'],
        'total_fiat' => $data['total_fiat'],
        'inr_balance' => $inr,
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
