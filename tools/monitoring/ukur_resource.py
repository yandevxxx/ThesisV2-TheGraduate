"""Pemantauan resource portal The Graduate (unit J.620100.045.01).

Login sebagai tendik di instance development (Debug Toolbar aktif), membuka setiap
halaman target beberapa kali, lalu mencatat:
- waktu respons sisi klien dan ukuran respons,
- waktu eksekusi server, memori puncak PHP, jumlah dan durasi query (dari writable/debugbar/*.json),
- memori proses PHP (server) dan MySQL (dari tasklist).
Kredensial dibaca dari variabel environment MON_USER / MON_PW, tidak disimpan ke file.

Pemakaian (PowerShell), saat instance development berjalan di localhost:8080:
    $env:MON_USER = '<username tendik>'
    # Password diketik tanpa ditampilkan di layar:
    $env:MON_PW = [Runtime.InteropServices.Marshal]::PtrToStringAuto(
        [Runtime.InteropServices.Marshal]::SecureStringToBSTR((Read-Host 'Password' -AsSecureString)))
    $env:MON_DEBUGBAR = '<folder instance dev>/writable/debugbar'
    $env:MON_MYSQL = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe'
    python tools/monitoring/ukur_resource.py hasil.json
"""
import csv
import glob
import io
import json
import os
import re
import statistics
import subprocess
import sys
import time

import requests

BASE = os.environ.get("MON_BASE", "http://localhost:8080")
DEBUGBAR = os.environ.get("MON_DEBUGBAR", os.path.join("writable", "debugbar"))
MYSQL = os.environ.get("MON_MYSQL", "mysql")
OUT = sys.argv[1]
REPEAT = 5

EXPORT_FIELDS = "&".join(f"fields[]={f}" for f in [
    "npm", "nama", "nik", "tempat_lahir", "tanggal_lahir", "jenis_kelamin", "no_hp", "email", "alamat",
    "prodi", "total_sks", "ipk", "kode_semester", "tanggal_lulus", "judul_skripsi", "status_biodata", "status_berkas"])

TARGETS = [
    ("Halaman login (tanpa sesi)", "/auth/login", False),
    ("Dashboard admin tendik", "/graduate/admin_tendik", True),
    ("Verifikasi biodata wisuda", "/graduate/biodata_wisuda_verifikasi", True),
    ("Verifikasi berkas wisuda", "/graduate/berkas_wisuda_verifikasi", True),
    ("Kelola SK Yudisium", "/graduate/sk_yudisium", True),
    ("Pengajuan SKL mahasiswa", "/graduate/skl_mahasiswa", True),
    ("Pantau Tracer Study", "/graduate/tracer_studi_pantau", True),
    ("Ekspor Excel biodata (17 kolom)", "/graduate/biodata_wisuda_verifikasi/export?" + EXPORT_FIELDS, True),
    ("Unduh template SKL (PDF)", "/graduate/sklDownloadTemplate/31/pdf", True),
    ("Unduh template SKL (DOCX)", "/graduate/sklDownloadTemplate/31/docx", True),
]


def pid_listening(port):
    out = subprocess.run(["netstat", "-ano"], capture_output=True, text=True).stdout
    for line in out.splitlines():
        parts = line.split()
        if len(parts) >= 5 and parts[0].startswith("TCP") and parts[1].endswith(f":{port}") and parts[3] == "LISTENING":
            return int(parts[4])
    return None


def pid_by_name(name):
    out = subprocess.run(["tasklist", "/FI", f"IMAGENAME eq {name}", "/FO", "CSV", "/NH"], capture_output=True, text=True).stdout
    rows = [r for r in csv.reader(io.StringIO(out)) if len(r) >= 5]
    return int(rows[0][1]) if rows else None


def mem_mb(pid):
    out = subprocess.run(["tasklist", "/FI", f"PID eq {pid}", "/FO", "CSV", "/NH"], capture_output=True, text=True).stdout
    rows = [r for r in csv.reader(io.StringIO(out)) if len(r) >= 5]
    if not rows:
        return None
    return round(int(re.sub(r"[^\d]", "", rows[0][4])) / 1024, 1)


def newest_debugbar(after_ts):
    files = sorted(glob.glob(os.path.join(DEBUGBAR, "debugbar_*.json")), key=os.path.getmtime)
    for f in reversed(files):
        if os.path.getmtime(f) >= after_ts - 0.5:
            return json.load(open(f, encoding="utf-8"))
    return None


def ms(value):
    m = re.search(r"([\d.]+)", str(value))
    return float(m.group(1)) if m else 0.0


def mysql(sql):
    return subprocess.run([MYSQL, "-uroot", "-h127.0.0.1", "-N", "-B", "-e", sql], capture_output=True, text=True).stdout


def main():
    php_pid, mysql_pid = pid_listening(8080), pid_by_name("mysqld.exe")
    assert php_pid and mysql_pid, (php_pid, mysql_pid)
    mem_awal = {"php": mem_mb(php_pid), "mysql": mem_mb(mysql_pid)}

    mysql("TRUNCATE TABLE performance_schema.events_statements_summary_by_digest;")

    s = requests.Session()
    page = s.get(BASE + "/auth/login", timeout=30).text
    token = re.search(r'<input type="hidden" name="([^"]+)" value="([^"]+)"', page)
    data = {"username": os.environ["MON_USER"], "password": os.environ["MON_PW"], "use_local_password": "1"}
    if token:
        data[token.group(1)] = token.group(2)
    r = s.post(BASE + "/auth/signInAccount", data=data, timeout=60, allow_redirects=True)
    s.get(BASE + "/graduate/enter/graduate", timeout=30)
    cek = s.get(BASE + "/graduate/admin_tendik", timeout=30, allow_redirects=False)
    if cek.status_code != 200:
        print("LOGIN GAGAL", r.status_code, r.url, cek.status_code, cek.headers.get("Location"))
        sys.exit(1)

    hasil, peak, page_digests = [], {"php": mem_awal["php"], "mysql": mem_awal["mysql"]}, []
    for label, path, butuh_login in TARGETS:
        client = s if butuh_login else requests.Session()
        rows = []
        # Jumlah query nyata diambil dari MySQL per halaman, karena Debug Toolbar di proyek ini
        # mencatat setiap query dua kali (listener DBQuery terdaftar ganda).
        mysql("TRUNCATE TABLE performance_schema.events_statements_summary_by_digest;")
        for _ in range(REPEAT):
            t0 = time.time()
            resp = client.get(BASE + path, timeout=120)
            elapsed = (time.time() - t0) * 1000
            time.sleep(0.3)
            d = newest_debugbar(t0) or {}
            db = next((c for c in d.get("collectors", []) if c.get("title") == "Database"), {})
            queries = (db.get("display") or {}).get("queries", []) or []
            qdur = [ms(q.get("duration")) for q in queries]
            rows.append({
                "status": resp.status_code,
                "ctype": resp.headers.get("Content-Type", "").split(";")[0],
                "bytes": len(resp.content),
                "client_ms": elapsed,
                "server_ms": float(d.get("totalTime") or 0),
                "mem_mb": float(d.get("totalMemory") or 0),
                "n_query": len(queries),
                "query_ms": sum(qdur),
                "max_query_ms": max(qdur) if qdur else 0.0,
                "max_query_sql": (queries[qdur.index(max(qdur))].get("sql", "") if qdur else ""),
                "debugbar": bool(d),
            })
            for k, pid in (("php", php_pid), ("mysql", mysql_pid)):
                m = mem_mb(pid)
                if m and m > (peak[k] or 0):
                    peak[k] = m
        med = lambda key: round(statistics.median(x[key] for x in rows), 2)
        nyata = mysql("SELECT IFNULL(SUM(COUNT_STAR),0), IFNULL(SUM(SUM_TIMER_WAIT),0)/1e9 "
                      "FROM performance_schema.events_statements_summary_by_digest "
                      "WHERE SCHEMA_NAME='thesis_v2' AND DIGEST_TEXT NOT LIKE 'SET %'").split()
        hasil_page_query = round(int(float(nyata[0])) / REPEAT, 1)
        hasil_page_query_ms = round(float(nyata[1]) / REPEAT, 2)
        page_digests.extend(mysql(
            "SELECT SUM_TIMER_WAIT, COUNT_STAR, AVG_TIMER_WAIT, SUM_ROWS_EXAMINED, SUM_NO_INDEX_USED, "
            "LEFT(REPLACE(DIGEST_TEXT,'\\n',' '),160) FROM performance_schema.events_statements_summary_by_digest "
            "WHERE SCHEMA_NAME='thesis_v2'").strip().splitlines())
        hasil.append({
            "halaman": label, "path": path.split("?")[0], "status": rows[-1]["status"], "ctype": rows[-1]["ctype"],
            "kb": round(statistics.median(x["bytes"] for x in rows) / 1024, 1),
            "client_ms_median": med("client_ms"), "client_ms_max": round(max(x["client_ms"] for x in rows), 2),
            "server_ms_median": med("server_ms"), "mem_mb_median": med("mem_mb"),
            "n_query": hasil_page_query, "query_ms": hasil_page_query_ms,
            "n_query_toolbar": rows[-1]["n_query"], "query_ms_toolbar_median": med("query_ms"),
            "max_query_ms": round(max(x["max_query_ms"] for x in rows), 3),
            "max_query_sql": re.sub(r"<[^>]+>", "", max(rows, key=lambda x: x["max_query_ms"])["max_query_sql"])[:220],
            "debugbar_tercatat": all(x["debugbar"] for x in rows),
        })
        h = hasil[-1]
        print(f"{label:38} {h['status']} client {h['client_ms_median']:8.1f} ms | server {h['server_ms_median']:7.1f} ms | "
              f"mem {h['mem_mb_median']:5.2f} MB | query MySQL {h['n_query']:4} ({h['query_ms']:.2f} ms) | toolbar {h['n_query_toolbar']}")

    # Gabungkan digest dari semua halaman (performance_schema di-reset per halaman).
    agg = {}
    for line in page_digests:
        p = line.split("\t")
        if len(p) < 6:
            continue
        a = agg.setdefault(p[5], [0.0, 0, 0, 0])
        a[0] += float(p[0]); a[1] += int(p[1]); a[2] += int(p[3]); a[3] += int(p[4])
    top_rows = sorted(({"total_ms": round(v[0] / 1e9, 2), "jumlah": v[1], "avg_ms": round(v[0] / 1e9 / v[1], 3) if v[1] else 0,
                        "rows_examined": v[2], "tanpa_index": v[3], "sql": k} for k, v in agg.items()),
                      key=lambda x: x["total_ms"], reverse=True)[:8]

    mem_akhir = {"php": mem_mb(php_pid), "mysql": mem_mb(mysql_pid)}
    json.dump({"diukur": time.strftime("%Y-%m-%d %H:%M"), "repeat": REPEAT, "halaman": hasil,
               "proses": {"awal": mem_awal, "puncak": peak, "akhir": mem_akhir},
               "mysql_top": top_rows}, open(OUT, "w", encoding="utf-8"), ensure_ascii=False, indent=2)
    print("\nMemori proses (MB) awal/puncak/akhir:", mem_awal, peak, mem_akhir)
    print("\nTop query MySQL (total ms | jumlah | rata2 ms | rows examined | tanpa index | sql):")
    for t in top_rows:
        print(" ", t["total_ms"], "|", t["jumlah"], "|", t["avg_ms"], "|", t["rows_examined"], "|", t["tanpa_index"], "|", t["sql"][:110])


if __name__ == "__main__":
    main()
