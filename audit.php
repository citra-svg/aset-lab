<?php
// Log Audit: hanya baca. Menampilkan nilai lama dan baru.
require __DIR__ . '/includes/bootstrap.php';
butuh_izin('lihat_audit');

function tampil_nilai($v): string
{
    return $v === null ? '<em>kosong</em>' : e(is_bool($v) ? ($v ? 'ya' : 'tidak') : (is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE)));
}

function ringkas_json(?string $lama, ?string $baru, string $aksi): string
{
    $l = $lama !== null ? json_decode($lama, true) : null;
    $b = $baru !== null ? json_decode($baru, true) : null;
    if (!is_array($l) && !is_array($b)) {
        return '-';
    }
    $h = '<div class="diff">';
    if ($aksi === 'UPDATE' && is_array($l) && is_array($b)) {
        $ada = false;
        foreach ($b as $k => $nv) {
            $ov = $l[$k] ?? null;
            if ($ov !== $nv) {
                $ada = true;
                $h .= '<div><span class="diff-kunci">' . e($k) . ':</span> <span class="lama">' . tampil_nilai($ov) . '</span> &rarr; <span class="baru">' . tampil_nilai($nv) . '</span></div>';
            }
        }
        if (!$ada) {
            $h .= '<em>Tidak ada perubahan nilai.</em>';
        }
    } else {
        $src = is_array($b) ? $b : $l;
        foreach ($src as $k => $v) {
            $h .= '<div><span class="diff-kunci">' . e($k) . ':</span> <span class="' . ($aksi === 'DELETE' ? 'lama' : 'baru') . '">' . tampil_nilai($v) . '</span></div>';
        }
    }
    return $h . '</div>';
}

$tabel = get_str('tabel');
$aksi = get_str('aksi');
$pelaku = get_int('pelaku');
$dari = get_str('dari');
$sampai = get_str('sampai');
$hal = max(1, get_int('hal', 1));
$per = 20;

$tabelOpsi = array_column(semua('SELECT DISTINCT nama_tabel FROM log_audit ORDER BY nama_tabel'), 'nama_tabel');
$where = [];
$par = [];
if ($tabel !== '' && in_array($tabel, $tabelOpsi, true)) {
    $where[] = 'l.nama_tabel = ?';
    $par[] = $tabel;
}
if (in_array($aksi, ['INSERT', 'UPDATE', 'DELETE'], true)) {
    $where[] = 'l.aksi = ?';
    $par[] = $aksi;
}
if ($pelaku > 0) {
    $where[] = 'l.id_pengguna = ?';
    $par[] = $pelaku;
}
if ($dari !== '' && tanggal_valid($dari)) {
    $where[] = 'l.waktu >= ?';
    $par[] = $dari . ' 00:00:00';
}
if ($sampai !== '' && tanggal_valid($sampai)) {
    $where[] = 'l.waktu <= ?';
    $par[] = $sampai . ' 23:59:59';
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int)nilai('SELECT COUNT(*) FROM log_audit l' . $sqlWhere, $par);
$maxHal = max(1, (int)ceil($total / $per));
$hal = min($hal, $maxHal);
$data = semua('SELECT l.*, u.nama AS nama_pelaku, u.nama_pengguna FROM log_audit l LEFT JOIN pengguna u ON u.id_pengguna = l.id_pengguna' . $sqlWhere
    . ' ORDER BY l.id_log DESC LIMIT ' . $per . ' OFFSET ' . (($hal - 1) * $per), $par);
$pelakuOpsi = semua('SELECT id_pengguna, nama FROM pengguna ORDER BY nama');
$qs = array_filter(['tabel' => $tabel, 'aksi' => $aksi, 'pelaku' => $pelaku ?: '', 'dari' => $dari, 'sampai' => $sampai], static fn($x) => $x !== '' && $x !== null);

halaman_awal('Log Audit', 'audit.php');
judul_isi('Log audit', 'Catatan perubahan yang tidak dapat diubah atau dihapus. Kata sandi tidak pernah dicatat.');
?>
<div class="kartu">
  <form method="get" action="<?= e(url('audit.php')) ?>" class="filter">
    <div class="field"><label for="ft">Tabel</label><select id="ft" name="tabel"><option value="">Semua tabel</option><?php foreach ($tabelOpsi as $t): ?><option value="<?= e($t) ?>"<?= $tabel === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="fa">Aksi</label><select id="fa" name="aksi"><option value="">Semua aksi</option><?php foreach (['INSERT', 'UPDATE', 'DELETE'] as $a): ?><option<?= $aksi === $a ? ' selected' : '' ?>><?= $a ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="fp">Pelaku</label><select id="fp" name="pelaku"><option value="">Semua pelaku</option><?php foreach ($pelakuOpsi as $p): ?><option value="<?= (int)$p['id_pengguna'] ?>"<?= $pelaku === (int)$p['id_pengguna'] ? ' selected' : '' ?>><?= e($p['nama']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="fd">Dari tanggal</label><input type="date" id="fd" name="dari" value="<?= e($dari) ?>"></div>
    <div class="field"><label for="fs">Sampai tanggal</label><input type="date" id="fs" name="sampai" value="<?= e($sampai) ?>"></div>
    <div class="aksi-baris"><button class="tombol" type="submit"><?= ikon('search', 18) ?> Terapkan</button><a class="tombol sekunder" href="<?= e(url('audit.php')) ?>">Atur ulang</a></div>
  </form>
</div>
<div class="kartu">
  <p class="muted"><?= $total ?> catatan. Halaman <?= $hal ?> dari <?= $maxHal ?>.</p>
  <?php if (!$data): echo kosong('Tidak ada catatan audit', 'Ubah filter untuk melihat catatan lain.', 'shield'); else: ?>
  <div class="tabel-bungkus"><table class="tabel">
    <thead><tr><th class="angka">#</th><th>Waktu</th><th>Pelaku</th><th>Tabel</th><th class="angka">Baris</th><th>Aksi</th><th>Perubahan</th></tr></thead><tbody>
    <?php foreach ($data as $l): ?>
      <tr>
        <td class="angka"><?= (int)$l['id_log'] ?></td><td><?= e(tglwaktu($l['waktu'])) ?></td>
        <td><?= $l['nama_pelaku'] ? e($l['nama_pelaku']) . '<br><span class="muted kecil-teks">' . e($l['nama_pengguna']) . '</span>' : '<span class="muted">Sistem</span>' ?></td>
        <td><?= e($l['nama_tabel']) ?></td><td class="angka"><?= (int)$l['id_baris'] ?></td>
        <td><?= badge($l['aksi'] === 'DELETE' ? 'ditolak' : ($l['aksi'] === 'INSERT' ? 'disetujui' : 'dipinjam'), $l['aksi']) ?></td>
        <td><?= ringkas_json($l['nilai_lama'], $l['nilai_baru'], $l['aksi']) ?></td>
      </tr>
    <?php endforeach; ?></tbody></table></div>
  <?= navigasi_halaman($total, $per, $hal, $qs) ?>
  <?php endif; ?>
</div>
<?php halaman_akhir();
