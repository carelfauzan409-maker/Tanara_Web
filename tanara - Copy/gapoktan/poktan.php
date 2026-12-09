<?php
require __DIR__ . '/../inc/bootstrap.php';
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    redir(url('gapoktan/detail-poktan.php?id=' . (int)$_GET['id']));
}
$u = layout_start('Monitoring Poktan', 'gapoktan/poktan.php', ['gapoktan']);

$s = row('SELECT COUNT(*) n, COALESCE(SUM(jumlah_anggota),0) a, COALESCE(SUM(luas_lahan),0) l FROM poktan WHERE status="aktif"');
$qs = trim($_GET['q'] ?? ''); $per = 8; $pg = page_no();
$w = 'p.status="aktif"' . ($qs !== '' ? ' AND (p.nama LIKE :q OR k.nama LIKE :q OR p.tahun_berdiri LIKE :q)' : '');
$par = $qs !== '' ? ['q' => "%$qs%"] : [];
$cnt = (int)val("SELECT COUNT(*) FROM poktan p LEFT JOIN users k ON k.id=p.ketua_id WHERE $w", $par);
$list = rows("SELECT p.*, k.nama ketua FROM poktan p LEFT JOIN users k ON k.id=p.ketua_id WHERE $w ORDER BY p.id LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$pages = max(1, (int)ceil($cnt / $per));
$a = $cnt ? ($pg - 1) * $per + 1 : 0;
$b = min($cnt, $pg * $per);
$qStr = $qs !== '' ? 'q=' . urlencode($qs) . '&' : '';
?>
<div class="stat-strip stat-strip-4">
  <div class="stat-card">
    <div><div class="stat-label">TOTAL KELOMPOK</div><div class="stat-value"><span><?= (int)$s['n'] ?></span><small class="c-green">Poktan Aktif</small></div></div>
    <div class="stat-icon bg-green"><?= icon('users', 20) ?></div>
  </div>
  <div class="stat-card">
    <div><div class="stat-label">TOTAL ANGGOTA</div><div class="stat-value"><span><?= num($s['a'], 0) ?></span><small>Petani</small></div></div>
    <div class="stat-icon bg-green"><?= icon('ucheck', 20) ?></div>
  </div>
  <div class="stat-card">
    <div><div class="stat-label">LUAS TOTAL GARAPAN</div><div class="stat-value"><span><?= num($s['l']) ?></span><small>Hektar</small></div></div>
    <div class="stat-icon bg-green">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 3 4 8 5-5 5 15H2L8 3z"/></svg>
    </div>
  </div>
  <div class="stat-card">
    <div><div class="stat-label">CAKUPAN WILAYAH</div><div class="stat-value"><span>1</span><small>Desa Srikaton</small></div></div>
    <div class="stat-icon bg-green">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
    </div>
  </div>
</div>

<div class="card-panel table-card">
  <div class="table-toolbar toolbar-row">
    <div>
      <h3>Monitoring Data Poktan</h3>
      <p>Total Kelompok Tani Terdaftar di Desa Srikaton, Kec. Adiluwih</p>
    </div>
    <form method="get" class="toolbar-search-form icon-left">
      <?= icon('search', 15) ?>
      <input type="text" name="q" value="<?= e($qs) ?>" class="search-input toolbar-search" placeholder="Cari nama poktan">
    </form>
  </div>
  <div class="table-responsive">
    <table class="poktan-table verif-table mon-table">
      <thead><tr><th>Nama Kelompok Tani</th><th>Nama Ketua</th><th style="text-align:center">Total Anggota</th><th style="text-align:center">Luas Lahan</th><th style="text-align:center">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($list as $r): ?>
        <tr>
          <td class="candidate-name"><?= e($r['nama']) ?></td>
          <td class="poktan-name"><?= e($r['ketua'] ?? '-') ?></td>
          <td style="text-align:center"><?= (int)$r['jumlah_anggota'] ?> <small>Orang</small></td>
          <td style="text-align:center"><span class="luas-hl"><?= num($r['luas_lahan']) ?></span> <small>Ha</small></td>
          <td style="text-align:center"><a href="<?= url('gapoktan/detail-poktan.php?id=' . (int)$r['id']) ?>" class="btn-verify btn-detail">Lihat Detail</a></td>
        </tr>
        <?php endforeach; if (!$list): ?>
        <tr class="empty-row"><td colspan="5">Poktan tidak ditemukan.</td></tr>
        <?php endif ?>
      </tbody>
    </table>
  </div>
  <div class="table-pagination-footer">
    <div class="page-info"><?= $cnt ? "Menampilkan <b>$a - $b</b> dari <b>$cnt</b> kelompok tani" : 'Tidak ada data' ?></div>
    <?php if ($cnt > 0): ?>
    <div class="pager">
      <a class="<?= $pg <= 1 ? 'dis' : '' ?>" href="?<?= $qStr ?>p=<?= max(1, $pg - 1) ?>">&lsaquo;</a>
      <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a class="<?= $i === $pg ? 'cur' : '' ?>" href="?<?= $qStr ?>p=<?= $i ?>"><?= $i ?></a>
      <?php endfor ?>
      <a class="<?= $pg >= $pages ? 'dis' : '' ?>" href="?<?= $qStr ?>p=<?= min($pages, $pg + 1) ?>">&rsaquo;</a>
    </div>
    <?php endif ?>
  </div>
</div>
<?php layout_end();
