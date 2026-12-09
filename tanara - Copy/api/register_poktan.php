<?php
// POST /api/register_poktan.php  (tanpa token, karena pendaftar belum punya akun)
// body: nama_ketua, nama_poktan, no_hp, username, password, komoditas_utama (opsional)   (JSON atau form)
// Pengajuan diverifikasi oleh Ketua Gapoktan (halaman gapoktan/verifikasi.php).
// Pengajuan yang DITOLAK boleh dikirim ulang dengan username + password yang sama (pengajuan ulang/koreksi).
require __DIR__ . '/_api.php';
api_post_only();

$in = api_input();
$ketua = trim((string)($in['nama_ketua'] ?? ''));
$poktan = trim((string)($in['nama_poktan'] ?? ''));
$komoditas = trim((string)($in['komoditas_utama'] ?? ''));
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');
$digits = preg_replace('/\D/', '', (string)($in['no_hp'] ?? ''));
$digits = preg_replace('/^(62|0)/', '', $digits);              // 0812... / 62812... -> 812...

$err = [];
if (mb_strlen($ketua) < 3 || mb_strlen($ketua) > 100) $err['nama_ketua'] = 'Isi nama lengkap (3-100 karakter).';
if (mb_strlen($poktan) < 3 || mb_strlen($poktan) > 100) $err['nama_poktan'] = 'Isi nama poktan (3-100 karakter).';
if (mb_strlen($komoditas) > 120) $err['komoditas_utama'] = 'Maksimal 120 karakter.';
if (strlen($digits) < 9 || strlen($digits) > 12) $err['no_hp'] = 'Nomor WhatsApp tidak valid.';
if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) $err['username'] = '4-30 karakter: huruf, angka, titik, garis bawah.';
if (strlen($password) < 8) $err['password'] = 'Minimal 8 karakter.';
if ($err) json_out(['error' => 'Data belum valid.', 'fields' => $err], 422);

// Maksimal 30 pengajuan baru per jam untuk seluruh sistem (cegah pendaftaran palsu)
if ((int)val('SELECT COUNT(*) FROM poktan WHERE status="menunggu" AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)') >= 30)
    json_out(['error' => 'Terlalu banyak pendaftaran saat ini. Coba lagi nanti.', 'status' => 'penuh'], 429);

// Pengajuan ulang: akun ketua yang ditolak + password cocok
$old = row('SELECT id, password, poktan_id FROM users WHERE username=? AND role="ketua_poktan" AND status="ditolak"', [$username]);
$resub = $old && $old['poktan_id'] && password_verify($password, $old['password']);

if (!$resub && val('SELECT COUNT(*) FROM users WHERE username=?', [$username])) json_out(['error' => 'Username sudah dipakai.', 'fields' => ['username' => 'Sudah dipakai.']], 409);
// Nama poktan yang sudah ditolak boleh dipakai lagi; nama poktan miliknya sendiri saat pengajuan ulang juga boleh
if (val('SELECT COUNT(*) FROM poktan WHERE LOWER(nama)=LOWER(?) AND status<>"ditolak" AND id<>?', [$poktan, $resub ? (int)$old['poktan_id'] : 0]))
    json_out(['error' => 'Nama poktan sudah terdaftar.', 'fields' => ['nama_poktan' => 'Sudah terdaftar.']], 409);

$hp = '+62 ' . substr($digits, 0, 3) . '-' . substr($digits, 3, 4) . '-' . substr($digits, 7);
$kom = $komoditas !== '' ? $komoditas : null;
$pdo = db();
try {
    $pdo->beginTransaction();
    if ($resub) {
        q('UPDATE poktan SET nama=?, komoditas_utama=?, status="menunggu", created_at=NOW(), ditinjau_at=NULL, catatan_verifikasi=NULL WHERE id=? AND status="ditolak"', [$poktan, $kom, (int)$old['poktan_id']]);
        q('UPDATE users SET nama=?, no_hp=?, status="menunggu" WHERE id=?', [$ketua, $hp, (int)$old['id']]);
    } else {
        q('INSERT INTO poktan (nama, komoditas_utama, status) VALUES (?, ?, "menunggu")', [$poktan, $kom]);
        $pid = (int)$pdo->lastInsertId();
        q('INSERT INTO users (role, nama, username, password, no_hp, status, poktan_id) VALUES ("ketua_poktan",?,?,?,?, "menunggu", ?)',
          [$ketua, $username, password_hash($password, PASSWORD_DEFAULT), $hp, $pid]);
        q('UPDATE poktan SET ketua_id=? WHERE id=?', [(int)$pdo->lastInsertId(), $pid]);
    }
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() === '23000') json_out(['error' => 'Username sudah dipakai.'], 409);
    json_out(['error' => 'Gagal menyimpan pendaftaran.'], 500);
}
json_out(['ok' => true, 'status' => 'menunggu', 'message' => 'Pendaftaran terkirim. Menunggu verifikasi Gapoktan.'], 201);
