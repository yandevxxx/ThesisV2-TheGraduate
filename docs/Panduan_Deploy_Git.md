# Panduan Deploy The Graduate dengan Git

Localhost, staging, dan production memakai repositori git yang sama. Kode hanya masuk ke server lewat git; jangan unggah file kode lewat File Manager/FTP atau mengedit kode langsung di server.

## 1. Alur kerja

```text
localhost                 GitHub                                Hosting (cPanel)
feature/B-64-...  push -> pull request
                          sprint-5-Attainable-staging      ->   staging      (diuji)
                          tag v1.0.0-rc.1                  ->   staging      (UAT klien)
                             | lolos, pull request
                          main, tag v1.0.0                 ->   production   (rilis final)
```

| | Localhost | Staging | Production |
|---|---|---|---|
| Versi dari git | branch fitur | `sprint-5-Attainable-staging` atau tag `-rc` | hanya tag `vX.Y.Z` di `main` |
| Folder | laptop | `~/thegraduate/staging` | `~/thegraduate/production` |
| Alamat | `localhost:8080` | `staging.thegraduatev2.my.id` | `app.thegraduatev2.my.id` |
| Database | `thesis_v2` | `thegradu_staging` | `thegradu_prod` |
| Data | contoh | contoh | asli, setelah ada izin kampus |

Branch di GitHub hanya menyimpan kode. Website berubah setelah perintah deploy dijalankan di Terminal cPanel.

Yang **tidak** masuk git: `.env`, isi database, dan berkas unggahan. Ketiganya dibuat dan dicadangkan di server.

## 2. Pekerjaan harian

Di laptop:

```bash
git switch sprint-5-Attainable-staging && git pull
git switch -c feature/B-64-wisudawan-terbaik
# ubah kode, jalankan test, lalu commit
git push -u origin feature/B-64-wisudawan-terbaik
```

Buat pull request ke `sprint-5-Attainable-staging` (**bukan** `main`; GitHub memilih `main` secara bawaan, jadi ganti kolom "base"). Minta tinjauan, lalu merge. Di server:

```bash
cd ~/thegraduate/staging
bash deploy/deploy.sh staging sprint-5-Attainable-staging
```

Bila ada bug, perbaiki di laptop dan ulangi langkah di atas.

## 3. Merilis

**Langkah 1 - rilis kandidat.** Tandai dari laptop, lalu pasang di staging untuk UAT:

```bash
git switch sprint-5-Attainable-staging && git pull
git tag -a v1.0.0-rc.1 -m "Rilis kandidat 1"
git push origin v1.0.0-rc.1
```

```bash
cd ~/thegraduate/staging
bash deploy/deploy.sh staging v1.0.0-rc.1
```

Bila UAT menemukan bug, perbaiki lalu buat `v1.0.0-rc.2`, dan seterusnya.

**Langkah 2 - gabungkan ke `main`.** Setelah UAT lolos, buat pull request dari `sprint-5-Attainable-staging` ke `main`, lalu merge.

**Langkah 3 - tag final.** Pastikan isi `main` sama dengan versi yang lolos UAT. Perintah `git diff` harus tidak menampilkan apa pun (ganti `rc.1` dengan kandidat yang lolos):

```bash
git switch main && git pull
git diff --stat v1.0.0-rc.1 main
```

Bila ada perbedaan, misalnya karena `main` menerima perubahan tim lain, gabungkan `main` ke branch staging dan uji ulang sebagai kandidat baru. Bila kosong:

```bash
git tag -a v1.0.0 -m "Rilis final"
git push origin v1.0.0
```

**Langkah 4 - pasang di production:**

```bash
cd ~/thegraduate/production
bash deploy/deploy.sh production v1.0.0
```

Skrip mencadangkan database, memasang kode dan library, menjalankan migrasi, lalu memeriksa halaman login. Bila gagal setelah kode dipasang, kode kembali ke versi sebelumnya. Database tidak dikembalikan otomatis.

## 4. Menyiapkan hosting (sekali saja)

Untuk IDCloudHost Entrepreneur Pro (cPanel), akun `thegradu`, domain `thegraduatev2.my.id`. Semua perintah dijalankan di cPanel → **Terminal**, dan tidak ada yang memerlukan `sudo`. Ikuti urutannya.

### 4.1 Tetap di cPanel

IDCloudHost memindahkan akun cPanel ke IDPanel mulai 11 Januari 2027. Panduan ini belum diperiksa untuk IDPanel. Bila ingin tetap memakai cPanel, kirim tiket keberatan ke Technical Support **paling lambat 8 Januari 2027**. Akun akan pindah server dan IP-nya berubah, jadi selesaikan pemindahan itu sebelum memasang aplikasi.

### 4.2 Composer

```bash
mkdir -p ~/bin ~/thegraduate/backup && chmod 700 ~/thegraduate/backup
cd ~/bin
curl -fsSLO https://getcomposer.org/download/latest-stable/composer.phar
curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar.sha256sum | sha256sum -c
```

Baris terakhir harus menampilkan `composer.phar: OK`.

### 4.3 Mengambil kode

Selama repo GitHub berstatus **publik**, cukup:

```bash
cd ~/thegraduate
git clone -b sprint-5-Attainable-staging https://github.com/yandevxxx/ThesisV2-TheGraduate.git staging
git clone https://github.com/yandevxxx/ThesisV2-TheGraduate.git production
git -C staging config core.fileMode false
git -C production config core.fileMode false
```

Bila repo diubah menjadi **privat**, server memerlukan deploy key (hanya baca):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Tempel kunci itu di GitHub: repo → Settings → Deploy keys → Add deploy key. **Jangan** centang "Allow write access". Lalu ganti alamat repo di tiap folder:

```bash
git -C ~/thegraduate/staging remote set-url origin git@github.com:yandevxxx/ThesisV2-TheGraduate.git
```

Folder `production` baru bisa di-deploy setelah `deploy/deploy.sh` versi cPanel masuk ke `main` (bagian 3, langkah 2). Bila di-clone sebelum itu, jalankan `git pull` di dalamnya setelah merge.

### 4.4 Subdomain, PHP, dan HTTPS

Buat subdomain **setelah** `git clone`, supaya folder tujuannya sudah ada. Di cPanel → **Domains** → Create a New Domain, **hapus centang** "Share document root", lalu isi:

| Domain | Document Root |
|---|---|
| `staging.thegraduatev2.my.id` | `thegraduate/staging/public` |
| `app.thegraduatev2.my.id` | `thegraduate/production/public` |

Document root harus berakhiran `/public`, dan folder proyek tidak boleh berada di dalam `public_html`. Dengan begitu `.env` dan berkas mahasiswa berada di luar area web.

Lalu untuk **kedua** subdomain:

1. **MultiPHP Manager**: pilih **PHP 8.4 (ea-php84)**. Jangan memakai "alt-php84" dari Select PHP Version, karena beberapa ekstensinya belum aktif.
2. **MultiPHP INI Editor**: `upload_max_filesize` = `12M`, `post_max_size` = `16M`.
3. **SSL/TLS Status**: jalankan **Run AutoSSL** setelah domain aktif.

cPanel menulis pengaturan PHP itu ke `public/.htaccess`. `deploy.sh` mempertahankannya; perubahan lain di file itu tetap ditolak.

Opsional: **Redirects** dari `thegraduatev2.my.id` ke `https://app.thegraduatev2.my.id`.

### 4.5 Database

Di cPanel → **Manage My Databases**, buat dua database dan dua pengguna dengan kata sandi berbeda, lalu beri tiap pengguna **ALL PRIVILEGES** hanya pada databasenya sendiri. cPanel menambahkan awalan `thegradu_`:

| | Database | Pengguna |
|---|---|---|
| Staging | `thegradu_staging` | `thegradu_staging` |
| Production | `thegradu_prod` | `thegradu_prod` |

Buat `~/.my-staging.cnf` dan `~/.my-production.cnf` lewat `nano`, lalu `chmod 600 ~/.my-*.cnf`:

```ini
[client]
user=thegradu_staging
password="KATA-SANDI-ACAK"
```

Database baru tidak bisa dibuat dengan `php spark migrate` saja, karena migrasi pertama membutuhkan `thesis_v2.sql` yang tidak ada di git. Ekspor database lokal **yang hanya berisi data contoh**, unggah `awal.sql` ke folder home (bukan `public_html`) lewat File Manager, lalu impor:

```bash
mysql --defaults-extra-file=$HOME/.my-staging.cnf thegradu_staging < ~/awal.sql
rm ~/awal.sql
```

Tabel `migrations` harus ikut diekspor. Server memakai MariaDB 10.11. Bila impor gagal dengan `Unknown collation: 'utf8mb4_0900_ai_ci'`, jalankan `sed -i 's/utf8mb4_0900_ai_ci/utf8mb4_general_ci/g' ~/awal.sql`, kosongkan database, lalu impor ulang. Bila gagal dengan `regexp_like() cannot be used in the CHECK clause`, ubah barisnya menjadi ``CHECK (`npm` regexp '^[0-9]{10}$')``. Untuk production, hapus dulu akun dan data uji dari salinannya. File `.sql` jangan di-commit.

### 4.6 File `.env`

```bash
cd ~/thegraduate
cp staging/docs/environment/staging.env.example staging/.env
cp production/docs/environment/production.env.example production/.env
chmod 600 staging/.env production/.env
```

Isi data database dan email, lalu sesuaikan nilai berikut:

| Kunci | Staging | Production |
|---|---|---|
| `app.baseURL` | `'https://staging.thegraduatev2.my.id/'` | `'https://app.thegraduatev2.my.id/'` |
| `app.forceGlobalSecureRequests` | `true` | `true` |
| `cookie.secure` | `true` | `true` |
| `app.sessionSavePath` | `'/home/thegradu/thegraduate/staging/writable/session'` | `'/home/thegradu/thegraduate/production/writable/session'` |
| `database.default.database` | `thegradu_staging` | `thegradu_prod` |
| `database.default.username` | `thegradu_staging` | `thegradu_prod` |
| `authsecurity.loginDecaySeconds` | `300` | `300` |
| `authldap.ldapDomain` | `127.0.0.1` | lihat catatan LDAP |
| `encryption.key` | kunci sendiri | kunci lain |

Buat kunci dengan `echo "hex2bin:$(openssl rand -hex 32)"`.

**LDAP:** nilai `127.0.0.1` membuat login LDAP selalu gagal, sehingga akun uji memakai kata sandi lokal. Jangan memakai LDAP kampus dari hosting ini sebelum IT kampus mengizinkan dan menyediakan koneksi terenkripsi (`useTls` atau `useStartTls`); tanpa itu kata sandi kampus terkirim terbuka lewat internet.

### 4.7 Folder unggahan

```bash
for t in staging production; do
  for f in Draft DraftFinal FormBimbingan Hardcover KHS KRS LembarPersetujuanPrasidang Makalah PersetujuanSkripsi PersyaratanSidang Proposal Resource Skripsi; do
    mkdir -p ~/thegraduate/$t/public/folder$f
  done
done
```

Setelah itu jalankan deploy pertama seperti di bagian 2. Deploy memeriksa halaman login lewat HTTPS, jadi DNS dan AutoSSL harus sudah aktif.

### 4.8 Akun uji di staging

Riwayat repo ini pernah memuat kata sandi akun uji. Setiap kali database lokal diimpor ulang ke staging, **ganti dulu kata sandi akun uji di staging**, karena kata sandi lama ikut terbawa. Kata sandi yang berlaku sekarang ada di `~/.akun-staging` di server; jangan dimasukkan ke git.

### 4.9 Cron dan cadangan

cPanel → **Cron Jobs**. Hanya untuk production; staging tidak perlu, agar tidak mengirim email otomatis. Cek jam server dengan `date`, lalu sesuaikan bila bukan WIB.

```cron
0 7 * * * cd $HOME/thegraduate/production && /opt/cpanel/ea-php84/root/usr/bin/php spark graduate:kirim-tracer-lanjutan >/dev/null 2>&1
0 1 * * * umask 077; mysqldump --defaults-extra-file=$HOME/.my-production.cnf --single-transaction --no-tablespaces thegradu_prod | gzip > $HOME/thegraduate/backup/harian-$(date +\%u).sql.gz
30 1 * * 0 umask 077; cd $HOME/thegraduate/production && tar czf $HOME/thegraduate/backup/berkas.tar.gz writable/uploads public/uploads public/folder*
```

Cadangan database berputar tiap 7 hari, dan cadangan berkas ditimpa tiap minggu supaya disk 7 GB tidak cepat penuh. Unduh salinannya ke luar hosting secara berkala. Cadangan dari tiap deploy di `backup/staging` dan `backup/production` tidak terhapus otomatis; hapus yang lama bila disk menipis.

## 5. Kembali ke versi lama

Pasang ulang tag sebelumnya, misalnya `bash deploy/deploy.sh production v1.0.0`. Migrasi database tidak ikut mundur. Bila data memang harus dikembalikan, pulihkan dari `~/thegraduate/backup/production/`; semua data yang masuk setelah cadangan itu akan hilang.

## 6. Pemeriksaan setelah deploy

- Login dan akses tiap peran berjalan.
- Unggah berkas 5 MB berhasil, dan email uji diterima.
- `https://staging.thegraduatev2.my.id/.env` dan `/.git/config` ditolak (403 atau 404); ulangi untuk production.
- `/opt/cpanel/ea-php84/root/usr/bin/php spark env` menampilkan environment yang benar.
