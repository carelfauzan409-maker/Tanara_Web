<?php
require __DIR__ . '/inc/bootstrap.php';
$kel = (int)val('SELECT COUNT(*) FROM poktan WHERE status="aktif"');
$ang = (int)val('SELECT COALESCE(SUM(jumlah_anggota),0) FROM poktan WHERE status="aktif"');
$luas = (float)val('SELECT COALESCE(SUM(luas),0) FROM lahan');
$top = rows('SELECT k.nama, SUM(COALESCE(t.luas_ditanami, l.luas)) luas FROM tanaman t JOIN komoditas k ON k.id=t.komoditas_id JOIN lahan l ON l.id=t.lahan_id GROUP BY k.id, k.nama ORDER BY luas DESC LIMIT 3');
$poktans = rows('SELECT nama FROM poktan WHERE status="aktif" ORDER BY id LIMIT 8');
$g = row('SELECT * FROM users WHERE role="gapoktan" AND status="aktif" ORDER BY id LIMIT 1');
$col = ['#4caf50', '#d97706', '#b91c1c'];
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>TANARA · Portal Resmi Pertanian Desa Srikaton</title><?= head_assets() ?></head><body class="pub">
<div class="pubtop"><img src="<?= url('assets/img/logo.png') ?>" alt="TANARA"><div><b>TANARA</b><span class="badge">DESA SRIKATON</span><small>Portal Resmi Pertanian Desa Srikaton</small></div></div>
<section class="hero"><div class="wrap" style="padding:0;max-width:none"><span class="pill">✔ KECAMATAN ADILUWIH • SISTEM INFORMASI PERTANIAN TERPADU</span>
<h1>Informasi Pertanian Desa Srikaton</h1><p>Transparansi data kelompok tani, luasan lahan pertanian, serta distribusi komoditas unggulan terintegrasi Kecamatan Adiluwih.</p>
<div class="meta"><span>● Sinkronisasi Data Real-Time <?= date('Y') ?></span><span>• Wilayah BPP Adiluwih Wilker Srikaton</span></div></div></section>
<div class="wrap">
<div class="card access"><span class="ico"><?= icon('user', 20) ?></span><div><h3>Akses Terotentikasi TANARA <span class="badge g">Role Based</span></h3><small>Pilih tingkatan wewenang pengguna untuk mengelola data agrikultur dan inventaris panen.</small></div>
<div class="dd"><button class="btn" type="button"><?= icon('lock', 16) ?> Masuk Sistem Portal <?= icon('down', 16) ?></button><div><small class="t">PILIH PORTAL AUTENTIKASI</small>
<a href="<?= url('login.php?role=admin') ?>"><span class="ico"><?= icon('shield', 17) ?></span><span><b>Login Admin</b><span class="badge">Command</span><small>Super Admin Tanara command center</small></span></a>
<a href="<?= url('login.php?role=gapoktan') ?>"><span class="ico"><?= icon('users', 17) ?></span><span><b>Login Gapoktan</b><span class="badge">Ketua &amp; Pengurus</span><small>Ketua Gapoktan &amp; Pengurus Poktan</small></span></a>
<a href="<?= url('login.php?role=ppl') ?>"><span class="ico"><?= icon('check', 17) ?></span><span><b>Login PPL</b><span class="badge">Penyuluh</span><small>Penyuluh Pertanian Lapangan BPP</small></span></a></div></div></div>
<div class="grid g3">
<div class="card big"><div class="stat"><small>Struktur Kelompok</small><span class="ico"><?= icon('users', 20) ?></span></div><b><?= $kel ?><span>Kelompok Tani</span></b><p>Tersebar aktif di seluruh dusun Desa Srikaton</p><small>✔ 100% Berbadan Hukum Aktif</small></div>
<div class="card big"><div class="stat"><small>Keanggotaan</small><span class="ico"><?= icon('user', 20) ?></span></div><b><?= num($ang, 0) ?><span>Petani Aktif</span></b><p>Anggota terdaftar resmi dan terverifikasi</p><small>✔ e-KPB &amp; SIMLUHTAN Terdata</small></div>
<div class="card big"><div class="stat"><small>Luas Hamparan</small><span class="ico"><?= icon('pin', 20) ?></span></div><b><?= num($luas) ?><span>Hektar Lahan</span></b><p>Total luas hamparan sawah dan tegalan produktif</p><small>● Irigasi Teknis &amp; Tadah Hujan</small></div></div>
<div class="two"><div class="card"><div class="tag">Profil Kelembagaan</div><h2>Informasi Gapoktan</h2><small style="color:var(--mut)">Gabungan Kelompok Tani Sri Makmur Desa Srikaton</small>
<?php if ($g): ?><div class="ketua"><?= $g['foto'] ? '<img src="' . e(foto_url($g['foto'], 'avatars')) . '" alt="">' : avatar(null, $g['nama'], 80) ?><div><b><?= e($g['nama']) ?></b> <span class="badge g">Periode 2023 - 2028</span><div style="color:var(--gd);font-size:13px;margin-top:4px">Ketua Gapoktan Desa Srikaton</div><p>Mendedikasikan tata kelola pertanian berbasis gotong royong dan kemitraan berkelanjutan bersama penyuluh teknis PPL Adiluwih.</p></div></div><?php endif ?>
<h3 style="font-size:15px;margin:0 0 6px">Deskripsi Koordinasi</h3><p style="line-height:1.6;color:#2a3550;margin:0 0 20px">Gapoktan Desa Srikaton menaungi <?= $kel ?> kelompok tani aktif dalam koordinasi pengelolaan pupuk bersubsidi, penyuluhan berkala bersama PPL dinas pertanian, serta pengawalan produktivitas komoditas pangan utama demi ketahanan pangan lokal.</p>
<h3 style="font-size:13px;margin:0 0 10px"><?= $kel ?> Kelompok Tani Terdaftar</h3><div class="poktans"><?php foreach ($poktans as $p): ?><span><?= e(preg_replace('/^Poktan /', '', $p['nama'])) ?></span><?php endforeach ?></div></div>
<div class="card"><div class="tag">Statistik Komoditas</div><h2>Distribusi Komoditas</h2><small style="color:var(--mut)">Proporsi Luas Tanam Komoditas Unggulan</small>
<div class="box" style="margin:20px 0 14px;display:flex;justify-content:space-between;align-items:center"><div><small style="font:700 10px Inter;color:var(--mut)">TOTAL LUAS HAMPARAN</small><div style="font:600 16px Outfit,Inter,system-ui,sans-serif"><?= num($luas) ?> Hektar Lahan</div></div><span class="badge">100% Terdata</span></div>
<div class="bar"><?php foreach ($top as $i => $t): ?><i style="width:<?= $luas ? round($t['luas'] / $luas * 100) : 0 ?>%;background:<?= $col[$i] ?>"></i><?php endforeach ?></div>
<?php foreach ($top as $i => $t): $pc = $luas ? round($t['luas'] / $luas * 100) : 0; ?><div class="kom"><div><span><span style="color:<?= $col[$i] ?>">●</span> <?= e($t['nama']) ?></span><b style="color:<?= $i ? 'var(--ink)' : 'var(--g)' ?>"><?= num($t['luas']) ?> Ha</b></div><div style="font:700 11px Inter;justify-content:flex-end"><?= $pc ?>%</div><div class="b"><i style="width:<?= $pc ?>%;background:<?= $col[$i] ?>"></i></div></div><?php endforeach ?></div></div></div>
<div class="foot">© <?= date('Y') ?> Sistem Pertanian Tanara - Desa Srikaton, Kec. Adiluwih. Didukung oleh Dinas Ketahanan Pangan &amp; Tanaman Pangan.</div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>
