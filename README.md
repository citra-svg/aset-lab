# Sistem Informasi Manajemen Aset, Peminjaman, dan Perawatan Laboratorium Software 1 Politeknik Negeri Lampung

Proyek mata kuliah Pemrograman Basis Data (D3 Manajemen Informatika). PHP 8.1+ native (PDO), MySQL/MariaDB, HTML/CSS/JS biasa tanpa build.
Logika bisnis utama ada **di dalam database** (fungsi, prosedur, trigger), sehingga tetap benar walau data diubah lewat jalur lain.

## Cara menjalankan (XAMPP)
1. Pasang XAMPP dengan **PHP 8.1 atau lebih baru** dan **MariaDB 10.4+**. Jalankan Apache dan MySQL.
2. Salin folder proyek ini ke `C:\xampp\htdocs\aset-lab` (nama folder bebas; alamat dideteksi otomatis).
3. Buka `http://localhost/phpmyadmin`, masuk sebagai `root`, pilih tab **Import**, pilih `database.sql`, klik **Import**.
   Berkas ini menghapus dan membuat ulang database `db_aset_lab`, sehingga **aman diimpor berulang**. Impor harus memakai akun `root` karena membuat akun basis data aplikasi.
4. Periksa `config.php`. Sandi akun basis data `app_aset` sudah diisi dan harus sama dengan yang dibuat `database.sql`.
5. Buka `http://localhost/aset-lab/`.

Akun basis data aplikasi `app_aset` hanya punya SELECT, INSERT, UPDATE, DELETE pada semua tabel, dan **hanya SELECT pada `log_audit`**. Satu tambahan: hak `EXECUTE` pada database agar aplikasi bisa memanggil prosedur dan fungsi (tanpa ini sp_* tidak bisa dipanggil).

## Akun contoh
Sandi tiap akun dikirim terpisah dan tidak disimpan di proyek ini. Mode demo sudah dimatikan (`mode_demo` = `false`).
| Peran | Nama pengguna | Dibuka lewat |
|---|---|---|
| Admin sistem | `admin` | Pengguna, persetujuan tingkat 2, laporan, log audit |
| Kepala laboratorium | `kepala.lab` | Persetujuan tingkat 1, aset, lisensi, perawatan, laporan |
| Teknisi lab | `teknisi` | Aset, lisensi, serah terima dan pengembalian, perawatan |
| Dosen (peminjam) | `dosen` | Ajukan peminjaman |
| Mahasiswa (peminjam) | `mahasiswa` | Ajukan peminjaman |

Halaman masuk punya panel **Masuk cepat** (lima kartu, satu klik masuk). Panel ini hanya ada bila `'mode_demo' => true`.

## Alur demo
1. Masuk cepat sebagai **dosen** -> *Ajukan Peminjaman* -> pilih **AST-001 dan AST-002** (PC, total Rp17.000.000 -> butuh 2 tingkat), isi tanggal dan keperluan.
2. Ganti akun ke **kepala.lab** -> *Persetujuan* -> **Setujui tingkat 1**. Status menjadi `menunggu_tingkat_2`.
3. Ganti akun ke **admin** -> *Persetujuan* -> **Setujui tingkat 2**. Status menjadi `disetujui`.
4. Ganti akun ke **teknisi** -> *Peminjaman & Pengembalian* -> **Serahkan aset**, lalu di tab *Sedang dipinjam* catat pengembalian dengan kondisi tiap aset.
5. Ganti akun ke **admin** -> *Log Audit*: seluruh langkah tercatat dengan nilai lama dan baru.

Pengujian lain:
- **Satu tingkat**: ajukan satu aset murah (mis. AST-007, Rp1,2 juta) -> cukup persetujuan kepala lab.
- **Bentrok / perawatan**: AST-014 sedang perawatan; AST-003 dan AST-006 sudah dipesan pada dokumen contoh. Mengajukannya ditolak oleh trigger.
- **Pemisahan tugas**: peminjam tidak bisa menyetujui miliknya; satu orang tidak bisa menyetujui dua tingkat (dijaga prosedur `sp_proses_persetujuan`).
- **Kunci akun**: salah kata sandi 5 kali beruntun pada form login biasa -> terkunci 15 menit (admin bisa membuka kunci di *Pengguna dan Peran*).
- **403**: masuk sebagai `mahasiswa`, lalu buka `/audit.php` langsung -> 403.
- **Log audit tak bisa diubah**: `UPDATE`/`DELETE` pada `log_audit` ditolak trigger, dan akun `app_aset` hanya SELECT.

## Mematikan mode demo (WAJIB sebelum dipakai sungguhan)
Di `config.php` ubah `'mode_demo' => false`. Panel kartu hilang dan `login_cepat.php` menjawab **404**. Sandi akun contoh dan akun `app_aset` sudah diganti.

## Keamanan tambahan (v3.0)
- **Verifikasi dua langkah (TOTP)**: aktifkan di *Profil dan Keamanan*. Setelah sandi benar, sistem meminta kode 6 digit dari aplikasi autentikator (Google Authenticator dan sejenisnya). Rahasia disimpan terenkripsi (AES-256-GCM) dengan kunci `kunci_enkripsi` di `config.php`. Kode yang sudah dipakai tidak bisa dipakai ulang.
- **Batas percobaan per alamat jaringan**: 20 kegagalan dalam 15 menit dari satu IP mengunci masuk dari IP itu selama 15 menit. Diatur di `config.php` (`gagal_ip_maksimum`, `jendela_ip_menit`, `kunci_ip_menit`). Catatan: semua akun di XAMPP memakai `127.0.0.1`, jadi saat uji coba banyak kegagalan akan mengunci semuanya sebentar.
- **Foto aset**: unggah JPG, PNG, atau WEBP maksimal 2 MB di formulir ubah aset. File disimpan di `storage/foto_aset` dengan nama acak dan hanya bisa dibuka lewat `foto_aset.php` setelah login dengan izin kelola aset. Isi berkas dicek sebagai gambar, bukan dari ekstensinya.

Kunci enkripsi bersifat rahasia. Jika kunci ini berubah atau hilang, rahasia 2FA tidak bisa dibaca dan pengguna harus mengaktifkan ulang.

## Akun basis data per peran (v5.0)
Aplikasi memakai akun basis data berbeda untuk tiap peran, dengan hak minimum:
- **app_publik**: sebelum masuk (masuk, daftar, lupa sandi, verifikasi).
- **app_peminjam**, **app_teknisi**, **app_kepala**, **app_admin**: dipakai setelah masuk, sesuai peran.

Pengguna dengan beberapa peran memakai akun paling luas di antara perannya (urutan: admin, kepala lab, teknisi, peminjam). Prosedur dan trigger berjalan dengan hak pemiliknya, jadi akun peran hanya perlu `EXECUTE` pada prosedur yang relevan. Daftar hak ada di `tools/migrasi_v5.sql`.

## Pengujian hak akses (fitur 20)
- Matriks hak akses: `docs/matriks_hak_akses.md` (dibuat dari izin di basis data).
- Tes otomatis: `python3 tests/uji_hak_akses.py http://localhost/aset-lab kredensial-baru.txt`. Menjalankan 90 kasus: akses positif dan negatif per peran, serta hak akun basis data. Jalankan pada database yang baru diimpor, dengan Python 3 terpasang dan `mysql` ada di PATH (di XAMPP biasanya `C:\xampp\mysql\bin`).

## Isi proyek
```
database.sql         skema 17 tabel, 3 view, 3+1 fungsi, 8 prosedur, 31 trigger, akun app_aset, data contoh
config.php           pengaturan database, mode_demo, durasi sesi/kunci/token
includes/            fungsi.php, auth.php, tampilan.php, bootstrap.php
assets/              style.css (variabel palet), app.js
storage/             surel.log (surel simulasi), galat.log (galat teknis, tanpa kata sandi)
tools/               gen_sql.py + skema.sql (pembangkit database.sql), cek_sintaks.py
*.php                13 halaman inti + halaman akun (daftar, lupa_sandi, reset_sandi, tautan_masuk, verifikasi, keluar)
```
Mengubah skema: edit `tools/skema.sql` lalu `python3 tools/gen_sql.py` (trigger audit dibangkitkan otomatis).

## Catatan keputusan rancangan
- Rincian logika di database: `trg_rincian_bi` (penjaga aset: dihapus, perawatan, bentrok tanggal), `trg_rincian_ai` (isi `total_nilai` dan `tingkat_dibutuhkan`), `trg_peminjaman_bu` (status hanya bisa berubah lewat prosedur), trigger audit untuk aset, peminjaman (saat status berubah), persetujuan, perawatan, lisensi, pengguna, pengguna_peran, dan `trg_audit_bu/bd`.
- Perawatan berkala otomatis dibuat di prosedur `sp_selesaikan_perawatan` (bukan trigger), karena MySQL/MariaDB melarang trigger mengubah tabel yang sedang diubahnya.
- Aset yang dikembalikan **rusak berat** ditahan berstatus `perawatan` (tidak otomatis tersedia). Saat perawatan selesai, aset menjadi `tersedia` dengan kondisi `baik`.
- Kunci lisensi tidak ikut ditulis ke log audit dan ditampilkan sebagian (disamarkan). Kata sandi tidak pernah masuk log; trigger `pengguna` hanya mencatat nama, nama pengguna, email, status, dan alasan.
- Surel disimulasikan: tautan verifikasi, reset sandi (30 menit), dan tautan masuk (15 menit) tampil di layar dan ditulis ke `storage/surel.log`.
- Sesi disimpan di tabel `sesi` (token disimpan sebagai hash SHA-256, kedaluwarsa 2 jam, dapat dicabut) dan divalidasi di setiap permintaan.

## Pengembangan transaksi (v6)
- **Riwayat mutasi aset**: perubahan status/kondisi aset dicatat otomatis pada `mutasi_aset`, termasuk pelaku dan waktu. Bisa dilihat dari menu *Riwayat Mutasi Aset* oleh peran yang memiliki izin laporan.
- **Perlindungan pengajuan ganda**: formulir pengajuan memakai token sekali pakai berbasis sesi dan kunci SHA-256 unik di tabel `idempotensi_pengajuan`; klik ganda atau kirim ulang tidak membuat dokumen kedua.
- **Lampiran transaksi**: peminjam dapat melampirkan satu dokumen PDF/JPG/PNG maksimal 5 MB. Berkas disimpan di `storage/lampiran`, dilindungi `.htaccess`, checksum SHA-256 diverifikasi saat unduh, dan akses dibatasi pada peminjam serta petugas/penyetuju.
- **Penutupan periode**: Admin Sistem dapat menutup bulan yang telah berlalu. Trigger basis data menolak perubahan status peminjaman yang tanggalnya berada pada periode tertutup.
- **Cetak bukti peminjaman**: halaman `cetak_peminjaman.php` menampilkan identitas peminjam, periode, rincian aset, dan keputusan untuk dicetak melalui peramban.
- **Bukan ruang lingkup sistem**: pembayaran, retur/pengembalian dana, diskon/promosi, dan penahanan stok sementara tidak diterapkan karena sistem ini mengelola peminjaman aset laboratorium, bukan penjualan atau inventaris barang dagang. Ketersediaan aset tetap divalidasi oleh trigger saat pengajuan dan prosedur saat serah terima.

Untuk database yang sudah ada pada versi v5, backup database terlebih dahulu lalu jalankan `tools/migrasi_v6.sql` melalui phpMyAdmin (tab Import). Migrasi v6 membuat tabel tambahan, memperbarui trigger, memberi hak minimum akun aplikasi, dan mencatat versi tanpa menghapus data. Untuk instalasi baru, impor `database.sql` seperti petunjuk awal.

## Status pengujian dan yang belum ada (jujur)
- Proyek ini **ditulis tanpa dapat dijalankan** (lingkungan pembuatnya tidak memiliki PHP maupun MySQL). Yang sudah diperiksa: struktur SQL (jumlah objek, penutup `END$$`) dan keseimbangan kurung semua berkas PHP. **Belum diuji**: impor `database.sql`, `php -l`, dan alur demo di XAMPP. Jalankan daftar periksa di atas dan laporkan galat apa pun yang muncul.
- Kata sandi contoh memakai hash bcrypt berawalan `$2y$` yang dibuat dengan cost 10.
- Belum dibuat: pengiriman surel sungguhan, pembatasan laju per alamat IP, unggah foto aset, dan pencetakan PDF (cetak memakai fungsi cetak peramban).
- Riwayat peminjaman tidak menyimpan "tanda terlambat" sebagai kolom; status terlambat dihitung oleh view `v_peminjaman_lengkap`.


## Pengembangan laporan dan analitik (v7)
- **Filter laporan aman** berdasarkan rentang tanggal, kategori, lokasi, dan status peminjaman menggunakan prepared statement.
- **Perbandingan periode** menghitung jumlah peminjaman pada rentang terpilih dibandingkan rentang sebelumnya dengan durasi hari yang sama.
- **Tabel silang kategori** merangkum jumlah aset tersedia, dipinjam, dan dalam perawatan.
- **Ringkasan terjadwal** menyimpan snapshot jumlah peminjaman, perawatan, dan biaya ke tabel bulanan.
- **Tren SQL** membandingkan perubahan jumlah peminjaman antarbulan menggunakan fungsi jendela `LAG`.
- **Laporan favorit** menyimpan filter per pengguna; pengguna hanya dapat memuat dan menghapus filter miliknya sendiri.
- **Ekspor CSV yang kompatibel dengan Excel** mengikuti filter aktif. Cetak/PDF dilakukan melalui fitur cetak peramban.

Untuk database yang sudah menggunakan v6, backup database lalu impor `tools/migrasi_v7.sql` melalui phpMyAdmin. Untuk instalasi baru, `database.sql` sudah memuat tabel laporan tersimpan dan ringkasan bulanan.

Untuk membuat snapshot bulan sebelumnya secara manual, jalankan `php tools/perbarui_ringkasan_laporan.php` dari folder proyek. Untuk jadwal otomatis di Windows, buat Basic Task di Task Scheduler pada hari pertama setiap bulan; Program: path ke `php.exe`, Arguments: path lengkap ke `tools\perbarui_ringkasan_laporan.php`, Start in: folder proyek. Script menerima periode opsional `YYYY-MM`.

### Validasi perubahan v7
- Pemeriksaan sintaks PHP (`php -l`) untuk seluruh halaman dan skrip CLI: **lulus**.
- Pemeriksaan keseimbangan struktur berkas oleh `tools/cek_sintaks.py`: **lulus**.
- Uji query langsung dan impor migrasi pada MySQL/MariaDB Laragon: **belum dijalankan di lingkungan ini**. Jalankan migrasi v7 dan uji fitur di Laragon sebelum dipakai sebagai demo/penilaian.
