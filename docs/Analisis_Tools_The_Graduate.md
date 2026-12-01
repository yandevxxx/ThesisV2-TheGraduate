# Analisis Tools Pengembangan Portal The Graduate

| | |
|---|---|
| **Unit kompetensi** | J.620100.001.01 – Menganalisis Tools |
| **Skema** | Database Programmer (KKNI Level 6) |
| **Penyusun** | Zild Jian XTO (NPM 1402024054), Tim Attainable |
| **Peninjau** | Aditya Wijaya Putra |
| **Proyek** | Portal The Graduate (modul kelulusan yang terintegrasi dengan TheSIS), FTI Universitas YARSI |
| **Versi** | 1.0, Desember 2026 |

---

## 1. Tujuan

Dokumen ini menjelaskan **alat (tools) apa saja yang dipakai** untuk membangun portal The Graduate, **alternatif yang dipertimbangkan**, **kriteria pemilihannya**, dan **alasan keputusan akhirnya**. Dokumen ini juga mencatat kendala nyata yang ditemukan saat tools tersebut dipakai, beserta rekomendasinya.

## 2. Kebutuhan proyek yang menentukan pilihan tools

Pilihan tools diturunkan dari kebutuhan proyek berikut:

| No | Kebutuhan | Dampak ke pemilihan tools |
|---|---|---|
| N1 | The Graduate harus **menyatu dengan TheSIS** (sistem skripsi yang sudah berjalan): login, akun, role, dan data mahasiswa yang sama | Framework dan database harus sama dengan TheSIS agar tidak ada dua sistem terpisah |
| N2 | Harus bisa dipasang di **server kampus** | Tools harus berjalan di stack PHP + MySQL yang umum, tanpa layanan tambahan yang sulit dipasang |
| N3 | Login memakai **akun LDAP kampus** (`pdc.yarsi.ac.id`) | Bahasa/framework harus punya dukungan ekstensi LDAP |
| N4 | **Impor Excel** data mahasiswa terplot SK Yudisium dan **ekspor Excel** biodata wisuda | Perlu library baca/tulis `.xls`/`.xlsx` |
| N5 | **Membuat dokumen SKL** (Surat Keterangan Lulus) dalam PDF dan DOCX | Perlu library pembuat PDF dari HTML dan pengolahan template DOCX |
| N6 | Banyak peran pengguna (mahasiswa, tendik, fakultas, prodi, dosen, alumni) dengan hak akses berbeda | Framework harus punya filter/middleware dan routing yang jelas |
| N7 | Logika syarat berjenjang (SK Yudisium → Tracer Study → Biodata → SKL → Berkas → Ijazah) harus **teruji otomatis** | Perlu framework pengujian unit yang terintegrasi dengan framework web |
| N8 | Dikerjakan **4 anggota tim** secara paralel | Perlu version control dan papan kerja bersama |
| N9 | Tidak ada anggaran lisensi | Semua tools harus **gratis / open source** |

## 3. Kriteria penilaian

Setiap alternatif dinilai dengan skala **1 (kurang) – 3 (baik)** pada kriteria berikut:

| Kode | Kriteria | Berasal dari |
|---|---|---|
| K1 | Kompatibel dengan TheSIS dan server kampus | N1, N2 |
| K2 | Mendukung fitur yang dibutuhkan (LDAP, Excel, PDF, RBAC) | N3–N6 |
| K3 | Mendukung pengujian otomatis | N7 |
| K4 | Kemudahan dipelajari tim dan ketersediaan dokumentasi | N8 |
| K5 | Gratis / open source | N9 |
| K6 | Biaya perpindahan (semakin kecil usaha migrasi, semakin tinggi nilai) | N1 |

Penilaian bersifat kualitatif berdasarkan kondisi proyek, bukan hasil benchmark.

## 4. Analisis per kategori

### 4.1 Framework aplikasi web

Riwayat: prototipe awal sempat dibuat dengan **React + Golang**, kemudian dicoba di **Laravel**, dan akhirnya diintegrasikan ke **CodeIgniter 4**, framework yang sudah dipakai TheSIS.

| Kriteria | CodeIgniter 4 | Laravel | React + Golang |
|---|---|---|---|
| K1 Kompatibel TheSIS & server | **3** – TheSIS sudah CI4; cukup menambah namespace `TheGraduateWeb` | 1 – Harus jadi aplikasi terpisah atau menulis ulang TheSIS | 1 – Butuh runtime Go dan build frontend terpisah di server |
| K2 Fitur (LDAP, Excel, PDF, RBAC) | 3 – Library PHP tersedia; Filter CI4 untuk RBAC | 3 – Ekosistem paket sangat lengkap | 2 – Perlu library Go terpisah untuk tiap fitur |
| K3 Pengujian | 3 – `CIUnitTestCase` berbasis PHPUnit | 3 – PHPUnit/Pest bawaan | 2 – Pengujian terpisah untuk frontend dan backend |
| K4 Kemudahan bagi tim | 3 – Ringan, struktur MVC sederhana, sudah dikuasai dari TheSIS | 2 – Banyak konsep tambahan (Eloquent, service container) | 1 – Dua bahasa dan dua proyek |
| K5 Open source | 3 | 3 | 3 |
| K6 Biaya perpindahan | **3** – Tidak ada migrasi | 1 – Integrasi login/akun ulang | 1 – Tulis ulang total |
| **Total** | **18** | 13 | 10 |

**Keputusan: CodeIgniter 4 (versi 4.1.9).** Alasan utamanya adalah K1 dan K6: The Graduate memakai akun, role, sesi, dan data mahasiswa yang sama dengan TheSIS, sehingga satu basis kode menghindari sinkronisasi data dua arah. README proyek menjaga kode tetap kompatibel dengan PHP 7.3 agar aman untuk server kampus, sedangkan Laravel versi terbaru mensyaratkan PHP 8 ke atas.

### 4.2 Sistem basis data

| Kriteria | MySQL / MariaDB | PostgreSQL |
|---|---|---|
| K1 Kompatibel TheSIS & server | **3** – Database TheSIS (`thesis_v2`) sudah MySQL, driver `MySQLi` | 1 – Harus memigrasikan seluruh data dan query TheSIS |
| K2 Fitur | 3 – Relasi, transaksi InnoDB, indeks; cukup untuk kebutuhan | 3 – Fitur lebih kaya (JSONB, tipe data lanjutan) yang tidak dibutuhkan proyek |
| K3 Pengujian | 3 – Didukung Database Testing CI4 | 3 – Didukung |
| K4 Kemudahan bagi tim | 3 – Sudah dikuasai; ada phpMyAdmin/HeidiSQL | 2 – Perlu adaptasi sintaks dan tools |
| K5 Open source | 3 | 3 |
| K6 Biaya perpindahan | 3 | 1 |
| **Total** | **18** | 13 |

**Keputusan: MySQL/MariaDB** (lokal: MySQL 8.4.3 di Laragon). Seluruh perubahan struktur tabel The Graduate dilakukan lewat **migrasi CodeIgniter** (17 skrip migrasi), sehingga struktur database bisa diterapkan ulang secara berurutan di komputer anggota lain maupun di server.

### 4.3 Library pendukung fitur (lewat Composer)

| Kebutuhan | Dipilih | Alternatif | Alasan pemilihan |
|---|---|---|---|
| N4 Impor/ekspor Excel | **PhpSpreadsheet** `^1.23` | SimpleXLSX, Spout | Bisa membaca `.xls` **dan** `.xlsx` (file dari tendik bisa format lama), sekaligus menulis Excel dengan format sel, lebar kolom, dan gaya. Versi 1.x masih mendukung PHP 7.3. |
| N5 PDF SKL | **Dompdf** `^3.1` | FPDF, mPDF | Dompdf mengubah **HTML + CSS** menjadi PDF, sehingga template SKL cukup dibuat sebagai view HTML biasa. FPDF (juga terpasang) mengharuskan posisi teks diatur manual per koordinat. |
| N5 SKL format Word | **ZipArchive** bawaan PHP + template `.docx` | PHPWord | Template resmi cukup diisi placeholder `${NAMA}`, `${NPM}`, dll. dengan mengganti isi `word/document.xml`; tidak perlu dependensi tambahan. |
| N3 Login kampus | Ekstensi **`ldap`** PHP | – | Bawaan PHP, langsung terhubung ke server LDAP kampus. |

**Composer** (2.10.1) dipilih sebagai pengelola paket karena merupakan standar ekosistem PHP: versi library terkunci di `composer.lock`, sehingga semua anggota tim memasang versi yang sama dengan satu perintah `composer install`. Alternatifnya, mengunduh library secara manual, rawan versi berbeda antaranggota.

### 4.4 Library antarmuka (frontend)

| Kebutuhan | Dipilih | Alasan |
|---|---|---|
| Tata letak responsif dashboard | **Bootstrap 4.6** (template SB Admin 2) | Sama dengan tampilan TheSIS, sehingga konsisten bagi pengguna |
| Tabel dengan cari, urut, dan paginasi | **DataTables 1.12.1** | Fitur tabel lengkap tanpa menulis ulang logika di sisi klien |
| Notifikasi dan konfirmasi | **SweetAlert2** | Pesan sukses/gagal yang jelas untuk setiap aksi verifikasi |
| Validasi form di browser | **jQuery Validate** (+ lokalisasi `messages_id`) | Pesan validasi berbahasa Indonesia; validasi tetap diulang di server |
| Ikon | **Font Awesome Free** | Gratis, sudah dipakai di TheSIS |

Framework SPA seperti React tidak dipilih karena aplikasi dirender di server oleh CodeIgniter (K1, K4), sehingga cukup library ringan berbasis jQuery yang sudah ada di TheSIS.

### 4.5 Pengujian otomatis

| Kriteria | PHPUnit 9 | Pest | Uji manual saja |
|---|---|---|---|
| K1 Integrasi CI4 | **3** – CI4 menyediakan `CIUnitTestCase` di atas PHPUnit | 2 – Berjalan di atas PHPUnit, tetapi contoh/dokumentasi CI4 memakai PHPUnit | – |
| K3 Pengujian | 3 | 3 | 1 – Tidak bisa diulang otomatis setiap perubahan |
| K4 Kemudahan bagi tim | 3 – Dokumentasi luas | 2 – Sintaks baru | 3 |
| **Total (3 kriteria)** | **9** | 7 | – |

**Keputusan: PHPUnit 9.6.** Saat ini terdapat **31 file test (210 metode test)** di `tests/unit/`, termasuk pengujian alur mahasiswa, RBAC, validasi input, dan keamanan.

### 4.6 Version control dan kolaborasi

| Kebutuhan | Dipilih | Alternatif | Alasan |
|---|---|---|---|
| Version control | **Git** (2.55) + **GitHub** | GitLab, kirim file manual | Repositori TheSIS sudah di GitHub; mendukung branch per fitur (`sprint-2-Attainable`, `security-login-ldap-visora`) dan Pull Request untuk menggabungkan pekerjaan 4 anggota |
| Papan tugas sprint | **Trello** | Notion, Jira | Gratis, sederhana, cukup untuk kartu tugas dan bug per sprint |
| Desain antarmuka | **Figma** | Desain langsung di kode | Mockup bisa ditinjau tim dan klien sebelum diimplementasikan; diekspor ke HTML (`figma-export/`) |
| Editor kode | **Visual Studio Code** | PhpStorm | Gratis, ringan, terintegrasi terminal dan Git |

### 4.7 Lingkungan pengembangan lokal

| Kriteria | Laragon | XAMPP | Laravel Herd |
|---|---|---|---|
| Paket lengkap (PHP, MySQL, Composer, Git) | **3** – Termasuk Composer, Git, HeidiSQL | 2 – Tanpa Composer/Git | 2 – PHP & Composer; database terpisah |
| Ganti versi PHP | 3 – Banyak versi berdampingan | 1 – Satu versi per instalasi | 3 |
| Virtual host otomatis | 3 – `nama-proyek.test` | 1 – Manual | 3 |
| **Total** | **9** | 4 | 8 |

**Keputusan: Laragon** sebagai lingkungan utama (PHP 8.3, MySQL 8.4.3, Apache). **Herd** (PHP 8.4) juga terpasang dan dipakai sebagai PHP CLI di terminal.

## 5. Temuan dari penggunaan nyata

| No | Temuan | Dampak | Tindakan / rekomendasi |
|---|---|---|---|
| T1 | Ekstensi **`zip` nonaktif** di PHP CLI Laragon (`;extension=zip` di `php.ini`) | Test ekspor Excel biodata di `PendaftaranWisudaTest` gagal dengan `Class "ZipArchive" not found`, karena PhpSpreadsheet butuh `zip` untuk menulis `.xlsx` | Test dijalankan dengan PHP Herd yang sudah memiliki `zip` (20/20 lulus). Rekomendasi: aktifkan `extension=zip` di Laragon dan cantumkan `zip` di daftar ekstensi wajib README |
| T2 | Versi PHP berbeda antara pengembangan (8.3/8.4) dan target kompatibilitas (7.3) | Fitur sintaks PHP 8 bisa lolos di lokal tetapi gagal di server lama | Tetap menulis kode kompatibel PHP 7.3 sampai versi PHP server kampus dipastikan |
| T3 | CodeIgniter yang dipakai versi **4.1.9** (bukan versi terbaru) | Versi CI4 yang lebih baru menaikkan syarat minimum PHP | Pembaruan framework ditunda sampai versi PHP server kampus pasti; dicatat sebagai pekerjaan pembaruan perangkat lunak |
| T4 | `composer.json` memuat **FPDF** dan **Dompdf** sekaligus, tetapi tidak ditemukan pemakaian FPDF di folder `app/` | Dependensi yang tidak dipakai menambah ukuran instalasi dan permukaan pembaruan | Konfirmasi dengan tim TheSIS; jika memang tidak dipakai, hapus FPDF dari `composer.json` |

## 6. Kesimpulan

| Kategori | Tools terpilih | Alasan utama |
|---|---|---|
| Framework | CodeIgniter 4.1.9 | Satu basis kode dengan TheSIS, ringan, kompatibel server kampus |
| Database | MySQL/MariaDB + migrasi CI4 | Sama dengan database TheSIS; struktur terkelola lewat migrasi |
| Library fitur | PhpSpreadsheet, Dompdf, ZipArchive, ekstensi LDAP | Memenuhi kebutuhan Excel, SKL PDF/DOCX, dan login kampus |
| Paket | Composer | Versi library seragam di seluruh tim |
| Frontend | Bootstrap 4, DataTables, SweetAlert2, jQuery Validate | Konsisten dengan TheSIS, cukup untuk aplikasi render server |
| Pengujian | PHPUnit 9.6 | Terintegrasi dengan CI4; 210 metode test |
| Kolaborasi | Git + GitHub, Trello, Figma, VS Code | Kerja paralel 4 anggota dan peninjauan desain |
| Lingkungan lokal | Laragon (+ Herd untuk CLI) | Paket lengkap dan mudah berganti versi PHP |

Faktor yang paling menentukan adalah **integrasi dengan TheSIS (K1)** dan **biaya perpindahan (K6)**. Tools yang secara fitur setara atau lebih kaya (Laravel, PostgreSQL) tidak dipilih karena akan memisahkan The Graduate dari sistem yang sudah berjalan.

## Lampiran A – Versi tools terpasang

Dicek pada 1 Desember 2026:

| Tools | Versi |
|---|---|
| CodeIgniter 4 | 4.1.9 |
| PHP (Laragon) | 8.3.30 |
| PHP (Herd, CLI) | 8.4.24 |
| MySQL (Laragon) | 8.4.3 |
| Composer | 2.10.1 |
| PHPUnit | 9.6.39 |
| Git | 2.55.0 |
| PhpSpreadsheet | ^1.23 (composer.json) |
| Dompdf | ^3.1 (composer.json) |
| DataTables | 1.12.1 |
| Bootstrap | 4.6.0 |

## Lampiran B – Referensi file di repositori

- `composer.json` – daftar framework dan library
- `README.md` – kebutuhan sistem dan konfigurasi LDAP
- `app/Database/Migrations/` – migrasi struktur database
- `app/Views/The-Graduate-Web/dokumen/template_skl_pdf.php` – template SKL untuk Dompdf
- `public/assets/dokumen/template_skl_base.docx` – template SKL format Word
- `tests/unit/` – pengujian PHPUnit
