# TANARA – Sistem Informasi Pertanian Desa Srikaton (PHP + MySQL / XAMPP)

## Cara menjalankan
1. Salin folder `tanara` ke `C:\xampp\htdocs\` (jadi `C:\xampp\htdocs\tanara`).
2. Buka **XAMPP Control Panel** → Start **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `sql/tanara.sql` → **Go**.
   (Otomatis membuat database `tanara` + tabel + data contoh.)
4. Cek `config.php` bila MySQL Anda memakai password (default XAMPP: user `root`, password kosong).
5. Buka `http://localhost/tanara/`

## Akun contoh
| Portal   | Username      | Password     | Halaman                  |
|----------|---------------|--------------|--------------------------|
| Admin    | admin         | admin123     | /login.php?role=admin    |
| PPL      | RyanNur       | ppl12345     | /login.php?role=ppl      |
| Gapoktan | BudiSetiawan  | gapoktan123  | /login.php?role=gapoktan |

**Ganti semua password contoh sebelum dipakai sungguhan.**

## Struktur
- `index.php` landing publik · `login.php` · `lupa-password.php` + `reset-password.php` (BARU) · `logout.php` · `profil.php` (semua role)
- `admin/` dashboard, pengguna, komoditas · `ppl/` dashboard, petani, laporan, kunjungan
- `gapoktan/` dashboard, verifikasi (BARU), poktan, petani, laporan (BARU, hanya lihat)
- `inc/bootstrap.php` koneksi PDO, sesi, CSRF, layout · `config.php` pengaturan DB
- `sql/tanara.sql` skema + data contoh · `assets/` CSS, JS, logo · `uploads/` foto (avatar, laporan, kegiatan)

## Tabel database
`users` (role: admin/gapoktan/ppl/ketua_poktan/petani) · `poktan` · `komoditas` · `lahan` · `laporan_hama` · `kegiatan`
· `password_resets` + `password_reset_gagal` (lupa password) · `verifikasi_poktan` (log validasi/tolak) · `api_tokens` (token API aplikasi) · `notifikasi` (notifikasi petani)

## Keamanan yang sudah ada
Password di-hash (bcrypt), prepared statement PDO, token CSRF di semua form POST, kontrol akses per role,
validasi tipe/ukuran upload gambar, folder `uploads/` tidak mengeksekusi PHP.

Font (Inter, Outfit, Poppins) dimuat dari Google Fonts — butuh internet; tanpa internet tampil dengan font cadangan.

## Alur verifikasi Ketua Poktan (baru)
1. Ketua poktan mendaftar lewat aplikasi (`POST /api/register_poktan.php`) -> poktan & akun berstatus `menunggu`.
2. Ketua Gapoktan membuka **Verifikasi Ketua Poktan** (`gapoktan/verifikasi.php`), menekan **Validasi**, lalu panel detail terbuka.
3. Verifikator wajib menghubungi pendaftar (tombol Hubungi WhatsApp), lalu mencentang konfirmasi. Tombol **Validasi & Teruskan**
   baru aktif setelah dicentang, dan server tetap menolak bila centang tidak dikirim.
4. **Validasi** -> poktan & akun ketua menjadi `aktif`, notifikasi dikirim. **Tolak** -> status `ditolak`, alasan wajib diisi.
5. Setiap tindakan tercatat di `verifikasi_poktan` (siapa, kapan, IP, sudah konfirmasi WA atau belum).
6. Pendaftar yang ditolak melihat alasannya saat login API (HTTP 403, `status: "ditolak"`), dan dapat mendaftar ulang
   dengan username + password yang sama (data poktan boleh diperbaiki). Admin tetap bisa mengesahkan lewat antrean di dashboard Admin (override).

## Memperbarui database yang sudah berisi data
Jangan import ulang `tanara.sql` (itu menghapus data). Cukup jalankan `sql/migrasi_verifikasi.sql` SEKALI di phpMyAdmin.

## Lupa Password 3 langkah (OTP) — portal Admin, PPL, Gapoktan
1. `lupa-password.php?role=...` -> **Identitas**: isi nomor HP/WhatsApp terdaftar (format `812-3456-7890`).
2. `verifikasi-otp.php?role=...` -> **Verifikasi OTP**: kode 6 digit (berlaku 5 menit, kirim ulang tiap 2 menit, maks. 5 kali salah per kode, maks. 5 kirim per jam). Hanya hash OTP yang disimpan (`password_otp`).
3. `reset-password.php?role=...` -> **Sandi Baru** (min. 8 karakter, huruf + angka). Token sekali pakai, sesi API lama dicabut.
Pengiriman OTP diatur di `config.php`:
- `otp_mode = 'demo'` (default XAMPP): kode tampil di layar (kotak kuning) supaya bisa dites tanpa WhatsApp. **Jangan dipakai di server sungguhan.**
- `otp_mode = 'fonnte'` + isi `fonnte_token`: kode dikirim ke WhatsApp lewat fonnte.com (butuh ekstensi cURL aktif).
Pembatas gagal cari nomor: 5x per nomor / 15x per IP dalam 15 menit.
**Database lama:** jalankan `sql/migrasi_lupa_password.sql` SEKALI (aman diulang). Database baru: import `sql/tanara.sql`.
