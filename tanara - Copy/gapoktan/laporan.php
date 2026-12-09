<?php
// Laporan hama untuk Gapoktan: hanya melihat. Respons teknis tetap dari PPL (ppl/laporan.php).
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Laporan Hama', 'gapoktan/laporan.php', ['gapoktan']);

$tabs = ['semua' => 'Semua Laporan', 'selesai' => 'Selesai Ditangani', 'menunggu' => 'Menunggu Ditangani'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'semua';
$qs = trim($_GET['q'] ?? '');
$per = 10; $pg = page_no();

$conds = [];
$par = [];
if ($tab !== 'semua') {
    $conds[] = 'l.status=:s';
    $par['s'] = $tab;
}
if ($qs !== '') {
    $conds[] = '(t.nama LIKE :q OR l.nama_hama LIKE :q OR p.nama LIKE :q OR lh.nama_lahan LIKE :q OR l.lahan_teks LIKE :q)';
    $par['q'] = "%$qs%";
}
$w = $conds ? implode(' AND ', $conds) : '1=1';

$cnt = (int)val("SELECT COUNT(*) FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN poktan p ON p.id=t.poktan_id LEFT JOIN lahan lh ON lh.id=l.lahan_id WHERE $w", $par);
$list = rows("SELECT l.*, t.nama, t.foto tfoto, p.nama poktan, lh.nama_lahan
  FROM laporan_hama l
  JOIN users t ON t.id=l.petani_id
  LEFT JOIN poktan p ON p.id=t.poktan_id
  LEFT JOIN lahan lh ON lh.id=l.lahan_id
  WHERE $w ORDER BY l.created_at DESC LIMIT $per OFFSET " . ($pg - 1) * $per, $par);

$st = row('SELECT
  COUNT(*) total,
  SUM(CASE WHEN status="menunggu" THEN 1 ELSE 0 END) wait_cnt,
  SUM(CASE WHEN status="selesai" THEN 1 ELSE 0 END) done_cnt,
  SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) week_cnt,
  COALESCE(SUM(luas_terdampak),0) total_luas
  FROM laporan_hama');
$poktanTerdampak = (int)val('SELECT COUNT(DISTINCT t.poktan_id) FROM laporan_hama l JOIN users t ON t.id=l.petani_id WHERE t.poktan_id IS NOT NULL');

$selfParams = [];
if ($tab !== 'semua') $selfParams['tab'] = $tab;
if ($qs !== '') $selfParams['q'] = $qs;
$qsPager = http_build_query($selfParams);
$pages = max(1, (int)ceil($cnt / $per));
$a = $cnt ? ($pg - 1) * $per + 1 : 0;
$b = min($cnt, $pg * $per);
$pStr = $qsPager ? $qsPager . '&' : '';
?>
<div class="page-heading">
  <h1>Monitoring Laporan Hama</h1>
  <p>Kec. Adiluwih, Kab. Pringsewu - Pemantauan Serangan Organisme Pengganggu Tanaman (OPT)</p>
</div>

<div class="stat-strip stat-strip-4 hm-stats">
  <div class="stat-card hm-card hm-blue">
    <div class="hm-card-top">
      <div><div class="stat-label">Total Laporan Masuk</div><div class="stat-value"><span><?= (int)$st['total'] ?></span><small>Kasus</small></div></div>
      <div class="hm-ic bg-green"><?= icon('file', 18) ?></div>
    </div>
    <div class="stat-note c-green">&#8599; +<?= (int)$st['week_cnt'] ?> minggu ini</div>
  </div>
  <div class="stat-card hm-card hm-dark">
    <div class="hm-card-top">
      <div><div class="stat-label">Menunggu Respons</div><div class="stat-value"><span><?= (int)$st['wait_cnt'] ?></span><small>Kasus</small></div></div>
      <div class="hm-ic bg-red"><?= icon('cal', 18) ?></div>
    </div>
    <div class="stat-note">&#9679; Perlu tindak lanjut PPL segera</div>
  </div>
  <div class="stat-card hm-card hm-green">
    <div class="hm-card-top">
      <div><div class="stat-label">Ditangani / Selesai</div><div class="stat-value"><span class="c-green"><?= (int)$st['done_cnt'] ?></span><small>Kasus</small></div></div>
      <div class="hm-ic bg-green"><?= icon('ccheck', 18) ?></div>
    </div>
  </div>
  <div class="stat-card hm-card hm-green">
    <div class="hm-card-top">
      <div><div class="stat-label">Total Luas Terdampak</div><div class="stat-value"><span class="c-green"><?= num($st['total_luas']) ?></span><small>Hektar</small></div></div>
      <div class="hm-ic bg-green">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
      </div>
    </div>
    <div class="stat-note">Tersebar di <?= $poktanTerdampak ?> poktan binaan</div>
  </div>
</div>

<div class="card-panel table-card">
  <div class="table-toolbar" style="padding-bottom:0">
    <h3 class="hm-list-title">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M20.97 5c0 2.1-1.6 3.8-3.5 4"/><path d="M22 13h-4"/><path d="M17.2 17c2.1.1 3.8 1.9 3.8 4"/></svg>
      <span>Daftar Laporan Serangan Hama &amp; Penyakit</span>
      <span class="tag-new hm-tag">Terbaru</span>
    </h3>
    <div class="hm-toolbar-bar">
      <div class="tabs-ul hm-tabs">
        <?php foreach ($tabs as $k => $l): ?>
        <a class="<?= $k === $tab ? 'on' : '' ?>" href="?tab=<?= $k ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>"><?= e($l) ?></a>
        <?php endforeach ?>
      </div>
      <form method="get" class="toolbar-search-form icon-left" style="padding-bottom:10px">
        <?php if ($tab !== 'semua'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif ?>
        <?= icon('search', 15) ?>
        <input type="text" name="q" value="<?= e($qs) ?>" class="search-input toolbar-search" placeholder="Cari Laporan Hama...">
      </form>
    </div>
  </div>
  <div class="table-responsive">
    <table class="poktan-table verif-table">
      <thead><tr><th>TANGGAL</th><th>NAMA POKTAN</th><th>NAMA HAMA</th><th>LUAS TERDAMPAK</th><th style="text-align:center">STATUS</th><th style="text-align:center">AKSI</th></tr></thead>
      <tbody>
        <?php foreach ($list as $r): $done = $r['status'] === 'selesai'; ?>
        <tr>
          <td class="date-cell"><strong><?= tgl($r['created_at']) ?></strong></td>
          <td class="poktan-name"><?= e($r['poktan'] ?? '-') ?></td>
          <td class="candidate-name"><?= e($r['nama_hama']) ?></td>
          <td><?= num($r['luas_terdampak']) ?> Ha</td>
          <td style="text-align:center"><span class="status-badge hm-badge <?= $done ? 'hm-ok' : 'status-wait' ?>"><?= $done ? 'Selesai' : 'Menunggu' ?></span></td>
          <td style="text-align:center"><a href="?<?= $pStr ?>id=<?= (int)$r['id'] ?>&p=<?= $pg ?>" class="btn-verify btn-detail">Lihat Detail &rsaquo;</a></td>
        </tr>
        <?php endforeach; if (!$list): ?>
        <tr class="empty-row"><td colspan="6">Tidak ada laporan hama.</td></tr>
        <?php endif ?>
      </tbody>
    </table>
  </div>
  <div class="table-pagination-footer">
    <div class="page-info"><?= $cnt ? "Menampilkan <b>$a - $b</b> dari <b>$cnt</b> laporan" : 'Tidak ada laporan' ?></div>
    <?php if ($cnt > 0): ?>
    <div class="pager">
      <a class="<?= $pg <= 1 ? 'dis' : '' ?>" href="?<?= $pStr ?>p=<?= max(1, $pg - 1) ?>">&lsaquo;</a>
      <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a class="<?= $i === $pg ? 'cur' : '' ?>" href="?<?= $pStr ?>p=<?= $i ?>"><?= $i ?></a>
      <?php endfor ?>
      <a class="<?= $pg >= $pages ? 'dis' : '' ?>" href="?<?= $pStr ?>p=<?= min($pages, $pg + 1) ?>">&rsaquo;</a>
    </div>
    <?php endif ?>
  </div>
</div>

<?php if ($r = row('SELECT l.*, t.nama, p.nama poktan,
    lh.nama_lahan, lh.jenis_lahan, lh.luas as lahan_luas, lh.satuan_luas,
    ppl.nama as ppl_nama, ppl.foto as ppl_foto,
    COALESCE(k_tan.nama, (SELECT k.nama FROM lahan x JOIN tanaman t2 ON t2.lahan_id=x.id JOIN komoditas k ON k.id=t2.komoditas_id WHERE x.petani_id=t.id GROUP BY k.id, k.nama ORDER BY SUM(COALESCE(t2.luas_ditanami, x.luas)) DESC LIMIT 1)) komoditas
    FROM laporan_hama l
    JOIN users t ON t.id=l.petani_id
    LEFT JOIN poktan p ON p.id=t.poktan_id
    LEFT JOIN lahan lh ON lh.id=l.lahan_id
    LEFT JOIN tanaman tn ON tn.id=l.tanaman_id
    LEFT JOIN komoditas k_tan ON k_tan.id=tn.komoditas_id
    LEFT JOIN users ppl ON ppl.id=l.ppl_id
    WHERE l.id=?', [(int)($_GET['id'] ?? 0)])):
    $responses = rows('SELECT rl.*, u.nama ppl_nama, u.foto ppl_foto FROM respon_laporan rl LEFT JOIN users u ON u.id=rl.ppl_id WHERE rl.laporan_id=? ORDER BY rl.created_at ASC', [$r['id']]);
    $done = $r['status'] === 'selesai';
    $closeHref = url('gapoktan/laporan.php?' . ($pStr ? $pStr : '') . 'p=' . $pg);

    $fotoLaporan = null;
    if (!empty($r['foto'])) {
        $f = trim((string)$r['foto']);
        if (str_starts_with($f, 'http://') || str_starts_with($f, 'https://') || str_starts_with($f, 'uploads/')) {
            $fotoLaporan = foto_url($f, 'laporan');
        } elseif (is_file(ROOT . '/uploads/hama/' . $f) || is_file(dirname(ROOT) . '/api_tanara/uploads/hama/' . $f)) {
            $fotoLaporan = foto_url($f, 'hama');
        } else {
            $fotoLaporan = foto_url($f, 'laporan');
        }
    }

    $pplNama = $responses ? ($responses[count($responses) - 1]['ppl_nama'] ?: 'PPL Wilayah') : ($r['ppl_nama'] ?: 'PPL Wilayah');
    $pplFotoPath = $responses ? ($responses[count($responses) - 1]['ppl_foto'] ?? null) : ($r['ppl_foto'] ?? null);
    $pplFoto = $pplFotoPath ? foto_url($pplFotoPath, 'avatars') : null;
?>
<div class="drawer-backdrop show" data-close="<?= e($closeHref) ?>"></div>
<aside class="drawer drawer-wide open" id="hamaDrawer" aria-hidden="false">
  <div class="drawer-head">
    <div>
      <h3>Detail Laporan Hama</h3>
      <p class="drawer-sub">Data observasi lapangan kelompok tani</p>
    </div>
    <a href="<?= e($closeHref) ?>" class="drawer-close" aria-label="Tutup">&times;</a>
  </div>
  <div class="drawer-body">
    <div class="hm-photo-sec">
      <div class="hm-photo-cap"><b>Foto Bukti Tanaman / Lapangan</b><span><?= wib($r['created_at']) ?></span></div>
      <?php if ($fotoLaporan): ?>
      <div class="photo-wrap hm-photo-wrap" id="hmPhotoWrap">
        <img src="<?= e($fotoLaporan) ?>" alt="Foto bukti hama" class="photo-img" id="dhFoto" title="Klik untuk memperbesar" onerror="document.getElementById('hmPhotoWrap').style.display='none';document.getElementById('hmPhotoFallback').style.display='block';">
        <button type="button" class="photo-zoom" id="dhZoom" title="Perbesar foto"><?= icon('search', 15) ?></button>
      </div>
      <div class="photo-empty" id="hmPhotoFallback" style="display:none;border-radius:12px">Foto bukti tidak ditemukan di server.</div>
      <div class="hm-photo-note">Diunggah langsung oleh Petani melalui aplikasi mobile SiTani</div>
      <?php else: ?>
      <div class="photo-empty" style="border-radius:12px">Petani tidak melampirkan foto bukti lapangan.</div>
      <?php endif ?>
    </div>

    <h4 class="hm-sec-title">Detail Informasi Laporan</h4>
    <div class="detail-grid info-soft">
      <div><small>Kelompok Tani</small><b><?= e($r['poktan'] ?? '-') ?></b><em>Desa Srikaton</em></div>
      <div><small>Pelapor / Petani</small><b><?= e($r['nama']) ?></b></div>
      <div><small>Luas Terdampak</small><span class="hm-luas-pill"><?= num($r['luas_terdampak']) ?> Ha</span></div>
      <div><small>Nama Hama</small><b><?= e($r['nama_hama']) ?></b></div>
      <div><small>Komoditas</small><b><?= e($r['komoditas'] ?? '-') ?></b></div>
      <?php if (!empty($r['nama_lahan']) || !empty($r['lahan_teks'])): ?>
      <div><small>Lahan</small><b><?= e($r['nama_lahan'] ?: $r['lahan_teks']) ?></b></div>
      <?php endif ?>
    </div>

    <h4 class="hm-sec-title">Keluhan Oleh Petani</h4>
    <p class="hm-keluhan"><?= nl2br(e($r['keluhan'])) ?></p>

    <?php if (!empty($r['catatan_ketua'])): ?>
    <h4 class="hm-sec-title">Catatan / Validasi Ketua Poktan</h4>
    <div class="ketua-note-box"><?= nl2br(e($r['catatan_ketua'])) ?></div>
    <?php endif ?>

    <div class="hm-ppl-card">
      <div class="hm-ppl-head">
        <?php if ($pplFoto): ?>
        <img class="ppl-av" src="<?= e($pplFoto) ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
        <div class="ppl-av" style="display:none"><?= e(initials($pplNama)) ?></div>
        <?php else: ?>
        <div class="ppl-av"><?= e(initials($pplNama)) ?></div>
        <?php endif ?>
        <div>
          <span class="hm-ppl-tag">Tanggapan PPL (Penyuluh)</span>
          <b><?= e($pplNama) ?></b>
          <small>PPL Wilayah Binaan Kec. Adiluwih</small>
        </div>
      </div>
      <div class="hm-ppl-time">
        <?= icon('clock', 13) ?>
        <span><?= $done && !empty($r['ditangani_at']) ? wib($r['ditangani_at']) : ($done ? wib($r['created_at']) : 'Belum ada tanggapan') ?></span>
      </div>
      <div class="hm-ppl-inner">
        <?php if ($responses): ?>
          <?php foreach ($responses as $idx => $resp): ?>
            <?php if ($idx > 0): ?><hr style="border-top:1px dashed var(--line);margin:10px 0"><?php endif ?>
            <p><?= nl2br(e($resp['isi'])) ?></p>
          <?php endforeach ?>
        <?php elseif (!empty($r['respons'])): ?>
          <p><?= nl2br(e($r['respons'])) ?></p>
        <?php else: ?>
          <p style="color:var(--muted)">Laporan ini masih menunggu respons PPL. Perlu tindak lanjut segera.</p>
        <?php endif ?>
      </div>
      <div class="hm-ppl-foot"><?= icon('shield', 14) ?> <span>Laporan diverifikasi oleh Balai Penyuluhan Pertanian (BPP) Adiluwih</span></div>
    </div>
  </div>
  <div class="drawer-foot hm-foot">
    <span class="hm-readonly"><?= icon('lock', 13) ?> Mode Inspeksi Terbuka (Read-Only)</span>
    <a href="<?= e($closeHref) ?>" class="hm-close-btn">Tutup</a>
  </div>
</aside>

<?php if ($fotoLaporan): ?>
<div class="lightbox" id="lightbox" aria-hidden="true">
  <div class="lb-bar">
    <button type="button" id="lbOut" title="Perkecil">&minus;</button>
    <span id="lbPct">100%</span>
    <button type="button" id="lbIn" title="Perbesar">+</button>
    <button type="button" id="lbReset">Reset</button>
    <button type="button" id="lbClose" title="Tutup">&times;</button>
  </div>
  <div class="lb-stage" id="lbStage"><img id="lbImg" src="" alt="Foto bukti diperbesar"></div>
</div>
<?php endif; endif; layout_end();
