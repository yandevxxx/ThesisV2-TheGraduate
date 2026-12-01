# Checklist Code Review – Portal The Graduate

Dipakai setiap kali meninjau commit atau Pull Request di modul The Graduate. Setiap butir diberi hasil **OK**, **Temuan** (beri nomor CR-n dan catat di laporan review), atau **N/A**.

## A. Keamanan

| No | Butir | Cara memeriksa |
|---|---|---|
| A1 | Semua query memakai Query Builder / parameter binding, tidak ada nilai input yang digabung langsung ke SQL | Cari `query(` dan penggabungan string `"... " . $var` di dekat SQL |
| A2 | Input dari pengguna divalidasi di server dengan allowlist (tipe, panjang, format) | Cek pemakaian `GraduateInputValidator` atau aturan validasi |
| A3 | Output ke HTML di-escape (`esc()`), output ke header/nama file dibersihkan | Cek view dan `Content-Disposition` / nama file unduhan |
| A4 | Unggah berkas memeriksa ekstensi, MIME asli, dan ukuran; disimpan di luar web root | Cek `validateUploadedFile()` dan lokasi simpan |
| A5 | Hak akses diperiksa di route/RBAC **dan** di method controller | Cek `Config/Rbac.php` dan pengecekan role di method |
| A6 | Tidak ada rahasia (password, key, token) di kode atau log | Cari string rahasia, cek `.env.example` |
| A7 | Library tidak mengakses sumber daya eksternal yang tidak diperlukan (mis. `isRemoteEnabled` Dompdf) | Cek opsi library |

## B. Kebenaran logika

| No | Butir | Cara memeriksa |
|---|---|---|
| B1 | Logika sesuai kebutuhan / aturan bisnis (alur berjenjang, status) | Bandingkan dengan dokumen skenario use case |
| B2 | Kasus tepi ditangani (data kosong, null, karakter khusus, batas angka/tanggal) | Coba nilai ekstrem secara mental atau dengan test |
| B3 | Tidak ada kode mati (return ganda, cabang yang tidak mungkin tercapai) | Baca alur setiap `return` |
| B4 | Regex dan ekspresi rumit benar-benar melakukan yang dimaksud | Uji dengan beberapa input nyata |

## C. Database dan migrasi

| No | Butir | Cara memeriksa |
|---|---|---|
| C1 | Perubahan struktur/data lewat migrasi, punya `down()` | Cek file di `app/Database/Migrations` |
| C2 | Migrasi aman dijalankan ulang (idempoten) dan memperhitungkan constraint (unique, foreign key) | Cek kondisi sebelum insert/update/rename |
| C3 | Tidak ada query di dalam perulangan yang bisa diganti satu query | Cek `foreach` yang berisi query |

## D. Penanganan error

| No | Butir | Cara memeriksa |
|---|---|---|
| D1 | Exception ditangkap di titik yang tepat, pesan ke pengguna generik, detail ke log | Cek `try/catch` dan `log_message` |
| D2 | Aksi gagal memberi umpan balik yang jelas ke pengguna (flash message / JSON) | Cek respons di cabang gagal |

## E. Pengujian

| No | Butir | Cara memeriksa |
|---|---|---|
| E1 | Perubahan perilaku disertai test | Cek folder `tests/unit` di diff |
| E2 | Test memanggil kode produksi, **bukan menyalin** logikanya | Cek apakah test menduplikasi regex/rumus dari controller |
| E3 | Test memuat kasus tepi, bukan hanya input normal | Cek data uji |
| E4 | Seluruh test suite tetap lulus | Jalankan `php vendor/bin/phpunit` |

## F. Keterbacaan dan kerapian

| No | Butir | Cara memeriksa |
|---|---|---|
| F1 | Penamaan variabel/method jelas dan konsisten (Bahasa Indonesia untuk domain) | Baca diff |
| F2 | Komentar menjelaskan *mengapa*, bukan mengulang *apa* | Baca komentar baru |
| F3 | Satu commit/PR berisi satu tujuan; ukuran wajar untuk ditinjau | Lihat jumlah file dan cakupan pesan commit |
