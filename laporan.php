<?php
// Laporan dan analitik: filter aman, perbandingan periode, tabel silang, favorit, dan ekspor.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('lihat_laporan');

$daftarStatus = [
    '' => 'Semua status', 'diajukan' => 'Diajukan', 'menunggu_tingkat_2' => 'Menunggu persetujuan tingkat 2',
    'disetujui' => 'Disetujui', 'dipinjam' => 'Dipinjam', 'dikembalikan' => 'Dikembalikan',
    'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan',
];
$awalBawaan = (new DateTimeImmutable('first day of this month'))->modify('-11 months')->format('Y-m-d');
$akhirBawaan = date('Y-m-d');

// Memuat filter laporan tersimpan milik pengguna yang sedang masuk.
$muat = get_int('muat');
$tersimpanDipilih = null;
if ($muat > 0) {
    $tersimpanDipilih = baris('SELECT * FROM laporan_tersimpan WHERE id_laporan = ? AND id_pengguna = ?', [$muat, $u['id']]);
    if ($tersimpanDipilih) {
        $filterTersimpan = json_decode((string)$tersimpanDipilih['filter_json'], true) ?: [];
        $_GET['mulai'] = $filterTersimpan['mulai'] ?? $awalBawaan;
        $_GET['sampai'] = $filterTersimpan['sampai'] ?? $akhirBawaan;
        $_GET['kategori'] = (string)($filterTersimpan['kategori'] ?? '');
        $_GET['lokasi'] = (string)($filterTersimpan['lokasi'] ?? '');
        $_GET['status'] = (string)($filterTersimpan['status'] ?? '');
    }
}

$mulai = get_str('mulai', $awalBawaan);
$sampai = get_str('sampai', $akhirBawaan);
if (!tanggal_valid($mulai)) $mulai = $awalBawaan;
if (!tanggal_valid($sampai)) $sampai = $akhirBawaan;
if ($mulai > $sampai) { [$mulai, $sampai] = [$sampai, $mulai]; }
$idKategori = get_int('kategori');
$idLokasi = get_int('lokasi');
$status = get_str('status');
if (!array_key_exists($status, $daftarStatus)) $status = '';

// Penanganan penyimpanan dan penghapusan filter favorit dengan CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    if ($aksi === 'simpan') {
        $nama = post_str('nama_laporan');
        if ($nama === '' || mb_strlen($nama) > 80) {
            flash('galat', 'Nama laporan wajib diisi (maksimal 80 karakter).');
        } else {
            $f = [
                'mulai' => post_str('mulai', $awalBawaan), 'sampai' => post_str('sampai', $akhirBawaan),
                'kategori' => post_int('kategori'), 'lokasi' => post_int('lokasi'), 'status' => post_str('status'),
            ];
            if (!tanggal_valid($f['mulai']) || !tanggal_valid($f['sampai']) || $f['mulai'] > $f['sampai'] || !array_key_exists($f['status'], $daftarStatus)) {
                flash('galat', 'Filter laporan tidak valid.');
            } else {
                q('INSERT INTO laporan_tersimpan (id_pengguna, nama_laporan, filter_json) VALUES (?, ?, ?)', [$u['id'], $nama, json_encode($f, JSON_UNESCAPED_UNICODE)]);
                flash('ok', 'Filter laporan berhasil disimpan.');
            }
        }
    } elseif ($aksi === 'hapus') {
        $idHapus = post_int('id_laporan');
        if ($idHapus > 0) {
            q('DELETE FROM laporan_tersimpan WHERE id_laporan = ? AND id_pengguna = ?', [$idHapus, $u['id']]);
            flash('ok', 'Laporan tersimpan dihapus.');
        }
    }
    alihkan(url('laporan.php?' . http_build_query(['mulai' => $mulai, 'sampai' => $sampai, 'kategori' => $idKategori, 'lokasi' => $idLokasi, 'status' => $status])));
}

$kategori = semua('SELECT id_kategori, nama_kategori FROM kategori_aset ORDER BY nama_kategori');
$lokasi = semua('SELECT id_lokasi, nama_lokasi FROM lokasi ORDER BY nama_lokasi');

// Kondisi disusun hanya dari kolom tetap dan nilai terikat parameter (prepared statement).
$whereA = ['a.dihapus_pada IS NULL'];
$paramA = [];
if ($idKategori > 0) { $whereA[] = 'a.id_kategori = ?'; $paramA[] = $idKategori; }
if ($idLokasi > 0) { $whereA[] = 'a.id_lokasi = ?'; $paramA[] = $idLokasi; }
$sqlWhereA = implode(' AND ', $whereA);

$whereP = ['p.tanggal_pinjam BETWEEN ? AND ?'];
$paramP = [$mulai, $sampai];
if ($status !== '') { $whereP[] = 'p.status = ?'; $paramP[] = $status; }
if ($idKategori > 0 || $idLokasi > 0) {
    $exists = ['r.id_peminjaman = p.id_peminjaman'];
    if ($idKategori > 0) { $exists[] = 'a2.id_kategori = ?'; $paramP[] = $idKategori; }
    if ($idLokasi > 0) { $exists[] = 'a2.id_lokasi = ?'; $paramP[] = $idLokasi; }
    $whereP[] = 'EXISTS (SELECT 1 FROM rincian_peminjaman r JOIN aset a2 ON a2.id_aset = r.id_aset WHERE ' . implode(' AND ', $exists) . ')';
}
$sqlWhereP = implode(' AND ', $whereP);

$whereR = ['COALESCE(p.tanggal_selesai, p.tanggal_jadwal) BETWEEN ? AND ?', "p.status = 'selesai'", 'a.dihapus_pada IS NULL'];
$paramR = [$mulai, $sampai];
if ($idKategori > 0) { $whereR[] = 'a.id_kategori = ?'; $paramR[] = $idKategori; }
if ($idLokasi > 0) { $whereR[] = 'a.id_lokasi = ?'; $paramR[] = $idLokasi; }
$sqlWhereR = implode(' AND ', $whereR);

// Ekspor menggunakan filter yang sama dengan tampilan laporan.
$ekspor = get_str('ekspor');
if ($ekspor === 'aset') {
    kirim_csv('laporan_aset.csv', ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Nilai perolehan', 'Kondisi', 'Status'],
        semua("SELECT a.kode_aset, a.nama_aset, k.nama_kategori, l.nama_lokasi, a.nilai_perolehan, a.kondisi, a.status
                 FROM aset a JOIN kategori_aset k ON k.id_kategori=a.id_kategori JOIN lokasi l ON l.id_lokasi=a.id_lokasi
                WHERE $sqlWhereA ORDER BY a.kode_aset", $paramA));
} elseif ($ekspor === 'peminjaman') {
    kirim_csv('laporan_peminjaman.csv', ['Bulan', 'Jumlah peminjaman', 'Total nilai'],
        semua("SELECT DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') AS bulan, COUNT(DISTINCT p.id_peminjaman) AS jumlah, COALESCE(SUM(p.total_nilai),0) AS nilai
                 FROM peminjaman p WHERE $sqlWhereP GROUP BY DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') ORDER BY bulan", $paramP));
} elseif ($ekspor === 'populer') {
    kirim_csv('laporan_aset_terpopuler.csv', ['Kode', 'Nama', 'Jumlah dipinjam'],
        semua("SELECT a.kode_aset, a.nama_aset, COUNT(*) AS jumlah_pinjam FROM rincian_peminjaman r
                 JOIN peminjaman p ON p.id_peminjaman=r.id_peminjaman JOIN aset a ON a.id_aset=r.id_aset
                WHERE $sqlWhereP AND p.status IN ('dipinjam','dikembalikan') GROUP BY a.id_aset,a.kode_aset,a.nama_aset ORDER BY jumlah_pinjam DESC", $paramP));
} elseif ($ekspor === 'perawatan') {
    kirim_csv('laporan_biaya_perawatan.csv', ['Kode', 'Nama', 'Jumlah perawatan', 'Total biaya'],
        semua("SELECT a.kode_aset,a.nama_aset,COUNT(*) AS jumlah,COALESCE(SUM(p.biaya),0) AS total_biaya
                 FROM perawatan p JOIN aset a ON a.id_aset=p.id_aset WHERE $sqlWhereR GROUP BY a.id_aset,a.kode_aset,a.nama_aset ORDER BY total_biaya DESC", $paramR));
}

$ringkas = baris("SELECT COUNT(*) AS total, COALESCE(SUM(a.nilai_perolehan),0) AS nilai,
                         COALESCE(SUM(a.status='tersedia'),0) AS tersedia, COALESCE(SUM(a.status='dipinjam'),0) AS dipinjam,
                         COALESCE(SUM(a.status='perawatan'),0) AS perawatan,
                         COALESCE(SUM(a.kondisi='baik'),0) AS baik, COALESCE(SUM(a.kondisi='rusak_ringan'),0) AS rusak_ringan,
                         COALESCE(SUM(a.kondisi='rusak_berat'),0) AS rusak_berat FROM v_aset_lengkap a WHERE $sqlWhereA", $paramA);
$jumlahPinjam = (int)nilai("SELECT COUNT(*) FROM v_peminjaman_lengkap p WHERE $sqlWhereP", $paramP);
$jumlahTerlambat = (int)nilai("SELECT COUNT(*) FROM v_peminjaman_lengkap p WHERE $sqlWhereP AND p.terlambat=1", $paramP);
$bulanan = semua("SELECT DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') AS ym, COUNT(DISTINCT p.id_peminjaman) AS jumlah, COALESCE(SUM(p.total_nilai),0) AS nilai
                    FROM v_peminjaman_lengkap p WHERE $sqlWhereP GROUP BY ym ORDER BY ym", $paramP);
$peta = array_column($bulanan, 'jumlah', 'ym');
$tren = semua("SELECT data_bulan.ym, data_bulan.jumlah, data_bulan.jumlah - COALESCE(LAG(data_bulan.jumlah) OVER (ORDER BY data_bulan.ym), 0) AS perubahan
                 FROM (SELECT DATE_FORMAT(p.tanggal_pinjam, '%Y-%m') AS ym, COUNT(DISTINCT p.id_peminjaman) AS jumlah
                         FROM peminjaman p WHERE $sqlWhereP GROUP BY DATE_FORMAT(p.tanggal_pinjam, '%Y-%m')) data_bulan
                ORDER BY data_bulan.ym", $paramP);
$ringkasanTerjadwal = semua('SELECT * FROM ringkasan_laporan_bulanan ORDER BY tahun DESC, bulan DESC LIMIT 6');

// Perbandingan dengan periode sebelumnya yang panjangnya sama.
$jumlahHari = (int)(new DateTimeImmutable($mulai))->diff(new DateTimeImmutable($sampai))->days + 1;
$awalSebelum = (new DateTimeImmutable($mulai))->modify('-' . $jumlahHari . ' days')->format('Y-m-d');
$akhirSebelum = (new DateTimeImmutable($mulai))->modify('-1 day')->format('Y-m-d');
$wherePrev = ['p.tanggal_pinjam BETWEEN ? AND ?'];
$paramPrev = [$awalSebelum, $akhirSebelum];
if ($status !== '') { $wherePrev[] = 'p.status = ?'; $paramPrev[] = $status; }
if ($idKategori > 0 || $idLokasi > 0) {
    $existsPrev = ['r.id_peminjaman = p.id_peminjaman'];
    if ($idKategori > 0) { $existsPrev[] = 'a2.id_kategori = ?'; $paramPrev[] = $idKategori; }
    if ($idLokasi > 0) { $existsPrev[] = 'a2.id_lokasi = ?'; $paramPrev[] = $idLokasi; }
    $wherePrev[] = 'EXISTS (SELECT 1 FROM rincian_peminjaman r JOIN aset a2 ON a2.id_aset=r.id_aset WHERE ' . implode(' AND ', $existsPrev) . ')';
}
$jumlahSebelum = (int)nilai('SELECT COUNT(*) FROM v_peminjaman_lengkap p WHERE ' . implode(' AND ', $wherePrev), $paramPrev);
$selisih = $jumlahPinjam - $jumlahSebelum;
$persen = $jumlahSebelum > 0 ? ($selisih / $jumlahSebelum * 100) : null;

$populer = semua("SELECT a.kode_aset,a.nama_aset,COUNT(*) AS jumlah_pinjam
                    FROM rincian_peminjaman r JOIN peminjaman p ON p.id_peminjaman=r.id_peminjaman JOIN aset a ON a.id_aset=r.id_aset
                   WHERE $sqlWhereP AND p.status IN ('dipinjam','dikembalikan') GROUP BY a.id_aset,a.kode_aset,a.nama_aset ORDER BY jumlah_pinjam DESC,a.kode_aset LIMIT 20", $paramP);
$rawat = semua("SELECT a.kode_aset,a.nama_aset,COUNT(*) AS jumlah,COALESCE(SUM(p.biaya),0) AS total_biaya
                  FROM perawatan p JOIN aset a ON a.id_aset=p.id_aset WHERE $sqlWhereR GROUP BY a.id_aset,a.kode_aset,a.nama_aset ORDER BY total_biaya DESC", $paramR);
$totalBiaya = array_sum(array_column($rawat, 'total_biaya'));
$silang = semua("SELECT k.nama_kategori, COUNT(*) AS total, SUM(a.status='tersedia') AS tersedia,
                        SUM(a.status='dipinjam') AS dipinjam, SUM(a.status='perawatan') AS perawatan
                   FROM aset a JOIN kategori_aset k ON k.id_kategori=a.id_kategori WHERE $sqlWhereA
                  GROUP BY k.id_kategori,k.nama_kategori ORDER BY total DESC", $paramA);
$tersimpan = semua('SELECT id_laporan,nama_laporan,dibuat_pada FROM laporan_tersimpan WHERE id_pengguna=? ORDER BY dibuat_pada DESC', [$u['id']]);

// Susun grafik dengan label bulan lengkap, maksimal 24 bulan terakhir pada rentang terpilih.
$awalGrafik = new DateTimeImmutable($mulai);
$akhirGrafik = new DateTimeImmutable($sampai);
if ($awalGrafik->diff($akhirGrafik)->days > 730) $awalGrafik = $akhirGrafik->modify('-23 months')->modify('first day of this month');
$seriGrafik = [];
$namaBulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$cursor = $awalGrafik->modify('first day of this month');
while ($cursor <= $akhirGrafik && count($seriGrafik) < 24) {
    $key = $cursor->format('Y-m');
    $seriGrafik[$namaBulan[(int)$cursor->format('n') - 1] . ' ' . $cursor->format('y')] = (int)($peta[$key] ?? 0);
    $cursor = $cursor->modify('+1 month');
}

halaman_awal('Laporan dan Analitik', 'laporan.php');
$aksiCetak = '<button type="button" class="tombol sekunder tidak-cetak" onclick="window.print()">' . ikon('printer',18) . ' Cetak / PDF</button>';
judul_isi('Laporan dan Analitik', 'Ringkasan data aset, peminjaman, dan perawatan sesuai filter yang dipilih.', $aksiCetak);
?>
<div class="kartu tidak-cetak">
  <h2>Filter laporan</h2>
  <form method="get" class="filter" action="<?= e(url('laporan.php')) ?>">
    <div class="field"><label for="mulai">Tanggal mulai</label><input id="mulai" type="date" name="mulai" value="<?= e($mulai) ?>" required></div>
    <div class="field"><label for="sampai">Tanggal akhir</label><input id="sampai" type="date" name="sampai" value="<?= e($sampai) ?>" required></div>
    <div class="field"><label for="kategori">Kategori aset</label><select id="kategori" name="kategori"><option value="0">Semua kategori</option><?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id_kategori'] ?>" <?= $idKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="lokasi">Lokasi</label><select id="lokasi" name="lokasi"><option value="0">Semua lokasi</option><?php foreach ($lokasi as $l): ?><option value="<?= (int)$l['id_lokasi'] ?>" <?= $idLokasi === (int)$l['id_lokasi'] ? 'selected' : '' ?>><?= e($l['nama_lokasi']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="status">Status peminjaman</label><select id="status" name="status"><?php foreach ($daftarStatus as $v => $label): ?><option value="<?= e($v) ?>" <?= $status === $v ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="aksi-baris"><button class="tombol" type="submit">Terapkan filter</button><a class="tombol sekunder" href="<?= e(url('laporan.php')) ?>">Reset</a></div>
  </form>
  <form method="post" class="baris-form" style="margin-top:16px;align-items:end" action="<?= e(url('laporan.php?' . http_build_query(['mulai'=>$mulai,'sampai'=>$sampai,'kategori'=>$idKategori,'lokasi'=>$idLokasi,'status'=>$status]))) ?>">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="mulai" value="<?= e($mulai) ?>"><input type="hidden" name="sampai" value="<?= e($sampai) ?>"><input type="hidden" name="kategori" value="<?= $idKategori ?>"><input type="hidden" name="lokasi" value="<?= $idLokasi ?>"><input type="hidden" name="status" value="<?= e($status) ?>">
    <div class="field"><label for="nama_laporan">Simpan filter sebagai laporan favorit</label><input type="text" id="nama_laporan" name="nama_laporan" maxlength="80" placeholder="Contoh: Rekap peminjaman semester ganjil" required></div>
    <div><button class="tombol sekunder" type="submit">Simpan laporan</button></div>
  </form>
</div>

<div class="grid statistik report-statistik">
  <div class="stat"><?= ikon('box',28) ?><span class="label">Total aset sesuai filter</span><span class="angka"><?= (int)$ringkas['total'] ?></span></div>
  <div class="stat"><?= ikon('swap',28) ?><span class="label">Peminjaman pada periode</span><span class="angka"><?= $jumlahPinjam ?></span></div>
  <div class="stat sorot"><?= ikon('clock',28) ?><span class="label">Peminjaman terlambat</span><span class="angka"><?= $jumlahTerlambat ?></span></div>
  <div class="stat"><?= ikon('wrench',28) ?><span class="label">Biaya perawatan selesai</span><span class="angka" style="font-size:23px;margin-top:16px"><?= e(rupiah($totalBiaya)) ?></span></div>
</div>

<div class="grid dua">
  <div class="kartu"><h2>Nilai dan kondisi aset</h2><p class="angka-besar"><?= e(rupiah($ringkas['nilai'])) ?></p><p class="muted kecil-teks">Total nilai perolehan aset aktif sesuai kategori dan lokasi.</p>
    <div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Kondisi / status</th><th class="angka">Jumlah</th></tr></thead><tbody>
      <tr><td>Tersedia</td><td class="angka"><?= (int)$ringkas['tersedia'] ?></td></tr><tr><td>Dipinjam</td><td class="angka"><?= (int)$ringkas['dipinjam'] ?></td></tr><tr><td>Perawatan</td><td class="angka"><?= (int)$ringkas['perawatan'] ?></td></tr><tr><td>Kondisi baik</td><td class="angka"><?= (int)$ringkas['baik'] ?></td></tr><tr><td>Rusak ringan</td><td class="angka"><?= (int)$ringkas['rusak_ringan'] ?></td></tr><tr><td>Rusak berat</td><td class="angka"><?= (int)$ringkas['rusak_berat'] ?></td></tr>
    </tbody></table></div>
    <p class="tidak-cetak" style="margin-top:12px"><a class="tombol sekunder kecil" href="?<?= e(http_build_query(['mulai'=>$mulai,'sampai'=>$sampai,'kategori'=>$idKategori,'lokasi'=>$idLokasi,'status'=>$status,'ekspor'=>'aset'])) ?>">Ekspor data aset (CSV/Excel)</a></p>
  </div>
  <div class="kartu"><h2>Tren peminjaman per bulan</h2><?= grafik_batang($seriGrafik, 'jumlah peminjaman') ?>
    <p class="muted kecil-teks">Jumlah dokumen peminjaman berdasarkan tanggal mulai pada periode terpilih.</p>
    <p class="tidak-cetak"><a class="tombol sekunder kecil" href="?<?= e(http_build_query(['mulai'=>$mulai,'sampai'=>$sampai,'kategori'=>$idKategori,'lokasi'=>$idLokasi,'status'=>$status,'ekspor'=>'peminjaman'])) ?>">Ekspor data bulanan (CSV/Excel)</a></p>
  </div>
</div>

<div class="kartu"><h2>Perbandingan dengan periode sebelumnya</h2><p class="muted kecil-teks">Periode sebelumnya memiliki jumlah hari yang sama dengan filter tanggal aktif.</p>
  <div class="report-perbandingan"><div><span class="label">Periode terpilih</span><strong><?= $jumlahPinjam ?></strong><small><?= e(tgl($mulai)) ?> – <?= e(tgl($sampai)) ?></small></div><div><span class="label">Periode sebelumnya</span><strong><?= $jumlahSebelum ?></strong><small><?= e(tgl($awalSebelum)) ?> – <?= e(tgl($akhirSebelum)) ?></small></div><div><span class="label">Perubahan</span><strong><?= $selisih > 0 ? '+' : '' ?><?= $selisih ?></strong><small><?= $persen === null ? 'Belum ada data pembanding' : number_format($persen, 1, ',', '.') . '%' ?></small></div></div>
</div>

<div class="grid dua">
  <div class="kartu"><h2>Tren perubahan peminjaman</h2><p class="muted kecil-teks">Perubahan jumlah dokumen dibanding bulan sebelumnya, dihitung dengan fungsi jendela SQL (LAG).</p>
    <div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Bulan</th><th class="angka">Jumlah</th><th class="angka">Perubahan</th></tr></thead><tbody>
    <?php if (!$tren): ?><tr><td colspan="3">Belum ada data tren.</td></tr><?php else: foreach ($tren as $t): ?><tr><td><?= e($t['ym']) ?></td><td class="angka"><?= (int)$t['jumlah'] ?></td><td class="angka"><?= ((int)$t['perubahan'] > 0 ? '+' : '') . (int)$t['perubahan'] ?></td></tr><?php endforeach; endif; ?>
    </tbody></table></div>
  </div>
  <div class="kartu"><h2>Ringkasan bulanan terjadwal</h2><p class="muted kecil-teks">Snapshot diperbarui melalui tugas terjadwal pada server.</p>
    <?php if (!$ringkasanTerjadwal): ?><?= kosong('Belum ada ringkasan terjadwal', 'Jalankan tools/perbarui_ringkasan_laporan.php melalui PHP CLI untuk membuat snapshot pertama.') ?><?php else: ?>
    <div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Periode</th><th class="angka">Peminjaman</th><th class="angka">Perawatan</th><th class="angka">Biaya</th></tr></thead><tbody><?php foreach ($ringkasanTerjadwal as $r): ?><tr><td><?= sprintf('%02d/%04d', (int)$r['bulan'], (int)$r['tahun']) ?></td><td class="angka"><?= (int)$r['jumlah_peminjaman'] ?></td><td class="angka"><?= (int)$r['jumlah_perawatan'] ?></td><td class="angka"><?= e(rupiah($r['total_biaya_perawatan'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <p class="muted kecil-teks" style="margin-top:8px">Terakhir diperbarui: <?= e(tglwaktu($ringkasanTerjadwal[0]['diperbarui_pada'])) ?></p><?php endif; ?>
  </div>
</div>

<div class="kartu"><h2>Tabel silang aset berdasarkan kategori</h2><div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Kategori</th><th class="angka">Total</th><th class="angka">Tersedia</th><th class="angka">Dipinjam</th><th class="angka">Perawatan</th></tr></thead><tbody>
<?php if (!$silang): ?><tr><td colspan="5">Tidak ada data untuk filter ini.</td></tr><?php else: foreach ($silang as $s): ?><tr><td><?= e($s['nama_kategori']) ?></td><td class="angka"><?= (int)$s['total'] ?></td><td class="angka"><?= (int)$s['tersedia'] ?></td><td class="angka"><?= (int)$s['dipinjam'] ?></td><td class="angka"><?= (int)$s['perawatan'] ?></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>

<div class="grid dua">
  <div class="kartu"><h2>Aset paling sering dipinjam</h2><?php if (!$populer): ?><?= kosong('Belum ada data peminjaman pada periode ini') ?><?php else: ?><div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Kode</th><th>Aset</th><th class="angka">Jumlah</th></tr></thead><tbody><?php foreach ($populer as $p): ?><tr><td><?= e($p['kode_aset']) ?></td><td><?= e($p['nama_aset']) ?></td><td class="angka"><?= (int)$p['jumlah_pinjam'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
  <div class="kartu"><h2>Biaya perawatan per aset</h2><?php if (!$rawat): ?><?= kosong('Belum ada perawatan selesai pada periode ini') ?><?php else: ?><div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Aset</th><th class="angka">Kegiatan</th><th class="angka">Biaya</th></tr></thead><tbody><?php foreach ($rawat as $r): ?><tr><td><?= e($r['kode_aset'] . ' – ' . $r['nama_aset']) ?></td><td class="angka"><?= (int)$r['jumlah'] ?></td><td class="angka"><?= e(rupiah($r['total_biaya'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?><p class="tidak-cetak" style="margin-top:12px"><a class="tombol sekunder kecil" href="?<?= e(http_build_query(['mulai'=>$mulai,'sampai'=>$sampai,'kategori'=>$idKategori,'lokasi'=>$idLokasi,'status'=>$status,'ekspor'=>'perawatan'])) ?>">Ekspor biaya perawatan (CSV/Excel)</a></p></div>
</div>

<div class="kartu tidak-cetak"><h2>Laporan favorit saya</h2><?php if (!$tersimpan): ?><?= kosong('Belum ada laporan tersimpan', 'Simpan filter di bagian atas agar mudah digunakan kembali.') ?><?php else: ?><div class="tabel-bungkus report-tabel"><table class="tabel"><thead><tr><th>Nama laporan</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody><?php foreach ($tersimpan as $t): ?><tr><td><?= e($t['nama_laporan']) ?></td><td><?= e(date('d/m/Y H:i', strtotime($t['dibuat_pada']))) ?></td><td><div class="aksi-baris"><a class="tombol sekunder kecil" href="?muat=<?= (int)$t['id_laporan'] ?>">Gunakan</a><form method="post" class="satu-baris" onsubmit="return confirm('Hapus laporan tersimpan ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_laporan" value="<?= (int)$t['id_laporan'] ?>"><input type="hidden" name="mulai" value="<?= e($mulai) ?>"><input type="hidden" name="sampai" value="<?= e($sampai) ?>"><input type="hidden" name="kategori" value="<?= $idKategori ?>"><input type="hidden" name="lokasi" value="<?= $idLokasi ?>"><input type="hidden" name="status" value="<?= e($status) ?>"><button class="tombol bahaya kecil" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php halaman_akhir();
