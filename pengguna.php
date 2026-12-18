<?php
// Pengguna dan Peran (admin sistem).
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('kelola_pengguna');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    $id = post_int('id_pengguna');
    try {
        if ($aksi === 'tambah') {
            $nama = post_str('nama');
            $nmp = strtolower(post_str('nama_pengguna'));
            $email = strtolower(post_str('email'));
            $sandi = is_string($_POST['kata_sandi'] ?? null) ? $_POST['kata_sandi'] : '';
            $peran = post_int('id_peran');
            if (mb_strlen($nama) < 3 || !preg_match('/^[a-z0-9._]{3,30}$/', $nmp) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $peran === 0) {
                throw new RuntimeException('Lengkapi nama, nama pengguna (huruf kecil/angka/titik/garis bawah), email yang valid, dan peran.');
            }
            if (($m = validasi_sandi($sandi)) !== null) {
                throw new RuntimeException($m);
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                q("INSERT INTO pengguna (nama, nama_pengguna, email, kata_sandi_hash, status) VALUES (?,?,?,?, 'aktif')", [$nama, $nmp, $email, password_hash($sandi, PASSWORD_BCRYPT)]);
                q('INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?,?)', [(int)$pdo->lastInsertId(), $peran]);
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            flash('ok', 'Akun ' . $nmp . ' berhasil ditambahkan.');
        } elseif ($aksi === 'ubah_peran') {
            $daftarPeran = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['id_peran'] ?? [])), fn($x) => $x > 0)));
            if (!$daftarPeran) {
                throw new RuntimeException('Pilih minimal satu peran.');
            }
            $kodeDipilih = semua('SELECT id_peran, kode_peran FROM peran WHERE id_peran IN (' . implode(',', array_fill(0, count($daftarPeran), '?')) . ')', $daftarPeran);
            if (count($kodeDipilih) !== count($daftarPeran)) {
                throw new RuntimeException('Peran tidak valid.');
            }
            if ($id === $u['id'] && !in_array('admin_sistem', array_column($kodeDipilih, 'kode_peran'), true)) {
                throw new RuntimeException('Anda tidak dapat mencabut peran admin dari akun Anda sendiri.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            try {
                q('DELETE FROM pengguna_peran WHERE id_pengguna = ?', [$id]);
                foreach ($daftarPeran as $idPeran) {
                    q('INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (?,?)', [$id, $idPeran]);
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            cabut_semua_sesi($id, $id === $u['id'] ? $u['id_sesi'] : null);
            flash('ok', 'Peran pengguna diperbarui.');
        } elseif ($aksi === 'nonaktif') {
            $alasan = post_str('alasan');
            if ($alasan === '') {
                throw new RuntimeException('Alasan menonaktifkan akun wajib diisi.');
            }
            if ($id === $u['id']) {
                throw new RuntimeException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            q("UPDATE pengguna SET status = 'nonaktif', alasan_status = ? WHERE id_pengguna = ?", [mb_substr($alasan, 0, 255), $id]);
            cabut_semua_sesi($id);
            flash('ok', 'Akun dinonaktifkan dan semua sesinya dicabut.');
        } elseif ($aksi === 'aktif') {
            q("UPDATE pengguna SET status = 'aktif', alasan_status = NULL WHERE id_pengguna = ?", [$id]);
            flash('ok', 'Akun diaktifkan kembali.');
        } elseif ($aksi === 'buka_kunci') {
            q('UPDATE pengguna SET percobaan_gagal = 0, dikunci_sampai = NULL WHERE id_pengguna = ?', [$id]);
            flash('ok', 'Kunci akun dibuka.');
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('pengguna.php'));
}

$peranSemua = semua('SELECT id_peran, nama_peran FROM peran ORDER BY id_peran');
$peranPerPengguna = [];
foreach (semua('SELECT id_pengguna, id_peran FROM pengguna_peran') as $pp) {
    $peranPerPengguna[(int)$pp['id_pengguna']][] = (int)$pp['id_peran'];
}
$daftar = semua(
    "SELECT p.id_pengguna, p.nama, p.nama_pengguna, p.email, p.status, p.alasan_status, p.dibuat_pada,
            (p.dikunci_sampai IS NOT NULL AND p.dikunci_sampai > NOW()) AS terkunci,
            MIN(r.id_peran) AS id_peran, GROUP_CONCAT(r.nama_peran SEPARATOR ', ') AS nama_peran
       FROM pengguna p LEFT JOIN pengguna_peran pp ON pp.id_pengguna = p.id_pengguna LEFT JOIN peran r ON r.id_peran = pp.id_peran
      GROUP BY p.id_pengguna ORDER BY p.id_pengguna"
);

halaman_awal('Pengguna dan Peran', 'pengguna.php');
judul_isi('Pengguna dan Peran', 'Tambah akun, ubah peran, aktifkan atau nonaktifkan, dan buka kunci akun.');
?>
<div class="kartu">
  <h2>Tambah akun</h2>
  <form method="post" action="<?= e(url('pengguna.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="baris-form">
      <div class="field"><label for="t_nama">Nama lengkap</label><input type="text" id="t_nama" name="nama" required></div>
      <div class="field"><label for="t_np">Nama pengguna</label><input type="text" id="t_np" name="nama_pengguna" required></div>
      <div class="field"><label for="t_em">Email</label><input type="email" id="t_em" name="email" required></div>
      <div class="field"><label for="t_sd">Kata sandi awal</label><input type="password" id="t_sd" name="kata_sandi" required autocomplete="new-password"></div>
      <div class="field"><label for="t_pr">Peran</label>
        <select id="t_pr" name="id_peran" required>
          <?php foreach ($peranSemua as $r): ?><option value="<?= (int)$r['id_peran'] ?>"><?= e($r['nama_peran']) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <button class="tombol" type="submit"><?= ikon('plus', 18) ?> Tambah akun</button>
  </form>
</div>

<div class="kartu">
  <h2>Daftar pengguna (<?= count($daftar) ?>)</h2>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $p): $id = (int)$p['id_pengguna']; ?>
      <tr>
        <td data-label="Pengguna"><strong><?= e($p['nama']) ?></strong><br><span class="muted kecil-teks"><?= e($p['nama_pengguna']) ?> &middot; <?= e($p['email']) ?></span></td>
        <td data-label="Peran">
          <form method="post" action="<?= e(url('pengguna.php')) ?>" class="aksi-baris">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah_peran"><input type="hidden" name="id_pengguna" value="<?= $id ?>">
            <label class="sr" for="pr<?= $id ?>" style="position:absolute;left:-9999px">Peran <?= e($p['nama']) ?></label>
            <fieldset class="peran-centang" style="border:0;padding:0;margin:0"><legend class="sr">Peran <?= e($p['nama']) ?></legend>
              <?php foreach ($peranSemua as $r): ?>
              <label style="display:block;font-weight:normal"><input type="checkbox" name="id_peran[]" value="<?= (int)$r['id_peran'] ?>"<?= in_array((int)$r['id_peran'], $peranPerPengguna[$id] ?? [], true) ? ' checked' : '' ?>> <?= e($r['nama_peran']) ?></label>
              <?php endforeach; ?>
            </fieldset>
            <button class="tombol sekunder kecil" type="submit">Simpan</button>
          </form>
        </td>
        <td data-label="Status"><?= badge($p['status']) ?><?= $p['terkunci'] ? ' ' . badge('terkunci', 'Terkunci') : '' ?>
          <?php if ($p['alasan_status']): ?><br><span class="muted kecil-teks">Alasan: <?= e($p['alasan_status']) ?></span><?php endif; ?></td>
        <td data-label="Tindakan">
          <?php if ($p['status'] === 'aktif' && $id !== $u['id']): ?>
            <details class="aksi"><summary>Nonaktifkan</summary><div class="isi-aksi">
              <form method="post" action="<?= e(url('pengguna.php')) ?>">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="nonaktif"><input type="hidden" name="id_pengguna" value="<?= $id ?>">
                <div class="field"><label for="al<?= $id ?>">Alasan (wajib)</label><input type="text" id="al<?= $id ?>" name="alasan" required maxlength="255"></div>
                <button class="tombol bahaya kecil" type="submit">Nonaktifkan akun</button>
              </form></div></details>
          <?php elseif ($p['status'] !== 'aktif'): ?>
            <form method="post" action="<?= e(url('pengguna.php')) ?>" class="satu-baris"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktif"><input type="hidden" name="id_pengguna" value="<?= $id ?>">
              <button class="tombol ok kecil" type="submit">Aktifkan</button></form>
          <?php endif; ?>
          <?php if ($p['terkunci']): ?>
            <form method="post" action="<?= e(url('pengguna.php')) ?>" class="satu-baris"><?= csrf_field() ?><input type="hidden" name="aksi" value="buka_kunci"><input type="hidden" name="id_pengguna" value="<?= $id ?>">
              <button class="tombol sekunder kecil" type="submit"><?= ikon('lock', 16) ?> Buka kunci</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php halaman_akhir();
