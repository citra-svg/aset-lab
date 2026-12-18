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
