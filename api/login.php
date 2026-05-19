<?php
require __DIR__ . '/config.php';

apiCors();
startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'POST required'], 405);
}

$body = readJsonBody();
$username = trim((string) ($body['username'] ?? $_POST['username'] ?? ''));
$password = (string) ($body['password'] ?? $_POST['password'] ?? '');

if ($username === '' || $password === '') {
    jsonResponse(['status' => 'error', 'message' => 'Username and password are required.'], 400);
}

try {
    $db = getDb();
    $stmt = $db->prepare('SELECT id, username, password_hash, inr_balance, credit_score, vip_level FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['status' => 'error', 'message' => 'Invalid username or password.'], 401);
    }

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];

    jsonResponse([
        'status' => 'success',
        'message' => 'Login successful',
        'user' => [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'inr_balance' => (float) $user['inr_balance'],
            'credit_score' => (int) $user['credit_score'],
            'vip_level' => $user['vip_level'],
        ],
    ]);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
