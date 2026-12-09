<?php
require __DIR__ . '/inc/bootstrap.php';
$role = in_array($_GET['role'] ?? '', ['admin', 'ppl', 'gapoktan'], true) ? $_GET['role'] : 'admin';
$T = ['admin' => ['Admin Portal', 'Masuk menggunakan Username Dan Password Yang Diberikan Oleh Tim Pengembang'],
      'ppl' => ['PPL Portal', 'Masuk menggunakan Username Dan Password Yang Diberikan Admin'],
      'gapoktan' => ['Gapoktan Portal', 'Masuk menggunakan Username Dan Password Yang Diberikan Admin']][$role];
$err = '';
if (me()) go(home_of(me()['role']));
if (is_post()) {
    $_SESSION['try'] = ($_SESSION['try'] ?? 0) + 1;
    $u = row('SELECT * FROM users WHERE username=? AND role=?', [trim($_POST['username'] ?? ''), $role]);
    if ($_SESSION['try'] > 8) $err = 'Terlalu banyak percobaan. Tutup browser lalu coba lagi.';
    elseif (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) $err = 'Username atau password salah.';
    elseif ($u['status'] !== 'aktif') $err = 'Akun Anda nonaktif. Hubungi admin.';
    else { session_regenerate_id(true); $_SESSION['uid'] = $u['id']; unset($_SESSION['try']); go(home_of($role)); }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($T[0]) ?> · TANARA</title><?= head_assets() ?></head>
<body class="login">
<div class="l"><div><h1>Membangun Masa Depan Pertanian Cerdas &amp; Berkelanjutan</h1><p>Platform digital terintegrasi untuk pemantauan komoditas, perlindungan tanaman, dan pemberdayaan kelompok tani secara presisi.</p></div></div>
<div class="r"><form method="post" autocomplete="off"><?= csrf_field() ?>
<img class="logo" src="<?= url('assets/img/logo-full.png') ?>" alt="TANARA">
<h2><?= e($T[0]) ?></h2><p class="sub"><?= e($T[1]) ?></p>
<?php if ($f = flash()): ?><div class="flash <?= $f[1] === 'err' ? 'err' : '' ?>"><?= e($f[0]) ?></div><?php endif ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif ?>
<label for="u">Username</label><div class="inp"><?= icon('user', 17) ?><input id="u" name="username" placeholder="Masukkan username" required autofocus value="<?= e($_POST['username'] ?? '') ?>"></div>
<label for="pw">Password</label><div class="inp"><?= icon('lock', 17) ?><input id="pw" type="password" name="password" placeholder="••••••••••••" required><button type="button" class="pw" data-pw="pw" aria-label="Tampilkan"><?= icon('eye', 18) ?></button></div>
<button class="btn lg">Masuk ke Dashboard <?= icon('arrow', 16) ?></button>
<div class="links"><a class="back" href="<?= url('index.php') ?>">← Kembali ke Beranda</a><a class="lupa" href="<?= url('lupa-password.php?role=' . $role) ?>">Lupa Password</a></div></form></div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>

