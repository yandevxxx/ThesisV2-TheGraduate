<?php

namespace App\Libraries;

/**
 * Mahasiswa yang memilih seorang dosen di Biodata Wisuda, per peran.
 *
 * Biodata menyimpan nama dosen sebagai teks, jadi dosen yang login dikenali dari email akunnya
 * di tabel dosen (sama seperti saat login), lalu namanya dicocokkan tanpa membedakan huruf besar/kecil.
 */
class BimbinganDosen
{
    /** Kolom pendaftaran_wisuda => label peran. */
    public const PERAN = [
        'pembimbing1'      => 'Pembimbing Ilmu 1',
        'pembimbing2'      => 'Pembimbing Ilmu 2',
        'pembimbing_agama' => 'Pembimbing Agama',
        'dosen_penguji'    => 'Dosen Penguji Sidang',
    ];

    /** Baris tabel dosen milik akun yang login; null bila tidak ditemukan. */
    public static function dosenPengguna(array $userData): ?array
    {
        $email = trim((string) ($userData['email'] ?? ''));
        if ($email === '') {
            return null;
        }

        return \Config\Database::connect()->table('dosen')->where('email', $email)->get()->getRowArray();
    }

    /**
     * Jumlah mahasiswa per peran.
     *
     * @return array<string, int>
     */
    public static function hitung(string $namaDosen, string $semester): array
    {
        $jumlah = [];
        foreach (array_keys(self::PERAN) as $peran) {
            $jumlah[$peran] = self::builder($namaDosen, $peran, $semester)->countAllResults();
        }

        return $jumlah;
    }

    /**
     * Mahasiswa untuk satu peran, urut nama. Hanya kolom yang perlu dilihat dosen (tanpa NIK, alamat, atau HP).
     */
    public static function daftar(string $namaDosen, string $peran, string $semester): array
    {
        return self::builder($namaDosen, $peran, $semester)
            ->select('npm, nama, prodi, judul_skripsi, jenis_tugas_akhir, kode_semester, status_biodata, status_berkas, status_verifikasi, status_wisudawan, tanggal_wisuda')
            ->orderBy('nama', 'ASC')
            ->get()->getResultArray();
    }

    /** Status kelulusan mahasiswa dari sisi wisuda: label dan warna badge. */
    public static function statusWisuda(array $row): array
    {
        if (strtoupper((string) ($row['status_wisudawan'] ?? '')) === 'DISETUJUI') {
            return ['Wisudawan', 'success'];
        }
        $disetujui = static fn (string $k): bool => strtoupper((string) ($row[$k] ?? '')) === 'DISETUJUI';
        if (($disetujui('status_biodata') && $disetujui('status_berkas')) || $disetujui('status_verifikasi')) {
            return ['Calon Wisudawan', 'info'];
        }

        return ['Pendaftaran Wisuda', 'secondary'];
    }

    /** Apakah mahasiswa ini memilih dosen tersebut di salah satu peran (untuk akses berkas mahasiswa). */
    public static function membimbing(string $namaDosen, string $npm): bool
    {
        if (trim($namaDosen) === '' || trim($npm) === '') {
            return false;
        }
        foreach (array_keys(self::PERAN) as $peran) {
            if (self::builder($namaDosen, $peran, RekapKelulusan::SEMUA)->where('npm', $npm)->countAllResults() > 0) {
                return true;
            }
        }

        return false;
    }

    private static function builder(string $namaDosen, string $peran, string $semester)
    {
        if (! isset(self::PERAN[$peran])) {
            throw new \InvalidArgumentException('Peran dosen tidak dikenal: ' . $peran);
        }
        $db      = \Config\Database::connect();
        $builder = $db->table('pendaftaran_wisuda')
            // Biodata yang masih draf belum dikirim mahasiswa.
            ->where('status_biodata IS NOT NULL', null, false)
            ->where('status_biodata !=', 'DRAFT')
            ->where('LOWER(TRIM(' . $peran . ')) = ' . $db->escape(mb_strtolower(trim($namaDosen), 'UTF-8')), null, false);
        if ($semester !== RekapKelulusan::SEMUA) {
            $builder->where('kode_semester', $semester);
        }

        return $builder;
    }
}
