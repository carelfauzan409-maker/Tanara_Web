<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Pencatatan Kunjungan', 'ppl/kunjungan.php', ['ppl']);
$self = url('ppl/kunjungan.php');
if (is_post()) {
    if (($_POST['aksi'] ?? '') === 'hapus') {
        $kid = (int)($_POST['id'] ?? 0);
        if ($k0 = row('SELECT foto FROM kegiatan WHERE id=? AND ppl_id=?', [$kid, $u['id']])) {
            q('DELETE FROM kegiatan WHERE id=? AND ppl_id=?', [$kid, $u['id']]);
            foreach (array_filter(explode(',', (string)$k0['foto'])) as $f) { $fp = ROOT . '/uploads/kegiatan/' . basename($f); if (is_file($fp)) @unlink($fp); }
            flash('Catatan kegiatan berhasil dihapus.');
        } else flash('Catatan tidak ditemukan atau bukan milik Anda.', 'err');
        redir($self);
    }
    $j = trim($_POST['judul'] ?? ''); $pk = (int)($_POST['poktan'] ?? 0); $wk = str_replace('T', ' ', $_POST['waktu'] ?? ''); $mt = trim($_POST['materi'] ?? '');
    if ($j === '' || mb_strlen($j) > 120 || !val('SELECT COUNT(*) FROM poktan WHERE id=?', [$pk]) || !strtotime($wk) || $mt === '') { flash('Lengkapi seluruh isian formulir kegiatan.', 'err'); redir($self . '?baru=1'); }
    $fotos = [];
    if (!empty($_FILES['foto']['name'][0])) foreach (array_slice(array_keys($_FILES['foto']['name']), 0, 3) as $i)
        if ($n = upload_image(array_combine(['name', 'type', 'tmp_name', 'error', 'size'], array_map(fn($k) => $_FILES['foto'][$k][$i], ['name', 'type', 'tmp_name', 'error', 'size'])), 'kegiatan', 10)) $fotos[] = $n;
    q('INSERT INTO kegiatan (judul,poktan_id,waktu,materi,foto,ppl_id) VALUES (?,?,?,?,?,?)', [$j, $pk, date('Y-m-d H:i:s', strtotime($wk)), $mt, implode(',', $fotos) ?: null, $u['id']]);
    flash('Kegiatan penyuluhan tersimpan.'); redir($self);
}
$qs = trim($_GET['q'] ?? ''); $per = 5; $pg = page_no(); $par = $qs !== '' ? ['q' => "%$qs%"] : []; $w = $qs !== '' ? 'WHERE k.judul LIKE :q OR p.nama LIKE :q' : '';
$cnt = (int)val("SELECT COUNT(*) FROM kegiatan k JOIN poktan p ON p.id=k.poktan_id $w", $par);
$list = rows("SELECT k.*, p.nama poktan FROM kegiatan k JOIN poktan p ON p.id=k.poktan_id $w ORDER BY k.waktu DESC LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
?>
<div class="head"><div><h1>Jurnal Kegiatan Penyuluhan</h1><p>Pencatatan dan dokumentasi agenda penyuluhan pertanian di wilayah Desa Srikaton untuk pemantauan capaian kelompok tani.</p></div><a class="btn" href="?baru=1"><?= icon('plus', 15) ?> Catat Kegiatan Baru</a></div>
<div class="card" style="margin-bottom:16px;padding:14px"><?php search_box('Cari agenda atau judul materi...') ?></div>
<div class="card" style="padding:0"><div class="tw"><table class="tbl"><thead><tr><th>Tanggal &amp; Waktu</th><th>Judul Materi Penyuluhan</th><th>Poktan Tujuan</th><th style="text-align:center">Aksi</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><b style="font:700 15px Outfit,Inter,system-ui,sans-serif"><?= tgl($r['waktu']) ?></b><small style="display:block;color:var(--mut);margin-top:3px"><span style="color:var(--g)"><?= icon('clock', 12) ?></span> <?= date('H:i', strtotime($r['waktu'])) ?> WIB</small></td><td style="font:600 15px/1.45 Outfit,Inter,system-ui,sans-serif;max-width:340px"><?= e($r['judul']) ?></td><td style="font-weight:600;font-size:12.5px"><?= e($r['poktan']) ?></td><td style="text-align:center"><a class="btn sm" href="?id=<?= $r['id'] ?>">Lihat Detail</a></td></tr>
<?php endforeach; if (!$list) echo '<tr><td colspan="4" style="text-align:center;color:var(--mut);padding:30px">Belum ada kegiatan.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, $qs !== '' ? 'q=' . urlencode($qs) : '') ?></div>
<?php if (isset($_GET['baru'])): $pks = rows('SELECT id,nama FROM poktan WHERE status="aktif" ORDER BY nama'); ?>
<div class="drawer-bg" data-close="<?= $self ?>"><form class="drawer" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<header><div><div class="eyebrow" style="font-size:10px">Formulir Jurnal Lapangan</div><h2 style="font-size:22px;margin-top:4px">Tambah Catatan Penyuluhan</h2><small style="color:var(--mut)">Isi form catat aktivitas penyuluhan lapang terbaru</small></div><a href="<?= $self ?>"><?= icon('x', 20) ?></a></header>
<section><div class="field"><label style="display:flex;justify-content:space-between"><b>Judul Kegiatan</b><span>Maks. 120 Karakter</span></label><div class="inp bx"><input name="judul" maxlength="120" required placeholder="Bimbingan Teknis Pemupukan Berimbang Padi Sawah"></div></div>
<div class="grid g2" style="gap:14px"><div class="field"><label><b>Poktan Tujuan</b></label><div class="inp bx"><select name="poktan" required><?php foreach ($pks as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nama']) ?></option><?php endforeach ?></select></div></div><div class="field"><label><b>Waktu Pelaksanaan</b></label><div class="inp bx"><input type="datetime-local" name="waktu" required value="<?= date('Y-m-d\TH:i') ?>"></div></div></div>
<div class="field"><label style="display:flex;justify-content:space-between"><b>Rangkuman Materi &amp; Evaluasi</b><span>Catatan Notulensi</span></label><div class="inp bx"><textarea name="materi" required placeholder="Contoh: Materi difokuskan pada proporsi takaran NPK Pelangi dan urea bersubsidi untuk fase vegetatif 15 HST..."></textarea></div></div>
<label style="font-size:12.5px"><b>Dokumentasi Kegiatan</b></label><label class="drop" style="display:block;margin-top:6px;cursor:pointer"><span style="color:var(--g)"><?= icon('cam', 26) ?></span><br><b style="color:var(--ink)">Klik atau tarik foto ke sini</b><br><small>Format JPG, PNG hingga 10MB (Maksimal 3 foto)</small><input type="file" name="foto[]" accept="image/jpeg,image/png" multiple hidden data-preview="fl"></label><div id="fl" style="font-size:12px;color:var(--mut);margin-top:8px"></div></section>
<footer><a class="btn ghost" href="<?= $self ?>">Batal</a><button class="btn">Simpan Kegiatan</button></footer></form></div><?php endif;
if ($k = row('SELECT k.*, p.nama poktan FROM kegiatan k JOIN poktan p ON p.id=k.poktan_id WHERE k.id=?', [(int)($_GET['id'] ?? 0)])): modal_open($self, 'w'); ?>
<div class="eyebrow" style="font-size:11px;color:var(--g);text-transform:none;font-weight:500">Kegiatan Lapang Selesai</div><h2 style="font-size:21px;line-height:1.35;margin:12px 40px 10px 0"><?= e($k['judul']) ?></h2>
<div style="font-size:12.5px;color:#2a3550;display:flex;gap:16px;flex-wrap:wrap;padding-bottom:18px;border-bottom:1px solid var(--line)"><span><span style="color:var(--g)"><?= icon('cal', 13) ?></span> <?= date('j F Y', strtotime($k['waktu'])) ?> • <?= date('H:i', strtotime($k['waktu'])) ?> WIB</span><span><span style="color:var(--g)"><?= icon('users', 13) ?></span> <?= e($k['poktan']) ?> (Desa Srikaton)</span></div>
<?php if ($k['foto']): ?><h3 style="font-size:14px;margin:18px 0 8px;color:var(--gd)">Dokumentasi Foto Lapangan</h3><div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center"><?php foreach (explode(',', $k['foto']) as $f): ?><img src="<?= url('uploads/kegiatan/' . e($f)) ?>" alt="" style="max-width:100%;max-height:300px;border-radius:10px"><?php endforeach ?></div><?php endif ?>
<h3 style="font-size:14px;margin:18px 0 8px;color:var(--gd)">Notulensi &amp; Ringkasan Hasil Penyuluhan</h3><div class="box" style="font-weight:600;font-size:13px;line-height:1.6"><?= nl2br(e($k['materi'])) ?></div>
<?php if ((int)$k['ppl_id'] === (int)$u['id']): ?><form method="post" style="margin-top:18px;text-align:right" onsubmit="return confirm('Hapus catatan kegiatan ini? Tindakan tidak dapat dibatalkan.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$k['id'] ?>"><button class="btn sm" style="background:#dc2626;color:#fff;padding:10px 18px"><?= icon('trash', 14) ?> Hapus</button></form><?php endif ?><?php modal_close
(); endif; layout_end();
