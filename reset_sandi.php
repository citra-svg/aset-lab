<?php
// Atur kata sandi baru dengan token sekali pakai (30 menit).
require __DIR__ . '/includes/bootstrap.php';
$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('token') : get_str('token');
$galat = '';
$valid = lihat_token($token, 'reset_sandi') !== null;

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $baru = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';
    $ulang = is_string($_POST['ulang_sandi'] ?? null) ? $_POST['ulang_sandi'] : '';
    if (($m = validasi_sandi($baru)) !== null) {
        $galat = $m;
    } elseif ($baru !== $ulang) {
        $galat = 'Konfirmasi kata sandi tidak sama.';
    } else {
        try {
            $t = pakai_token($token, 'reset_sandi');
            if ($t === null) {
                $galat = 'Tautan sudah dipakai atau kedaluwarsa.';
                $valid = false;
            } else {
                q('UPDATE pengguna SET kata_sandi_hash = ?, percobaan_gagal = 0, dikunci_sampai = NULL WHERE id_pengguna = ?',
                    [password_hash($baru, PASSWORD_BCRYPT), $t['id_pengguna']]);
                cabut_semua_sesi((int)$t['id_pengguna']);
                flash('ok', 'Kata sandi berhasil diganti. Silakan masuk.');
                alihkan(url('login.php'));
            }
        } catch (Throwable $ex) {
            $galat = pesan_galat($ex);
        }
    }
}

tamu_awal('Atur kata sandi baru', 'Atur kata sandi baru');
if (!$valid) {
    echo pesan_inline('galat', $galat !== '' ? $galat : 'Tautan tidak valid, sudah dipakai, atau kedaluwarsa. Minta tautan baru.');
    echo '<div class="tautan-bawah"><a href="' . e(url('lupa_sandi.php')) . '">Minta tautan reset baru</a></div>';
} else {
    if ($galat !== '') {
        echo pesan_inline('galat', $galat);
    }
    ?>
<form method="post" action="<?= e(url('reset_sandi.php')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e($token) ?>">
  <div class="field"><label for="kata_sandi">Kata sandi baru</label><input type="password" id="kata_sandi" name="kata_sandi" required autocomplete="new-password"><div class="bantuan">Minimal 8 karakter, berisi huruf dan angka.</div></div>
  <div class="field"><label for="ulang_sandi">Ulangi kata sandi baru</label><input type="password" id="ulang_sandi" name="ulang_sandi" required autocomplete="new-password"></div>
  <button class="tombol penuh" type="submit">Simpan kata sandi</button>
</form>
<?php
}
tamu_tutup_kartu();
tamu_akhir();
