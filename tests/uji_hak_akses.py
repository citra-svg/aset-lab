#!/usr/bin/env python3
"""
Uji hak akses aset-lab (fitur 20): positif dan negatif.

- Positif : pengguna yang punya izin halaman itu harus mendapat 200.
- Negatif : pengguna tanpa izin harus mendapat 403; yang belum masuk harus dialihkan ke login.
- Basis data: akun per peran hanya boleh melakukan yang diizinkan (cek langsung di MariaDB).

Izin yang "benar" dibaca dari basis data (termasuk pewarisan peran), jadi tes ikut berubah
bila hak diubah di tabel peran_izin.

Pemakaian (database baru hasil impor database.sql, server berjalan):
    python3 tests/uji_hak_akses.py http://127.0.0.1:8000 kredensial-baru.txt

Catatan: jalankan di database yang baru diimpor. Akun admin tidak boleh memakai 2FA saat tes.
"""
import http.cookiejar
import json
import os
import re
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BASE = sys.argv[1].rstrip("/") if len(sys.argv) > 1 else "http://127.0.0.1:8000"
KREDENSIAL = sys.argv[2] if len(sys.argv) > 2 else os.path.join(ROOT, "kredensial-baru.txt")

# Halaman dan izin yang dibutuhkan (sesuai butuh_izin() di tiap halaman).
# Daftar 'any': cukup salah satu izin.
HALAMAN = [
    ("dashboard.php", ["lihat_dashboard"]),
    ("ajukan.php", ["ajukan_peminjaman"]),
    ("aset.php", ["kelola_aset"]),
    ("aset_detail.php?id=1", ["kelola_aset"]),
    ("lokasi.php", ["kelola_lokasi"]),
    ("lisensi.php", ["kelola_lisensi"]),
    ("perawatan.php", ["kelola_perawatan"]),
    ("peminjaman.php", ["proses_peminjaman"]),
    ("persetujuan.php", ["setujui_tingkat1", "setujui_tingkat2"]),
    ("laporan.php", ["lihat_laporan"]),
    ("audit.php", ["lihat_audit"]),
    ("pengguna.php", ["kelola_pengguna"]),
    ("profil.php", []),  # cukup sudah masuk
]

# Pengguna uji: (nama_pengguna, peran utama untuk laporan)
PENGGUNA = [("admin", "admin_sistem"), ("kepala.lab", "kepala_lab"), ("teknisi", "teknisi_lab"),
            ("dosen", "peminjam"), ("mahasiswa", "peminjam")]

# Akun basis data per peran (dari config.php)
AKUN_DB = ["publik", "peminjam", "teknisi", "kepala", "admin"]

hasil = []


def catat(ok, nama, detail=""):
    hasil.append((ok, nama, detail))
    print(("[LULUS] " if ok else "[GAGAL] ") + nama + (("  -- " + detail) if detail and not ok else ""))


class TanpaAlihan(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def buka(jar):
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), TanpaAlihan)


def ambil(opener, path, metode="GET", data=None):
    req = urllib.request.Request(BASE + "/" + path, method=metode,
                                 data=urllib.parse.urlencode(data).encode() if data else None)
    try:
        r = opener.open(req, timeout=20)
        return r.status, r.headers.get("Location", ""), r.read().decode("utf-8", "ignore")
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location", ""), e.read().decode("utf-8", "ignore") if e.fp else ""


def csrf(html):
    m = re.search(r'name="_csrf" value="([^"]+)"', html)
    return m.group(1) if m else ""


def kredensial():
    teks = open(KREDENSIAL, encoding="utf-8").read()
    return {u: p for u, p in re.findall(r"^\s+(\S+)\s*: (\S+)\s*$", teks, re.M)}


def masuk(jar_nama, pengguna, sandi):
    jar = http.cookiejar.CookieJar()
    op = buka(jar)
    _, _, html = ambil(op, "login.php")
    _, loc, _ = ambil(op, "login.php", "POST", {"_csrf": csrf(html), "identitas": pengguna, "kata_sandi": sandi})
    return jar if "dashboard" in loc else None


def mysql_root(sql):
    r = subprocess.run(["mysql", "-uroot", "db_aset_lab", "-N", "-e", sql], capture_output=True, text=True)
    return r.stdout.strip().splitlines() if r.returncode == 0 else None


def izin_pengguna(nama):
    """Izin efektif pengguna dari basis data, termasuk pewarisan peran (fitur 17)."""
    sql = ("WITH RECURSIVE rantai AS (SELECT pp.id_peran FROM pengguna_peran pp "
           "JOIN pengguna u ON u.id_pengguna = pp.id_pengguna WHERE u.nama_pengguna = '%s' "
           "UNION SELECT r.id_induk_peran FROM peran r JOIN rantai ON r.id_peran = rantai.id_peran "
           "WHERE r.id_induk_peran IS NOT NULL) "
           "SELECT DISTINCT i.kode_izin FROM rantai JOIN peran_izin pz ON pz.id_peran = rantai.id_peran "
           "JOIN izin i ON i.id_izin = pz.id_izin ORDER BY i.kode_izin") % nama
    return set(mysql_root(sql) or [])


def akun_db_config():
    out = subprocess.run(["php", "-r", 'echo json_encode(require "config.php");'], cwd=ROOT,
                         capture_output=True, text=True)
    return json.loads(out.stdout)["akun_db"]


def uji_halaman():
    print("\n== A. AKSES HALAMAN (positif dan negatif)")
    kred = kredensial()
    # Belum masuk: semua halaman terlindungi harus dialihkan ke login
    op = buka(http.cookiejar.CookieJar())
    for path, _ in HALAMAN:
        code, loc, _ = ambil(op, path)
        catat(code in (302, 303) and "login" in loc, "belum masuk -> %s dialihkan ke login" % path,
              "dapat %s %s" % (code, loc))

    for nama, peran in PENGGUNA:
        pw = kred.get(nama)
        jar = masuk(nama, nama, pw) if pw else None
        if jar is None:
            catat(False, "masuk sebagai %s" % nama, "kata sandi tidak cocok / tidak bisa masuk")
            continue
        izin = izin_pengguna(nama)
        op = buka(jar)
        for path, perlu in HALAMAN:
            code, loc, _ = ambil(op, path)
            if not perlu:
                ok_harap = (code == 200)
                catat(ok_harap, "%s membuka %s (cukup masuk)" % (nama, path), "dapat %s" % code)
                continue
            boleh = bool(izin & set(perlu))
            if boleh:
                catat(code == 200, "%s membuka %s (berhak)" % (nama, path), "dapat %s" % code)
            else:
                catat(code == 403, "%s ditolak di %s (tidak berhak)" % (nama, path), "dapat %s" % code)


def uji_basis_data():
    print("\n== B. HAK DI TINGKAT BASIS DATA (akun per peran)")
    akun = akun_db_config()
    perintah = [
        # (akun, sql, harus_ditolak, keterangan)
        ("teknisi", "INSERT INTO lokasi (nama_lokasi) VALUES ('uji')", True, "teknisi menambah lokasi"),
        ("teknisi", "SELECT COUNT(*) FROM log_audit", True, "teknisi membaca log audit"),
        ("teknisi", "CALL sp_proses_persetujuan(999999,3,1,'setuju','')", True, "teknisi memutuskan persetujuan"),
        ("teknisi", "SELECT COUNT(*) FROM aset", False, "teknisi membaca aset"),
        ("peminjam", "UPDATE aset SET nama_aset=nama_aset WHERE id_aset=1", True, "peminjam mengubah aset"),
        ("peminjam", "SELECT COUNT(*) FROM peminjaman", False, "peminjam membaca peminjaman"),
        ("kepala", "SELECT COUNT(*) FROM log_audit", True, "kepala lab membaca log audit"),
        ("kepala", "SELECT COUNT(*) FROM aset", False, "kepala lab membaca aset"),
        ("admin", "INSERT INTO aset (kode_aset,nama_aset,id_kategori,id_lokasi,nilai_perolehan,tanggal_perolehan,kondisi,status) "
                  "VALUES ('UJI-X','uji',1,1,1,'2026-01-01','baik','tersedia')", True, "admin menambah aset"),
        ("admin", "SELECT COUNT(*) FROM log_audit", False, "admin membaca log audit"),
        ("publik", "SELECT COUNT(*) FROM aset", True, "publik (belum masuk) membaca aset"),
        ("publik", "SELECT COUNT(*) FROM pengguna", False, "publik membaca pengguna (untuk masuk)"),
    ]
    for peran, sql, harus_tolak, ket in perintah:
        r = subprocess.run(["mysql", "-h127.0.0.1", "-u" + akun[peran]["user"], "-p" + akun[peran]["sandi"],
                            "db_aset_lab", "-N", "-e", sql], capture_output=True, text=True)
        ditolak = r.returncode != 0 and "denied" in (r.stderr or "").lower()
        if harus_tolak:
            catat(ditolak, "DB: %s ditolak" % ket, (r.stderr or r.stdout).strip()[:120])
        else:
            catat(r.returncode == 0, "DB: %s diizinkan" % ket, (r.stderr or "").strip()[:120])


def main():
    uji_halaman()
    uji_basis_data()
    gagal = [h for h in hasil if not h[0]]
    print("\n== RINGKASAN: %d lulus, %d gagal dari %d uji" % (len(hasil) - len(gagal), len(gagal), len(hasil)))
    sys.exit(1 if gagal else 0)


if __name__ == "__main__":
    main()
