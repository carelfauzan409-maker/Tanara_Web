<?php
// POST /api/laporan.php  -> petani mengirim laporan hama (multipart/form-data atau JSON tanpa foto)
// GET  /api/laporan.php  -> riwayat laporan milik petani (?page=1) atau satu laporan (?id=5)
require __DIR__ . '/_api.php';
$u = api_user();

function format_laporan(array $r): array {
    return [
        'id' => (int)$r['id'],
        'petani_id' => (int)$r['petani_id'],
        'lahan_id' => $r['lahan_id'] !== null ? (int)$r['lahan_id'] : null,
        'tanaman_id' => $r['tanaman_id'] !== null ? (int)$r['tanaman_id'] : null,
        'lahan_teks' => $r['lahan_teks'] ?? null,
        'nama_hama' => $r['nama_hama'],
        'keluhan' => $r['keluhan'],
        'luas_terdampak' => (float)$r['luas_terdampak'],
        'foto_url' => foto_url($r['foto'], 'laporan'),
        'status' => $r['status'],                 // "menunggu" atau "selesai"
        'respons' => $r['respons'],               // ringkasan balasan terakhir dari PPL
        'catatan_ketua' => $r['catatan_ketua'] ?? null,
        'dikirim_at' => $r['created_at'],
        'ditangani_at' => $r['ditangani_at'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $r = row('SELECT * FROM laporan_hama WHERE id=? AND petani_id=?', [(int)$_GET['id'], $u['id']]);
        if (!$r) json_out(['error' => 'Laporan tidak ditemukan.'], 404);
        $res_list = rows('SELECT r.id, r.ppl_id, u.nama as ppl_nama, r.isi, r.created_at FROM respon_laporan r LEFT JOIN users u ON u.id=r.ppl_id WHERE r.laporan_id=? ORDER BY r.created_at ASC', [$r['id']]);
        $data = format_laporan($r);
        $data['riwayat_respon'] = $res_list;
        json_out(['data' => $data]);
    }
    $per = 20; $page = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)val('SELECT COUNT(*) FROM laporan_hama WHERE petani_id=?', [$u['id']]);
    $rows = rows('SELECT * FROM laporan_hama WHERE petani_id=? ORDER BY created_at DESC LIMIT ' . $per . ' OFFSET ' . ($page - 1) * $per, [$u['id']]);
    json_out(['data' => array_map('format_laporan', $rows), 'page' => $page, 'total' => $total, 'per_page' => $per]);
}

api_post_only();
$in = $_POST ?: api_input();
$hama = trim((string)($in['nama_hama'] ?? ''));
$keluhan = trim((string)($in['keluhan'] ?? ''));
$luas = $in['luas_terdampak'] ?? '';
$lahan_id = !empty($in['lahan_id']) && is_numeric($in['lahan_id']) ? (int)$in['lahan_id'] : null;
$tanaman_id = !empty($in['tanaman_id']) && is_numeric($in['tanaman_id']) ? (int)$in['tanaman_id'] : null;
$lahan_teks = trim((string)($in['lahan_teks'] ?? '')) ?: null;
$catatan_ketua = trim((string)($in['catatan_ketua'] ?? '')) ?: null;

$err = [];
if ($hama === '' || mb_strlen($hama) > 100) $err['nama_hama'] = 'Wajib diisi, maksimal 100 karakter.';
if ($keluhan === '' || mb_strlen($keluhan) > 2000) $err['keluhan'] = 'Wajib diisi, maksimal 2000 karakter.';
if (!is_numeric($luas) || $luas < 0 || $luas > 999) $err['luas_terdampak'] = 'Isi luas dalam hektar (0 - 999).';
if ($err) json_out(['error' => 'Data belum valid.', 'fields' => $err], 422);

// Batasi 20 laporan per hari per akun agar tidak dibanjiri
if ((int)val('SELECT COUNT(*) FROM laporan_hama WHERE petani_id=? AND created_at>=CURDATE()', [$u['id']]) >= 20)
    json_out(['error' => 'Batas 20 laporan per hari telah tercapai.'], 429);

// Foto opsional. Jika dikirim tetapi tidak valid, laporan ditolak.
$foto = null;
if (!empty($_FILES['foto']['name'])) {
    $foto = upload_image($_FILES['foto'], 'laporan', 5);
    if (!$foto) json_out(['error' => 'Foto harus JPG/PNG dan maksimal 5 MB.', 'fields' => ['foto' => 'Tidak valid.']], 422);
}

q('INSERT INTO laporan_hama (petani_id,lahan_id,tanaman_id,lahan_teks,catatan_ketua,nama_hama,keluhan,luas_terdampak,foto,status) VALUES (?,?,?,?,?,?,?,?,?, "menunggu")',
  [$u['id'], $lahan_id, $tanaman_id, $lahan_teks, $catatan_ketua, $hama, $keluhan, round((float)$luas, 2), $foto]);
$r = row('SELECT * FROM laporan_hama WHERE id=?', [db()->lastInsertId()]);
json_out(['ok' => true, 'message' => 'Laporan terkirim ke PPL.', 'data' => format_laporan($r)], 201);
