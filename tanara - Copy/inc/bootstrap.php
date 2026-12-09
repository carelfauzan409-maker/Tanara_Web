<?php
declare(strict_types=1);
if (!defined("NO_SESSION")) session_start();
date_default_timezone_set('Asia/Jakarta');
$docroot = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
define('BASE', $docroot !== '' && str_starts_with($root, $docroot) ? substr($root, strlen($docroot)) : '');
define('ROOT', $root);

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function redir(string $u): never { while (ob_get_level()) ob_end_clean(); header('Location: ' . $u); exit; }
function go(string $p): never { redir(url($p)); }

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require ROOT . '/config.php';
        try {
            $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => true,
            ]);
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('<h3>Database belum terhubung</h3><p>Pastikan MySQL di XAMPP aktif, lalu import <code>sql/tanara.sql</code> dan cek <code>config.php</code>.</p>');
        }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function is_post(): bool {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(419); exit('Sesi kedaluwarsa, muat ulang halaman.'); }
    return true;
}
function flash(?string $m = null, string $t = 'ok') { if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

function me(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=? AND status="aktif"', [$_SESSION['uid']]) : null;
    return $u;
}
function require_role(array $roles): array {
    $u = me();
    if (!$u) go('login.php?role=' . ($roles[0] === 'admin' ? 'admin' : $roles[0]));
    if (!in_array($u['role'], $roles, true)) go(home_of($u['role']));
    return $u;
}
function home_of(string $r): string { return ['admin' => 'admin/dashboard.php', 'ppl' => 'ppl/dashboard.php', 'gapoktan' => 'gapoktan/dashboard.php'][$r] ?? 'index.php'; }

function initials(string $n): string {
    $w = preg_split('/[\s,.]+/', trim($n), -1, PREG_SPLIT_NO_EMPTY);
    return strtoupper(mb_substr($w[0] ?? '?', 0, 1) . mb_substr($w[1] ?? '', 0, 1));
}
function foto_url(?string $path, string $sub = 'avatars'): ?string {
    if (!$path) return null;
    $path = trim($path);
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
    if (str_starts_with($path, 'uploads/')) {
        if (is_file(ROOT . '/' . $path)) return url($path);
        if (is_file(dirname(ROOT) . '/api_tanara/' . $path)) {
            $baseParent = dirname(BASE);
            return ($baseParent === '/' || $baseParent === '\\' ? '' : $baseParent) . '/api_tanara/' . $path;
        }
        return url($path);
    }
    if (is_file(ROOT . "/uploads/$sub/$path")) return url("uploads/$sub/$path");
    if (is_file(dirname(ROOT) . "/api_tanara/uploads/$sub/$path")) {
        $baseParent = dirname(BASE);
        return ($baseParent === '/' || $baseParent === '\\' ? '' : $baseParent) . "/api_tanara/uploads/$sub/$path";
    }
    return url("uploads/$sub/$path");
}
function avatar(?string $foto, string $nama, int $s = 38, string $cls = ''): string {
    $src = $foto ? foto_url($foto, 'avatars') : null;
    if ($src)
        return '<img class="av ' . $cls . '" style="width:' . $s . 'px;height:' . $s . 'px;object-fit:cover" src="' . e($src) . '" alt="">';
    return '<span class="av ini ' . $cls . '" style="width:' . $s . 'px;height:' . $s . 'px">' . e(initials($nama)) . '</span>';
}
function upload_image(array $f, string $dir, int $maxMB = 2): ?string {
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK || $f['size'] > $maxMB * 1048576) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if (!$ext) return null;
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], ROOT . "/uploads/$dir/$name") ? $name : null;
}
function wib(string $d): string {
    $t = strtotime($d); $diff = time() - $t;
    if (date('Y-m-d', $t) === date('Y-m-d')) return 'Hari ini, ' . date('H:i', $t) . ' WIB';
    if (date('Y-m-d', $t) === date('Y-m-d', strtotime('-1 day'))) return 'Kemarin, ' . date('H:i', $t) . ' WIB';
    return tgl($d) . ', ' . date('H:i', $t) . ' WIB';
}
function tgl(string $d): string { $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; $t = strtotime($d); return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t); }
function num($n, int $d = 1): string { return rtrim(rtrim(number_format((float)$n, $d, '.', ','), '0'), '.') ?: '0'; }

function icon(string $n, int $s = 18): string {
    static $p = [
        'dash' => '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'sprout' => '<path d="M7 20h10M10 20c5.5-2.5.8-6.4 3-10M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8zM14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"/>',
        'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M10 9H8M16 13H8M16 17H8"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'lock' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'at' => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'trash' => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'arrow' => '<path d="M5 12h14m-7-7 7 7-7 7"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'reply' => '<path d="m9 17-5-5 5-5"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/>',
        'uplus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'cam' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3"/>',
        'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'cal' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'idcard' => '<rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4M5.5 16.5c.6-1 1.5-1.5 2.5-1.5s1.9.5 2.5 1.5"/>',
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'ucog' => '<circle cx="9" cy="7" r="4"/><path d="M3 21v-2a4 4 0 0 1 4-4h3"/><circle cx="18" cy="17" r="2.2"/><path d="M18 12.8v1M18 20.2v1M21.6 14.9l-.9.5M15.3 19.6l-.9.5M21.6 19.1l-.9-.5M15.3 14.4l-.9-.5"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'xcircle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
        'ccheck' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'foldx' => '<path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/><path d="m9.5 10.5 5 5M14.5 10.5l-5 5"/>',
        'ucheck' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($p[$n] ?? '') . '</svg>';
}

function menu_for(string $role): array {
    return match ($role) {
        'admin' => [['admin/dashboard.php', 'Dashboard', 'dash'], ['profil.php', 'Profil Admin', 'user'], ['admin/pengguna.php', 'Manajemen Pengguna', 'users'], ['admin/komoditas.php', 'Data Komoditas', 'sprout']],
        'ppl' => [['ppl/dashboard.php', 'Dashboard', 'dash'], ['profil.php', 'Profil PPL', 'user'], ['ppl/petani.php', 'Data Petani Dan Lahan', 'user'], ['ppl/laporan.php', 'Respons Laporan Hama', 'file'], ['ppl/kunjungan.php', 'Pencatatan Kunjungan', 'file']],
        default => [['gapoktan/dashboard.php', 'Dashboard', 'dash'], ['profil.php', 'Profil Gapoktan', 'user'], ['gapoktan/verifikasi.php', 'Verifikasi Ketua Poktan', 'ucheck'], ['gapoktan/poktan.php', 'Monitoring Poktan', 'users'], ['gapoktan/petani.php', 'Data Petani Dan Lahan', 'ucheck'], ['gapoktan/laporan.php', 'Laporan Hama', 'file']],
    };
}

function layout_start(string $title, string $active, array $roles = ['admin', 'ppl', 'gapoktan']): array {
    $u = require_role($roles);
    ob_start();
    $gp = $u['role'] === 'gapoktan';
    $GLOBALS['_gp_layout'] = $gp;
    if ($gp) {
        $avSrc = !empty($u['foto']) ? foto_url($u['foto'], 'avatars') : null;
        $ini = e(initials($u['nama']));
        $avHtml = $avSrc
            ? '<img class="user-avatar" src="' . e($avSrc) . '" alt="" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'inline-flex\'">'
              . '<span class="user-avatar-ini" style="display:none">' . $ini . '</span>'
            : '<span class="user-avatar-ini">' . $ini . '</span>';
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . ' · TANARA</title>' . gapoktan_head_assets() . '</head><body class="gp-app">';
        echo '<header class="dash-header"><div class="header-brand"><button type="button" id="menuToggle" class="btn-menu" aria-label="Buka menu">' . icon('menu', 22) . '</button></div>'
            . '<div class="header-user-area"><div class="user-info"><div class="user-name">' . e($u['nama']) . '</div><div class="user-role">Ketua Gapoktan Desa Srikaton</div></div>'
            . $avHtml . '</div></header>';
        echo '<div class="dash-layout"><aside class="dash-aside" id="sidebar"><div>'
            . '<a class="aside-brand" href="' . url('gapoktan/dashboard.php') . '"><img src="' . url('assets/img/logo.png') . '" alt="TANARA"><div><h2>TANARA</h2><span>TANI NUSANTARA</span></div></a>'
            . '<div class="menu-label">MENU OPERASIONAL</div><nav class="nav-list">';
        foreach (menu_for('gapoktan') as [$href, $txt, $ic]) {
            echo '<a class="nav-item' . ($active === $href ? ' active' : '') . '" href="' . url($href) . '">' . icon($ic, 16) . '<span>' . e($txt) . '</span></a>';
        }
        echo '</nav></div><div class="aside-foot"><div class="server-status-card"><div class="server-left">' . icon('shield', 18) . '<div><div class="server-title">Server Pertanian</div><div class="server-sub">Tersinkronisasi</div></div></div><div class="status-dot"></div></div>'
            . '<a href="' . url('logout.php') . '" class="aside-logout">' . icon('out', 15) . '<span>Keluar</span></a></div></aside>'
            . '<div class="aside-backdrop" id="asideBackdrop"></div><main class="dash-main">';
        if ($f = flash()) echo '<div class="flash ' . e($f[1]) . '">' . e($f[0]) . '</div>';
        return $u;
    }
    $label = ['admin' => 'Admin', 'ppl' => 'PPL', 'gapoktan' => 'Ketua Gapoktan'][$u['role']];
    $nama2 = $u['role'] === 'admin' ? explode(' ', $u['nama'])[0] : $u['nama'];
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . ' · TANARA</title>' . head_assets() . '</head><body class="app">';
    echo '<header class="top"><button class="burger" onclick="document.body.classList.toggle(\'nav\')" aria-label="Menu">' . icon('menu', 22) . '</button><div class="who"><div class="who-t"><b>' . e($label) . '</b><span>' . e($nama2) . '</span></div>'
        . ($u['foto'] ? avatar($u['foto'], $u['nama'], 34) : '<span class="av-sq">' . icon('user', 18) . '</span>') . '</div></header>';
    echo '<aside class="side"><a class="brand" href="' . url(home_of($u['role'])) . '"><img src="' . url('assets/img/logo.png') . '" alt="TANARA"><div><b>TANARA</b><small>TANI NUSANTARA</small></div></a><div class="side-h">MENU OPERASIONAL</div><nav>';
    foreach (menu_for($u['role']) as [$href, $txt, $ic]) echo '<a class="' . ($active === $href ? 'on' : '') . '" href="' . url($href) . '">' . icon($ic, 17) . '<span>' . e($txt) . '</span></a>';
    echo '</nav><div class="sync"><span>' . icon('shield', 18) . '</span><div><b>Server Pertanian</b><small>Tersinkronisasi</small></div><i></i></div><a class="logout" href="' . url('logout.php') . '">' . icon('out', 16) . ' Keluar</a></aside><main class="main">';
    if ($f = flash()) echo '<div class="flash ' . e($f[1]) . '">' . e($f[0]) . '</div>';
    return $u;
}
function layout_end(): void {
    if (!empty($GLOBALS['_gp_layout'])) {
        $jsVer = @filemtime(ROOT . '/assets/js/gapoktan.js') ?: 1;
        echo '</main></div><div id="toast" class="toast" role="status" aria-live="polite"></div><script src="' . url('assets/js/gapoktan.js?v=' . $jsVer) . '"></script></body></html>';
        return;
    }
    $jsVer = @filemtime(ROOT . '/assets/js/app.js') ?: 1;
    echo '</main><div id="toast" class="toast" role="status" aria-live="polite"></div><script src="' . url('assets/js/app.js?v=' . $jsVer) . '"></script></body></html>';
}
function gapoktan_head_assets(): string {
    $cssVer = @filemtime(ROOT . '/assets/css/gapoktan.css') ?: 1;
    return '<link rel="icon" href="' . url('assets/img/logo-gapoktan.png') . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&family=Poppins:wght@700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="' . url('assets/css/gapoktan.css?v=' . $cssVer) . '">';
}
function gapoktan_pager(int $total, int $per, int $page, string $qs = '', string $noun = ''): string {
    $pages = max(1, (int)ceil($total / $per));
    $a = $total ? ($page - 1) * $per + 1 : 0;
    $b = min($total, $page * $per);
    $info = $total
        ? 'Menampilkan <b>' . $a . ($b > $a ? ' - ' . $b : '') . '</b> dari <b>' . $total . '</b>' . ($noun !== '' ? ' ' . e($noun) : '')
        : 'Tidak ada data';
    $l = fn($p, $t, $c = '') => '<a class="' . $c . '" href="?' . $qs . ($qs ? '&' : '') . 'p=' . $p . '">' . $t . '</a>';
    $pgHtml = $page > 1 ? $l($page - 1, 'Sebelumnya') : '<a class="dis">Sebelumnya</a>';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) $pgHtml .= $l($i, (string)$i, $i === $page ? 'cur' : '');
        elseif (abs($i - $page) === 2) $pgHtml .= '<span style="padding:0 4px;color:var(--muted)">…</span>';
    }
    $pgHtml .= $page < $pages ? $l($page + 1, 'Berikutnya') : '<a class="dis">Berikutnya</a>';
    return '<div class="table-pagination-footer"><div class="page-info">' . $info . '</div><div class="pager">' . $pgHtml . '</div></div>';
}
function head_assets(): string {
    $cssVer = @filemtime(ROOT . '/assets/css/style.css') ?: 1;
    return '<link rel="icon" href="' . url('assets/img/logo.png') . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&family=Outfit:wght@500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="' . url('assets/css/style.css?v=' . $cssVer) . '">';
}
function pager(int $total, int $per, int $page, string $qs = '', string $noun = ''): string {
    $pages = max(1, (int)ceil($total / $per)); $a = $total ? ($page - 1) * $per + 1 : 0; $b = min($total, $page * $per);
    $o = '<div class="pager"><span>Menampilkan <b>' . $a . ($b > $a ? '–' . $b : '') . '</b> dari <b>' . $total . '</b>' . ($noun !== '' ? ' ' . e($noun) : '') . '</span><div class="pg">';
    $l = fn($p, $t, $c = '') => '<a class="' . $c . '" href="?' . $qs . ($qs ? '&' : '') . 'p=' . $p . '">' . $t . '</a>';
    $o .= $page > 1 ? $l($page - 1, 'Sebelumnya') : '<a class="dis">Sebelumnya</a>';
    for ($i = 1; $i <= $pages; $i++) if ($i === 1 || $i === $pages || abs($i - $page) <= 1) $o .= $l($i, (string)$i, $i === $page ? 'cur' : ''); elseif (abs($i - $page) === 2) $o .= '<span>…</span>';
    return $o . ($page < $pages ? $l($page + 1, 'Berikutnya') : '<a class="dis">Berikutnya</a>') . '</div></div>';
}
function page_no(): int { return max(1, (int)($_GET['p'] ?? 1)); }
function modal_open(string $closeUrl, string $cls = ''): void { echo '<div class="mbg" data-close="' . e($closeUrl) . '"><div class="modal ' . $cls . '"><a class="x" href="' . e($closeUrl) . '" aria-label="Tutup">' . icon('x', 16) . '</a>'; }
function modal_close(): void { echo '</div></div>'; }
function search_box(string $ph, string $name = 'q', array $keep = []): void {
    echo '<form class="search" method="get">' . icon('search', 16) . '<input name="' . $name . '" value="' . e($_GET[$name] ?? '') . '" placeholder="' . e($ph) . '">';
    foreach ($keep as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    echo '</form>';
}
function ago(string $d): string { $s = time() - strtotime($d); if ($s < 3600) return max(1, (int)($s / 60)) . ' menit lalu'; if ($s < 86400) return (int)($s / 3600) . ' jam lalu'; return (int)($s / 86400) . ' hari lalu'; }

// Tautan WhatsApp dari nomor tersimpan, mis. "+62 812-3456-7890" -> https://wa.me/6281234567890
function wa_url(?string $hp): string { $d = preg_replace('/\D/', '', (string)$hp); $d = preg_replace('/^0/', '62', (string)$d); return 'https://wa.me/' . $d; }

// Memproses pengajuan akun Poktan. Dipakai halaman Verifikasi Gapoktan dan antrean Admin (override).
// Mengembalikan [berhasil, pesan]. Semua langkah berjalan dalam satu transaksi, baris pengajuan dikunci
// (FOR UPDATE) agar tidak bisa diproses dua kali, dan setiap tindakan dicatat di tabel verifikasi_poktan.
function verifikasi_poktan(int $poktanId, string $aksi, array $by, bool $wa = false, string $catatan = ''): array {
    if (!in_array($by['role'] ?? '', ['gapoktan', 'admin'], true) || !in_array($aksi, ['validasi', 'tolak'], true)) return [false, 'Tindakan tidak diizinkan.'];
    $catatan = trim($catatan);
    if (mb_strlen($catatan) > 500) return [false, 'Catatan maksimal 500 karakter.'];
    if ($aksi === 'validasi' && $by['role'] === 'gapoktan' && !$wa) return [false, 'Centang konfirmasi bahwa Anda sudah menghubungi pendaftar sebelum memvalidasi.'];
    if ($aksi === 'tolak' && mb_strlen($catatan) < 5) return [false, 'Isi alasan penolakan/koreksi (minimal 5 karakter).'];
    $ok = $aksi === 'validasi'; $pdo = db();
    try {
        $pdo->beginTransaction();
        $p = row('SELECT id, nama, ketua_id FROM poktan WHERE id=? AND status="menunggu" FOR UPDATE', [$poktanId]);
        if (!$p || !$p['ketua_id']) { $pdo->rollBack(); return [false, 'Pengajuan tidak ditemukan atau sudah diproses.']; }
        q('UPDATE poktan SET status=?, ditinjau_at=NOW(), catatan_verifikasi=? WHERE id=?', [$ok ? 'aktif' : 'ditolak', $catatan !== '' ? $catatan : null, $poktanId]);
        q('UPDATE users SET status=? WHERE id=? AND role="ketua_poktan" AND status="menunggu"', [$ok ? 'aktif' : 'ditolak', $p['ketua_id']]);
        q('INSERT INTO verifikasi_poktan (poktan_id, ketua_id, verifikator_id, aksi, catatan, konfirmasi_wa, ip) VALUES (?,?,?,?,?,?,?)',
          [$poktanId, $p['ketua_id'], $by['id'], $aksi, $catatan !== '' ? $catatan : null, $wa ? 1 : 0, substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)]);
        if ($ok) q('INSERT INTO notifikasi (user_id, judul, isi) VALUES (?,?,?)', [$p['ketua_id'], 'Akun Poktan divalidasi', 'Pengajuan ' . $p['nama'] . ' telah divalidasi. Selamat datang di TANARA.']);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [false, 'Gagal menyimpan verifikasi. Coba lagi.'];
    }
    return [true, $ok ? 'Pengajuan divalidasi. Akun ketua poktan kini aktif.' : 'Pengajuan ditolak dan dicatat dalam sistem.'];
}
