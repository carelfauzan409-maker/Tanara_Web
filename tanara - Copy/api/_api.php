<?php
// Fungsi bersama untuk semua endpoint API (SiTani)
define('NO_SESSION', true);
require __DIR__ . '/../inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Membaca input dari JSON body ATAU form biasa
function api_input(): array {
    $raw = file_get_contents('php://input');
    $j = json_decode($raw ?: '', true);
    return is_array($j) ? $j : $_POST;
}

function api_post_only(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Gunakan metode POST.'], 405);
}

// Membaca "Authorization: Bearer <token>", mengembalikan data user atau menjawab 401
function api_user(array $roles = ['petani', 'ketua_poktan']): array {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) { foreach (getallheaders() as $k => $v) if (strtolower($k) === 'authorization') $h = $v; }
    if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($h), $m)) json_out(['error' => 'Token tidak ada atau tidak valid.'], 401);
    $u = row('SELECT u.* FROM api_tokens t JOIN users u ON u.id=t.user_id
              WHERE t.token_hash=? AND t.expires_at>NOW() AND u.status="aktif"', [hash('sha256', $m[1])]);
    if (!$u || !in_array($u['role'], $roles, true)) json_out(['error' => 'Sesi berakhir, silakan login ulang.'], 401);
    return $u;
}
