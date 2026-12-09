<?php
// Fungsi bantu fitur Lupa Password. Dipakai oleh lupa-password.php dan reset-password.php.
// Alur: (1) nomor HP/WhatsApp terdaftar -> (2) kode OTP 6 digit -> (3) buat password baru.
// Token reset dibuat di server setelah OTP benar, disimpan di sesi browser yang sama (bukan di URL).

const RESET_TTL_MENIT = 10;      // masa berlaku token setelah verifikasi berhasil
const RESET_JENDELA_MENIT = 15;  // jendela waktu penghitungan percobaan gagal
const RESET_MAX_GAGAL_USER = 5;  // maks. gagal per username dalam jendela waktu
const RESET_MAX_GAGAL_IP = 15;   // maks. gagal per alamat IP dalam jendela waktu

function portal_role(): string {
    return in_array($_GET['role'] ?? '', ['admin', 'ppl', 'gapoktan'], true) ? $_GET['role'] : 'admin';
}

function portal_nama(string $role): string {
    return ['admin' => 'Admin Portal', 'ppl' => 'PPL Portal', 'gapoktan' => 'Gapoktan Portal'][$role] ?? 'Admin Portal';
}

// Samakan format nomor HP: "+62 812-3456-7890", "0812 3456 7890", "6281234567890" -> "6281234567890"
function hp_normal(?string $hp): string {
    $d = preg_replace('/\D/', '', (string)$hp);
    if ($d === '') return '';
    if (str_starts_with($d, '0')) return '62' . substr($d, 1);
    if (str_starts_with($d, '8')) return '62' . $d;
    return $d;
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function reset_terkunci(string $username): bool {
    $w = RESET_JENDELA_MENIT;
    $perUser = (int)val("SELECT COUNT(*) FROM password_reset_gagal WHERE username=? AND created_at > DATE_SUB(NOW(), INTERVAL $w MINUTE)", [$username]);
    $perIp = (int)val("SELECT COUNT(*) FROM password_reset_gagal WHERE ip=? AND created_at > DATE_SUB(NOW(), INTERVAL $w MINUTE)", [client_ip()]);
    return $perUser >= RESET_MAX_GAGAL_USER || $perIp >= RESET_MAX_GAGAL_IP;
}

function reset_catat_gagal(string $username): void {
    q('INSERT INTO password_reset_gagal (username, ip) VALUES (?,?)', [mb_substr($username, 0, 50), client_ip()]);
    q('DELETE FROM password_reset_gagal WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
}

// Verifikasi berhasil -> terbitkan token sekali pakai, simpan di sesi.
function reset_buat_token(array $u, string $role): void {
    $token = bin2hex(random_bytes(32));
    q('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
    q('INSERT INTO password_resets (user_id, token_hash, ip, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL ' . RESET_TTL_MENIT . ' MINUTE))',
      [$u['id'], hash('sha256', $token), client_ip()]);
    q('DELETE FROM password_reset_gagal WHERE username=?', [$u['username']]);
    session_regenerate_id(true);
    $_SESSION['reset'] = ['token' => $token, 'role' => $role];
}

// Mengembalikan data user bila sesi reset masih sah (token cocok, belum dipakai, belum kedaluwarsa), selain itu null.
function reset_user_sah(string $role): ?array {
    $r = $_SESSION['reset'] ?? null;
    if (!is_array($r) || ($r['role'] ?? '') !== $role || !is_string($r['token'] ?? null)) return null;
    return row('SELECT u.* FROM password_resets p JOIN users u ON u.id=p.user_id
                WHERE p.token_hash=? AND p.used_at IS NULL AND p.expires_at>NOW() AND u.role=? AND u.status="aktif"',
               [hash('sha256', $r['token']), $role]);
}

// ---------- OTP ----------
const OTP_TTL_MENIT = 5;       // masa berlaku kode OTP
const OTP_COOLDOWN_DETIK = 120; // jeda minimal sebelum boleh kirim ulang
const OTP_MAX_SALAH = 5;       // maks. salah ketik per kode
const OTP_MAX_KIRIM_JAM = 5;   // maks. kirim OTP per akun per jam

function otp_cfg(string $k, $default = '') { static $c; $c ??= (require ROOT . '/config.php'); return $c[$k] ?? $default; }

// Tampilan nomor: 6281234567890 -> "+62 812-3456-7890"
function hp_tampil(string $hp62): string {
    $n = substr($hp62, 2);
    return '+62 ' . substr($n, 0, 3) . '-' . substr($n, 3, 4) . '-' . substr($n, 7);
}

function otp_cari_user(string $role, string $hp): ?array {
    foreach (rows('SELECT * FROM users WHERE role=? AND no_hp IS NOT NULL AND no_hp<>""', [$role]) as $u) {
        if (hash_equals(hp_normal($u['no_hp']), $hp)) return $u;
    }
    return null;
}

function otp_hash(int $uid, string $kode): string { return hash_hmac('sha256', $uid . ':' . $kode, 'tanara-otp|' . ROOT); }

// Sisa detik sebelum boleh kirim ulang.
function otp_sisa_cooldown(int $uid): int {
    $t = val('SELECT MAX(UNIX_TIMESTAMP(created_at)) FROM password_otp WHERE user_id=?', [$uid]);
    return $t ? max(0, OTP_COOLDOWN_DETIK - (time() - (int)$t)) : 0;
}

// Kirim pesan WhatsApp/OTP sesuai mode di config.php. Mengembalikan true bila berhasil.
function otp_antar(string $hp62, string $kode): bool {
    $pesan = "*TANARA* - Kode OTP reset password Anda: *$kode*\nBerlaku " . OTP_TTL_MENIT . " menit. Jangan berikan kode ini kepada siapa pun.";
    if (otp_cfg('otp_mode', 'demo') === 'fonnte') {
        $tok = (string)otp_cfg('fonnte_token');
        if ($tok === '' || !function_exists('curl_init')) return false;
        $ch = curl_init('https://api.fonnte.com/send');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $tok],
            CURLOPT_POSTFIELDS => ['target' => $hp62, 'message' => $pesan, 'countryCode' => '62']]);
        $res = curl_exec($ch); curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        return is_array($j) && !empty($j['status']);
    }
    $_SESSION['otp_demo'] = $kode; // mode demo: ditampilkan di layar
    return true;
}

// Buat + kirim OTP. Mengembalikan pesan error atau null bila sukses.
function otp_kirim(array $u, string $role, string $hp62): ?string {
    $_SESSION['otp'] = ['uid' => (int)$u['id'], 'role' => $role, 'hp' => $hp62];
    if (otp_sisa_cooldown((int)$u['id']) > 0) return 'Mohon tunggu sebelum meminta kode baru.';
    $n = (int)val('SELECT COUNT(*) FROM password_otp WHERE user_id=? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)', [$u['id']]);
    if ($n >= OTP_MAX_KIRIM_JAM) return 'Terlalu sering meminta kode OTP. Coba lagi dalam 1 jam.';
    $kode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    q('UPDATE password_otp SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
    q('INSERT INTO password_otp (user_id, otp_hash, ip, expires_at) VALUES (?,?,?,DATE_ADD(NOW(), INTERVAL ' . OTP_TTL_MENIT . ' MINUTE))',
      [$u['id'], otp_hash((int)$u['id'], $kode), client_ip()]);
    if (!otp_antar($hp62, $kode)) {
        q('UPDATE password_otp SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
        return 'Gagal mengirim kode OTP ke WhatsApp. Silakan coba lagi atau hubungi admin.';
    }
    session_regenerate_id(true);
    return null;
}

// Data sesi OTP yang masih sah (untuk halaman verifikasi) atau null.
function otp_sesi(string $role): ?array {
    $s = $_SESSION['otp'] ?? null;
    if (!is_array($s) || ($s['role'] ?? '') !== $role) return null;
    $u = row('SELECT * FROM users WHERE id=? AND role=? AND status="aktif"', [$s['uid'], $role]);
    return $u ? ['user' => $u, 'hp' => $s['hp']] : null;
}

// Periksa kode. Mengembalikan pesan error atau null bila benar (token reset langsung diterbitkan).
function otp_periksa(array $u, string $role, string $kode): ?string {
    if (!preg_match('/^\d{6}$/', $kode)) return 'Masukkan 6 digit kode OTP.';
    $o = row('SELECT * FROM password_otp WHERE user_id=? AND used_at IS NULL ORDER BY id DESC LIMIT 1', [$u['id']]);
    if (!$o) return 'Kode OTP tidak aktif. Silakan kirim ulang kode.';
    if (strtotime($o['expires_at']) < time()) return 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.';
    if ((int)$o['attempts'] >= OTP_MAX_SALAH) return 'Terlalu banyak salah memasukkan kode. Silakan kirim ulang kode.';
    if (!hash_equals($o['otp_hash'], otp_hash((int)$u['id'], $kode))) {
        q('UPDATE password_otp SET attempts=attempts+1 WHERE id=?', [$o['id']]);
        usleep(300000);
        $sisa = OTP_MAX_SALAH - (int)$o['attempts'] - 1;
        return $sisa > 0 ? "Kode OTP salah. Sisa percobaan: $sisa." : 'Kode OTP salah. Silakan kirim ulang kode.';
    }
    q('UPDATE password_otp SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$u['id']]);
    unset($_SESSION['otp'], $_SESSION['otp_demo']);
    reset_buat_token($u, $role);
    return null;
}

// Indikator 3 langkah. $aktif: 1 = Identitas, 2 = Verifikasi OTP, 3 = Sandi Baru.
function reset_stepper(int $aktif): string {
    $l = [1 => 'Identitas', 2 => 'Verifikasi OTP', 3 => 'Sandi Baru'];
    $h = '<div class="stp">';
    foreach ($l as $i => $t) {
        $c = $i < $aktif ? 'done' : ($i === $aktif ? 'on' : '');
        $h .= '<div class="st ' . $c . '"><span class="dot">' . ($i < $aktif ? icon('check', 14) : $i) . '</span><small>' . $t . '</small></div>';
        if ($i < 3) $h .= '<i class="ln ' . ($i < $aktif ? 'done' : '') . '"></i>';
    }
    return $h . '</div>';
}
