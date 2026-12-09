<?php
// GET  /api/notifikasi.php               -> daftar notifikasi (?unread=1 hanya yang belum dibaca, ?page=1)
// POST /api/notifikasi.php {"id":5}      -> tandai satu notifikasi sudah dibaca
// POST /api/notifikasi.php {"semua":true}-> tandai semuanya sudah dibaca
require __DIR__ . '/_api.php';
$u = api_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = api_input();
    if (!empty($in['semua'])) q('UPDATE notifikasi SET dibaca=1 WHERE user_id=?', [$u['id']]);
    elseif (isset($in['id'])) q('UPDATE notifikasi SET dibaca=1 WHERE id=? AND user_id=?', [(int)$in['id'], $u['id']]);
    else json_out(['error' => 'Kirim "id" atau "semua": true.'], 422);
    json_out(['ok' => true, 'belum_dibaca' => (int)val('SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca=0', [$u['id']])]);
}

$per = 20; $page = max(1, (int)($_GET['page'] ?? 1));
$w = 'user_id=?' . (!empty($_GET['unread']) ? ' AND dibaca=0' : '');
$total = (int)val("SELECT COUNT(*) FROM notifikasi WHERE $w", [$u['id']]);
$rows = rows("SELECT id, judul, isi, laporan_id, dibaca, created_at FROM notifikasi WHERE $w ORDER BY created_at DESC, id DESC LIMIT $per OFFSET " . ($page - 1) * $per, [$u['id']]);
foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['laporan_id'] = $r['laporan_id'] ? (int)$r['laporan_id'] : null; $r['dibaca'] = (bool)$r['dibaca']; }
json_out([
    'data' => $rows, 'page' => $page, 'total' => $total, 'per_page' => $per,
    'belum_dibaca' => (int)val('SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca=0', [$u['id']]),  // untuk lencana angka di aplikasi
]);
