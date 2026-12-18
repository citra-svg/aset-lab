<?php
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('lihat_dashboard');
halaman_awal('Dashboard', 'dashboard.php');

$staf = punya_izin('proses_peminjaman', 'setujui_tingkat1', 'setujui_tingkat2', 'lihat_laporan', 'kelola_aset');
$lihatAset = punya_izin('kelola_aset', 'lihat_laporan');
$filter = $staf ? '1=1' : 'id_peminjam = ' . (int)$u['id'];

$aktif = (int)nilai("SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND $filter");
$tertunda = 0;
$labelTertunda = 'Pengajuan Anda yang masih diproses';
if (punya_izin('setujui_tingkat1') || punya_izin('setujui_tingkat2')) {
    $labelTertunda = 'Persetujuan menunggu Anda';
    if (punya_izin('setujui_tingkat1')) {
        $tertunda += (int)nilai("SELECT COUNT(*) FROM peminjaman WHERE status = 'diajukan'");
    }
    if (punya_izin('setujui_tingkat2')) {
        $tertunda += (int)nilai("SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu_tingkat_2'");
    }
} else {
    $tertunda = (int)nilai("SELECT COUNT(*) FROM peminjaman WHERE status IN ('diajukan','menunggu_tingkat_2') AND $filter");
}
$siapSerah = punya_izin('proses_peminjaman') ? (int)nilai("SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui'") : 0;

judul_isi('Halo, ' . $u['nama'], 'Ringkasan untuk peran ' . $u['nama_peran'] . '.');

// Kartu statistik
echo '<div class="grid statistik">';
if ($lihatAset) {
    $totalAset = (int)nilai('SELECT COUNT(*) FROM aset WHERE dihapus_pada IS NULL');
    echo '<div class="stat">' . ikon('box', 28) . '<span class="label">Total aset</span><span class="angka">' . $totalAset . '</span>'
        . (punya_izin('kelola_aset') ? '<a href="' . e(url('aset.php')) . '">Lihat data aset</a>' : '') . '</div>';
}
echo '<div class="stat">' . ikon('swap', 28) . '<span class="label">' . ($staf ? 'Peminjaman aktif' : 'Peminjaman aktif Anda') . '</span><span class="angka">' . $aktif . '</span>'
    . (punya_izin('proses_peminjaman') ? '<a href="' . e(url('peminjaman.php?tab=dipinjam')) . '">Lihat peminjaman</a>' : '') . '</div>';
echo '<div class="stat sorot">' . ikon('check', 28) . '<span class="label">' . e($labelTertunda) . '</span><span class="angka">' . $tertunda . '</span>'
    . (punya_izin('setujui_tingkat1', 'setujui_tingkat2') ? '<a href="' . e(url('persetujuan.php')) . '">Buka antrean</a>' : (punya_izin('ajukan_peminjaman') ? '<a href="' . e(url('ajukan.php')) . '">Lihat status</a>' : '')) . '</div>';
if (punya_izin('kelola_perawatan', 'kelola_aset')) {
    $r = baris("SELECT p.tanggal_jadwal, a.nama_aset FROM perawatan p JOIN aset a ON a.id_aset = p.id_aset
                 WHERE p.status IN ('terjadwal','berjalan') ORDER BY p.tanggal_jadwal ASC LIMIT 1");
    echo '<div class="stat">' . ikon('wrench', 28) . '<span class="label">Perawatan terdekat</span><span class="angka" style="font-size:28px">'
        . ($r ? e(tgl($r['tanggal_jadwal'])) : 'Tidak ada') . '</span>'
        . ($r ? '<span class="label">' . e($r['nama_aset']) . '</span>' : '')
        . (punya_izin('kelola_perawatan') ? '<a href="' . e(url('perawatan.php')) . '">Lihat perawatan</a>' : '') . '</div>';
}
if (punya_izin('kelola_lisensi')) {
    $lis = (int)nilai("SELECT COUNT(*) FROM v_lisensi_status WHERE status_lisensi IN ('segera_berakhir','kedaluwarsa')");
    echo '<div class="stat">' . ikon('key', 28) . '<span class="label">Lisensi hampir habis atau kedaluwarsa</span><span class="angka">' . $lis . '</span>'
        . '<a href="' . e(url('lisensi.php')) . '">Kelola lisensi</a></div>';
}
echo '</div>';

// Tindakan cepat sesuai peran
echo '<div class="kartu sorot"><h2>Tindakan cepat</h2><div class="aksi-baris">';
if (punya_izin('setujui_tingkat1', 'setujui_tingkat2')) {
    echo '<a class="tombol" href="' . e(url('persetujuan.php')) . '">' . ikon('check', 18) . ' ' . $tertunda . ' dokumen menunggu keputusan</a>';
}
if (punya_izin('proses_peminjaman')) {
    echo '<a class="tombol" href="' . e(url('peminjaman.php')) . '">' . ikon('swap', 18) . ' ' . $siapSerah . ' peminjaman siap diserahkan</a>';
}
if (punya_izin('ajukan_peminjaman')) {
    echo '<a class="tombol" href="' . e(url('ajukan.php')) . '">' . ikon('calendar', 18) . ' Ajukan peminjaman</a>';
}
if (punya_izin('kelola_pengguna')) {
    echo '<a class="tombol sekunder" href="' . e(url('pengguna.php')) . '">' . ikon('users', 18) . ' Kelola pengguna</a>';
}
if (punya_izin('lihat_audit')) {
    echo '<a class="tombol sekunder" href="' . e(url('audit.php')) . '">' . ikon('shield', 18) . ' Buka log audit</a>';
}
echo '</div></div>';

echo '<div class="grid dua">';
// Grafik peminjaman 6 bulan
$peta = [];
foreach (semua("SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') AS ym, COUNT(*) AS n FROM peminjaman
                 WHERE status NOT IN ('ditolak','dibatalkan') AND tanggal_pinjam >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH) AND $filter
                 GROUP BY ym") as $b) {
    $peta[$b['ym']] = $b['n'];
}
echo '<div class="kartu"><h2>Peminjaman 6 bulan terakhir</h2>' . grafik_batang(deret_bulan(6, $peta), 'jumlah peminjaman') . '</div>';

if ($lihatAset) {
    $st = ['tersedia' => 0, 'dipinjam' => 0, 'perawatan' => 0];
    foreach (semua('SELECT status, COUNT(*) AS n FROM aset WHERE dihapus_pada IS NULL GROUP BY status') as $b) {
        $st[$b['status']] = (int)$b['n'];
    }
    $tot = max(1, array_sum($st));
    $a = round($st['tersedia'] / $tot * 100, 2);
    $b2 = round($a + $st['dipinjam'] / $tot * 100, 2);
    echo '<div class="kartu"><h2>Status aset</h2><div class="baris-donat">'
        . '<div class="donat" role="img" aria-label="Diagram status aset" style="background:conic-gradient(#1F2A7A 0 ' . $a . '%, #8E7CF0 ' . $a . '% ' . $b2 . '%, #FFE58A ' . $b2 . '% 100%)"></div>'
        . '<ul class="legenda"><li><i style="background:#1F2A7A"></i>Tersedia: ' . $st['tersedia'] . '</li><li><i style="background:#8E7CF0"></i>Dipinjam: ' . $st['dipinjam'] . '</li><li><i style="background:#FFE58A;border:1px solid #C4B8F7"></i>Perawatan: ' . $st['perawatan'] . '</li></ul></div></div>';
}
echo '</div>';

// Peminjaman terbaru
$baru = semua("SELECT id_peminjaman, nomor_dokumen, nama_peminjam, tanggal_pinjam, tanggal_rencana_kembali, total_nilai, status, terlambat
                 FROM v_peminjaman_lengkap WHERE $filter ORDER BY id_peminjaman DESC LIMIT 6");
echo '<div class="kartu"><h2>' . ($staf ? 'Peminjaman terbaru' : 'Peminjaman Anda') . '</h2>';
if (!$baru) {
    echo kosong('Belum ada peminjaman', punya_izin('ajukan_peminjaman') ? 'Mulai dengan mengajukan peminjaman aset.' : '');
} else {
    echo '<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Nomor</th><th>Peminjam</th><th>Periode</th><th class="angka">Nilai</th><th>Status</th></tr></thead><tbody>';
    foreach ($baru as $r) {
        echo '<tr><td>' . e($r['nomor_dokumen']) . '</td><td>' . e($r['nama_peminjam']) . '</td><td>' . e(tgl($r['tanggal_pinjam'])) . ' - ' . e(tgl($r['tanggal_rencana_kembali']))
            . '</td><td class="angka">' . e(rupiah($r['total_nilai'])) . '</td><td>' . badge($r['status']) . ($r['terlambat'] ? ' ' . badge('kedaluwarsa', 'Terlambat') : '') . '</td></tr>';
    }
    echo '</tbody></table></div>';
}
echo '</div>';
halaman_akhir();
