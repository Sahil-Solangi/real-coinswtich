<?php
/**
 * CoinSwitch API — shared config
 * Copy config.local.php.example to config.local.php and set your MySQL credentials.
 */

declare(strict_types=1);

$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'coinswitch_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_PORT', '3306');
}

/** Default coins created for every new user */
const DEFAULT_COINS = [
    ['USDT', '#26a17b'],
    ['BTC', '#f7931a'],
    ['ETH', '#627eea'],
    ['DOGE', '#c2a633'],
    ['BNB', '#f3ba2f'],
    ['SOL', '#14f195'],
    ['ADA', '#0033ad'],
    ['XRP', '#23292f'],
    ['BCH', '#8dc351'],
];

function apiCors(): void
{
    $allowed = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:4173',
        'http://127.0.0.1:4173',
    ];

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin && in_array($origin, $allowed, true)) {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
    }

    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Content-Type: application/json; charset=utf-8');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400 * 7,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function requireAuth(): int
{
    startSession();
    if (empty($_SESSION['user_id'])) {
        jsonResponse(['status' => 'error', 'message' => 'Not logged in. Please login first.'], 401);
    }
    return (int) $_SESSION['user_id'];
}

function seedDefaultBalances(PDO $db, int $userId): void
{
    $stmt = $db->prepare(
        'INSERT INTO user_balances (user_id, symbol, available, lockup, freeze, color, fiat_usd)
         VALUES (?, ?, 0, 0, 0, ?, 0)
         ON DUPLICATE KEY UPDATE symbol = symbol'
    );
    foreach (DEFAULT_COINS as [$symbol, $color]) {
        $stmt->execute([$userId, $symbol, $color]);
    }
}

function fetchUserBalances(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        'SELECT symbol, available, lockup, freeze, color, fiat_usd
         FROM user_balances WHERE user_id = ? ORDER BY FIELD(symbol, "USDT","BTC","ETH","DOGE","BNB","SOL","ADA","XRP","BCH"), symbol'
    );
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $balances = [];
    $totalUsdt = 0.0;
    $totalFiat = 0.0;

    foreach ($rows as $row) {
        $available = (float) $row['available'];
        $lockup = (float) $row['lockup'];
        $freeze = (float) $row['freeze'];
        $fiat = (float) $row['fiat_usd'];
        $totalFiat += $fiat;

        if ($row['symbol'] === 'USDT') {
            $totalUsdt += $available + $lockup + $freeze;
        }

        $balances[] = [
            'symbol' => $row['symbol'],
            'available' => $available,
            'lockup' => $lockup,
            'freeze' => $freeze,
            'color' => $row['color'],
            'fiat' => number_format($fiat, 2, '.', ''),
        ];
    }

    return [
        'balances' => $balances,
        'total_usdt' => round($totalUsdt, 2),
        'total_fiat' => number_format($totalFiat, 2, '.', ''),
    ];
}
