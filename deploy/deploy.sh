#!/usr/bin/env bash
#
# Deploy The Graduate lewat git. Dijalankan di Terminal cPanel atau SSH.
#
#   bash deploy/deploy.sh staging sprint-5-Attainable-staging   # uji branch staging
#   bash deploy/deploy.sh staging v1.0.0-rc.1                   # uji rilis kandidat
#   bash deploy/deploy.sh production v1.0.0                     # rilis final (hanya tag vX.Y.Z di main)
#
# Panduan lengkap: docs/Panduan_Deploy_Git.md

set -Eeuo pipefail

DEPLOY_ROOT="${DEPLOY_ROOT:-$HOME/thegraduate}"
PHP_BIN="${PHP_BIN:-/opt/cpanel/ea-php84/root/usr/bin/php}"
COMPOSER_PHAR="${COMPOSER_PHAR:-$HOME/bin/composer.phar}"

# cPanel (MultiPHP) menulis blok pengaturan PHP sendiri ke .htaccess yang dilacak git.
HTACCESS=public/.htaccess
AWAL_BLOK='^# (php -- )?BEGIN cPanel-generated'
AKHIR_BLOK='^# (php -- )?END cPanel-generated'
BLOK_CPANEL=""

gagal() { echo "GAGAL: $*" >&2; exit 1; }
info()  { echo "==> $*"; }

# Nilai satu kunci dari .env, tanpa tanda kutip.
baca_env() {
    sed -nE "s/^[[:space:]]*${1//./\\.}[[:space:]]*=[[:space:]]*//p" .env | tail -n 1 | tr -d "\r'\"" | sed -E 's/[[:space:]]+$//'
}

pasang_library() {
    "$PHP_BIN" -d memory_limit=-1 "$COMPOSER_PHAR" install --no-dev --no-interaction --prefer-dist --optimize-autoloader
}

# Ganti kode ke satu commit, lalu pasang lagi blok milik cPanel di .htaccess.
pasang_kode() {
    git checkout --quiet -- "$HTACCESS" && git checkout --quiet --detach "$1" || return 1
    [[ -z "$BLOK_CPANEL" ]] || printf '\n%s\n' "$BLOK_CPANEL" >> "$HTACCESS"
}

# Berhasil bila .htaccess hanya berbeda pada blok milik cPanel.
htaccess_bersih() {
    # Tanpa <(...), karena /dev/fd tidak tersedia di hosting.
    [[ "$(git show "HEAD:$HTACCESS" | sed -E '/^[[:space:]]*$/d')" \
        == "$(sed -E -e "/$AWAL_BLOK/,/$AKHIR_BLOK/d" -e '/^[[:space:]]*$/d' "$HTACCESS")" ]]
}

# Seluruh proses ada di dalam fungsi agar bash sudah membaca semuanya
# sebelum git mengganti isi file ini.
utama() {
    local target="${1:-}" ref="${2:-}"
    [[ $# -eq 2 ]] || gagal "Pemakaian: bash deploy/deploy.sh <staging|production> <branch|tag>"
    [[ "$target" == staging || "$target" == production ]] || gagal "Target harus staging atau production."
    [[ "$ref" != -* ]] || gagal "Nama versi tidak valid."

    local app="$DEPLOY_ROOT/$target" cadangan="$DEPLOY_ROOT/backup/$target" cnf="$HOME/.my-$target.cnf"
    [[ -x "$PHP_BIN" ]] || gagal "PHP tidak ditemukan di $PHP_BIN. Atur lewat PHP_BIN."
    [[ -f "$COMPOSER_PHAR" ]] || gagal "Composer belum ada di $COMPOSER_PHAR."
    cd "$app" || gagal "Folder $app belum ada."

    exec 9>"$DEPLOY_ROOT/$target.lock"
    flock -n 9 || gagal "Deploy $target lain masih berjalan."

    # 1. Pastikan folder, .env, dan kredensial memang milik target ini.
    [[ -f .env ]] || gagal ".env belum dibuat di $app."
    [[ -f "$cnf" ]] || gagal "$cnf belum dibuat."
    [[ "$(baca_env CI_ENVIRONMENT)" == "$target" ]] || gagal "CI_ENVIRONMENT di .env bukan $target."
    local db url
    db="$(baca_env database.default.database)"
    url="$(baca_env app.baseURL)"
    [[ -n "$db" && -n "$url" ]] || gagal "Nama database atau app.baseURL di .env masih kosong."

    # 2. Kode di server tidak boleh diedit langsung.
    [[ -z "$(git status --porcelain --untracked-files=no -- . ":!$HTACCESS")" ]] && htaccess_bersih || {
        git status --short --untracked-files=no
        gagal "Ada file yang diubah langsung di server. Ubah lewat git, bukan di server."
    }

    BLOK_CPANEL="$(sed -nE "/$AWAL_BLOK/,/$AKHIR_BLOK/p" "$HTACCESS")"

    # 3. Tentukan commit yang akan dipasang.
    info "Mengambil kode dari git"
    git fetch --prune --tags origin
    local lama baru
    lama="$(git rev-parse HEAD)"
    if [[ "$target" == production ]]; then
        [[ "$ref" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]] || gagal "Production hanya menerima tag rilis final, misalnya v1.0.0."
        baru="$(git rev-parse --verify --quiet "refs/tags/$ref^{commit}")" || gagal "Tag $ref tidak ditemukan."
        git merge-base --is-ancestor "$baru" origin/main || gagal "Tag $ref tidak berasal dari branch main."
    else
        baru="$(git rev-parse --verify --quiet "refs/remotes/origin/$ref^{commit}")" \
            || baru="$(git rev-parse --verify --quiet "refs/tags/$ref^{commit}")" \
            || gagal "Branch atau tag $ref tidak ditemukan."
    fi
    git cat-file -e "$baru:composer.lock" 2>/dev/null || gagal "composer.lock belum ada di git pada versi $ref."

    # 4. Database harus sudah berisi: migrasi pertama butuh thesis_v2.sql yang tidak ada di git.
    local jumlah
    jumlah="$(mysql --defaults-extra-file="$cnf" -N -B "$db" -e 'SELECT COUNT(*) FROM migrations')" \
        || gagal "Database $db belum diisi atau tidak bisa dibuka. Impor database awal lebih dulu."
    [[ "$jumlah" -gt 0 ]] || gagal "Tabel migrations di $db kosong. Impor database awal lebih dulu."

    # 5. Cadangkan database sebelum ada perubahan.
    local file
    file="$cadangan/$(date +%Y%m%d-%H%M%S)-${lama:0:8}.sql.gz"
    mkdir -p "$cadangan"
    info "Mencadangkan database $db"
    ( umask 077; mysqldump --defaults-extra-file="$cnf" --single-transaction --routines --triggers --no-tablespaces "$db" | gzip > "$file" )

    # 6. Pasang kode. Bila langkah berikutnya gagal, kode dikembalikan ke versi lama.
    trap 'trap - ERR; kembalikan "$lama" "$file"' ERR
    info "Memasang $ref (${baru:0:8}), sebelumnya ${lama:0:8}"
    pasang_kode "$baru"
    pasang_library

    # 7. "spark migrate" CI 4.1.9 tetap keluar dengan kode 0 saat gagal, jadi outputnya diperiksa.
    info "Menjalankan migrasi database"
    local hasil
    hasil="$("$PHP_BIN" spark migrate 2>&1)" || true
    echo "$hasil"
    grep -q 'Done migrations' <<< "$hasil"
    ! grep -q 'Migration failed' <<< "$hasil" || false

    # 8. Halaman login harus terbuka.
    info "Memeriksa ${url%/}/auth/login"
    local kode
    kode="$(curl -sS -o /dev/null -w '%{http_code}' --max-time 20 "${url%/}/auth/login")" || true
    echo "HTTP $kode"
    [[ "$kode" == 200 ]]

    trap - ERR
    echo "$(date '+%F %T') $target $ref $baru" >> "$DEPLOY_ROOT/deploy.log"
    info "SELESAI: $target memakai $ref (${baru:0:8}). Cadangan database: $file"
}

kembalikan() {
    echo "GAGAL: deploy dihentikan, kode dikembalikan ke ${1:0:8}." >&2
    pasang_kode "$1" && pasang_library \
        || echo "Pengembalian kode juga gagal. Periksa folder $PWD." >&2
    echo "Database TIDAK dikembalikan otomatis. Cadangan sebelum deploy: $2" >&2
    exit 1
}

utama "$@"
exit
