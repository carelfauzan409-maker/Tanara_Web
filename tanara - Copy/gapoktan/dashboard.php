<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Dashboard', 'gapoktan/dashboard.php', ['gapoktan']);
$s = row('SELECT
  (SELECT COUNT(*) FROM poktan WHERE status="aktif") poktan,
  (SELECT COALESCE(SUM(jumlah_anggota),0) FROM poktan WHERE status="aktif") anggota,
  (SELECT COALESCE(SUM(luas),0) FROM lahan) lahan,
  (SELECT COUNT(*) FROM laporan_hama) hama_total,
  (SELECT COUNT(*) FROM laporan_hama WHERE status="menunggu") hama_wait');

$per = 4; $pg = page_no();
$antCnt = (int)val('SELECT COUNT(*) FROM poktan p JOIN users k ON k.id=p.ketua_id WHERE p.status="menunggu"');
$ant = rows('SELECT p.id, p.nama poktan, p.created_at, k.nama ketua, k.no_hp
  FROM poktan p JOIN users k ON k.id=p.ketua_id
  WHERE p.status="menunggu" ORDER BY p.created_at DESC, p.id DESC LIMIT ' . $per . ' OFFSET ' . ($pg - 1) * $per);
$antPages = max(1, (int)ceil($antCnt / $per));
$antStart = $antCnt ? ($pg - 1) * $per + 1 : 0;
$antEnd = min($antCnt, $pg * $per);

$lap = rows('SELECT l.id, l.nama_hama, l.luas_terdampak, l.status, l.created_at, t.nama, p.nama poktan
  FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN poktan p ON p.id=t.poktan_id
  ORDER BY (l.status="menunggu") DESC, l.created_at DESC LIMIT 4');
?>
<div class="hero-greeting">
  <div class="glow-right"></div><div class="glow-left"></div>
  <h1 id="welcomeHeading">Selamat Datang, <?= e($u['nama']) ?></h1>
  <p>Pantau aktivitas kelompok tani, verifikasi berkas ketua baru, dan tanggapi eskalasi laporan hama di wilayah kerja <strong>Gapoktan Makmur Sejahtera</strong>.</p>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-top">
      <div>
        <div class="kpi-label">Total Kelompok Tani</div>
        <div class="kpi-value-row"><span class="kpi-number"><?= (int)$s['poktan'] ?></span><span class="kpi-unit">Poktan</span></div>
      </div>
      <div class="kpi-icon-box"><?= icon('users', 20) ?></div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <div>
        <div class="kpi-label">Petani Terdaftar Aktif</div>
        <div class="kpi-value-row"><span class="kpi-number"><?= num($s['anggota'], 0) ?></span><span class="kpi-unit">Jiwa</span></div>
      </div>
      <div class="kpi-icon-box"><?= icon('ucheck', 20) ?></div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <div>
        <div class="kpi-label">Total Luas Lahan Terdata</div>
        <div class="kpi-value-row"><span class="kpi-number"><?= num($s['lahan']) ?></span><span class="kpi-unit">Hektar</span></div>
      </div>
      <div class="kpi-icon-box">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3v18M15 3v18M3 9h18M3 15h18"/></svg>
      </div>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <div>
        <div class="kpi-label">Laporan Tindak Lanjut</div>
        <div class="kpi-value-row"><span class="kpi-number"><?= (int)$s['hama_wait'] ?></span><span class="kpi-unit">Insiden</span></div>
      </div>
      <div class="kpi-icon-box danger"><?= icon('file', 20) ?></div>
    </div>
    <div class="kpi-badge-footer"><div class="kpi-badge-dot"></div><span class="kpi-badge-text"><?= (int)$s['hama_total'] ?> Total Laporan Hama</span></div>
  </div>
</div>

<div class="operational-grid">
  <div class="card-panel">
    <div class="panel-title-row">
      <div class="panel-title-left">
        <span class="green-dot"></span>
        <div>
          <h3 class="panel-title">Verifikasi Ketua Poktan Baru</h3>
          <p class="panel-sub">Daftar pengajuan ketua kelompok tani baru yang menunggu persetujuan dan pengesahan berkas administratif.</p>
        </div>
      </div>
      <div class="panel-actions">
        <a href="<?= url('gapoktan/dashboard.php') ?>" class="icon-btn" title="Muat ulang">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/></svg>
        </a>
        <a href="<?= url('gapoktan/verifikasi.php') ?>" class="icon-btn" title="Buka halaman verifikasi">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        </a>
      </div>
    </div>
    <div class="dash-search-wrap">
      <?= icon('search', 14) ?>
      <input type="text" id="searchCandidateInput" class="search-input" placeholder="Cari nama Calon Ketua Poktan">
    </div>
    <div class="table-responsive">
      <table class="poktan-table" id="poktanTable">
        <thead><tr><th>Nama &amp; Kontak</th><th>Kelompok</th><th style="text-align:right"></th></tr></thead>
        <tbody>
          <?php foreach ($ant as $r): ?>
          <tr data-row>
            <td>
              <div class="candidate-cell">
                <div class="avatar-initials solid"><?= e(initials($r['ketua'])) ?></div>
                <div>
                  <div class="candidate-name"><?= e($r['ketua']) ?></div>
                  <div class="candidate-phone"><?= icon('phone', 11) ?> <span><?= e($r['no_hp'] ?: '-') ?></span></div>
                </div>
              </div>
            </td>
            <td class="poktan-name"><?= e($r['poktan']) ?></td>
            <td style="text-align:right"><a href="<?= url('gapoktan/verifikasi.php?id=' . (int)$r['id']) ?>" class="btn-verify">Lihat Daftar Verifikasi</a></td>
          </tr>
          <?php endforeach; if (!$ant): ?>
          <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:32px">Tidak ada pengajuan yang menunggu.</td></tr>
          <?php endif ?>
        </tbody>
      </table>
    </div>
    <div class="dash-pager-foot">
      <div class="page-info"><?= $antCnt ? "Menampilkan <b>$antStart&ndash;$antEnd</b> dari <b>$antCnt</b> pengajuan ketua" : 'Tidak ada pengajuan menunggu' ?></div>
      <?php if ($antCnt > 0): ?>
      <div class="pager">
        <a class="<?= $pg <= 1 ? 'dis' : '' ?>" href="?p=<?= max(1, $pg - 1) ?>">&lsaquo;</a>
        <?php for ($i = 1; $i <= $antPages; $i++): ?>
        <a class="<?= $i === $pg ? 'cur' : '' ?>" href="?p=<?= $i ?>"><?= $i ?></a>
        <?php endfor ?>
        <a class="<?= $pg >= $antPages ? 'dis' : '' ?>" href="?p=<?= min($antPages, $pg + 1) ?>">&rsaquo;</a>
      </div>
      <?php endif ?>
    </div>
  </div>

  <div class="pest-card">
    <div class="pest-header">
      <div class="pest-title-wrap">
        <div class="pest-ico"><?= icon('file', 17) ?></div>
        <div>
          <div class="pest-title">Laporan Hama</div>
          <div class="pest-sub">Insiden Lapangan Terbaru</div>
        </div>
      </div>
      <span class="badge-new"><?= (int)$s['hama_wait'] ?> Baru</span>
    </div>
    <div class="incident-list">
      <?php foreach ($lap as $r): $done = $r['status'] === 'selesai'; ?>
      <a href="<?= url('gapoktan/laporan.php?id=' . (int)$r['id']) ?>" class="incident-item">
        <div class="incident-left">
          <div class="incident-name"><?= e($r['nama_hama']) ?></div>
          <div class="incident-poktan">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span><?= e($r['poktan'] ?? '-') ?></span>
          </div>
        </div>
        <div class="incident-right">
          <span class="<?= $done ? 'badge-verified' : 'badge-unverified' ?>"><?= $done ? 'Selesai' : 'Belum Tervalidasi' ?></span>
          <div class="incident-meta">Pelapor: <?= e($r['nama']) ?> &middot; <?= ago($r['created_at']) ?></div>
        </div>
      </a>
      <?php endforeach; if (!$lap): ?>
      <div class="incident-item"><div class="incident-meta" style="text-align:center;width:100%">Belum ada laporan hama.</div></div>
      <?php endif ?>
    </div>
    <a href="<?= url('gapoktan/laporan.php') ?>" class="panel-foot-link">Lihat semua laporan &rarr;</a>
  </div>
</div>
<?php layout_end();
