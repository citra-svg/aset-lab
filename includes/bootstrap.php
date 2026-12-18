<?php
// Dimuat di awal setiap halaman.
declare(strict_types=1);
require_once __DIR__ . '/fungsi.php';
require_once __DIR__ . '/auth.php';
date_default_timezone_set((string)konfig('zona_waktu', 'Asia/Jakarta'));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
set_exception_handler(function (Throwable $ex): void {
    // Penangkap terakhir: galat tak terduga tidak pernah tampil mentah.
    catat_galat($ex);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!doctype html><meta charset="utf-8"><title>Galat</title><p style="font-family:system-ui;padding:2rem">Terjadi kesalahan pada sistem. Silakan coba lagi nanti.</p>';
});
require_once __DIR__ . '/tampilan.php';
