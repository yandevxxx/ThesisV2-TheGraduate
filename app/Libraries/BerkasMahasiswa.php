<?php

namespace App\Libraries;

/**
 * B-70 s.d. B-76 - Berkas mahasiswa terplot di halaman Berkas Staf.
 *
 * Empat jenis diunggah manual oleh Staf (PDF); SKL diambil dari SKL resmi yang dikirim
 * lewat SKL Kelola, jadi di sini hanya bisa dilihat dan diunduh.
 */
class BerkasMahasiswa
{
    public const TABEL  = 'berkas_mahasiswa_staf';
    public const SUBDIR = 'berkas_mahasiswa';
    public const MAKS_KB = 5120;

    /** Urutan dan label dokumen di halaman (warna mengikuti tampilan awal). */
    public const DOKUMEN = [
        'berita_acara'        => ['label' => 'Berita Acara', 'color' => 'success'],
        'undangan'            => ['label' => 'Surat Undangan', 'color' => 'primary'],
        'surat_tugas'         => ['label' => 'Surat Tugas Pembimbing', 'color' => 'info'],
        'skl'                 => ['label' => 'SKL', 'color' => 'warning'],
        'surat_tugas_penguji' => ['label' => 'Surat Tugas Penguji', 'color' => 'danger'],
    ];

    /** Jenis yang diunggah Staf di halaman ini. */
    public const JENIS_UNGGAH = ['berita_acara', 'undangan', 'surat_tugas', 'surat_tugas_penguji'];

    public static function jenisDikenal(string $jenis): bool
    {
        return isset(self::DOKUMEN[$jenis]);
    }

    /**
     * Berkas yang tersedia per NPM: [npm => [jenis => ['file' => ..., 'diunggah' => ...]]].
     *
     * @param string[] $npms
     */
    public static function peta(array $npms): array
    {
        $npms = array_values(array_unique(array_filter(array_map('strval', $npms))));
        if ($npms === []) {
            return [];
        }
        $db   = \Config\Database::connect();
        $peta = [];
        if ($db->tableExists(self::TABEL)) {
            foreach ($db->table(self::TABEL)->whereIn('npm', $npms)->get()->getResultArray() as $row) {
                $peta[(string) $row['npm']][(string) $row['jenis']] = ['file' => (string) $row['file'], 'diunggah' => $row['updated_at'] ?? $row['created_at'] ?? null];
            }
        }
        if ($db->tableExists('pengajuan_skl')) {
            $rows = $db->table('pengajuan_skl')->select('npm, file_skl, dikirim_pada')
                ->whereIn('npm', $npms)->where('file_skl IS NOT NULL', null, false)->where('file_skl !=', '')
                ->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $peta[(string) $row['npm']]['skl'] = ['file' => (string) $row['file_skl'], 'diunggah' => $row['dikirim_pada'] ?? null];
            }
        }

        return $peta;
    }

    /** Nama file tersimpan untuk satu berkas; null bila belum diunggah. */
    public static function namaFile(string $npm, string $jenis): ?string
    {
        return self::peta([$npm])[$npm][$jenis]['file'] ?? null;
    }

    /** Lokasi file di server; null bila file fisiknya tidak ditemukan. */
    public static function lokasi(string $jenis, string $namaFile): ?string
    {
        return GraduateInputValidator::resolveGraduateUploadPath($jenis === 'skl' ? 'skl_resmi' : self::SUBDIR, $namaFile);
    }

    /** Menyimpan (atau mengganti) berkas unggahan Staf. File lama dihapus setelah yang baru tersimpan. */
    public static function simpan(string $npm, string $jenis, string $namaFile, string $namaAsli, int $ukuranKb, ?int $olehId): void
    {
        $db    = \Config\Database::connect();
        $lama  = $db->table(self::TABEL)->where(['npm' => $npm, 'jenis' => $jenis])->get()->getRowArray();
        $waktu = date('Y-m-d H:i:s');
        $data  = ['file' => $namaFile, 'nama_asli' => $namaAsli, 'ukuran_kb' => $ukuranKb, 'diunggah_oleh' => $olehId, 'updated_at' => $waktu];

        if ($lama === null) {
            $db->table(self::TABEL)->insert($data + ['npm' => $npm, 'jenis' => $jenis, 'created_at' => $waktu]);

            return;
        }
        $db->table(self::TABEL)->where('id', $lama['id'])->update($data);
        if ((string) $lama['file'] !== $namaFile) {
            GraduateInputValidator::deleteGraduateUploadFiles(self::SUBDIR, (string) $lama['file']);
        }
    }

    /** Nama file saat diunduh, mis. "Surat Tugas Penguji - 2099910001 - Rizky Pratama.pdf". */
    public static function namaUnduhan(string $jenis, string $npm, ?string $nama): string
    {
        return self::DOKUMEN[$jenis]['label'] . ' - ' . $npm . ' - ' . GraduateInputValidator::sanitizeDownloadName($nama) . '.pdf';
    }
}
