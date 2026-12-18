<?php
// Pendaftaran akun peminjam. Akun aktif setelah tautan verifikasi surel (simulasi) dibuka.
require __DIR__ . '/includes/bootstrap.php';
if (pengguna_saat_ini() !== null) {
    alihkan(url('dashboard.php'));
}

$galat = [];
$v = ['nama' => '', 'nama_pengguna' => '', 'email' => ''];
$tautan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $v['nama'] = post_str('nama');
    $v['nama_pengguna'] = strtolower(post_str('nama_pengguna'));
    $v['email'] = strtolower(post_str('email'));
    $sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';
    $ulang = is_string($_POST['ulang_sandi'] ?? null) ? $_POST['ulang_sandi'] : '';

    if (mb_strlen($v['nama']) < 3 || mb_strlen($v['nama']) > 100) {
        $galat[] = 'Nama lengkap 3 sampai 100 karakter.';
    }
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $v['nama_pengguna'])) {
        $galat[] = 'Nama pengguna 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    }
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 120) {
        $galat[] = 'Format email tidak valid.';
    }
    if (($m = validasi_sandi($sandi)) !== null) {
        $galat[] = $m;
    } elseif ($sandi !== $ulang) {
        $galat[] = 'Konfirmasi kata sandi tidak sama.';
    }

    if ($galat === []) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            q('INSERT INTO pengguna (nama, nama_pengguna, email, kata_sandi_hash, status) VALUES (?,?,?,?,?)',
                [$v['nama'], $v['nama_pengguna'], $v['email'], password_hash($sandi, PASSWORD_BCRYPT), 'menunggu_verifikasi']);
            $id = (int)$pdo->lastInsertId();
            q("INSERT INTO pengguna_peran (id_pengguna, id_peran) SELECT ?, id_peran FROM peran WHERE kode_peran = 'peminjam'", [$id]);
            $pdo->commit();
            $token = buat_token($id, 'verifikasi_surel', (int)konfig('token_verifikasi_menit', 1440));
            $tautan = url_lengkap('verifikasi.php?token=' . $token);
            kirim_surel_simulasi($v['email'], 'Verifikasi akun Aset Lab', $tautan);
        } catch (Throwable $ex) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $galat[] = ($ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1062)
                ? 'Nama pengguna atau email sudah dipakai.' : pesan_galat($ex);
        }
    }
}

tamu_awal('Daftar', 'Daftar akun peminjam', 'Akun baru berperan peminjam dan perlu diverifikasi lewat surel.');
if ($tautan !== '') {
    echo pesan_inline('ok', 'Pendaftaran berhasil. Surel verifikasi disimulasikan: tautan ditampilkan di bawah dan ditulis ke storage/surel.log.');
    echo '<p>Buka tautan ini untuk mengaktifkan akun (berlaku 24 jam, sekali pakai):</p><div class="tautan-simulasi"><a href="' . e($tautan) . '">' . e($tautan) . '</a></div>';
    echo '<div class="tautan-bawah"><a href="' . e(url('login.php')) . '">Kembali ke halaman masuk</a></div>';
} else {
    foreach ($galat as $g) {
        echo pesan_inline('galat', $g);
    }
    ?>
<form method="post" action="<?= e(url('daftar.php')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($v['nama']) ?>" required autocomplete="name"></div>
  <div class="baris-form">
    <div class="field"><label for="nama_pengguna">Nama pengguna</label><input type="text" id="nama_pengguna" name="nama_pengguna" value="<?= e($v['nama_pengguna']) ?>" required autocomplete="username"></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="email"></div>
  </div>
  <div class="baris-form">
    <div class="field"><label for="kata_sandi">Kata sandi</label><input type="password" id="kata_sandi" name="kata_sandi" required autocomplete="new-password"><div class="bantuan">Minimal 8 karakter, berisi huruf dan angka.</div></div>
    <div class="field"><label for="ulang_sandi">Ulangi kata sandi</label><input type="password" id="ulang_sandi" name="ulang_sandi" required autocomplete="new-password"></div>
  </div>
  <button class="tombol penuh" type="submit">Daftar</button>
  <div class="tautan-bawah"><a href="<?= e(url('login.php')) ?>">Sudah punya akun? Masuk</a></div>
</form>
<?php
}
tamu_tutup_kartu();
tamu_akhir();
