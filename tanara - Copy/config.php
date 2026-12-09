<?php
// Pengaturan database XAMPP (default: user root tanpa password).
// Import sql/tanara.sql lewat phpMyAdmin (http://localhost/phpmyadmin) terlebih dahulu.
return [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'tanara',
    'user' => 'root',
    'pass' => '',
    // Pengiriman OTP Lupa Password.
    //  'demo'   : (default, untuk XAMPP/lokal) kode OTP ditampilkan di layar. JANGAN dipakai di server sungguhan.
    //  'fonnte' : kode dikirim lewat WhatsApp via fonnte.com (isi 'fonnte_token').
    'otp_mode' => 'fonnte',
    'fonnte_token' => 'CcpqLyMEZC8fthfwnRKS',
];
