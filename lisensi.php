<?php
// Lisensi Perangkat Lunak: masa berlaku, sisa hari, dan status dari fn_status_lisensi.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('kelola_lisensi');

function topeng_kunci(string $k): string
{
    $n = mb_strlen($k);
    return $n <= 4 ? str_repeat('•', $n) : str_repeat('•', min(12, $n - 4)) . mb_substr($k, -4);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    try {
        if ($aksi === 'simpan') {
            $id = post_int('id_lisensi');
            $nama = post_str('nama_perangkat_lunak');
            $kunci = post_str('kunci_lisensi');
            $jumlah = post_int('jumlah_pengguna');
            $akhir = post_str('tanggal_berakhir');
            $aset = post_str('id_aset') === '' ? null : post_int('id_aset');
            if (mb_strlen($nama) < 2 || mb_strlen($nama) > 150) {
                throw new RuntimeException('Nama perangkat lunak 2 sampai 150 karakter.');
            }
            if ($id === 0 && $kunci === '') {
                throw new RuntimeException('Kunci lisensi wajib diisi.');
            }
            if ($jumlah < 1) {
                throw new RuntimeException('Jumlah pengguna minimal 1.');
            }
            if (!tanggal_valid($akhir)) {
                throw new RuntimeException('Tanggal berakhir tidak valid.');
            }
            if ($id > 0) {
                // Kunci kosong berarti tidak diubah
                q("UPDATE lisensi_perangkat_lunak SET nama_perangkat_lunak=?, kunci_lisensi=IF(? = '', kunci_lisensi, ?), jumlah_pengguna=?, tanggal_berakhir=?, id_aset=? WHERE id_lisensi=?",
                    [$nama, $kunci, $kunci, $jumlah, $akhir, $aset, $id]);
                flash('ok', 'Lisensi diperbarui.');
            } else {
                q('INSERT INTO lisensi_perangkat_lunak (nama_perangkat_lunak, kunci_lisensi, jumlah_pengguna, tanggal_berakhir, id_aset) VALUES (?,?,?,?,?)',
                    [$nama, $kunci, $jumlah, $akhir, $aset]);
                flash('ok', 'Lisensi ditambahkan.');
            }
        } elseif ($aksi === 'hapus') {
            q('DELETE FROM lisensi_perangkat_lunak WHERE id_lisensi = ?', [post_int('id_lisensi')]);
            flash('ok', 'Lisensi dihapus.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('lisensi.php'));
}

$status = get_str('status');
$edit = get_int('ubah');
$where = '';
$par = [];
if (in_array($status, ['aktif', 'segera_berakhir', 'kedaluwarsa'], true)) {
    $where = 'WHERE status_lisensi = ?';
    $par[] = $status;
}
$data = semua("SELECT * FROM v_lisensi_status $where ORDER BY tanggal_berakhir", $par);
$asetOpsi = semua('SELECT id_aset, kode_aset, nama_aset FROM aset WHERE dihapus_pada IS NULL ORDER BY kode_aset');
$e = $edit ? baris('SELECT * FROM lisensi_perangkat_lunak WHERE id_lisensi = ?', [$edit]) : null;

halaman_awal('Lisensi Perangkat Lunak', 'lisensi.php');
judul_isi('Lisensi perangkat lunak', 'Pantau masa berlaku lisensi dan perpanjang sebelum habis.');
?>
<div class="kartu">
  <h2><?= $e ? 'Ubah lisensi' : 'Tambah lisensi' ?></h2>
  <form method="post" action="<?= e(url('lisensi.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id_lisensi" value="<?= (int)($e['id_lisensi'] ?? 0) ?>">
    <div class="baris-form">
      <div class="field"><label for="ln">Nama perangkat lunak</label><input type="text" id="ln" name="nama_perangkat_lunak" value="<?= e($e['nama_perangkat_lunak'] ?? '') ?>" required></div>
      <div class="field"><label for="lk">Kunci lisensi</label><input type="text" id="lk" name="kunci_lisensi" autocomplete="off" <?= $e ? '' : 'required' ?>>
        <?php if ($e): ?><div class="bantuan">Kosongkan jika kunci tidak diubah (kunci saat ini: <?= e(topeng_kunci($e['kunci_lisensi'])) ?>).</div><?php endif; ?></div>
      <div class="field"><label for="lj">Jumlah pengguna</label><input type="number" id="lj" name="jumlah_pengguna" min="1" value="<?= (int)($e['jumlah_pengguna'] ?? 1) ?>" required></div>
      <div class="field"><label for="lt">Tanggal berakhir</label><input type="date" id="lt" name="tanggal_berakhir" value="<?= e($e['tanggal_berakhir'] ?? '') ?>" required></div>
      <div class="field"><label for="la">Terpasang pada aset (opsional)</label>
        <select id="la" name="id_aset"><option value="">Tidak terkait aset</option>
          <?php foreach ($asetOpsi as $a): ?><option value="<?= (int)$a['id_aset'] ?>"<?= ($e['id_aset'] ?? null) == $a['id_aset'] ? ' selected' : '' ?>><?= e($a['kode_aset'] . ' - ' . $a['nama_aset']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="aksi-baris"><button class="tombol" type="submit">Simpan</button><?php if ($e): ?><a class="tombol sekunder" href="<?= e(url('lisensi.php')) ?>">Batal</a><?php endif; ?></div>
  </form>
</div>

<div class="kartu">
  <div class="tab"><?php foreach ([''=>'Semua','aktif'=>'Aktif','segera_berakhir'=>'Segera berakhir','kedaluwarsa'=>'Kedaluwarsa'] as $k => $l): ?>
    <a class="<?= $status === $k ? 'aktif' : '' ?>" href="<?= e(url('lisensi.php' . ($k !== '' ? '?status=' . $k : ''))) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
  <?php if (!$data): echo kosong('Belum ada lisensi pada filter ini', '', 'key'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Perangkat lunak</th><th>Kunci</th><th class="angka">Pengguna</th><th>Berakhir</th><th class="angka">Sisa hari</th><th>Aset</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
    <?php foreach ($data as $l): ?>
      <tr>
        <td><strong><?= e($l['nama_perangkat_lunak']) ?></strong></td>
        <td class="mono"><?= e(topeng_kunci($l['kunci_lisensi'])) ?></td>
        <td class="angka"><?= (int)$l['jumlah_pengguna'] ?></td>
        <td><?= e(tgl($l['tanggal_berakhir'])) ?></td>
        <td class="angka"><?= (int)$l['sisa_hari'] < 0 ? 'Lewat ' . abs((int)$l['sisa_hari']) : (int)$l['sisa_hari'] ?></td>
        <td><?= $l['kode_aset'] ? e($l['kode_aset']) : '-' ?></td>
        <td><?= badge($l['status_lisensi']) ?></td>
        <td><div class="aksi-baris"><a class="tombol sekunder kecil" href="<?= e(url('lisensi.php?ubah=' . (int)$l['id_lisensi'])) ?>"><?= ikon('edit', 16) ?> Ubah</a>
          <form method="post" action="<?= e(url('lisensi.php')) ?>" class="satu-baris" data-konfirmasi="Hapus lisensi ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_lisensi" value="<?= (int)$l['id_lisensi'] ?>"><button class="tombol bahaya kecil" type="submit"><?= ikon('trash', 16) ?> Hapus</button></form></div></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php halaman_akhir();
