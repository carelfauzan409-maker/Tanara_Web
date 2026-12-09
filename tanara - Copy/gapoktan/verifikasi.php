<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Verifikasi Ketua Poktan', 'gapoktan/verifikasi.php', ['gapoktan']);

// ---- Aksi: validasi / tolak (semua aturan dicek di verifikasi_poktan()) ----
if (is_post()) {
    $id = (int)($_POST['id'] ?? 0);
    [$ok, $msg] = verifikasi_poktan($id, (string)($_POST['aksi'] ?? ''), $u, !empty($_POST['wa']), (string)($_POST['catatan'] ?? ''));
    flash($msg, $ok ? 'ok' : 'err');
    redir(url('gapoktan/verifikasi.php') . ($ok ? '' : '?id=' . $id));
}

$tabs = ['menunggu' => 'Belum Diverifikasi', 'ditolak' => 'Ditolak'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'menunggu';
$qs = trim($_GET['q'] ?? '');
$per = 4; $pg = page_no();
$selfParams = [];
if ($tab !== 'menunggu') $selfParams['tab'] = $tab;
if ($qs !== '') $selfParams['q'] = $qs;
$self = url('gapoktan/verifikasi.php' . ($selfParams ? '?' . http_build_query($selfParams) : ''));

$st = row('SELECT
  (SELECT COUNT(*) FROM poktan WHERE status="menunggu" OR id IN (SELECT poktan_id FROM verifikasi_poktan)) masuk,
  (SELECT COUNT(*) FROM verifikasi_poktan WHERE aksi="validasi" AND created_at>=CURDATE()) hari_ini,
  (SELECT COUNT(*) FROM poktan WHERE status="ditolak") ditolak');

$w = 'p.status=:s';
$par = ['s' => $tab];
if ($qs !== '') {
    $w .= ' AND (k.nama LIKE :q OR p.nama LIKE :q)';
    $par['q'] = "%$qs%";
}
$cnt = (int)val("SELECT COUNT(*) FROM poktan p JOIN users k ON k.id=p.ketua_id WHERE $w", $par);
$list = rows("SELECT p.id, p.nama poktan, p.created_at, k.nama ketua FROM poktan p JOIN users k ON k.id=p.ketua_id WHERE $w
  ORDER BY p.created_at DESC, p.id DESC LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$sel = (int)($_GET['id'] ?? 0);
$qPager = http_build_query(['tab' => $tab] + ($qs !== '' ? ['q' => $qs] : []));
?>
<div class="stat-strip">
  <div class="stat-card">
    <div><div class="stat-label">TOTAL MASUK</div><div class="stat-value"><span><?= num($st['masuk'], 0) ?></span><small>Pengajuan</small></div></div>
    <div class="stat-icon bg-green"><?= icon('users', 20) ?></div>
  </div>
  <div class="stat-card">
    <div><div class="stat-label">VALIDASI HARI INI</div><div class="stat-value"><span><?= num($st['hari_ini'], 0) ?></span><small>Selesai</small></div></div>
    <div class="stat-icon bg-green"><?= icon('ccheck', 20) ?></div>
  </div>
  <div class="stat-card">
    <div><div class="stat-label">DITOLAK / KOREKSI</div><div class="stat-value"><span><?= num($st['ditolak'], 0) ?></span><small>Dokumen</small></div></div>
    <div class="stat-icon bg-red"><?= icon('foldx', 20) ?></div>
  </div>
</div>

<div class="card-panel table-card">
  <div class="table-toolbar" style="padding-bottom:0">
    <h3>Daftar Pengajuan Akun Petani &amp; Poktan</h3>
    <p>Sinkronisasi data lapangan Desa Srikaton, Kec. Adiluwih, Kab. Pringsewu</p>
    <div class="hm-toolbar-bar">
      <div class="tabs-ul hm-tabs">
        <?php foreach ($tabs as $k => $l): ?>
        <a class="<?= $k === $tab ? 'on' : '' ?>" href="?tab=<?= $k ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>"><?= e($l) ?></a>
        <?php endforeach ?>
      </div>
      <form method="get" class="toolbar-search-form icon-left" style="padding-bottom:10px">
        <?php if ($tab !== 'menunggu'): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif ?>
        <?= icon('search', 15) ?>
        <input type="text" name="q" value="<?= e($qs) ?>" class="search-input toolbar-search vr-search" placeholder="Cari nama ketua poktan atau poktan...">
      </form>
    </div>
  </div>
  <div class="table-responsive">
    <table class="poktan-table verif-table vr-table">
      <thead>
        <tr>
          <th>NAMA PEMOHON</th>
          <th>NAMA POKTAN</th>
          <th style="text-align:center">TANGGAL DAFTAR</th>
          <th style="text-align:center">STATUS</th>
          <th style="text-align:center">AKSI</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($list as $idx => $r):
          $isSel = $sel ? ($sel === (int)$r['id']) : ($idx === 0 && $tab === 'menunggu');
        ?>
        <tr class="<?= $isSel ? 'sel' : '' ?>">
          <td><div class="candidate-cell"><div class="avatar-initials"><?= e(initials($r['ketua'])) ?></div><div class="candidate-name"><?= e($r['ketua']) ?></div></div></td>
          <td class="poktan-name"><?= e($r['poktan']) ?></td>
          <td class="date-cell" style="text-align:center"><?= tgl($r['created_at']) ?></td>
          <td style="text-align:center">
            <?php if ($tab === 'menunggu'): ?>
            <span class="status-badge status-wait vr-dot-badge"><i class="vr-dot"></i><span>Menunggu<br>Verifikasi</span></span>
            <?php elseif ($tab === 'aktif'): ?>
            <span class="status-badge status-ok vr-dot-badge"><i class="vr-dot"></i><span>Tervalidasi</span></span>
            <?php else: ?>
            <span class="status-badge status-wait vr-dot-badge"><i class="vr-dot"></i><span>Ditolak</span></span>
            <?php endif ?>
          </td>
          <td style="text-align:center">
            <a class="btn-verify" href="?tab=<?= $tab ?><?= $qs !== '' ? '&q=' . urlencode($qs) : '' ?>&id=<?= (int)$r['id'] ?>&p=<?= $pg ?>"><?= $tab === 'menunggu' ? 'Verifikasi' : 'Lihat' ?></a>
          </td>
        </tr>
        <?php endforeach; if (!$list): ?>
        <tr class="empty-row"><td colspan="5">Tidak ada pengajuan di daftar ini.</td></tr>
        <?php endif ?>
      </tbody>
    </table>
  </div>
  <?= gapoktan_pager($cnt, $per, $pg, $qPager, 'pengajuan verifikasi') ?>
</div>

<?php
if ($sel && ($r = row('SELECT p.*, k.nama ketua, k.no_hp, k.foto, v.nama verifikator
    FROM poktan p JOIN users k ON k.id=p.ketua_id
    LEFT JOIN verifikasi_poktan l ON l.id=(SELECT MAX(id) FROM verifikasi_poktan WHERE poktan_id=p.id)
    LEFT JOIN users v ON v.id=l.verifikator_id
    WHERE p.id=? AND (p.status IN ("menunggu","ditolak") OR p.ditinjau_at IS NOT NULL)', [$sel]))):
    $wait = $r['status'] === 'menunggu';
    $pill = $wait ? 'Status: Menunggu Konfirmasi Lapangan' : ($r['status'] === 'aktif' ? 'Status: Divalidasi' : 'Status: Ditolak / Perlu Koreksi');
    $tag = $wait ? 'form' : 'div';
    $avSrc = !empty($r['foto']) ? foto_url($r['foto'], 'avatars') : null;
    $ini = e(initials($r['ketua']));
?>
<div class="drawer-backdrop show" data-close="<?= e($self) ?>"></div>
<<?= $tag ?> class="drawer open" id="verifDrawer" aria-hidden="false" <?= $wait ? 'method="post"' : '' ?>>
  <?php if ($wait): ?><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><?php endif ?>
  <div class="drawer-head">
    <div>
      <h3>Detail Pengajuan Akun</h3>
      <span class="status-badge <?= $r['status'] === 'aktif' ? 'status-ok' : 'status-wait' ?>"><?= e($pill) ?></span>
    </div>
    <a href="<?= e($self) ?>" class="drawer-close" aria-label="Tutup">&times;</a>
  </div>
  <div class="drawer-body">
    <div class="drv-person">
      <?php if ($avSrc): ?>
      <img src="<?= e($avSrc) ?>" alt="" class="avatar-img avatar-lg" onerror="this.style.display='none';this.nextElementSibling.style.display='inline-flex'">
      <div class="avatar-initials avatar-lg" style="display:none"><?= $ini ?></div>
      <?php else: ?>
      <div class="avatar-initials avatar-lg"><?= $ini ?></div>
      <?php endif ?>
      <div>
        <div class="drv-name"><?= e($r['ketua']) ?></div>
        <div class="drv-poktan"><?= e($r['nama']) ?></div>
      </div>
    </div>
    <div class="info-list">
      <div class="info-row"><span class="info-ic"><?= icon('sprout', 16) ?></span><div><small>Komoditas Utama</small><div><?= e($r['komoditas_utama'] ?: '-') ?></div></div></div>
      <div class="info-row"><span class="info-ic"><?= icon('pin', 16) ?></span><div><small>Lokasi</small><div><?= e($r['lokasi'] ?: 'Desa Srikaton, Kec. Adiluwih, Kab. Pringsewu') ?></div></div></div>
      <div class="info-row"><span class="info-ic"><?= icon('phone', 16) ?></span><div><small>No. Handphone</small><div class="hp-inline"><span><?= e($r['no_hp'] ?: '-') ?></span><?php if (!empty($r['no_hp'])): ?><button type="button" class="pf-copy" data-copy="<?= e($r['no_hp']) ?>" title="Salin nomor"><?= icon('copy', 14) ?></button><?php endif ?></div></div></div>
    </div>
    <?php if (!empty($r['no_hp'])): ?>
    <a class="btn-wa" href="<?= e(wa_url($r['no_hp'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('chat', 15) ?> Hubungi WhatsApp</a>
    <?php endif ?>

    <?php if ($wait): ?>
    <div class="proc-box">
      <b>Prosedur Wajib Verifikator Lapangan</b>
      <p>Verifikasi offline atau konfirmasi langsung melalui sambungan telepon/WhatsApp wajib dilakukan untuk memastikan nama pemohon terdaftar dalam Kelompok Tani aktif dan bukan akun fiktif.</p>
    </div>
    <label class="check-row">
      <input type="checkbox" id="drvCheck" name="wa" value="1">
      <span>Saya telah menghubungi pendaftar dan mengonfirmasi keabsahan kelompok tani secara langsung.</span>
    </label>
    <p class="drv-note">Tindakan validasi Anda akan tercatat dalam sistem.</p>
    <div class="field" style="margin-top:4px">
      <label for="drvCat">Catatan Verifikator <span style="font-weight:400;color:var(--muted)">(wajib diisi bila menolak)</span></label>
      <textarea id="drvCat" name="catatan" maxlength="500" class="drv-textarea" placeholder="Contoh: nomor tidak dapat dihubungi / nama poktan tidak dikenal di desa."></textarea>
    </div>
    <?php else: ?>
    <div class="info-list">
      <div class="info-row"><div><small>Ditinjau oleh</small><div><?= e($r['verifikator'] ?? 'Admin') ?><?= $r['ditinjau_at'] ? ' &middot; ' . wib($r['ditinjau_at']) : '' ?></div></div></div>
      <?php if (!empty($r['catatan_verifikasi'])): ?>
      <div class="info-row"><div><small>Catatan</small><div><?= nl2br(e($r['catatan_verifikasi'])) ?></div></div></div>
      <?php endif ?>
    </div>
    <?php endif ?>
  </div>
  <div class="drawer-foot">
    <?php if ($wait): ?>
    <button type="submit" class="btn-reject" name="aksi" value="tolak" formnovalidate data-tolak="drvCat"><?= icon('xcircle', 16) ?> Tolak</button>
    <button type="submit" class="btn-primary" name="aksi" value="validasi" data-needs="drvCheck" disabled><?= icon('ccheck', 16) ?> Validasi &amp; Teruskan</button>
    <?php else: ?>
    <a href="<?= e($self) ?>" class="btn-cancel">Tutup</a>
    <?php endif ?>
  </div>
</<?= $tag ?>>
<?php endif; layout_end();
