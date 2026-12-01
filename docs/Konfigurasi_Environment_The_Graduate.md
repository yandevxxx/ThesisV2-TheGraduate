# Konfigurasi Perangkat Lunak sesuai Environment (Development, Staging, Production)

| | |
|---|---|
| **Unit kompetensi** | J.620100.042.01 – Melaksanakan Konfigurasi Perangkat Lunak sesuai Environment (Development, Staging, Production) |
| **Skema** | Database Programmer (KKNI Level 6) |
| **Penyusun** | Zild Jian XTO (NPM 1402024054), Tim Attainable |
| **Proyek** | Portal The Graduate (terintegrasi dengan TheSIS), CodeIgniter 4.1.9 |
| **Versi** | 1.0, Desember 2026 |

---

## 1. Tujuan

Dokumen ini menjelaskan bagaimana portal The Graduate dikonfigurasi untuk tiga environment: **development** (komputer pengembang), **staging** (salinan terpisah untuk uji coba sebelum rilis), dan **production** (server kampus). Dokumen ini juga mencatat masalah konfigurasi yang ditemukan, perbaikannya, dan cara memverifikasi bahwa tiap environment berperilaku sesuai perannya.

## 2. Prinsip pembagian environment

| Environment | Peran | Prinsip |
|---|---|---|
| **Development** | Menulis dan men-debug kode | Error tampil selengkap mungkin, Debug Toolbar aktif, log paling rinci |
| **Staging** | Uji coba akhir sebelum rilis | **Perilaku sama dengan production**, tetapi berjalan di instance dan **database terpisah** sehingga uji coba tidak mengubah data asli |
| **Production** | Dipakai pengguna sebenarnya | Detail error tidak pernah tampil ke pengguna, Debug Toolbar mati, wajib HTTPS, log hanya error penting |

Di CodeIgniter 4, environment ditentukan oleh nilai `CI_ENVIRONMENT` di file `.env`. Nilai ini menentukan file boot yang dimuat dari `app/Config/Boot/<environment>.php`.

## 3. Temuan sebelum konfigurasi diperbaiki

| No | Temuan | Dampak |
|---|---|---|
| T1 | Hanya ada file boot `development.php`, `production.php`, dan `testing.php`; **`staging.php` belum ada** | Jika `CI_ENVIRONMENT = staging`, CodeIgniter langsung berhenti dengan **HTTP 503 "The application environment is not set correctly."** (`system/CodeIgniter.php`, method `bootstrapEnvironment()`), sehingga staging tidak bisa dijalankan sama sekali |
| T2 | `DBDebug` hanya mati di production (`ENVIRONMENT !== 'production'`) | Di staging, error database akan dilempar sebagai exception debug, berbeda dengan production; hasil uji di staging tidak mencerminkan production |
| T3 | Hanya ada satu template `.env.example` | Tidak ada acuan nilai mana yang harus berbeda per environment (URL, database, HTTPS, cookie, level log) |
| T4 | Mengganti environment lewat variabel sistem (`$env:CI_ENVIRONMENT = 'development'` lalu `php spark serve`) **tidak berpengaruh** | CodeIgniter 4.1.9 membaca `ENVIRONMENT` dari `$_SERVER['CI_ENVIRONMENT']`; server bawaan PHP tidak meneruskan variabel tersebut, sehingga nilai dari `.env` tetap dipakai. Kesimpulan: **setiap instance harus punya `.env` sendiri** |
| T5 | Di development, halaman login tampil **tanpa gaya (CSS berantakan)** walaupun semua file CSS terkirim dengan status 200 | Debug Toolbar menambahkan `nonce-...` ke header Content-Security-Policy. Menurut aturan CSP, jika ada `nonce`, browser **mengabaikan `'unsafe-inline'`**, sehingga `<style>` dan `<script>` inline di halaman diblokir. Staging dan production tidak terdampak karena Debug Toolbar mati |

## 4. Perubahan yang dilakukan

| File | Perubahan |
|---|---|
| `app/Config/Boot/staging.php` | **Baru.** Perilaku sama dengan production: `display_errors = 0` dan `CI_DEBUG = false` (Debug Toolbar tidak dimuat). Menyelesaikan T1. |
| `app/Config/Database.php` | `DBDebug` menjadi `(ENVIRONMENT !== 'production' && ENVIRONMENT !== 'staging')`. Menyelesaikan T2. |
| `docs/environment/development.env.example` | **Baru.** Template `.env` development, dengan `app.CSPEnabled = false` agar nonce Debug Toolbar tidak memblokir style/script inline. Menyelesaikan T5. |
| `docs/environment/staging.env.example` | **Baru.** Template `.env` staging. |
| `docs/environment/production.env.example` | **Baru.** Template `.env` production. Menyelesaikan T3. |
| `tests/unit/EnvironmentConfigTest.php` | **Baru.** 5 test otomatis untuk memverifikasi konfigurasi ketiga environment. |

Ketiga template diturunkan dari `.env.example` sehingga memuat semua kunci konfigurasi. Seluruh nilai rahasia (password database, `encryption.key`, kredensial LDAP dan email) **dibiarkan kosong** dan diisi langsung di server masing-masing.

## 5. Perbedaan konfigurasi antar environment

| Pengaturan | Development | Staging | Production |
|---|---|---|---|
| `CI_ENVIRONMENT` | `development` | `staging` | `production` |
| `app.baseURL` | `http://localhost:8080/` | `http://localhost:8081/` | `https://<domain server kampus>/` |
| `database.default.database` | `thesis_v2` | `thesis_v2_staging` | `thesis_v2` (server kampus) |
| `app.forceGlobalSecureRequests` (paksa HTTPS) | `false` | `false` | `true` |
| `cookie.secure` | `false` | `false` | `true` |
| `logger.threshold` | `9` (semua log) | `7` (sampai info) | `4` (hanya error) |
| `app.CSPEnabled` (CSP bawaan CodeIgniter) | `false` | `true` | `true` |
| Tampilkan detail error (`display_errors`) | Ya | Tidak | Tidak |
| Debug Toolbar (`CI_DEBUG`) | Aktif | Mati | Mati |
| `DBDebug` | Aktif | Mati | Mati |

Staging di komputer lokal tidak memakai HTTPS karena tidak ada sertifikat; pengaturan HTTPS dan cookie aman diuji pada server production.

Walaupun CSP bawaan CodeIgniter dimatikan di development, header Content-Security-Policy tetap dikirim oleh `App\Filters\SecurityHeadersFilter` (tanpa nonce), sehingga perlindungan dasar tetap ada di semua environment.

## 6. Langkah menyiapkan tiap environment

### 6.1 Instance terpisah dengan git worktree

Karena tiap instance harus punya `.env` sendiri (temuan T4), staging dan development dijalankan dari folder terpisah yang berasal dari repositori yang sama:

```
git worktree add --detach ../ThesisV2-staging HEAD
git worktree add --detach ../ThesisV2-dev HEAD
```

Folder `vendor/` di tiap instance ditautkan (junction) ke `vendor/` proyek utama agar tidak perlu `composer install` ulang:

```
New-Item -ItemType Junction -Path ..\ThesisV2-staging\vendor -Target .\vendor
```

### 6.2 Database staging terpisah

Database staging dibuat sebagai salinan database development sehingga data uji coba tidak mengubah data asli:

```
mysql -u root -e "CREATE DATABASE thesis_v2_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysqldump -u root --single-transaction --routines --triggers thesis_v2 | mysql -u root thesis_v2_staging
```

Hasil: `thesis_v2_staging` berisi **53 tabel** dan **29 riwayat migrasi**, sama dengan `thesis_v2`.

### 6.3 File `.env` per instance

1. Salin template yang sesuai menjadi `.env` di root instance, misalnya `docs/environment/staging.env.example` → `../ThesisV2-staging/.env`.
2. Isi nilai rahasia secara lokal.
3. `.env` sudah tercantum di `.gitignore`, sehingga tidak ikut ter-commit.

### 6.4 Menjalankan instance

| Instance | Folder | Perintah | Alamat |
|---|---|---|---|
| Development | `ThesisV2-dev` | `php spark serve --port 8080` | http://localhost:8080 |
| Staging | `ThesisV2-staging` | `php spark serve --port 8081` | http://localhost:8081 |
| Production | server kampus | Apache/Nginx dengan document root `public/` | `https://<domain server kampus>/` |

## 7. Verifikasi

### 7.1 Environment yang terbaca

| Folder | `php spark env` |
|---|---|
| `ThesisV2-dev` | `Your environment is currently set as development.` |
| `ThesisV2-staging` | `Your environment is currently set as staging.` |
| `Project-ThesisV.2` (proyek utama) | `Your environment is currently set as production.` |

### 7.2 Perilaku aplikasi

| Pemeriksaan | Development (8080) | Staging (8081) |
|---|---|---|
| Halaman login terbuka | Ya (HTTP 200) | Ya (HTTP 200) |
| Debug Toolbar di halaman | **Muncul** | **Tidak muncul** |
| `nonce` di header CSP | Tidak ada (setelah perbaikan T5) | Tidak ada |
| Header keamanan (`X-Frame-Options`, `X-Content-Type-Options`, `Content-Security-Policy`) | Ada | Ada |
| Halaman tidak ditemukan | Pesan 404 generik dengan ID kejadian | Pesan 404 generik dengan ID kejadian |

Halaman 404 sengaja dibuat generik di semua environment oleh penangan error aplikasi (`App\Libraries\SecurityExceptions`), sehingga detail teknis tidak pernah bocor ke pengguna; detailnya dicatat di log dengan ID kejadian yang sama.

### 7.3 Uji otomatis

`php vendor/bin/phpunit --testdox tests/unit/EnvironmentConfigTest.php`

| Test | Yang dibuktikan |
|---|---|
| Setiap environment punya file boot | `development`, `staging`, `production`, dan `testing` punya file di `app/Config/Boot/` sehingga tidak terjadi HTTP 503 |
| Staging berperilaku sama dengan production | File boot staging dan production dijalankan di proses PHP terpisah dan menghasilkan `CI_DEBUG` serta `display_errors` yang identik; development berbeda |
| DBDebug mati di staging dan production | Konfigurasi `DBDebug` mengecualikan kedua environment tersebut |
| Template env sesuai environment dan tanpa rahasia | Ketiga template memakai `CI_ENVIRONMENT` yang benar dan semua kunci rahasia kosong |
| Nilai yang harus berbeda antar environment | URL dan database staging terpisah, production wajib HTTPS dan cookie aman, CSP bawaan hanya mati di development, level log menurun dari development ke production |

Hasil: **OK (5 tests, 63 assertions)**. Seluruh test suite proyek juga dijalankan ulang setelah perubahan; tidak ada test yang menjadi gagal akibat perubahan ini.

## 8. Rekomendasi untuk server production

1. Isi `app.baseURL` dengan domain resmi dan pasang sertifikat HTTPS sebelum `forceGlobalSecureRequests` dan `cookie.secure` diaktifkan.
2. Buat `encryption.key` baru khusus production (`php spark key:generate`), jangan memakai kunci dari development.
3. Arahkan document root web server ke folder `public/`, bukan ke root proyek.
4. Pastikan ekstensi PHP `intl`, `mbstring`, `json`, `xml`, `mysqlnd`, `ldap`, dan `zip` aktif.
5. Jalankan `php spark migrate` setelah setiap rilis agar struktur database sama dengan staging.
