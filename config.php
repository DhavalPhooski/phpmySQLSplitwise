<?php
// ============================================================
//  config.php — Database connection
//  Place this file at the ROOT of your project.
//  Every other PHP file includes this.
// ============================================================

// ✅ Correct — change to this
define('DB_HOST', 'sql100.infinityfree.com');
define('DB_USER', 'if0_41613859');       // default XAMPP username
define('DB_PASS', 'wGyOMVyOltzcd');           // default XAMPP password is blank
define('DB_NAME', 'if0_41613859_splitwise_db');
$pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

// ── Helper: send JSON response and exit ─────────────────────
function respond(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ── Helper: read JSON body sent by fetch() ──────────────────
function body(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

// ── CORS headers (needed when running on localhost) ──────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
