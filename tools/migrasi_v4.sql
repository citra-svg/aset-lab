-- ============================================================================
-- MIGRASI v4.0 - peran bertingkat dengan pewarisan hak (fitur 17)
-- kepala_lab mewarisi izin teknisi_lab (kolom id_induk_peran sudah ada sejak v2).
-- Aman diimpor berulang.
-- ============================================================================
UPDATE peran
   SET id_induk_peran = (SELECT t.id_peran FROM (SELECT id_peran FROM peran WHERE kode_peran = 'teknisi_lab') AS t)
 WHERE kode_peran = 'kepala_lab';
