<?php
// Tautan masuk sekali pakai (15 menit). Tanpa token: formulir permintaan. Dengan token: masuk.
require __DIR__ . '/includes/bootstrap.php';

$token = get_str('token');
if ($token !== '') {
    $t = pakai_token($token, 'tautan_masuk');
    if ($t === null) {
        flash('galat', 'Tautan masuk tidak valid, sudah dipakai, atau kedaluwarsa.');
        alihkan(url('tautan_masuk.php'));
    }
    $p = baris('SELECT id_pengguna, nama, nama_pengguna, email, status, alasan_status, 0 AS sisa_kunci FROM pengguna WHERE id_pengguna = ?', [$t['id_pengguna']]);
    $p2 = $p ? cari_pengguna($p['nama_pengguna']) : null;
    $galat = $p2 ? cek_akun_boleh_masuk($p2, $p2['nama_pengguna']) : 'Akun tidak ditemukan.';
    if ($galat !== null) {
        flash('galat', $galat);
        alihkan(url('login.php'));
    }
    selesai_masuk($p2, $p2['nama_pengguna']);
}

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
                $t = buat_token((int)$p['id_pengguna'], 'tautan_masuk', (int)konfig('token_masuk_menit', 15));
                $tautan = url_lengkap('tautan_masuk.php?token=' . $t);
                kirim_surel_simulasi($p['email'], 'Tautan masuk Aset Lab', $tautan);
            }
            $terkirim = true;
        } catch (Throwable $ex) {
            $galat = pesan_galat($ex);
        }
    }
}

tamu_awal('Masuk lewat tautan', 'Masuk lewat tautan surel', 'Tanpa kata sandi: tautan berlaku 15 menit dan hanya bisa dipakai sekali.');
if ($galat !== '') {
    echo pesan_inline('galat', $galat);
}
if ($terkirim) {
    echo pesan_inline('ok', 'Jika email terdaftar dan aktif, tautan masuk telah dikirim.');
    if ($tautan !== '') {
        echo '<p class="muted kecil-teks">Simulasi surel (juga ditulis ke storage/surel.log):</p><div class="tautan-simulasi"><a href="' . e($tautan) . '">' . e($tautan) . '</a></div>';
    }
}
?>
<form method="post" action="<?= e(url('tautan_masuk.php')) ?>">
  <?= csrf_field() ?>
  <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" required autocomplete="email"></div>
  <button class="tombol penuh" type="submit">Kirim tautan masuk</button>
  <div class="tautan-bawah"><a href="<?= e(url('login.php')) ?>">Kembali ke halaman masuk</a></div>
</form>
<?php
tamu_tutup_kartu();
tamu_akhir();
