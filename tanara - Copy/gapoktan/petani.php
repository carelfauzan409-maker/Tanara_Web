<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Data Petani dan Lahan', 'gapoktan/petani.php', ['gapoktan']);
$qs = trim($_GET['q'] ?? ''); $per = 10; $pg = page_no();
$w = 'u.role="petani" AND u.status="aktif"' . ($qs !== '' ? ' AND (u.nama LIKE :q OR u.alamat LIKE :q OR p.nama LIKE :q)' : '');
$par = $qs !== '' ? ['q' => "%$qs%"] : [];
$cnt = (int)val("SELECT COUNT(*) FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w", $par);
$list = rows("SELECT u.*, p.nama poktan,
  (SELECT COALESCE(SUM(luas),0) FROM lahan WHERE petani_id=u.id) luas,
  (SELECT COUNT(*) FROM lahan WHERE petani_id=u.id) njl,
  (SELECT k.nama FROM lahan l JOIN tanaman t ON t.lahan_id=l.id JOIN komoditas k ON k.id=t.komoditas_id WHERE l.petani_id=u.id GROUP BY k.id, k.nama ORDER BY SUM(COALESCE(t.luas_ditanami, l.luas)) DESC LIMIT 1) utama
  FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w ORDER BY u.id LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$aktif = (int)val('SELECT COUNT(*) FROM users WHERE role="petani" AND status="aktif"');
$tl = (float)val('SELECT COALESCE(SUM(luas),0) FROM lahan');
$totalPages = max(1, (int)ceil($cnt / $per));
$self = url('gapoktan/petani.php');
$a = $cnt ? ($pg - 1) * $per + 1 : 0;
$b = min($cnt, $pg * $per);
$qStr = $qs !== '' ? 'q=' . urlencode($qs) . '&' : '';
?>
<div class="pt-page-head">
  <div>
    <h1>Database Petani &amp; Lahan (Desa Srikaton)</h1>
    <p>Pusat pendataan kepemilikan lahan, komoditas panen, dan rekam jejak hama per petani di wilayah kerja Desa Srikaton.</p>
  </div>
  <div class="pt-stats">
    <div class="pt-stat">
      <span class="pt-stat-ic"><?= icon('users', 18) ?></span>
      <div><small>Petani Aktif</small><b><?= $aktif ?> Jiwa</b></div>
    </div>
    <div class="pt-stat">
      <span class="pt-stat-ic">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 3 4 8 5-5 5 15H2L8 3z"/></svg>
      </span>
      <div><small>Total Lahan</small><b><?= num($tl) ?> Ha</b></div>
    </div>
  </div>
</div>

<div class="pt-info">
  <span class="pt-info-ic"><?= icon('info', 18) ?></span>
  <span>Anda disini bisa melihat seluruh petani beserta apapun yang mereka tanam lengkap dengan riwayat laporan hama mereka.</span>
</div>

<div class="card-panel table-card">
  <div class="table-toolbar toolbar-row">
    <div class="pt-tt"><h3>Data Petani Terdata</h3><span class="pt-page-pill">Hal <?= $pg ?> dari <?= $totalPages ?></span></div>
    <form method="get" class="toolbar-search-form icon-left">
      <?= icon('search', 15) ?>
      <input type="text" name="q" value="<?= e($qs) ?>" class="search-input toolbar-search" placeholder="Cari nama petani atau poktan">
    </form>
  </div>
  <div class="table-responsive">
    <table class="poktan-table verif-table">
      <thead><tr><th>NAMA PETANI</th><th>ALAMAT (RT/RW)</th><th>TOTAL LAHAN</th><th>KOMODITAS UTAMA</th><th style="text-align:center">AKSI</th></tr></thead>
      <tbody>
        <?php foreach ($list as $r): $avSrc = !empty($r['foto']) ? foto_url($r['foto'], 'avatars') : null; $ini = e(initials($r['nama'])); ?>
        <tr>
          <td>
            <div class="candidate-cell">
              <?php if ($avSrc): ?>
              <img class="pt-av" src="<?= e($avSrc) ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex'">
              <div class="avatar-initials" style="display:none"><?= $ini ?></div>
              <?php else: ?>
              <div class="avatar-initials"><?= $ini ?></div>
              <?php endif ?>
              <div>
                <div class="candidate-name"><?= e($r['nama']) ?></div>
                <span class="pt-pill"><?= e($r['poktan'] ?? '-') ?></span>
              </div>
            </div>
          </td>
          <td><?= e($r['alamat'] ?: '-') ?></td>
          <td><b class="pt-luas"><?= num($r['luas']) ?></b> <small>Ha</small><span class="pct-note">(<?= (int)$r['njl'] ?> Lahan)</span></td>
          <td><?= e($r['utama'] ?? '-') ?></td>
          <td style="text-align:center"><a href="?id=<?= (int)$r['id'] ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>&p=<?= $pg ?>" class="btn-verify btn-detail">Lihat Detail</a></td>
        </tr>
        <?php endforeach; if (!$list): ?>
        <tr class="empty-row"><td colspan="5">Petani tidak ditemukan.</td></tr>
        <?php endif ?>
      </tbody>
    </table>
  </div>
  <div class="table-pagination-footer">
    <div class="page-info"><?= $cnt ? "Menampilkan <b>$a - $b</b> dari <b>$cnt</b> petani" : 'Tidak ada data' ?></div>
    <?php if ($cnt > 0): ?>
    <div class="pager">
      <a class="<?= $pg <= 1 ? 'dis' : '' ?>" href="?<?= $qStr ?>p=<?= max(1, $pg - 1) ?>">&lsaquo;</a>
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i === 1 || $i === $totalPages || abs($i - $pg) <= 1): ?>
        <a class="<?= $i === $pg ? 'cur' : '' ?>" href="?<?= $qStr ?>p=<?= $i ?>"><?= $i ?></a>
        <?php elseif (abs($i - $pg) === 2): ?>
        <span style="padding:0 4px;color:var(--muted)">&hellip;</span>
        <?php endif ?>
      <?php endfor ?>
      <a class="<?= $pg >= $totalPages ? 'dis' : '' ?>" href="?<?= $qStr ?>p=<?= min($totalPages, $pg + 1) ?>">&rsaquo;</a>
    </div>
    <?php endif ?>
  </div>
</div>

<?php if ($pt = row('SELECT u.*, p.nama poktan FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE u.id=? AND u.role="petani"', [(int)($_GET['id'] ?? 0)])):
    $lahans = rows('SELECT * FROM lahan WHERE petani_id=? ORDER BY id ASC', [$pt['id']]);
    $kms_rows = rows('SELECT DISTINCT k.nama FROM lahan l JOIN tanaman t ON t.lahan_id=l.id JOIN komoditas k ON k.id=t.komoditas_id WHERE l.petani_id=?', [$pt['id']]);
    $kms = array_values(array_unique(array_filter(array_column($kms_rows, 'nama'))));
    $rw = rows('SELECT l.*, lh.nama_lahan FROM laporan_hama l LEFT JOIN lahan lh ON lh.id=l.lahan_id WHERE l.petani_id=? ORDER BY l.created_at DESC LIMIT 6', [$pt['id']]);
    $closeParams = [];
    if ($qs !== '') $closeParams['q'] = $qs;
    if ($pg > 1) $closeParams['p'] = $pg;
    $close = $self . ($closeParams ? '?' . http_build_query($closeParams) : '');
    $ptFoto = !empty($pt['foto']) ? foto_url($pt['foto'], 'avatars') : null;
    $ptIni = e(initials($pt['nama']));
?>
<div class="drawer-backdrop show" data-close="<?= e($close) ?>"></div>
<aside class="drawer drawer-wide open" id="petaniDrawer" aria-hidden="false">
  <div class="drawer-head pt-head">
    <div class="pt-head-t">
      <span class="pt-head-ic">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16c.5-1.5 1.8-2 2-2s1.5.5 2 2"/></svg>
      </span>
      <h3>Detail Profil Petani</h3>
    </div>
    <div class="pt-head-r"><span class="pt-aktif">&#9679; Aktif</span><a href="<?= e($close) ?>" class="drawer-close pt-x" aria-label="Tutup">&times;</a></div>
  </div>
  <div class="drawer-body">
    <div class="pt-prof">
      <?php if ($ptFoto): ?>
      <img class="pt-foto" src="<?= e($ptFoto) ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
      <div class="pt-foto" style="display:none"><?= $ptIni ?></div>
      <?php else: ?>
      <div class="pt-foto"><?= $ptIni ?></div>
      <?php endif ?>
      <div>
        <h4><?= e($pt['nama']) ?></h4>
        <span class="pt-pill"><?= e($pt['poktan'] ?? '-') ?></span>
        <div class="pt-addr"><?= icon('pin', 13) ?> <span><?= e($pt['alamat'] ?: '-') ?></span></div>
      </div>
    </div>

    <h4 class="sec-title">RINGKASAN KEPEMILIKAN LAHAN</h4>
    <div class="pt-two">
      <div><small>Total Luas Lahan</small><b><?= num(array_sum(array_column($lahans, 'luas'))) ?> <em>Ha</em></b></div>
      <div><small>Jumlah Lahan</small><b><?= count($lahans) ?> Petak</b></div>
    </div>

    <div class="pt-komo">
      <div class="pt-komo-h"><b><?= icon('sprout', 15) ?> Daftar Komoditas yang Ditanam</b><span><?= count($kms) ?> Jenis Komoditas</span></div>
      <div class="pt-chips">
        <?php foreach ($kms as $k): ?>
        <span class="pt-chip"><i></i><?= e($k) ?></span>
        <?php endforeach; if (!$kms): ?>
        <span style="font-size:12px;color:var(--muted)">Belum ada data tanaman.</span>
        <?php endif ?>
      </div>
    </div>

    <div class="pt-rh"><h4>Riwayat Laporan Hama</h4><span class="pt-count"><?= count($rw) ?> Catatan</span></div>
    <div class="pt-hama-list">
      <?php foreach ($rw as $r): ?>
      <div class="pt-hama">
        <div class="pt-hama-top">
          <b><?= e($r['nama_hama']) ?></b>
          <span><?= icon('cal', 13) ?> <?= tgl($r['created_at']) ?></span>
        </div>
        <p><?= e(mb_strimwidth($r['keluhan'], 0, 140, '…')) ?></p>
      </div>
      <?php endforeach; if (!$rw): ?>
      <div class="pt-hama pt-empty">Belum ada laporan hama dari petani ini.</div>
      <?php endif ?>
    </div>
  </div>
</aside>
<?php endif; layout_end();
