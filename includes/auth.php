<?php
// Sesi, login, izin, token sekali pakai, dan surel simulasi.
declare(strict_types=1);

const SANDI_UMUM = ['password', 'password1', 'passw0rd', '12345678', '123456789', 'qwerty123', 'qwertyui', 'abc12345', 'admin123', 'admin1234',
    'iloveyou1', 'welcome1', 'letmein1', 'polinela1', 'polinela123', 'lampung123', 'sandi1234', 'katasandi1', 'password123', 'p@ssw0rd'];

function sesi_mulai(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ASETLABSID');
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}

function atur_aktor(?int $idPengguna): void
{
    // @aktor_id dibaca trigger audit untuk mencatat pelaku.
    if ($idPengguna === null) {
        db()->exec('SET @aktor_id = NULL');
        return;
    }
    q('SET @aktor_id = ?', [$idPengguna]);
}

function alamat_klien(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function perangkat_klien(): string
{
    return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'tidak diketahui'), 0, 255);
}

/** Pengguna yang sedang masuk (divalidasi ke tabel sesi), atau null. */
function pengguna_saat_ini(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    sesi_mulai();
    $uid = $_SESSION['uid'] ?? null;
    $token = $_SESSION['token'] ?? null;
    if (!is_int($uid) || !is_string($token)) {
        return $cache = null;
    }
    $s = baris(
        "SELECT s.id_sesi, p.id_pengguna, p.nama, p.nama_pengguna, p.email
           FROM sesi s JOIN pengguna p ON p.id_pengguna = s.id_pengguna
          WHERE s.token_sesi_hash = ? AND s.id_pengguna = ? AND s.dicabut_pada IS NULL
            AND s.kedaluwarsa_pada > NOW() AND p.status = 'aktif'",
        [hash('sha256', $token), $uid]
    );
    if ($s === null) {
        unset($_SESSION['uid'], $_SESSION['token']);
        return $cache = null;
    }
    $peran = semua(
        'SELECT r.kode_peran, r.nama_peran FROM pengguna_peran pp JOIN peran r ON r.id_peran = pp.id_peran
          WHERE pp.id_pengguna = ? ORDER BY r.id_peran',
        [$uid]
    );
    // Izin dikumpulkan dari peran pengguna dan seluruh peran induknya (pewarisan hak, fitur 17)
    $izin = array_column(semua(
        'WITH RECURSIVE rantai AS (
            SELECT pp.id_peran FROM pengguna_peran pp WHERE pp.id_pengguna = ?
            UNION
            SELECT r.id_induk_peran FROM peran r JOIN rantai ON r.id_peran = rantai.id_peran
             WHERE r.id_induk_peran IS NOT NULL
         )
         SELECT DISTINCT i.kode_izin FROM rantai
           JOIN peran_izin pz ON pz.id_peran = rantai.id_peran JOIN izin i ON i.id_izin = pz.id_izin',
        [$uid]
    ), 'kode_izin');
    $peranKode = array_column($peran, 'kode_peran');
    $akunPeran = ['admin_sistem' => 'admin', 'kepala_lab' => 'kepala', 'teknisi_lab' => 'teknisi', 'peminjam' => 'peminjam'];
    $pilih = 'publik';
    foreach ($akunPeran as $kode => $akun) {
        if (in_array($kode, $peranKode, true)) {
            $pilih = $akun;
            break;
        }
    }
    db($pilih);
    atur_aktor((int)$uid);
    return $cache = [
        'id' => (int)$s['id_pengguna'], 'id_sesi' => (int)$s['id_sesi'], 'nama' => $s['nama'],
        'nama_pengguna' => $s['nama_pengguna'], 'email' => $s['email'],
        'peran' => $peran, 'nama_peran' => $peran[0]['nama_peran'] ?? '-', 'kode_peran' => $peran[0]['kode_peran'] ?? '',
        'izin' => $izin,
    ];
}

function punya_izin(string ...$kode): bool
{
    $u = pengguna_saat_ini();
    if ($u === null) {
        return false;
    }
    foreach ($kode as $k) {
        if (in_array($k, $u['izin'], true)) {
            return true;
        }
    }
    return false;
}

function butuh_login(): array
{
    $u = pengguna_saat_ini();
    if ($u === null) {
        alihkan(url('login.php'));
    }
    return $u;
}

/** Cek izin di server: belum masuk -> ke login; tidak berizin -> 403. */
function butuh_izin(string ...$kode): array
{
    $u = butuh_login();
    if (!punya_izin(...$kode)) {
        tolak_403();
    }
    return $u;
}

function tolak_403(): never
{
    http_response_code(403);
    $u = pengguna_saat_ini();
    if ($u === null) {
        halaman_pesan('Akses ditolak (403)', 'Anda tidak berhak membuka halaman ini.', 403);
    }
    halaman_awal('Akses ditolak');
    echo '<div class="kartu pesan-tengah">' . ikon('lock', 40) . '<h2>Akses ditolak (403)</h2>'
        . '<p>Peran Anda (' . e($u['nama_peran']) . ') tidak memiliki izin untuk membuka halaman ini.</p>'
        . '<p><a class="tombol" href="' . e(url('dashboard.php')) . '">Kembali ke dashboard</a></p></div>';
    halaman_akhir();
    exit;
}

/* ---------- Login ---------- */
function riwayat_login(?int $idPengguna, string $identitas, string $hasil): void
{
    q(
        'INSERT INTO riwayat_login (id_pengguna, identitas_dicoba, alamat_jaringan, perangkat, hasil) VALUES (?,?,?,?,?)',
        [$idPengguna, mb_substr($identitas, 0, 120), alamat_klien(), perangkat_klien(), $hasil]
    );
}

/** Buat sesi untuk pengguna yang sudah lolos pemeriksaan. Dipakai bersama oleh login biasa, login cepat, dan tautan masuk. */
function selesai_masuk(array $pengguna, string $identitas): never
{
    sesi_mulai();
    session_regenerate_id(true);
    $token = bin2hex(random_bytes(32));
    $id = (int)$pengguna['id_pengguna'];
    atur_aktor($id);
    q(
        'INSERT INTO sesi (id_pengguna, token_sesi_hash, perangkat, kedaluwarsa_pada) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
        [$id, hash('sha256', $token), perangkat_klien(), (int)konfig('sesi_menit', 120)]
    );
    q('UPDATE pengguna SET percobaan_gagal = 0, dikunci_sampai = NULL WHERE id_pengguna = ?', [$id]);
    riwayat_login($id, $identitas, 'berhasil');
    $_SESSION['uid'] = $id;
    $_SESSION['token'] = $token;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    flash('ok', 'Selamat datang, ' . $pengguna['nama'] . '.');
    alihkan(url('dashboard.php'));
}

/** Kembalikan pesan galat bila akun tidak boleh masuk, atau null bila boleh. */
function cek_akun_boleh_masuk(array $p, string $identitas): ?string
{
    if (!empty($p['sisa_kunci']) && (int)$p['sisa_kunci'] > 0) {
        riwayat_login((int)$p['id_pengguna'], $identitas, 'terkunci');
        return 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)ceil((int)$p['sisa_kunci'] / 60) . ' menit.';
    }
    if ($p['status'] === 'nonaktif') {
        riwayat_login((int)$p['id_pengguna'], $identitas, 'gagal');
        return 'Akun dinonaktifkan' . (!empty($p['alasan_status']) ? ': ' . $p['alasan_status'] : '.') . ' Hubungi admin sistem.';
    }
    if ($p['status'] === 'menunggu_verifikasi') {
        riwayat_login((int)$p['id_pengguna'], $identitas, 'gagal');
        return 'Akun belum diverifikasi. Buka tautan verifikasi yang dikirim ke surel Anda.';
    }
    return null;
}

function cari_pengguna(string $identitas): ?array
{
    return baris(
        'SELECT id_pengguna, nama, nama_pengguna, email, kata_sandi_hash, status, alasan_status, percobaan_gagal, dua_faktor_aktif,
                GREATEST(0, IF(dikunci_sampai IS NULL, 0, TIMESTAMPDIFF(SECOND, NOW(), dikunci_sampai))) AS sisa_kunci
           FROM pengguna WHERE nama_pengguna = ? OR email = ? LIMIT 1',
        [$identitas, $identitas]
    );
}

function catat_gagal(array $p): int
{
    $id = (int)$p['id_pengguna'];
    q('UPDATE pengguna SET percobaan_gagal = percobaan_gagal + 1 WHERE id_pengguna = ?', [$id]);
    $n = (int)nilai('SELECT percobaan_gagal FROM pengguna WHERE id_pengguna = ?', [$id]);
    if ($n >= (int)konfig('gagal_maksimum', 5)) {
        q('UPDATE pengguna SET dikunci_sampai = DATE_ADD(NOW(), INTERVAL ? MINUTE), percobaan_gagal = 0 WHERE id_pengguna = ?', [(int)konfig('kunci_menit', 15), $id]);
        return 0;
    }
    return (int)konfig('gagal_maksimum', 5) - $n;
}

function cabut_semua_sesi(int $idPengguna, ?int $kecualiIdSesi = null): void
{
    if ($kecualiIdSesi === null) {
        q('UPDATE sesi SET dicabut_pada = NOW() WHERE id_pengguna = ? AND dicabut_pada IS NULL', [$idPengguna]);
    } else {
        q('UPDATE sesi SET dicabut_pada = NOW() WHERE id_pengguna = ? AND dicabut_pada IS NULL AND id_sesi <> ?', [$idPengguna, $kecualiIdSesi]);
    }
}

function keluar_sekarang(): void
{
    sesi_mulai();
    $u = pengguna_saat_ini();
    if ($u !== null) {
        q('UPDATE sesi SET dicabut_pada = NOW() WHERE id_sesi = ?', [$u['id_sesi']]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $c['path'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

/* ---------- Kebijakan sandi ---------- */
function validasi_sandi(string $s): ?string
{
    if (mb_strlen($s) < 8) {
        return 'Kata sandi minimal 8 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $s) || !preg_match('/\d/', $s)) {
        return 'Kata sandi harus berisi huruf dan angka.';
    }
    if (in_array(strtolower($s), SANDI_UMUM, true)) {
        return 'Kata sandi terlalu umum. Pilih yang lebih sulit ditebak.';
    }
    return null;
}

/* ---------- Token sekali pakai & surel simulasi ---------- */
function buat_token(int $idPengguna, string $jenis, int $menit): string
{
    q("UPDATE token_sekali_pakai SET dipakai_pada = NOW() WHERE id_pengguna = ? AND jenis = ? AND dipakai_pada IS NULL", [$idPengguna, $jenis]);
    $mentah = bin2hex(random_bytes(32));
    q(
        'INSERT INTO token_sekali_pakai (id_pengguna, jenis, token_hash, kedaluwarsa_pada) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL ? MINUTE))',
        [$idPengguna, $jenis, hash('sha256', $mentah), $menit]
    );
    return $mentah;
}

function lihat_token(string $mentah, string $jenis): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $mentah)) {
        return null;
    }
    return baris(
        'SELECT id_token, id_pengguna FROM token_sekali_pakai
          WHERE token_hash = ? AND jenis = ? AND dipakai_pada IS NULL AND kedaluwarsa_pada > NOW()',
        [hash('sha256', $mentah), $jenis]
    );
}

function pakai_token(string $mentah, string $jenis): ?array
{
    $t = lihat_token($mentah, $jenis);
    if ($t === null) {
        return null;
    }
    $st = q('UPDATE token_sekali_pakai SET dipakai_pada = NOW() WHERE id_token = ? AND dipakai_pada IS NULL', [$t['id_token']]);
    return $st->rowCount() === 1 ? $t : null;
}

function kirim_surel_simulasi(string $ke, string $subjek, string $tautan): void
{
    $baris = '[' . date('Y-m-d H:i:s') . "] KE: $ke | SUBJEK: $subjek | TAUTAN: $tautan" . PHP_EOL;
    @file_put_contents(__DIR__ . '/../storage/surel.log', $baris, FILE_APPEND | LOCK_EX);
}

/* ---------- Batas percobaan per alamat jaringan (IP) ---------- */
/** Sisa detik penguncian untuk alamat ini, atau 0 bila boleh mencoba. */
function ip_terkunci(): int
{
    return (int)nilai(
        'SELECT GREATEST(0, IF(dikunci_sampai IS NULL, 0, TIMESTAMPDIFF(SECOND, NOW(), dikunci_sampai)))
           FROM batas_ip WHERE alamat = ?',
        [alamat_klien()]
    );
}

/** Catat satu kegagalan masuk dari alamat ini. Jendela waktu direset bila sudah lewat. */
function catat_gagal_ip(): void
{
    $ip = alamat_klien();
    $jendela = (int)konfig('jendela_ip_menit', 15);
    $maks = (int)konfig('gagal_ip_maksimum', 20);
    $kunci = (int)konfig('kunci_ip_menit', 15);
    q('INSERT IGNORE INTO batas_ip (alamat, gagal, jendela_mulai) VALUES (?, 0, NOW())', [$ip]);
    q('UPDATE batas_ip SET gagal = IF(TIMESTAMPDIFF(MINUTE, jendela_mulai, NOW()) >= ?, 0, gagal),
                           jendela_mulai = IF(TIMESTAMPDIFF(MINUTE, jendela_mulai, NOW()) >= ?, NOW(), jendela_mulai)
        WHERE alamat = ?', [$jendela, $jendela, $ip]);
    q('UPDATE batas_ip SET gagal = gagal + 1 WHERE alamat = ?', [$ip]);
    q('UPDATE batas_ip SET dikunci_sampai = DATE_ADD(NOW(), INTERVAL ? MINUTE), gagal = 0
        WHERE alamat = ? AND gagal >= ?', [$kunci, $ip, $maks]);
}

/* ---------- Verifikasi dua langkah (TOTP, RFC 6238) ---------- */
function base32_encode(string $bin): string
{
    $alf = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $blok) {
        $out .= $alf[bindec(str_pad($blok, 5, '0'))];
    }
    return $out;
}

function base32_decode(string $teks): string
{
    $alf = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $teks = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $teks));
    $bits = '';
    foreach (str_split($teks) as $c) {
        $bits .= str_pad(decbin((int)strpos($alf, $c)), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $blok) {
        if (strlen($blok) === 8) {
            $out .= chr(bindec($blok));
        }
    }
    return $out;
}

function totp_kode(string $rahasia, int $langkah): string
{
    $hash = hash_hmac('sha1', pack('N2', 0, $langkah), $rahasia, true);
    $off = ord($hash[19]) & 0x0f;
    $bin = ((ord($hash[$off]) & 0x7f) << 24) | (ord($hash[$off + 1]) << 16)
         | (ord($hash[$off + 2]) << 8) | ord($hash[$off + 3]);
    return str_pad((string)($bin % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Langkah TOTP yang cocok (toleransi satu langkah ke kiri/kanan), atau null. Kode yang sudah dipakai ditolak. */
function totp_cocok(string $rahasia, string $kode, int $langkahTerakhir): ?int
{
    if (!preg_match('/^\d{6}$/', $kode)) {
        return null;
    }
    $sekarang = intdiv(time(), 30);
    for ($d = -1; $d <= 1; $d++) {
        $l = $sekarang + $d;
        if ($l <= $langkahTerakhir) {
            continue;
        }
        if (hash_equals(totp_kode($rahasia, $l), $kode)) {
            return $l;
        }
    }
    return null;
}

function kunci_enkripsi_bin(): string
{
    return hash('sha256', (string)konfig('kunci_enkripsi', ''), true);
}

function enkripsi_rahasia(string $teks): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($teks, 'aes-256-gcm', kunci_enkripsi_bin(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function dekripsi_rahasia(string $b64): string
{
    $raw = base64_decode($b64, true);
    if ($raw === false || strlen($raw) < 29) {
        throw new RuntimeException('Rahasia dua langkah tidak bisa dibaca.');
    }
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', kunci_enkripsi_bin(), OPENSSL_RAW_DATA,
        substr($raw, 0, 12), substr($raw, 12, 16));
    if ($p === false) {
        throw new RuntimeException('Rahasia dua langkah tidak bisa dibaca.');
    }
    return $p;
}
