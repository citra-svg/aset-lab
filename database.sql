-- =====================================================================
-- Sistem Informasi Manajemen Aset, Peminjaman, dan Perawatan
-- Laboratorium Software 1 - Politeknik Negeri Lampung
-- Database: db_aset_lab (InnoDB, utf8mb4_unicode_ci, MariaDB 10.4+)
-- Berkas ini aman diimpor berulang: database lama dihapus lalu dibuat ulang.
-- Impor sebagai pengguna root lewat phpMyAdmin (tab Import).
-- =====================================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS db_aset_lab;
CREATE DATABASE db_aset_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_aset_lab;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. TABEL
-- ---------------------------------------------------------------------
CREATE TABLE pengguna (
  id_pengguna      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama             VARCHAR(100) NOT NULL,
  nama_pengguna    VARCHAR(50)  NOT NULL,
  email            VARCHAR(120) NOT NULL,
  kata_sandi_hash  VARCHAR(255) NOT NULL,
  status           ENUM('menunggu_verifikasi','aktif','nonaktif') NOT NULL DEFAULT 'menunggu_verifikasi',
  alasan_status    VARCHAR(255) NULL,
  percobaan_gagal  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  dikunci_sampai   DATETIME NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY uq_pengguna_nama_pengguna (nama_pengguna),
  UNIQUE KEY uq_pengguna_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE peran (
  id_peran    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_peran  VARCHAR(30)  NOT NULL,
  nama_peran  VARCHAR(60)  NOT NULL,
  keterangan  VARCHAR(255) NULL,
  PRIMARY KEY (id_peran),
  UNIQUE KEY uq_peran_kode (kode_peran)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE izin (
  id_izin    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_izin  VARCHAR(40)  NOT NULL,
  keterangan VARCHAR(255) NULL,
  PRIMARY KEY (id_izin),
  UNIQUE KEY uq_izin_kode (kode_izin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE peran_izin (
  id_peran INT UNSIGNED NOT NULL,
  id_izin  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_peran, id_izin),
  KEY idx_peran_izin_izin (id_izin),
  CONSTRAINT fk_peran_izin_peran FOREIGN KEY (id_peran) REFERENCES peran (id_peran) ON DELETE CASCADE,
  CONSTRAINT fk_peran_izin_izin  FOREIGN KEY (id_izin)  REFERENCES izin (id_izin)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengguna_peran (
  id_pengguna INT UNSIGNED NOT NULL,
  id_peran    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_pengguna, id_peran),
  KEY idx_pengguna_peran_peran (id_peran),
  CONSTRAINT fk_pp_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna) ON DELETE CASCADE,
  CONSTRAINT fk_pp_peran    FOREIGN KEY (id_peran)    REFERENCES peran (id_peran)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lokasi (
  id_lokasi   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lokasi VARCHAR(100) NOT NULL,
  id_induk    INT UNSIGNED NULL,
  PRIMARY KEY (id_lokasi),
  KEY idx_lokasi_induk (id_induk),
  CONSTRAINT fk_lokasi_induk FOREIGN KEY (id_induk) REFERENCES lokasi (id_lokasi) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kategori_aset (
  id_kategori   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  id_induk      INT UNSIGNED NULL,
  PRIMARY KEY (id_kategori),
  KEY idx_kategori_induk (id_induk),
  CONSTRAINT fk_kategori_induk FOREIGN KEY (id_induk) REFERENCES kategori_aset (id_kategori) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE aset (
  id_aset          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_aset        VARCHAR(30)  NOT NULL,
  nama_aset        VARCHAR(150) NOT NULL,
  id_kategori      INT UNSIGNED NOT NULL,
  id_lokasi        INT UNSIGNED NOT NULL,
  nilai_perolehan  DECIMAL(15,2) NOT NULL DEFAULT 0,
  tanggal_perolehan DATE NOT NULL,
  kondisi          ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
  status           ENUM('tersedia','dipinjam','perawatan') NOT NULL DEFAULT 'tersedia',
  dihapus_pada     DATETIME NULL,
  PRIMARY KEY (id_aset),
  UNIQUE KEY uq_aset_kode (kode_aset),
  KEY idx_aset_kategori (id_kategori),
  KEY idx_aset_lokasi (id_lokasi),
  KEY idx_aset_status (status),
  CONSTRAINT fk_aset_kategori FOREIGN KEY (id_kategori) REFERENCES kategori_aset (id_kategori),
  CONSTRAINT fk_aset_lokasi   FOREIGN KEY (id_lokasi)   REFERENCES lokasi (id_lokasi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lisensi_perangkat_lunak (
  id_lisensi          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_perangkat_lunak VARCHAR(150) NOT NULL,
  kunci_lisensi       VARCHAR(255) NOT NULL,
  jumlah_pengguna     INT UNSIGNED NOT NULL DEFAULT 1,
  tanggal_berakhir    DATE NOT NULL,
  id_aset             INT UNSIGNED NULL,
  PRIMARY KEY (id_lisensi),
  KEY idx_lisensi_aset (id_aset),
  CONSTRAINT fk_lisensi_aset FOREIGN KEY (id_aset) REFERENCES aset (id_aset) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE idempotensi_pengajuan (
  kunci_hash CHAR(64) NOT NULL,
  id_peminjam INT UNSIGNED NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kunci_hash), KEY idx_idempotensi_peminjam (id_peminjam),
  CONSTRAINT fk_idempotensi_peminjam FOREIGN KEY (id_peminjam) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mutasi_aset (
  id_mutasi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_aset INT UNSIGNED NOT NULL,
  status_lama ENUM('tersedia','dipinjam','perawatan') NOT NULL,
  status_baru ENUM('tersedia','dipinjam','perawatan') NOT NULL,
  kondisi_lama ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
  kondisi_baru ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
  id_pengguna INT UNSIGNED NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mutasi), KEY idx_mutasi_aset_waktu (id_aset, waktu),
  CONSTRAINT fk_mutasi_aset FOREIGN KEY (id_aset) REFERENCES aset(id_aset),
  CONSTRAINT fk_mutasi_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE periode_transaksi (
  id_periode INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun SMALLINT UNSIGNED NOT NULL,
  bulan TINYINT UNSIGNED NOT NULL,
  ditutup_oleh INT UNSIGNED NOT NULL,
  ditutup_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (id_periode), UNIQUE KEY uq_periode_tahun_bulan (tahun, bulan),
  CONSTRAINT ck_periode_bulan CHECK (bulan BETWEEN 1 AND 12),
  CONSTRAINT fk_periode_pengguna FOREIGN KEY (ditutup_oleh) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laporan_tersimpan (
  id_laporan INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna INT UNSIGNED NOT NULL,
  nama_laporan VARCHAR(80) NOT NULL,
  filter_json TEXT NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_laporan),
  KEY idx_laporan_tersimpan_pengguna (id_pengguna, dibuat_pada),
  CONSTRAINT fk_laporan_tersimpan_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ringkasan_laporan_bulanan (
  tahun SMALLINT UNSIGNED NOT NULL,
  bulan TINYINT UNSIGNED NOT NULL,
  jumlah_peminjaman INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_perawatan INT UNSIGNED NOT NULL DEFAULT 0,
  total_biaya_perawatan DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_aset INT UNSIGNED NOT NULL DEFAULT 0,
  nilai_aset DECIMAL(15,2) NOT NULL DEFAULT 0,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tahun, bulan),
  CONSTRAINT ck_ringkasan_bulan CHECK (bulan BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE peminjaman (
  id_peminjaman          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nomor_dokumen          VARCHAR(30)  NOT NULL,
  id_peminjam            INT UNSIGNED NOT NULL,
  tanggal_pinjam         DATE NOT NULL,
  tanggal_rencana_kembali DATE NOT NULL,
  tanggal_kembali_aktual DATE NULL,
  keperluan              VARCHAR(255) NOT NULL,
  total_nilai            DECIMAL(15,2) NOT NULL DEFAULT 0,
  tingkat_dibutuhkan     TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status                 ENUM('diajukan','menunggu_tingkat_2','disetujui','ditolak','dipinjam','dikembalikan','dibatalkan') NOT NULL DEFAULT 'diajukan',
  dibuat_pada            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_peminjaman),
  UNIQUE KEY uq_peminjaman_nomor (nomor_dokumen),
  KEY idx_peminjaman_peminjam (id_peminjam),
  KEY idx_peminjaman_status (status),
  CONSTRAINT fk_peminjaman_peminjam FOREIGN KEY (id_peminjam) REFERENCES pengguna (id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rincian_peminjaman (
  id_rincian     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_peminjaman  INT UNSIGNED NOT NULL,
  id_aset        INT UNSIGNED NOT NULL,
  kondisi_keluar ENUM('baik','rusak_ringan','rusak_berat') NULL,
  kondisi_kembali ENUM('baik','rusak_ringan','rusak_berat') NULL,
  tanggal_kembali DATE NULL,
  PRIMARY KEY (id_rincian),
  UNIQUE KEY uq_rincian (id_peminjaman, id_aset),
  KEY idx_rincian_aset (id_aset),
  CONSTRAINT fk_rincian_peminjaman FOREIGN KEY (id_peminjaman) REFERENCES peminjaman (id_peminjaman) ON DELETE CASCADE,
  CONSTRAINT fk_rincian_aset       FOREIGN KEY (id_aset)       REFERENCES aset (id_aset)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persetujuan (
  id_persetujuan INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_dokumen  VARCHAR(30) NOT NULL,
  id_dokumen     INT UNSIGNED NOT NULL,
  tingkat        TINYINT UNSIGNED NOT NULL,
  id_penyetuju   INT UNSIGNED NOT NULL,
  keputusan      ENUM('setuju','tolak') NOT NULL,
  catatan        VARCHAR(255) NULL,
  waktu          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_persetujuan),
  KEY idx_persetujuan_dokumen (jenis_dokumen, id_dokumen),
  KEY idx_persetujuan_penyetuju (id_penyetuju),
  CONSTRAINT fk_persetujuan_penyetuju FOREIGN KEY (id_penyetuju) REFERENCES pengguna (id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE perawatan (
  id_perawatan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_aset       INT UNSIGNED NOT NULL,
  jenis         VARCHAR(100) NOT NULL,
  tanggal_jadwal DATE NOT NULL,
  tanggal_selesai DATE NULL,
  biaya         DECIMAL(15,2) NULL,
  id_teknisi    INT UNSIGNED NULL,
  status        ENUM('terjadwal','berjalan','selesai') NOT NULL DEFAULT 'terjadwal',
  interval_hari INT UNSIGNED NULL,
  catatan       VARCHAR(255) NULL,
  PRIMARY KEY (id_perawatan),
  KEY idx_perawatan_aset (id_aset),
  KEY idx_perawatan_teknisi (id_teknisi),
  KEY idx_perawatan_status (status),
  CONSTRAINT fk_perawatan_aset    FOREIGN KEY (id_aset)    REFERENCES aset (id_aset),
  CONSTRAINT fk_perawatan_teknisi FOREIGN KEY (id_teknisi) REFERENCES pengguna (id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE log_audit (
  id_log      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_tabel  VARCHAR(60) NOT NULL,
  id_baris    INT UNSIGNED NOT NULL,
  aksi        ENUM('INSERT','UPDATE','DELETE') NOT NULL,
  nilai_lama  LONGTEXT NULL,
  nilai_baru  LONGTEXT NULL,
  id_pengguna INT UNSIGNED NULL,
  waktu       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  KEY idx_log_tabel_baris (nama_tabel, id_baris),
  KEY idx_log_pengguna (id_pengguna),
  KEY idx_log_waktu (waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE riwayat_login (
  id_riwayat        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna       INT UNSIGNED NULL,
  identitas_dicoba  VARCHAR(120) NOT NULL,
  waktu             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  alamat_jaringan   VARCHAR(45) NULL,
  perangkat         VARCHAR(255) NULL,
  hasil             ENUM('berhasil','gagal','terkunci') NOT NULL,
  PRIMARY KEY (id_riwayat),
  KEY idx_riwayat_pengguna (id_pengguna),
  CONSTRAINT fk_riwayat_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sesi (
  id_sesi          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna      INT UNSIGNED NOT NULL,
  token_sesi_hash  CHAR(64) NOT NULL,
  perangkat        VARCHAR(255) NULL,
  dibuat_pada      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  kedaluwarsa_pada DATETIME NOT NULL,
  dicabut_pada     DATETIME NULL,
  PRIMARY KEY (id_sesi),
  UNIQUE KEY uq_sesi_token (token_sesi_hash),
  KEY idx_sesi_pengguna (id_pengguna),
  CONSTRAINT fk_sesi_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE token_sekali_pakai (
  id_token         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna      INT UNSIGNED NOT NULL,
  jenis            ENUM('reset_sandi','tautan_masuk','verifikasi_surel') NOT NULL,
  token_hash       CHAR(64) NOT NULL,
  kedaluwarsa_pada DATETIME NOT NULL,
  dipakai_pada     DATETIME NULL,
  PRIMARY KEY (id_token),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_pengguna (id_pengguna),
  CONSTRAINT fk_token_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna (id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. VIEW
-- ---------------------------------------------------------------------
CREATE VIEW v_aset_lengkap AS
SELECT a.id_aset, a.kode_aset, a.nama_aset, a.id_kategori, k.nama_kategori,
       a.id_lokasi, l.nama_lokasi, a.nilai_perolehan, a.tanggal_perolehan,
       a.kondisi, a.status, a.dihapus_pada
FROM aset a
JOIN kategori_aset k ON k.id_kategori = a.id_kategori
JOIN lokasi l ON l.id_lokasi = a.id_lokasi;

CREATE VIEW v_peminjaman_lengkap AS
SELECT p.id_peminjaman, p.nomor_dokumen, p.id_peminjam, u.nama AS nama_peminjam, u.nama_pengguna,
       p.tanggal_pinjam, p.tanggal_rencana_kembali, p.tanggal_kembali_aktual, p.keperluan,
       p.total_nilai, p.tingkat_dibutuhkan, p.status, p.dibuat_pada,
       (SELECT COUNT(*) FROM rincian_peminjaman r WHERE r.id_peminjaman = p.id_peminjaman) AS jumlah_aset,
       CASE
         WHEN p.status = 'dipinjam' AND p.tanggal_rencana_kembali < CURDATE() THEN 1
         WHEN p.status = 'dikembalikan' AND p.tanggal_kembali_aktual > p.tanggal_rencana_kembali THEN 1
         ELSE 0
       END AS terlambat,
       CASE
         WHEN p.status = 'dipinjam' AND p.tanggal_rencana_kembali < CURDATE() THEN DATEDIFF(CURDATE(), p.tanggal_rencana_kembali)
         WHEN p.status = 'dikembalikan' AND p.tanggal_kembali_aktual > p.tanggal_rencana_kembali THEN DATEDIFF(p.tanggal_kembali_aktual, p.tanggal_rencana_kembali)
         ELSE 0
       END AS hari_terlambat
FROM peminjaman p
JOIN pengguna u ON u.id_pengguna = p.id_peminjam;

-- ---------------------------------------------------------------------
-- 3. FUNGSI, PROSEDUR, TRIGGER
-- ---------------------------------------------------------------------
DELIMITER $$

CREATE FUNCTION fn_tingkat_dibutuhkan(p_total DECIMAL(15,2)) RETURNS TINYINT
  DETERMINISTIC NO SQL
BEGIN
  -- Di bawah Rp10.000.000 cukup 1 tingkat; Rp10.000.000 ke atas butuh 2 tingkat.
  IF p_total >= 10000000 THEN
    RETURN 2;
  END IF;
  RETURN 1;
END$$

CREATE FUNCTION fn_status_lisensi(p_tanggal_berakhir DATE) RETURNS VARCHAR(20)
  NOT DETERMINISTIC NO SQL
BEGIN
  IF p_tanggal_berakhir < CURDATE() THEN
    RETURN 'kedaluwarsa';
  ELSEIF DATEDIFF(p_tanggal_berakhir, CURDATE()) <= 30 THEN
    RETURN 'segera_berakhir';
  END IF;
  RETURN 'aktif';
END$$

CREATE FUNCTION fn_punya_izin(p_id_pengguna INT, p_kode_izin VARCHAR(40)) RETURNS TINYINT
  NOT DETERMINISTIC READS SQL DATA
BEGIN
  DECLARE v_ada INT DEFAULT 0;
  SELECT COUNT(*) INTO v_ada
    FROM pengguna_peran pp
    JOIN peran_izin pz ON pz.id_peran = pp.id_peran
    JOIN izin i ON i.id_izin = pz.id_izin
   WHERE pp.id_pengguna = p_id_pengguna AND i.kode_izin = p_kode_izin;
  RETURN IF(v_ada > 0, 1, 0);
END$$

CREATE PROCEDURE sp_catat_audit(IN p_tabel VARCHAR(60), IN p_id BIGINT, IN p_aksi VARCHAR(10),
                                IN p_lama LONGTEXT, IN p_baru LONGTEXT)
BEGIN
  INSERT INTO log_audit (nama_tabel, id_baris, aksi, nilai_lama, nilai_baru, id_pengguna)
  VALUES (p_tabel, p_id, p_aksi, p_lama, p_baru, @aktor_id);
END$$

-- Pengajuan atomik: dokumen dan semua rincian dalam satu transaksi.
CREATE PROCEDURE sp_ajukan_peminjaman(IN p_id_peminjam INT, IN p_tgl_pinjam DATE, IN p_tgl_kembali DATE,
                                      IN p_keperluan VARCHAR(255), IN p_daftar_aset TEXT, OUT p_id_peminjaman INT)
BEGIN
  DECLARE v_sisa TEXT;
  DECLARE v_item VARCHAR(30);
  DECLARE v_pos INT;
  DECLARE v_jumlah INT DEFAULT 0;
  DECLARE v_urut INT;
  DECLARE v_nomor VARCHAR(30);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF fn_punya_izin(p_id_peminjam, 'ajukan_peminjaman') = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Akun Anda tidak berhak mengajukan peminjaman.';
  END IF;
  IF p_tgl_pinjam IS NULL OR p_tgl_kembali IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal pinjam dan tanggal rencana kembali wajib diisi.';
  END IF;
  IF p_tgl_kembali < p_tgl_pinjam THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.';
  END IF;
  IF p_tgl_pinjam < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal pinjam tidak boleh di masa lalu.';
  END IF;
  IF p_keperluan IS NULL OR TRIM(p_keperluan) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keperluan peminjaman wajib diisi.';
  END IF;
  IF p_daftar_aset IS NULL OR TRIM(p_daftar_aset) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pilih minimal satu aset.';
  END IF;

  START TRANSACTION;

  SELECT COALESCE(MAX(id_peminjaman), 0) + 1 INTO v_urut FROM peminjaman;
  SET v_nomor = CONCAT('PJM-', DATE_FORMAT(CURDATE(), '%Y%m'), '-', LPAD(v_urut, 4, '0'));

  INSERT INTO peminjaman (nomor_dokumen, id_peminjam, tanggal_pinjam, tanggal_rencana_kembali,
                          keperluan, total_nilai, tingkat_dibutuhkan, status)
  VALUES (v_nomor, p_id_peminjam, p_tgl_pinjam, p_tgl_kembali, TRIM(p_keperluan), 0, 1, 'diajukan');
  SET p_id_peminjaman = LAST_INSERT_ID();

  SET v_sisa = p_daftar_aset;
  WHILE CHAR_LENGTH(v_sisa) > 0 DO
    SET v_pos = LOCATE(',', v_sisa);
    IF v_pos = 0 THEN
      SET v_item = v_sisa;
      SET v_sisa = '';
    ELSE
      SET v_item = LEFT(v_sisa, v_pos - 1);
      SET v_sisa = SUBSTRING(v_sisa, v_pos + 1);
    END IF;
    SET v_item = TRIM(v_item);
    IF v_item <> '' THEN
      IF v_item NOT REGEXP '^[0-9]+$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Daftar aset tidak valid.';
      END IF;
      INSERT INTO rincian_peminjaman (id_peminjaman, id_aset)
      VALUES (p_id_peminjaman, CAST(v_item AS UNSIGNED));
      SET v_jumlah = v_jumlah + 1;
    END IF;
  END WHILE;

  IF v_jumlah = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pilih minimal satu aset.';
  END IF;

  COMMIT;
END$$

CREATE PROCEDURE sp_proses_persetujuan(IN p_id_peminjaman INT, IN p_id_penyetuju INT, IN p_tingkat TINYINT,
                                       IN p_keputusan VARCHAR(10), IN p_catatan VARCHAR(255))
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_peminjam INT;
  DECLARE v_butuh TINYINT;
  DECLARE v_tingkat_kini TINYINT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET @alur_sah = 0;
    RESIGNAL;
  END;

  IF p_keputusan NOT IN ('setuju', 'tolak') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Keputusan harus setuju atau tolak.';
  END IF;

  START TRANSACTION;

  SELECT status, id_peminjam, tingkat_dibutuhkan INTO v_status, v_peminjam, v_butuh
    FROM peminjaman WHERE id_peminjaman = p_id_peminjaman FOR UPDATE;

  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen peminjaman tidak ditemukan.';
  END IF;
  IF v_status = 'diajukan' THEN
    SET v_tingkat_kini = 1;
  ELSEIF v_status = 'menunggu_tingkat_2' THEN
    SET v_tingkat_kini = 2;
  ELSE
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen ini tidak sedang menunggu persetujuan.';
  END IF;
  IF p_tingkat <> v_tingkat_kini THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tingkat persetujuan tidak sesuai dengan tahap dokumen saat ini.';
  END IF;
  IF fn_punya_izin(p_id_penyetuju, CONCAT('setujui_tingkat', v_tingkat_kini)) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda tidak berwenang memutuskan pada tingkat ini.';
  END IF;
  IF p_id_penyetuju = v_peminjam THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Peminjam tidak boleh menyetujui pengajuannya sendiri.';
  END IF;
  IF p_keputusan = 'tolak' AND (p_catatan IS NULL OR TRIM(p_catatan) = '') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penolakan wajib disertai catatan.';
  END IF;
  IF EXISTS (SELECT 1 FROM persetujuan
              WHERE jenis_dokumen = 'peminjaman' AND id_dokumen = p_id_peminjaman
                AND id_penyetuju = p_id_penyetuju AND keputusan = 'setuju') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Satu penyetuju tidak boleh menyetujui dua tingkat pada dokumen yang sama.';
  END IF;

  INSERT INTO persetujuan (jenis_dokumen, id_dokumen, tingkat, id_penyetuju, keputusan, catatan)
  VALUES ('peminjaman', p_id_peminjaman, v_tingkat_kini, p_id_penyetuju, p_keputusan, NULLIF(TRIM(p_catatan), ''));

  SET @alur_sah = 1;
  IF p_keputusan = 'tolak' THEN
    UPDATE peminjaman SET status = 'ditolak' WHERE id_peminjaman = p_id_peminjaman;
  ELSEIF v_tingkat_kini = 1 AND v_butuh = 2 THEN
    UPDATE peminjaman SET status = 'menunggu_tingkat_2' WHERE id_peminjaman = p_id_peminjaman;
  ELSE
    UPDATE peminjaman SET status = 'disetujui' WHERE id_peminjaman = p_id_peminjaman;
  END IF;
  SET @alur_sah = 0;

  COMMIT;
END$$

CREATE PROCEDURE sp_serahkan_peminjaman(IN p_id_peminjaman INT, IN p_id_teknisi INT)
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_n INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET @alur_sah = 0;
    RESIGNAL;
  END;

  IF fn_punya_izin(p_id_teknisi, 'proses_peminjaman') = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda tidak berwenang menyerahkan aset.';
  END IF;

  START TRANSACTION;
  SELECT status INTO v_status FROM peminjaman WHERE id_peminjaman = p_id_peminjaman FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen peminjaman tidak ditemukan.';
  END IF;
  IF v_status <> 'disetujui' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya dokumen berstatus disetujui yang dapat diserahkan.';
  END IF;

  SELECT COUNT(*) INTO v_n
    FROM rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset
   WHERE r.id_peminjaman = p_id_peminjaman AND (a.status <> 'tersedia' OR a.dihapus_pada IS NOT NULL);
  IF v_n > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ada aset pada dokumen ini yang belum tersedia (masih dipinjam, dirawat, atau dihapus).';
  END IF;

  UPDATE rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset
     SET r.kondisi_keluar = a.kondisi
   WHERE r.id_peminjaman = p_id_peminjaman;
  UPDATE aset a JOIN rincian_peminjaman r ON r.id_aset = a.id_aset
     SET a.status = 'dipinjam'
   WHERE r.id_peminjaman = p_id_peminjaman;

  SET @alur_sah = 1;
  UPDATE peminjaman SET status = 'dipinjam' WHERE id_peminjaman = p_id_peminjaman;
  SET @alur_sah = 0;
  COMMIT;
END$$

-- p_daftar berformat "id_aset:kondisi,id_aset:kondisi" (kondisi: baik, rusak_ringan, rusak_berat).
CREATE PROCEDURE sp_selesaikan_pengembalian(IN p_id_peminjaman INT, IN p_id_teknisi INT, IN p_daftar TEXT)
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_sisa TEXT;
  DECLARE v_item VARCHAR(60);
  DECLARE v_pos INT;
  DECLARE v_id_aset INT;
  DECLARE v_kondisi VARCHAR(20);
  DECLARE v_n INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET @alur_sah = 0;
    RESIGNAL;
  END;

  IF fn_punya_izin(p_id_teknisi, 'proses_peminjaman') = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda tidak berwenang mencatat pengembalian.';
  END IF;
  IF p_daftar IS NULL OR TRIM(p_daftar) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kondisi pengembalian tiap aset wajib diisi.';
  END IF;

  START TRANSACTION;
  SELECT status INTO v_status FROM peminjaman WHERE id_peminjaman = p_id_peminjaman FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen peminjaman tidak ditemukan.';
  END IF;
  IF v_status <> 'dipinjam' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya dokumen berstatus dipinjam yang dapat dikembalikan.';
  END IF;

  SET v_sisa = p_daftar;
  WHILE CHAR_LENGTH(v_sisa) > 0 DO
    SET v_pos = LOCATE(',', v_sisa);
    IF v_pos = 0 THEN
      SET v_item = v_sisa;
      SET v_sisa = '';
    ELSE
      SET v_item = LEFT(v_sisa, v_pos - 1);
      SET v_sisa = SUBSTRING(v_sisa, v_pos + 1);
    END IF;
    SET v_item = TRIM(v_item);
    IF v_item <> '' THEN
      IF v_item NOT REGEXP '^[0-9]+:[a-z_]+$' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Format kondisi pengembalian tidak valid.';
      END IF;
      SET v_id_aset = CAST(SUBSTRING_INDEX(v_item, ':', 1) AS UNSIGNED);
      SET v_kondisi = SUBSTRING_INDEX(v_item, ':', -1);
      IF v_kondisi NOT IN ('baik', 'rusak_ringan', 'rusak_berat') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kondisi pengembalian tidak dikenal.';
      END IF;
      SELECT COUNT(*) INTO v_n FROM rincian_peminjaman
       WHERE id_peminjaman = p_id_peminjaman AND id_aset = v_id_aset;
      IF v_n = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset tidak termasuk dalam dokumen peminjaman ini.';
      END IF;
      UPDATE rincian_peminjaman
         SET kondisi_kembali = v_kondisi, tanggal_kembali = CURDATE()
       WHERE id_peminjaman = p_id_peminjaman AND id_aset = v_id_aset;
      -- Aset rusak berat tidak otomatis tersedia: ditahan berstatus perawatan.
      UPDATE aset
         SET kondisi = v_kondisi,
             status = IF(v_kondisi = 'rusak_berat', 'perawatan', 'tersedia')
       WHERE id_aset = v_id_aset;
    END IF;
  END WHILE;

  SELECT COUNT(*) INTO v_n FROM rincian_peminjaman
   WHERE id_peminjaman = p_id_peminjaman AND kondisi_kembali IS NULL;
  IF v_n > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Semua aset pada dokumen harus diberi kondisi pengembalian.';
  END IF;

  SET @alur_sah = 1;
  UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali_aktual = CURDATE()
   WHERE id_peminjaman = p_id_peminjaman;
  SET @alur_sah = 0;
  COMMIT;
END$$

CREATE PROCEDURE sp_batalkan_peminjaman(IN p_id_peminjaman INT, IN p_id_pengguna INT)
BEGIN
  DECLARE v_status VARCHAR(30);
  DECLARE v_peminjam INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET @alur_sah = 0;
    RESIGNAL;
  END;

  START TRANSACTION;
  SELECT status, id_peminjam INTO v_status, v_peminjam
    FROM peminjaman WHERE id_peminjaman = p_id_peminjaman FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen peminjaman tidak ditemukan.';
  END IF;
  IF v_peminjam <> p_id_pengguna THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya peminjam yang dapat membatalkan pengajuannya.';
  END IF;
  IF v_status NOT IN ('diajukan', 'menunggu_tingkat_2', 'disetujui') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokumen pada status ini tidak dapat dibatalkan.';
  END IF;

  SET @alur_sah = 1;
  UPDATE peminjaman SET status = 'dibatalkan' WHERE id_peminjaman = p_id_peminjaman;
  SET @alur_sah = 0;
  COMMIT;
END$$

CREATE PROCEDURE sp_mulai_perawatan(IN p_id_perawatan INT, IN p_id_pengguna INT)
BEGIN
  DECLARE v_status VARCHAR(20);
  IF fn_punya_izin(p_id_pengguna, 'kelola_perawatan') = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda tidak berwenang mengelola perawatan.';
  END IF;
  SELECT status INTO v_status FROM perawatan WHERE id_perawatan = p_id_perawatan;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data perawatan tidak ditemukan.';
  END IF;
  IF v_status <> 'terjadwal' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya perawatan terjadwal yang dapat dimulai.';
  END IF;
  UPDATE perawatan SET status = 'berjalan', id_teknisi = p_id_pengguna WHERE id_perawatan = p_id_perawatan;
END$$

-- Perawatan berkala: saat selesai dan interval_hari terisi, jadwal berikutnya dibuat otomatis.
CREATE PROCEDURE sp_selesaikan_perawatan(IN p_id_perawatan INT, IN p_id_pengguna INT,
                                         IN p_biaya DECIMAL(15,2), IN p_catatan VARCHAR(255))
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_id_aset INT;
  DECLARE v_jenis VARCHAR(100);
  DECLARE v_interval INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF fn_punya_izin(p_id_pengguna, 'kelola_perawatan') = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anda tidak berwenang mengelola perawatan.';
  END IF;
  IF p_biaya IS NULL OR p_biaya < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Biaya perawatan wajib diisi (boleh 0, tidak boleh negatif).';
  END IF;

  START TRANSACTION;
  SELECT status, id_aset, jenis, interval_hari INTO v_status, v_id_aset, v_jenis, v_interval
    FROM perawatan WHERE id_perawatan = p_id_perawatan FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Data perawatan tidak ditemukan.';
  END IF;
  IF v_status <> 'berjalan' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya perawatan yang sedang berjalan yang dapat diselesaikan.';
  END IF;

  UPDATE perawatan
     SET status = 'selesai', tanggal_selesai = CURDATE(), biaya = p_biaya,
         catatan = COALESCE(NULLIF(TRIM(p_catatan), ''), catatan), id_teknisi = p_id_pengguna
   WHERE id_perawatan = p_id_perawatan;

  IF v_interval IS NOT NULL AND v_interval > 0 THEN
    INSERT INTO perawatan (id_aset, jenis, tanggal_jadwal, id_teknisi, status, interval_hari, catatan)
    VALUES (v_id_aset, v_jenis, DATE_ADD(CURDATE(), INTERVAL v_interval DAY), p_id_pengguna,
            'terjadwal', v_interval, 'Dijadwalkan otomatis dari perawatan berkala.');
  END IF;
  COMMIT;
END$$

-- ----- Trigger penjaga -----
CREATE TRIGGER trg_rincian_bi BEFORE INSERT ON rincian_peminjaman FOR EACH ROW
BEGIN
  DECLARE v_dihapus DATETIME;
  DECLARE v_status VARCHAR(20);
  DECLARE v_kondisi VARCHAR(20);
  DECLARE v_ada INT DEFAULT 0;
  DECLARE v_pinjam DATE;
  DECLARE v_kembali DATE;
  DECLARE v_n INT DEFAULT 0;

  SELECT dihapus_pada, status, kondisi, 1 INTO v_dihapus, v_status, v_kondisi, v_ada
    FROM aset WHERE id_aset = NEW.id_aset;
  IF v_ada = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset tidak ditemukan.';
  END IF;
  IF v_dihapus IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset sudah dihapus dan tidak dapat dipinjam.';
  END IF;
  IF v_status = 'perawatan' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset sedang dalam perawatan dan tidak dapat dipinjam.';
  END IF;

  SELECT tanggal_pinjam, tanggal_rencana_kembali INTO v_pinjam, v_kembali
    FROM peminjaman WHERE id_peminjaman = NEW.id_peminjaman;

  SELECT COUNT(*) INTO v_n
    FROM rincian_peminjaman r JOIN peminjaman p ON p.id_peminjaman = r.id_peminjaman
   WHERE r.id_aset = NEW.id_aset
     AND r.id_peminjaman <> NEW.id_peminjaman
     AND p.status IN ('diajukan', 'menunggu_tingkat_2', 'disetujui', 'dipinjam')
     AND p.tanggal_pinjam <= v_kembali
     AND p.tanggal_rencana_kembali >= v_pinjam;
  IF v_n > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset bentrok tanggal dengan peminjaman lain yang masih aktif.';
  END IF;

  IF NEW.kondisi_keluar IS NULL THEN
    SET NEW.kondisi_keluar = v_kondisi;
  END IF;
END$$

CREATE TRIGGER trg_rincian_ai AFTER INSERT ON rincian_peminjaman FOR EACH ROW
BEGIN
  DECLARE v_total DECIMAL(15,2);
  SELECT COALESCE(SUM(a.nilai_perolehan), 0) INTO v_total
    FROM rincian_peminjaman r JOIN aset a ON a.id_aset = r.id_aset
   WHERE r.id_peminjaman = NEW.id_peminjaman;
  UPDATE peminjaman
     SET total_nilai = v_total, tingkat_dibutuhkan = fn_tingkat_dibutuhkan(v_total)
   WHERE id_peminjaman = NEW.id_peminjaman;
END$$

-- Status peminjaman hanya boleh berubah lewat prosedur (yang menyalakan @alur_sah).
CREATE TRIGGER trg_peminjaman_bu BEFORE UPDATE ON peminjaman FOR EACH ROW
BEGIN
  IF NEW.status <> OLD.status AND COALESCE(@alur_sah, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Status peminjaman hanya dapat diubah lewat prosedur resmi.';
  END IF;
  IF NEW.status <> OLD.status AND EXISTS (
    SELECT 1 FROM periode_transaksi pt
     WHERE pt.tahun = YEAR(OLD.tanggal_pinjam) AND pt.bulan = MONTH(OLD.tanggal_pinjam)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Periode transaksi dokumen ini sudah ditutup.';
  END IF;
END$$

CREATE TRIGGER trg_aset_bu BEFORE UPDATE ON aset FOR EACH ROW
BEGIN
  IF OLD.dihapus_pada IS NULL AND NEW.dihapus_pada IS NOT NULL AND OLD.status <> 'tersedia' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset yang sedang dipinjam atau dirawat tidak dapat dihapus.';
  END IF;
END$$

CREATE TRIGGER trg_perawatan_bi BEFORE INSERT ON perawatan FOR EACH ROW
BEGIN
  DECLARE v_dihapus DATETIME;
  DECLARE v_status VARCHAR(20);
  SELECT dihapus_pada, status INTO v_dihapus, v_status FROM aset WHERE id_aset = NEW.id_aset;
  IF v_dihapus IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset sudah dihapus dan tidak dapat dijadwalkan perawatan.';
  END IF;
  IF NEW.status = 'berjalan' AND v_status = 'dipinjam' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset sedang dipinjam sehingga perawatan belum dapat dimulai.';
  END IF;
END$$

CREATE TRIGGER trg_perawatan_bu BEFORE UPDATE ON perawatan FOR EACH ROW
BEGIN
  DECLARE v_status_aset VARCHAR(20);
  IF OLD.status = 'selesai' AND NEW.status <> 'selesai' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Perawatan yang sudah selesai tidak dapat dibuka kembali.';
  END IF;
  IF NEW.status = 'berjalan' AND OLD.status <> 'berjalan' THEN
    SELECT status INTO v_status_aset FROM aset WHERE id_aset = NEW.id_aset;
    IF v_status_aset = 'dipinjam' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Aset sedang dipinjam sehingga perawatan belum dapat dimulai.';
    END IF;
  END IF;
END$$

-- Pohon: induk tidak boleh diganti menjadi turunannya sendiri.
CREATE TRIGGER trg_lokasi_bu BEFORE UPDATE ON lokasi FOR EACH ROW
BEGIN
  DECLARE v_cek INT UNSIGNED;
  DECLARE v_langkah INT DEFAULT 0;
  SET v_cek = NEW.id_induk;
  WHILE v_cek IS NOT NULL AND v_langkah < 100 DO
    IF v_cek = NEW.id_lokasi THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Induk lokasi tidak boleh berupa lokasi itu sendiri atau turunannya.';
    END IF;
    SET v_cek = (SELECT id_induk FROM lokasi WHERE id_lokasi = v_cek);
    SET v_langkah = v_langkah + 1;
  END WHILE;
END$$

CREATE TRIGGER trg_kategori_bu BEFORE UPDATE ON kategori_aset FOR EACH ROW
BEGIN
  DECLARE v_cek INT UNSIGNED;
  DECLARE v_langkah INT DEFAULT 0;
  SET v_cek = NEW.id_induk;
  WHILE v_cek IS NOT NULL AND v_langkah < 100 DO
    IF v_cek = NEW.id_kategori THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Induk kategori tidak boleh berupa kategori itu sendiri atau turunannya.';
    END IF;
    SET v_cek = (SELECT id_induk FROM kategori_aset WHERE id_kategori = v_cek);
    SET v_langkah = v_langkah + 1;
  END WHILE;
END$$

-- Log audit tidak dapat diubah atau dihapus.
CREATE TRIGGER trg_audit_bu BEFORE UPDATE ON log_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Log audit tidak dapat diubah.';
END$$

CREATE TRIGGER trg_audit_bd BEFORE DELETE ON log_audit FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Log audit tidak dapat dihapus.';
END$$

-- ----- Trigger audit (dibangkitkan oleh tools/gen_sql.py) -----
CREATE TRIGGER trg_aset_ai AFTER INSERT ON aset FOR EACH ROW
BEGIN
  CALL sp_catat_audit('aset', NEW.id_aset, 'INSERT', NULL, JSON_OBJECT('kode_aset', NEW.kode_aset, 'nama_aset', NEW.nama_aset, 'id_kategori', NEW.id_kategori, 'id_lokasi', NEW.id_lokasi, 'nilai_perolehan', NEW.nilai_perolehan, 'tanggal_perolehan', NEW.tanggal_perolehan, 'kondisi', NEW.kondisi, 'status', NEW.status, 'dihapus_pada', NEW.dihapus_pada));

END$$

CREATE TRIGGER trg_aset_au AFTER UPDATE ON aset FOR EACH ROW
BEGIN
  CALL sp_catat_audit('aset', NEW.id_aset, 'UPDATE', JSON_OBJECT('kode_aset', OLD.kode_aset, 'nama_aset', OLD.nama_aset, 'id_kategori', OLD.id_kategori, 'id_lokasi', OLD.id_lokasi, 'nilai_perolehan', OLD.nilai_perolehan, 'tanggal_perolehan', OLD.tanggal_perolehan, 'kondisi', OLD.kondisi, 'status', OLD.status, 'dihapus_pada', OLD.dihapus_pada), JSON_OBJECT('kode_aset', NEW.kode_aset, 'nama_aset', NEW.nama_aset, 'id_kategori', NEW.id_kategori, 'id_lokasi', NEW.id_lokasi, 'nilai_perolehan', NEW.nilai_perolehan, 'tanggal_perolehan', NEW.tanggal_perolehan, 'kondisi', NEW.kondisi, 'status', NEW.status, 'dihapus_pada', NEW.dihapus_pada));
  IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.kondisi <=> NEW.kondisi) THEN
    INSERT INTO mutasi_aset (id_aset, status_lama, status_baru, kondisi_lama, kondisi_baru, id_pengguna)
    VALUES (NEW.id_aset, OLD.status, NEW.status, OLD.kondisi, NEW.kondisi, @aktor_id);
  END IF;
END$$

CREATE TRIGGER trg_aset_ad AFTER DELETE ON aset FOR EACH ROW
BEGIN
  CALL sp_catat_audit('aset', OLD.id_aset, 'DELETE', JSON_OBJECT('kode_aset', OLD.kode_aset, 'nama_aset', OLD.nama_aset, 'id_kategori', OLD.id_kategori, 'id_lokasi', OLD.id_lokasi, 'nilai_perolehan', OLD.nilai_perolehan, 'tanggal_perolehan', OLD.tanggal_perolehan, 'kondisi', OLD.kondisi, 'status', OLD.status, 'dihapus_pada', OLD.dihapus_pada), NULL);

END$$

CREATE TRIGGER trg_peminjaman_ai AFTER INSERT ON peminjaman FOR EACH ROW
BEGIN
  CALL sp_catat_audit('peminjaman', NEW.id_peminjaman, 'INSERT', NULL, JSON_OBJECT('nomor_dokumen', NEW.nomor_dokumen, 'id_peminjam', NEW.id_peminjam, 'tanggal_pinjam', NEW.tanggal_pinjam, 'tanggal_rencana_kembali', NEW.tanggal_rencana_kembali, 'tanggal_kembali_aktual', NEW.tanggal_kembali_aktual, 'keperluan', NEW.keperluan, 'total_nilai', NEW.total_nilai, 'tingkat_dibutuhkan', NEW.tingkat_dibutuhkan, 'status', NEW.status));

END$$

CREATE TRIGGER trg_peminjaman_au AFTER UPDATE ON peminjaman FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
  CALL sp_catat_audit('peminjaman', NEW.id_peminjaman, 'UPDATE', JSON_OBJECT('nomor_dokumen', OLD.nomor_dokumen, 'id_peminjam', OLD.id_peminjam, 'tanggal_pinjam', OLD.tanggal_pinjam, 'tanggal_rencana_kembali', OLD.tanggal_rencana_kembali, 'tanggal_kembali_aktual', OLD.tanggal_kembali_aktual, 'keperluan', OLD.keperluan, 'total_nilai', OLD.total_nilai, 'tingkat_dibutuhkan', OLD.tingkat_dibutuhkan, 'status', OLD.status), JSON_OBJECT('nomor_dokumen', NEW.nomor_dokumen, 'id_peminjam', NEW.id_peminjam, 'tanggal_pinjam', NEW.tanggal_pinjam, 'tanggal_rencana_kembali', NEW.tanggal_rencana_kembali, 'tanggal_kembali_aktual', NEW.tanggal_kembali_aktual, 'keperluan', NEW.keperluan, 'total_nilai', NEW.total_nilai, 'tingkat_dibutuhkan', NEW.tingkat_dibutuhkan, 'status', NEW.status));
  END IF;

END$$

CREATE TRIGGER trg_peminjaman_ad AFTER DELETE ON peminjaman FOR EACH ROW
BEGIN
  CALL sp_catat_audit('peminjaman', OLD.id_peminjaman, 'DELETE', JSON_OBJECT('nomor_dokumen', OLD.nomor_dokumen, 'id_peminjam', OLD.id_peminjam, 'tanggal_pinjam', OLD.tanggal_pinjam, 'tanggal_rencana_kembali', OLD.tanggal_rencana_kembali, 'tanggal_kembali_aktual', OLD.tanggal_kembali_aktual, 'keperluan', OLD.keperluan, 'total_nilai', OLD.total_nilai, 'tingkat_dibutuhkan', OLD.tingkat_dibutuhkan, 'status', OLD.status), NULL);

END$$

CREATE TRIGGER trg_persetujuan_ai AFTER INSERT ON persetujuan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('persetujuan', NEW.id_persetujuan, 'INSERT', NULL, JSON_OBJECT('jenis_dokumen', NEW.jenis_dokumen, 'id_dokumen', NEW.id_dokumen, 'tingkat', NEW.tingkat, 'id_penyetuju', NEW.id_penyetuju, 'keputusan', NEW.keputusan, 'catatan', NEW.catatan, 'waktu', NEW.waktu));

END$$

CREATE TRIGGER trg_persetujuan_au AFTER UPDATE ON persetujuan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('persetujuan', NEW.id_persetujuan, 'UPDATE', JSON_OBJECT('jenis_dokumen', OLD.jenis_dokumen, 'id_dokumen', OLD.id_dokumen, 'tingkat', OLD.tingkat, 'id_penyetuju', OLD.id_penyetuju, 'keputusan', OLD.keputusan, 'catatan', OLD.catatan, 'waktu', OLD.waktu), JSON_OBJECT('jenis_dokumen', NEW.jenis_dokumen, 'id_dokumen', NEW.id_dokumen, 'tingkat', NEW.tingkat, 'id_penyetuju', NEW.id_penyetuju, 'keputusan', NEW.keputusan, 'catatan', NEW.catatan, 'waktu', NEW.waktu));

END$$

CREATE TRIGGER trg_persetujuan_ad AFTER DELETE ON persetujuan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('persetujuan', OLD.id_persetujuan, 'DELETE', JSON_OBJECT('jenis_dokumen', OLD.jenis_dokumen, 'id_dokumen', OLD.id_dokumen, 'tingkat', OLD.tingkat, 'id_penyetuju', OLD.id_penyetuju, 'keputusan', OLD.keputusan, 'catatan', OLD.catatan, 'waktu', OLD.waktu), NULL);

END$$

CREATE TRIGGER trg_lisensi_ai AFTER INSERT ON lisensi_perangkat_lunak FOR EACH ROW
BEGIN
  CALL sp_catat_audit('lisensi_perangkat_lunak', NEW.id_lisensi, 'INSERT', NULL, JSON_OBJECT('nama_perangkat_lunak', NEW.nama_perangkat_lunak, 'jumlah_pengguna', NEW.jumlah_pengguna, 'tanggal_berakhir', NEW.tanggal_berakhir, 'id_aset', NEW.id_aset));

END$$

CREATE TRIGGER trg_lisensi_au AFTER UPDATE ON lisensi_perangkat_lunak FOR EACH ROW
BEGIN
  CALL sp_catat_audit('lisensi_perangkat_lunak', NEW.id_lisensi, 'UPDATE', JSON_OBJECT('nama_perangkat_lunak', OLD.nama_perangkat_lunak, 'jumlah_pengguna', OLD.jumlah_pengguna, 'tanggal_berakhir', OLD.tanggal_berakhir, 'id_aset', OLD.id_aset), JSON_OBJECT('nama_perangkat_lunak', NEW.nama_perangkat_lunak, 'jumlah_pengguna', NEW.jumlah_pengguna, 'tanggal_berakhir', NEW.tanggal_berakhir, 'id_aset', NEW.id_aset));

END$$

CREATE TRIGGER trg_lisensi_ad AFTER DELETE ON lisensi_perangkat_lunak FOR EACH ROW
BEGIN
  CALL sp_catat_audit('lisensi_perangkat_lunak', OLD.id_lisensi, 'DELETE', JSON_OBJECT('nama_perangkat_lunak', OLD.nama_perangkat_lunak, 'jumlah_pengguna', OLD.jumlah_pengguna, 'tanggal_berakhir', OLD.tanggal_berakhir, 'id_aset', OLD.id_aset), NULL);

END$$

CREATE TRIGGER trg_pengguna_ai AFTER INSERT ON pengguna FOR EACH ROW
BEGIN
  CALL sp_catat_audit('pengguna', NEW.id_pengguna, 'INSERT', NULL, JSON_OBJECT('nama', NEW.nama, 'nama_pengguna', NEW.nama_pengguna, 'email', NEW.email, 'status', NEW.status, 'alasan_status', NEW.alasan_status));

END$$

CREATE TRIGGER trg_pengguna_au AFTER UPDATE ON pengguna FOR EACH ROW
BEGIN
  IF NOT (OLD.nama <=> NEW.nama AND OLD.nama_pengguna <=> NEW.nama_pengguna AND OLD.email <=> NEW.email AND OLD.status <=> NEW.status AND OLD.alasan_status <=> NEW.alasan_status) THEN
  CALL sp_catat_audit('pengguna', NEW.id_pengguna, 'UPDATE', JSON_OBJECT('nama', OLD.nama, 'nama_pengguna', OLD.nama_pengguna, 'email', OLD.email, 'status', OLD.status, 'alasan_status', OLD.alasan_status), JSON_OBJECT('nama', NEW.nama, 'nama_pengguna', NEW.nama_pengguna, 'email', NEW.email, 'status', NEW.status, 'alasan_status', NEW.alasan_status));
  END IF;

END$$

CREATE TRIGGER trg_pengguna_ad AFTER DELETE ON pengguna FOR EACH ROW
BEGIN
  CALL sp_catat_audit('pengguna', OLD.id_pengguna, 'DELETE', JSON_OBJECT('nama', OLD.nama, 'nama_pengguna', OLD.nama_pengguna, 'email', OLD.email, 'status', OLD.status, 'alasan_status', OLD.alasan_status), NULL);

END$$

CREATE TRIGGER trg_pengguna_peran_ai AFTER INSERT ON pengguna_peran FOR EACH ROW
BEGIN
  CALL sp_catat_audit('pengguna_peran', NEW.id_pengguna, 'INSERT', NULL, JSON_OBJECT('id_pengguna', NEW.id_pengguna, 'id_peran', NEW.id_peran));

END$$

CREATE TRIGGER trg_pengguna_peran_au AFTER UPDATE ON pengguna_peran FOR EACH ROW
BEGIN
  CALL sp_catat_audit('pengguna_peran', NEW.id_pengguna, 'UPDATE', JSON_OBJECT('id_pengguna', OLD.id_pengguna, 'id_peran', OLD.id_peran), JSON_OBJECT('id_pengguna', NEW.id_pengguna, 'id_peran', NEW.id_peran));

END$$

CREATE TRIGGER trg_pengguna_peran_ad AFTER DELETE ON pengguna_peran FOR EACH ROW
BEGIN
  CALL sp_catat_audit('pengguna_peran', OLD.id_pengguna, 'DELETE', JSON_OBJECT('id_pengguna', OLD.id_pengguna, 'id_peran', OLD.id_peran), NULL);

END$$

CREATE TRIGGER trg_perawatan_ai AFTER INSERT ON perawatan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('perawatan', NEW.id_perawatan, 'INSERT', NULL, JSON_OBJECT('id_aset', NEW.id_aset, 'jenis', NEW.jenis, 'tanggal_jadwal', NEW.tanggal_jadwal, 'tanggal_selesai', NEW.tanggal_selesai, 'biaya', NEW.biaya, 'id_teknisi', NEW.id_teknisi, 'status', NEW.status, 'interval_hari', NEW.interval_hari, 'catatan', NEW.catatan));
  IF NEW.status = 'berjalan' THEN
    UPDATE aset SET status = 'perawatan' WHERE id_aset = NEW.id_aset;
  END IF;
END$$

CREATE TRIGGER trg_perawatan_au AFTER UPDATE ON perawatan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('perawatan', NEW.id_perawatan, 'UPDATE', JSON_OBJECT('id_aset', OLD.id_aset, 'jenis', OLD.jenis, 'tanggal_jadwal', OLD.tanggal_jadwal, 'tanggal_selesai', OLD.tanggal_selesai, 'biaya', OLD.biaya, 'id_teknisi', OLD.id_teknisi, 'status', OLD.status, 'interval_hari', OLD.interval_hari, 'catatan', OLD.catatan), JSON_OBJECT('id_aset', NEW.id_aset, 'jenis', NEW.jenis, 'tanggal_jadwal', NEW.tanggal_jadwal, 'tanggal_selesai', NEW.tanggal_selesai, 'biaya', NEW.biaya, 'id_teknisi', NEW.id_teknisi, 'status', NEW.status, 'interval_hari', NEW.interval_hari, 'catatan', NEW.catatan));
  IF NEW.status = 'berjalan' AND OLD.status <> 'berjalan' THEN
    UPDATE aset SET status = 'perawatan' WHERE id_aset = NEW.id_aset;
  ELSEIF NEW.status = 'selesai' AND OLD.status <> 'selesai' THEN
    IF NOT EXISTS (SELECT 1 FROM perawatan WHERE id_aset = NEW.id_aset AND status = 'berjalan' AND id_perawatan <> NEW.id_perawatan) THEN
      UPDATE aset SET status = 'tersedia', kondisi = 'baik' WHERE id_aset = NEW.id_aset AND status = 'perawatan';
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_perawatan_ad AFTER DELETE ON perawatan FOR EACH ROW
BEGIN
  CALL sp_catat_audit('perawatan', OLD.id_perawatan, 'DELETE', JSON_OBJECT('id_aset', OLD.id_aset, 'jenis', OLD.jenis, 'tanggal_jadwal', OLD.tanggal_jadwal, 'tanggal_selesai', OLD.tanggal_selesai, 'biaya', OLD.biaya, 'id_teknisi', OLD.id_teknisi, 'status', OLD.status, 'interval_hari', OLD.interval_hari, 'catatan', OLD.catatan), NULL);

END$$

DELIMITER ;

-- View lisensi dibuat setelah fungsi tersedia
CREATE VIEW v_lisensi_status AS
SELECT l.id_lisensi, l.nama_perangkat_lunak, l.kunci_lisensi, l.jumlah_pengguna, l.tanggal_berakhir,
       l.id_aset, a.kode_aset, a.nama_aset,
       fn_status_lisensi(l.tanggal_berakhir) AS status_lisensi,
       DATEDIFF(l.tanggal_berakhir, CURDATE()) AS sisa_hari
FROM lisensi_perangkat_lunak l
LEFT JOIN aset a ON a.id_aset = l.id_aset;

-- ---------------------------------------------------------------------
-- 4. AKUN BASIS DATA APLIKASI
-- ---------------------------------------------------------------------
DROP USER IF EXISTS 'app_aset'@'localhost';
CREATE USER 'app_aset'@'localhost' IDENTIFIED BY '36g7cpDNnjsg1Tjo-hCeq';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.pengguna TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.peran TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.izin TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.peran_izin TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.pengguna_peran TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.lokasi TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.kategori_aset TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.aset TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.lisensi_perangkat_lunak TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.peminjaman TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.rincian_peminjaman TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.persetujuan TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.perawatan TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.riwayat_login TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.sesi TO 'app_aset'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_aset_lab.token_sekali_pakai TO 'app_aset'@'localhost';
GRANT SELECT ON db_aset_lab.log_audit TO 'app_aset'@'localhost';
GRANT SELECT ON db_aset_lab.v_aset_lengkap TO 'app_aset'@'localhost';
GRANT SELECT ON db_aset_lab.v_peminjaman_lengkap TO 'app_aset'@'localhost';
GRANT SELECT ON db_aset_lab.v_lisensi_status TO 'app_aset'@'localhost';
-- EXECUTE dibutuhkan agar aplikasi dapat memanggil prosedur dan fungsi (tidak memberi hak tulis langsung).
GRANT EXECUTE ON db_aset_lab.* TO 'app_aset'@'localhost';
FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------
-- 5. DATA CONTOH
-- ---------------------------------------------------------------------
INSERT INTO peran (id_peran, kode_peran, nama_peran, keterangan) VALUES
 (1, 'admin_sistem',  'Admin sistem',        'Mengelola pengguna, persetujuan tingkat 2, laporan, dan audit'),
 (2, 'kepala_lab',    'Kepala laboratorium', 'Persetujuan tingkat 1, aset, lisensi, perawatan'),
 (3, 'teknisi_lab',   'Teknisi lab',         'Mengelola aset, lisensi, serah terima, dan perawatan'),
 (4, 'peminjam',      'Peminjam',            'Dosen atau mahasiswa yang mengajukan peminjaman');

INSERT INTO izin (id_izin, kode_izin, keterangan) VALUES
 (1,  'lihat_dashboard',   'Melihat dashboard'),
 (2,  'kelola_pengguna',   'Mengelola akun dan peran'),
 (3,  'kelola_lokasi',     'Mengelola lokasi dan kategori'),
 (4,  'kelola_aset',       'Mengelola data aset'),
 (5,  'kelola_lisensi',    'Mengelola lisensi perangkat lunak'),
 (6,  'ajukan_peminjaman', 'Mengajukan peminjaman aset'),
 (7,  'setujui_tingkat1',  'Memutuskan persetujuan tingkat 1'),
 (8,  'setujui_tingkat2',  'Memutuskan persetujuan tingkat 2'),
 (9,  'proses_peminjaman', 'Menyerahkan aset dan mencatat pengembalian'),
 (10, 'kelola_perawatan',  'Mengelola perawatan aset'),
 (11, 'lihat_laporan',     'Melihat laporan'),
 (12, 'lihat_audit',       'Melihat log audit');

INSERT INTO peran_izin (id_peran, id_izin) VALUES
 (1,1),(1,2),(1,3),(1,8),(1,11),(1,12),
 (2,1),(2,3),(2,4),(2,5),(2,7),(2,10),(2,11),
 (3,1),(3,4),(3,5),(3,9),(3,10),
 (4,1),(4,6);

INSERT INTO pengguna (id_pengguna, nama, nama_pengguna, email, kata_sandi_hash, status) VALUES
 (1, 'Admin Sistem Polinela',       'admin',      'admin@polinela.test',      '$2y$10$arzd/kMDrRUXPa26f303PuaisozQaygyXWXH96/GR.a9CvXysrRAO', 'aktif'),
 (2, 'Dr. Kepala Laboratorium',     'kepala.lab', 'kepala.lab@polinela.test', '$2y$10$O6PDAOc2PMJpQLABq.sh8eAHaQ9fsjJIUq7of4VKK7gRzQA6F6OIi', 'aktif'),
 (3, 'Teknisi Laboratorium',        'teknisi',    'teknisi@polinela.test',    '$2y$10$CDIRT9CZCUq0Gcv9H09aSe5wG4m.goLVQjn1fIlS.1a/e7mTQnL8W', 'aktif'),
 (4, 'Dosen Pengampu Praktikum',    'dosen',      'dosen@polinela.test',      '$2y$10$kF8E2pkd/ADr5PLRwgY4g.wGwuUTiSC6kz2JSV/LShNgSVETx7wy2', 'aktif'),
 (5, 'Mahasiswa Peserta Praktikum', 'mahasiswa',  'mahasiswa@polinela.test',  '$2y$10$Vp3wnMKTErmOsFK/EwieLOPrR2QI6AFt9NmXumEX0TwnZ7rGFL2fq', 'aktif');

INSERT INTO pengguna_peran (id_pengguna, id_peran) VALUES (1,1),(2,2),(3,3),(4,4),(5,4);

INSERT INTO lokasi (id_lokasi, nama_lokasi, id_induk) VALUES
 (1, 'Lab Software 1', NULL),
 (2, 'Ruang Praktik',  1),
 (3, 'Ruang Server',   1),
 (4, 'Gudang',         1),
 (5, 'Meja Dosen',        2),
 (6, 'Barisan Meja 1',    2),
 (7, 'Rak Server A',      3),
 (8, 'Lemari Gudang 1',   4);

INSERT INTO kategori_aset (id_kategori, nama_kategori, id_induk) VALUES
 (1, 'Perangkat Keras', NULL),
 (2, 'Komputer',   1),
 (3, 'Jaringan',   1),
 (4, 'Periferal',  1),
 (5, 'Perangkat Presentasi', NULL),
 (6, 'Proyektor',  5),
 (7, 'Furnitur',   NULL);

INSERT INTO aset (id_aset, kode_aset, nama_aset, id_kategori, id_lokasi, nilai_perolehan, tanggal_perolehan, kondisi, status, dihapus_pada) VALUES
 (1,  'AST-001', 'PC Praktik 01 (Core i5, 16 GB)',      2, 6, 8500000.00,  '2023-08-15', 'baik',         'tersedia',  NULL),
 (2,  'AST-002', 'PC Praktik 02 (Core i5, 16 GB)',      2, 6, 8500000.00,  '2023-08-15', 'baik',         'tersedia',  NULL),
 (3,  'AST-003', 'PC Praktik 03 (Core i5, 16 GB)',      2, 6, 8500000.00,  '2023-08-15', 'baik',         'tersedia',  NULL),
 (4,  'AST-004', 'PC Praktik 04 (Core i5, 16 GB)',      2, 6, 8500000.00,  '2023-08-15', 'rusak_ringan', 'tersedia',  NULL),
 (5,  'AST-005', 'Server Rack Dell PowerEdge R450',     2, 7, 45000000.00, '2022-03-10', 'baik',         'tersedia',  NULL),
 (6,  'AST-006', 'Switch Cisco 24 Port Gigabit',        3, 7, 6500000.00,  '2022-03-10', 'baik',         'tersedia',  NULL),
 (7,  'AST-007', 'Access Point TP-Link Omada',          3, 2, 1200000.00,  '2024-01-20', 'baik',         'tersedia',  NULL),
 (8,  'AST-008', 'Proyektor Epson EB-X06',              6, 5, 6800000.00,  '2022-11-05', 'baik',         'dipinjam',  NULL),
 (9,  'AST-009', 'Proyektor BenQ MX550',                6, 4, 7200000.00,  '2021-09-12', 'rusak_ringan', 'tersedia',  NULL),
 (10, 'AST-010', 'Printer Canon LBP6030',               4, 5, 2400000.00,  '2023-02-14', 'baik',         'tersedia',  NULL),
 (11, 'AST-011', 'Monitor LED 24 inci',                 4, 6, 1800000.00,  '2023-08-15', 'baik',         'tersedia',  NULL),
 (12, 'AST-012', 'Meja Praktik Komputer',               7, 6, 1500000.00,  '2020-06-01', 'baik',         'tersedia',  NULL),
 (13, 'AST-013', 'Kursi Ergonomis',                     7, 6, 900000.00,   '2020-06-01', 'baik',         'tersedia',  NULL),
 (14, 'AST-014', 'UPS APC 1500 VA',                     1, 7, 3200000.00,  '2021-04-18', 'rusak_berat',  'perawatan', NULL),
 (15, 'AST-015', 'Printer Epson L120 (afkir)',          4, 8, 1700000.00,  '2019-05-22', 'rusak_berat',  'tersedia',  NOW());

INSERT INTO lisensi_perangkat_lunak (id_lisensi, nama_perangkat_lunak, kunci_lisensi, jumlah_pengguna, tanggal_berakhir, id_aset) VALUES
 (1, 'Microsoft Office 2021 Volume',   'OFC21-7QK2M-XT94P-LB6HD-30291', 40, DATE_ADD(CURDATE(), INTERVAL 400 DAY), 1),
 (2, 'Visual Studio Professional',     'VSP22-4HN8R-WD27C-QY5ZA-77814', 20, DATE_ADD(CURDATE(), INTERVAL 20 DAY),  2),
 (3, 'Adobe Photoshop Education',      'ADB24-9TL3V-KE61J-MN8SB-10532', 10, DATE_ADD(CURDATE(), INTERVAL -30 DAY), NULL),
 (4, 'MATLAB Academic Campus',         'MTL23-2WB7G-PX40F-HC9RE-58617', 30, DATE_ADD(CURDATE(), INTERVAL 200 DAY), 3),
 (5, 'JetBrains All Products Pack',    'JTB25-6DS5Y-QA13N-ZU2LK-90426', 15, DATE_ADD(CURDATE(), INTERVAL 10 DAY),  NULL);

-- Peminjaman contoh (perpindahan status langsung diizinkan hanya untuk data awal ini)
SET @alur_sah = 1;

INSERT INTO peminjaman (id_peminjaman, nomor_dokumen, id_peminjam, tanggal_pinjam, tanggal_rencana_kembali, tanggal_kembali_aktual, keperluan, total_nilai, tingkat_dibutuhkan, status) VALUES
 (1, 'PJM-CONTOH-0001', 5, DATE_ADD(CURDATE(), INTERVAL -2 DAY),  DATE_ADD(CURDATE(), INTERVAL 3 DAY),   NULL,                               'Presentasi tugas akhir mata kuliah', 0, 1, 'dipinjam'),
 (2, 'PJM-CONTOH-0002', 4, DATE_ADD(CURDATE(), INTERVAL -20 DAY), DATE_ADD(CURDATE(), INTERVAL -15 DAY), DATE_ADD(CURDATE(), INTERVAL -14 DAY), 'Cetak modul dan monitor tambahan ujian', 0, 1, 'dikembalikan'),
 (3, 'PJM-CONTOH-0003', 4, DATE_ADD(CURDATE(), INTERVAL 10 DAY),  DATE_ADD(CURDATE(), INTERVAL 12 DAY),  NULL,                               'Praktikum jaringan kelas luar',       0, 1, 'menunggu_tingkat_2'),
 (4, 'PJM-CONTOH-0004', 5, DATE_ADD(CURDATE(), INTERVAL 4 DAY),   DATE_ADD(CURDATE(), INTERVAL 5 DAY),   NULL,                               'Pemasangan jaringan nirkabel kegiatan HIMA', 0, 1, 'diajukan');

INSERT INTO rincian_peminjaman (id_peminjaman, id_aset, kondisi_keluar, kondisi_kembali, tanggal_kembali) VALUES
 (1, 8,  'baik', NULL,   NULL),
 (2, 10, 'baik', 'baik', DATE_ADD(CURDATE(), INTERVAL -14 DAY)),
 (2, 11, 'baik', 'baik', DATE_ADD(CURDATE(), INTERVAL -14 DAY)),
 (3, 3,  'baik', NULL,   NULL),
 (3, 6,  'baik', NULL,   NULL),
 (4, 7,  'baik', NULL,   NULL);

SET @alur_sah = 0;

INSERT INTO persetujuan (jenis_dokumen, id_dokumen, tingkat, id_penyetuju, keputusan, catatan, waktu) VALUES
 ('peminjaman', 1, 1, 2, 'setuju', 'Disetujui untuk keperluan perkuliahan.', DATE_ADD(NOW(), INTERVAL -3 DAY)),
 ('peminjaman', 2, 1, 2, 'setuju', 'Silakan diambil di lab.',               DATE_ADD(NOW(), INTERVAL -21 DAY)),
 ('peminjaman', 3, 1, 2, 'setuju', 'Nilai di atas Rp10 juta, lanjut ke admin sistem.', DATE_ADD(NOW(), INTERVAL -1 DAY));

INSERT INTO perawatan (id_perawatan, id_aset, jenis, tanggal_jadwal, tanggal_selesai, biaya, id_teknisi, status, interval_hari, catatan) VALUES
 (1, 14, 'Perbaikan baterai dan inverter UPS',     DATE_ADD(CURDATE(), INTERVAL -2 DAY),  NULL,                                 NULL,      3, 'berjalan',  NULL, 'Menunggu suku cadang baterai.'),
 (2, 5,  'Pembersihan dan pembaruan firmware',     DATE_ADD(CURDATE(), INTERVAL -30 DAY), DATE_ADD(CURDATE(), INTERVAL -29 DAY), 450000.00, 3, 'selesai',   90,   'Selesai tanpa kendala.'),
 (3, 6,  'Pemeriksaan port dan pembaruan firmware', DATE_ADD(CURDATE(), INTERVAL 7 DAY),  NULL,                                 NULL,      3, 'terjadwal', 90,   'Perawatan berkala tiap 90 hari.');

-- ===== MIGRASI v2.0 (digabung otomatis dari tools/migrasi_v2.sql) =====

-- ===== tools/migrasi_v2.sql (digabung otomatis) =====
-- ============================================================================
-- MIGRASI v2.0 (PERBAIKAN) - aset-lab
-- Jalankan SETELAH database.sql (v1.0) sudah diimpor.
-- Aman diimpor berulang: kolom dicek dengan ADD COLUMN IF NOT EXISTS
-- (MariaDB 10.4+, sesuai XAMPP). Tidak menghapus data.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. VERSI SKEMA
CREATE TABLE IF NOT EXISTS schema_migrations (
  versi           VARCHAR(20)  NOT NULL PRIMARY KEY,
  deskripsi       VARCHAR(255) NOT NULL,
  diterapkan_pada TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (versi, deskripsi) VALUES
  ('1.0.0', 'Skema awal aset-lab'),
  ('2.0.0', 'Penambahan organisasi, hak sementara, lampiran, hash chain audit, notifikasi, API');

-- 2. ORGANISASI
CREATE TABLE IF NOT EXISTS organisasi (
  id_organisasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode          VARCHAR(30)  NOT NULL,
  nama          VARCHAR(150) NOT NULL,
  alamat        TEXT NULL,
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_organisasi),
  UNIQUE KEY uq_organisasi_kode (kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO organisasi (id_organisasi, kode, nama, alamat) VALUES
  (1, 'LAB-UTAMA', 'Laboratorium Terpadu Pusat', 'Gedung Utama Lt. 1'),
  (2, 'LAB-RPL',   'Laboratorium Rekayasa Perangkat Lunak', 'Gedung TI Lt. 2');

-- 3. KOLOM BARU PADA TABEL YANG SUDAH ADA
-- Nama kolom kunci di skema asli adalah id_peran, id_pengguna, id_peminjaman, id_log.
ALTER TABLE peran
  ADD COLUMN IF NOT EXISTS id_induk_peran INT UNSIGNED NULL;

ALTER TABLE pengguna
  ADD COLUMN IF NOT EXISTS id_organisasi INT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS bahasa VARCHAR(5) NOT NULL DEFAULT 'id',
  ADD COLUMN IF NOT EXISTS rahasia_2fa VARCHAR(64) NULL COMMENT 'Harus dienkripsi di aplikasi, jangan disimpan teks asli',
  ADD COLUMN IF NOT EXISTS dua_faktor_aktif TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE peminjaman
  ADD COLUMN IF NOT EXISTS kunci_idempotensi VARCHAR(100) NULL,
  ADD COLUMN IF NOT EXISTS id_organisasi INT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS diskon_persen DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS total_biaya DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  ADD COLUMN IF NOT EXISTS catatan_retur TEXT NULL,
  ADD COLUMN IF NOT EXISTS tanggal_retur DATETIME NULL;

-- Indeks unik dibuat terpisah agar tidak error saat diimpor ulang
-- (kolom NULL boleh berulang di indeks unik, sesuai perilaku MariaDB)
ALTER TABLE peminjaman
  ADD UNIQUE INDEX IF NOT EXISTS uq_peminjaman_idempotensi (kunci_idempotensi);

ALTER TABLE log_audit
  ADD COLUMN IF NOT EXISTS hash_sebelumnya CHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS hash_sekarang   CHAR(64) NULL;

-- 4. HAK AKSES SEMENTARA DAN TINJAUAN HAK AKSES
CREATE TABLE IF NOT EXISTS hak_akses_sementara (
  id_hak          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna     INT UNSIGNED NOT NULL,
  kode_izin       VARCHAR(40)  NOT NULL,
  alasan          VARCHAR(255) NOT NULL,
  berlaku_mulai   DATETIME NOT NULL,
  berlaku_sampai  DATETIME NOT NULL,
  diberikan_oleh  INT UNSIGNED NOT NULL,
  dibuat_pada     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_hak),
  KEY idx_hak_aktif (id_pengguna, berlaku_sampai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tinjauan_hak_akses (
  id_tinjauan  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna  INT UNSIGNED NOT NULL,
  id_peninjau  INT UNSIGNED NOT NULL,
  status       ENUM('disetujui','dicabut','perlu_revisi') NOT NULL,
  catatan      TEXT NULL,
  ditinjau_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_tinjauan),
  KEY idx_tinjauan_pengguna (id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. LAMPIRAN DOKUMEN
CREATE TABLE IF NOT EXISTS lampiran_dokumen (
  id_lampiran     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis_entitas   ENUM('aset','peminjaman','perawatan') NOT NULL,
  id_entitas      INT UNSIGNED NOT NULL,
  nama_asli       VARCHAR(255) NOT NULL,
  nama_simpan     VARCHAR(255) NOT NULL,
  mime_type       VARCHAR(100) NOT NULL,
  ukuran_byte     INT UNSIGNED NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  diunggah_oleh   INT UNSIGNED NOT NULL,
  diunggah_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_lampiran),
  KEY idx_lampiran_entitas (jenis_entitas, id_entitas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. PERINGATAN KEAMANAN
CREATE TABLE IF NOT EXISTS peringatan_keamanan (
  id_peringatan INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tingkat       ENUM('rendah','sedang','tinggi','kritis') NOT NULL,
  jenis         VARCHAR(100) NOT NULL,
  deskripsi     TEXT NOT NULL,
  id_pengguna   INT UNSIGNED NULL,
  alamat_jaringan VARCHAR(45) NULL,
  selesai       TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_peringatan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. NOTIFIKASI
CREATE TABLE IF NOT EXISTS notifikasi (
  id_notifikasi INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna   INT UNSIGNED NOT NULL,
  judul         VARCHAR(150) NOT NULL,
  pesan         TEXT NOT NULL,
  tautan        VARCHAR(255) NULL,
  dibaca        TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_pada   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  KEY idx_notifikasi_pengguna (id_pengguna, dibaca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. HASH CHAIN AUDIT
-- Trigger ini mengurutkan berdasarkan id_log (urutan penyisipan), bukan kolom hash.
-- Catatan: baris audit lama yang belum punya hash akan membuat rantai "mulai" dari nol
-- pada baris pertama yang berhash. Ini wajar; catat tanggal mulai rantai di laporan.
DROP TRIGGER IF EXISTS trg_audit_hash_chain;

DELIMITER $$
CREATE TRIGGER trg_audit_hash_chain
BEFORE INSERT ON log_audit
FOR EACH ROW
BEGIN
  DECLARE v_prev CHAR(64);
  SELECT hash_sekarang INTO v_prev
    FROM log_audit
   ORDER BY id_log DESC
   LIMIT 1;
  SET NEW.hash_sebelumnya = IFNULL(v_prev, REPEAT('0', 64));
  SET NEW.hash_sekarang = SHA2(
    CONCAT(NEW.hash_sebelumnya, '|', NEW.nama_tabel, '|', NEW.id_baris, '|',
           NEW.aksi, '|', IFNULL(NEW.nilai_baru, ''), '|', NOW(6)),
    256);
END$$
DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;

-- ===== tools/migrasi_v3.sql (digabung otomatis) =====
-- ============================================================================
-- MIGRASI v3.0 - verifikasi dua langkah (TOTP), batas percobaan per IP, foto aset
-- Dimuat otomatis oleh tools/gen_sql.py. Aman diimpor berulang.
-- ============================================================================
ALTER TABLE pengguna
  MODIFY COLUMN rahasia_2fa VARCHAR(255) NULL COMMENT "Rahasia TOTP terenkripsi AES-256-GCM",
  ADD COLUMN IF NOT EXISTS langkah_2fa_terakhir BIGINT NULL COMMENT "Mencegah kode yang sama dipakai dua kali";

CREATE TABLE IF NOT EXISTS batas_ip (
  alamat         VARCHAR(45) NOT NULL,
  gagal          INT UNSIGNED NOT NULL DEFAULT 0,
  jendela_mulai  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dikunci_sampai DATETIME NULL,
  PRIMARY KEY (alamat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE aset
  ADD COLUMN IF NOT EXISTS foto_aset VARCHAR(255) NULL COMMENT "Nama berkas foto di storage/foto_aset";

-- Hak akses akun aplikasi untuk tabel baru (wajib, jika tidak login gagal dengan galat 1142)
GRANT SELECT, INSERT, UPDATE ON db_aset_lab.batas_ip TO 'app_aset'@'localhost';

-- ===== tools/migrasi_v4.sql (digabung otomatis) =====
-- ============================================================================
-- MIGRASI v4.0 - peran bertingkat dengan pewarisan hak (fitur 17)
-- kepala_lab mewarisi izin teknisi_lab (kolom id_induk_peran sudah ada sejak v2).
-- Aman diimpor berulang.
-- ============================================================================
UPDATE peran
   SET id_induk_peran = (SELECT t.id_peran FROM (SELECT id_peran FROM peran WHERE kode_peran = 'teknisi_lab') AS t)
 WHERE kode_peran = 'kepala_lab';

-- ===== tools/migrasi_v5.sql (digabung otomatis) =====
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

-- ===== tools/migrasi_v6.sql (digabung otomatis) =====
-- v6: riwayat mutasi aset, lampiran transaksi, penutupan periode, dan kontrol pengajuan.
-- Dapat dijalankan setelah migrasi v5; aman dijalankan ulang pada MariaDB 10.4+.

CREATE TABLE IF NOT EXISTS idempotensi_pengajuan (
  kunci_hash CHAR(64) NOT NULL,
  id_peminjam INT UNSIGNED NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kunci_hash), KEY idx_idempotensi_peminjam (id_peminjam),
  CONSTRAINT fk_idempotensi_peminjam FOREIGN KEY (id_peminjam) REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mutasi_aset (
  id_mutasi BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_aset INT UNSIGNED NOT NULL,
  status_lama ENUM('tersedia','dipinjam','perawatan') NOT NULL,
  status_baru ENUM('tersedia','dipinjam','perawatan') NOT NULL,
  kondisi_lama ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
  kondisi_baru ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
  id_pengguna INT UNSIGNED NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mutasi), KEY idx_mutasi_aset_waktu (id_aset,waktu),
  CONSTRAINT fk_mutasi_aset FOREIGN KEY (id_aset) REFERENCES aset(id_aset),
  CONSTRAINT fk_mutasi_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS periode_transaksi (
  id_periode INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tahun SMALLINT UNSIGNED NOT NULL,
  bulan TINYINT UNSIGNED NOT NULL,
  ditutup_oleh INT UNSIGNED NOT NULL,
  ditutup_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  catatan VARCHAR(255) NULL,
  PRIMARY KEY (id_periode), UNIQUE KEY uq_periode_tahun_bulan (tahun,bulan),
  CONSTRAINT ck_periode_bulan CHECK (bulan BETWEEN 1 AND 12),
  CONSTRAINT fk_periode_pengguna FOREIGN KEY (ditutup_oleh) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
DROP TRIGGER IF EXISTS trg_aset_au$$
CREATE TRIGGER trg_aset_au AFTER UPDATE ON aset FOR EACH ROW
BEGIN
  CALL sp_catat_audit('aset', NEW.id_aset, 'UPDATE',
    JSON_OBJECT('kode_aset',OLD.kode_aset,'nama_aset',OLD.nama_aset,'id_kategori',OLD.id_kategori,'id_lokasi',OLD.id_lokasi,'nilai_perolehan',OLD.nilai_perolehan,'tanggal_perolehan',OLD.tanggal_perolehan,'kondisi',OLD.kondisi,'status',OLD.status,'dihapus_pada',OLD.dihapus_pada),
    JSON_OBJECT('kode_aset',NEW.kode_aset,'nama_aset',NEW.nama_aset,'id_kategori',NEW.id_kategori,'id_lokasi',NEW.id_lokasi,'nilai_perolehan',NEW.nilai_perolehan,'tanggal_perolehan',NEW.tanggal_perolehan,'kondisi',NEW.kondisi,'status',NEW.status,'dihapus_pada',NEW.dihapus_pada));
  IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.kondisi <=> NEW.kondisi) THEN
    INSERT INTO mutasi_aset (id_aset,status_lama,status_baru,kondisi_lama,kondisi_baru,id_pengguna)
    VALUES (NEW.id_aset,OLD.status,NEW.status,OLD.kondisi,NEW.kondisi,@aktor_id);
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_peminjaman_bu$$
CREATE TRIGGER trg_peminjaman_bu BEFORE UPDATE ON peminjaman FOR EACH ROW
BEGIN
  IF NEW.status <> OLD.status AND COALESCE(@alur_sah,0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Status peminjaman hanya dapat diubah lewat prosedur resmi.';
  END IF;
  IF NEW.status <> OLD.status AND EXISTS (
    SELECT 1 FROM periode_transaksi pt WHERE pt.tahun=YEAR(OLD.tanggal_pinjam) AND pt.bulan=MONTH(OLD.tanggal_pinjam)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Periode transaksi dokumen ini sudah ditutup.';
  END IF;
END$$
DELIMITER ;

GRANT SELECT ON db_aset_lab.mutasi_aset TO 'app_admin'@'localhost', 'app_kepala'@'localhost';
GRANT SELECT, INSERT ON db_aset_lab.periode_transaksi TO 'app_admin'@'localhost';
GRANT SELECT, INSERT ON db_aset_lab.lampiran_dokumen TO 'app_peminjam'@'localhost';
GRANT INSERT ON db_aset_lab.idempotensi_pengajuan TO 'app_peminjam'@'localhost';
GRANT SELECT ON db_aset_lab.lampiran_dokumen TO 'app_teknisi'@'localhost', 'app_kepala'@'localhost', 'app_admin'@'localhost';

INSERT IGNORE INTO schema_migrations (versi, deskripsi)
VALUES ('6.0.0', 'Riwayat mutasi aset, lampiran transaksi, penutupan periode, cetak bukti, dan perlindungan pengajuan ganda');

-- ===== tools/migrasi_v7.sql (digabung otomatis) =====
-- v7: penyimpanan filter laporan favorit per pengguna.
-- Jalankan setelah migrasi v6. Aman dijalankan ulang pada MariaDB 10.4+.
CREATE TABLE IF NOT EXISTS laporan_tersimpan (
  id_laporan INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pengguna INT UNSIGNED NOT NULL,
  nama_laporan VARCHAR(80) NOT NULL,
  filter_json TEXT NOT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_laporan),
  KEY idx_laporan_tersimpan_pengguna (id_pengguna, dibuat_pada),
  CONSTRAINT fk_laporan_tersimpan_pengguna FOREIGN KEY (id_pengguna)
    REFERENCES pengguna(id_pengguna) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ringkasan_laporan_bulanan (
  tahun SMALLINT UNSIGNED NOT NULL,
  bulan TINYINT UNSIGNED NOT NULL,
  jumlah_peminjaman INT UNSIGNED NOT NULL DEFAULT 0,
  jumlah_perawatan INT UNSIGNED NOT NULL DEFAULT 0,
  total_biaya_perawatan DECIMAL(15,2) NOT NULL DEFAULT 0,
  total_aset INT UNSIGNED NOT NULL DEFAULT 0,
  nilai_aset DECIMAL(15,2) NOT NULL DEFAULT 0,
  diperbarui_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tahun, bulan),
  CONSTRAINT ck_ringkasan_bulan CHECK (bulan BETWEEN 1 AND 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

GRANT SELECT, INSERT, DELETE ON db_aset_lab.laporan_tersimpan TO 'app_admin'@'localhost', 'app_kepala'@'localhost';
GRANT SELECT ON db_aset_lab.ringkasan_laporan_bulanan TO 'app_admin'@'localhost', 'app_kepala'@'localhost';
GRANT INSERT, UPDATE ON db_aset_lab.ringkasan_laporan_bulanan TO 'app_admin'@'localhost';
INSERT IGNORE INTO schema_migrations (versi, deskripsi)
VALUES ('7.0.0', 'Filter laporan, perbandingan periode, tabel silang, ringkasan terjadwal, dan laporan favorit');
