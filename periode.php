<?php
// Penutupan periode transaksi: hanya Admin Sistem yang dapat menutup bulan yang telah berlalu.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('setujui_tingkat2');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    try {
        $tahun = post_int('tahun'); $bulan = post_int('bulan'); $catatan = post_str('catatan');
        $awalBulanIni = (int)date('Ym');
        if ($tahun < 2020 || $tahun > (int)date('Y') || $bulan < 1 || $bulan > 12 || ($tahun * 100 + $bulan) >= $awalBulanIni) throw new RuntimeException('Hanya periode bulan yang sudah berlalu yang dapat ditutup.');
        q('INSERT INTO periode_transaksi (tahun,bulan,ditutup_oleh,catatan) VALUES (?,?,?,?)', [$tahun,$bulan,$u['id'],$catatan ?: null]);
        flash('ok', sprintf('Periode %02d/%d berhasil ditutup. Status dokumen pada periode tersebut tidak dapat diubah lagi.', $bulan,$tahun));
    } catch (Throwable $ex) { flash('galat', $ex instanceof PDOException && (int)($ex->errorInfo[1] ?? 0) === 1062 ? 'Periode tersebut sudah pernah ditutup.' : pesan_galat($ex)); }
    alihkan(url('periode.php'));
}
$daftar = semua('SELECT pt.*,pg.nama FROM periode_transaksi pt JOIN pengguna pg ON pg.id_pengguna=pt.ditutup_oleh ORDER BY tahun DESC,bulan DESC');
$namaBulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
halaman_awal('Penutupan Periode','periode.php'); judul_isi('Penutupan periode transaksi','Tutup bulan yang telah selesai agar status dokumen pada periode tersebut tidak dapat diubah.');
?>
<div class="kartu"><form method="post" action="<?= e(url('periode.php')) ?>"><?= csrf_field() ?><div class="baris-form"><div class="field"><label for="bulan">Bulan</label><select id="bulan" name="bulan" required><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>"><?= e($namaBulan[$m]) ?></option><?php endfor; ?></select></div><div class="field"><label for="tahun">Tahun</label><input id="tahun" name="tahun" type="number" min="2020" max="<?= (int)date('Y') ?>" value="<?= (int)date('Y') ?>" required></div></div><div class="field"><label for="catatan">Catatan (opsional)</label><input id="catatan" name="catatan" maxlength="255"></div><button class="tombol bahaya" type="submit" data-konfirmasi="Tutup periode ini? Perubahan status dokumen pada bulan tersebut akan diblokir.">Tutup periode</button></form></div>
<div class="kartu"><h2>Periode yang telah ditutup</h2><?php if(!$daftar): ?><?= kosong('Belum ada periode ditutup','','calendar') ?><?php else: ?><div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Periode</th><th>Ditutup oleh</th><th>Waktu</th><th>Catatan</th></tr></thead><tbody><?php foreach($daftar as $d): ?><tr><td><?= sprintf('%02d/%d',(int)$d['bulan'],(int)$d['tahun']) ?></td><td><?= e($d['nama']) ?></td><td><?= e(tglwaktu($d['ditutup_pada'])) ?></td><td><?= e($d['catatan'] ?? '-') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php halaman_akhir();
