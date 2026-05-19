<?php
require __DIR__ . '/config.php';

apiCors();
startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['status' => 'error', 'message' => 'POST required'], 405);
}

$body = readJsonBody();
$username = trim((string) ($body['username'] ?? $body['account'] ?? ''));
$password = (string) ($body['password'] ?? '');
$country = trim((string) ($body['country'] ?? ''));
$inviteCode = trim((string) ($body['invite_code'] ?? ''));

if ($username === '' || strlen($username) < 3) {
    jsonResponse(['status' => 'error', 'message' => 'Username must be at least 3 characters.'], 400);
}
if (strlen($password) < 6) {
    jsonResponse(['status' => 'error', 'message' => 'Password must be at least 6 characters.'], 400);
}
if ($country === '') {
    jsonResponse(['status' => 'error', 'message' => 'Please select your country.'], 400);
}

try {
    $db = getDb();

    $check = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $check->execute([$username]);
    if ($check->fetch()) {
        jsonResponse(['status' => 'error', 'message' => 'Username already taken.'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $db->prepare(
        'INSERT INTO users (username, password_hash, country, invite_code) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([$username, $hash, $country, $inviteCode ?: null]);
    $userId = (int) $db->lastInsertId();

    seedDefaultBalances($db, $userId);

    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;

    jsonResponse([
        'status' => 'success',
        'message' => 'Registration successful',
        'user' => [
            'id' => $userId,
            'username' => $username,
        ],
    ], 201);
} catch (Throwable $e) {
    jsonResponse(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()], 500);
}
