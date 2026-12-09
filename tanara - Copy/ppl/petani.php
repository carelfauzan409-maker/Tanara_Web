<?php
require __DIR__ . '/../inc/bootstrap.php';
$active = $active_override ?? 'ppl/petani.php';
$u = layout_start('Data Petani dan Lahan', $active, ['ppl', 'gapoktan']);
$qs = trim($_GET['q'] ?? ''); $per = 10; $pg = page_no();
$w = 'u.role="petani" AND u.status="aktif"' . ($qs !== '' ? ' AND (u.nama LIKE :q OR u.alamat LIKE :q OR p.nama LIKE :q)' : ''); $par = $qs !== '' ? ['q' => "%$qs%"] : [];
$cnt = (int)val("SELECT COUNT(*) FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w", $par);
$list = rows("SELECT u.*, p.nama poktan, (SELECT COALESCE(SUM(luas),0) FROM lahan WHERE petani_id=u.id) luas, (SELECT COUNT(*) FROM lahan WHERE petani_id=u.id) njl,
  (SELECT k.nama FROM lahan l JOIN tanaman t ON t.lahan_id=l.id JOIN komoditas k ON k.id=t.komoditas_id WHERE l.petani_id=u.id GROUP BY k.id, k.nama ORDER BY SUM(COALESCE(t.luas_ditanami, l.luas)) DESC LIMIT 1) utama
  FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w ORDER BY u.id LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$aktif = (int)val('SELECT COUNT(*) FROM users WHERE role="petani" AND status="aktif"'); $tl = (float)val('SELECT COALESCE(SUM(luas),0) FROM lahan');
$self = url(($u['role'] === 'ppl' ? 'ppl' : 'gapoktan') . '/petani.php');
?>
<div class="head"><div><div class="eyebrow" style="font-size:10px">Wilayah Binaan · Penyuluhan Pertanian Lapangan</div><h1 style="font-size:26px">Database Petani &amp; Lahan (Desa Srikaton)</h1><p>Pusat pendataan kepemilikan lahan, komoditas tanaman, dan rekam jejak hama per petani di wilayah kerja Desa Srikaton.</p></div>
<div class="mini"><div class="card"><span class="ico"><?= icon('users', 17) ?></span><div><small>Petani Aktif</small><b><?= $aktif ?> Jiwa</b></div></div><div class="card"><span class="ico"><?= icon('pin', 17) ?></span><div><small>Total Lahan</small><b><?= num($tl) ?> Ha</b></div></div></div></div>
<div class="card" style="margin-bottom:20px;color:#2a3550">ⓘ Anda dapat memantau data seluruh petani, daftar lahan &amp; komoditas tanaman yang ditanam, serta riwayat laporan hama mereka.</div>
<div class="card" style="padding:0"><div style="padding:18px 20px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center"><div><b style="font:600 15px Outfit,Inter,system-ui,sans-serif">Data Petani Terdata</b> <span class="badge" style="background:var(--tint);color:var(--gt)">Hal <?= $pg ?> dari <?= max(1, (int)ceil($cnt / $per)) ?></span></div><?php search_box('Cari petani, alamat, poktan...') ?></div>
<div class="tw"><table class="tbl"><thead><tr><th>Nama Petani</th><th>Alamat (RT/RW)</th><th>Total Lahan</th><th>Komoditas Utama</th><th style="text-align:center">Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><div class="nm"><?= avatar($r['foto'], $r['nama'], 40) ?><div><?= e($r['nama']) ?><br><span class="chip"><?= e($r['poktan'] ?? '-') ?></span></div></div></td><td style="font-weight:500"><?= e($r['alamat']) ?></td><td><b style="font:700 15px Outfit,Inter,system-ui,sans-serif"><?= num($r['luas']) ?></b> <small>Ha</small><small style="display:block;color:var(--mut)">(<?= $r['njl'] ?> Lahan)</small></td><td><?= e($r['utama'] ?? '-') ?></td><td style="text-align:center"><a class="btn sm" href="?id=<?= $r['id'] ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>&p=<?= $pg ?>">Lihat Detail</a></td></tr>
<?php endforeach; if (!$list) echo '<tr><td colspan="5" style="text-align:center;color:var(--mut);padding:30px">Data tidak ditemukan.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, $qs !== '' ? 'q=' . urlencode($qs) : '') ?></div>
<?php if ($pt = row('SELECT u.*, p.nama poktan FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE u.id=? AND u.role="petani"', [(int)($_GET['id'] ?? 0)])):
$lahans = rows('SELECT * FROM lahan WHERE petani_id=? ORDER BY id ASC', [$pt['id']]);
$tanaman_map = [];
if ($lahans) {
    $lh_ids = implode(',', array_map('intval', array_column($lahans, 'id')));
    $t_rows = rows("SELECT t.*, k.nama as komoditas_nama, k.kategori as komoditas_kategori FROM tanaman t JOIN komoditas k ON k.id=t.komoditas_id WHERE t.lahan_id IN ($lh_ids) ORDER BY t.status_tanam ASC, t.id ASC");
    foreach ($t_rows as $tr) {
        $tanaman_map[$tr['lahan_id']][] = $tr;
    }
}
$kms_rows = rows('SELECT DISTINCT k.nama FROM lahan l JOIN tanaman t ON t.lahan_id=l.id JOIN komoditas k ON k.id=t.komoditas_id WHERE l.petani_id=?', [$pt['id']]);
$kms = array_values(array_unique(array_filter(array_column($kms_rows, 'nama'))));
$rw = rows('SELECT l.*, lh.nama_lahan FROM laporan_hama l LEFT JOIN lahan lh ON lh.id=l.lahan_id WHERE l.petani_id=? ORDER BY l.created_at DESC LIMIT 6', [$pt['id']]);
$close = $self . ($qs !== '' ? '?q=' . urlencode($qs) : ''); ?>
<div class="drawer-bg" data-close="<?= $close ?>"><div class="drawer s"><header><b style="font:600 15px Outfit,Inter,system-ui,sans-serif;display:flex;gap:8px;align-items:center;color:var(--gd)"><?= icon('user', 18) ?> Detail Profil Petani</b><span class="badge">Aktif</span><a href="<?= $close ?>"><?= icon('x', 18) ?></a></header>
<section style="background:#f7f9fd">
<div class="card" style="display:flex;gap:14px;align-items:center;margin-bottom:18px"><?= avatar($pt['foto'], $pt['nama'], 64) ?><div><b style="font:700 17px Outfit,Inter,system-ui,sans-serif"><?= e($pt['nama']) ?></b><br><span class="chip"><?= e($pt['poktan'] ?? '-') ?></span><div style="font-size:12px;color:var(--mut);margin-top:6px"><?= icon('pin', 12) ?> <?= e($pt['alamat']) ?></div><?php if ($pt['no_hp']): ?><div style="font-size:12px;color:var(--mut);margin-top:2px"><?= icon('phone', 12) ?> <?= e($pt['no_hp']) ?></div><?php endif ?></div></div>
<div style="font:600 11px Inter;letter-spacing:.05em;color:var(--mut);margin-bottom:8px">RINGKASAN KEPEMILIKAN LAHAN</div>
<div class="grid g2" style="gap:12px;margin-bottom:14px"><div class="card" style="padding:12px"><small style="color:var(--mut)">Total Luas Lahan</small><br><b style="font:700 18px Outfit,Inter,system-ui,sans-serif"><?= num(array_sum(array_column($lahans, 'luas'))) ?></b> Ha</div><div class="card" style="padding:12px"><small style="color:var(--mut)">Jumlah Lahan</small><br><b style="font:700 18px Outfit,Inter,system-ui,sans-serif"><?= count($lahans) ?> Petak</b></div></div>

<div class="box" style="margin-bottom:16px"><b style="font:600 13px Outfit,Inter,system-ui,sans-serif;color:var(--gd)"><?= icon('sprout', 14) ?> Komoditas yang Ditanam</b> <small style="float:right"><?= count($kms) ?> Jenis Komoditas</small><div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:10px"><?php foreach ($kms as $k): ?><span style="background:#fff;padding:3px 10px;border-radius:6px;font-size:12px"><span style="color:var(--g)">●</span> <?= e($k) ?></span><?php endforeach; if (!$kms) echo '<small style="color:var(--mut)">Belum ada data tanaman.</small>' ?></div></div>

<div style="font:600 11px Inter;letter-spacing:.05em;color:var(--mut);margin-bottom:8px">DAFTAR LAHAN &amp; STATUS TANAMAN</div>
<div style="display:flex;flex-direction:column;gap:12px;margin-bottom:20px">
<?php foreach ($lahans as $lh_item): $t_list = $tanaman_map[$lh_item['id']] ?? []; ?>
<div class="card" style="padding:14px;background:#fff;border:1px solid var(--line)">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
    <div>
      <b style="font:600 14px Outfit,Inter,system-ui,sans-serif;color:var(--ink)"><?= e($lh_item['nama_lahan'] ?: 'Lahan #' . $lh_item['id']) ?></b>
      <?php if ($lh_item['jenis_lahan']): ?><span class="badge" style="font-size:11px;margin-left:6px"><?= e($lh_item['jenis_lahan']) ?></span><?php endif ?>
    </div>
    <div style="text-align:right">
      <b style="font:700 14px Outfit,Inter,system-ui,sans-serif;color:var(--g)"><?= num($lh_item['luas']) ?></b> <small><?= e($lh_item['satuan_luas'] ?: 'Ha') ?></small>
    </div>
  </div>
  <?php if ($lh_item['foto_lahan']): ?>
    <div style="margin:8px 0"><img src="<?= e(foto_url($lh_item['foto_lahan'], 'lahan')) ?>" alt="Foto Lahan" style="max-height:100px;border-radius:6px;object-fit:cover"></div>
  <?php endif ?>
  <div style="margin-top:10px;padding-top:10px;border-top:1px dashed var(--line);font-size:12px">
    <small style="color:var(--mut);font-weight:600;display:block;margin-bottom:4px">Tanaman di Petak Ini (<?= count($t_list) ?>):</small>
    <?php if ($t_list): ?>
      <div style="display:flex;flex-direction:column;gap:6px">
      <?php foreach ($t_list as $t): ?>
        <div style="background:#f4f9f4;padding:6px 10px;border-radius:6px;display:flex;justify-content:space-between;align-items:center">
          <div>
            <b>🌱 <?= e($t['komoditas_nama']) ?></b>
            <?php if ($t['luas_ditanami']): ?><span style="color:var(--mut);font-size:11px">(<?= num($t['luas_ditanami']) ?> Ha)</span><?php endif ?>
            <?php if ($t['tanggal_tanam']): ?><small style="display:block;color:var(--mut)">Tanam: <?= tgl($t['tanggal_tanam']) ?></small><?php endif ?>
            <?php if ($t['catatan']): ?><small style="display:block;color:var(--mut);font-style:italic">Catatan: <?= e($t['catatan']) ?></small><?php endif ?>
          </div>
          <span class="badge <?= $t['status_tanam'] === 'aktif' ? 'g' : '' ?>" style="font-size:10px"><?= e(ucfirst($t['status_tanam'])) ?></span>
        </div>
      <?php endforeach ?>
      </div>
    <?php else: ?>
      <small style="color:var(--mut)">Belum ada data tanaman aktif di lahan ini.</small>
    <?php endif ?>
  </div>
</div>
<?php endforeach; if (!$lahans) echo '<p style="color:var(--mut);font-size:13px">Belum ada lahan terdaftar untuk petani ini.</p>' ?>
</div>

<div style="display:flex;justify-content:space-between;margin-bottom:10px"><b style="font:600 14px Outfit,Inter,system-ui,sans-serif">Riwayat Laporan Hama</b><span class="badge" style="background:var(--tint);color:var(--ink)"><?= count($rw) ?> Catatan</span></div>
<?php foreach ($rw as $r): ?><div class="hist"><div><span><?= e($r['nama_hama']) ?></span><small style="margin:0"><?= tgl($r['created_at']) ?></small></div><small><?= e(mb_strimwidth($r['keluhan'], 0, 110, '…')) ?><?php if (!empty($r['nama_lahan'])): ?> <span class="chip" style="font-size:10px"><?= e($r['nama_lahan']) ?></span><?php endif ?></small></div><?php endforeach; if (!$rw) echo '<p style="color:var(--mut)">Belum ada laporan hama.</p>' ?></section></div></div><?php endif; layout_end();
