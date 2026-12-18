<?php
// Perawatan Aset: jadwalkan, mulai, selesaikan dengan biaya; perawatan berkala otomatis tiap N hari.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('kelola_perawatan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    try {
        if ($aksi === 'jadwal') {
            $aset = post_int('id_aset');
            $jenis = post_str('jenis');
            $tgl = post_str('tanggal_jadwal');
            $interval = post_str('interval_hari') === '' ? null : post_int('interval_hari');
            if ($aset === 0 || mb_strlen($jenis) < 3 || mb_strlen($jenis) > 100) {
                throw new RuntimeException('Pilih aset dan isi jenis perawatan (3 sampai 100 karakter).');
            }
            if (!tanggal_valid($tgl)) {
                throw new RuntimeException('Tanggal jadwal tidak valid.');
            }
            if ($interval !== null && ($interval < 1 || $interval > 3650)) {
                throw new RuntimeException('Interval perawatan berkala 1 sampai 3650 hari (kosongkan bila sekali saja).');
            }
            q("INSERT INTO perawatan (id_aset, jenis, tanggal_jadwal, id_teknisi, status, interval_hari, catatan) VALUES (?,?,?,?, 'terjadwal', ?, ?)",
                [$aset, $jenis, $tgl, $u['id'], $interval, post_str('catatan') ?: null]);
            flash('ok', 'Perawatan dijadwalkan.');
        } elseif ($aksi === 'mulai') {
            panggil('CALL sp_mulai_perawatan(?,?)', [post_int('id_perawatan'), $u['id']]);
            flash('ok', 'Perawatan dimulai. Status aset menjadi perawatan.');
        } elseif ($aksi === 'selesai') {
            $biaya = nilai_uang(post_str('biaya'));
            if ($biaya === null) {
                throw new RuntimeException('Biaya perawatan wajib diisi dengan angka (boleh 0).');
            }
            panggil('CALL sp_selesaikan_perawatan(?,?,?,?)', [post_int('id_perawatan'), $u['id'], $biaya, post_str('catatan')]);
            flash('ok', 'Perawatan selesai. Bila berkala, jadwal berikutnya dibuat otomatis.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('perawatan.php'));
}

$tab = in_array(get_str('status'), ['terjadwal', 'berjalan', 'selesai'], true) ? get_str('status') : '';
$data = semua('SELECT p.*, a.kode_aset, a.nama_aset, u.nama AS nama_teknisi FROM perawatan p JOIN aset a ON a.id_aset = p.id_aset LEFT JOIN pengguna u ON u.id_pengguna = p.id_teknisi '
    . ($tab ? 'WHERE p.status = ? ' : '') . "ORDER BY FIELD(p.status, 'berjalan', 'terjadwal', 'selesai'), p.tanggal_jadwal", $tab ? [$tab] : []);
$asetOpsi = semua("SELECT id_aset, kode_aset, nama_aset FROM aset WHERE dihapus_pada IS NULL ORDER BY kode_aset");

halaman_awal('Perawatan Aset', 'perawatan.php');
judul_isi('Perawatan aset', 'Jadwalkan perawatan, catat biaya, dan atur perawatan berkala otomatis.');
?>
<div class="kartu">
  <h2>Jadwalkan perawatan</h2>
  <form method="post" action="<?= e(url('perawatan.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="jadwal">
    <div class="baris-form">
      <div class="field"><label for="pa">Aset</label><select id="pa" name="id_aset" required><option value="">Pilih aset</option>
        <?php foreach ($asetOpsi as $a): ?><option value="<?= (int)$a['id_aset'] ?>"><?= e($a['kode_aset'] . ' - ' . $a['nama_aset']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="pj">Jenis perawatan</label><input type="text" id="pj" name="jenis" maxlength="100" required></div>
      <div class="field"><label for="pt">Tanggal jadwal</label><input type="date" id="pt" name="tanggal_jadwal" required></div>
      <div class="field"><label for="pi">Ulangi tiap (hari)</label><input type="number" id="pi" name="interval_hari" min="1" max="3650" placeholder="Kosong = sekali saja"><div class="bantuan">Perawatan berkala: jadwal berikutnya dibuat otomatis saat selesai.</div></div>
    </div>
    <div class="field"><label for="pc">Catatan</label><input type="text" id="pc" name="catatan" maxlength="255"></div>
    <button class="tombol" type="submit"><?= ikon('plus', 18) ?> Jadwalkan</button>
  </form>
</div>

<div class="kartu">
  <div class="tab"><?php foreach ([''=>'Semua','terjadwal'=>'Terjadwal','berjalan'=>'Berjalan','selesai'=>'Selesai'] as $k => $l): ?>
    <a class="<?= $tab === $k ? 'aktif' : '' ?>" href="<?= e(url('perawatan.php' . ($k !== '' ? '?status=' . $k : ''))) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
  <?php if (!$data): echo kosong('Belum ada perawatan', 'Jadwalkan perawatan pertama di atas.', 'wrench'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Aset</th><th>Jenis</th><th>Jadwal</th><th>Selesai</th><th class="angka">Biaya</th><th>Teknisi</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
    <?php foreach ($data as $p): $id = (int)$p['id_perawatan']; ?>
      <tr>
        <td><strong><?= e($p['kode_aset']) ?></strong><br><span class="muted kecil-teks"><?= e($p['nama_aset']) ?></span></td>
        <td><?= e($p['jenis']) ?><?= $p['interval_hari'] ? '<br><span class="muted kecil-teks">Berkala tiap ' . (int)$p['interval_hari'] . ' hari</span>' : '' ?><?= $p['catatan'] ? '<br><span class="muted kecil-teks">' . e($p['catatan']) . '</span>' : '' ?></td>
        <td><?= e(tgl($p['tanggal_jadwal'])) ?></td><td><?= e(tgl($p['tanggal_selesai'])) ?></td>
        <td class="angka"><?= $p['biaya'] !== null ? e(rupiah($p['biaya'])) : '-' ?></td>
        <td><?= e($p['nama_teknisi'] ?? '-') ?></td><td><?= badge($p['status']) ?></td>
        <td>
          <?php if ($p['status'] === 'terjadwal'): ?>
            <form method="post" action="<?= e(url('perawatan.php')) ?>" class="satu-baris"><?= csrf_field() ?><input type="hidden" name="aksi" value="mulai"><input type="hidden" name="id_perawatan" value="<?= $id ?>"><button class="tombol kecil" type="submit">Mulai</button></form>
          <?php elseif ($p['status'] === 'berjalan'): ?>
            <details class="aksi"><summary>Selesaikan</summary><div class="isi-aksi">
              <form method="post" action="<?= e(url('perawatan.php')) ?>">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="selesai"><input type="hidden" name="id_perawatan" value="<?= $id ?>">
                <div class="field"><label for="b<?= $id ?>">Biaya (Rp)</label><input type="text" id="b<?= $id ?>" name="biaya" inputmode="decimal" value="0" required></div>
                <div class="field"><label for="n<?= $id ?>">Catatan hasil</label><input type="text" id="n<?= $id ?>" name="catatan" maxlength="255"></div>
                <button class="tombol ok kecil" type="submit">Simpan dan selesai</button>
              </form></div></details>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php halaman_akhir();
