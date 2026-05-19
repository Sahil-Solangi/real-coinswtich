<?php
require __DIR__ . '/config.php';

apiCors();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['status' => 'error', 'message' => 'GET required'], 405);
}

$userId = requireAuth();

try {
    $db = getDb();
    $stmt = $db->prepare(
        'SELECT id, username, country, inr_balance, credit_score, vip_level, created_at FROM users WHERE id = ?'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['status' => 'error', 'message' => 'User not found'], 404);
    }

    $balData = fetchUserBalances($db, $userId);
    $frozenTotal = 0.0;
    foreach ($balData['balances'] as $b) {
        $frozenTotal += (float) $b['freeze'];
    }

    jsonResponse([
        'status' => 'success',
        'user' => [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'country' => $user['country'],
            'inr_balance' => (float) $user['inr_balance'],
            'credit_score' => (int) $user['credit_score'],
            'vip_level' => $user['vip_level'],
            'frozen_total' => $frozenTotal,
            'total_usdt' => $balData['total_usdt'],
            'total_fiat' => $balData['total_fiat'],
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => $e->getMessage()], 500);
}
