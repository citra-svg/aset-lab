-- ============================================================================
-- MIGRASI v5.0 - akun basis data berlapis menurut peran (fitur 19)
-- Setiap peran memakai akun sendiri dengan hak minimum. Prosedur dan trigger
-- berjalan dengan hak pemiliknya (root), jadi akun peran cukup diberi EXECUTE.
-- Aman diimpor berulang: akun lama dihapus lalu dibuat ulang.
-- ============================================================================
DROP USER IF EXISTS 'app_aset'@'localhost';
DROP USER IF EXISTS 'app_publik'@'localhost';
DROP USER IF EXISTS 'app_peminjam'@'localhost';
DROP USER IF EXISTS 'app_teknisi'@'localhost';
DROP USER IF EXISTS 'app_kepala'@'localhost';
DROP USER IF EXISTS 'app_admin'@'localhost';

CREATE USER 'app_publik'@'localhost'   IDENTIFIED BY 'TfNm8fYSttMgzdf8iq28ScFg';
CREATE USER 'app_peminjam'@'localhost' IDENTIFIED BY '7Pury0rUghF6awl42mobsQiR';
CREATE USER 'app_teknisi'@'localhost'  IDENTIFIED BY '7WLmZBXB5yGmxZOUdXqljVTk';
CREATE USER 'app_kepala'@'localhost'   IDENTIFIED BY 'sTgmMgf8pmTnhEa9x9fyPKCm';
CREATE USER 'app_admin'@'localhost'    IDENTIFIED BY 'bX33y5yWR1apyix9Qq5eP7xm';

-- ---------- Bersama: baca data referensi, dan pembacaan sesi serta izin ----------
-- Dipakai setiap halaman setelah masuk (pengguna_saat_ini).
GRANT SELECT ON db_aset_lab.pengguna TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.peran TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.izin TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.peran_izin TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.pengguna_peran TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT, UPDATE ON db_aset_lab.sesi TO 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.sesi TO 'app_publik'@'localhost';
GRANT SELECT ON db_aset_lab.riwayat_login TO 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT, INSERT ON db_aset_lab.riwayat_login TO 'app_publik'@'localhost';
GRANT SELECT ON db_aset_lab.kategori_aset TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.lokasi TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.aset TO 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.v_aset_lengkap TO 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.v_peminjaman_lengkap TO 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.v_lisensi_status TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';

-- ---------- Publik: masuk, daftar, lupa sandi, verifikasi ----------
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.pengguna TO 'app_publik'@'localhost';
GRANT INSERT ON db_aset_lab.pengguna_peran TO 'app_publik'@'localhost';
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.token_sekali_pakai TO 'app_publik'@'localhost';
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.batas_ip TO 'app_publik'@'localhost';

-- ---------- Peminjam: ajukan dan pantau peminjamannya sendiri ----------
GRANT SELECT ON db_aset_lab.peminjaman TO 'app_peminjam'@'localhost';
GRANT SELECT ON db_aset_lab.rincian_peminjaman TO 'app_peminjam'@'localhost';
GRANT SELECT ON db_aset_lab.persetujuan TO 'app_peminjam'@'localhost';
GRANT UPDATE ON db_aset_lab.pengguna TO 'app_peminjam'@'localhost';

-- ---------- Teknisi: serah, kembali, dan perawatan ----------
GRANT SELECT ON db_aset_lab.peminjaman TO 'app_teknisi'@'localhost';
GRANT SELECT ON db_aset_lab.rincian_peminjaman TO 'app_teknisi'@'localhost';
GRANT SELECT ON db_aset_lab.persetujuan TO 'app_teknisi'@'localhost';
GRANT SELECT, UPDATE ON db_aset_lab.aset TO 'app_teknisi'@'localhost';
GRANT SELECT ON db_aset_lab.lisensi_perangkat_lunak TO 'app_teknisi'@'localhost';
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.perawatan TO 'app_teknisi'@'localhost';
GRANT UPDATE ON db_aset_lab.pengguna TO 'app_teknisi'@'localhost';

-- ---------- Kepala lab: kelola aset, lisensi, lokasi, kategori, dan persetujuan tingkat 1 ----------
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.aset TO 'app_kepala'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.lisensi_perangkat_lunak TO 'app_kepala'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.lokasi TO 'app_kepala'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.kategori_aset TO 'app_kepala'@'localhost';
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.perawatan TO 'app_kepala'@'localhost';
GRANT SELECT ON db_aset_lab.peminjaman TO 'app_kepala'@'localhost';
GRANT SELECT ON db_aset_lab.rincian_peminjaman TO 'app_kepala'@'localhost';
GRANT SELECT ON db_aset_lab.persetujuan TO 'app_kepala'@'localhost';
GRANT UPDATE ON db_aset_lab.pengguna TO 'app_kepala'@'localhost';

-- ---------- Admin sistem: pengguna, peran, audit, dan persetujuan tingkat 2 ----------
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.pengguna TO 'app_admin'@'localhost';
GRANT SELECT, INSERT, DELETE ON db_aset_lab.pengguna_peran TO 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.log_audit TO 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.peminjaman TO 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.rincian_peminjaman TO 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.persetujuan TO 'app_admin'@'localhost';
GRANT SELECT ON db_aset_lab.perawatan TO 'app_admin'@'localhost';

-- ---------- Prosedur dan fungsi (EXECUTE per peran) ----------
GRANT EXECUTE ON FUNCTION db_aset_lab.fn_punya_izin TO 'app_publik'@'localhost', 'app_peminjam'@'localhost', 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT EXECUTE ON FUNCTION db_aset_lab.fn_status_lisensi TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_ajukan_peminjaman TO 'app_peminjam'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_batalkan_peminjaman TO 'app_peminjam'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_serahkan_peminjaman TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_selesaikan_pengembalian TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_mulai_perawatan TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_selesaikan_perawatan TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost';
GRANT EXECUTE ON PROCEDURE db_aset_lab.sp_proses_persetujuan TO 'app_kepala'@'localhost', 'app_admin'@'localhost';
