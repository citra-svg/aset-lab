<?php
// Menyajikan foto aset. Berkas disimpan di storage/ (tidak bisa diakses langsung), jadi lewat sini dengan pengecekan izin.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('kelola_aset');

$id = get_int('id');
$nama = (string)nilai('SELECT foto_aset FROM aset WHERE id_aset = ? AND dihapus_pada IS NULL', [$id]);
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nama)) {
    http_response_code(404);
    exit;
}
$berkas = __DIR__ . '/storage/foto_aset/' . $nama;
if (!is_file($berkas)) {
    http_response_code(404);
    exit;
}
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($nama, PATHINFO_EXTENSION)];
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($berkas));
header('Cache-Control: private, max-age=3600');
header('Content-Security-Policy: default-src \'none\'; img-src \'self\'');
readfile($berkas);
