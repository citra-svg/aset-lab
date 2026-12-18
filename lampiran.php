<?php
// Unduh lampiran peminjaman dengan pemeriksaan kepemilikan dan izin.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_login();
$id = get_int('id');
$l = baris("SELECT l.*, p.id_peminjam FROM lampiran_dokumen l JOIN peminjaman p ON l.jenis_entitas='peminjaman' AND p.id_peminjaman=l.id_entitas WHERE l.id_lampiran=?", [$id]);
if (!$l) halaman_pesan('Lampiran tidak ditemukan', 'Lampiran yang diminta tidak tersedia.', 404);
$boleh = (int)$l['id_peminjam'] === (int)$u['id'] || punya_izin('proses_peminjaman','setujui_tingkat1','setujui_tingkat2');
if (!$boleh) halaman_pesan('Akses ditolak', 'Anda tidak berhak membuka lampiran ini.', 403);
if (!preg_match('/^[a-f0-9]{40}\.(pdf|jpg|png)$/', $l['nama_simpan'])) halaman_pesan('Berkas tidak valid', 'Nama berkas tidak valid.', 404);
$path = __DIR__ . '/storage/lampiran/' . $l['nama_simpan'];
if (!is_file($path) || !hash_equals((string)$l['checksum_sha256'], hash_file('sha256', $path))) halaman_pesan('Berkas tidak tersedia', 'Berkas tidak ditemukan atau checksum tidak cocok.', 404);
header('Content-Type: ' . $l['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $l['nama_asli']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
