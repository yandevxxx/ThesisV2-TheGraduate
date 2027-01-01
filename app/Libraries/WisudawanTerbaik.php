<?php

namespace App\Libraries;

/**
 * B-64 - Prediksi / Daftar Wisudawan Terbaik per Program Studi.
 *
 * Kriteria kandidat:
 * 1. Berstatus Wisudawan (pendaftaran_wisuda.status_wisudawan = 'DISETUJUI').
 * 2. Jenis pendaftaran peserta didik baru (mahasiswa_terplot_sk_yudisium.status = 'baru').
 * 3. Masa studi <= 4 tahun (<= 48 bulan, dihitung dengan MasaStudi::hitungBulan).
 * 4. Dipilih yang memiliki IPK tertinggi pada masing-masing program studi
 *    (bila terdapat lebih dari satu wisudawan dengan IPK tertinggi yang sama pada satu prodi,
 *    semuanya ditampilkan dan diurutkan berdasarkan masa studi tercepat lalu nama).
 */
class WisudawanTerbaik
{
    public const MAX_MASA_STUDI_BLN = 48; // 4 tahun

    /**
     * Daftar wisudawan terbaik per program studi.
     *
     * @param int|null $idProdi null = semua program studi (Staf)
     *
     * @return list<array{npm: string, nama: string, id_prodi: int, prodi: string, kode_semester: string,
     *                    ipk: float, jenis_pendaftaran: string, tanggal_masuk: string|null,
     *                    tanggal_yudisium: string|null, tanggal_wisuda: string|null, bulan: int, ipk_sama: bool}>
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

        // Kumpulkan semua kandidat yang memenuhi syarat per prodi terlebih dahulu
        // (agar pencarian $cari tidak mengubah penentuan IPK tertinggi per prodi).
        $seen         = [];
        $kandidatPer  = [];

        foreach ($builder->get()->getResultArray() as $row) {
            $npm = trim((string) ($row['npm'] ?? ''));
            if ($npm === '' || isset($seen[$npm])) {
                continue;
            }
            $seen[$npm] = true;

            $ipk = CumLaude::parseIpk($row['ipk'] ?? null);
            if ($ipk === null || $ipk <= 0.0) {
                continue;
            }

            if (! CumLaude::isPesertaDidikBaru((string) ($row['status_pendaftaran'] ?? ''))) {
                continue;
            }

            $masuk    = MasaStudi::tanggalMasuk($row['angkatan'] ?? null, $npm);
            $yudisium = self::tanggalValid((string) ($row['tanggal_sk_yudisium'] ?? ''));
            $bulan    = MasaStudi::hitungBulan($masuk, $yudisium);

            if ($bulan === null || $bulan > self::MAX_MASA_STUDI_BLN) {
                continue;
            }

            $resolvedProdiId = (int) (($row['prodi_sk'] ?? 0) ?: ($row['prodi_mhs'] ?? 0));
            $prodiNama       = trim((string) ($namaProdi[$resolvedProdiId] ?? ($row['prodi_pendaftaran'] ?? '')));
            $groupKey        = $resolvedProdiId > 0 ? 'id:' . $resolvedProdiId : 'nama:' . strtolower($prodiNama);

            $kandidatPer[$groupKey][] = [
                'npm'               => $npm,
                'nama'              => (string) ($row['nama'] ?? ''),
                'id_prodi'          => $resolvedProdiId,
                'prodi'             => $prodiNama,
                'kode_semester'     => (string) ($row['kode_semester'] ?? ''),
                'ipk'               => $ipk,
                'jenis_pendaftaran' => 'Peserta Didik Baru',
                'tanggal_masuk'     => $masuk,
                'tanggal_yudisium'  => $yudisium,
                'tanggal_wisuda'    => self::tanggalValid((string) ($row['tanggal_wisuda'] ?? '')),
                'bulan'             => $bulan,
                'ipk_sama'          => false,
            ];
        }

        // Pilih IPK tertinggi per prodi; jika ada lebih dari 1 wisudawan dengan IPK tertinggi yang sama,
        // semuanya masuk daftar terbaik dengan penanda ipk_sama = true.
        $hasil = [];
        foreach ($kandidatPer as $list) {
            $maxIpk  = max(array_column($list, 'ipk'));
            $terbaik = array_values(array_filter(
                $list,
                static fn (array $item): bool => abs($item['ipk'] - $maxIpk) < 0.0001
            ));
            $adaSeri = count($terbaik) > 1;
            foreach ($terbaik as $item) {
                $item['ipk_sama'] = $adaSeri;
                $hasil[]          = $item;
            }
        }

        // Terapkan filter pencarian (NPM / nama) setelah pemenang per prodi ditentukan
        $cari = trim($cari);
        if ($cari !== '') {
            $needle = mb_strtolower($cari, 'UTF-8');
            $hasil  = array_values(array_filter($hasil, static function (array $item) use ($needle): bool {
                $hay = mb_strtolower($item['npm'] . ' ' . $item['nama'], 'UTF-8');

                return mb_strpos($hay, $needle, 0, 'UTF-8') !== false;
            }));
        }

        // Urutkan: nama prodi A-Z -> IPK tertinggi -> masa studi tercepat -> nama A-Z
        usort($hasil, static function (array $a, array $b): int {
            $cmpProdi = strcasecmp($a['prodi'], $b['prodi']);
            if ($cmpProdi !== 0) {
                return $cmpProdi;
            }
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

    private static function tanggalValid(string $tanggal): ?string
    {
        $tanggal = substr(trim($tanggal), 0, 10);

        return preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/', $tanggal) && strtotime($tanggal) !== false ? $tanggal : null;
    }
}
