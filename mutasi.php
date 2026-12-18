<?php
// Riwayat perubahan status dan kondisi aset.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('lihat_laporan');
$rows = semua('SELECT m.*,a.kode_aset,a.nama_aset,pg.nama AS pelaku FROM mutasi_aset m JOIN aset a ON a.id_aset=m.id_aset LEFT JOIN pengguna pg ON pg.id_pengguna=m.id_pengguna ORDER BY m.waktu DESC,m.id_mutasi DESC LIMIT 250');
halaman_awal('Riwayat Mutasi Aset','mutasi.php'); judul_isi('Riwayat mutasi aset','Catatan otomatis setiap perubahan status atau kondisi aset.');
echo '<div class="kartu">';
if (!$rows) echo kosong('Belum ada mutasi','Perubahan status atau kondisi aset akan tercatat di sini.','history');
else { echo '<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Waktu</th><th>Aset</th><th>Status</th><th>Kondisi</th><th>Pelaku</th></tr></thead><tbody>'; foreach($rows as $r) echo '<tr><td>'.e(tglwaktu($r['waktu'])).'</td><td>'.e($r['kode_aset'].' - '.$r['nama_aset']).'</td><td>'.e($r['status_lama']).' → '.e($r['status_baru']).'</td><td>'.e($r['kondisi_lama']).' → '.e($r['kondisi_baru']).'</td><td>'.e($r['pelaku'] ?? 'Sistem').'</td></tr>'; echo '</tbody></table></div>'; }
echo '</div>'; halaman_akhir();
