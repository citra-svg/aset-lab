<?php
// Ajukan Peminjaman (peminjam): pilih beberapa aset dan rentang tanggal, lihat keputusan, batalkan.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('ajukan_peminjaman');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    try {
        if ($aksi === 'ajukan') {
            sesi_mulai();
            $kunciKirim = post_str('kunci_pengajuan');
            if ($kunciKirim === '' || empty($_SESSION['kunci_pengajuan']) || !hash_equals((string)$_SESSION['kunci_pengajuan'], $kunciKirim)) {
                throw new RuntimeException('Formulir pengajuan sudah pernah dikirim atau kedaluwarsa. Muat ulang halaman.');
            }
            // Token dikonsumsi sebelum proses agar klik ganda / kirim ulang tidak membuat dokumen kedua.
            unset($_SESSION['kunci_pengajuan']);
            $ids = $_POST['aset'] ?? [];
            $ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids), static fn($x) => $x > 0))) : [];
            $pinjam = post_str('tanggal_pinjam');
            $kembali = post_str('tanggal_rencana_kembali');
            if (!$ids) {
                throw new RuntimeException('Pilih minimal satu aset.');
            }
            if (!tanggal_valid($pinjam) || !tanggal_valid($kembali)) {
                throw new RuntimeException('Tanggal pinjam dan tanggal rencana kembali wajib diisi dengan benar.');
            }
            // Validasi lampiran sebelum membuat dokumen; file hanya disimpan setelah dokumen berhasil dibuat.
            $fileLampiran = null;
            if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] !== UPLOAD_ERR_NO_FILE) {
                $f = $_FILES['lampiran'];
                if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024 || !is_uploaded_file($f['tmp_name'])) {
                    throw new RuntimeException('Lampiran gagal diunggah atau melebihi batas 5 MB.');
                }
                $fi = new finfo(FILEINFO_MIME_TYPE);
                $mime = $fi->file($f['tmp_name']);
                $ekst = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'];
                if (!isset($ekst[$mime])) throw new RuntimeException('Lampiran hanya boleh PDF, JPG, atau PNG.');
                $fileLampiran = ['tmp'=>$f['tmp_name'], 'mime'=>$mime, 'ext'=>$ekst[$mime], 'nama'=>basename((string)$f['name']), 'ukuran'=>(int)$f['size']];
            }
            // Kunci unik di database menjadi lapisan idempotensi kedua selain token sesi.
            // Permintaan yang sama tidak dapat membuat dokumen kedua meski dikirim ulang bersamaan.
            q('INSERT INTO idempotensi_pengajuan (kunci_hash,id_peminjam) VALUES (?,?)', [hash('sha256', $kunciKirim), $u['id']]);
            // Satu panggilan prosedur: dokumen dan semua rincian dalam satu transaksi.
            panggil('CALL sp_ajukan_peminjaman(?,?,?,?,?, @id_baru)', [$u['id'], $pinjam, $kembali, post_str('keperluan'), implode(',', $ids)]);
            $id = (int)nilai('SELECT @id_baru');
            if ($fileLampiran !== null) {
                $dir = __DIR__ . '/storage/lampiran';
                if (!is_dir($dir)) mkdir($dir, 0750, true);
                $namaSimpan = bin2hex(random_bytes(20)) . '.' . $fileLampiran['ext'];
                if (!move_uploaded_file($fileLampiran['tmp'], $dir . '/' . $namaSimpan)) throw new RuntimeException('Dokumen dibuat, tetapi lampiran gagal disimpan. Hubungi teknisi.');
                try {
                    q('INSERT INTO lampiran_dokumen (jenis_entitas,id_entitas,nama_asli,nama_simpan,mime_type,ukuran_byte,checksum_sha256,diunggah_oleh) VALUES (?,?,?,?,?,?,?,?)',
                      ['peminjaman',$id,$fileLampiran['nama'],$namaSimpan,$fileLampiran['mime'],$fileLampiran['ukuran'],hash_file('sha256',$dir.'/'.$namaSimpan),$u['id']]);
                } catch (Throwable $lampiranError) { @unlink($dir.'/'.$namaSimpan); throw $lampiranError; }
            }
            $d = baris('SELECT nomor_dokumen, total_nilai, tingkat_dibutuhkan FROM peminjaman WHERE id_peminjaman = ?', [$id]);
            flash('ok', 'Pengajuan ' . ($d['nomor_dokumen'] ?? '') . ' terkirim. Total ' . rupiah($d['total_nilai'] ?? 0) . ', butuh ' . (int)($d['tingkat_dibutuhkan'] ?? 1) . ' tingkat persetujuan.');
        } elseif ($aksi === 'batal') {
            panggil('CALL sp_batalkan_peminjaman(?,?)', [post_int('id_peminjaman'), $u['id']]);
            flash('ok', 'Pengajuan dibatalkan.');
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('ajukan.php'));
}

sesi_mulai();
if (empty($_SESSION['kunci_pengajuan'])) $_SESSION['kunci_pengajuan'] = bin2hex(random_bytes(24));
$kunciPengajuan = (string)$_SESSION['kunci_pengajuan'];

$aset = semua("SELECT id_aset, kode_aset, nama_aset, nama_lokasi, nilai_perolehan, kondisi FROM v_aset_lengkap
                WHERE dihapus_pada IS NULL AND status = 'tersedia' AND kondisi <> 'rusak_berat' ORDER BY kode_aset");
$saya = semua('SELECT * FROM v_peminjaman_lengkap WHERE id_peminjam = ? ORDER BY id_peminjaman DESC', [$u['id']]);

halaman_awal('Ajukan Peminjaman', 'ajukan.php');
judul_isi('Ajukan peminjaman', 'Pilih aset dan tanggal. Total di bawah Rp10.000.000 butuh 1 persetujuan; Rp10.000.000 atau lebih butuh 2 tingkat.');
?>
<div class="kartu">
  <form method="post" enctype="multipart/form-data" action="<?= e(url('ajukan.php')) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="ajukan"><input type="hidden" name="kunci_pengajuan" value="<?= e($kunciPengajuan) ?>">
    <div class="baris-form">
      <div class="field"><label for="tp">Tanggal pinjam</label><input type="date" id="tp" name="tanggal_pinjam" min="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label for="tk">Tanggal rencana kembali</label><input type="date" id="tk" name="tanggal_rencana_kembali" min="<?= e(date('Y-m-d')) ?>" required></div>
    </div>
    <div class="field"><label for="kp">Keperluan</label><input type="text" id="kp" name="keperluan" maxlength="255" required placeholder="Contoh: praktikum jaringan kelas luar"></div>
    <div class="field"><label for="lampiran">Lampiran pendukung (opsional)</label><input type="file" id="lampiran" name="lampiran" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"><small class="muted">PDF/JPG/PNG, maksimal 5 MB.</small></div>
    <div class="field">
      <label for="cariPilih">Pilih aset (tersedia)</label>
      <input type="search" id="cariPilih" placeholder="Cari kode atau nama aset" style="margin-bottom:12px">
      <?php if (!$aset): echo kosong('Belum ada aset tersedia', 'Coba lagi nanti.', 'box'); else: ?>
      <div class="daftar-pilih" id="daftarPilih">
        <?php foreach ($aset as $a): ?>
          <label class="kartu-pilih"><input type="checkbox" name="aset[]" value="<?= (int)$a['id_aset'] ?>" data-nilai="<?= e((string)(float)$a['nilai_perolehan']) ?>">
            <span><strong><?= e($a['kode_aset']) ?> &middot; <?= e($a['nama_aset']) ?></strong><span class="muted kecil-teks"><?= e($a['nama_lokasi']) ?> &middot; <?= e(rupiah($a['nilai_perolehan'])) ?><?= $a['kondisi'] !== 'baik' ? ' &middot; ' . e(label_status($a['kondisi'])) : '' ?></span></span></label>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="ringkas-pilih" id="ringkasPilih" aria-live="polite">Belum ada aset dipilih.</div>
    </div>
    <button class="tombol" type="submit">Kirim pengajuan</button>
  </form>
</div>

<div class="kartu">
  <h2>Pengajuan saya</h2>
  <?php if (!$saya): echo kosong('Belum ada pengajuan', 'Pengajuan Anda akan muncul di sini lengkap dengan keputusan.', 'calendar'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th>Dokumen</th><th>Periode</th><th class="angka">Nilai</th><th>Status</th><th>Keputusan</th><th>Tindakan</th></tr></thead><tbody>
    <?php foreach ($saya as $p):
        $kep = semua("SELECT s.tingkat, s.keputusan, s.catatan, s.waktu, u.nama FROM persetujuan s JOIN pengguna u ON u.id_pengguna = s.id_penyetuju
                       WHERE s.jenis_dokumen = 'peminjaman' AND s.id_dokumen = ? ORDER BY s.id_persetujuan", [$p['id_peminjaman']]);
        $rin = semua('SELECT a.kode_aset, a.nama_aset FROM rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset WHERE r.id_peminjaman = ?', [$p['id_peminjaman']]);
        $lampiran = semua("SELECT id_lampiran,nama_asli FROM lampiran_dokumen WHERE jenis_entitas='peminjaman' AND id_entitas=? ORDER BY id_lampiran", [$p['id_peminjaman']]); ?>
      <tr>
        <td><strong><?= e($p['nomor_dokumen']) ?></strong><br><span class="muted kecil-teks"><?= e($p['keperluan']) ?></span>
          <details class="aksi"><summary><?= count($rin) ?> aset</summary><div class="isi-aksi"><?php foreach ($rin as $r): echo e($r['kode_aset'] . ' - ' . $r['nama_aset']) . '<br>'; endforeach; ?></div></details>
          <?php foreach ($lampiran as $l): ?><a class="kecil-teks" href="<?= e(url('lampiran.php?id='.(int)$l['id_lampiran'])) ?>" target="_blank" rel="noopener">Lampiran: <?= e($l['nama_asli']) ?></a><br><?php endforeach; ?>
          <a class="kecil-teks" href="<?= e(url('cetak_peminjaman.php?id='.(int)$p['id_peminjaman'])) ?>" target="_blank" rel="noopener">Cetak bukti peminjaman</a></td>
        <td><?= e(tgl($p['tanggal_pinjam'])) ?> - <?= e(tgl($p['tanggal_rencana_kembali'])) ?></td>
        <td class="angka"><?= e(rupiah($p['total_nilai'])) ?><br><span class="muted kecil-teks"><?= (int)$p['tingkat_dibutuhkan'] ?> tingkat</span></td>
        <td><?= badge($p['status']) ?><?= $p['terlambat'] ? '<br>' . badge('kedaluwarsa', 'Terlambat ' . (int)$p['hari_terlambat'] . ' hari') : '' ?></td>
        <td><?php if (!$kep): ?><span class="muted">Menunggu keputusan</span><?php endif; foreach ($kep as $k): ?>
          <div class="kecil-teks"><strong>Tingkat <?= (int)$k['tingkat'] ?>:</strong> <?= badge($k['keputusan']) ?> oleh <?= e($k['nama']) ?><?= $k['catatan'] ? '<br><span class="muted">&ldquo;' . e($k['catatan']) . '&rdquo;</span>' : '' ?></div><?php endforeach; ?></td>
        <td><?php if (in_array($p['status'], ['diajukan', 'menunggu_tingkat_2', 'disetujui'], true)): ?>
          <form method="post" action="<?= e(url('ajukan.php')) ?>" class="satu-baris" data-konfirmasi="Batalkan pengajuan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>"><button class="tombol bahaya kecil" type="submit">Batalkan</button></form>
          <?php else: ?>-<?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php halaman_akhir();
