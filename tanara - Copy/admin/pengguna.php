<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Manajemen Pengguna', 'admin/pengguna.php', ['admin']);
$tabs = ['gapoktan' => 'Gapoktan', 'ppl' => 'PPL', 'ketua_poktan' => 'Ketua Poktan', 'petani' => 'Petani'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'ppl';
$self = url('admin/pengguna.php?tab=' . $tab);
if (is_post()) {
    $act = $_POST['act'] ?? '';
    if ($act === 'status') {
        q('UPDATE users SET status=IF(status="aktif","nonaktif","aktif") WHERE id=? AND role<>"admin" AND status IN ("aktif","nonaktif")', [(int)$_POST['id']]);
        flash('Status akun diperbarui.');
    } elseif (in_array($act, ['gapoktan', 'ppl'], true)) {
        $nama = trim($_POST['nama'] ?? ''); $un = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
        $hp = preg_replace('/[^0-9\-]/', '', $_POST['hp'] ?? ''); $npwp = trim($_POST['npwp'] ?? '');
        if ($nama === '' || !preg_match('/^[A-Za-z0-9_.]{4,30}$/', $un) || strlen($pw) < 8 || strlen($hp) < 8 || ($act === 'gapoktan' && $npwp === '')) flash('Data belum lengkap. Username 4-30 karakter (huruf/angka), password minimal 8 karakter.', 'err');
        elseif (val('SELECT COUNT(*) FROM users WHERE username=?', [$un])) flash('Username sudah dipakai.', 'err');
        else { q('INSERT INTO users (role,nama,username,password,no_hp,npwp,status) VALUES (?,?,?,?,?,?, "aktif")', [$act, $nama, $un, password_hash($pw, PASSWORD_DEFAULT), '+62 ' . $hp, $act === 'gapoktan' ? $npwp : null]); flash('Akun berhasil dibuat.'); }
    }
    redir($self);
}
$qs = trim($_GET['q'] ?? ''); $per = 5; $pg = page_no();
$w = 'u.role=:r' . ($qs !== '' ? ' AND (u.nama LIKE :q OR u.no_hp LIKE :q OR p.nama LIKE :q)' : ''); $par = ['r' => $tab] + ($qs !== '' ? ['q' => "%$qs%"] : []);
$cnt = (int)val("SELECT COUNT(*) FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w", $par);
$list = rows("SELECT u.*, p.nama poktan FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE $w ORDER BY u.nama LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$petani = (int)val('SELECT COUNT(*) FROM users WHERE role="petani"'); $kp = (int)val('SELECT COUNT(*) FROM users WHERE role="ketua_poktan"');
$hd = ['gapoktan' => 'Nama Gapoktan', 'ppl' => 'Nama PPL', 'ketua_poktan' => 'Nama / Ketua Poktan', 'petani' => 'Nama / Petani'][$tab];
?>
<div class="head act"><div><div class="eyebrow">Desa Srikaton</div><h1>Kelola Pengguna Sistem</h1><p>Manajemen hak akses, verifikasi dan direktori akun operasional pertanian Desa Srikaton.</p></div>
<div class="acts"><a class="btn" href="?tab=<?= $tab ?>&modal=gapoktan"><?= icon('uplus', 18) ?> + Tambah<br>Akun Ketua Gapoktan</a><a class="btn" href="?tab=<?= $tab ?>&modal=ppl"><?= icon('uplus', 18) ?> + Tambah<br>Akun PPL</a></div></div>
<div class="grid g2" style="margin-bottom:22px"><div class="card stat"><div><small>Total Petani</small><b><?= $petani ?></b></div><span class="ico"><?= icon('users', 20) ?></span></div><div class="card stat"><div><small>Ketua Poktan</small><b><?= $kp ?></b></div><span class="ico t"><?= icon('user', 20) ?></span></div></div>
<div class="card" style="padding:0"><div style="padding:22px 22px 0"><div class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="<?= $k === $tab ? 'on' : '' ?>" href="?tab=<?= $k ?>"><?= $l ?></a><?php endforeach ?></div><?php search_box('Cari nama, nomor HP, atau Poktan...', 'q', ['tab' => $tab]) ?><div style="height:14px"></div></div>
<div class="tw"><table class="tbl"><thead><tr><th><?= $hd ?></th><th>Kontak / WhatsApp</th><th>Status Akun</th><th class="ac" style="text-align:center">Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><div class="nm"><?= avatar($r['foto'], $r['nama'], 36) ?><div><?= e($r['nama']) ?><?php if ($r['poktan']): ?><small><?= $tab === 'petani' ? 'Petani ' : 'Ketua ' ?><?= e($r['poktan']) ?></small><?php endif ?></div></div></td>
<td style="font-weight:500"><span style="color:var(--gd)"><?= icon('phone', 16) ?></span> <?= e($r['no_hp']) ?></td><td><span class="badge <?= $r['status'] === 'aktif' ? '' : 'no' ?>"><?= ['aktif' => 'Aktif', 'menunggu' => 'Menunggu', 'ditolak' => 'Ditolak'][$r['status']] ?? 'Nonaktif' ?></span></td>
<td style="text-align:center"><a class="btn sm" href="?tab=<?= $tab ?>&detail=<?= $r['id'] ?>">Lihat Detail Akun</a></td></tr>
<?php endforeach; if (!$list) echo '<tr><td colspan="4" style="text-align:center;color:var(--mut);padding:30px">Data tidak ditemukan.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, 'tab=' . $tab . ($qs !== '' ? '&q=' . urlencode($qs) : '')) ?></div>
<?php
$m = $_GET['modal'] ?? '';
if (in_array($m, ['gapoktan', 'ppl'], true)): $g = $m === 'gapoktan'; modal_open($self); ?>
<div class="eyebrow">Ketua Gabungan Kelompok Tani</div><h2>Registrasi Akun <?= $g ? 'Gapoktan' : 'PPL' ?> Baru</h2><p class="sub">Tambahkan Ketua <?= $g ? 'Gapoktan' : 'PPL' ?> baru untuk wilayah Desa Srikaton.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="<?= $m ?>">
<div class="field"><label>Nama Lengkap <i>*</i></label><div class="inp"><?= icon('user', 16) ?><input name="nama" required placeholder="<?= $g ? 'Budi Setiawan' : 'Ryan Nur' ?>"></div></div>
<?php if ($g): ?><div class="field"><label>NPWP <i>*</i></label><div class="inp"><?= icon('file', 16) ?><input name="npwp" required placeholder="12.345.678.9-012.000"></div></div><?php endif ?>
<div class="field"><label>Nomor WhatsApp <i>*</i></label><div class="inp"><?= icon('phone', 16) ?><b>+62</b><input name="hp" required placeholder="813-7922-8401"></div></div><div class="hint"><?= icon('shield', 14) ?> Digunakan untuk autentikasi sistem</div>
<div class="field"><label>Username <i>*</i></label><div class="inp"><?= icon('at', 16) ?><input name="username" required placeholder="<?= $g ? 'BudiSetiawan' : 'RyanNur' ?>"></div></div>
<div class="field"><label>Password <i>*</i></label><div class="inp"><?= icon('lock', 16) ?><input id="np" type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"><button type="button" class="pw" style="background:none;border:0;cursor:pointer" data-pw="np"><?= icon('eye', 17) ?></button></div></div>
<button class="btn lg" style="font:600 16px Outfit,Inter,system-ui,sans-serif;margin-top:20px"><?= icon('uplus', 18) ?> Simpan &amp; Buat Akun</button><a class="btn ghost" style="width:100%;color:var(--g);margin-top:4px" href="<?= $self ?>">Batal</a></form>
<?php modal_close(); endif;
if ($d = (int)($_GET['detail'] ?? 0)) { $r = row('SELECT u.*, p.nama poktan FROM users u LEFT JOIN poktan p ON p.id=u.poktan_id WHERE u.id=? AND u.role<>"admin"', [$d]);
if ($r):
    $peran = ['gapoktan' => 'GAPOKTAN (Gabungan Kelompok Tani)', 'ppl' => 'PPL (Penyuluh Pertanian Lapangan)', 'ketua_poktan' => 'Ketua Poktan (Ketua Kelompok Tani)', 'petani' => 'Petani Desa Srikaton'][$r['role']] ?? $r['role'];
    $stl = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'menunggu' => 'Menunggu', 'ditolak' => 'Ditolak'][$r['status']] ?? ucfirst($r['status']);
    $lahan = $r['role'] === 'petani' ? (int)val('SELECT COUNT(*) FROM lahan WHERE petani_id=?', [$r['id']]) : 0;
    modal_open($self, 'det'); ?>
<div class="dt-h"><span class="dt-ic"><?= icon('ucog', 20) ?></span><div><h2>Detail Akun Pengguna</h2><p>Informasi lengkap dan status akses pengguna sistem</p></div></div>
<div class="dt-b">
<div class="dt-prof"><span class="dt-av"><?= avatar($r['foto'], $r['nama'], 58) ?></span><div><div class="dt-nm"><b><?= e($r['nama']) ?></b><span class="dt-st <?= $r['status'] === 'aktif' ? '' : 'off' ?>"><?= $stl ?></span></div><small><?= e($peran) ?></small></div></div>
<div class="dt-grid">
<div class="dt-c"><small>Username</small><div class="dt-v"><span class="mono">@<?= e($r['username']) ?></span><button type="button" class="cp" data-copy="<?= e($r['username']) ?>" title="Salin username"><?= icon('copy', 15) ?></button></div></div>
<div class="dt-c"><small>Nomor WhatsApp</small><div class="dt-v"><span style="color:var(--mut)"><?= icon('phone', 16) ?></span><span><?= e($r['no_hp']) ?></span></div></div>
<div class="dt-c"><small>Password</small><div class="dt-v dim" title="Password disimpan terenkripsi dan tidak dapat ditampilkan">••••••••••</div></div>
<?php if ($r['role'] === 'ketua_poktan'): ?><div class="dt-c"><small>Kelompok Tani</small><div class="dt-v dim b"><?= icon('idcard', 18) ?><span><?= e($r['poktan'] ?: '-') ?></span></div></div>
<?php elseif ($r['role'] === 'petani'): ?><div class="dt-c"><small>Lahan Terdaftar</small><div class="dt-v dim b"><?= icon('idcard', 18) ?><span><?= $lahan ?></span></div></div>
<?php elseif ($r['role'] === 'gapoktan'): ?><div class="dt-c"><small>NPWP</small><div class="dt-v dim b"><?= icon('idcard', 18) ?><span><?= e($r['npwp'] ?: '-') ?></span></div></div><?php endif ?>
</div>
<div class="dt-sta"><span class="dt-ic s"><?= icon('ccheck', 18) ?></span><div><small>Status Akun</small><b>Dibuat oleh Admin</b></div></div>
<?php if (in_array($r['status'], ['aktif', 'nonaktif'], true)): $on = $r['status'] === 'aktif'; ?>
<form method="post" class="dt-ctl <?= $on ? '' : 'ok' ?>"><?= csrf_field() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= $r['id'] ?>">
<div><b><?= icon('shield', 16) ?> Kontrol Akses Akun</b><p><?= $on ? 'Pengguna saat ini aktif dan dapat mengakses aplikasi lapangan' : 'Pengguna saat ini nonaktif dan tidak dapat mengakses aplikasi lapangan' ?></p></div>
<button class="dt-btn"><?= icon($on ? 'ban' : 'ccheck', 15) ?> <?= $on ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?></button></form>
<?php else: ?><div class="dt-ctl ok"><div><b><?= icon('shield', 16) ?> Kontrol Akses Akun</b><p>Akun ini berstatus <?= e(strtolower($stl)) ?>. Pengajuan Ketua Poktan diproses lewat halaman Verifikasi Ketua Poktan milik Gapoktan.</p></div></div><?php endif ?>
<div class="dt-f"><a class="dt-tutup" href="<?= $self ?>">Tutup</a></div>
</div>
<?php modal_close(); endif; } layout_end();
