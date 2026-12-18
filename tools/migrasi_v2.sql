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
