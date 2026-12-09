<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Respons Laporan Hama', 'ppl/laporan.php', ['ppl']);
$tab = ($_GET['tab'] ?? '') === 'selesai' ? 'selesai' : 'menunggu'; $self = url('ppl/laporan.php?tab=' . $tab);
if (is_post()) {
    $id = (int)$_POST['id']; $res = trim($_POST['respons'] ?? '');
    if (val('SELECT status FROM laporan_hama WHERE id=?', [$id]) === 'selesai') { flash('Laporan ini sudah selesai ditangani dan tidak dapat direspons ulang.', 'err'); redir(url('ppl/laporan.php?tab=selesai')); }
    if ($res === '' || mb_strlen($res) > 1000) { flash('Instruksi penanganan wajib diisi (maks. 1000 karakter).', 'err'); redir($self . '&id=' . $id); }
    
    // Simpan ke riwayat respon_laporan
    q('INSERT INTO respon_laporan (laporan_id, ppl_id, isi, created_at) VALUES (?, ?, ?, NOW())', [$id, $u['id'], $res]);
    
    // Perbarui ringkasan balasan terakhir dan tandai selesai di laporan_hama
    $upd = q('UPDATE laporan_hama SET respons=?, status="selesai", ppl_id=?, ditangani_at=NOW() WHERE id=?', [$res, $u['id'], $id]);
    if ($lp = row('SELECT petani_id, nama_hama FROM laporan_hama WHERE id=?', [$id]))
        q('INSERT INTO notifikasi (user_id, judul, isi, laporan_id) VALUES (?,?,?,?)', [$lp['petani_id'], 'Respons PPL: ' . $lp['nama_hama'], $res, $id]);
    flash('Respons terkirim dan laporan ditandai selesai.'); redir(url('ppl/laporan.php'));
}
$qs = trim($_GET['q'] ?? ''); $per = 6; $pg = page_no();
$w = 'l.status=:s' . ($qs !== '' ? ' AND (t.nama LIKE :q OR t.alamat LIKE :q OR l.nama_hama LIKE :q OR lh.nama_lahan LIKE :q OR l.lahan_teks LIKE :q)' : ''); $par = ['s' => $tab] + ($qs !== '' ? ['q' => "%$qs%"] : []);
$cnt = (int)val("SELECT COUNT(*) FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN lahan lh ON lh.id=l.lahan_id WHERE $w", $par);
$list = rows("SELECT l.*, t.nama, t.foto tfoto, t.alamat, p.nama poktan, lh.nama_lahan FROM laporan_hama l JOIN users t ON t.id=l.petani_id LEFT JOIN poktan p ON p.id=t.poktan_id LEFT JOIN lahan lh ON lh.id=l.lahan_id WHERE $w ORDER BY l.created_at DESC LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
$nm = (int)val('SELECT COUNT(*) FROM laporan_hama WHERE status="menunggu"'); $ns = (int)val('SELECT COUNT(*) FROM laporan_hama WHERE status="selesai"');
?>
<div class="head"><div><span class="badge" style="background:var(--tint);color:var(--gt);font-weight:500">● Wilayah Kerja: Penyuluhan Pertanian Lapangan (PPL) Desa Srikaton</span><h1 style="margin-top:8px">Daftar Laporan Hama Masuk</h1><p>Kelola dan tindak lanjuti laporan serangan hama dari petani Desa Srikaton secara berkala untuk memitigasi risiko gagal panen.</p></div>
<div class="mini" style="flex-wrap:wrap;max-width:420px"><div class="card"><div><small>TOTAL MASUK</small><b><?= $nm + $ns ?> Laporan</b></div></div><div class="card"><div><small style="color:var(--red)">PERLU TINDAKAN</small><b><?= $nm ?> Menunggu</b></div></div><div class="card"><div><small style="color:var(--gd)">TELAH DITANGANI</small><b><?= $ns ?> Selesai</b></div></div></div></div>
<div class="card" style="padding:0"><div style="padding:16px 22px 0;display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap"><div class="tabs ul" style="margin:0"><a class="<?= $tab === 'menunggu' ? 'on' : '' ?>" href="?tab=menunggu">Belum Ditangani</a><a class="<?= $tab === 'selesai' ? 'on' : '' ?>" href="?tab=selesai">Selesai Ditangani</a></div><div style="padding-bottom:10px"><?php search_box('Cari nama petani, hama, lahan...', 'q', ['tab' => $tab]) ?></div></div>
<div class="tw"><table class="tbl"><thead><tr><th>Tanggal Lapor</th><th>Nama Petani</th><th>Alamat Wilayah</th><th>Keluhan &amp; Hama Sasaran</th><th>Lahan</th><th>Status</th><th>Aksi Tindakan</th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td style="font-weight:600;font-size:13px"><?= wib($r['created_at']) ?><small style="display:block;color:var(--mut);font-size:11px"><?= ago($r['created_at']) ?></small></td><td><div class="nm"><?= avatar($r['tfoto'], $r['nama'], 36) ?><div><?= e($r['nama']) ?><br><small style="color:var(--g)"><?= e($r['poktan'] ?? '-') ?></small></div></div></td><td style="font-size:13px;font-weight:500;max-width:170px"><?= e($r['alamat']) ?></td>
<td style="max-width:280px"><b style="font:600 15px Outfit,Inter,system-ui,sans-serif"><?= e($r['nama_hama']) ?></b><div style="color:var(--mut);font-size:12.5px;margin-top:2px"><?= e(mb_strimwidth($r['keluhan'], 0, 55, '…')) ?></div></td>
<td style="font-size:12.5px"><?= e($r['nama_lahan'] ?: ($r['lahan_teks'] ?: '-')) ?></td>
<td><span class="badge <?= $tab === 'selesai' ? '' : 'wait' ?>"><?= $tab === 'selesai' ? 'Selesai' : 'Menunggu Respons' ?></span></td>
<td><a class="btn sm" href="?tab=<?= $tab ?>&id=<?= $r['id'] ?>"><?= $tab === 'selesai' ? 'Lihat' : icon('reply', 13) . ' Respons' ?></a></td></tr>
<?php endforeach; if (!$list) echo '<tr><td colspan="7" style="text-align:center;color:var(--mut);padding:30px">Tidak ada laporan.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, 'tab=' . $tab . ($qs !== '' ? '&q=' . urlencode($qs) : '')) ?></div>
<?php if ($r = row('SELECT l.*, t.nama, t.no_hp, t.alamat, p.nama poktan,
    lh.nama_lahan, lh.jenis_lahan, lh.luas as lahan_luas, lh.satuan_luas,
    COALESCE(k_tan.nama, (SELECT k.nama FROM lahan x JOIN tanaman t2 ON t2.lahan_id=x.id JOIN komoditas k ON k.id=t2.komoditas_id WHERE x.petani_id=t.id GROUP BY k.id, k.nama ORDER BY SUM(COALESCE(t2.luas_ditanami, x.luas)) DESC LIMIT 1)) komoditas
    FROM laporan_hama l
    JOIN users t ON t.id=l.petani_id
    LEFT JOIN poktan p ON p.id=t.poktan_id
    LEFT JOIN lahan lh ON lh.id=l.lahan_id
    LEFT JOIN tanaman tn ON tn.id=l.tanaman_id
    LEFT JOIN komoditas k_tan ON k_tan.id=tn.komoditas_id
    WHERE l.id=?', [(int)($_GET['id'] ?? 0)])):
$done = $r['status'] === 'selesai';
$responses = rows('SELECT rl.*, u.nama ppl_nama FROM respon_laporan rl LEFT JOIN users u ON u.id=rl.ppl_id WHERE rl.laporan_id=? ORDER BY rl.created_at ASC', [$r['id']]);
?>
<div class="drawer-bg" data-close="<?= $self ?>"><form class="drawer" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
<header><div><div class="eyebrow" style="font-size:10px">Tindak Lanjut Laporan</div><h2 style="font-size:22px;margin-top:6px">Form Respons &amp; Rekomendasi PPL</h2><small style="color:var(--mut)">Kirimkan instruksi teknis penanganan hama langsung ke akun petani pelapor</small></div><span class="badge <?= $done ? '' : 'g' ?>" style="white-space:nowrap">● <?= $done ? 'Selesai' : 'Menunggu Tindak Lanjut' ?></span></header>
<section><div style="display:flex;justify-content:space-between;font:600 12px Outfit,Inter,system-ui,sans-serif"><span>Foto Bukti Tanaman / Lapangan</span><small style="color:var(--mut);font-weight:400"><?= date('d M Y, H:i', strtotime($r['created_at'])) ?> WIB</small></div>
<?php if ($r['foto']): ?><img class="pic" src="<?= e(foto_url($r['foto'], 'laporan')) ?>" alt="Bukti"><?php else: ?><div class="drop" style="margin:8px 0">Petani tidak melampirkan foto</div><?php endif ?>
<h3 style="font-size:15px;margin:16px 0 10px">Detail Informasi Laporan</h3>
<div class="box kv">
<div><small>Kelompok Tani</small><b><?= e($r['poktan'] ?? '-') ?></b></div>
<div><small>Pelapor / Petani</small><b><?= e($r['nama']) ?></b></div>
<div><small>Lahan</small><b><?= e($r['nama_lahan'] ?: ($r['lahan_teks'] ?: '-')) ?></b></div>
<div><small>Komoditas</small><b><?= e($r['komoditas'] ?? '-') ?></b></div>
<div><small>Luas Terdampak</small><span class="badge wait" style="border-radius:4px"><?= num($r['luas_terdampak']) ?> Ha</span></div>
<div><small>Nama Hama</small><b><?= e($r['nama_hama']) ?></b></div>
</div>

<h3 style="font-size:13px;margin:18px 0 6px">Keluhan Oleh Petani</h3>
<p style="line-height:1.6;color:#2a3550;margin:0 0 18px"><?= nl2br(e($r['keluhan'])) ?></p>

<?php if (!empty($r['catatan_ketua'])): ?>
<h3 style="font-size:13px;margin:18px 0 6px;color:var(--gd)">Catatan / Validasi Ketua Poktan</h3>
<div class="box" style="background:#fefbf3;border:1px solid #fed7aa;line-height:1.6;margin-bottom:18px"><?= nl2br(e($r['catatan_ketua'])) ?></div>
<?php endif ?>

<?php if ($responses): ?>
<h3 style="font-size:14px;margin:18px 0 8px;color:var(--gd)">Riwayat Balasan PPL (<?= count($responses) ?>)</h3>
<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:18px">
<?php foreach ($responses as $resp): ?>
<div class="box" style="padding:10px 14px;background:#f8fafc;border-left:3px solid var(--g)">
  <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--mut);margin-bottom:4px">
    <b><?= e($resp['ppl_nama'] ?: 'PPL') ?></b>
    <span><?= wib($resp['created_at']) ?></span>
  </div>
  <p style="margin:0;font-size:13px;line-height:1.5"><?= nl2br(e($resp['isi'])) ?></p>
</div>
<?php endforeach ?>
</div>
<?php endif ?>

<?php if (!$done): ?>
<h3 style="font-size:15px;margin:0 0 4px">Instruksi Penanganan &amp; Rekomendasi Dosis</h3>
<small style="color:var(--mut)">Tuliskan langkah pengendalian mekanis/hayati/kimiawi serta takaran dosis yang dianjurkan untuk petani.</small>
<div class="inp bx" style="margin-top:8px;flex-direction:column;align-items:stretch;padding:0 14px"><small style="padding-top:8px;font-weight:600;color:var(--mut)">Karakter: <span id="cc">0</span>/1000</small><textarea name="respons" maxlength="1000" required oninput="document.getElementById('cc').textContent=this.value.length" placeholder="Contoh: Lakukan penyemprotan insektisida berbahan aktif emamektin benzoat dosis 1.5 ml/liter air pada sore hari saat ulat mulai aktif keluar dari pelepah. Bersihkan gulma di sekitar pematang..." style="min-height:130px"></textarea></div>
<div class="box" style="margin-top:16px;display:flex;gap:10px;background:#eefaf0"><span style="color:var(--gd)"><?= icon('shield', 18) ?></span><div style="font-size:12.5px"><b>Notifikasi Petani</b><br>Instruksi akan langsung dikirimkan ke Halaman Notifikasi Di Ponsel Milik <?= e($r['nama']) ?>.</div></div><?php endif ?>
</section>
<footer><a class="btn ghost" href="<?= $self ?>"<?= $done ? ' style="flex:1;text-align:center"' : '' ?>>Tutup</a><?php if (!$done): ?><button class="btn lg" style="width:auto;flex:1">Kirim Respons &amp; Tandai Selesai</button><?php endif ?></footer></form></div><?php endif; layout_end();
