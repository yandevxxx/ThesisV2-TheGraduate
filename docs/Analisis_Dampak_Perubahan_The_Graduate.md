# Analisis Dampak Perubahan terhadap Aplikasi Portal The Graduate

| | |
|---|---|
| **Unit kompetensi** | J.620100.043.01 – Menganalisis Dampak Perubahan terhadap Aplikasi |
| **Skema** | Database Programmer (KKNI Level 6) |
| **Penyusun** | Zild Jian XTO (NPM 1402024054), Tim Attainable |
| **Proyek** | Portal The Graduate (terintegrasi dengan TheSIS), CodeIgniter 4.1.9 |
| **Tanggal** | 1 Desember 2026 |

---

## 1. Tujuan dan metode

Dokumen ini menganalisis dampak sebuah perubahan **sebelum** perubahan diterapkan, lalu membuktikan hasil analisis dengan uji regresi dan pengukuran ulang. Langkah yang dipakai:

1. Menentukan perubahan dan alasannya.
2. Menelusuri semua komponen yang bergantung pada bagian yang diubah (kode, tabel, test, peran pengguna, environment).
3. Menilai risiko tiap dampak dan menetapkan cakupan perubahan.
4. Menjalankan seluruh test suite **sebelum** perubahan sebagai baseline.
5. Menerapkan perubahan beserta test regresi khusus.
6. Menjalankan ulang seluruh test suite **sesudah** perubahan dan membandingkan hasilnya per test.
7. Mengukur ulang dengan alat pemantauan resource (`tools/monitoring/`) untuk memastikan dampak yang diprediksi benar terjadi.

## 2. Perubahan yang dianalisis

Kedua perubahan berasal dari temuan laporan pemantauan resource (unit J.620100.045.01, `docs/Pemantauan_Resource_The_Graduate.md`).

| Kode | Perubahan | Alasan |
|---|---|---|
| **A** | Menambah index `idx_semester_graduate_status` pada kolom `semester_graduate.status` melalui migrasi baru | Query semester aktif (`WHERE status = ? LIMIT ?`) dijalankan 35 kali dalam satu sesi pengukuran dan seluruhnya **tanpa index** (temuan P2) |
| **B** | Menghapus pengecekan struktur database (`tableExists()`, `getFieldNames()`) dari `Graduate::admin_tendik()` dan `Graduate::belum_mendaftar()` | Pengecekan ini menjalankan `SHOW TABLES` / `SHOW FIELDS` di setiap request dan menjadi query termahal (temuan P1), padahal keberadaan tabel dan kolom sudah dijamin migrasi |

## 3. Penelusuran dependensi

| Pertanyaan | Hasil penelusuran |
|---|---|
| Apakah kolom yang selama ini dicek memang dijamin ada? | Ya. `kode_semester` ada di `mahasiswa_terplot_sk_yudisium` (migrasi `AddKodeSemesterToMahasiswaTerplot`), `pendaftaran_wisuda` (`CreatePendaftaranWisudaTable`), dan `pengajuan_skl` (`CreatePersyaratanSklTable`); dicek juga langsung di database `thesis_v2`. |
| Siapa yang memanggil `admin_tendik()` dan `belum_mendaftar()`? | Hanya route `graduate/admin_tendik` dan `graduate/belum_mendaftar` (role admin, tendik, staf, fakultas). **Tidak ada test** yang memanggil kedua method ini secara langsung. |
| Apakah ada fungsi lain di `Graduate.php` yang memakai pengecekan serupa? | Ada: `getRegisteredWisudaNpms()`. Fungsi ini memakai `tableExists('pendaftaran_wisuda')` dan, bila tabel tidak ada, **mengembalikan 6 NPM contoh (data palsu)**. |
| Apakah ada test yang bergantung pada `getRegisteredWisudaNpms()`? | Ya. `MahasiswaTerplotAccessTest::testGraduateRegisteredWisudaNpmsReturnsArray` mengharuskan hasilnya memuat NPM contoh `2021010001` dan `2021010006`. Test ini hanya lulus karena di lingkungan test (SQLite in-memory) tabel `pendaftaran_wisuda` tidak ada sehingga data palsu yang dikembalikan. |
| Database apa yang dipakai test? | Grup `tests` bawaan CodeIgniter: SQLite in-memory tanpa migrasi otomatis. Perilaku `tableExists()` di test berbeda dengan di MySQL development/staging/production. |
| Siapa yang memakai `semester_graduate.status`? | `SemesterGraduateModel::getActiveSemester()`, dipanggil oleh hampir semua controller The Graduate (dashboard, biodata, berkas, SKL, SK Yudisium, Tracer Study, semester). Index hanya mempercepat pembacaan; tidak mengubah hasil query. |
| Apakah ada migrasi lain yang tertunda di database? | Tidak. Sebelum `php spark migrate`, satu-satunya migrasi tertunda adalah migrasi index ini, sehingga tidak ada perubahan struktur lain yang ikut terpasang. |

## 4. Matriks dampak

| Komponen | Perubahan A (index) | Perubahan B (hapus pengecekan struktur) | Risiko | Mitigasi |
|---|---|---|---|---|
| Tabel `semester_graduate` | Index baru `idx_semester_graduate_status` | – | Rendah | Migrasi idempoten (cek index sebelum membuat/menghapus); `down()` tersedia |
| `app/Database/Migrations/2026-12-01-120000_AddStatusIndexToSemesterGraduate.php` | File baru | – | Rendah | Diuji `up` → `up` lagi → `down` pada database test |
| `SemesterGraduateModel::getActiveSemester()` dan semua pemanggilnya | Query memakai index; hasil sama | – | Rendah | `EXPLAIN` memastikan index dipakai |
| `Graduate::admin_tendik()` (dashboard tendik) | – | 5 blok `tableExists`/`getFieldNames` dihapus; filter `kode_semester` tetap diterapkan pada 8 query hitungan | Sedang: bila tabel/kolom hilang, hitungan menjadi 0 lewat `try/catch`, bukan disembunyikan diam-diam | Blok `try/catch` dipertahankan sehingga halaman tidak crash; test memastikan filter semester tetap ada |
| `Graduate::belum_mendaftar()` | – | Pengecekan kolom `kode_semester` dihapus; filter semester tetap diterapkan | Rendah | Kolom dijamin migrasi |
| `Graduate::getRegisteredWisudaNpms()` | – | **Tidak diubah** (di luar cakupan) | – | Lihat bagian 5 |
| View `admin_tendik/dashboard.php`, `admin_tendik/belum_mendaftar.php` | – | Tidak berubah; variabel yang dikirim ke view sama | Rendah | – |
| Peran pengguna | Tidak ada perubahan hak akses | Tidak ada perubahan hak akses | – | RBAC tidak disentuh |
| Database `thesis_v2` (development) dan `thesis_v2_staging` (staging) | Perlu `php spark migrate` | – | Rendah | Dijalankan di kedua instance dan diverifikasi |
| Server production | Perlu `php spark migrate` saat rilis | Ikut rilis kode | Rendah | Langkah rilis di bagian 9 |
| Test `MahasiswaTerplotAccessTest` | – | Akan gagal **jika** `getRegisteredWisudaNpms()` ikut diubah | Tinggi bila di dalam cakupan | Fungsi tersebut dikeluarkan dari cakupan |

## 5. Keputusan cakupan

- **Termasuk:** perubahan A seluruhnya; perubahan B pada `admin_tendik()` dan `belum_mendaftar()`.
- **Tidak termasuk:** `getRegisteredWisudaNpms()`. Menghapus pengecekan di fungsi ini akan mematahkan test yang bergantung pada data contoh, dan fallback data contoh itu sendiri adalah masalah terpisah (bila tabel tidak ada, dashboard menampilkan 6 NPM palsu sebagai "sudah mendaftar"). Perbaikannya perlu mengubah kode dan test sekaligus, sehingga dijadwalkan sebagai perubahan tersendiri (bagian 8).

Akibat keputusan ini, **dashboard tetap menjalankan satu `SHOW TABLES` dan satu `SHOW FIELDS FROM pendaftaran_wisuda`** yang berasal dari `getRegisteredWisudaNpms()`. Hal ini diprediksi sebelum perubahan dan terbukti pada pengukuran (bagian 7.4).

## 6. Implementasi

| File | Perubahan |
|---|---|
| `app/Controllers/TheGraduateWeb/Graduate.php` | Hapus pengecekan struktur di `admin_tendik()` dan `belum_mendaftar()`; diganti `$filterSemester` / `$semesterParam`. 36 baris ditambah, 63 baris dihapus. |
| `app/Database/Migrations/2026-12-01-120000_AddStatusIndexToSemesterGraduate.php` | Migrasi baru: tambah/hapus index, idempoten, mendukung MySQL dan SQLite. |
| `tests/unit/DashboardSchemaCheckRemovalTest.php` | 5 test regresi khusus perubahan ini. |

## 7. Verifikasi

### 7.1 Uji regresi seluruh test suite

| | Sebelum perubahan | Sesudah perubahan |
|---|---|---|
| Jumlah test | 221 | 226 (+5 test regresi baru) |
| Lulus | 219 | 224 |
| Gagal | 2 | 2 |
| **Test yang statusnya berubah** | – | **0** |

Dua test yang gagal adalah kegagalan lama yang sudah ada sebelum perubahan dan tidak terkait dengan perubahan ini (`ConfigurationAndSecretsTest::testGitignoreAndEnvExampleProtectSecrets` karena akhir baris CRLF pada `.env.example`, dan `LoginRateLimitTest::testSixthAttemptIsBlockedWith429AndLdapIsNotCalled`). Perbandingan dilakukan per test dari laporan JUnit kedua run.

### 7.2 Test regresi khusus

`php vendor/bin/phpunit --testdox tests/unit/DashboardSchemaCheckRemovalTest.php` → **OK (5 tests, 15 assertions)**

| Test | Yang dibuktikan |
|---|---|
| Method tidak lagi mengecek struktur database (dashboard admin tendik) | `admin_tendik()` tidak memanggil `tableExists`, `getFieldNames`, atau `fieldExists` |
| Method tidak lagi mengecek struktur database (mahasiswa belum mendaftar) | Sama untuk `belum_mendaftar()` |
| Filter semester tetap diterapkan pada semua hitungan dashboard | Penghapusan pengecekan tidak ikut menghapus filter `kode_semester` |
| Registered wisuda NPMs tidak diubah pada perubahan ini | Batas cakupan dijaga: `getRegisteredWisudaNpms()` tetap seperti semula |
| Migrasi menambah dan menghapus index status | `up()` membuat index, `up()` kedua tidak gagal, `down()` menghapus index |

### 7.3 Penerapan migrasi

`php spark migrate` dijalankan pada instance development (`thesis_v2`) dan staging (`thesis_v2_staging`); `migrate:status` sebelumnya memastikan hanya migrasi ini yang tertunda.

| | Sebelum | Sesudah |
|---|---|---|
| Index pada `semester_graduate` (`SHOW INDEX`) | hanya `PRIMARY` (`kode`) | `PRIMARY` dan `idx_semester_graduate_status` (`status`), di kedua database |
| Query semester aktif tanpa index (`performance_schema`, kolom `SUM_NO_INDEX_USED`) | 35 dari 35 eksekusi | 0 dari 35 eksekusi |
| `EXPLAIN SELECT * FROM semester_graduate WHERE status='AKTIF' LIMIT 1` | – | `type: ref`, `key: idx_semester_graduate_status` |

### 7.4 Pengukuran ulang dengan alat pemantauan

Diukur dengan `tools/monitoring/ukur_resource.py` (5 request per halaman, jumlah query dari MySQL `performance_schema`):

| Metrik | Sebelum | Sesudah | Sesuai prediksi? |
|---|---|---|---|
| Query per request dashboard admin tendik | 15 | **13** | Ya: `SHOW FIELDS` terplot dan `pengajuan_skl` hilang; `SHOW TABLES` dan `SHOW FIELDS pendaftaran_wisuda` tetap (dari `getRegisteredWisudaNpms()`) |
| Query semester aktif tanpa index (seluruh halaman) | 35 dari 35 | **0 dari 35** | Ya |
| Eksekusi `SHOW TABLES` (seluruh halaman) | 19 | 15 | Ya: sisa berasal dari controller lain dan `getRegisteredWisudaNpms()` |
| Eksekusi `SHOW FIELDS FROM mahasiswa_terplot_sk_yudisium` | 15 | 10 | Ya: sisa berasal dari `SkYudisiumController` |

Waktu respons per halaman pada data sekecil ini (1–2 baris per tabel) berubah naik-turun tanpa pola, termasuk pada halaman yang tidak disentuh perubahan (misalnya ekspor Excel). Karena itu **waktu respons tidak dipakai sebagai bukti**; bukti yang dipakai adalah jumlah query dan pemakaian index yang bisa diukur pasti.

## 8. Dampak residu dan tindak lanjut

| No | Hal | Rencana |
|---|---|---|
| 1 | `getRegisteredWisudaNpms()` masih mengembalikan 6 NPM palsu bila tabel `pendaftaran_wisuda` tidak ada | Ubah fallback menjadi array kosong dan perbarui `MahasiswaTerplotAccessTest` agar memakai data uji yang dibuat sendiri |
| 2 | `SkYudisiumController` dan beberapa model Tracer Study masih menjalankan pengecekan struktur setiap request | Terapkan pola yang sama setelah dianalisis per method |
| 3 | Semester aktif masih dicari berulang kali dalam satu request | Simpan hasil `getActiveSemester()` per request |

## 9. Langkah rilis dan rollback

**Rilis ke production:**
1. Deploy kode (`Graduate.php`, migrasi baru).
2. Jalankan `php spark migrate`.
3. Buka dashboard tendik dan halaman "Belum Mendaftar", pastikan angka sama dengan sebelum rilis.

**Rollback bila diperlukan:**
1. `php spark migrate:rollback` (menghapus index lewat `down()`).
2. Kembalikan `Graduate.php` dengan `git revert` commit perubahan ini.

## 10. Analisis dampak perubahan sebelumnya (retrospektif)

Tiga perubahan besar yang sudah diterapkan sebelumnya pada proyek, ditelusuri dari riwayat git:

| Perubahan | Commit | Komponen terdampak | Cara dampak dikendalikan |
|---|---|---|---|
| Memisahkan tabel semester The Graduate dari semester TheSIS | `5ab570b` | Tabel baru `semester_graduate`, `SemesterGraduateModel`, `SemesterController`, dashboard fakultas | Tabel terpisah sehingga modul skripsi TheSIS tidak tersentuh; `GraduateSemesterTest` ditambah |
| Mengganti role `wisudawan` menjadi `alumni` | `d99b5be` | Migrasi `RenameWisudawanRoleToAlumni`, `Rbac.php`, `Routes.php`, `PortalRouter`, `Auth`, command `AssignAlumniRole`, view `alumni/*`, `Graduate.php`, `SklController`; 35 file termasuk 15 file test | Nama role diganti lewat migrasi data, bukan manual; test RBAC dan portal router diperbarui |
| Mewajibkan pengajuan SKL disetujui sebelum mengirim berkas wisuda | `1bfc5d0` | `PendaftaranWisudaController::submitBerkas()`, `PengajuanSklModel`, view `mahasiswa/berkas_wisuda.php`, `biodata_wisuda.php`, sidebar mahasiswa | Gerbang hanya pada aksi kirim (unggah berkas tetap boleh dicicil); test alur mahasiswa ditambah di `TracerStudiMahasiswaFlowTest` dan `PendaftaranWisudaTest` |
