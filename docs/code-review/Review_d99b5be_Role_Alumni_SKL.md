# Laporan Code Review – Commit d99b5be

| | |
|---|---|
| **Unit kompetensi** | J.620100.032.01 – Menerapkan Code Review |
| **Reviewer** | Zild Jian XTO (NPM 1402024054) |
| **Penulis kode** | Aditya Wijaya Putra (`AdityaWijayaPutra30`) |
| **Commit** | `d99b5be` – *feat: perbarui role alumni, penamaan template skl, notifikasi email, dan validasi tgl lahir biodata* (22 November 2026) |
| **Cakupan** | 35 file: migrasi `RenameWisudawanRoleToAlumni`, `SklController`, `PendaftaranWisudaController`, `GraduateInputValidator`, `SemesterGraduateModel`, `PortalRouter`, `Rbac`, view alumni/SKL/biodata, 15 file test |
| **Acuan** | `docs/code-review/Checklist_Code_Review.md` |
| **Tanggal review** | 1 Desember 2026 |

---

## 1. Ringkasan

Commit ini melakukan empat hal sekaligus: mengganti role `wisudawan` menjadi `alumni`, mengubah format nama file template SKL dan menambah pilihan PDF/Word, mengubah email SKL menjadi notifikasi tanpa lampiran, dan menambah validasi usia minimal pada tanggal lahir biodata.

Review menemukan **6 temuan**: 1 bug sanitasi nama file yang merupakan regresi, 1 pengaturan library yang terlalu longgar, 1 kode mati, 1 kelemahan test, dan 2 catatan untuk didiskusikan. Empat temuan sudah ditindaklanjuti dengan perbaikan dan test; dua sisanya dicatat dengan alasan.

## 2. Hasil checklist

| Butir | Hasil | Keterangan |
|---|---|---|
| A1 Parameter binding | OK | Query role memakai Query Builder |
| A2 Validasi input | OK | Validasi tanggal lahir baru memakai validator terpusat |
| A3 Output dibersihkan | **Temuan CR-1** | Nama file unduhan SKL tidak benar-benar dibersihkan |
| A4 Unggah berkas | OK | Unggah SKL resmi tetap memakai `validateUploadedFile()` |
| A5 Hak akses | OK | `Rbac.php` dan `PortalRouter` diperbarui konsisten ke `alumni` |
| A6 Rahasia | OK | Tidak ada rahasia baru |
| A7 Sumber daya eksternal | **Temuan CR-3** | Dompdf `isRemoteEnabled = true` |
| B1 Aturan bisnis | OK, catatan **CR-5** | Lihat catatan usia |
| B2 Kasus tepi | **Temuan CR-1** | Nama dengan karakter khusus |
| B3 Kode mati | **Temuan CR-2** | `return` ganda |
| B4 Regex | **Temuan CR-1** | Regex tidak bekerja |
| C1 Migrasi dengan `down()` | OK | Ada `up()` dan `down()` |
| C2 Migrasi aman | Catatan **CR-6** | Constraint unik `role.nama` |
| C3 Query dalam loop | OK | – |
| D1, D2 Penanganan error | OK | Gagal kirim email tidak membatalkan penyimpanan SKL, dan pesan ke tendik jelas |
| E1 Ada test | OK | 15 file test diperbarui |
| E2 Test memanggil kode produksi | **Temuan CR-4** | Test menyalin regex |
| E3 Kasus tepi di test | **Temuan CR-4** | Hanya nama tanpa karakter khusus |
| E4 Test suite lulus | OK | – |
| F1 Penamaan | OK | – |
| F2 Komentar | OK | – |
| F3 Satu tujuan per commit | Saran | 4 fitur berbeda dalam 1 commit (35 file) menyulitkan review dan rollback; ke depan dipecah per fitur |

## 3. Temuan

| ID | Lokasi | Tingkat | Temuan | Bukti | Status |
|---|---|---|---|---|---|
| **CR-1** | `SklController::downloadTemplateSkl()`, baris `$sanitizedNama = preg_replace('[/\\\\:*?"<>|]', '', $rawNama);` | **Sedang** (keamanan, regresi) | Pola diapit `[` `]` sehingga PHP memperlakukan kurung siku sebagai **delimiter**, bukan character class. Akibatnya karakter `/ \ : * ? " < > \|` **tidak pernah dihapus** dari nama mahasiswa yang dipakai sebagai nama file unduhan dan header `Content-Disposition`. `validateNama()` hanya menolak karakter kontrol, sehingga tanda kutip dan garis miring bisa sampai ke nama file dan merusak header unduhan (injeksi baris baru tidak mungkin karena karakter kontrol ditolak). Sebelum commit ini kode memakai `url_title()` yang aman, jadi ini regresi. | Dijalankan dengan PHP 8.3: `Budi/Santoso` → tetap `Budi/Santoso`; `Ani "Nur" Aini` → tetap `Ani "Nur" Aini`; `Siti<x>\|y` → tetap `Siti<x>\|y` | **Diperbaiki** |
| **CR-2** | `SklController::downloadTemplateSkl()`, akhir method | Rendah (kode mati) | Dua baris `return $dompdf->stream(...)` berurutan; baris kedua tidak pernah tercapai. | Baca alur | **Diperbaiki** |
| **CR-3** | `SklController::downloadTemplateSkl()`, opsi Dompdf (2 tempat) | Sedang (keamanan) | `isRemoteEnabled = true` mengizinkan Dompdf mengambil URL dari luar saat render. Template SKL hanya memakai logo base64, sehingga izin ini tidak diperlukan dan memperluas permukaan serangan (pengambilan URL dari luar bila isi template/data berubah). | `template_skl_pdf.php` hanya memuat `<img src="<?= $logo_src ?>">` dengan data base64 | **Diperbaiki** |
| **CR-4** | `tests/unit/PersyaratanSklTest.php`, `testDownloadTemplateSklFilenameFormatConformsToPattern` | Sedang (kualitas test) | Test **menyalin regex yang sama** dari controller dan hanya menguji nama tanpa karakter khusus (`Agus Widayat`), sehingga bug CR-1 tidak tertangkap dan justru "dikunci" oleh test. | Baris test memuat `preg_replace('[/\\\\:*?"<>\|]', ...)` | **Diperbaiki** |
| **CR-5** | `GraduateInputValidator::validateTanggalLahir()` | Rendah (catatan) | Usia dihitung dari selisih **tahun** saja (`tahunSemester - tahunLahir`). Mahasiswa lahir Desember 2011 dianggap 15 tahun pada semester 2026 walaupun belum berulang tahun. Perilaku ini sesuai aturan yang tertulis di pesan error ("dihitung dari tahun semester aktif"). | Baca rumus | **Tidak diubah** – sesuai aturan yang disepakati; perlu dikonfirmasi ke pihak akademik bila aturan berubah |
| **CR-6** | `Migrations/2026-11-22-120000_RenameWisudawanRoleToAlumni.php` | Rendah (catatan) | `role.nama` punya index unik `uniq_role_nama`. Jika di suatu database role `alumni` sudah ada sebelum migrasi (misalnya dibuat manual), `up()` akan gagal karena duplikat; `down()` mengganti **semua** baris `alumni` menjadi `wisudawan`. | `SHOW INDEX FROM role`; data saat ini aman (1 `alumni`, 0 `wisudawan`) | **Dicatat** – tidak berdampak pada data saat ini; dijadikan pelajaran untuk migrasi data berikutnya (cek keberadaan nilai tujuan sebelum rename) |

### Hal yang sudah baik

- Penggantian nama role dilakukan lewat **migrasi data** dan diikuti pembaruan konsisten di `Rbac.php`, `PortalRouter`, route, view, dan command, bukan diubah manual di database.
- Test ikut diperbarui di 15 file sehingga perubahan nama role tidak mematahkan suite.
- Email SKL tidak lagi melampirkan berkas, sehingga dokumen resmi hanya bisa diunduh lewat portal yang terautentikasi.
- Validasi tanggal lahir dipusatkan di `GraduateInputValidator`, tidak ditulis langsung di controller.

## 4. Tindak lanjut

| Temuan | Perbaikan | File |
|---|---|---|
| CR-1 | Fungsi baru `GraduateInputValidator::sanitizeDownloadName()` memakai `str_replace` daftar karakter terlarang (bukan regex), menghapus karakter kontrol, merapikan spasi, membatasi 100 karakter, dan memakai fallback `Mahasiswa`. Controller memanggil fungsi ini. | `app/Libraries/GraduateInputValidator.php`, `app/Controllers/TheGraduateWeb/SklController.php` |
| CR-2 | Baris `return` kedua dihapus. | `SklController.php` |
| CR-3 | `isRemoteEnabled` diubah menjadi `false` di kedua tempat; diuji bahwa PDF tetap ter-render dengan logo. | `SklController.php` |
| CR-4 | Test memanggil `sanitizeDownloadName()` langsung; ditambah test baru dengan 12 kasus nama (karakter terlarang, kontrol, non-ASCII, kosong, null) dan pemeriksaan CR-2/CR-3. | `tests/unit/PersyaratanSklTest.php`, `tests/unit/CodeReviewSklFollowUpTest.php` |

## 5. Verifikasi tindak lanjut

| Pemeriksaan | Hasil |
|---|---|
| `php vendor/bin/phpunit --testdox tests/unit/CodeReviewSklFollowUpTest.php` | OK (16 tests, 18 assertions) |
| Test SKL lama yang diperbaiki | OK (1 test, 10 assertions) |
| Seluruh test suite, dibandingkan per test dengan run sebelumnya | 226 → 242 test; **tidak ada test yang statusnya berubah**; 2 kegagalan lama yang tidak terkait tetap sama |
| Unduh template SKL di instance development sebagai tendik | PDF: HTTP 200, file PDF valid, logo tampil (1 gambar). DOCX: HTTP 200, file Word valid. Nama file `Nama_NPM_SKL.pdf/.docx` |

## 6. Diskusi dengan penulis kode

| Langkah | Status | Bukti |
|---|---|---|
| Temuan CR-1 sampai CR-6 dikirim sebagai komentar review di GitHub pada commit `d99b5be` | **Selesai** (1 Desember 2026, 21:51 WIB). Semua temuan dikirim dalam satu komentar pada file `SklController.php`; isi komentar masih memuat sisa teks draf dan perlu dirapikan. | [Komentar review](https://github.com/yandevxxx/ThesisV2-TheGraduate/commit/d99b5be63962d03d91a81181840d63495375ea58#r212677849) |
| Perbaikan CR-1 sampai CR-4 diajukan sebagai Pull Request `sprint-2-Attainable` → `main` | **Selesai** – commit `ffe3601` di PR #51 | [PR #51](https://github.com/yandevxxx/ThesisV2-TheGraduate/pull/51), [commit ffe3601](https://github.com/yandevxxx/ThesisV2-TheGraduate/commit/ffe3601) |
| Aditya Wijaya Putra meninjau Pull Request perbaikan | **Selesai** – status *Approved* (1 Desember 2026, 21:50 WIB) dengan catatan "Ok, sudah selesai review" | [Review PR #51](https://github.com/yandevxxx/ThesisV2-TheGraduate/pull/51#pullrequestreview-6133676861) |
| Aditya menanggapi temuan secara tertulis (persetujuan atas CR-1 sampai CR-4, jawaban pertanyaan CR-5) | **Belum** – approval diberikan sebelum komentar review dikirim, dan belum ada balasan tertulis atas temuan | – |

**Rencana sebelum uji kompetensi (minggu finalisasi 11–15 Januari 2027):** merapikan isi komentar review, meminta tanggapan tertulis Aditya atas CR-1 sampai CR-5, lalu memperbarui tabel ini.
