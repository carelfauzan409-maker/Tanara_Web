<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/password_reset.php';
$role = portal_role();
$portal = portal_nama($role);
if (me()) go(home_of(me()['role']));
$err = '';
if (is_post()) {
    $hp = hp_normal((string)($_POST['no_hp'] ?? ''));
    if (str_starts_with($hp, '62') === false || strlen($hp) < 10 || strlen($hp) > 15) {
        $err = 'Nomor telepon tidak valid. Contoh format: 812xxxxxxxx.';
    } elseif (reset_terkunci('hp' . $hp)) {
        $err = 'Terlalu banyak percobaan gagal. Silakan coba lagi dalam ' . RESET_JENDELA_MENIT . ' menit.';
    } else {
        $u = otp_cari_user($role, $hp);
        if (!$u) {
            reset_catat_gagal('hp' . $hp);
            usleep(400000);
            $err = 'Nomor tidak terdaftar di data akun TANARA untuk portal ini.';
        } elseif ($u['status'] !== 'aktif') {
            $err = 'Akun Anda nonaktif. Hubungi admin.';
        } else {
            $err = otp_kirim($u, $role, $hp) ?? '';
            if ($err === '') go('verifikasi-otp.php?role=' . $role);
            if (str_contains($err, 'tunggu')) go('verifikasi-otp.php?role=' . $role); // OTP masih aktif -> lanjut ke langkah 2
        }
    }
}
$f = flash();
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lupa Password · <?= e($portal) ?> · TANARA</title><?= head_assets() ?></head>
<body class="login">
<div class="l"><div><h1>Membangun Masa Depan Pertanian Cerdas &amp; Berkelanjutan</h1><p>Platform digital terintegrasi untuk pemantauan komoditas, perlindungan tanaman, dan pemberdayaan kelompok tani secara presisi.</p></div></div>
<div class="r"><form method="post" autocomplete="off" class="wide"><?= csrf_field() ?>
<img class="logo" src="<?= url('assets/img/logo-full.png') ?>" alt="TANARA">
<?= reset_stepper(1) ?>
<h2>Lupa Kata Sandi?</h2><p class="sub">Masukkan nomor telepon atau WhatsApp terdaftar Anda untuk menerima 6-digit kode verifikasi OTP.</p>
<?php if ($f): ?><div class="flash <?= $f[1] === 'err' ? 'err' : '' ?>"><?= e($f[0]) ?></div><?php endif ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif ?>
<label class="lbl" for="hp">Nomor Telepon / WhatsApp <small>Format: 812xxxxxxxx</small></label>
<div class="inp ph" id="phbox"><span class="cc"><i class="flag"></i>+62</span><input id="hp" name="no_hp" type="tel" inputmode="numeric" placeholder="812-3456-7890" required autofocus maxlength="25" value="<?= e($_POST['no_hp'] ?? '') ?>"><span class="ok"><?= icon('ccheck', 20) ?></span></div>
<p class="hint"><?= icon('shield', 14) ?> Pastikan nomor aktif dan terdaftar di data akun TANARA.</p>
<button class="btn lg">Kirim Kode OTP <?= icon('arrow', 16) ?></button>
<div class="links"><a class="back" href="<?= url('login.php?role=' . $role) ?>">← Kembali ke Halaman Login</a></div></form></div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>
