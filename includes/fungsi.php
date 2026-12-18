<?php
// Fungsi umum: konfigurasi, database, escape, CSRF, flash, format, badge, ikon.
declare(strict_types=1);

function konfig(string $kunci, $bawaan = null)
{
    static $c = null;
    if ($c === null) {
        $c = require __DIR__ . '/../config.php';
    }
    return $c[$kunci] ?? $bawaan;
}

function e($nilai): string
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- Galat ---------- */
function catat_galat(Throwable $ex): void
{
    // Hanya pesan teknis ke berkas log di server; tidak pernah ke layar dan tidak memuat kata sandi.
    $baris = '[' . date('Y-m-d H:i:s') . '] ' . get_class($ex) . ': ' . $ex->getMessage()
        . ' @ ' . basename($ex->getFile()) . ':' . $ex->getLine() . PHP_EOL;
    @file_put_contents(__DIR__ . '/../storage/galat.log', $baris, FILE_APPEND | LOCK_EX);
}

function halaman_pesan(string $judul, string $isi, int $kode = 500): never
{
    http_response_code($kode);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($judul) . '</title><link rel="stylesheet" href="' . e(url('assets/style.css')) . '"></head>'
        . '<body class="halaman-pesan"><main class="kartu pesan-tengah"><h1>' . e($judul) . '</h1><p>' . e($isi) . '</p>'
        . '<p><a class="tombol sekunder" href="' . e(url('index.php')) . '">Kembali ke beranda</a></p></main></body></html>';
    exit;
}

function pesan_galat(Throwable $ex): string
{
    if ($ex instanceof PDOException) {
        $sqlstate = $ex->errorInfo[0] ?? '';
        $kode = (int)($ex->errorInfo[1] ?? 0);
        if ($sqlstate === '45000') {
            // Pesan buatan kita sendiri dari SIGNAL di database (aman ditampilkan).
            return (string)($ex->errorInfo[2] ?? 'Aturan bisnis menolak operasi ini.');
        }
        if ($kode === 1062) {
            return 'Data yang sama sudah ada (nilai harus unik).';
        }
        if ($kode === 1451) {
            return 'Data tidak dapat dihapus karena masih dipakai data lain.';
        }
        if ($kode === 1452) {
            return 'Data rujukan tidak ditemukan.';
        }
    }
    catat_galat($ex);
    return 'Terjadi kesalahan pada sistem. Silakan coba lagi; jika berulang, hubungi admin.';
}

/* ---------- URL ---------- */
function url(string $jalur = ''): string
{
    $dasar = (string)konfig('url_dasar', '');
    if ($dasar === '') {
        $dasar = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $dasar . '/' . ltrim($jalur, '/');
}

function url_lengkap(string $jalur): string
{
    $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host) ?: 'localhost';
    return $skema . '://' . $host . url($jalur);
}

function alihkan(string $tujuan): never
{
    header('Location: ' . $tujuan);
    exit;
}

/* ---------- Database ---------- */
function db(?string $peran = null): PDO
{
    // Satu koneksi per akun. Sebelum masuk memakai akun 'publik'; setelah masuk, pengguna_saat_ini() memilih akun peran.
    static $pdo = null;
    static $aktif = null;
    $target = $peran ?? ($aktif ?? 'publik'); // tanpa argumen: tetap pada akun yang sedang aktif
    if ($pdo instanceof PDO && $aktif === $target) {
        return $pdo;
    }
    $akun = konfig('akun_db')[$target] ?? null;
    if ($akun === null) {
        $akun = ['user' => (string)konfig('db_user'), 'sandi' => (string)konfig('db_sandi')];
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', konfig('db_host'), (int)konfig('db_port'), konfig('db_nama'));
    try {
        $pdo = new PDO($dsn, (string)$akun['user'], (string)$akun['sandi'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("SET time_zone = '+07:00'");
        $aktif = $target;
    } catch (PDOException $ex) {
        catat_galat($ex);
        halaman_pesan('Database tidak dapat dihubungi', 'Pastikan MySQL berjalan, database.sql sudah diimpor, dan config.php benar.', 500);
    }
    return $pdo;
}

function q(string $sql, array $param = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st;
}

function baris(string $sql, array $param = []): ?array
{
    $r = q($sql, $param)->fetch();
    return $r === false ? null : $r;
}

function semua(string $sql, array $param = []): array
{
    return q($sql, $param)->fetchAll();
}

function nilai(string $sql, array $param = [])
{
    $r = q($sql, $param)->fetchColumn();
    return $r === false ? null : $r;
}

function panggil(string $sql, array $param = []): void
{
    $st = db()->prepare($sql);
    $st->execute($param);
    $st->closeCursor();
}

/* ---------- Masukan ---------- */
function post_str(string $kunci, string $bawaan = ''): string
{
    $v = $_POST[$kunci] ?? $bawaan;
    return is_string($v) ? trim($v) : $bawaan;
}

function get_str(string $kunci, string $bawaan = ''): string
{
    $v = $_GET[$kunci] ?? $bawaan;
    return is_string($v) ? trim($v) : $bawaan;
}

function get_int(string $kunci, int $bawaan = 0): int
{
    $v = $_GET[$kunci] ?? null;
    return (is_string($v) && ctype_digit($v)) ? (int)$v : $bawaan;
}

function post_int(string $kunci, int $bawaan = 0): int
{
    $v = $_POST[$kunci] ?? null;
    return (is_string($v) && ctype_digit($v)) ? (int)$v : $bawaan;
}

function nilai_uang(string $teks): ?string
{
    // Terima "8500000", "8.500.000" atau "8500000,50". Kembalikan angka desimal bertitik atau null.
    $t = str_replace(['Rp', ' '], '', $teks);
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $t)) {
        $t = str_replace('.', '', $t);
    }
    $t = str_replace(',', '.', $t);
    return preg_match('/^\d{1,13}(\.\d{1,2})?$/', $t) ? $t : null;
}

function tanggal_valid(string $t): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d !== false && $d->format('Y-m-d') === $t;
}

/* ---------- CSRF dan flash ---------- */
function csrf_token(): string
{
    sesi_mulai();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Wajib dipanggil di awal setiap penanganan POST. */
function csrf_wajib(): void
{
    $kirim = $_POST['_csrf'] ?? '';
    if (!is_string($kirim) || !hash_equals(csrf_token(), $kirim)) {
        halaman_pesan('Formulir kedaluwarsa', 'Token keamanan formulir tidak cocok. Muat ulang halaman lalu coba lagi.', 419);
    }
}

function flash(string $tipe, string $pesan): void
{
    sesi_mulai();
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    sesi_mulai();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Format ---------- */
function rupiah($n): string
{
    return 'Rp' . number_format((float)$n, 0, ',', '.');
}

function tgl($d): string
{
    if (empty($d)) {
        return '-';
    }
    $t = strtotime((string)$d);
    return $t ? date('d/m/Y', $t) : '-';
}

function tglwaktu($d): string
{
    if (empty($d)) {
        return '-';
    }
    $t = strtotime((string)$d);
    return $t ? date('d/m/Y H:i', $t) : '-';
}

function label_status(string $s): string
{
    static $peta = [
        'diajukan' => 'Diajukan', 'menunggu_tingkat_2' => 'Menunggu tingkat 2', 'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak', 'dipinjam' => 'Dipinjam', 'dikembalikan' => 'Dikembalikan', 'dibatalkan' => 'Dibatalkan',
        'tersedia' => 'Tersedia', 'perawatan' => 'Perawatan', 'baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan',
        'rusak_berat' => 'Rusak berat', 'terjadwal' => 'Terjadwal', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai',
        'aktif' => 'Aktif', 'segera_berakhir' => 'Segera berakhir', 'kedaluwarsa' => 'Kedaluwarsa',
        'nonaktif' => 'Nonaktif', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'setuju' => 'Setuju', 'tolak' => 'Tolak',
        'berhasil' => 'Berhasil', 'gagal' => 'Gagal', 'terkunci' => 'Terkunci',
    ];
    return $peta[$s] ?? ucfirst(str_replace('_', ' ', $s));
}

function badge(string $s, ?string $teks = null): string
{
    static $kelas = [
        'tersedia' => 'ok', 'baik' => 'ok', 'disetujui' => 'ok', 'dikembalikan' => 'ok', 'selesai' => 'ok', 'aktif' => 'ok', 'berhasil' => 'ok', 'setuju' => 'ok',
        'diajukan' => 'warn', 'perawatan' => 'warn', 'rusak_ringan' => 'warn', 'berjalan' => 'warn', 'segera_berakhir' => 'warn', 'menunggu_verifikasi' => 'warn',
        'menunggu_tingkat_2' => 'lav', 'dipinjam' => 'lav', 'terjadwal' => 'lav',
        'ditolak' => 'bad', 'rusak_berat' => 'bad', 'kedaluwarsa' => 'bad', 'gagal' => 'bad', 'tolak' => 'bad', 'terkunci' => 'bad',
        'dibatalkan' => 'abu', 'nonaktif' => 'abu',
    ];
    return '<span class="badge b-' . ($kelas[$s] ?? 'abu') . '">' . e($teks ?? label_status($s)) . '</span>';
}

function ikon(string $nama, int $ukuran = 20): string
{
    static $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'box' => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9"/><path d="m16 7 3 3"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h6"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'swap' => '<path d="M20 7H4m16 0-4-4m4 4-4 4"/><path d="M4 17h16M4 17l4-4M4 17l4 4"/>',
        'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-9"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'alert' => '<path d="M12 3 2 20h20z"/><path d="M12 10v5M12 18h.01"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
        'printer' => '<path d="M6 9V3h12v6"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'rotate' => '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'graduation' => '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
    ];
    $isi = $p[$nama] ?? $p['box'];
    return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $isi . '</svg>';
}

/* ---------- Komponen ---------- */
function navigasi_halaman(int $total, int $per, int $hal, array $query): string
{
    $jumlah = (int)ceil($total / max(1, $per));
    if ($jumlah <= 1) {
        return '';
    }
    $html = '<nav class="paging" aria-label="Halaman data">';
    $tautan = function (int $h, string $teks, bool $aktif = false, bool $mati = false) use ($query): string {
        if ($mati) {
            return '<span class="paging-item mati">' . e($teks) . '</span>';
        }
        $q = $query;
        $q['hal'] = $h;
        return '<a class="paging-item' . ($aktif ? ' aktif' : '') . '" href="?' . e(http_build_query($q)) . '"'
            . ($aktif ? ' aria-current="page"' : '') . '>' . e($teks) . '</a>';
    };
    $html .= $tautan($hal - 1, 'Sebelumnya', false, $hal <= 1);
    $awal = max(1, $hal - 2);
    $akhir = min($jumlah, $hal + 2);
    for ($i = $awal; $i <= $akhir; $i++) {
        $html .= $tautan($i, (string)$i, $i === $hal);
    }
    $html .= $tautan($hal + 1, 'Berikutnya', false, $hal >= $jumlah);
    return $html . '</nav>';
}

function kosong(string $judul, string $isi = '', string $ikon = 'inbox'): string
{
    return '<div class="kosong">' . ikon($ikon, 36) . '<h3>' . e($judul) . '</h3>' . ($isi !== '' ? '<p>' . e($isi) . '</p>' : '') . '</div>';
}

/** Grafik batang SVG murni. $data: [label => nilai]. */
function grafik_batang(array $data, string $satuan = ''): string
{
    $n = count($data);
    if ($n === 0) {
        return kosong('Belum ada data');
    }
    $maks = max(1, (int)max($data));
    $w = 640;
    $h = 240;
    $kiri = 36;
    $bawah = 40;
    $atas = 16;
    $lebarArea = $w - $kiri - 8;
    $tinggiArea = $h - $bawah - $atas;
    $lebarBatang = min(48, ($lebarArea / $n) * 0.6);
    $langkah = $lebarArea / $n;
    $s = '<svg class="grafik" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Grafik batang' . e($satuan !== '' ? ' (' . $satuan . ')' : '') . '">';
    for ($g = 0; $g <= 4; $g++) {
        $y = $atas + $tinggiArea - ($tinggiArea * $g / 4);
        $s .= '<line x1="' . $kiri . '" y1="' . round($y, 1) . '" x2="' . ($w - 8) . '" y2="' . round($y, 1) . '" stroke="#C4B8F7" stroke-width="1" stroke-dasharray="3 4"/>';
        $s .= '<text x="' . ($kiri - 6) . '" y="' . round($y + 4, 1) . '" text-anchor="end" font-size="11" fill="#5C6190">' . (int)round($maks * $g / 4) . '</text>';
    }
    $i = 0;
    $nilaiMaks = max($data);
    foreach ($data as $label => $nilaiBatang) {
        $tinggi = $tinggiArea * ((float)$nilaiBatang / $maks);
        $x = $kiri + $langkah * $i + ($langkah - $lebarBatang) / 2;
        $y = $atas + $tinggiArea - $tinggi;
        $warna = ((float)$nilaiBatang === (float)$nilaiMaks && $nilaiMaks > 0) ? '#8E7CF0' : '#1F2A7A';
        $s .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($lebarBatang, 1) . '" height="' . round($tinggi, 1) . '" rx="6" fill="' . $warna . '"><title>' . e($label . ': ' . $nilaiBatang) . '</title></rect>';
        $s .= '<text x="' . round($x + $lebarBatang / 2, 1) . '" y="' . ($h - 16) . '" text-anchor="middle" font-size="11" fill="#5C6190">' . e((string)$label) . '</text>';
        $i++;
    }
    return $s . '</svg>';
}

/** Deret $n bulan terakhir (label singkat => nilai) dari peta 'YYYY-MM' => nilai. */
function deret_bulan(int $n, array $peta): array
{
    $nama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $hasil = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $t = strtotime(date('Y-m-01') . " -$i month");
        $hasil[$nama[(int)date('n', $t) - 1] . ' ' . date('y', $t)] = (int)($peta[date('Y-m', $t)] ?? 0);
    }
    return $hasil;
}

/** Tulis keluaran CSV (UTF-8 dengan BOM agar terbaca benar di Excel) lalu hentikan. */
function kirim_csv(string $namaBerkas, array $kepala, array $baris): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $namaBerkas) . '"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, $kepala, ';');
    foreach ($baris as $b) {
        // Cegah injeksi rumus spreadsheet
        $b = array_map(static fn($x) => (is_string($x) && $x !== '' && in_array($x[0], ['=', '+', '-', '@'], true)) ? "'" . $x : $x, array_values($b));
        fputcsv($o, $b, ';');
    }
    fclose($o);
    exit;
}

/** Konfigurasi pohon (daftar putih nama tabel/kolom agar aman dipakai sebagai identifier SQL). */
function konfig_pohon(string $jenis): array
{
    $semua = [
        'lokasi'   => ['tabel' => 'lokasi', 'pk' => 'id_lokasi', 'nama' => 'nama_lokasi', 'judul' => 'Lokasi', 'pakai' => 'aset', 'fk' => 'id_lokasi'],
        'kategori' => ['tabel' => 'kategori_aset', 'pk' => 'id_kategori', 'nama' => 'nama_kategori', 'judul' => 'Kategori', 'pakai' => 'aset', 'fk' => 'id_kategori'],
    ];
    return $semua[$jenis] ?? $semua['lokasi'];
}

/** Baca pohon dengan WITH RECURSIVE, terurut sesuai hierarki. Hasil: id, nama, id_induk, kedalaman. */
function ambil_pohon(string $jenis): array
{
    $c = konfig_pohon($jenis);
    $sql = "WITH RECURSIVE pohon AS (
              SELECT {$c['pk']} AS id, {$c['nama']} AS nama, id_induk, 0 AS kedalaman,
                     CAST(LPAD({$c['pk']}, 6, '0') AS CHAR(255)) AS jalur
                FROM {$c['tabel']} WHERE id_induk IS NULL
              UNION ALL
              SELECT t.{$c['pk']}, t.{$c['nama']}, t.id_induk, p.kedalaman + 1,
                     CAST(CONCAT(p.jalur, '/', LPAD(t.{$c['pk']}, 6, '0')) AS CHAR(255))
                FROM {$c['tabel']} t JOIN pohon p ON t.id_induk = p.id
            )
            SELECT id, nama, id_induk, kedalaman FROM pohon ORDER BY jalur";
    return semua($sql);
}

/** Opsi <option> bertingkat dari pohon. */
function opsi_pohon(array $pohon, $dipilih = null, array $kecuali = [], bool $akarKosong = false, string $labelKosong = '(tanpa induk)'): string
{
    $h = $akarKosong ? '<option value="">' . e($labelKosong) . '</option>' : '';
    foreach ($pohon as $n) {
        if (in_array((int)$n['id'], $kecuali, true)) {
            continue;
        }
        $h .= '<option value="' . (int)$n['id'] . '"' . ((string)$dipilih === (string)$n['id'] ? ' selected' : '') . '>'
            . str_repeat('— ', (int)$n['kedalaman']) . e($n['nama']) . '</option>';
    }
    return $h;
}

/** Id sebuah simpul beserta seluruh turunannya (WITH RECURSIVE). */
function id_turunan(string $jenis, int $id): array
{
    $c = konfig_pohon($jenis);
    $sql = "WITH RECURSIVE t AS (
              SELECT {$c['pk']} AS id FROM {$c['tabel']} WHERE {$c['pk']} = ?
              UNION ALL
              SELECT x.{$c['pk']} FROM {$c['tabel']} x JOIN t ON x.id_induk = t.id
            ) SELECT id FROM t";
    return array_map('intval', array_column(semua($sql, [$id]), 'id'));
}

/* ---------- Unggah foto aset ---------- */
/** Simpan foto dari formulir (JPG/PNG/WEBP, maks 2 MB). Mengembalikan nama berkas, atau null bila tidak ada unggahan. */
function unggah_foto_aset(string $kunci): ?string
{
    if (!isset($_FILES[$kunci]) || $_FILES[$kunci]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$kunci];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Unggahan foto gagal (kode ' . (int)$f['error'] . ').');
    }
    if ($f['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    }
    $info = @getimagesize($f['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = is_array($info) ? ($info['mime'] ?? '') : '';
    if (!isset($ekstensi[$mime]) || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Foto harus berupa JPG, PNG, atau WEBP.');
    }
    $dir = dirname(__DIR__) . '/storage/foto_aset';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $nama = bin2hex(random_bytes(16)) . '.' . $ekstensi[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
        throw new RuntimeException('Foto tidak bisa disimpan.');
    }
    return $nama;
}

function hapus_foto_aset(?string $nama): void
{
    if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nama)) {
        @unlink(dirname(__DIR__) . '/storage/foto_aset/' . $nama);
    }
}
