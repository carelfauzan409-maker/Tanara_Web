<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/password_reset.php';
$role = portal_role();
$portal = portal_nama($role);
if (me()) go(home_of(me()['role']));
$s = otp_sesi($role);
if (!$s) { flash('Sesi verifikasi tidak ditemukan. Silakan masukkan nomor Anda kembali.', 'err'); go('lupa-password.php?role=' . $role); }
$u = $s['user'];
$err = ''; $info = '';
if (is_post()) {
    if (($_POST['aksi'] ?? '') === 'ulang') {
        $err = otp_kirim($u, $role, $s['hp']) ?? '';
        if ($err === '') $info = 'Kode OTP baru telah dikirim.';
    } else {
        $err = otp_periksa($u, $role, preg_replace('/\D/', '', (string)($_POST['otp'] ?? ''))) ?? '';
        if ($err === '') go('reset-password.php?role=' . $role);
    }
}
$sisa = otp_sisa_cooldown((int)$u['id']);
$demo = otp_cfg('otp_mode', 'demo') === 'demo' ? ($_SESSION['otp_demo'] ?? '') : '';
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verifikasi OTP · <?= e($portal) ?> · TANARA</title><?= head_assets() ?></head>
<body class="login">
<div class="l"><div><h1>Membangun Masa Depan Pertanian Cerdas &amp; Berkelanjutan</h1><p>Platform digital terintegrasi untuk pemantauan komoditas, perlindungan tanaman, dan pemberdayaan kelompok tani secara presisi.</p></div></div>
<div class="r"><form method="post" autocomplete="off" class="wide" id="otpf"><?= csrf_field() ?>
<img class="logo" src="<?= url('assets/img/logo-full.png') ?>" alt="TANARA">
<?= reset_stepper(2) ?>
<h2>Masukkan Kode OTP</h2><p class="sub">Kode verifikasi 6-digit telah dikirim ke nomor <b><?= e(hp_tampil($s['hp'])) ?></b></p>
<?php if ($demo): ?><div class="flash demo"><b>Mode demo:</b> kode OTP Anda <b class="kd"><?= e($demo) ?></b><br><small>Aktifkan WhatsApp sungguhan di config.php (otp_mode = fonnte).</small></div><?php endif ?>
<?php if ($info): ?><div class="flash"><?= e($info) ?></div><?php endif ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif ?>
<label class="lbl">Kode OTP <small>6-Digit Angka</small></label>
<div class="otp" id="otp"><?php for ($i = 0; $i < 6; $i++): ?><input inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Digit <?= $i + 1 ?>" placeholder="-"<?= $i === 0 ? ' autofocus' : '' ?>><?php endfor ?></div>
<input type="hidden" name="otp" id="otpv">
<div class="rs"><span class="tm"><?= icon('clock', 14) ?> <span id="tmt">Kirim ulang kode dalam <b id="tmv" data-s="<?= $sisa ?>"></b></span></span>
<button type="submit" name="aksi" value="ulang" id="rsb" class="lnk" formnovalidate disabled>Kirim Ulang</button></div>
<button class="btn lg" id="vb" name="aksi" value="cek">Verifikasi OTP <?= icon('arrow', 16) ?></button>
<div class="links"><a class="back" href="<?= url('lupa-password.php?role=' . $role) ?>">← Ganti nomor</a><a class="back" href="<?= url('login.php?role=' . $role) ?>">Kembali ke Halaman Login</a></div></form></div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>
