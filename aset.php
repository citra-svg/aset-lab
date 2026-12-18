<?php
// Data Aset: pencarian, filter bertingkat, paginasi di server, tambah/ubah, hapus lembut dan pulihkan.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('kelola_aset');

$KONDISI = ['baik', 'rusak_ringan', 'rusak_berat'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    $kembali = url('aset.php');
    try {
        if ($aksi === 'simpan') {
            $id = post_int('id_aset');
            $kode = strtoupper(post_str('kode_aset'));
            $nama = post_str('nama_aset');
            $kat = post_int('id_kategori');
            $lok = post_int('id_lokasi');
            $nilai = nilai_uang(post_str('nilai_perolehan'));
            $tgl = post_str('tanggal_perolehan');
            $kond = post_str('kondisi');
            $balik = url('aset.php?aksi=' . ($id ? 'ubah&id=' . $id : 'tambah'));
            if (!preg_match('/^[A-Z0-9._-]{2,30}$/', $kode)) {
                throw new RuntimeException('Kode aset 2 sampai 30 karakter (huruf, angka, titik, strip).');
            }
            if (mb_strlen($nama) < 3 || mb_strlen($nama) > 150) {
                throw new RuntimeException('Nama aset 3 sampai 150 karakter.');
            }
            if ($kat === 0 || $lok === 0) {
                throw new RuntimeException('Pilih kategori dan lokasi.');
            }
            if ($nilai === null) {
                throw new RuntimeException('Nilai perolehan tidak valid (contoh: 8500000).');
            }
            if (!tanggal_valid($tgl)) {
                throw new RuntimeException('Tanggal perolehan tidak valid.');
            }
            if (!in_array($kond, $KONDISI, true)) {
                throw new RuntimeException('Kondisi tidak valid.');
            }
            $fotoBaru = unggah_foto_aset('foto');
            if ($id > 0) {
                q('UPDATE aset SET kode_aset=?, nama_aset=?, id_kategori=?, id_lokasi=?, nilai_perolehan=?, tanggal_perolehan=?, kondisi=? WHERE id_aset=? AND dihapus_pada IS NULL',
                    [$kode, $nama, $kat, $lok, $nilai, $tgl, $kond, $id]);
                flash('ok', 'Data aset diperbarui.');
            } else {
                q("INSERT INTO aset (kode_aset, nama_aset, id_kategori, id_lokasi, nilai_perolehan, tanggal_perolehan, kondisi, status) VALUES (?,?,?,?,?,?,?, 'tersedia')",
                    [$kode, $nama, $kat, $lok, $nilai, $tgl, $kond]);
                flash('ok', 'Aset ' . $kode . ' ditambahkan.');
            }
            if ($fotoBaru !== null) {
                $idFoto = $id > 0 ? $id : (int)db()->lastInsertId();
                $lamaFoto = (string)nilai('SELECT foto_aset FROM aset WHERE id_aset = ?', [$idFoto]);
                q('UPDATE aset SET foto_aset = ? WHERE id_aset = ?', [$fotoBaru, $idFoto]);
                hapus_foto_aset($lamaFoto);
            }
        } elseif ($aksi === 'hapus') {
            q('UPDATE aset SET dihapus_pada = NOW() WHERE id_aset = ? AND dihapus_pada IS NULL', [post_int('id_aset')]);
            flash('ok', 'Aset dihapus (hapus lembut). Masih bisa dipulihkan dan tetap tampil di riwayat peminjaman.');
        } elseif ($aksi === 'pulihkan') {
            q('UPDATE aset SET dihapus_pada = NULL WHERE id_aset = ?', [post_int('id_aset')]);
            flash('ok', 'Aset dipulihkan.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
        alihkan($balik ?? $kembali);
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
        alihkan($balik ?? $kembali);
    }
    alihkan($kembali);
}

$katPohon = ambil_pohon('kategori');
$lokPohon = ambil_pohon('lokasi');
$mode = get_str('aksi');

/* ---------- Formulir tambah / ubah ---------- */
if ($mode === 'tambah' || $mode === 'ubah') {
    $a = ['id_aset' => 0, 'kode_aset' => '', 'nama_aset' => '', 'id_kategori' => '', 'id_lokasi' => '', 'nilai_perolehan' => '', 'tanggal_perolehan' => '', 'kondisi' => 'baik'];
    if ($mode === 'ubah') {
        $a = baris('SELECT * FROM aset WHERE id_aset = ? AND dihapus_pada IS NULL', [get_int('id')]);
        if ($a === null) {
            flash('galat', 'Aset tidak ditemukan atau sudah dihapus.');
            alihkan(url('aset.php'));
        }
        $a['nilai_perolehan'] = (string)(int)$a['nilai_perolehan'] === (string)$a['nilai_perolehan'] ? $a['nilai_perolehan'] : $a['nilai_perolehan'];
    }
    halaman_awal($mode === 'tambah' ? 'Tambah Aset' : 'Ubah Aset', 'aset.php');
    judul_isi($mode === 'tambah' ? 'Tambah aset' : 'Ubah aset', 'Status aset (tersedia, dipinjam, perawatan) dikelola otomatis oleh alur peminjaman dan perawatan.');
    ?>
<div class="kartu">
  <form method="post" action="<?= e(url('aset.php')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_aset" value="<?= (int)$a['id_aset'] ?>">
    <div class="baris-form">
      <div class="field"><label for="kode">Kode aset</label><input type="text" id="kode" name="kode_aset" value="<?= e($a['kode_aset']) ?>" required maxlength="30"></div>
      <div class="field"><label for="nama">Nama aset</label><input type="text" id="nama" name="nama_aset" value="<?= e($a['nama_aset']) ?>" required maxlength="150"></div>
      <div class="field"><label for="kat">Kategori</label><select id="kat" name="id_kategori" required><option value="">Pilih kategori</option><?= opsi_pohon($katPohon, $a['id_kategori']) ?></select></div>
      <div class="field"><label for="lok">Lokasi</label><select id="lok" name="id_lokasi" required><option value="">Pilih lokasi</option><?= opsi_pohon($lokPohon, $a['id_lokasi']) ?></select></div>
      <div class="field"><label for="nil">Nilai perolehan (Rp)</label><input type="text" id="nil" name="nilai_perolehan" inputmode="decimal" value="<?= e($a['nilai_perolehan'] !== '' ? (string)(float)$a['nilai_perolehan'] : '') ?>" required><div class="bantuan">Nilai total pinjaman Rp10.000.000 atau lebih memerlukan 2 tingkat persetujuan.</div></div>
      <div class="field"><label for="tgl">Tanggal perolehan</label><input type="date" id="tgl" name="tanggal_perolehan" value="<?= e($a['tanggal_perolehan']) ?>" required></div>
      <div class="field"><label for="kon">Kondisi</label><select id="kon" name="kondisi"><?php foreach ($KONDISI as $k): ?><option value="<?= e($k) ?>"<?= $a['kondisi'] === $k ? ' selected' : '' ?>><?= e(label_status($k)) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="foto">Foto aset (opsional: JPG, PNG, atau WEBP, maks 2 MB)</label>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <?php $fotoSekarang = (string)nilai('SELECT foto_aset FROM aset WHERE id_aset = ?', [(int)$a['id_aset']]); if ($fotoSekarang !== ''): ?>
      <div class="bantuan"><img src="<?= e(url('foto_aset.php?id=' . (int)$a['id_aset'])) ?>" alt="Foto saat ini" style="max-width:200px;border-radius:8px;margin-top:8px"> Unggah foto baru untuk menggantinya.</div>
      <?php endif; ?></div>
    <div class="aksi-baris"><button class="tombol" type="submit">Simpan</button><a class="tombol sekunder" href="<?= e(url('aset.php')) ?>">Batal</a></div>
  </form>
</div>
    <?php
    halaman_akhir();
    exit;
}

/* ---------- Daftar ---------- */
$cari = get_str('q');
$kat = get_int('kategori');
$lok = get_int('lokasi');
$status = get_str('status');
$tampilHapus = get_str('hapus') === '1';
$hal = max(1, get_int('hal', 1));
$per = 10;

$cte = [];
$parCte = [];
$where = [$tampilHapus ? 'v.dihapus_pada IS NOT NULL' : 'v.dihapus_pada IS NULL'];
$parWhere = [];
if ($kat > 0) {
    $cte[] = 'kt AS (SELECT id_kategori FROM kategori_aset WHERE id_kategori = ? UNION ALL SELECT k.id_kategori FROM kategori_aset k JOIN kt ON k.id_induk = kt.id_kategori)';
    $parCte[] = $kat;
    $where[] = 'v.id_kategori IN (SELECT id_kategori FROM kt)';
}
if ($lok > 0) {
    $cte[] = 'lt AS (SELECT id_lokasi FROM lokasi WHERE id_lokasi = ? UNION ALL SELECT l.id_lokasi FROM lokasi l JOIN lt ON l.id_induk = lt.id_lokasi)';
    $parCte[] = $lok;
    $where[] = 'v.id_lokasi IN (SELECT id_lokasi FROM lt)';
}
if (in_array($status, ['tersedia', 'dipinjam', 'perawatan'], true)) {
    $where[] = 'v.status = ?';
    $parWhere[] = $status;
}
if ($cari !== '') {
    $where[] = '(v.kode_aset LIKE ? OR v.nama_aset LIKE ?)';
    $like = '%' . addcslashes($cari, '%_\\') . '%';
    $parWhere[] = $like;
    $parWhere[] = $like;
}
$prefix = $cte ? 'WITH RECURSIVE ' . implode(', ', $cte) . ' ' : '';
$sqlWhere = ' WHERE ' . implode(' AND ', $where);
$param = array_merge($parCte, $parWhere);

$total = (int)nilai($prefix . 'SELECT COUNT(*) FROM v_aset_lengkap v' . $sqlWhere, $param);
$maxHal = max(1, (int)ceil($total / $per));
$hal = min($hal, $maxHal);
$offset = ($hal - 1) * $per;
$data = semua($prefix . 'SELECT v.* FROM v_aset_lengkap v' . $sqlWhere . ' ORDER BY v.kode_aset LIMIT ' . $per . ' OFFSET ' . $offset, $param);

$qs = array_filter(['q' => $cari, 'kategori' => $kat ?: '', 'lokasi' => $lok ?: '', 'status' => $status, 'hapus' => $tampilHapus ? '1' : ''], static fn($x) => $x !== '' && $x !== null);

halaman_awal('Data Aset', 'aset.php');
judul_isi('Data aset', 'Cari, saring, dan kelola aset laboratorium.', '<a class="tombol" href="' . e(url('aset.php?aksi=tambah')) . '">' . ikon('plus', 18) . ' Tambah aset</a>');
?>
<div class="kartu">
  <form method="get" action="<?= e(url('aset.php')) ?>" class="filter">
    <div class="field"><label for="fq">Cari kode atau nama</label><input type="search" id="fq" name="q" value="<?= e($cari) ?>"></div>
    <div class="field"><label for="fk">Kategori</label><select id="fk" name="kategori"><option value="">Semua kategori</option><?= opsi_pohon($katPohon, $kat ?: null) ?></select></div>
    <div class="field"><label for="fl">Lokasi</label><select id="fl" name="lokasi"><option value="">Semua lokasi</option><?= opsi_pohon($lokPohon, $lok ?: null) ?></select></div>
    <div class="field"><label for="fs">Status</label><select id="fs" name="status"><option value="">Semua status</option>
      <?php foreach (['tersedia', 'dipinjam', 'perawatan'] as $s): ?><option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(label_status($s)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label class="cek-baris" for="fh"><input type="checkbox" id="fh" name="hapus" value="1"<?= $tampilHapus ? ' checked' : '' ?>> Tampilkan yang dihapus</label></div>
    <div class="aksi-baris"><button class="tombol" type="submit"><?= ikon('search', 18) ?> Terapkan</button><a class="tombol sekunder" href="<?= e(url('aset.php')) ?>">Atur ulang</a></div>
  </form>
</div>
<div class="kartu">
  <p class="muted"><?= $total ?> aset ditemukan<?= $tampilHapus ? ' (yang dihapus)' : '' ?>. Halaman <?= $hal ?> dari <?= $maxHal ?>.</p>
  <?php if (!$data): echo kosong('Tidak ada aset yang cocok', 'Ubah kata kunci atau filter, atau tambahkan aset baru.', 'box'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Kode</th><th>Nama</th><th>Kategori</th><th>Lokasi</th><th class="angka">Nilai</th><th>Kondisi</th><th>Status</th><th>Tindakan</th></tr></thead>
    <tbody>
    <?php foreach ($data as $r): $id = (int)$r['id_aset']; ?>
      <tr>
        <td><strong><?= e($r['kode_aset']) ?></strong></td>
        <td><a href="<?= e(url('aset_detail.php?id=' . $id)) ?>"><?= e($r['nama_aset']) ?></a></td>
        <td><?= e($r['nama_kategori']) ?></td><td><?= e($r['nama_lokasi']) ?></td>
        <td class="angka"><?= e(rupiah($r['nilai_perolehan'])) ?></td>
        <td><?= badge($r['kondisi']) ?></td>
        <td><?= $r['dihapus_pada'] ? badge('nonaktif', 'Dihapus') : badge($r['status']) ?></td>
        <td>
          <?php if ($r['dihapus_pada']): ?>
            <form method="post" action="<?= e(url('aset.php')) ?>" class="satu-baris"><?= csrf_field() ?><input type="hidden" name="aksi" value="pulihkan"><input type="hidden" name="id_aset" value="<?= $id ?>"><button class="tombol ok kecil" type="submit"><?= ikon('rotate', 16) ?> Pulihkan</button></form>
          <?php else: ?>
            <div class="aksi-baris">
              <a class="tombol sekunder kecil" href="<?= e(url('aset_detail.php?id=' . $id)) ?>"><?= ikon('eye', 16) ?> Detail</a>
              <a class="tombol sekunder kecil" href="<?= e(url('aset.php?aksi=ubah&id=' . $id)) ?>"><?= ikon('edit', 16) ?> Ubah</a>
              <form method="post" action="<?= e(url('aset.php')) ?>" class="satu-baris" data-konfirmasi="Hapus aset <?= e($r['kode_aset']) ?>? Aset bisa dipulihkan kembali.">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_aset" value="<?= $id ?>"><button class="tombol bahaya kecil" type="submit"><?= ikon('trash', 16) ?> Hapus</button></form>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= navigasi_halaman($total, $per, $hal, $qs) ?>
  <?php endif; ?>
</div>
<?php halaman_akhir();
