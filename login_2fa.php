<?php
// Langkah kedua masuk: kode 6 digit dari aplikasi autentikator (setelah kata sandi benar).
require __DIR__ . '/includes/bootstrap.php';

if (pengguna_saat_ini() !== null) {
    alihkan(url('dashboard.php'));
}
sesi_mulai();
$tunggu = $_SESSION['2fa'] ?? null;
if (!is_array($tunggu) || (int)$tunggu['sampai'] < time()) {
    unset($_SESSION['2fa']);
    flash('info', 'Sesi verifikasi berakhir. Silakan masuk lagi.');
    alihkan(url('login.php'));
}

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $kode = preg_replace('/\s+/', '', post_str('kode'));
    try {
        $u = baris(
            'SELECT id_pengguna, nama, status, rahasia_2fa, langkah_2fa_terakhir, dua_faktor_aktif
               FROM pengguna WHERE id_pengguna = ?',
            [(int)$tunggu['uid']]
        );
        if ($u === null || $u['status'] !== 'aktif' || (int)$u['dua_faktor_aktif'] !== 1 || empty($u['rahasia_2fa'])) {
            unset($_SESSION['2fa']);
            flash('galat', 'Verifikasi dua langkah tidak tersedia untuk akun ini.');
            alihkan(url('login.php'));
        }
        $rahasia = dekripsi_rahasia($u['rahasia_2fa']);
        $langkah = totp_cocok($rahasia, $kode, (int)$u['langkah_2fa_terakhir']);
        if ($langkah !== null) {
            q('UPDATE pengguna SET langkah_2fa_terakhir = ? WHERE id_pengguna = ?', [$langkah, (int)$u['id_pengguna']]);
            unset($_SESSION['2fa']);
            selesai_masuk($u, (string)$tunggu['identitas']);
        }
        riwayat_login((int)$u['id_pengguna'], (string)$tunggu['identitas'], 'gagal');
        $_SESSION['2fa']['salah'] = (int)$tunggu['salah'] + 1;
        if ($_SESSION['2fa']['salah'] >= 5) {
            unset($_SESSION['2fa']);
            flash('galat', 'Terlalu banyak kode salah. Silakan masuk lagi.');
            alihkan(url('login.php'));
        }
        $galat = 'Kode tidak cocok atau sudah kedaluwarsa. Sisa percobaan: ' . (5 - $_SESSION['2fa']['salah']) . '.';
    } catch (Throwable $ex) {
        $galat = pesan_galat($ex);
    }
}

tamu_awal('Verifikasi dua langkah', 'Masukkan kode', 'Buka aplikasi autentikator Anda dan masukkan kode 6 digit untuk Aset Lab.');
if ($galat !== '') {
    echo pesan_inline('galat', $galat);
}
?>
<form method="post" action="<?= e(url('login_2fa.php')) ?>" autocomplete="off">
  <?= csrf_field() ?>
  <div class="field">
    <label for="kode">Kode 6 digit</label>
    <input type="text" id="kode" name="kode" inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" required autofocus>
  </div>
  <button class="tombol penuh" type="submit">Verifikasi</button>
  <div class="tautan-bawah"><a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a></div>
</form>
<?php
tamu_tutup_kartu();
tamu_akhir();
