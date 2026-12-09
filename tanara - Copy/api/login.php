<?php
// POST /api/login.php   body: {"username":"...","password":"..."}  (JSON atau form)
require __DIR__ . '/_api.php';
api_post_only();

$in = api_input();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');
if ($username === '' || $password === '') json_out(['error' => 'Username dan password wajib diisi.'], 422);

$u = row('SELECT * FROM users WHERE username=? AND role IN ("petani","ketua_poktan")', [$username]);
if (!$u || !password_verify($password, $u['password'])) {
    usleep(500000); // memperlambat tebak-tebakan password
    json_out(['error' => 'Username atau password salah.'], 401);
}
if ($u['status'] === 'menunggu') json_out(['error' => 'Akun menunggu verifikasi Gapoktan.', 'status' => 'menunggu'], 403);
if ($u['status'] === 'ditolak') {
    $why = $u['poktan_id'] ? trim((string)val('SELECT catatan_verifikasi FROM poktan WHERE id=?', [$u['poktan_id']])) : '';
    json_out(['error' => 'Pengajuan akun ditolak.' . ($why !== '' ? ' Alasan: ' . $why : '') . ' Silakan daftar ulang setelah data diperbaiki.', 'status' => 'ditolak', 'alasan' => $why !== '' ? $why : null], 403);
}
if ($u['status'] !== 'aktif')    json_out(['error' => 'Akun nonaktif. Hubungi admin.', 'status' => 'nonaktif'], 403);

// Buat token acak. Yang disimpan di database hanya hash-nya.
$token = bin2hex(random_bytes(32));
$exp = date('Y-m-d H:i:s', strtotime('+30 days'));
q('DELETE FROM api_tokens WHERE user_id=? AND expires_at<NOW()', [$u['id']]);
q('INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?,?,?)', [$u['id'], hash('sha256', $token), $exp]);

json_out([
    'token' => $token,
    'expires_at' => $exp,
    'user' => ['id' => (int)$u['id'], 'nama' => $u['nama'], 'role' => $u['role'], 'poktan_id' => $u['poktan_id'] ? (int)$u['poktan_id'] : null],
]);
