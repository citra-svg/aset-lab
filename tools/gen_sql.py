# Pembangkit database.sql (trigger audit dibangkitkan agar seragam dan bebas salah ketik)
# Jalankan dari folder proyek:  python3 tools/gen_sql.py
HASH = {
    "ADMIN": "$2y$10$arzd/kMDrRUXPa26f303PuaisozQaygyXWXH96/GR.a9CvXysrRAO",
    "KEPALA_LAB": "$2y$10$O6PDAOc2PMJpQLABq.sh8eAHaQ9fsjJIUq7of4VKK7gRzQA6F6OIi",
    "TEKNISI": "$2y$10$CDIRT9CZCUq0Gcv9H09aSe5wG4m.goLVQjn1fIlS.1a/e7mTQnL8W",
    "DOSEN": "$2y$10$kF8E2pkd/ADr5PLRwgY4g.wGwuUTiSC6kz2JSV/LShNgSVETx7wy2",
    "MAHASISWA": "$2y$10$Vp3wnMKTErmOsFK/EwieLOPrR2QI6AFt9NmXumEX0TwnZ7rGFL2fq",
}  # bcrypt per akun, lihat kredensial-baru.txt (sandi tidak disimpan di sini)

def jo(p, cols):
    return "JSON_OBJECT(" + ", ".join("'%s', %s.%s" % (c, p, c) for c in cols) + ")"

def audit(tabel, pk, cols, nama=None, kondisi_au=None, extra_ai="", extra_au="", extra_ad=""):
    nama = nama or tabel
    t = tabel
    out = []
    out.append("CREATE TRIGGER trg_%s_ai AFTER INSERT ON %s FOR EACH ROW\nBEGIN\n  CALL sp_catat_audit('%s', NEW.%s, 'INSERT', NULL, %s);\n%s\nEND$$" % (nama, t, t, pk, jo("NEW", cols), extra_ai))
    cond_open = "  IF %s THEN\n" % kondisi_au if kondisi_au else ""
    cond_close = "  END IF;\n" if kondisi_au else ""
    out.append("CREATE TRIGGER trg_%s_au AFTER UPDATE ON %s FOR EACH ROW\nBEGIN\n%s  CALL sp_catat_audit('%s', NEW.%s, 'UPDATE', %s, %s);\n%s%s\nEND$$" % (nama, t, cond_open, t, pk, jo("OLD", cols), jo("NEW", cols), cond_close, extra_au))
    out.append("CREATE TRIGGER trg_%s_ad AFTER DELETE ON %s FOR EACH ROW\nBEGIN\n  CALL sp_catat_audit('%s', OLD.%s, 'DELETE', %s, NULL);\n%s\nEND$$" % (nama, t, t, pk, jo("OLD", cols), extra_ad))
    return "\n\n".join(out)

aset_cols = ["kode_aset","nama_aset","id_kategori","id_lokasi","nilai_perolehan","tanggal_perolehan","kondisi","status","dihapus_pada"]
pinj_cols = ["nomor_dokumen","id_peminjam","tanggal_pinjam","tanggal_rencana_kembali","tanggal_kembali_aktual","keperluan","total_nilai","tingkat_dibutuhkan","status"]
setuju_cols = ["jenis_dokumen","id_dokumen","tingkat","id_penyetuju","keputusan","catatan","waktu"]
raw_cols = ["id_aset","jenis","tanggal_jadwal","tanggal_selesai","biaya","id_teknisi","status","interval_hari","catatan"]
lis_cols = ["nama_perangkat_lunak","jumlah_pengguna","tanggal_berakhir","id_aset"]
peng_cols = ["nama","nama_pengguna","email","status","alasan_status"]
pp_cols = ["id_pengguna","id_peran"]

peng_cond = "NOT (OLD.nama <=> NEW.nama AND OLD.nama_pengguna <=> NEW.nama_pengguna AND OLD.email <=> NEW.email AND OLD.status <=> NEW.status AND OLD.alasan_status <=> NEW.alasan_status)"

trg_audit = "\n\n".join([
    audit("aset", "id_aset", aset_cols, extra_au="""  IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.kondisi <=> NEW.kondisi) THEN
    INSERT INTO mutasi_aset (id_aset, status_lama, status_baru, kondisi_lama, kondisi_baru, id_pengguna)
    VALUES (NEW.id_aset, OLD.status, NEW.status, OLD.kondisi, NEW.kondisi, @aktor_id);
  END IF;"""),
    audit("peminjaman", "id_peminjaman", pinj_cols, kondisi_au="OLD.status <> NEW.status"),
    audit("persetujuan", "id_persetujuan", setuju_cols),
    audit("lisensi_perangkat_lunak", "id_lisensi", lis_cols, nama="lisensi"),
    audit("pengguna", "id_pengguna", peng_cols, kondisi_au=peng_cond),
    audit("pengguna_peran", "id_pengguna", pp_cols),
])

# perawatan: audit + sinkronisasi status aset
perawatan_audit = audit(
    "perawatan", "id_perawatan", raw_cols,
    extra_ai="  IF NEW.status = 'berjalan' THEN\n    UPDATE aset SET status = 'perawatan' WHERE id_aset = NEW.id_aset;\n  END IF;",
    extra_au="""  IF NEW.status = 'berjalan' AND OLD.status <> 'berjalan' THEN
    UPDATE aset SET status = 'perawatan' WHERE id_aset = NEW.id_aset;
  ELSEIF NEW.status = 'selesai' AND OLD.status <> 'selesai' THEN
    IF NOT EXISTS (SELECT 1 FROM perawatan WHERE id_aset = NEW.id_aset AND status = 'berjalan' AND id_perawatan <> NEW.id_perawatan) THEN
      UPDATE aset SET status = 'tersedia', kondisi = 'baik' WHERE id_aset = NEW.id_aset AND status = 'perawatan';
    END IF;
  END IF;""")

SQL = open("tools/skema.sql", encoding="utf-8").read()
for k, v in HASH.items():
    SQL = SQL.replace("{{HASH_%s}}" % k, v)
SQL = SQL.replace("{{TRIGGER_AUDIT}}", trg_audit).replace("{{TRIGGER_PERAWATAN}}", perawatan_audit)
SQL += "\n-- ===== MIGRASI v2.0 (digabung otomatis dari tools/migrasi_v2.sql) =====\n"
import glob
for berkas in sorted(glob.glob("tools/migrasi_v*.sql")):
    SQL += "\n-- ===== " + berkas + " (digabung otomatis) =====\n"
    SQL += open(berkas, encoding="utf-8").read()
open("database.sql", "w", encoding="utf-8").write(SQL)
print("database.sql ditulis:", len(SQL), "karakter")
