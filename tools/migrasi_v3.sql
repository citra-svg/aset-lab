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
