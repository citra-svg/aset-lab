<?php
// Jalankan melalui PHP CLI/Windows Task Scheduler. Default: rangkum bulan sebelumnya.
declare(strict_types=1);
require_once __DIR__ . '/../includes/fungsi.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Tidak tersedia melalui web.\n");
}
$periode = $argv[1] ?? (new DateTimeImmutable('first day of this month'))->modify('-1 month')->format('Y-m');
if (!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/', $periode, $m)) {
    fwrite(STDERR, "Format periode harus YYYY-MM, contoh 2026-11.\n");
    exit(2);
}
$tahun = (int)$m[1];
$bulan = (int)$m[2];
try {
    // Pakai akun admin khusus, bukan akun publik.
    db('admin');
    $jumlahPinjam = (int)nilai(
        "SELECT COUNT(*) FROM peminjaman WHERE YEAR(tanggal_pinjam)=? AND MONTH(tanggal_pinjam)=? AND status NOT IN ('ditolak','dibatalkan')",
        [$tahun, $bulan]
    );
    $perawatan = baris(
        "SELECT COUNT(*) AS jumlah, COALESCE(SUM(biaya),0) AS biaya FROM perawatan
          WHERE status='selesai' AND YEAR(COALESCE(tanggal_selesai,tanggal_jadwal))=? AND MONTH(COALESCE(tanggal_selesai,tanggal_jadwal))=?",
        [$tahun, $bulan]
    );
    $aset = baris("SELECT COUNT(*) AS jumlah, COALESCE(SUM(nilai_perolehan),0) AS nilai FROM aset WHERE dihapus_pada IS NULL");
    q("INSERT INTO ringkasan_laporan_bulanan
       (tahun,bulan,jumlah_peminjaman,jumlah_perawatan,total_biaya_perawatan,total_aset,nilai_aset,diperbarui_pada)
       VALUES (?,?,?,?,?,?,?,NOW())
       ON DUPLICATE KEY UPDATE jumlah_peminjaman=VALUES(jumlah_peminjaman), jumlah_perawatan=VALUES(jumlah_perawatan),
       total_biaya_perawatan=VALUES(total_biaya_perawatan), total_aset=VALUES(total_aset), nilai_aset=VALUES(nilai_aset), diperbarui_pada=NOW()",
       [$tahun,$bulan,$jumlahPinjam,(int)$perawatan['jumlah'],(float)$perawatan['biaya'],(int)$aset['jumlah'],(float)$aset['nilai']]
    );
    echo "Ringkasan $periode berhasil diperbarui. Peminjaman: $jumlahPinjam; perawatan: " . (int)$perawatan['jumlah'] . ".\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal memperbarui ringkasan: " . $e->getMessage() . "\n");
    exit(1);
}
