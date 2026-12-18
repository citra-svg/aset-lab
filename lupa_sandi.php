<?php
// Permintaan reset kata sandi. Surel disimulasikan (tautan tampil di layar dan ditulis ke storage/surel.log).
require __DIR__ . '/includes/bootstrap.php';
$tautan = '';
$terkirim = false;
$galat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $email = strtolower(post_str('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $galat = 'Format email tidak valid.';
    } else {
        try {
            $p = baris("SELECT id_pengguna, email FROM pengguna WHERE email = ? AND status = 'aktif'", [$email]);
            if ($p !== null) {
                $t = buat_token((int)$p['id_pengguna'], 'reset_sandi', (int)konfig('token_reset_menit', 30));
                $tautan = url_lengkap('reset_sandi.php?token=' . $t);
                kirim_surel_simulasi($p['email'], 'Reset kata sandi Aset Lab', $tautan);
            }
            $terkirim = true;
        } catch (Throwable $ex) {
            $galat = pesan_galat($ex);
        }
    }
}

tamu_awal('Lupa kata sandi', 'Lupa kata sandi', 'Masukkan email akun Anda. Tautan reset berlaku 30 menit dan hanya bisa dipakai sekali.');
if ($galat !== '') {
    echo pesan_inline('galat', $galat);
}
if ($terkirim) {
    echo pesan_inline('ok', 'Jika email terdaftar dan aktif, tautan reset telah dikirim.');
    if ($tautan !== '') {
        echo '<p class="muted kecil-teks">Simulasi surel (juga ditulis ke storage/surel.log):</p><div class="tautan-simulasi"><a href="' . e($tautan) . '">' . e($tautan) . '</a></div>';
    }
}
?>
<form method="post" action="<?= e(url('lupa_sandi.php')) ?>">
  <?= csrf_field() ?>
  <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required autocomplete="email"></div>
  <button class="tombol penuh" type="submit">Kirim tautan reset</button>
  <div class="tautan-bawah"><a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a></div>
</form>
<?php
tamu_tutup_kartu();
tamu_akhir();
