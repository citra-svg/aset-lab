<?php
// Verifikasi surel: mengaktifkan akun yang berstatus menunggu_verifikasi.
require __DIR__ . '/includes/bootstrap.php';
$ok = false;
try {
    $t = pakai_token(get_str('token'), 'verifikasi_surel');
    if ($t !== null) {
        atur_aktor((int)$t['id_pengguna']);
        $st = q("UPDATE pengguna SET status = 'aktif', alasan_status = NULL WHERE id_pengguna = ? AND status = 'menunggu_verifikasi'", [$t['id_pengguna']]);
        $ok = $st->rowCount() === 1;
    }
} catch (Throwable $ex) {
    catat_galat($ex);
}
tamu_awal('Verifikasi surel', 'Verifikasi surel');
echo $ok ? pesan_inline('ok', 'Surel terverifikasi. Akun Anda sudah aktif.')
         : pesan_inline('galat', 'Tautan verifikasi tidak valid, sudah dipakai, atau kedaluwarsa.');
echo '<a class="tombol penuh" href="' . e(url('login.php')) . '">Ke halaman masuk</a>';
tamu_tutup_kartu();
tamu_akhir();
