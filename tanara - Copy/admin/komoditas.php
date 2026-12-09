<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Data Komoditas', 'admin/komoditas.php', ['admin']);
$self = url('admin/komoditas.php');
if (is_post()) {
    if (($_POST['act'] ?? '') === 'add') {
        $n = trim($_POST['nama'] ?? '');
        if ($n === '' || mb_strlen($n) > 80) flash('Nama komoditas wajib diisi (maks. 80 karakter).', 'err');
        elseif (val('SELECT COUNT(*) FROM komoditas WHERE nama=?', [$n])) flash('Komoditas sudah ada.', 'err');
        else {
            q('INSERT INTO komoditas (nama) VALUES (?)', [$n]);
            flash('Komoditas berhasil ditambahkan.');
        }
    } elseif (($_POST['act'] ?? '') === 'del') {
        $id = (int)$_POST['id'];
        $pakai = (int)val('SELECT COUNT(*) FROM tanaman WHERE komoditas_id=?', [$id]);
        if ($pakai) flash("Komoditas tidak dapat dihapus karena masih dipakai $pakai data tanaman.", 'err');
        else { q('DELETE FROM komoditas WHERE id=?', [$id]); flash('Komoditas dihapus.'); }
    }
    redir($self);
}
$qs = trim($_GET['q'] ?? ''); $per = 8; $pg = page_no(); $par = $qs !== '' ? ['q' => "%$qs%"] : [];
$w = $qs !== '' ? 'WHERE nama LIKE :q' : '';
$cnt = (int)val("SELECT COUNT(*) FROM komoditas $w", $par);
$list = rows("SELECT * FROM komoditas $w ORDER BY id LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$total = (int)val('SELECT COUNT(*) FROM komoditas');
?>
<div class="head"><div><h1>Kelola Data Komoditas Pertanian</h1><p>Manajemen katalog jenis tanaman pangan, hortikultura, dan perkebunan untuk pendataan petani serta pemantauan siklus panen Desa Srikaton.</p></div><a class="btn" href="?modal=tambah"><?= icon('plus', 16) ?> Tambah Komoditas</a></div>
<div class="card stat" style="margin-bottom:22px"><div><small>Total Komoditas Terdaftar</small><b><?= $total ?><em>Jenis</em></b><div style="margin-top:12px"><span class="badge g">● Aktif dalam Sistem</span></div></div><span class="ico t"><?= icon('sprout', 20) ?></span></div>
<div class="card" style="padding:0"><div style="padding:20px"><?php search_box('Cari nama komoditas...') ?></div>
<div class="tw"><table class="tbl"><thead><tr><th>Nama Komoditas</th><th style="text-align:center;width:120px">Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td style="font:700 15px Outfit,Inter,system-ui,sans-serif;padding:18px 16px"><?= e($r['nama']) ?></td>
<td style="text-align:center"><a href="?hapus=<?= $r['id'] ?>" title="Hapus" style="color:#475569"><?= icon('trash', 17) ?></a></td></tr><?php endforeach; if (!$list) echo '<tr><td colspan="2" style="text-align:center;color:var(--mut);padding:30px">Data tidak ditemukan.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, $qs !== '' ? 'q=' . urlencode($qs) : '') ?></div>
<?php if (($_GET['modal'] ?? '') === 'tambah'): modal_open($self); ?>
<h2 style="margin-top:0">Tambah Komoditas Baru</h2><p style="color:var(--mut);margin:0 0 18px;font-size:13px">Masukkan nama jenis komoditas pertanian baru ke dalam sistem.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="add">
<div class="field"><label>Nama Komoditas <span style="color:#d32f2f">*</span></label><div class="inp" style="border-color:var(--g);background:#fff"><input name="nama" required maxlength="80" autofocus placeholder="Contoh: Padi Ketan, Jagung Hibrida, dll."></div></div>
<div style="display:flex;justify-content:flex-end;gap:12px;align-items:center;margin-top:22px"><a class="btn ghost" href="<?= $self ?>">Batal</a><button class="btn"><?= icon('check', 15) ?> Simpan Komoditas</button></div></form><?php modal_close(); endif;
if ($h = row('SELECT * FROM komoditas WHERE id=?', [(int)($_GET['hapus'] ?? 0)])): modal_open($self); ?>
<h2 style="margin-top:0">Hapus Komoditas?</h2><p style="color:var(--mut);margin:0 0 22px;font-size:13px">Komoditas "<?= e($h['nama']) ?>" akan dihapus dari katalog sistem</p>
<form method="post" style="display:flex;justify-content:flex-end;gap:12px;align-items:center"><?= csrf_field() ?><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= $h['id'] ?>"><a class="btn ghost" href="<?= $self ?>">Batal</a><button class="btn red"><?= icon('trash', 15) ?> Hapus</button></form><?php modal_close(); endif; layout_end();
