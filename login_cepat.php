<?php
// Login cepat untuk demo. Hanya aktif bila config.php: 'mode_demo' => true. Selain itu menjawab 404.
require __DIR__ . '/includes/bootstrap.php';

if (!konfig('mode_demo')) {
    halaman_pesan('Halaman tidak ditemukan (404)', 'Alamat yang Anda buka tidak tersedia.', 404);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan(url('login.php'));
}
csrf_wajib();

const AKUN_CEPAT = ['admin', 'kepala.lab', 'teknisi', 'dosen', 'mahasiswa']; // daftar putih
$akun = post_str('akun');

if (!in_array($akun, AKUN_CEPAT, true)) {
    flash('galat', 'Akun login cepat tidak dikenal.');
    alihkan(url('login.php'));
}
try {
    $p = cari_pengguna($akun); // kata sandi tidak dikirim dari browser; akun dimuat dari tabel pengguna
    if ($p === null) {
        flash('galat', 'Akun demo belum ada. Impor ulang database.sql.');
        alihkan(url('login.php'));
    }
    $galat = cek_akun_boleh_masuk($p, $akun); // akun nonaktif atau terkunci tetap ditolak
    if ($galat !== null) {
        flash('galat', $galat);
        alihkan(url('login.php'));
    }
    selesai_masuk($p, $akun);
} catch (Throwable $ex) {
    flash('galat', pesan_galat($ex));
    alihkan(url('login.php'));
}
