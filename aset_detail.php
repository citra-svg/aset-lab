<?php
// Detail aset beserta riwayat peminjaman dan perawatan.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('kelola_aset');
$id = get_int('id');
$a = baris('SELECT * FROM v_aset_lengkap WHERE id_aset = ?', [$id]);
if ($a === null) {
    flash('galat', 'Aset tidak ditemukan.');
    alihkan(url('aset.php'));
}
$pinjam = semua(
    "SELECT p.id_peminjaman, p.nomor_dokumen, p.status, p.tanggal_pinjam, p.tanggal_rencana_kembali, p.tanggal_kembali_aktual, u.nama AS nama_peminjam, r.kondisi_keluar, r.kondisi_kembali
       FROM rincian_peminjaman r JOIN peminjaman p ON p.id_peminjaman = r.id_peminjaman JOIN pengguna u ON u.id_pengguna = p.id_peminjam
      WHERE r.id_aset = ? ORDER BY p.id_peminjaman DESC", [$id]);
$rawat = semua('SELECT p.*, u.nama AS nama_teknisi FROM perawatan p LEFT JOIN pengguna u ON u.id_pengguna = p.id_teknisi WHERE p.id_aset = ? ORDER BY p.tanggal_jadwal DESC', [$id]);
$lisensi = semua('SELECT nama_perangkat_lunak, status_lisensi, tanggal_berakhir FROM v_lisensi_status WHERE id_aset = ?', [$id]);

halaman_awal('Detail Aset', 'aset.php');
judul_isi($a['nama_aset'], $a['kode_aset'], '<a class="tombol sekunder" href="' . e(url('aset.php')) . '">Kembali</a>'
    . ($a['dihapus_pada'] ? '' : '<a class="tombol" href="' . e(url('aset.php?aksi=ubah&id=' . $id)) . '">' . ikon('edit', 18) . ' Ubah</a>'));
?>
<?php $fotoAset = (string)nilai('SELECT foto_aset FROM aset WHERE id_aset = ?', [$id]);
if ($fotoAset !== '') { echo '<div class="kartu"><img src="' . e(url('foto_aset.php?id=' . $id)) . '" alt="Foto ' . e($a['nama_aset']) . '" style="max-width:100%;border-radius:8px"></div>'; } ?>
<div class="kartu"><dl class="daftar-def">
  <dt>Kategori</dt><dd><?= e($a['nama_kategori']) ?></dd>
  <dt>Lokasi</dt><dd><?= e($a['nama_lokasi']) ?></dd>
  <dt>Nilai perolehan</dt><dd><?= e(rupiah($a['nilai_perolehan'])) ?></dd>
  <dt>Tanggal perolehan</dt><dd><?= e(tgl($a['tanggal_perolehan'])) ?></dd>
  <dt>Kondisi</dt><dd><?= badge($a['kondisi']) ?></dd>
  <dt>Status</dt><dd><?= $a['dihapus_pada'] ? badge('nonaktif', 'Dihapus ' . tgl($a['dihapus_pada'])) : badge($a['status']) ?></dd>
  <?php if ($lisensi): ?><dt>Lisensi terpasang</dt><dd><?php foreach ($lisensi as $l): echo e($l['nama_perangkat_lunak']) . ' ' . badge($l['status_lisensi']) . '<br>'; endforeach; ?></dd><?php endif; ?>
</dl></div>

<div class="kartu"><h2>Riwayat peminjaman</h2>
<?php if (!$pinjam): echo kosong('Belum pernah dipinjam'); else: ?>
<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Dokumen</th><th>Peminjam</th><th>Periode</th><th>Kembali</th><th>Kondisi keluar</th><th>Kondisi kembali</th><th>Status</th></tr></thead><tbody>
<?php foreach ($pinjam as $p): ?>
<tr><td><?= e($p['nomor_dokumen']) ?></td><td><?= e($p['nama_peminjam']) ?></td><td><?= e(tgl($p['tanggal_pinjam'])) ?> - <?= e(tgl($p['tanggal_rencana_kembali'])) ?></td>
<td><?= e(tgl($p['tanggal_kembali_aktual'])) ?></td><td><?= $p['kondisi_keluar'] ? badge($p['kondisi_keluar']) : '-' ?></td><td><?= $p['kondisi_kembali'] ? badge($p['kondisi_kembali']) : '-' ?></td><td><?= badge($p['status']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<div class="kartu"><h2>Riwayat perawatan</h2>
<?php if (!$rawat): echo kosong('Belum ada perawatan', '', 'wrench'); else: ?>
<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Jenis</th><th>Jadwal</th><th>Selesai</th><th class="angka">Biaya</th><th>Teknisi</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rawat as $r): ?>
<tr><td><?= e($r['jenis']) ?><?= $r['interval_hari'] ? '<br><span class="muted kecil-teks">Berkala tiap ' . (int)$r['interval_hari'] . ' hari</span>' : '' ?></td><td><?= e(tgl($r['tanggal_jadwal'])) ?></td><td><?= e(tgl($r['tanggal_selesai'])) ?></td>
<td class="angka"><?= $r['biaya'] !== null ? e(rupiah($r['biaya'])) : '-' ?></td><td><?= e($r['nama_teknisi'] ?? '-') ?></td><td><?= badge($r['status']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php halaman_akhir();
