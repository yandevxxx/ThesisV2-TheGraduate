<?php

namespace App\Libraries;

/**
 * Server-side allowlist input validator for The Graduate subsystem.
 *
 * Enforces strict type, length, and format allowlists so malformed inputs
 * (including SQL injection payloads) are rejected before reaching queries.
 */
final class GraduateInputValidator
{
    public const NPM_PATTERN           = '/^\d{10}$/';
    public const NIK_PATTERN           = '/^\d{16}$/';
    public const PHONE_PATTERN         = '/^[0-9+\-\s]{8,20}$/';
    public const SEMESTER_CODE_PATTERN = '/^[A-Za-z0-9\-\/ ]{4,30}$/';
    public const INITIAL_PATTERN       = '/^[A-Za-z0-9.\- ]{1,20}$/';
    public const DATE_PATTERN          = '/^\d{4}-\d{2}-\d{2}$/';

    /**
     * Nama orang: huruf (termasuk huruf beraksen), spasi, titik, apostrof, dan tanda hubung.
     */
    public const PERSON_NAME_PATTERN = "/^[\\p{L}\\p{M} .'\\x{2019}\\-]+$/u";

    /**
     * Karakter awal yang membuat sel dibaca sebagai rumus oleh aplikasi spreadsheet.
     */
    public const FORMULA_PREFIXES = ['=', '+', '-', '@'];

    /**
     * Batas maksimal baris data (tanpa header) pada impor Excel.
     */
    public const MAX_IMPORT_ROWS = 2000;

    /**
     * Allowlist MIME type per file extension (lowercase) for uploaded files.
     *
     * @var array<string, string[]>
     */
    public const ALLOWED_MIME_BY_EXT = [
        'pdf'  => ['application/pdf', 'application/x-pdf'],
        'jpg'  => ['image/jpeg', 'image/pjpeg'],
        'jpeg' => ['image/jpeg', 'image/pjpeg'],
        'png'  => ['image/png'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/cdfv2'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
        ],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/cdfv2'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/x-zip-compressed',
        ],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip'],
    ];

    /**
     * Validate NPM: required, strictly 10 ASCII digits [0-9].
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateNpm(?string $raw): array
    {
        $clean = trim(preg_replace('/[\s\x{00a0}\x{200b}]+/u', '', (string) $raw) ?? '');

        if ($clean === '') {
            return ['valid' => false, 'value' => '', 'error' => 'NPM wajib diisi.'];
        }

        if (! preg_match('/^\d+$/', $clean)) {
            return ['valid' => false, 'value' => $clean, 'error' => 'NPM hanya boleh berisi angka (0-9).'];
        }

        $len = strlen($clean);
        if ($len < 10) {
            return ['valid' => false, 'value' => $clean, 'error' => 'NPM tidak valid: kurang dari 10 digit (harus tepat 10 digit).'];
        }
        if ($len > 10) {
            return ['valid' => false, 'value' => $clean, 'error' => 'NPM tidak valid: lebih dari 10 digit (harus tepat 10 digit).'];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Validate NIK: required, strictly 16 ASCII digits [0-9] (no silent stripping).
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateNik(?string $raw): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            return ['valid' => false, 'value' => '', 'error' => 'NIK wajib diisi.'];
        }

        if (! preg_match(self::NIK_PATTERN, $clean)) {
            return ['valid' => false, 'value' => $clean, 'error' => 'NIK harus terdiri dari tepat 16 digit angka (0-9).'];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Validate email format and max length (150 chars).
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateEmail(?string $raw, bool $required = true): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => 'Alamat email wajib diisi.'];
        }

        if (strlen($clean) > 150 || filter_var($clean, FILTER_VALIDATE_EMAIL) === false) {
            return ['valid' => false, 'value' => $clean, 'error' => 'Format alamat email tidak valid atau melebihi 150 karakter.'];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Validate phone/mobile number using allowlist [0-9 + - space], 8..20 chars.
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validatePhone(?string $raw, bool $required = false, string $label = 'Nomor HP'): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => "{$label} wajib diisi."];
        }

        if (! preg_match(self::PHONE_PATTERN, $clean)) {
            return ['valid' => false, 'value' => $clean, 'error' => "{$label} hanya boleh berisi angka, spasi, +, atau - (8-20 karakter)."];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * B-32: validasi nomor HP seluler Indonesia. Menerima 08..., +628..., atau 628...
     * (spasi, titik, tanda hubung, dan kurung diabaikan) lalu dinormalisasi menjadi 08...
     * Panjang hasil 10-15 digit.
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateNoHpIndonesia(?string $raw, bool $required = true, string $label = 'Nomor HP'): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => "{$label} wajib diisi."];
        }

        $digits = preg_replace('/[\s.\-()]/', '', $clean);
        if (strpos($digits, '+62') === 0) {
            $digits = '0' . substr($digits, 3);
        } elseif (strpos($digits, '62') === 0) {
            $digits = '0' . substr($digits, 2);
        }

        if (! preg_match('/^08[1-9]\d{7,12}$/', $digits)) {
            return [
                'valid' => false,
                'value' => $clean,
                'error' => "{$label} harus nomor seluler Indonesia yang diawali 08 atau +628 (10-15 digit).",
            ];
        }

        return ['valid' => true, 'value' => $digits, 'error' => null];
    }

    /**
     * B-32: validasi URL profil LinkedIn (opsional). Menerima dengan/tanpa https:// dan www.,
     * lalu dinormalisasi menjadi https://www.linkedin.com/in/<nama>.
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateLinkedin(?string $raw, bool $required = false): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => 'URL LinkedIn wajib diisi.'];
        }

        if (strlen($clean) > 255
            || ! preg_match('~^(?:https?://)?(?:[a-z]{2,3}\.|www\.)?linkedin\.com/in/([A-Za-z0-9\-_%]{3,100})/?(?:[?#].*)?$~i', $clean, $m)) {
            return [
                'valid' => false,
                'value' => $clean,
                'error' => 'URL LinkedIn harus berupa tautan profil, contoh: https://www.linkedin.com/in/nama-anda',
            ];
        }

        return ['valid' => true, 'value' => 'https://www.linkedin.com/in/' . $m[1], 'error' => null];
    }

    /**
     * Validate IPK: decimal 0.00 - 4.00.
     *
     * @return array{valid: bool, value: float|null, error: string|null}
     */
    public static function validateIpk($raw, bool $required = false): array
    {
        $clean = str_replace(',', '.', trim((string) $raw));

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => null, 'error' => null];
            }

            return ['valid' => false, 'value' => null, 'error' => 'IPK wajib diisi.'];
        }

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $clean)) {
            return ['valid' => false, 'value' => null, 'error' => 'IPK harus berupa angka desimal yang valid (maksimal 2 angka di belakang koma).'];
        }

        $num = (float) $clean;
        if ($num < 0.0 || $num > 4.0) {
            return ['valid' => false, 'value' => null, 'error' => 'IPK harus berada pada rentang 0.00 sampai 4.00.'];
        }

        return ['valid' => true, 'value' => $num, 'error' => null];
    }

    /**
     * Validate Total SKS: integer 1 - 250.
     *
     * @return array{valid: bool, value: int|null, error: string|null}
     */
    public static function validateSks($raw, bool $required = false): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => null, 'error' => null];
            }

            return ['valid' => false, 'value' => null, 'error' => 'Total SKS wajib diisi.'];
        }

        if (! preg_match('/^\d{1,3}$/', $clean)) {
            return ['valid' => false, 'value' => null, 'error' => 'Total SKS harus berupa bilangan bulat positif.'];
        }

        $num = (int) $clean;
        if ($num < 1 || $num > 250) {
            return ['valid' => false, 'value' => null, 'error' => 'Total SKS harus berada pada rentang 1 sampai 250.'];
        }

        return ['valid' => true, 'value' => $num, 'error' => null];
    }

    /**
     * Validate YYYY-MM-DD date string strictly.
     *
     * @return array{valid: bool, value: string|null, error: string|null}
     */
    public static function validateDate(?string $raw, bool $required = false, string $label = 'Tanggal'): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => null, 'error' => null];
            }

            return ['valid' => false, 'value' => null, 'error' => "{$label} wajib diisi."];
        }

        if (! preg_match(self::DATE_PATTERN, $clean)) {
            return ['valid' => false, 'value' => null, 'error' => "Format {$label} tidak valid. Gunakan format YYYY-MM-DD."];
        }

        $dt = \DateTime::createFromFormat('Y-m-d', $clean);
        if (! $dt || $dt->format('Y-m-d') !== $clean) {
            return ['valid' => false, 'value' => null, 'error' => "{$label} bukan tanggal kalender yang valid."];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Validasi tanggal lahir mahasiswa dengan batas usia minimal (default 15 tahun)
     * dihitung dari tahun semester aktif.
     *
     * @return array{valid: bool, value: string|null, error: string|null, usia: int|null}
     */
    public static function validateTanggalLahir(?string $raw, int $tahunSemester, int $minAge = 15): array
    {
        $baseCheck = self::validateDate($raw, true, 'Tanggal Lahir');
        if (! $baseCheck['valid']) {
            return $baseCheck + ['usia' => null];
        }

        $tanggalLahir = (string) $baseCheck['value'];
        $tahunLahir = (int) substr($tanggalLahir, 0, 4);

        $usia = $tahunSemester - $tahunLahir;
        if ($usia < $minAge) {
            return [
                'valid' => false,
                'value' => $tanggalLahir,
                'error' => "Usia mahasiswa minimal {$minAge} tahun dihitung dari tahun semester aktif ({$tahunSemester}). Tanggal lahir yang dimasukkan ({$tanggalLahir}) belum memenuhi batas minimal.",
                'usia'  => $usia,
            ];
        }

        if ($usia > 100) {
            return [
                'valid' => false,
                'value' => $tanggalLahir,
                'error' => 'Tanggal lahir tidak valid.',
                'usia'  => $usia,
            ];
        }

        return [
            'valid' => true,
            'value' => $tanggalLahir,
            'error' => null,
            'usia'  => $usia,
        ];
    }

    /**
     * Validate display/person name (1..150 chars, no ASCII control chars).
     * Note: Allows valid punctuation like apostrophes (e.g. Ma'ruf); HTML escaping
     * is handled at output via esc().
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateNama(?string $raw, int $maxLength = 150): array
    {
        $clean = trim((string) (preg_replace('/[\s\x{00a0}\x{200b}]+/u', ' ', (string) $raw) ?? ''));

        if ($clean === '') {
            return ['valid' => false, 'value' => '', 'error' => 'Nama wajib diisi.'];
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $clean)) {
            return ['valid' => false, 'value' => '', 'error' => 'Nama mengandung karakter kontrol yang tidak diizinkan.'];
        }

        if (mb_strlen($clean, 'UTF-8') > $maxLength) {
            return ['valid' => false, 'value' => '', 'error' => "Nama maksimal {$maxLength} karakter."];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Apakah nilai sel akan ditafsirkan sebagai rumus (formula injection)?
     *
     * @param mixed $value
     */
    public static function isFormulaLike($value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $trimmed = ltrim($value, " \t\r\n\x0B\x00\u{00A0}\u{200B}");
        if ($trimmed === '') {
            return false;
        }

        return in_array($trimmed[0], self::FORMULA_PREFIXES, true);
    }

    /**
     * Validasi nama mahasiswa hasil impor: tolak rumus, lalu batasi ke huruf,
     * spasi, titik, apostrof, dan tanda hubung.
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateNamaMahasiswa(?string $raw, int $maxLength = 150): array
    {
        if (self::isFormulaLike((string) $raw)) {
            return ['valid' => false, 'value' => '', 'error' => 'Nama tidak boleh diawali karakter rumus (=, +, -, @).'];
        }

        $base = self::validateNama($raw, $maxLength);
        if (! $base['valid']) {
            return $base;
        }

        if (! preg_match(self::PERSON_NAME_PATTERN, $base['value']) || ! preg_match('/\p{L}/u', $base['value'])) {
            return ['valid' => false, 'value' => '', 'error' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.'];
        }

        return $base;
    }

    /**
     * Hitung jumlah baris data (tanpa header) terbanyak di antara sheet pada berkas
     * spreadsheet tanpa memuat seluruh isi berkas ke memori.
     *
     * @throws \Throwable bila berkas tidak dapat dibaca
     */
    public static function countSpreadsheetDataRows(string $path, string $readerType): int
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($readerType);
        $max    = 0;

        foreach ($reader->listWorksheetInfo($path) as $info) {
            $max = max($max, (int) ($info['totalRows'] ?? 0));
        }

        return max(0, $max - 1);
    }

    /**
     * Validate Graduate semester code allowlist.
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateKodeSemester(?string $raw, bool $required = true): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => 'Kode semester wajib diisi.'];
        }

        if (! preg_match(self::SEMESTER_CODE_PATTERN, $clean)) {
            return ['valid' => false, 'value' => $clean, 'error' => 'Format kode semester tidak valid.'];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Validate an uploaded file by extension allowlist, server-detected MIME type,
     * and maximum size in kilobytes.
     *
     * @param mixed    $file
     * @param string[] $allowedExts
     *
     * @return array{valid: bool, ext: string, mime: string, sizeKb: int, error: string|null}
     */
    public static function validateUploadedFile($file, array $allowedExts, int $maxSizeKb = 5120, string $label = 'Berkas'): array
    {
        if (! is_object($file) || ! method_exists($file, 'isValid') || ! $file->isValid()) {
            $errString = "{$label} tidak valid atau tidak dipilih.";
            if (is_object($file) && method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_INI_SIZE) {
                $errString = "Ukuran {$label} melebihi batas upload maksimal server PHP. Harap kompres berkas Anda.";
            } elseif (is_object($file) && method_exists($file, 'getErrorString') && $file->getErrorString() !== '') {
                $errString = (string) $file->getErrorString();
            }

            return ['valid' => false, 'ext' => '', 'mime' => '', 'sizeKb' => 0, 'error' => $errString];
        }

        $normalizedExts = array_values(array_unique(array_filter(array_map(
            static fn ($e): string => strtolower(trim((string) $e)),
            $allowedExts
        ))));

        // getExtension() dan getMimeType() sama-sama membaca isi berkas lewat finfo. Berkas sementara bisa
        // sudah tidak terbaca (mis. dihapus antivirus); perlakukan sebagai berkas tidak valid, bukan kesalahan sistem.
        $pesanTakTerbaca = "{$label} tidak dapat dibaca. Pastikan berkas tidak rusak lalu unggah ulang.";

        try {
            $ext = strtolower((string) $file->getExtension());
        } catch (\Throwable $e) {
            return ['valid' => false, 'ext' => '', 'mime' => '', 'sizeKb' => 0, 'error' => $pesanTakTerbaca];
        }

        if ($ext === '' || ! in_array($ext, $normalizedExts, true)) {
            return [
                'valid'  => false,
                'ext'    => $ext,
                'mime'   => '',
                'sizeKb' => 0,
                'error'  => 'Format file tidak diizinkan. Format yang diperbolehkan: ' . strtoupper(implode(', ', $normalizedExts)),
            ];
        }

        try {
            $mime = strtolower(trim((string) $file->getMimeType()));
        } catch (\Throwable $e) {
            return ['valid' => false, 'ext' => $ext, 'mime' => '', 'sizeKb' => 0, 'error' => $pesanTakTerbaca];
        }

        $allowedMimes = self::ALLOWED_MIME_BY_EXT[$ext] ?? [];
        if ($mime === '' || $allowedMimes === [] || ! in_array($mime, $allowedMimes, true)) {
            return [
                'valid'  => false,
                'ext'    => $ext,
                'mime'   => $mime,
                'sizeKb' => 0,
                'error'  => "Isi berkas tidak sesuai dengan format {$ext} yang diizinkan.",
            ];
        }

        $sizeKb = (int) round(((int) $file->getSize()) / 1024);
        if ($maxSizeKb > 0 && $sizeKb > $maxSizeKb) {
            $maxMbFormatted = number_format($maxSizeKb / 1024, 1);

            return [
                'valid'  => false,
                'ext'    => $ext,
                'mime'   => $mime,
                'sizeKb' => $sizeKb,
                'error'  => "Ukuran {$label} melebihi batas maksimal ({$maxMbFormatted} MB).",
            ];
        }

        return ['valid' => true, 'ext' => $ext, 'mime' => $mime, 'sizeKb' => $sizeKb, 'error' => null];
    }

    /**
     * Membersihkan teks (misalnya nama mahasiswa) agar aman dipakai sebagai nama file unduhan.
     *
     * Menghapus karakter yang tidak boleh ada di nama file Windows/Unix atau dapat merusak
     * header Content-Disposition (/ \ : * ? " < > | dan karakter kontrol), merapikan spasi,
     * dan membatasi panjang. Spasi dan huruf non-ASCII dipertahankan agar nama tetap terbaca.
     */
    public static function sanitizeDownloadName(?string $raw, string $fallback = 'Mahasiswa', int $maxLength = 100): string
    {
        $name = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', (string) $raw);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim((string) preg_replace('/\s+/u', ' ', $name), " .\t");

        if (mb_strlen($name, 'UTF-8') > $maxLength) {
            $name = rtrim(mb_substr($name, 0, $maxLength, 'UTF-8'));
        }

        return $name !== '' ? $name : $fallback;
    }

    /**
     * Nama berkas simpanan acak yang tidak dapat ditebak dari NPM/nama pemilik.
     * Contoh: skl_9f3ac2...e1.pdf (prefix + 32 karakter heksadesimal).
     */
    public static function randomStoredFileName(string $prefix, string $ext): string
    {
        $prefix = (string) preg_replace('/[^a-z0-9]/', '', strtolower($prefix));
        $ext    = (string) preg_replace('/[^a-z0-9]/', '', strtolower($ext));

        return ($prefix !== '' ? $prefix . '_' : '') . bin2hex(random_bytes(16)) . ($ext !== '' ? '.' . $ext : '');
    }

    /**
     * Potongan nama berkas yang aman: hanya [a-z0-9_], tanpa garis bawah ganda.
     */
    public static function fileNameSlug(?string $raw, string $fallback = 'berkas', int $maxLength = 60): string
    {
        // Lepas tanda aksen (ë -> e) secara konsisten di semua OS; karakter lain menjadi '_'.
        $ascii = (string) $raw;
        if (class_exists(\Normalizer::class)) {
            $ascii = (string) preg_replace('/\p{Mn}+/u', '', (string) \Normalizer::normalize($ascii, \Normalizer::FORM_D));
        }
        $slug  = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '_', $ascii));
        $slug  = trim(substr($slug, 0, $maxLength), '_');

        return $slug !== '' ? $slug : $fallback;
    }

    /**
     * Nama berkas SKL Resmi sesuai format yang diminta: SKL_Resmi_<npm>_<nama>_<waktu>.<ext>
     */
    public static function sklResmiFileName(string $npm, ?string $nama, int $timestamp, string $ext): string
    {
        $npm = (string) preg_replace('/[^0-9]/', '', $npm);
        $ext = (string) preg_replace('/[^a-z0-9]/', '', strtolower($ext));

        return 'SKL_Resmi_' . ($npm !== '' ? $npm : 'npm') . '_' . self::fileNameSlug($nama, 'mahasiswa') . '_' . date('YmdHis', $timestamp) . '.' . ($ext !== '' ? $ext : 'pdf');
    }

    /**
     * Private upload directory outside the web root for Graduate files.
     */
    public static function graduateUploadDir(string $subDir): string
    {
        $cleanSub = trim(str_replace(['..', '\\'], ['', '/'], $subDir), '/');

        return rtrim(WRITEPATH, "\\/") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'graduate' . DIRECTORY_SEPARATOR . $cleanSub . DIRECTORY_SEPARATOR;
    }

    /**
     * Resolve an uploaded Graduate file from private WRITEPATH storage first,
     * falling back to legacy FCPATH storage if present.
     */
    public static function resolveGraduateUploadPath(string $subDir, ?string $fileName): ?string
    {
        $baseName = basename((string) $fileName);
        if ($baseName === '' || preg_match('/[^a-zA-Z0-9_\.-]/', $baseName)) {
            return null;
        }

        $cleanSub = trim(str_replace(['..', '\\'], ['', '/'], $subDir), '/');
        $candidates = [
            self::graduateUploadDir($cleanSub) . $baseName,
            rtrim(FCPATH, "\\/") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'graduate' . DIRECTORY_SEPARATOR . $cleanSub . DIRECTORY_SEPARATOR . $baseName,
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Delete an uploaded Graduate file from both WRITEPATH and legacy FCPATH locations.
     */
    public static function deleteGraduateUploadFiles(string $subDir, ?string $fileName): void
    {
        $baseName = basename((string) $fileName);
        if ($baseName === '' || preg_match('/[^a-zA-Z0-9_\.-]/', $baseName)) {
            return;
        }

        $cleanSub = trim(str_replace(['..', '\\'], ['', '/'], $subDir), '/');
        $candidates = [
            self::graduateUploadDir($cleanSub) . $baseName,
            rtrim(FCPATH, "\\/") . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'graduate' . DIRECTORY_SEPARATOR . $cleanSub . DIRECTORY_SEPARATOR . $baseName,
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * B-38: Validasi URL form Tracer Study Lanjutan (bisa dari website YARSI, Google Form,
     * atau platform kuesioner online lainnya selama berupa URL HTTP/HTTPS yang valid).
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateTracerLanjutanUrl(?string $raw, bool $required = true): array
    {
        $clean = trim((string) $raw);

        if ($clean === '') {
            if (! $required) {
                return ['valid' => true, 'value' => '', 'error' => null];
            }

            return ['valid' => false, 'value' => '', 'error' => 'Tautan form Tracer Study Lanjutan wajib diisi.'];
        }

        if (preg_match('/[\x00-\x1F\x7F\s]/', $clean)) {
            return ['valid' => false, 'value' => '', 'error' => 'Tautan form tidak boleh mengandung spasi atau karakter kontrol.'];
        }

        if (mb_strlen($clean, 'UTF-8') > 500) {
            return ['valid' => false, 'value' => '', 'error' => 'Tautan form maksimal 500 karakter.'];
        }

        // Tolak skema eksplisit selain http/https (mis. javascript:, data:, file:, ftp:)
        if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $clean, $schemeMatch)) {
            $rawScheme = strtolower($schemeMatch[1]);
            if (! in_array($rawScheme, ['http', 'https'], true)) {
                return ['valid' => false, 'value' => '', 'error' => 'Tautan form harus menggunakan protokol HTTP atau HTTPS.'];
            }
        } else {
            $clean = 'https://' . ltrim($clean, '/');
        }

        if (! filter_var($clean, FILTER_VALIDATE_URL)) {
            return ['valid' => false, 'value' => '', 'error' => 'Format tautan form tidak valid.'];
        }

        $parts  = parse_url($clean);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['valid' => false, 'value' => '', 'error' => 'Tautan form harus menggunakan protokol HTTP atau HTTPS.'];
        }

        if ($host === '' || strpos($host, '.') === false || ! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host)) {
            return ['valid' => false, 'value' => '', 'error' => 'Domain pada tautan form tidak valid.'];
        }

        return ['valid' => true, 'value' => $clean, 'error' => null];
    }

    /**
     * Alias kompatibilitas untuk validateTracerLanjutanUrl().
     *
     * @return array{valid: bool, value: string, error: string|null}
     */
    public static function validateGoogleFormUrl(?string $raw, bool $required = true): array
    {
        return self::validateTracerLanjutanUrl($raw, $required);
    }
}
