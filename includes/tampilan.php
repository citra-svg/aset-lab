<?php
// Kerangka tampilan: halaman dalam (sidebar) dan halaman tamu (layar terbagi dua).
declare(strict_types=1);

function kepala_html(string $judul, string $kelasBody = ''): void
{
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($judul) . ' | Aset Lab Software 1</title>'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">'
        . '<link rel="stylesheet" href="' . e(url('assets/style.css')) . '">'
        . '<script src="' . e(url('assets/app.js')) . '" defer></script>'
        . '</head><body class="' . e($kelasBody) . '">';
}

function tampil_flash(): void
{
    $f = ambil_flash();
    echo '<div class="toast-area" role="status" aria-live="polite">';
    foreach ($f as $x) {
        $tipe = in_array($x['tipe'], ['ok', 'galat', 'info'], true) ? $x['tipe'] : 'info';
        echo '<div class="toast t-' . $tipe . '">' . ikon($tipe === 'galat' ? 'alert' : 'check', 18)
            . '<span>' . e($x['pesan']) . '</span><button type="button" class="toast-tutup" aria-label="Tutup pesan">' . ikon('x', 16) . '</button></div>';
    }
    echo '</div>';
}

function menu_aplikasi(): array
{
    return [
        ['dashboard.php',   'Dashboard',              'home',      ['lihat_dashboard']],
        ['ajukan.php',      'Ajukan Peminjaman',      'calendar',  ['ajukan_peminjaman']],
        ['persetujuan.php', 'Persetujuan',            'check',     ['setujui_tingkat1', 'setujui_tingkat2']],
        ['peminjaman.php',  'Peminjaman & Pengembalian', 'swap',   ['proses_peminjaman']],
        ['aset.php',        'Data Aset',              'box',       ['kelola_aset']],
        ['lisensi.php',     'Lisensi Perangkat Lunak', 'key',      ['kelola_lisensi']],
        ['perawatan.php',   'Perawatan Aset',         'wrench',    ['kelola_perawatan']],
        ['lokasi.php',      'Lokasi & Kategori',      'layers',    ['kelola_lokasi']],
        ['laporan.php',     'Laporan',                'chart',     ['lihat_laporan']],
        ['mutasi.php',      'Riwayat Mutasi Aset',    'history',   ['lihat_laporan']],
        ['periode.php',     'Penutupan Periode',      'calendar-check', ['setujui_tingkat2']],
        ['pengguna.php',    'Pengguna & Peran',       'users',     ['kelola_pengguna']],
        ['audit.php',       'Log Audit',              'shield',    ['lihat_audit']],
        ['profil.php',      'Profil & Keamanan',      'user',      []],
    ];
}

function halaman_awal(string $judul, string $aktif = ''): void
{
    $u = butuh_login();
    if ($aktif === '') {
        $aktif = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    }
    kepala_html($judul, 'app');
    echo '<a class="lewati" href="#isi">Lewati ke isi halaman</a>';
    echo '<div class="tata-letak">';
    echo '<aside class="sidebar" id="sidebar" aria-label="Menu utama">';
    echo '<div class="merek"><span class="merek-logo">' . ikon('layers', 22) . '</span><span class="merek-teks"><strong>Aset Lab</strong><small>Software 1 &middot; Polinela</small></span></div>';
    echo '<nav><ul class="menu">';
    foreach (menu_aplikasi() as [$berkas, $label, $ik, $izin]) {
        if ($izin !== [] && !punya_izin(...$izin)) {
            continue;
        }
        $kelas = $berkas === $aktif ? ' class="aktif" aria-current="page"' : '';
        echo '<li><a href="' . e(url($berkas)) . '"' . $kelas . '>' . ikon($ik, 20) . '<span>' . e($label) . '</span></a></li>';
    }
    echo '</ul></nav>';
    echo '<div class="sidebar-kaki">Peran: <strong>' . e($u['nama_peran']) . '</strong></div>';
    echo '</aside><div class="lapisan" id="lapisan" hidden></div>';
    echo '<div class="kolom-utama"><header class="topbar">';
    echo '<button type="button" class="tombol-menu" id="tombolMenu" aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu">' . ikon('menu', 22) . '</button>';
    echo '<div class="topbar-judul">' . e($judul) . '</div><div class="pengguna-chip">';
    $inisial = mb_strtoupper(mb_substr($u['nama'], 0, 1));
    echo '<span class="avatar" aria-hidden="true">' . e($inisial) . '</span>';
    echo '<span class="pengguna-info"><strong>' . e($u['nama']) . '</strong><small>' . e($u['nama_peran']) . '</small></span>';
    if (konfig('mode_demo')) {
        echo '<form method="post" action="' . e(url('keluar.php')) . '" class="satu-baris">' . csrf_field()
            . '<input type="hidden" name="ke" value="ganti"><button class="tombol sekunder kecil" type="submit">' . ikon('rotate', 16) . '<span>Ganti akun</span></button></form>';
    }
    echo '<form method="post" action="' . e(url('keluar.php')) . '" class="satu-baris">' . csrf_field()
        . '<button class="tombol sekunder kecil" type="submit">' . ikon('logout', 16) . '<span>Keluar</span></button></form>';
    echo '</div></header>';
    tampil_flash();
    echo '<main class="isi" id="isi" tabindex="-1">';
}

function halaman_akhir(): void
{
    echo '</main><footer class="kaki">Sistem Informasi Manajemen Aset Laboratorium Software 1 &middot; Politeknik Negeri Lampung</footer></div></div></body></html>';
}

function judul_isi(string $judul, string $sub = '', string $aksi = ''): void
{
    echo '<div class="judul-isi"><div><h1>' . e($judul) . '</h1>' . ($sub !== '' ? '<p class="muted">' . e($sub) . '</p>' : '') . '</div>'
        . ($aksi !== '' ? '<div class="judul-aksi">' . $aksi . '</div>' : '') . '</div>';
}

/* ---------- Halaman tamu (masuk, daftar, lupa sandi, dst.) ---------- */
function tamu_awal(string $judul, string $judulKartu = '', string $sub = ''): void
{
    kepala_html($judul, 'tamu');
    tampil_flash();
    echo '<div class="tamu-tata">';
    echo '<section class="tamu-kiri" aria-hidden="false"><div class="bentuk b1"></div><div class="bentuk b2"></div><div class="bentuk b3"></div>'
        . '<div class="tamu-kiri-isi"><span class="merek-logo besar">' . ikon('layers', 28) . '</span>'
        . '<h1>Sistem Informasi Manajemen Aset, Peminjaman, dan Perawatan</h1>'
        . '<p>Laboratorium Software 1<br>Politeknik Negeri Lampung</p>'
        . '<ul class="tamu-poin"><li>Persetujuan bertingkat berdasarkan nilai aset</li><li>Jejak audit yang tidak dapat diubah</li><li>Perawatan berkala dan lisensi terpantau</li></ul></div></section>';
    echo '<main class="tamu-kanan" id="isi"><div class="tamu-kolom">';
    if ($judulKartu !== '') {
        echo '<div class="kartu kartu-form"><h2>' . e($judulKartu) . '</h2>' . ($sub !== '' ? '<p class="muted">' . e($sub) . '</p>' : '');
    }
}

function tamu_tutup_kartu(): void
{
    echo '</div>';
}

function tamu_akhir(): void
{
    echo '</div></main></div></body></html>';
}

function pesan_inline(string $tipe, string $teks): string
{
    return '<div class="pesan p-' . e($tipe) . '" role="' . ($tipe === 'galat' ? 'alert' : 'status') . '">' . e($teks) . '</div>';
}
