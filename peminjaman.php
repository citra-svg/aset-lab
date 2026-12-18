<?php
// Peminjaman dan Pengembalian (teknisi lab): serahkan aset, catat pengembalian per aset, tandai terlambat.
require __DIR__ . '/includes/bootstrap.php';
$u = butuh_izin('proses_peminjaman');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post_str('aksi');
    $id = post_int('id_peminjaman');
    $tabBalik = 'peminjaman.php';
    try {
        if ($aksi === 'serah') {
            panggil('CALL sp_serahkan_peminjaman(?,?)', [$id, $u['id']]);
            flash('ok', 'Aset diserahkan kepada peminjam. Status aset menjadi dipinjam.');
            $tabBalik = 'peminjaman.php?tab=dipinjam';
        } elseif ($aksi === 'kembali') {
            $kondisi = $_POST['kondisi'] ?? [];
            if (!is_array($kondisi) || !$kondisi) {
                throw new RuntimeException('Kondisi pengembalian tiap aset wajib diisi.');
            }
            $pasang = [];
            foreach ($kondisi as $idAset => $k) {
                if (!is_string($k) || !in_array($k, ['baik', 'rusak_ringan', 'rusak_berat'], true) || !ctype_digit((string)$idAset)) {
                    throw new RuntimeException('Kondisi pengembalian tidak valid.');
                }
                $pasang[] = (int)$idAset . ':' . $k;
            }
            panggil('CALL sp_selesaikan_pengembalian(?,?,?)', [$id, $u['id'], implode(',', $pasang)]);
            flash('ok', 'Pengembalian dicatat. Kondisi aset diperbarui; aset rusak berat ditahan berstatus perawatan.');
            $tabBalik = 'peminjaman.php?tab=riwayat';
        }
    } catch (RuntimeException $ex) {
        flash('galat', $ex->getMessage());
    } catch (Throwable $ex) {
        flash('galat', pesan_galat($ex));
    }
    alihkan(url($tabBalik));
}

$tab = in_array(get_str('tab'), ['dipinjam', 'riwayat'], true) ? get_str('tab') : 'siap';
halaman_awal('Peminjaman dan Pengembalian', 'peminjaman.php');
judul_isi('Peminjaman dan pengembalian', 'Serahkan aset yang sudah disetujui dan catat pengembaliannya.');
echo '<div class="tab"><a class="' . ($tab === 'siap' ? 'aktif' : '') . '" href="' . e(url('peminjaman.php')) . '">Siap diserahkan</a>'
    . '<a class="' . ($tab === 'dipinjam' ? 'aktif' : '') . '" href="' . e(url('peminjaman.php?tab=dipinjam')) . '">Sedang dipinjam</a>'
    . '<a class="' . ($tab === 'riwayat' ? 'aktif' : '') . '" href="' . e(url('peminjaman.php?tab=riwayat')) . '">Riwayat</a></div>';

function rincian_dokumen(int $id): array
{
    return semua('SELECT r.id_aset, r.kondisi_keluar, r.kondisi_kembali, a.kode_aset, a.nama_aset, a.status AS status_aset
                    FROM rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset WHERE r.id_peminjaman = ? ORDER BY a.kode_aset', [$id]);
}

if ($tab === 'siap' || $tab === 'dipinjam') {
    $status = $tab === 'siap' ? 'disetujui' : 'dipinjam';
    $docs = semua('SELECT * FROM v_peminjaman_lengkap WHERE status = ? ORDER BY tanggal_pinjam', [$status]);
    if (!$docs) {
        echo '<div class="kartu">' . kosong($tab === 'siap' ? 'Tidak ada peminjaman siap diserahkan' : 'Tidak ada aset sedang dipinjam', 'Dokumen akan muncul di sini ketika sudah memenuhi alurnya.', 'swap') . '</div>';
    }
    foreach ($docs as $p) {
        $rin = rincian_dokumen((int)$p['id_peminjaman']);
        $lampiran = semua("SELECT id_lampiran,nama_asli FROM lampiran_dokumen WHERE jenis_entitas='peminjaman' AND id_entitas=? ORDER BY id_lampiran", [(int)$p['id_peminjaman']]);
        echo '<div class="kartu"><div class="judul-isi"><div><h3>' . e($p['nomor_dokumen']) . ' ' . badge($p['status']) . ($p['terlambat'] ? ' ' . badge('kedaluwarsa', 'Terlambat ' . (int)$p['hari_terlambat'] . ' hari') : '')
            . '</h3><p class="muted">' . e($p['nama_peminjam']) . ' &middot; ' . e(tgl($p['tanggal_pinjam'])) . ' - ' . e(tgl($p['tanggal_rencana_kembali'])) . '</p></div><div class="kanan"><strong>'
            . e(rupiah($p['total_nilai'])) . '</strong></div></div><p><strong>Keperluan:</strong> ' . e($p['keperluan']) . '</p>';
        if ($tab === 'siap') {
            echo '<ul>';
            foreach ($rin as $r) {
                echo '<li>' . e($r['kode_aset'] . ' - ' . $r['nama_aset']) . ' ' . badge($r['status_aset']) . '</li>';
            }
            echo '</ul><form method="post" action="' . e(url('peminjaman.php')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="serah"><input type="hidden" name="id_peminjaman" value="' . (int)$p['id_peminjaman']
                . '"><button class="tombol" type="submit">' . ikon('swap', 18) . ' Serahkan aset</button></form>';
        } else {
            echo '<form method="post" action="' . e(url('peminjaman.php')) . '">' . csrf_field() . '<input type="hidden" name="aksi" value="kembali"><input type="hidden" name="id_peminjaman" value="' . (int)$p['id_peminjaman'] . '">'
                . '<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Aset</th><th>Kondisi keluar</th><th>Kondisi saat dikembalikan</th></tr></thead><tbody>';
            foreach ($rin as $r) {
                $idf = 'k' . (int)$p['id_peminjaman'] . '_' . (int)$r['id_aset'];
                echo '<tr><td>' . e($r['kode_aset'] . ' - ' . $r['nama_aset']) . '</td><td>' . ($r['kondisi_keluar'] ? badge($r['kondisi_keluar']) : '-') . '</td><td><label for="' . $idf . '" style="position:absolute;left:-9999px">Kondisi ' . e($r['kode_aset']) . '</label>'
                    . '<select id="' . $idf . '" name="kondisi[' . (int)$r['id_aset'] . ']" required>';
                foreach (['baik', 'rusak_ringan', 'rusak_berat'] as $k) {
                    echo '<option value="' . $k . '"' . ($k === ($r['kondisi_keluar'] ?? 'baik') ? ' selected' : '') . '>' . e(label_status($k)) . '</option>';
                }
                echo '</select></td></tr>';
            }
            echo '</tbody></table></div><p class="muted kecil-teks">Aset rusak berat tidak otomatis tersedia; ditahan berstatus perawatan.</p>'
                . '<button class="tombol ok" type="submit">' . ikon('check', 18) . ' Catat pengembalian</button></form>';
        }
        echo '<p class="aksi"><a class="tombol sekunder kecil" target="_blank" rel="noopener" href="' . e(url('cetak_peminjaman.php?id=' . (int)$p['id_peminjaman'])) . '">Cetak bukti</a>';
        foreach ($lampiran as $l) echo ' <a class="kecil-teks" target="_blank" rel="noopener" href="' . e(url('lampiran.php?id=' . (int)$l['id_lampiran'])) . '">Lampiran: ' . e($l['nama_asli']) . '</a>';
        echo '</p></div>';
    }
} else {
    $riw = semua("SELECT * FROM v_peminjaman_lengkap WHERE status IN ('dikembalikan','ditolak','dibatalkan') ORDER BY id_peminjaman DESC LIMIT 100");
    echo '<div class="kartu">';
    if (!$riw) {
        echo kosong('Belum ada riwayat', '', 'inbox');
    } else {
        echo '<div class="tabel-bungkus"><table class="tabel"><thead><tr><th>Dokumen</th><th>Peminjam</th><th>Periode</th><th>Kembali</th><th class="angka">Nilai</th><th>Status</th></tr></thead><tbody>';
        foreach ($riw as $r) {
            echo '<tr><td>' . e($r['nomor_dokumen']) . '</td><td>' . e($r['nama_peminjam']) . '</td><td>' . e(tgl($r['tanggal_pinjam'])) . ' - ' . e(tgl($r['tanggal_rencana_kembali'])) . '</td><td>' . e(tgl($r['tanggal_kembali_aktual']))
                . '</td><td class="angka">' . e(rupiah($r['total_nilai'])) . '</td><td>' . badge($r['status']) . ($r['terlambat'] ? ' ' . badge('kedaluwarsa', 'Terlambat ' . (int)$r['hari_terlambat'] . ' hari') : '') . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</div>';
}
halaman_akhir();
