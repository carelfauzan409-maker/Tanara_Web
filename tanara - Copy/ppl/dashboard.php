<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Dashboard PPL', 'ppl/dashboard.php', ['ppl']);
$aktif = (int)val('SELECT COUNT(*) FROM laporan_hama WHERE status="menunggu"');
$selesai = (int)val('SELECT COUNT(*) FROM laporan_hama WHERE status="selesai" AND DATE_FORMAT(ditangani_at,"%Y-%m")=DATE_FORMAT(NOW(),"%Y-%m")');
$lahan = (float)val('SELECT COALESCE(SUM(luas),0) FROM lahan');
$sebaran = rows('SELECT p.nama poktan, l.nama_hama, l.luas_terdampak, l.status FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN poktan p ON p.id=t.poktan_id ORDER BY l.created_at DESC LIMIT 5');
$terdampak = (int)val('SELECT COUNT(DISTINCT t.poktan_id) FROM laporan_hama l JOIN users t ON t.id=l.petani_id WHERE l.status="menunggu"');
$tugas = rows('SELECT l.*, t.nama, t.foto tfoto, p.nama poktan FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN poktan p ON p.id=t.poktan_id WHERE l.status="menunggu" ORDER BY l.created_at DESC LIMIT 4');
$bukti = rows('SELECT nama_hama, foto, created_at FROM laporan_hama WHERE foto IS NOT NULL ORDER BY created_at DESC LIMIT 3');
$total = (int)val('SELECT COUNT(*) FROM laporan_hama');
function bukti_url(string $f): string {
    $f = trim($f);
    if (preg_match('~^(https?://|uploads/)~', $f)) return foto_url($f, 'laporan');
    foreach (['laporan', 'hama'] as $d) if (is_file(ROOT . "/uploads/$d/$f")) return foto_url($f, $d);
    return foto_url($f, 'laporan');
}
?>
<div class="head"><div><h1 style="font-size:26px">Selamat bertugas, Pak <?= e(explode(' ', $u['nama'])[0]) ?></h1><p style="display:flex;gap:6px;align-items:center;margin-top:8px"><span style="color:var(--g)"><?= icon('pin', 15) ?></span> Penyuluh Wilayah Binaan Kec. Adiluwih</p></div></div>
<div class="grid g3" style="margin-bottom:22px">
<div class="card stat" style="background:linear-gradient(90deg,#fff 60%,#fff1f1)"><div><small>Laporan Darurat</small><b style="color:var(--red)"><?= $aktif ?><em style="color:var(--mut)">Kasus Aktif</em></b></div></div>
<div class="card stat"><div><small>Laporan Selesai Bulan Ini</small><b><?= $selesai ?><em>Kasus Terselesaikan</em></b></div></div>
<div class="card stat"><div><small>Total Lahan Pantauan</small><b><?= num($lahan) ?><em style="color:var(--gd);font-weight:600">Hektar</em></b></div></div></div>
<div class="two" style="grid-template-columns:1.7fr 1fr"><div class="grid">
<div class="card"><div style="display:flex;justify-content:space-between;gap:10px"><div><h3 style="font-size:17px;color:var(--gd)">Sebaran Kasus Hama per Poktan</h3><small style="color:var(--mut);display:block;margin-top:4px;max-width:300px">Monitoring sebaran intensitas serangan hama di wilayah binaan Kecamatan Adiluwih</small></div><span class="badge wait" style="height:fit-content">● <?= $terdampak ?> Poktan Terdampak</span></div>
<div class="tw" style="margin-top:16px;border:1px solid var(--line);border-radius:12px"><table class="tbl"><thead><tr><th>Kelompok Tani</th><th>Nama Hama</th><th>Luas Lahan Terdampak</th><th>Status</th></tr></thead><tbody>
<?php foreach ($sebaran as $r): ?><tr><td style="font:600 13px Outfit,Inter,system-ui,sans-serif"><?= e($r['poktan']) ?></td><td><?= e($r['nama_hama']) ?></td><td><b><?= num($r['luas_terdampak']) ?> Ha</b></td><td><span class="badge <?= $r['status'] === 'selesai' ? '' : 'wait' ?>"><?= $r['status'] === 'selesai' ? 'Selesai' : 'Menunggu' ?></span></td></tr><?php endforeach ?></tbody></table></div></div>
<div class="card"><div style="display:flex;justify-content:space-between"><h3 style="font-size:16px;color:var(--gd)">Bukti Foto Gejala Terkini</h3><small style="font-weight:600">Update <?= $bukti ? ago($bukti[0]['created_at']) : '-' ?></small></div>
<div class="thumbs" style="margin-top:14px"><?php foreach ($bukti as $b): ?><figure><img src="<?= e(bukti_url($b['foto'])) ?>" alt=""><figcaption><?= e($b['nama_hama']) ?></figcaption></figure><?php endforeach ?></div></div></div>
<div class="card"><div style="display:flex;justify-content:space-between;gap:8px"><div><h3 style="font-size:17px">Tugas Prioritas Hari Ini</h3><small style="color:var(--mut)">Daftar inspeksi butuh verifikasi PPL</small></div><span class="badge wait" style="height:fit-content"><?= $aktif ?> Menunggu Tindakan</span></div><div style="margin-top:14px">
<?php foreach ($tugas as $t): ?><div class="task"><div class="r"><?= avatar($t['tfoto'], $t['nama'], 34) ?><div><b><?= e($t['nama']) ?></b><small><?= e($t['poktan']) ?></small></div><span class="badge wait">Menunggu</span></div>
<dl><div><dt>Hama:</dt><dd><?= e($t['nama_hama']) ?> (<?= num($t['luas_terdampak']) ?> Ha)</dd></div><div><dt>Waktu:</dt><dd><?= wib($t['created_at']) ?></dd></div></dl><div style="text-align:right"><a class="btn sm" style="padding:10px 18px" href="<?= url('ppl/laporan.php?id=' . $t['id']) ?>">Lihat Daftar <?= icon('arrow', 13) ?></a></div></div><?php endforeach ?></div>
<a href="<?= url('ppl/laporan.php') ?>" style="display:block;text-align:center;color:var(--gd);font-weight:600;margin-top:8px">Lihat Semua <?= $total ?> Laporan Poktan →</a></div></div>
<?php layout_end();
