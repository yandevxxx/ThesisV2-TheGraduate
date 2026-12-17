<?php

namespace App\Libraries;

/**
 * B-62 - Masa studi lulusan: dari tanggal masuk sampai tanggal SK Yudisium (B-09b).
 *
 * Lulusan = mahasiswa yang terdaftar di SK Yudisium, sama dengan angka "lulus" di dashboard (B-60).
 */
class MasaStudi
{
    /**
     * Tanggal mulai kuliah (bulan-hari). Sistem hanya menyimpan tahun angkatan, jadi tanggal masuk
     * = tanggal ini pada tahun angkatan. Ubah di sini bila kampus memakai tanggal lain.
     */
    public const AWAL_KULIAH = '09-01';

    /**
     * Lulusan beserta masa studinya, urut nama.
     *
     * @param int|null $idProdi null = semua program studi
     *
     * @return list<array{npm: string, nama: string, status: string, prodi: string, kode_semester: string,
     *                    tanggal_masuk: string|null, tanggal_yudisium: string|null, bulan: int|null}>
     */
    public static function daftar(?int $idProdi, string $semester, string $cari = ''): array
    {
        $db        = \Config\Database::connect();
        $namaProdi = array_column($db->table('program_studi')->select('id, nama')->get()->getResultArray(), 'nama', 'id');

        $builder = $db->table('mahasiswa_terplot_sk_yudisium t')
            ->select('t.npm, t.nama, t.status, t.kode_semester, t.tanggal_sk_yudisium, t.id_prodi AS prodi_sk, m.id_prodi AS prodi_mhs, m.angkatan')
            ->join('mahasiswa m', 'm.npm = t.npm', 'left')
            ->orderBy('t.nama', 'ASC');
        if ($idProdi !== null) {
            $builder->where(RekapKelulusan::kondisiProdi($idProdi), null, false);
        }
        if ($semester !== RekapKelulusan::SEMUA) {
            $builder->where('t.kode_semester', $semester);
        }
        if ($cari !== '') {
            $builder->groupStart()->like('t.npm', $cari)->orLike('t.nama', $cari)->groupEnd();
        }

        $hasil = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $masuk    = self::tanggalMasuk($row['angkatan'] ?? null, (string) $row['npm']);
            $yudisium = self::tanggalValid((string) ($row['tanggal_sk_yudisium'] ?? ''));
            $hasil[]  = [
                'npm'              => (string) $row['npm'],
                'nama'             => (string) $row['nama'],
                'status'           => (string) ($row['status'] ?? ''),
                'prodi'            => (string) ($namaProdi[(int) ($row['prodi_sk'] ?: $row['prodi_mhs'])] ?? ''),
                'kode_semester'    => (string) ($row['kode_semester'] ?? ''),
                'tanggal_masuk'    => $masuk,
                'tanggal_yudisium' => $yudisium,
                'bulan'            => self::hitungBulan($masuk, $yudisium),
            ];
        }

        return $hasil;
    }

    /**
     * @param list<array{bulan: int|null}> $daftar
     *
     * @return array{jumlah: int, dihitung: int, rata: int|null, tercepat: int|null, terlama: int|null}
     */
    public static function ringkas(array $daftar): array
    {
        $bulan = array_filter(array_column($daftar, 'bulan'), static fn ($b): bool => $b !== null);

        return [
            'jumlah'   => count($daftar),
            'dihitung' => count($bulan),
            'rata'     => $bulan === [] ? null : (int) round(array_sum($bulan) / count($bulan)),
            'tercepat' => $bulan === [] ? null : min($bulan),
            'terlama'  => $bulan === [] ? null : max($bulan),
        ];
    }

    /** Tahun angkatan dari data mahasiswa; bila tidak ada, dari digit ke-4 s.d. ke-7 NPM. */
    public static function tanggalMasuk($angkatan, string $npm): ?string
    {
        foreach ([(string) $angkatan, substr($npm, 3, 4)] as $tahun) {
            if (preg_match('/^(19|20)\d{2}$/', $tahun)) {
                return $tahun . '-' . self::AWAL_KULIAH;
            }
        }

        return null;
    }

    /** Selisih dalam bulan penuh; null bila salah satu tanggal kosong atau yudisium mendahului tanggal masuk. */
    public static function hitungBulan(?string $masuk, ?string $yudisium): ?int
    {
        if ($masuk === null || $yudisium === null || $yudisium < $masuk) {
            return null;
        }
        $selisih = (new \DateTimeImmutable($masuk))->diff(new \DateTimeImmutable($yudisium));

        return $selisih->y * 12 + $selisih->m;
    }

    public static function label(?int $bulan): string
    {
        if ($bulan === null) {
            return '-';
        }
        $tahun = intdiv($bulan, 12);
        $sisa  = $bulan % 12;

        return trim(($tahun > 0 ? $tahun . ' tahun ' : '') . ($sisa > 0 || $tahun === 0 ? $sisa . ' bulan' : ''));
    }

    private static function tanggalValid(string $tanggal): ?string
    {
        $tanggal = substr(trim($tanggal), 0, 10);

        return preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/', $tanggal) && strtotime($tanggal) !== false ? $tanggal : null;
    }
}
