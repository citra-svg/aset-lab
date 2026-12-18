<?php
require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan(url('login.php'));
}
csrf_wajib();
$ganti = post_str('ke') === 'ganti';
try {
    keluar_sekarang();
} catch (Throwable $ex) {
    catat_galat($ex);
}
sesi_mulai();
flash('info', $ganti ? 'Silakan pilih akun lain.' : 'Anda telah keluar.');
alihkan(url('login.php'));
