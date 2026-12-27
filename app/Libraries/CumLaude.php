<?php

namespace App\Libraries;

/**
 * B-66 - Prediksi Wisudawan Cum Laude.
 *
 * Kriteria:
 * 1. Berstatus Wisudawan (pendaftaran_wisuda.status_wisudawan = 'DISETUJUI').
 * 2. IPK minimal 3,51.
 * 3. Jenis pendaftaran peserta didik baru (mahasiswa_terplot_sk_yudisium.status = 'baru').
 * 4. Masa studi <= 4 tahun (<= 48 bulan, dihitung dengan MasaStudi::hitungBulan).
 */
class CumLaude
{
    public const MIN_IPK            = 3.51;
    public const MAX_MASA_STUDI_BLN = 48; // 4 tahun

    /**
     * Daftar wisudawan yang memenuhi kriteria prediksi Cum Laude.
     *
     * @param int|null $idProdi null = semua program studi (Staf)
     *
     * @return list<array{npm: string, nama: string, prodi: string, kode_semester: string, ipk: float,
     *                    jenis_pendaftaran: string, tanggal_masuk: string|null, tanggal_yudisium: string|null,
     *                    tanggal_wisuda: string|null, bulan: int}>
     */
    public static function daftar(?int $idProdi, string $semester, string $cari = ''): array
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('pendaftaran_wisuda') || ! $db->tableExists('mahasiswa_terplot_sk_yudisium')) {
            return [];
        }

        $namaProdi = $db->tableExists('program_studi')
            ? array_column($db->table('program_studi')->select('id, nama')->get()->getResultArray(), 'nama', 'id')
            : [];

        $builder = $db->table('pendaftaran_wisuda p')
            ->select(
                'p.id, p.npm, p.nama, p.prodi AS prodi_pendaftaran, p.ipk, p.kode_semester, p.tanggal_wisuda, '
                . 't.status AS status_pendaftaran, t.tanggal_sk_yudisium, t.id_prodi AS prodi_sk, '
                . 'm.id_prodi AS prodi_mhs, m.angkatan'
            )
            ->join('mahasiswa_terplot_sk_yudisium t', 't.npm = p.npm', 'inner')
            ->join('mahasiswa m', 'm.npm = p.npm', 'left')
            ->where('p.status_wisudawan', 'DISETUJUI')
            ->orderBy('p.id', 'DESC');

        if ($idProdi !== null) {
            $builder->where(RekapKelulusan::kondisiProdi($idProdi), null, false);
        }
        if ($semester !== RekapKelulusan::SEMUA) {
            $builder->where('p.kode_semester', $semester);
        }
        if ($cari !== '') {
            $builder->groupStart()
                ->like('p.npm', $cari)
                ->orLike('p.nama', $cari)
                ->groupEnd();
        }

        $seen  = [];
        $hasil = [];

        foreach ($builder->get()->getResultArray() as $row) {
            $npm = trim((string) ($row['npm'] ?? ''));
            if ($npm === '' || isset($seen[$npm])) {
                continue;
            }
            $seen[$npm] = true;

            $ipk = self::parseIpk($row['ipk'] ?? null);
            if ($ipk === null || $ipk < self::MIN_IPK) {
                continue;
            }

            if (! self::isPesertaDidikBaru((string) ($row['status_pendaftaran'] ?? ''))) {
                continue;
            }

            $masuk    = MasaStudi::tanggalMasuk($row['angkatan'] ?? null, $npm);
            $yudisium = self::tanggalValid((string) ($row['tanggal_sk_yudisium'] ?? ''));
            $bulan    = MasaStudi::hitungBulan($masuk, $yudisium);

            if ($bulan === null || $bulan > self::MAX_MASA_STUDI_BLN) {
                continue;
            }

            $resolvedProdiId = (int) (($row['prodi_sk'] ?? 0) ?: ($row['prodi_mhs'] ?? 0));
            $prodiNama       = (string) ($namaProdi[$resolvedProdiId] ?? ($row['prodi_pendaftaran'] ?? ''));

            $hasil[] = [
                'npm'               => $npm,
                'nama'              => (string) ($row['nama'] ?? ''),
                'prodi'             => $prodiNama,
                'kode_semester'     => (string) ($row['kode_semester'] ?? ''),
                'ipk'               => $ipk,
                'jenis_pendaftaran' => 'Peserta Didik Baru',
                'tanggal_masuk'     => $masuk,
                'tanggal_yudisium'  => $yudisium,
                'tanggal_wisuda'    => self::tanggalValid((string) ($row['tanggal_wisuda'] ?? '')),
                'bulan'             => $bulan,
            ];
        }

        // Urutkan: IPK tertinggi -> masa studi tercepat -> nama A-Z
        usort($hasil, static function (array $a, array $b): int {
            if ($a['ipk'] !== $b['ipk']) {
                return $b['ipk'] <=> $a['ipk'];
            }
            if ($a['bulan'] !== $b['bulan']) {
                return $a['bulan'] <=> $b['bulan'];
            }
            return strcasecmp($a['nama'], $b['nama']);
        });

        return $hasil;
    }

    public static function parseIpk($raw): ?float
    {
        if ($raw === null) {
            return null;
        }
        $clean = str_replace(',', '.', trim((string) $raw));
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        return round((float) $clean, 2);
    }

    public static function isPesertaDidikBaru(string $status): bool
    {
        $norm = strtolower(trim($status));

        return in_array($norm, ['baru', 'peserta didik baru'], true);
    }

    private static function tanggalValid(string $tanggal): ?string
    {
        $tanggal = substr(trim($tanggal), 0, 10);

        return preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/', $tanggal) && strtotime($tanggal) !== false ? $tanggal : null;
    }
}
