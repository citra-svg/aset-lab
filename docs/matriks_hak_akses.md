# Matriks Hak Akses aset-lab

Dokumen ini dibuat dari basis data (`peran`, `peran_izin`, dan pewarisan `id_induk_peran`) dan diverifikasi oleh `tests/uji_hak_akses.py`. Bila hak diubah, jalankan ulang tes dan perbarui dokumen ini.

## 1. Akses halaman

| Halaman | Admin sistem | Kepala lab | Teknisi lab | Peminjam (dosen) |
|---|---|---|---|---|
| Dashboard (`dashboard.php`) | ✓ | ✓ | ✓ | ✓ |
| Ajukan Peminjaman (`ajukan.php`) | — | — | — | ✓ |
| Data Aset dan Detail (`aset.php, aset_detail.php`) | — | ✓ | ✓ | — |
| Lokasi dan Kategori (`lokasi.php`) | ✓ | ✓ | — | — |
| Lisensi Perangkat Lunak (`lisensi.php`) | — | ✓ | ✓ | — |
| Perawatan (`perawatan.php`) | — | ✓ | ✓ | — |
| Peminjaman dan Pengembalian (`peminjaman.php`) | — | ✓ | ✓ | — |
| Persetujuan (`persetujuan.php`) | ✓ | ✓ | — | — |
| Laporan (`laporan.php`) | ✓ | ✓ | — | — |
| Log Audit (`audit.php`) | ✓ | — | — | — |
| Pengguna dan Peran (`pengguna.php`) | ✓ | — | — | — |
| Profil dan Keamanan (`profil.php`) | ✓ | ✓ | ✓ | ✓ |

Belum masuk: semua halaman di atas dialihkan ke halaman masuk. ✓ = berhak, — = ditolak (403).

## 2. Izin efektif per peran

- **Admin sistem**: kelola_lokasi, kelola_pengguna, lihat_audit, lihat_dashboard, lihat_laporan, setujui_tingkat2
- **Kepala lab**: kelola_aset, kelola_lisensi, kelola_lokasi, kelola_perawatan, lihat_dashboard, lihat_laporan, proses_peminjaman, setujui_tingkat1
- **Teknisi lab**: kelola_aset, kelola_lisensi, kelola_perawatan, lihat_dashboard, proses_peminjaman
- **Peminjam (dosen)**: ajukan_peminjaman, lihat_dashboard

Kepala lab mewarisi izin teknisi lab (fitur 17), sehingga izin teknisi ikut tercantum.

## 3. Hak akun basis data per peran (fitur 19)

Setiap peran memakai akun sendiri. Prosedur dan trigger berjalan dengan hak pemiliknya.

| Akun | Peran | Tabel dengan hak langsung | Prosedur/fungsi |
|---|---|---|---|
| `app_publik` | Belum masuk | token_sekali_pakai (BTU), lokasi (B), peran_izin (B), sesi (BTU), pengguna (BTU), pengguna_peran (BT), batas_ip (BTU), peran (B), izin (B), kategori_aset (B), riwayat_login (BT) | fn_punya_izin |
| `app_peminjam` | Peminjam | v_aset_lengkap (B), peran (B), v_peminjaman_lengkap (B), lokasi (B), kategori_aset (B), pengguna (BU), pengguna_peran (B), sesi (BU), riwayat_login (B), persetujuan (B), aset (B), peran_izin (B), rincian_peminjaman (B), izin (B), peminjaman (B) | sp_ajukan_peminjaman, sp_batalkan_peminjaman, fn_punya_izin |
| `app_teknisi` | Teknisi lab | sesi (BU), aset (BU), v_lisensi_status (B), izin (B), perawatan (BTU), v_aset_lengkap (B), peran (B), pengguna (BU), kategori_aset (B), peminjaman (B), lokasi (B), rincian_peminjaman (B), persetujuan (B), v_peminjaman_lengkap (B), lisensi_perangkat_lunak (B), riwayat_login (B), pengguna_peran (B), peran_izin (B) | sp_mulai_perawatan, sp_serahkan_peminjaman, sp_selesaikan_pengembalian, sp_selesaikan_perawatan, fn_status_lisensi, fn_punya_izin |
| `app_kepala` | Kepala lab | riwayat_login (B), lisensi_perangkat_lunak (BTUH), v_peminjaman_lengkap (B), v_lisensi_status (B), peran (B), sesi (BU), rincian_peminjaman (B), perawatan (BTU), kategori_aset (BTUH), pengguna_peran (B), peran_izin (B), pengguna (BU), aset (BTU), peminjaman (B), persetujuan (B), lokasi (BTUH), izin (B), v_aset_lengkap (B) | sp_proses_persetujuan, sp_mulai_perawatan, sp_serahkan_peminjaman, sp_selesaikan_pengembalian, sp_selesaikan_perawatan, fn_punya_izin, fn_status_lisensi |
| `app_admin` | Admin sistem | log_audit (B), peminjaman (B), sesi (BU), persetujuan (B), izin (B), peran_izin (B), rincian_peminjaman (B), peran (B), perawatan (B), aset (B), v_lisensi_status (B), v_aset_lengkap (B), kategori_aset (B), v_peminjaman_lengkap (B), riwayat_login (B), pengguna_peran (BTH), lokasi (B), pengguna (BTU) | sp_proses_persetujuan, fn_punya_izin, fn_status_lisensi |

Kode huruf: **B** = baca (SELECT), **T** = tambah (INSERT), **U** = ubah (UPDATE), **H** = hapus (DELETE).

## 4. Cara menjalankan tes

```
python3 tests/uji_hak_akses.py http://127.0.0.1:8000 kredensial-baru.txt
```
Jalankan pada database yang baru diimpor dari `database.sql`, dengan server berjalan. Tes menguji akses halaman per peran (positif dan negatif) dan hak akun basis data.

