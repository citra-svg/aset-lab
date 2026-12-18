<?php
// Lokasi dan Kategori: pohon bertingkat dibaca dengan WITH RECURSIVE.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('kelola_lokasi');

$jenis = get_str('jenis', 'lokasi') === 'kategori' ? 'kategori' : 'lokasi';
$c = konfig_pohon($jenis);
$aksiUrl = url('lokasi.php?jenis=' . $jenis);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    try {
        $nama = post_str('nama');
        $induk = post_str('id_induk') === '' ? null : post_int('id_induk');
        if ($aksi === 'tambah') {
            if ($nama === '' || mb_strlen($nama) > 100) {
                throw new RuntimeException('Nama wajib diisi (maksimal 100 karakter).');
            }
            q("INSERT INTO {$c['tabel']} ({$c['nama']}, id_induk) VALUES (?,?)", [$nama, $induk]);
            flash('ok', $c['judul'] . ' ditambahkan.');
        } elseif ($aksi === 'ubah') {
            $id = post_int('id');
            if ($nama === '' || mb_strlen($nama) > 100) {
                throw new RuntimeException('Nama wajib diisi (maksimal 100 karakter).');
            }
            if ($induk !== null && in_array($induk, id_turunan($jenis, $id), true)) {
                throw new RuntimeException('Induk tidak boleh diganti menjadi dirinya sendiri atau turunannya.');
            }
            q("UPDATE {$c['tabel']} SET {$c['nama']} = ?, id_induk = ? WHERE {$c['pk']} = ?", [$nama, $induk, $id]);
            flash('ok', $c['judul'] . ' diperbarui.');
        } elseif ($aksi === 'hapus') {
            $id = post_int('id');
            if ((int)nilai("SELECT COUNT(*) FROM {$c['tabel']} WHERE id_induk = ?", [$id]) > 0) {
                throw new RuntimeException('Tidak dapat dihapus: masih memiliki turunan. Hapus atau pindahkan turunannya dahulu.');
            }
            if ((int)nilai("SELECT COUNT(*) FROM aset WHERE {$c['fk']} = ?", [$id]) > 0) {
                throw new RuntimeException('Tidak dapat dihapus: masih dipakai oleh data aset.');
            }
            q("DELETE FROM {$c['tabel']} WHERE {$c['pk']} = ?", [$id]);
            flash('ok', $c['judul'] . ' dihapus.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan($aksiUrl);
}

$pohon = ambil_pohon($jenis);
$jumlahAset = [];
foreach (semua("SELECT {$c['fk']} AS k, COUNT(*) AS n FROM aset WHERE dihapus_pada IS NULL GROUP BY {$c['fk']}") as $b) {
    $jumlahAset[(int)$b['k']] = (int)$b['n'];
}

halaman_awal('Lokasi dan Kategori', 'lokasi.php');
judul_isi('Lokasi dan Kategori', 'Struktur bertingkat untuk menata aset.');
echo '<div class="tab" role="tablist"><a class="' . ($jenis === 'lokasi' ? 'aktif' : '') . '" href="' . e(url('lokasi.php?jenis=lokasi')) . '">Lokasi</a>'
    . '<a class="' . ($jenis === 'kategori' ? 'aktif' : '') . '" href="' . e(url('lokasi.php?jenis=kategori')) . '">Kategori aset</a></div>';
?>
<div class="kartu">
  <h2>Tambah <?= e(strtolower($c['judul'])) ?></h2>
  <form method="post" action="<?= e($aksiUrl) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="baris-form">
      <div class="field"><label for="nm">Nama</label><input type="text" id="nm" name="nama" maxlength="100" required></div>
      <div class="field"><label for="ind">Induk</label><select id="ind" name="id_induk"><?= opsi_pohon($pohon, null, [], true) ?></select></div>
    </div>
    <button class="tombol" type="submit"><?= ikon('plus', 18) ?> Tambah</button>
  </form>
</div>
<div class="kartu">
  <h2>Pohon <?= e(strtolower($c['judul'])) ?></h2>
  <?php if (!$pohon): echo kosong('Belum ada data', 'Tambahkan simpul pertama di atas.', 'layers'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Nama</th><th class="angka">Aset</th><th>Tindakan</th></tr></thead>
    <tbody>
    <?php foreach ($pohon as $n): $id = (int)$n['id']; ?>
      <tr>
        <td data-label="Nama"><span class="pohon-indent" style="padding-left:<?= (int)$n['kedalaman'] * 24 ?>px"><?= $n['kedalaman'] > 0 ? '&#8627; ' : '' ?><strong><?= e($n['nama']) ?></strong></span></td>
        <td class="angka" data-label="Aset"><?= (int)($jumlahAset[$id] ?? 0) ?></td>
        <td data-label="Tindakan">
          <details class="aksi"><summary>Ubah</summary><div class="isi-aksi">
            <form method="post" action="<?= e($aksiUrl) ?>">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= $id ?>">
              <div class="field"><label for="n<?= $id ?>">Nama</label><input type="text" id="n<?= $id ?>" name="nama" value="<?= e($n['nama']) ?>" maxlength="100" required></div>
              <div class="field"><label for="i<?= $id ?>">Induk</label><select id="i<?= $id ?>" name="id_induk"><?= opsi_pohon($pohon, $n['id_induk'], id_turunan($jenis, $id), true) ?></select></div>
              <button class="tombol kecil" type="submit">Simpan</button>
            </form></div></details>
          <form method="post" action="<?= e($aksiUrl) ?>" class="satu-baris" data-konfirmasi="Hapus &quot;<?= e($n['nama']) ?>&quot;?">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="tombol bahaya kecil" type="submit"><?= ikon('trash', 16) ?> Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php halaman_akhir();
