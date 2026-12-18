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
