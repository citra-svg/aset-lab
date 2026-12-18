<?php
// Halaman masuk: formulir login biasa dan panel Masuk cepat (mode demo).
require __DIR__ . '/includes/bootstrap.php';

if (pengguna_saat_ini() !== null) {
    alihkan(url('dashboard.php'));
}

const HASH_PALSU = '$2y$10$kXSFT38oubZn19BK8bd5FOtah0D15PFwPHzEUxcMw3xQTSzD1KiGS';
$galat = '';
$identitasLama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $identitas = post_str('identitas');
    $sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';
    $identitasLama = $identitas;
    try {
        $sisaIp = ip_terkunci();
        if ($sisaIp > 0) {
            $galat = 'Terlalu banyak percobaan masuk dari jaringan ini. Coba lagi dalam ' . (int)ceil($sisaIp / 60) . ' menit.';
        } elseif ($identitas === '' || $sandi === '') {
            $galat = 'Isi nama pengguna atau email dan kata sandi.';
        } else {
            $p = cari_pengguna($identitas);
            if ($p === null) {
                password_verify($sandi, HASH_PALSU); // samakan waktu respons
                riwayat_login(null, $identitas, 'gagal');
                catat_gagal_ip();
                $galat = 'Nama pengguna atau email, atau kata sandi, salah.';
            } elseif ((int)$p['sisa_kunci'] > 0) {
                riwayat_login((int)$p['id_pengguna'], $identitas, 'terkunci');
                $galat = 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam ' . (int)ceil((int)$p['sisa_kunci'] / 60) . ' menit.';
            } elseif (!password_verify($sandi, $p['kata_sandi_hash'])) {
                riwayat_login((int)$p['id_pengguna'], $identitas, 'gagal');
                catat_gagal_ip();
                $sisa = catat_gagal($p);
                $galat = $sisa > 0
                    ? 'Nama pengguna atau email, atau kata sandi, salah. Sisa percobaan: ' . $sisa . '.'
                    : 'Terlalu banyak percobaan gagal. Akun dikunci selama ' . (int)konfig('kunci_menit', 15) . ' menit.';
            } else {
                $galat = cek_akun_boleh_masuk($p, $identitas) ?? '';
                if ($galat === '' && (int)$p['dua_faktor_aktif'] === 1) {
                    // Sandi benar: lanjut ke langkah kode dari aplikasi autentikator
                    sesi_mulai();
                    session_regenerate_id(true);
                    $_SESSION['2fa'] = ['uid' => (int)$p['id_pengguna'], 'identitas' => $identitas, 'sampai' => time() + 300, 'salah' => 0];
                    alihkan(url('login_2fa.php'));
                }
                if ($galat === '') {
                    selesai_masuk($p, $identitas);
                }
            }
        }
    } catch (Throwable $ex) {
        $galat = pesan_galat($ex);
    }
}

$akunCepat = [
    ['admin',      'Admin sistem',        'shield',     'Dashboard'],
    ['kepala.lab', 'Kepala laboratorium', 'clipboard',  'Dashboard (antrean persetujuan tingkat 1)'],
    ['teknisi',    'Teknisi lab',         'wrench',     'Dashboard (peminjaman siap serah)'],
    ['dosen',      'Dosen (peminjam)',    'graduation', 'Dashboard (ajukan peminjaman)'],
    ['mahasiswa',  'Mahasiswa (peminjam)', 'user',      'Dashboard (ajukan peminjaman)'],
];

tamu_awal('Masuk', 'Masuk ke sistem', 'Gunakan nama pengguna atau email Anda.');
if ($galat !== '') {
    echo pesan_inline('galat', $galat);
}
?>
<form method="post" action="<?= e(url('login.php')) ?>" autocomplete="on">
  <?= csrf_field() ?>
  <div class="field">
    <label for="identitas">Nama pengguna atau email</label>
    <input type="text" id="identitas" name="identitas" value="<?= e($identitasLama) ?>" autocomplete="username" required autofocus>
  </div>
  <div class="field">
    <label for="kata_sandi">Kata sandi</label>
    <input type="password" id="kata_sandi" name="kata_sandi" autocomplete="current-password" required>
  </div>
  <button class="tombol penuh" type="submit">Masuk</button>
  <div class="tautan-bawah">
    <a href="<?= e(url('lupa_sandi.php')) ?>">Lupa kata sandi</a>
    <a href="<?= e(url('tautan_masuk.php')) ?>">Masuk lewat tautan surel</a>
    <a href="<?= e(url('daftar.php')) ?>">Daftar akun baru</a>
  </div>
</form>
<?php
tamu_tutup_kartu();

if (konfig('mode_demo')) {
    echo '<section class="kartu panel-cepat" aria-labelledby="judulCepat"><h2 id="judulCepat">' . ikon('key', 20) . ' Masuk cepat</h2>';
    echo '<div class="pita-peringatan">' . ikon('alert', 18) . '<span>Mode demo aktif. Matikan mode_demo sebelum dipakai sungguhan.</span></div>';
    echo '<div class="grid-peran">';
    foreach ($akunCepat as [$nama, $peran, $ik, $tujuan]) {
        echo '<form method="post" action="' . e(url('login_cepat.php')) . '" class="kartu-peran">' . csrf_field()
            . '<input type="hidden" name="akun" value="' . e($nama) . '">'
            . '<header><span class="ikon-peran">' . ikon($ik, 22) . '</span><div><strong>' . e($peran) . '</strong><br><small class="muted">Tujuan: ' . e($tujuan) . '</small></div></header>'
            . '<button class="tombol penuh kecil" type="submit">Masuk sebagai ' . e($peran) . '</button></form>';
    }
    echo '</div></section>';
}
tamu_akhir();
