<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Detail Poktan', 'gapoktan/poktan.php', ['gapoktan']);
$backUrl = url('gapoktan/poktan.php');

$selId = (int)($_GET['id'] ?? 0);
$p = $selId ? row('SELECT p.*, k.nama ketua, k.no_hp, k.foto ketua_foto FROM poktan p LEFT JOIN users k ON k.id=p.ketua_id WHERE p.id=? AND p.status="aktif"', [$selId]) : null;
if (!$p) {
    flash('Data kelompok tani tidak ditemukan.', 'err');
    redir($backUrl);
}

$avgUsia = val('SELECT ROUND(AVG(umur)) FROM users WHERE poktan_id=? AND umur IS NOT NULL', [$p['id']]);
$komoRows = rows('SELECT k.nama, SUM(COALESCE(t.luas_ditanami, l.luas)) luas
    FROM lahan l
    JOIN users u ON u.id=l.petani_id
    JOIN tanaman t ON t.lahan_id=l.id
    JOIN komoditas k ON k.id=t.komoditas_id
    WHERE u.poktan_id=?
    GROUP BY k.id, k.nama
    ORDER BY luas DESC', [$p['id']]);
$totalKomoLuas = array_sum(array_column($komoRows, 'luas'));
if (!$komoRows && !empty($p['komoditas_utama'])) {
    $parts = array_values(array_filter(array_map('trim', preg_split('/[,&]/', (string)$p['komoditas_utama']))));
    $weights = [0.6, 0.3, 0.1];
    foreach (array_slice($parts, 0, 3) as $idx => $kn) {
        $share = $weights[$idx] ?? (1 / max(1, count($parts)));
        $komoRows[] = ['nama' => $kn, 'luas' => (float)$p['luas_lahan'] * $share];
    }
    $totalKomoLuas = array_sum(array_column($komoRows, 'luas'));
}
$hamaList = rows('SELECT l.id, l.nama_hama, l.luas_terdampak, l.status, l.created_at
    FROM laporan_hama l
    JOIN users t ON t.id=l.petani_id
    WHERE t.poktan_id=?
    ORDER BY l.created_at DESC', [$p['id']]);
$totalHamparan = max(0.01, (float)$p['luas_lahan']);
$tahunBerdiri = !empty($p['tahun_berdiri']) ? (int)$p['tahun_berdiri'] : null;
$ketuaAv = !empty($p['ketua_foto']) ? foto_url($p['ketua_foto'], 'avatars') : null;
?>
<a href="<?= e($backUrl) ?>" class="pk-back">&larr; Kembali ke Daftar Poktan</a>

<div class="pk-card pk-top">
  <div class="pk-top-row">
    <div class="pk-title">
      <div class="pd-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="7" cy="17" r="3"/><circle cx="18" cy="18" r="2"/><path d="M4 17H2v-5l2-4h7l2 4h5a2 2 0 0 1 2 2v4h-1"/><path d="M10 17h6"/><path d="M14 8V5h2"/></svg>
      </div>
      <div>
        <h1><?= e($p['nama']) ?></h1>
        <p><?= icon('pin', 13) ?> <span><?= e($p['lokasi'] ?: 'Desa Srikaton, Kec. Adiluwih, Kab. Pringsewu') ?></span></p>
      </div>
    </div>
    <div class="pk-ketua">
      <div class="pk-ketua-main">
        <div class="pk-av">
          <?php if ($ketuaAv): ?>
          <img src="<?= e($ketuaAv) ?>" alt="<?= e($p['ketua'] ?? '-') ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='inline'">
          <span style="display:none"><?= e(initials((string)($p['ketua'] ?? 'KT'))) ?></span>
          <?php else: ?>
          <?= e(initials((string)($p['ketua'] ?? 'KT'))) ?>
          <?php endif ?>
        </div>
        <div><small>KETUA KELOMPOK</small><b><?= e($p['ketua'] ?: '-') ?></b></div>
        <span class="pk-phone"><?= icon('phone', 13) ?> <?= e($p['no_hp'] ?: '-') ?></span>
      </div>
      <?php if (!empty($p['no_hp'])): ?>
      <a class="pk-wa" href="<?= e(wa_url($p['no_hp'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('chat', 14) ?> Hubungi WhatsApp</a>
      <?php endif ?>
    </div>
  </div>
  <div class="pk-since">
    <span class="pk-since-ic"><?= icon('cal', 16) ?></span>
    <div>
      <small>Tahun Berdiri</small>
      <b><?= $tahunBerdiri ? $tahunBerdiri . ' (' . max(1, (int)date('Y') - $tahunBerdiri) . ' Tahun Berjalan)' : 'Terdaftar sejak ' . tgl($p['created_at']) ?></b>
    </div>
  </div>
</div>

<div class="pk-grid">
  <div class="pk-col">
    <div class="pk-card">
      <div class="pk-card-head">
        <div class="pk-ic"><?= icon('users', 18) ?></div>
        <div><small>KAPASITAS KEANGGOTAAN</small><h3>Total Anggota Terdaftar</h3></div>
        <span class="pk-badge">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
          Poktan Aktif
        </span>
      </div>
      <div class="pk-big"><span><?= (int)$p['jumlah_anggota'] ?></span><em>Orang Petani</em></div>
      <svg class="pk-spark" viewBox="0 0 300 60" preserveAspectRatio="none"><path d="M0 52 C60 50 120 46 180 38 S260 24 300 16 L300 60 L0 60Z" fill="#e8f5e9"/><path d="M0 52 C60 50 120 46 180 38 S260 24 300 16" fill="none" stroke="#1b7a2f" stroke-width="2.5"/></svg>
      <div class="pk-strip"><span>Rata-rata Usia</span><b><span><?= $avgUsia ? (int)$avgUsia : '-' ?></span> <em><?= $avgUsia ? 'Tahun' : '' ?></em></b></div>
    </div>
    <div class="pk-card">
      <div class="pk-card-head">
        <div class="pk-ic">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m8 3 4 8 5-5 5 15H2L8 3z"/></svg>
        </div>
        <div><small>LUAS HAMPARAN BINAAN</small><h3>Total Luas Lahan</h3></div>
      </div>
      <div class="pk-big"><span><?= num($p['luas_lahan']) ?></span><em>Hektar (Ha)</em></div>
    </div>
  </div>

  <div class="pk-card">
    <small class="pk-cap">ALOKASI BUDIDAYA</small>
    <h3 class="pk-h3">Distribusi Komoditas</h3>
    <div class="pk-komo-list">
      <?php foreach ($komoRows as $km): $pct = $totalKomoLuas > 0 ? ($km['luas'] / $totalKomoLuas * 100) : 0; ?>
      <div class="pk-komo">
        <b><?= e($km['nama']) ?></b>
        <div><strong><?= num($km['luas']) ?> Ha</strong><em><?= number_format($pct, 1) ?>%</em></div>
      </div>
      <?php endforeach; if (!$komoRows): ?>
      <div class="pk-komo"><span style="color:var(--muted)">Belum ada data distribusi komoditas untuk poktan ini.</span></div>
      <?php endif ?>
    </div>
  </div>
</div>

<div class="pk-card pk-hama">
  <div class="pk-hama-head">
    <div>
      <h3>Riwayat Laporan Hama Poktan <span class="tag-new"><?= count($hamaList) ?> Laporan</span></h3>
      <p>Monitoring proteksi tanaman dan penanganan Organisme Pengganggu Tumbuhan (OPT) terintegrasi.</p>
    </div>
    <div class="pk-filter-wrap">
      <select id="pdFilter" class="select-filter">
        <option value="">Semua Status</option>
        <option value="Selesai">Selesai</option>
        <option value="Menunggu">Menunggu</option>
      </select>
    </div>
  </div>
  <div class="table-responsive">
    <table class="poktan-table verif-table">
      <thead><tr><th>Tanggal Laporan</th><th>Nama Hama Tanaman</th><th>Luas Terdampak</th><th style="text-align:center">Status Penanganan</th></tr></thead>
      <tbody id="pdHamaBody">
        <?php foreach ($hamaList as $h): $stLabel = $h['status'] === 'selesai' ? 'Selesai' : 'Menunggu'; ?>
        <tr data-status="<?= $stLabel ?>">
          <td class="date-cell"><strong><?= tgl($h['created_at']) ?></strong><span class="hama-sub">Pukul <?= date('H:i', strtotime($h['created_at'])) ?> WIB</span></td>
          <td class="candidate-name"><?= e($h['nama_hama']) ?></td>
          <td><b><?= num($h['luas_terdampak']) ?> Hektar</b><span class="pct-note"><?= number_format((float)$h['luas_terdampak'] / $totalHamparan * 100, 1) ?>% dari total hamparan</span></td>
          <td style="text-align:center"><span class="status-badge <?= $stLabel === 'Selesai' ? 'status-ok' : 'status-wait' ?>"><?= $stLabel ?></span></td>
        </tr>
        <?php endforeach; ?>
        <tr id="pdEmptyFilter" class="empty-row" style="<?= $hamaList ? 'display:none' : '' ?>"><td colspan="4">Belum ada laporan hama.</td></tr>
      </tbody>
    </table>
  </div>
  <div class="pk-foot"><a href="<?= url('gapoktan/laporan.php?q=' . urlencode($p['nama'])) ?>" class="pk-link">Lihat Semua Arsip Riwayat Hama &rarr;</a></div>
</div>
<?php layout_end();
