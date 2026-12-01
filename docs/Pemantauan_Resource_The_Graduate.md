# Laporan Pemantauan Resource Aplikasi Portal The Graduate

| | |
|---|---|
| **Unit kompetensi** | J.620100.045.01 – Melakukan Pemantauan Resource yang Digunakan Aplikasi |
| **Skema** | Database Programmer (KKNI Level 6) |
| **Penyusun** | Zild Jian XTO (NPM 1402024054), Tim Attainable |
| **Proyek** | Portal The Graduate (terintegrasi dengan TheSIS), CodeIgniter 4.1.9 |
| **Tanggal pengukuran** | 1 Desember 2026 |

---

## 1. Tujuan

Mengukur resource yang dipakai portal The Graduate saat menangani halaman-halaman utama tendik, yaitu **waktu respons**, **waktu eksekusi server**, **memori PHP**, **jumlah dan durasi query database**, serta **memori proses PHP dan MySQL**. Hasilnya dipakai untuk menemukan bagian yang paling boros resource dan menyusun rekomendasi perbaikan.

## 2. Lingkungan dan alat pemantauan

| Komponen | Keterangan |
|---|---|
| Instance yang diukur | **Development** `http://localhost:8080` (Debug Toolbar aktif, database `thesis_v2`) dan **staging** `http://localhost:8081` (tanpa Debug Toolbar, database `thesis_v2_staging`) |
| Server | `php spark serve` (PHP 8.4), MySQL 8.4.3 (Laragon), Windows 11 |
| Akun | Satu akun dengan role tendik, login memakai kata sandi lokal |
| Pengulangan | Setiap halaman dibuka **5 kali**; waktu dan memori dilaporkan sebagai **median**, jumlah query sebagai **rata-rata per request** |

| Alat | Data yang diambil |
|---|---|
| **CodeIgniter Debug Toolbar** (`writable/debugbar/*.json`) | Waktu eksekusi server dan memori puncak PHP per request |
| **MySQL `performance_schema`** (`events_statements_summary_by_digest`) | Jumlah dan waktu query **nyata** per halaman, query dengan total waktu terbesar, baris yang diperiksa, dan pemakaian index |
| **`tasklist`** (Windows) | Memori proses server PHP dan `mysqld` sebelum, selama, dan sesudah pengukuran |
| **Skrip pengukuran** `tools/monitoring/ukur_resource.py` dan `tools/monitoring/ukur_tanpa_toolbar.py` | Login, membuka halaman, mencatat waktu respons sisi klien, lalu menggabungkan semua data di atas |

Data mentah hasil pengukuran disimpan di `docs/monitoring/hasil_pengukuran_2026-12-01.json`.

## 3. Hasil per halaman (instance development)

| Halaman | Waktu respons (ms) | Waktu server (ms) | Memori PHP (MB) | Query per request | Waktu query (ms) | Ukuran (KB) |
|---|---|---|---|---|---|---|
| Halaman login (tanpa sesi) | 55.8 | 28.5 | 1.09 | 0 | 0.00 | 34.5 |
| Dashboard admin tendik | 112.5 | 68.0 | 1.30 | **15** | **9.22** | 50.2 |
| Verifikasi biodata wisuda | 108.8 | 53.4 | 1.28 | 3.6 | 1.13 | 102.8 |
| Verifikasi berkas wisuda | 84.6 | 45.9 | 1.22 | 4 | 1.51 | 59.7 |
| Kelola SK Yudisium | 109.8 | 44.3 | 1.24 | 6.6 | 4.66 | 75.2 |
| Pengajuan SKL mahasiswa | 91.3 | 43.5 | 1.28 | 6 | 2.09 | 78.6 |
| Pantau Tracer Study | 120.5 | 59.8 | 1.25 | 11 | 5.66 | 50.5 |
| Ekspor Excel biodata (17 kolom) | 92.9 | 55.3 | **19.98** | 2.6 | 1.31 | 7.2 |
| Unduh template SKL (PDF) | **145.7** | **97.6** | 5.07 | 3 | 0.78 | 38.3 |
| Unduh template SKL (DOCX) | 85.7 | – | – | 3.6 | 1.35 | 64.5 |

- Jumlah dan waktu query diambil dari MySQL, bukan dari Debug Toolbar (lihat temuan P7).
- Unduhan DOCX dikirim dengan `response->download()` sehingga tidak tercatat oleh Debug Toolbar; waktu server dan memori PHP-nya tidak tersedia.
- Angka pecahan pada jumlah query berarti tidak semua dari 5 request menjalankan query yang sama persis (misalnya ada query yang hanya berjalan pada request pertama).

## 4. Pembanding: development vs staging

| Halaman | Development (ms) | Staging (ms) |
|---|---|---|
| Halaman login | 55.8 | 49.8 |
| Dashboard admin tendik | 112.5 | 75.6 |
| Verifikasi biodata wisuda | 108.8 | 67.0 |
| Verifikasi berkas wisuda | 84.6 | 73.9 |
| Kelola SK Yudisium | 109.8 | 74.1 |
| Pengajuan SKL mahasiswa | 91.3 | 76.7 |
| Pantau Tracer Study | 120.5 | 65.9 |
| Ekspor Excel biodata | 92.9 | 83.4 |
| Unduh template SKL (PDF) | 145.7 | 121.8 |
| Unduh template SKL (DOCX) | 85.7 | 87.0 |

Untuk halaman HTML, staging **sekitar 10–45% lebih cepat** daripada development; selisih terbesar ada pada halaman dengan query terbanyak (dashboard dan Pantau Tracer Study). Untuk unduhan DOCX, yang tidak diproses Debug Toolbar, waktunya hampir sama. Selisih ini adalah beban Debug Toolbar, yang memang dimatikan di staging dan production (lihat unit J.620100.042.01).

## 5. Memori proses

| Pengukuran | Proses | Awal (MB) | Puncak (MB) | Akhir (MB) |
|---|---|---|---|---|
| Pertama (server PHP baru dijalankan) | Server PHP (`php -S`, port 8080) | 38.6 | 55.8 | 52.2 |
| Pertama | MySQL (`mysqld`) | 26.5 | 26.5 | 26.5 |
| Kedua (server sudah berjalan) | Server PHP | 52.1 | 56.2 | 52.3 |
| Kedua | MySQL | 26.5 | 26.5 | 23.8 |

Memori server PHP naik sekitar 17 MB pada pengukuran pertama setelah request ekspor Excel dan PDF, lalu bertahan di sekitar 52 MB; pada pengukuran kedua kenaikannya hanya sekitar 4 MB. Tidak terlihat kebocoran memori. MySQL stabil karena volume data masih kecil.

## 6. Query database dengan total waktu terbesar

Diambil dari `performance_schema` untuk seluruh halaman pada pengukuran kedua (database `thesis_v2`):

| Total (ms) | Eksekusi | Rata-rata (ms) | Baris diperiksa | Tanpa index | Query |
|---|---|---|---|---|---|
| 31.35 | 19 | 1.650 | 4066 | 0 | `SHOW TABLES FROM thesis_v2` |
| 20.79 | 15 | 1.386 | 735 | 0 | `SHOW FIELDS FROM mahasiswa_terplot_sk_yudisium` |
| 13.32 | 49 | 0.272 | 0 | 0 | `SET SESSION sql_mode = ...` |
| 9.21 | 30 | 0.307 | 60 | 0 | `SELECT * FROM semester_graduate ORDER BY kode DESC` |
| 8.39 | 35 | 0.240 | 35 | **35** | `SELECT * FROM semester_graduate WHERE status = ? LIMIT ?` |
| 6.48 | 5 | 1.295 | 365 | 0 | `SHOW FIELDS FROM pengajuan_skl` |
| 6.45 | 5 | 1.290 | 765 | 0 | `SHOW FIELDS FROM pendaftaran_wisuda` |
| 5.55 | 5 | 1.110 | 325 | 0 | `SHOW FIELDS FROM mahasiswa` |

## 7. Temuan

| No | Temuan | Bukti |
|---|---|---|
| P1 | **Pengecekan struktur database setiap request lebih mahal daripada query datanya sendiri.** `SHOW TABLES` dan `SHOW FIELDS` (dari `tableExists()`, `getFieldNames()`, `fieldExists()`) menempati 5 dari 8 query dengan total waktu terbesar, sekitar 71 ms dari seluruh pengukuran kedua. Dari 15 query dashboard admin tendik, 4 di antaranya adalah pengecekan struktur ini. | Bagian 3 dan 6; `Graduate.php` memuat 14 baris pemanggilan, `SkYudisiumController.php` 12 baris |
| P2 | **Semester aktif dicari berulang tanpa index.** `semester_graduate WHERE status = ?` dijalankan 35 kali dan seluruhnya tanpa index; pada dashboard query ini dan `ORDER BY kode` sama-sama muncul di setiap request. | Bagian 6, kolom "Tanpa index" |
| P3 | **Ekspor Excel memakai memori sekitar 15 kali halaman biasa** (19.98 MB dibanding sekitar 1.3 MB), padahal datanya baru 1 pendaftaran. PhpSpreadsheet menyimpan seluruh workbook di memori, sehingga pemakaian memori akan bertambah seiring jumlah baris. | Bagian 3 |
| P4 | **Unduh SKL PDF adalah request paling lambat** (97.6 ms di server, 145.7 ms waktu respons). Dompdf dikonfigurasi dengan `isRemoteEnabled = true`, padahal logo sudah disisipkan sebagai base64. | Bagian 3; `SklController::downloadTemplateSkl()` |
| P5 | **Debug Toolbar menambah waktu respons 10–45%** pada halaman HTML di development. | Bagian 4 |
| P6 | **Volume data masih kecil** (1 pendaftaran wisuda, 2 mahasiswa terplot, 1 pengajuan SKL), sehingga angka di atas menggambarkan beban minimum. | Kondisi database `thesis_v2` saat pengukuran |
| P7 | **Debug Toolbar mencatat setiap query dua kali.** Pada dashboard, toolbar menampilkan "30 total Queries, 15 of them unique", sedangkan MySQL mencatat 15 query yang masing-masing dijalankan 1 kali. Listener `DBQuery` (didaftarkan di `app/Config/Events.php` saat `pre_system`) terpasang dua kali, sehingga angka jumlah dan durasi query di toolbar menjadi dua kali lipat. | Perbandingan langsung toolbar vs `performance_schema` untuk satu request dashboard |

## 8. Rekomendasi

| No | Rekomendasi | Untuk temuan |
|---|---|---|
| 1 | Hapus pengecekan `tableExists()`/`getFieldNames()` pada alur normal, karena keberadaan tabel dan kolom sudah dijamin migrasi; jika tetap diperlukan, simpan hasilnya di cache. | P1 |
| 2 | Tambahkan index pada `semester_graduate.status` dan simpan daftar serta semester aktif di variabel per request agar tidak dicari ulang. | P2 |
| 3 | Uji ekspor Excel di staging dengan data dummy ratusan baris; jika memori mendekati `memory_limit`, gunakan cell caching PhpSpreadsheet atau ekspor CSV untuk data besar. | P3, P6 |
| 4 | Set `isRemoteEnabled = false` pada Dompdf bila tidak ada resource eksternal; selain mengurangi waktu, ini menutup celah pengambilan URL dari luar. | P4 |
| 5 | Pastikan `CI_DEBUG` mati di staging dan production (sudah diterapkan pada unit J.620100.042.01). | P5 |
| 6 | Telusuri penyebab listener `DBQuery` terdaftar ganda; sampai diperbaiki, gunakan `performance_schema` (seperti skrip `tools/monitoring/`) sebagai acuan jumlah query, bukan angka Debug Toolbar. | P7 |
| 7 | Ulangi pengukuran ini setelah rekomendasi 1–2 diterapkan dan setelah data bertambah, memakai skrip `tools/monitoring/` yang sama agar hasilnya bisa dibandingkan. | P1–P7 |

## 9. Cara mengulang pengukuran

1. Jalankan instance development (`php spark serve --port 8080` di folder instance dev) dan staging (`--port 8081`).
2. Atur variabel environment, lalu jalankan skrip. Gunakan `Read-Host -AsSecureString` atau ketik password tanpa ditampilkan agar password tidak terlihat di layar:

```
$env:MON_USER = '<username tendik>'
$env:MON_PW = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR((Read-Host 'Password' -AsSecureString)))
$env:MON_DEBUGBAR = '<folder instance dev>/writable/debugbar'
$env:MON_MYSQL = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe'
python tools/monitoring/ukur_resource.py hasil_dev.json
python tools/monitoring/ukur_tanpa_toolbar.py hasil_staging.json
Remove-Item Env:MON_PW
```

3. Bandingkan file JSON hasilnya dengan `docs/monitoring/hasil_pengukuran_2026-12-01.json`.
