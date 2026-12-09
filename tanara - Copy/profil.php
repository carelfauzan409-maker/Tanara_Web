<?php
require __DIR__ . '/inc/bootstrap.php';
$u = layout_start('Profil', 'profil.php');
$edit = isset($_GET['edit']);

$roleConfig = [
    'admin' => [
        'view_heading' => 'Akun &amp; Biodata Admin',
        'view_sub' => 'Informasi identitas administratif dan kredensial Administrator Sistem Tanara Desa Srikaton.',
        'edit_heading' => 'Edit Profil Admin',
        'edit_sub' => 'Perbarui identitas personal dan informasi legalitas Administrator Sistem Tanara Desa Srikaton.',
        'card_header_p' => 'Data legalitas administrator utama',
        'avatar_title' => 'Foto Profil Admin',
    ],
    'ppl' => [
        'view_heading' => 'Akun &amp; Biodata PPL',
        'view_sub' => 'Informasi identitas administratif dan kredensial Penyuluh Pertanian Lapangan (PPL) Wilayah Kerja Desa Srikaton.',
        'edit_heading' => 'Edit Profil PPL',
        'edit_sub' => 'Perbarui identitas personal dan informasi legalitas Penyuluh Pertanian Lapangan Desa Srikaton.',
        'card_header_p' => 'Data legalitas pengurus utama PPL',
        'avatar_title' => 'Foto Profil PPL',
    ],
    'gapoktan' => [
        'view_heading' => 'Akun &amp; Biodata Pengurus',
        'view_sub' => 'Informasi identitas administratif dan kredensial Ketua Gabungan Kelompok Tani (Gapoktan) Wilayah Kerja Desa Srikaton.',
        'edit_heading' => 'Edit Profil Pengurus Gapoktan',
        'edit_sub' => 'Perbarui identitas personal dan informasi legalitas Ketua Gabungan Kelompok Tani Desa Srikaton.',
        'card_header_p' => 'Data legalitas pengurus utama Gapoktan',
        'avatar_title' => 'Foto Profil Ketua',
    ],
];

$cfg = $roleConfig[$u['role']] ?? [
    'view_heading' => 'Akun &amp; Biodata Pengguna',
    'view_sub' => 'Informasi identitas administratif dan kredensial akun Anda di Tanara Desa Srikaton.',
    'edit_heading' => 'Edit Profil Pengguna',
    'edit_sub' => 'Perbarui identitas personal dan informasi akun Anda di Tanara Desa Srikaton.',
    'card_header_p' => 'Data identitas pengguna',
    'avatar_title' => 'Foto Profil',
];

if (is_post()) {
    $hp = preg_replace('/[^0-9\-]/', '', ltrim(trim($_POST['hp'] ?? ''), '+'));
    $hpDigits = preg_replace('/\D/', '', $hp);
    $nama = trim($_POST['nama'] ?? '');
    $umur = (int)($_POST['umur'] ?? 0);
    $npwpInput = isset($_POST['npwp']) ? trim((string)$_POST['npwp']) : null;
    $npwpDigits = $npwpInput !== null ? preg_replace('/\D/', '', $npwpInput) : '';
    if ($nama === '' || $umur < 17 || $umur > 99 || strlen($hpDigits) < 8) {
        flash('Periksa kembali isian Anda.', 'err');
        go('profil.php?edit=1');
    }
    if ($npwpDigits !== '' && !in_array(strlen($npwpDigits), [15, 16], true)) {
        flash('NPWP harus 15 atau 16 digit.', 'err');
        go('profil.php?edit=1');
    }
    $foto = !empty($_FILES['foto']['name']) ? upload_image($_FILES['foto'], 'avatars') : null;
    if ($foto === null && !empty($_FILES['foto']['name'])) {
        flash('Foto gagal diunggah. Gunakan file JPG/PNG maksimal 2MB.', 'err');
        go('profil.php?edit=1');
    }
    $foto_header = null; // edit banner dinonaktifkan
    if ($npwpInput !== null) {
        q('UPDATE users SET nama=?, umur=?, no_hp=?, npwp=?, foto=COALESCE(?,foto), foto_header=COALESCE(?,foto_header) WHERE id=?',
          [$nama, $umur, '+62 ' . $hp, $npwpInput !== '' ? $npwpInput : null, $foto, $foto_header, $u['id']]);
    } else {
        q('UPDATE users SET nama=?, umur=?, no_hp=?, foto=COALESCE(?,foto), foto_header=COALESCE(?,foto_header) WHERE id=?',
          [$nama, $umur, '+62 ' . $hp, $foto, $foto_header, $u['id']]);
    }
    flash('Profil berhasil diperbarui.');
    go('profil.php');
}

$avSrc = !empty($u['foto']) ? foto_url($u['foto'], 'avatars') : null;
$ini = e(initials($u['nama']));

if ($edit): ?>
<div class="page-heading">
  <h1><?= $cfg['edit_heading'] ?></h1>
  <p><?= $cfg['edit_sub'] ?></p>
</div>

<form class="form-card" id="profilForm" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-card-header">
    <h3>Ubah Informasi Profil</h3>
    <p><?= $cfg['card_header_p'] ?></p>
  </div>

  <div class="avatar-upload">
    <div class="avatar-big" id="avatarBig">
      <?php if ($avSrc): ?>
      <img id="avatarBigImg" src="<?= e($avSrc) ?>" alt="<?= e($u['nama']) ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
      <span class="avatar-big-ini" style="display:none"><?= $ini ?></span>
      <?php else: ?>
      <img id="avatarBigImg" src="" alt="" style="display:none">
      <span class="avatar-big-ini"><?= $ini ?></span>
      <?php endif ?>
      <label class="avatar-edit" for="avatarFile" title="Ganti foto">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 012-2h2l1.5-2h7L17 6h2a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><circle cx="12" cy="13" r="3.5"/></svg>
      </label>
      <input type="file" id="avatarFile" name="foto" accept="image/png,image/jpeg" hidden>
    </div>
    <div class="avatar-text">
      <div class="avatar-title"><?= $cfg['avatar_title'] ?></div>
      <div class="avatar-hint">Format JPG, PNG maks. 2MB. Disarankan foto formal terbaru latar terang.</div>
      <div class="field-error" id="avatarError"></div>
    </div>
  </div>

  <div class="form-inputs-group">
    <div class="field">
      <label for="fNama">Nama Lengkap <span class="req">*</span></label>
      <div class="field-input">
        <svg class="f-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16c.5-1.5 1.8-2 2-2s1.5.5 2 2"/></svg>
        <input type="text" id="fNama" name="nama" required value="<?= e($u['nama']) ?>">
      </div>
      <div class="field-error" id="errNama"></div>
    </div>

    <div class="field">
      <label for="fUsia">Usia <span class="req">*</span></label>
      <div class="field-input">
        <svg class="f-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
        <input type="number" id="fUsia" name="umur" required value="<?= e($u['umur']) ?>" min="17" max="99">
      </div>
      <div class="field-error" id="errUsia"></div>
    </div>

    <div class="field">
      <label for="fHp">No. Handphone (WhatsApp) <span class="req">*</span></label>
      <div class="field-input phone">
        <span class="phone-prefix">+62</span>
        <input type="tel" id="fHp" name="hp" required value="<?= e(preg_replace('/^\+62\s*/', '', (string)$u['no_hp'])) ?>">
        <svg class="f-icon-right" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/></svg>
      </div>
      <div class="field-error" id="errHp"></div>
    </div>

    <div class="bottom-action-bar right">
      <a href="<?= url('profil.php') ?>" class="btn-cancel">Batal</a>
      <button type="submit" class="btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
        Simpan Perubahan
      </button>
    </div>
  </div>
</form>
<?php else: ?>
<div class="page-heading">
  <h1><?= $cfg['view_heading'] ?></h1>
  <p><?= $cfg['view_sub'] ?></p>
</div>
<div class="pf-card">
  <div class="pf-banner"></div>
  <div class="pf-body">
    <div class="pf-avatar">
      <?php if ($avSrc): ?>
      <img src="<?= e($avSrc) ?>" alt="<?= e($u['nama']) ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
      <span class="pf-avatar-ini" style="display:none"><?= $ini ?></span>
      <?php else: ?>
      <span class="pf-avatar-ini"><?= $ini ?></span>
      <?php endif ?>
    </div>
    <h2 class="pf-name"><?= e($u['nama']) ?></h2>
    <div class="pf-role-bar"></div>
    <div class="pf-section">INFORMASI PERSONAL &amp; LEGALITAS</div>
    <div class="pf-row">
      <span class="pf-ic"><?= icon('cal', 15) ?></span>
      <span class="pf-label">Umur</span>
      <b><?= $u['umur'] ? e($u['umur']) . ' Tahun' : '-' ?></b>
    </div>
    <div class="pf-row">
      <span class="pf-ic"><?= icon('phone', 15) ?></span>
      <span class="pf-label">No. HP</span>
      <b>
        <span id="pvHp"><?= e($u['no_hp'] ?: '-') ?></span>
        <?php if (!empty($u['no_hp'])): ?>
        <button type="button" class="pf-copy" data-copy data-copy-target="pvHp" title="Salin"><?= icon('copy', 14) ?></button>
        <?php endif ?>
      </b>
    </div>
    <?php if ($u['role'] === 'gapoktan' || !empty($u['npwp'])): ?>
    <div class="pf-row">
      <span class="pf-ic"><?= icon('file', 15) ?></span>
      <span class="pf-label">NPWP</span>
      <b>
        <span id="pvNpwp"><?= e($u['npwp'] ?: '-') ?></span>
        <?php if (!empty($u['npwp'])): ?>
        <button type="button" class="pf-copy" data-copy data-copy-target="pvNpwp" title="Salin"><?= icon('copy', 14) ?></button>
        <?php endif ?>
      </b>
    </div>
    <?php endif ?>
  </div>
  <div class="pf-foot"><a href="?edit=1" class="btn-edit-outline"><?= icon('edit', 14) ?> Edit Profil</a></div>
</div>
<?php endif; layout_end();
