<?php
require __DIR__ . '/../inc/bootstrap.php';
$u = layout_start('Dashboard Admin', 'admin/dashboard.php', ['admin']);
if (is_post() && isset($_POST['aktif'])) {
    [$ok, $msg] = verifikasi_poktan((int)$_POST['aktif'], 'validasi', $u, false, 'Disahkan oleh Super Admin');
    flash($ok ? 'Akun Poktan berhasil disahkan dan diaktifkan.' : $msg, $ok ? 'ok' : 'err'); go('admin/dashboard.php');
}
$tot = (int)val('SELECT COUNT(*) FROM users WHERE role<>"admin"');
$lahan = (float)val('SELECT COALESCE(SUM(luas),0) FROM lahan');
$wait = (int)val('SELECT COUNT(*) FROM poktan WHERE status="menunggu"');
$lap = (int)val('SELECT COUNT(*) FROM laporan_hama');
// pertumbuhan 6 bulan
$bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; $series = [];
for ($i = 5; $i >= 0; $i--) { $d = strtotime("first day of -$i month"); $series[] = [$bln[(int)date('n', $d)], (int)val('SELECT COUNT(*) FROM users WHERE role<>"admin" AND DATE_FORMAT(created_at,"%Y-%m")=?', [date('Y-m', $d)])]; }
$max = max(1, ...array_column($series, 1)); $pts = [];
foreach ($series as $i => [$l, $v]) $pts[] = [30 + $i * 116, 190 - ($v / $max) * 150, $v];
$path = 'M' . $pts[0][0] . ',' . $pts[0][1];
for ($i = 1; $i < 6; $i++) { $mx = ($pts[$i - 1][0] + $pts[$i][0]) / 2; $path .= " C$mx," . $pts[$i - 1][1] . " $mx," . $pts[$i][1] . ' ' . $pts[$i][0] . ',' . $pts[$i][1]; }
// komoditas
$kom = rows('SELECT k.nama, SUM(COALESCE(t.luas_ditanami, l.luas)) luas FROM tanaman t JOIN komoditas k ON k.id=t.komoditas_id JOIN lahan l ON l.id=t.lahan_id GROUP BY k.id, k.nama ORDER BY luas DESC LIMIT 4');
$cols = ['#006b1f', '#3a9a45', '#6fb673', '#9be59f'];
// antrean
$qs = trim($_GET['q'] ?? ''); $per = 4; $pg = page_no();
$w = 'p.status="menunggu"' . ($qs !== '' ? ' AND (u.nama LIKE :q OR p.nama LIKE :q)' : ''); $par = $qs !== '' ? ['q' => "%$qs%"] : [];
$cnt = (int)val("SELECT COUNT(*) FROM poktan p LEFT JOIN users u ON u.id=p.ketua_id WHERE $w", $par);
$queue = rows("SELECT p.id, p.nama poktan, p.created_at, u.nama ketua, u.no_hp FROM poktan p LEFT JOIN users u ON u.id=p.ketua_id WHERE $w ORDER BY p.created_at DESC LIMIT $per OFFSET " . ($pg - 1) * $per, $par);
?>
<div class="head"><div><div class="eyebrow">Desa Srikaton</div><h1>Halo <?= e(explode(' ', $u['nama'])[0]) ?> Admin Sistem Tanara</h1><p>Ringkasan analitik dan kontrol operasional sistem agrikultur Tanara Desa Srikaton.</p></div></div>
<div class="grid g4" style="margin-bottom:22px">
<div class="card stat"><div><small>Total Pengguna<br>Sistem</small><b><?= num($tot, 0) ?></b></div><span class="ico"><?= icon('users', 20) ?></span></div>
<div class="card stat"><div><small>Total Lahan<br>Terdata (Ha)</small><b><?= num($lahan) ?><em>Ha</em></b></div><span class="ico"><?= icon('pin', 20) ?></span></div>
<div class="card stat"><div><small>Menunggu<br>Verifikasi Akun</small><b><?= $wait ?><em>Akun</em></b></div><span class="ico"><?= icon('shield', 20) ?></span></div>
<div class="card stat"><div><small>Total Laporan<br>Sistem</small><b><?= $lap ?></b><div style="margin-top:8px;font-weight:600;color:var(--mut)">Laporan</div></div><span class="ico"><?= icon('file', 20) ?></span></div></div>
<div class="grid" style="grid-template-columns:1.9fr 1fr;margin-bottom:22px">
<div class="card"><h3 style="font-size:18px;color:var(--gd)">Pertumbuhan Pengguna Baru</h3><small style="color:var(--mut)">Tren registrasi petani &amp; pengurus Poktan 6 bulan terakhir</small>
<svg viewBox="0 0 700 250" style="width:100%;margin-top:10px"><defs><linearGradient id="gr" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#4caf50" stop-opacity=".25"/><stop offset="1" stop-color="#4caf50" stop-opacity="0"/></linearGradient></defs>
<?php foreach ([60, 105, 150] as $y): ?><line x1="30" x2="670" y1="<?= $y ?>" y2="<?= $y ?>" stroke="#dbe8ff" stroke-dasharray="4 4"/><?php endforeach ?>
<line x1="30" x2="670" y1="190" y2="190" stroke="#cfd6e4"/><path d="<?= $path ?> L<?= end($pts)[0] ?>,190 L30,190Z" fill="url(#gr)"/><path d="<?= $path ?>" fill="none" stroke="#4caf50" stroke-width="3.5"/>
<?php foreach ($pts as $i => [$x, $y, $v]): ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="5" fill="#fff" stroke="#006b1f" stroke-width="2.5"/><text x="<?= $x ?>" y="<?= $y - 12 ?>" text-anchor="middle" font-size="11" font-weight="700" fill="#006b1f"><?= $v ?></text><text x="<?= $x ?>" y="225" text-anchor="middle" font-size="12" font-weight="<?= $i === 5 ? 700 : 500 ?>" fill="<?= $i === 5 ? '#006b1f' : '#5b667a' ?>"><?= $series[$i][0] ?></text><?php endforeach ?></svg></div>
<div class="card"><div style="display:flex;justify-content:space-between;gap:8px"><div><h3 style="font-size:17px">Sebaran Komoditas Master</h3><small style="color:var(--mut)">Proporsi pemetaan tanaman</small></div><span class="badge" style="background:var(--tint);color:var(--ink);height:fit-content"><?= num($lahan) ?> Ha Total</span></div>
<svg viewBox="0 0 200 200" style="width:200px;display:block;margin:12px auto"><?php $off = 0; $C = 2 * M_PI * 70; foreach ($kom as $i => $k): $f = $lahan ? $k['luas'] / $lahan : 0; ?><circle cx="100" cy="100" r="70" fill="none" stroke="<?= $cols[$i] ?>" stroke-width="26" stroke-dasharray="<?= $f * $C ?> <?= $C ?>" stroke-dashoffset="<?= -$off * $C ?>" transform="rotate(-90 100 100)"/><?php $off += $f; endforeach ?>
<text x="100" y="100" text-anchor="middle" font-size="26" font-weight="700" font-family="Outfit,Inter,system-ui,sans-serif"><?= count($kom) ?></text><text x="100" y="118" text-anchor="middle" font-size="8" fill="#5b667a" font-weight="600">KOMODITAS INTI</text></svg>
<div class="grid g2" style="gap:8px"><?php foreach ($kom as $i => $k): ?><div class="box" style="padding:8px 10px;font-size:11.5px"><b><span style="color:<?= $cols[$i] ?>">●</span> <?= e($k['nama']) ?> (<?= $lahan ? round($k['luas'] / $lahan * 100) : 0 ?>%)</b><br><span style="color:var(--mut)"><?= num($k['luas']) ?> Ha</span></div><?php endforeach ?></div></div></div>
<div class="card" style="padding:0"><div style="padding:20px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><div><h3 style="font-size:19px;color:var(--gd)">Antrean Aktivasi Akun Poktan <span class="badge" style="background:var(--tint);color:var(--ink)"><?= $wait ?> Menunggu</span></h3><small style="color:var(--mut)">Daftar pengajuan registrasi kelompok tani baru yang memerlukan otorisasi Super Admin</small></div><?php search_box('Cari nama ketua / poktan...') ?></div>
<div class="tw"><table class="tbl"><thead><tr><th>Nama Ketua</th><th>Nama Poktan</th><th>Tanggal Pengajuan</th><th class="ac" style="text-align:center">Aksi</th></tr></thead><tbody>
<?php foreach ($queue as $r): ?><tr><td><div class="nm"><?= avatar(null, (string)$r['ketua'], 40) ?><div><?= e($r['ketua']) ?><small>No. HP: <?= e($r['no_hp']) ?></small></div></div></td><td style="font:600 14px Outfit,Inter,system-ui,sans-serif"><?= e($r['poktan']) ?></td><td><?= wib($r['created_at']) ?></td>
<td style="text-align:center"><form method="post"><?= csrf_field() ?><button class="btn sm" name="aktif" value="<?= $r['id'] ?>"><?= icon('check', 13) ?> Sah &amp; Aktifkan</button></form></td></tr>
<?php endforeach; if (!$queue) echo '<tr><td colspan="4" style="text-align:center;color:var(--mut);padding:30px">Tidak ada pengajuan yang menunggu.</td></tr>' ?></tbody></table></div><?= pager($cnt, $per, $pg, $qs !== '' ? 'q=' . urlencode($qs) : '') ?></div>
<?php layout_end();
