<?php
// Profil dan Keamanan: ganti kata sandi, sesi aktif, keluar dari semua perangkat, riwayat masuk.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    try {
        if ($aksi === 'sandi') {
            $lama = is_string($_POST['sandi_lama'] ?? null) ? $_POST['sandi_lama'] : '';
            $baru = is_string($_POST['sandi_baru'] ?? null) ? $_POST['sandi_baru'] : '';
            $ulang = is_string($_POST['ulang_sandi'] ?? null) ? $_POST['ulang_sandi'] : '';
            $hash = (string)nilai('SELECT kata_sandi_hash FROM pengguna WHERE id_pengguna = ?', [$u['id']]);
            if (!password_verify($lama, $hash)) {
                throw new RuntimeException('Kata sandi lama salah.');
            }
            if (($m = validasi_sandi($baru)) !== null) {
                throw new RuntimeException($m);
            }
            if ($baru !== $ulang) {
                throw new RuntimeException('Konfirmasi kata sandi baru tidak sama.');
            }
            q('UPDATE pengguna SET kata_sandi_hash = ? WHERE id_pengguna = ?', [password_hash($baru, PASSWORD_BCRYPT), $u['id']]);
            cabut_semua_sesi($u['id'], $u['id_sesi']);
            flash('ok', 'Kata sandi diganti. Sesi di perangkat lain dikeluarkan.');
        } elseif ($aksi === 'cabut') {
            q('UPDATE sesi SET dicabut_pada = NOW() WHERE id_sesi = ? AND id_pengguna = ? AND dicabut_pada IS NULL', [post_int('id_sesi'), $u['id']]);
            flash('ok', 'Sesi dicabut.');
            if (post_int('id_sesi') === $u['id_sesi']) {
                alihkan(url('login.php'));
            }
        } elseif ($aksi === 'cabut_semua') {
            cabut_semua_sesi($u['id']);
            sesi_mulai();
            flash('info', 'Anda keluar dari semua perangkat.');
            alihkan(url('login.php'));
        } elseif ($aksi === 'mulai_2fa') {
            $rahasia = random_bytes(20);
            $_SESSION['2fa_pengaturan'] = ['rahasia' => base32_encode($rahasia), 'sampai' => time() + 900];
            flash('info', 'Masukkan kode dari aplikasi autentikator untuk mengonfirmasi.');
        } elseif ($aksi === 'konfirmasi_2fa') {
            sesi_mulai();
            $st = $_SESSION['2fa_pengaturan'] ?? null;
            if (!is_array($st) || (int)$st['sampai'] < time()) {
                throw new RuntimeException('Pengaturan kedaluwarsa. Mulai ulang dari awal.');
            }
            $kode = preg_replace('/\s+/', '', post_str('kode'));
            $raw = base32_decode($st['rahasia']);
            $langkah = totp_cocok($raw, $kode, 0);
            if ($langkah === null) {
                throw new RuntimeException('Kode tidak cocok. Pastikan jam perangkat Anda akurat, lalu coba lagi.');
            }
            q('UPDATE pengguna SET rahasia_2fa = ?, dua_faktor_aktif = 1, langkah_2fa_terakhir = ? WHERE id_pengguna = ?',
                [enkripsi_rahasia($raw), $langkah, $u['id']]);
            unset($_SESSION['2fa_pengaturan']);
            flash('ok', 'Verifikasi dua langkah diaktifkan.');
        } elseif ($aksi === 'matikan_2fa') {
            $hash = (string)nilai('SELECT kata_sandi_hash FROM pengguna WHERE id_pengguna = ?', [$u['id']]);
            if (!password_verify((string)($_POST['sandi_konfirmasi'] ?? ''), $hash)) {
                throw new RuntimeException('Kata sandi salah. Verifikasi dua langkah tidak dimatikan.');
            }
            q('UPDATE pengguna SET rahasia_2fa = NULL, dua_faktor_aktif = 0, langkah_2fa_terakhir = NULL WHERE id_pengguna = ?', [$u['id']]);
            flash('ok', 'Verifikasi dua langkah dimatikan.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('profil.php'));
}

$sesi = semua('SELECT id_sesi, perangkat, dibuat_pada, kedaluwarsa_pada FROM sesi WHERE id_pengguna = ? AND dicabut_pada IS NULL AND kedaluwarsa_pada > NOW() ORDER BY id_sesi DESC', [$u['id']]);
$riwayat = semua('SELECT waktu, alamat_jaringan, perangkat, hasil FROM riwayat_login WHERE id_pengguna = ? ORDER BY id_riwayat DESC LIMIT 15', [$u['id']]);

halaman_awal('Profil dan Keamanan', 'profil.php');
judul_isi('Profil dan keamanan', $u['nama'] . ' (' . $u['nama_pengguna'] . ') - ' . $u['nama_peran']);
?>
<div class="grid dua">
  <div class="kartu"><h2>Ganti kata sandi</h2>
    <form method="post" action="<?= e(url('profil.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
      <div class="field"><label for="sl">Kata sandi lama</label><input type="password" id="sl" name="sandi_lama" required autocomplete="current-password"></div>
      <div class="field"><label for="sb">Kata sandi baru</label><input type="password" id="sb" name="sandi_baru" required autocomplete="new-password"><div class="bantuan">Minimal 8 karakter, berisi huruf dan angka, bukan sandi umum.</div></div>
      <div class="field"><label for="su">Ulangi kata sandi baru</label><input type="password" id="su" name="ulang_sandi" required autocomplete="new-password"></div>
      <button class="tombol" type="submit">Simpan kata sandi</button>
    </form></div>
  <div class="kartu"><h2>Informasi akun</h2>
    <dl class="daftar-def"><dt>Nama</dt><dd><?= e($u['nama']) ?></dd><dt>Nama pengguna</dt><dd><?= e($u['nama_pengguna']) ?></dd><dt>Email</dt><dd><?= e($u['email']) ?></dd><dt>Peran</dt><dd><?= e($u['nama_peran']) ?></dd></dl>
    <form method="post" action="<?= e(url('profil.php')) ?>" data-konfirmasi="Keluar dari semua perangkat, termasuk perangkat ini?" style="margin-top:16px">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="cabut_semua"><button class="tombol bahaya" type="submit"><?= ikon('logout', 18) ?> Keluar dari semua perangkat</button></form></div>
</div>

<?php
$tfaAktif = (int)nilai('SELECT dua_faktor_aktif FROM pengguna WHERE id_pengguna = ?', [$u['id']]) === 1;
$setup = $_SESSION['2fa_pengaturan'] ?? null;
if (!$tfaAktif && is_array($setup) && (int)$setup['sampai'] >= time()) {
    $rahasia32 = $setup['rahasia'];
    $uri = 'otpauth://totp/' . rawurlencode('Aset Lab:' . $u['nama_pengguna']) . '?secret=' . $rahasia32 . '&issuer=' . rawurlencode('Aset Lab');
}
?>
<div class="kartu"><h2>Verifikasi dua langkah</h2>
<?php if ($tfaAktif): ?>
  <p>Aktif. Setiap masuk, Anda diminta kode 6 digit dari aplikasi autentikator.</p>
  <form method="post" action="<?= e(url('profil.php')) ?>" data-konfirmasi="Matikan verifikasi dua langkah?">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="matikan_2fa">
    <div class="field"><label for="sk">Kata sandi untuk konfirmasi</label><input type="password" id="sk" name="sandi_konfirmasi" required autocomplete="current-password"></div>
    <button class="tombol bahaya" type="submit">Matikan verifikasi dua langkah</button>
  </form>
<?php elseif (isset($rahasia32)): ?>
  <p>Tambahkan akun ini ke aplikasi autentikator (Google Authenticator, Microsoft Authenticator, atau sejenisnya) dengan memasukkan kunci berikut secara manual:</p>
  <p><code style="font-size:1.1em;letter-spacing:.08em"><?= e(trim(chunk_split($rahasia32, 4, ' '))) ?></code></p>
  <p class="bantuan">Tautan untuk aplikasi: <a href="<?= e($uri) ?>"><?= e($uri) ?></a></p>
  <form method="post" action="<?= e(url('profil.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="konfirmasi_2fa">
    <div class="field"><label for="kf">Kode 6 digit dari aplikasi</label><input type="text" id="kf" name="kode" inputmode="numeric" maxlength="7" required autocomplete="one-time-code"></div>
    <button class="tombol" type="submit">Konfirmasi dan aktifkan</button>
  </form>
<?php else: ?>
  <p>Belum aktif. Dengan verifikasi dua langkah, kata sandi saja tidak cukup untuk masuk.</p>
  <form method="post" action="<?= e(url('profil.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="mulai_2fa">
    <button class="tombol" type="submit">Atur verifikasi dua langkah</button>
  </form>
<?php endif; ?>
</div>

<div class="kartu"><h2>Sesi aktif (<?= count($sesi) ?>)</h2>
  <div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Perangkat</th><th>Dibuat</th><th>Berakhir</th><th>Tindakan</th></tr></thead><tbody>
  <?php foreach ($sesi as $s): ?>
    <tr><td><?= e(mb_substr($s['perangkat'] ?? '-', 0, 90)) ?><?= (int)$s['id_sesi'] === $u['id_sesi'] ? ' ' . badge('aktif', 'Perangkat ini') : '' ?></td><td><?= e(tglwaktu($s['dibuat_pada'])) ?></td><td><?= e(tglwaktu($s['kedaluwarsa_pada'])) ?></td>
    <td><form method="post" action="<?= e(url('profil.php')) ?>" class="satu-baris"><?= csrf_field() ?><input type="hidden" name="aksi" value="cabut"><input type="hidden" name="id_sesi" value="<?= (int)$s['id_sesi'] ?>"><button class="tombol sekunder kecil" type="submit">Cabut</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>

<div class="kartu"><h2>Riwayat masuk</h2>
  <?php if (!$riwayat): echo kosong('Belum ada riwayat', '', 'lock'); else: ?>
  <div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Waktu</th><th>Alamat jaringan</th><th>Perangkat</th><th>Hasil</th></tr></thead><tbody>
  <?php foreach ($riwayat as $r): ?><tr><td><?= e(tglwaktu($r['waktu'])) ?></td><td><?= e($r['alamat_jaringan'] ?? '-') ?></td><td><?= e(mb_substr($r['perangkat'] ?? '-', 0, 90)) ?></td><td><?= badge($r['hasil']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php halaman_akhir();
