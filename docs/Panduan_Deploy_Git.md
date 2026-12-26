# Panduan Deploy The Graduate dengan Git

Localhost, staging, dan production memakai repositori git yang sama. Kode hanya masuk ke server lewat git; jangan unggah file kode lewat FTP atau mengedit kode langsung di server.

## 1. Alur kerja

```text
localhost                 GitHub                        VPS
feature/B-64-...  push -> pull request -> main     ->   staging      (diuji)
                          tag v1.0.0-rc.1          ->   staging      (UAT klien)
                          tag v1.0.0               ->   production   (rilis final)
```

| | Localhost | Staging | Production |
|---|---|---|---|
| Versi dari git | branch fitur | `main` atau tag `-rc` | hanya tag `vX.Y.Z` di `main` |
| Folder | laptop | `/srv/thegraduate/staging` | `/srv/thegraduate/production` |
| Database | `thesis_v2` | `thesis_v2_staging` | `thesis_v2_prod` |
| Data | contoh | contoh | asli, setelah ada izin kampus |

Yang **tidak** masuk git: `.env`, isi database, dan berkas unggahan. Ketiganya dibuat dan dicadangkan di server.

## 2. Pekerjaan harian

Di laptop:

```bash
git switch main && git pull
git switch -c feature/B-64-wisudawan-terbaik
# ubah kode, jalankan test, lalu commit
git push -u origin feature/B-64-wisudawan-terbaik
```

Buat pull request ke `main`, minta tinjauan, lalu merge. Di server:

```bash
cd /srv/thegraduate/staging
bash deploy/deploy.sh staging main
```

## 3. Merilis

Tandai rilis kandidat dari laptop, lalu pasang di staging untuk UAT:

```bash
git switch main && git pull
git tag -a v1.0.0-rc.1 -m "Rilis kandidat 1"
git push origin v1.0.0-rc.1
```

```bash
bash deploy/deploy.sh staging v1.0.0-rc.1
```

Setelah UAT lolos, beri tag final pada **commit yang sama**, lalu pasang di production:

```bash
git tag -a v1.0.0 -m "Rilis final" "v1.0.0-rc.1^{commit}"
git push origin v1.0.0
```

```bash
cd /srv/thegraduate/production
bash deploy/deploy.sh production v1.0.0
```

Skrip mencadangkan database, memasang kode dan library, menjalankan migrasi, lalu memeriksa halaman login. Bila gagal setelah kode dipasang, kode kembali ke versi sebelumnya. Database tidak dikembalikan otomatis.

## 4. Menyiapkan VPS (sekali saja)

Contoh untuk Ubuntu 24.04. Arahkan DNS `domainmu.com` dan `staging.domainmu.com` ke IP VPS lebih dulu.

### 4.1 Paket dan pengguna

```bash
sudo add-apt-repository ppa:ondrej/php && sudo apt update
sudo apt install apache2 mysql-server git unzip curl composer certbot python3-certbot-apache \
  php8.4-cli php8.4-fpm php8.4-mysql php8.4-intl php8.4-mbstring php8.4-xml php8.4-curl php8.4-gd php8.4-zip php8.4-ldap
sudo a2enmod rewrite headers proxy_fcgi setenvif ssl && sudo a2enconf php8.4-fpm
sudo update-alternatives --set php /usr/bin/php8.4
sudo ufw allow OpenSSH && sudo ufw allow "Apache Full" && sudo ufw enable

sudo adduser deploy
sudo mkdir -p /srv/thegraduate/backup
sudo chown -R deploy:deploy /srv/thegraduate && sudo chmod 700 /srv/thegraduate/backup
echo 'deploy ALL=(www-data) NOPASSWD: /usr/bin/php' | sudo tee /etc/sudoers.d/thegraduate
sudo chmod 440 /etc/sudoers.d/thegraduate
```

Batas unggah: buat `/etc/php/8.4/fpm/conf.d/99-thegraduate.ini`, lalu `sudo systemctl restart php8.4-fpm`.

```ini
upload_max_filesize = 12M
post_max_size = 16M
```

### 4.2 Akses git (hanya baca)

Sebagai pengguna `deploy`:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Tempel kunci itu di GitHub: repo → Settings → Deploy keys → Add deploy key. **Jangan** centang "Allow write access". Lalu:

```bash
cd /srv/thegraduate
git clone git@github.com:yandevxxx/ThesisV2-TheGraduate.git staging
git clone git@github.com:yandevxxx/ThesisV2-TheGraduate.git production
```

### 4.3 Database

Buat database dan pengguna terpisah lewat `sudo mysql`; ulangi untuk production dengan nama `thesis_v2_prod` dan kata sandi lain:

```sql
CREATE DATABASE thesis_v2_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'graduate_staging'@'localhost' IDENTIFIED BY 'KATA-SANDI-ACAK';
GRANT ALL PRIVILEGES ON thesis_v2_staging.* TO 'graduate_staging'@'localhost';
```

Sebagai `deploy`, buat `~/.my-staging.cnf` (dan `~/.my-production.cnf`), lalu `chmod 600 ~/.my-*.cnf`:

```ini
[client]
user=graduate_staging
password="KATA-SANDI-ACAK"
```

Database baru tidak bisa dibuat dengan `php spark migrate` saja, karena migrasi pertama membutuhkan `thesis_v2.sql` yang tidak ada di git. Ekspor database lokal **yang hanya berisi data contoh**, kirim dengan `scp`, lalu impor:

```bash
mysql --defaults-extra-file=$HOME/.my-staging.cnf thesis_v2_staging < awal.sql
rm awal.sql
```

Tabel `migrations` harus ikut diekspor. Untuk production, hapus dulu akun dan data uji dari salinannya. File `.sql` jangan di-commit.

### 4.4 File `.env`

```bash
cp /srv/thegraduate/staging/docs/environment/staging.env.example /srv/thegraduate/staging/.env
cp /srv/thegraduate/production/docs/environment/production.env.example /srv/thegraduate/production/.env
```

Isi data database dan email, lalu sesuaikan nilai berikut:

| Kunci | Staging | Production |
|---|---|---|
| `app.baseURL` | `'https://staging.domainmu.com/'` | `'https://domainmu.com/'` |
| `app.forceGlobalSecureRequests` | `true` | `true` |
| `cookie.secure` | `true` | `true` |
| `database.default.database` | `thesis_v2_staging` | `thesis_v2_prod` |
| `authsecurity.loginDecaySeconds` | `300` | `300` |
| `authldap.ldapDomain` | `127.0.0.1` | lihat catatan LDAP |
| `encryption.key` | kunci sendiri | kunci lain |

Buat kunci dengan `echo "hex2bin:$(openssl rand -hex 32)"`.

**LDAP:** nilai `127.0.0.1` membuat login LDAP selalu gagal, sehingga akun uji memakai kata sandi lokal. Jangan memakai LDAP kampus dari VPS sebelum IT kampus mengizinkan dan menyediakan koneksi terenkripsi (`useTls` atau `useStartTls`); tanpa itu kata sandi kampus terkirim terbuka lewat internet.

### 4.5 Izin folder

Jalankan untuk `staging` dan `production`:

```bash
cd /srv/thegraduate/staging
git config core.fileMode false
sudo chown deploy:www-data .env && sudo chmod 640 .env
for f in Draft DraftFinal FormBimbingan Hardcover KHS KRS LembarPersetujuanPrasidang Makalah PersetujuanSkripsi PersyaratanSidang Proposal Resource Skripsi; do mkdir -p "public/folder$f"; done
sudo chgrp -R www-data writable public/uploads public/folder*
sudo chmod -R g+rwX writable public/uploads public/folder*
```

### 4.6 Apache dan HTTPS

Buat `/etc/apache2/sites-available/graduate-staging.conf`; ulangi untuk production tanpa baris `X-Robots-Tag`:

```apache
<VirtualHost *:80>
    ServerName staging.domainmu.com
    DocumentRoot /srv/thegraduate/staging/public
    Header always set X-Robots-Tag "noindex, nofollow"
    <Directory /srv/thegraduate/staging/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

```bash
sudo a2ensite graduate-staging graduate-production && sudo a2dissite 000-default
sudo apache2ctl configtest && sudo systemctl reload apache2
sudo certbot --apache -d staging.domainmu.com -d domainmu.com
```

`DocumentRoot` harus folder `public`, bukan folder proyek. Bila semua halaman 500 dan log Apache menyebut `Either all Options must start with + or -`, ubah `Options All -Indexes` menjadi `Options -Indexes` di `public/.htaccess` **lewat git**.

### 4.7 Cron dan cadangan

`sudo crontab -u www-data -e` (production; staging tidak perlu, agar tidak mengirim email otomatis):

```cron
0 7 * * * cd /srv/thegraduate/production && php spark graduate:kirim-tracer-lanjutan >/dev/null 2>&1
```

`crontab -e` sebagai `deploy`:

```cron
0 1 * * * umask 077; mysqldump --defaults-extra-file=$HOME/.my-production.cnf --single-transaction --no-tablespaces thesis_v2_prod | gzip > /srv/thegraduate/backup/harian-$(date +\%u).sql.gz
30 1 * * * umask 077; cd /srv/thegraduate/production && tar czf /srv/thegraduate/backup/berkas-$(date +\%u).tar.gz writable/uploads public/uploads public/folder*
```

Cadangan ini berputar tiap 7 hari. Salin juga ke tempat di luar VPS secara berkala.

## 5. Kembali ke versi lama

Pasang ulang tag sebelumnya, misalnya `bash deploy/deploy.sh production v1.0.0`. Migrasi database tidak ikut mundur. Bila data memang harus dikembalikan, pulihkan dari `/srv/thegraduate/backup/production/`; semua data yang masuk setelah cadangan itu akan hilang.

## 6. Pemeriksaan setelah deploy

- Login dan akses tiap peran berjalan.
- Unggah berkas 5 MB berhasil, dan email uji diterima.
- `https://domainmu.com/.env` ditolak (403 atau 404).
- `php spark env` menampilkan environment yang benar.
