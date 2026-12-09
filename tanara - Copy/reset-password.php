<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/password_reset.php';
$role = portal_role();
$portal = portal_nama($role);
if (me()) go(home_of(me()['role']));

// Halaman ini hanya bisa dibuka setelah verifikasi berhasil di lupa-password.php (sesi + token sah).
$u = reset_user_sah($role);
if (!$u) {
    unset($_SESSION['reset']);
    flash('Sesi reset password tidak valid atau sudah kedaluwarsa. Silakan verifikasi ulang.', 'err');
    go('lupa-password.php?role=' . $role);
}

$err = '';
if (is_post()) {
    $p1 = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['konfirmasi'] ?? '');
    if (strlen($p1) < 8) $err = 'Password baru minimal 8 karakter.';
    elseif (!preg_match('/[A-Za-z]/', $p1) || !preg_match('/\d/', $p1)) $err = 'Password baru harus mengandung huruf dan angka.';
    elseif (strlen($p1) > 72) $err = 'Password baru terlalu panjang (maksimal 72 karakter).';
    elseif (strcasecmp($p1, $u['username']) === 0) $err = 'Password tidak boleh sama dengan username.';
    elseif (!hash_equals($p1, $p2)) $err = 'Konfirmasi password tidak sama dengan password baru.';
    else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            q('UPDATE users SET password=? WHERE id=?', [password_hash($p1, PASSWORD_DEFAULT), $u['id']]);
            q('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
            q('DELETE FROM api_tokens WHERE user_id=?', [$u['id']]); // paksa login ulang di perangkat lain
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $err = 'Gagal menyimpan password baru. Silakan coba lagi.';
        }
        if ($err === '') {
            unset($_SESSION['reset'], $_SESSION['try']);
            session_regenerate_id(true);
            flash('Password berhasil diubah. Silakan masuk dengan password baru Anda.');
            go('login.php?role=' . $role);
        }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Buat Password Baru · <?= e($portal) ?> · TANARA</title><?= head_assets() ?></head>
<body class="login">
<div class="l"><div><h1>Membangun Masa Depan Pertanian Cerdas &amp; Berkelanjutan</h1><p>Platform digital terintegrasi untuk pemantauan komoditas, perlindungan tanaman, dan pemberdayaan kelompok tani secara presisi.</p></div></div>
<div class="r"><form method="post" autocomplete="off" class="wide"><?= csrf_field() ?>
<img class="logo" src="<?= url('assets/img/logo-full.png') ?>" alt="TANARA">
<?= reset_stepper(3) ?>
<h2>Buat Password Baru</h2><p class="sub">Verifikasi berhasil, <?= e($u['nama']) ?>. Buat password baru dalam <?= RESET_TTL_MENIT ?> menit.</p>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif ?>
<label for="pw1">Password Baru</label><div class="inp"><?= icon('lock', 17) ?><input id="pw1" type="password" name="password" placeholder="Minimal 8 karakter, huruf &amp; angka" required autofocus minlength="8" maxlength="72"><button type="button" class="pw" data-pw="pw1" aria-label="Tampilkan"><?= icon('eye', 18) ?></button></div>
<label for="pw2">Konfirmasi Password Baru</label><div class="inp"><?= icon('lock', 17) ?><input id="pw2" type="password" name="konfirmasi" placeholder="Ulangi password baru" required minlength="8" maxlength="72"><button type="button" class="pw" data-pw="pw2" aria-label="Tampilkan"><?= icon('eye', 18) ?></button></div>
<button class="btn lg">Simpan Password Baru <?= icon('arrow', 16) ?></button>
<div class="links"><a class="back" href="<?= url('login.php?role=' . $role) ?>">← Kembali ke Login</a></div></form></div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>
