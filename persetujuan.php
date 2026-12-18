<?php
// Persetujuan bertingkat: kepala lab (tingkat 1) dan admin sistem (tingkat 2).
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('setujui_tingkat1', 'setujui_tingkat2');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    try {
        $id = post_int('id_peminjaman');
        $keputusan = post_str('keputusan');
        $status = (string)nilai('SELECT status FROM peminjaman WHERE id_peminjaman = ?', [$id]);
        $tingkat = $status === 'menunggu_tingkat_2' ? 2 : 1;
        // Pemisahan tugas, wewenang per tingkat, dan wajib catatan saat menolak dicek ulang di prosedur database.
        panggil('CALL sp_proses_persetujuan(?,?,?,?,?)', [$id, $u['id'], $tingkat, $keputusan, post_str('catatan')]);
        flash('ok', $keputusan === 'setuju' ? 'Keputusan setuju tingkat ' . $tingkat . ' tersimpan.' : 'Pengajuan ditolak.');
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url('persetujuan.php'));
}

$tab = get_str('tab') === 'riwayat' ? 'riwayat' : 'antrean';
halaman_awal('Persetujuan', 'persetujuan.php');
judul_isi('Persetujuan', 'Putuskan pengajuan peminjaman sesuai tingkat wewenang Anda.');
echo '<div class="tab"><a class="' . ($tab === 'antrean' ? 'aktif' : '') . '" href="' . e(url('persetujuan.php')) . '">Antrean</a>'
    . '<a class="' . ($tab === 'riwayat' ? 'aktif' : '') . '" href="' . e(url('persetujuan.php?tab=riwayat')) . '">Riwayat keputusan</a></div>';

if ($tab === 'antrean') {
    $tingkatAda = [];
    if (punya_izin('setujui_tingkat1')) {
        $tingkatAda[] = ['diajukan', 1];
    }
    if (punya_izin('setujui_tingkat2')) {
        $tingkatAda[] = ['menunggu_tingkat_2', 2];
    }
    $ada = false;
    foreach ($tingkatAda as [$st, $tk]) {
        $antre = semua('SELECT * FROM v_peminjaman_lengkap WHERE status = ? AND id_peminjam <> ? ORDER BY id_peminjaman', [$st, $u['id']]);
        $sendiri = (int)nilai('SELECT COUNT(*) FROM peminjaman WHERE status = ? AND id_peminjam = ?', [$st, $u['id']]);
        echo '<h2>Tingkat ' . $tk . ' (' . count($antre) . ')</h2>';
        if ($sendiri > 0) {
            echo pesan_inline('info', $sendiri . ' pengajuan milik Anda sendiri tidak ditampilkan karena peminjam tidak boleh menyetujui pengajuannya sendiri.');
        }
        if (!$antre) {
            echo '<div class="kartu">' . kosong('Antrean tingkat ' . $tk . ' kosong', 'Tidak ada dokumen yang menunggu keputusan Anda.', 'check') . '</div>';
            continue;
        }
        $ada = true;
        foreach ($antre as $p) {
            $rin = semua('SELECT a.kode_aset, a.nama_aset, a.nilai_perolehan FROM rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset WHERE r.id_peminjaman = ?', [$p['id_peminjaman']]);
            $sebelum = semua("SELECT s.tingkat, s.keputusan, s.catatan, u.nama FROM persetujuan s JOIN pengguna u ON u.id_pengguna = s.id_penyetuju WHERE s.jenis_dokumen = 'peminjaman' AND s.id_dokumen = ? ORDER BY s.id_persetujuan", [$p['id_peminjaman']]);
            $lampiran = semua("SELECT id_lampiran,nama_asli FROM lampiran_dokumen WHERE jenis_entitas='peminjaman' AND id_entitas=? ORDER BY id_lampiran", [$p['id_peminjaman']]);
            echo '<div class="kartu"><div class="judul-isi"><div><h3>' . e($p['nomor_dokumen']) . ' ' . badge($p['status']) . '</h3><p class="muted">Peminjam: ' . e($p['nama_peminjam']) . ' &middot; '
                . e(tgl($p['tanggal_pinjam'])) . ' - ' . e(tgl($p['tanggal_rencana_kembali'])) . '</p></div><div class="kanan"><strong>' . e(rupiah($p['total_nilai']))
                . '</strong><br><span class="muted kecil-teks">Butuh ' . (int)$p['tingkat_dibutuhkan'] . ' tingkat</span></div></div>';
            echo '<p><strong>Keperluan:</strong> ' . e($p['keperluan']) . '</p><p><a class="kecil-teks" target="_blank" rel="noopener" href="' . e(url('cetak_peminjaman.php?id=' . (int)$p['id_peminjaman'])) . '">Cetak bukti peminjaman</a>';
            foreach ($lampiran as $l) echo ' &middot; <a class="kecil-teks" target="_blank" rel="noopener" href="' . e(url('lampiran.php?id=' . (int)$l['id_lampiran'])) . '">Lampiran: ' . e($l['nama_asli']) . '</a>';
            echo '</p><ul>';
            foreach ($rin as $r) {
                echo '<li>' . e($r['kode_aset'] . ' - ' . $r['nama_aset']) . ' <span class="muted">(' . e(rupiah($r['nilai_perolehan'])) . ')</span></li>';
            }
            echo '</ul>';
            foreach ($sebelum as $s) {
                echo '<p class="kecil-teks muted">Tingkat ' . (int)$s['tingkat'] . ': ' . e(label_status($s['keputusan'])) . ' oleh ' . e($s['nama']) . ($s['catatan'] ? ' - &ldquo;' . e($s['catatan']) . '&rdquo;' : '') . '</p>';
            }
            ?>
            <form method="post" action="<?= e(url('persetujuan.php')) ?>">
              <?= csrf_field() ?><input type="hidden" name="id_peminjaman" value="<?= (int)$p['id_peminjaman'] ?>">
              <div class="field"><label for="c<?= (int)$p['id_peminjaman'] ?>">Catatan (wajib bila menolak)</label><input type="text" id="c<?= (int)$p['id_peminjaman'] ?>" name="catatan" maxlength="255"></div>
              <div class="aksi-baris">
                <button class="tombol ok" type="submit" name="keputusan" value="setuju"><?= ikon('check', 18) ?> Setujui tingkat <?= $tk ?></button>
                <button class="tombol bahaya" type="submit" name="keputusan" value="tolak"><?= ikon('x', 18) ?> Tolak</button>
              </div>
            </form></div>
            <?php
        }
    }
} else {
    $riw = semua("SELECT s.tingkat, s.keputusan, s.catatan, s.waktu, p.nomor_dokumen, p.status, p.total_nilai, pg.nama AS peminjam
                    FROM persetujuan s JOIN peminjaman p ON p.id_peminjaman = s.id_dokumen AND s.jenis_dokumen = 'peminjaman'
                    JOIN pengguna pg ON pg.id_pengguna = p.id_peminjam WHERE s.id_penyetuju = ? ORDER BY s.id_persetujuan DESC LIMIT 100", [$u['id']]);
    echo '<div class="kartu">';
    if (!$riw) {
        echo kosong('Belum ada keputusan', 'Keputusan yang Anda buat akan tercatat di sini.', 'clipboard');
    } else {
        echo '<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Waktu</th><th>Dokumen</th><th>Peminjam</th><th class="angka">Nilai</th><th>Tingkat</th><th>Keputusan</th><th>Catatan</th><th>Status kini</th></tr></thead><tbody>';
        foreach ($riw as $r) {
            echo '<tr><td>' . e(tglwaktu($r['waktu'])) . '</td><td>' . e($r['nomor_dokumen']) . '</td><td>' . e($r['peminjam']) . '</td><td class="angka">' . e(rupiah($r['total_nilai']))
                . '</td><td>' . (int)$r['tingkat'] . '</td><td>' . badge($r['keputusan']) . '</td><td>' . e($r['catatan'] ?? '-') . '</td><td>' . badge($r['status']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div>';
}
halaman_akhir();
