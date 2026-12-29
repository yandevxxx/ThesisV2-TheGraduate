<?php

namespace App\Models;

use CodeIgniter\Model;

class BeritaAcaraRubrikModel extends Model
{
    protected $table = 'rubrik_penilaian';
    protected $primaryKey = 'id_rubrik';
    protected $returnType = 'array';

    private function normalisasiPeran($peran)
    {
        return preg_replace(
            '/[^a-z0-9]/',
            '',
            strtolower(trim((string) $peran))
        );
    }

    private function aliasPeran($peran)
    {
        $alias = [
            'pembimbingilmu' => [
                'pembimbingilmu',
                'pembimbingilmu1',
                'pembimbingilmu2'
            ],
            'pembimbingilmu1' => [
                'pembimbingilmu',
                'pembimbingilmu1',
                'pembimbingilmu2'
            ],
            'pembimbingilmu2' => [
                'pembimbingilmu',
                'pembimbingilmu1',
                'pembimbingilmu2'
            ],
            'penguji' => [
                'penguji',
                'pengujiilmu',
                'dosenpenguji'
            ],
            'dosenpenguji' => [
                'penguji',
                'pengujiilmu',
                'dosenpenguji'
            ],
            'pengujiilmu' => [
                'penguji',
                'pengujiilmu',
                'dosenpenguji'
            ],
            'pembimbingagama' => [
                'pembimbingagama',
                'pengujiagama'
            ],
            'pengujiagama' => [
                'pembimbingagama',
                'pengujiagama'
            ],
            'klien' => [
                'klien',
                'klienmitra'
            ],
            'klienmitra' => [
                'klien',
                'klienmitra'
            ],
        ];

        $key = $this->normalisasiPeran($peran);

        return $alias[$key] ?? [$key];
    }

    /**
     * Mengambil konteks sidang dan mahasiswa.
     */
    public function getKonteksBeritaAcara($idSidang)
    {
        $db = \Config\Database::connect();

        return $db->table('sidang_skripsi ss')
            ->select([
                'ss.id AS id_sidang_skripsi',
                'ss.tanggal',
                'ss.ruangan',
                'ss.nomor_berita_acara',
                's.id AS id_skripsi',
                's.npm',
                's.jenis AS jenis_ta_lama',
                'm.nama AS nama_mahasiswa',
                'm.id_prodi',
                'ps.nama AS nama_prodi',
                'ps.inisial AS inisial_prodi',
                'm.id_jenis_tugas_akhir',
                'jta.nama_jenis_tugas_akhir',
                'jta.status AS status_jenis_tugas_akhir',
            ])
            ->join('skripsi s', 's.id = ss.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->join('program_studi ps', 'ps.id = m.id_prodi')
            ->join(
                'jenis_tugas_akhir jta',
                'jta.id_jenis_tugas_akhir = m.id_jenis_tugas_akhir',
                'left'
            )
            ->where('ss.id', $idSidang)
            ->get()
            ->getRowArray();
    }

    /**
     * Mengambil rubrik berdasarkan versi yang benar-benar
     * digunakan dalam penilaian sidang.
     */
    
public function getRubrikBeritaAcara($idSidang)
{
    $db = \Config\Database::connect();

    // 1. Ambil konteks sidang.
    $konteks = $this->getKonteksBeritaAcara($idSidang);

    if (!$konteks) {
        throw new \RuntimeException(
            'Data sidang atau mahasiswa tidak ditemukan.'
        );
    }

    if (strtoupper(trim($konteks['inisial_prodi'] ?? '')) !== 'TI') {
        throw new \RuntimeException(
            'Model ini hanya digunakan untuk Prodi TI.'
        );
    }

    // 2. Ambil versi rubrik yang benar-benar digunakan.
    $versiPenilaian = $db->table('penilaian_sidang_detail')
        ->select('id_versi')
        ->where('id_sidang_skripsi', $idSidang)
        ->groupBy('id_versi')
        ->get()
        ->getResultArray();

    if (empty($versiPenilaian)) {
        throw new \RuntimeException(
            'Belum ditemukan penilaian rubrik dinamis pada sidang ini.'
        );
    }

    if (count($versiPenilaian) > 1) {
        throw new \RuntimeException(
            'Sidang memiliki lebih dari satu versi rubrik.'
        );
    }

    $idVersi = (int) $versiPenilaian[0]['id_versi'];

    if ($idVersi <= 0) {
        throw new \RuntimeException('ID versi rubrik tidak valid.');
    }

    // 3. Ambil informasi versi rubrik.
    // Kolom berlaku_mulai hanya diambil jika memang tersedia.
    $fieldVersi = $db->getFieldNames('rubrik_versi');

    $selectVersi = [
        'rv.id_versi',
        'rv.id_rubrik',
        'rv.nomor_versi',
        'rv.nama_versi',
        'rv.status AS status_versi',
        'rp.id_jenis_tugas_akhir',
        'rp.nama_rubrik',
        'jta.nama_jenis_tugas_akhir',
        'jta.status AS status_jenis_tugas_akhir',
        'jta.id_prodi AS id_prodi_jenis_ta',
    ];

    if (in_array('berlaku_mulai', $fieldVersi, true)) {
        $selectVersi[] = 'rv.berlaku_mulai';
    }

    $versi = $db->table('rubrik_versi rv')
        ->select($selectVersi)
        ->join(
            'rubrik_penilaian rp',
            'rp.id_rubrik = rv.id_rubrik'
        )
        ->join(
            'jenis_tugas_akhir jta',
            'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir',
            'left'
        )
        ->where('rv.id_versi', $idVersi)
        ->get()
        ->getRowArray();

    if (!$versi) {
        throw new \RuntimeException(
            'Versi rubrik yang digunakan tidak ditemukan.'
        );
    }

    if (
        $versi['id_prodi_jenis_ta'] !== null
        && (int) $versi['id_prodi_jenis_ta'] !== (int) $konteks['id_prodi']
    ) {
        throw new \RuntimeException(
            'Rubrik tidak sesuai dengan program studi mahasiswa.'
        );
    }

    // 4. Ambil tingkat rubrik.
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // 5. Ambil konversi nilai.
    $konversi = $db->table('rubrik_konversi_nilai')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // 6. Ambil nilai penilaian yang tersimpan.
    $nilaiRows = $db->table('penilaian_sidang_detail')
    ->where('id_sidang_skripsi', $idSidang)
    ->where('id_versi', $idVersi)
    ->orderBy('id_detail', 'ASC')
    ->get()
    ->getResultArray();

    // 7. Ambil kelompok rubrik.
    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    $totalNilaiAkhir = 0;
    $totalBobot = 0;

    foreach ($kelompok as &$group) {
        // Peran penilai pada kelompok.
        $peranKelompok = $db->table('rubrik_kelompok_peran')
            ->select('peran_penilai')
            ->where('id_kelompok', $group['id_kelompok'])
            ->get()
            ->getResultArray();

        $group['peran_penilai'] = $peranKelompok;

        $daftarPeran = [];

        foreach ($peranKelompok as $peran) {
            $daftarPeran = array_merge(
                $daftarPeran,
                $this->aliasPeran($peran['peran_penilai'])
            );
        }

        $daftarPeran = array_unique($daftarPeran);

        // Ambil kriteria kelompok.
        $kriteriaList = $db->table('rubrik_kriteria')
            ->where('id_kelompok', $group['id_kelompok'])
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        $group['kriteria'] = [];

        $totalNilaiKelompok = 0;
        $totalBobotKelompok = 0;

        foreach ($kriteriaList as $kriteria) {
            $idKriteria = (int) $kriteria['id_kriteria'];

            // Deskripsi tingkat untuk setiap kriteria.
            $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                ->where('id_kriteria', $idKriteria)
                ->get()
                ->getResultArray();

            $deskripsiMap = [];

            foreach ($deskripsi as $item) {
                $deskripsiMap[$item['id_tingkat']] = $item['deskripsi'];
            }

            $kriteria['deskripsi_tingkat'] = $deskripsi;
            $kriteria['tingkat'] = [];

            foreach ($tingkat as $itemTingkat) {
                $idTingkat = $itemTingkat['id_tingkat'];

                $kriteria['tingkat'][] = array_merge(
                    $itemTingkat,
                    [
                        'deskripsi' => $deskripsiMap[$idTingkat] ?? ''
                    ]
                );
            }

            // Ambil nilai berdasarkan kriteria dan peran.
            $nilaiKriteria = [];

            foreach ($nilaiRows as $nilai) {
                if (
                    (int) $nilai['id_kriteria'] === $idKriteria
                    && in_array(
                        $this->normalisasiPeran($nilai['peran_penilai']),
                        $daftarPeran,
                        true
                    )
                ) {
                    $nilaiKriteria[] = $nilai;
                }
            }

            $kriteria['penilaian'] = $nilaiKriteria;

            // Rata-rata nilai penilai untuk kriteria ini.
            $nilaiValid = [];

            foreach ($nilaiKriteria as $nilai) {
                if (
                    $nilai['nilai'] !== null
                    && is_numeric($nilai['nilai'])
                ) {
                    $nilaiValid[] = (float) $nilai['nilai'];
                }
            }

            $rataRata = count($nilaiValid) > 0
                ? array_sum($nilaiValid) / count($nilaiValid)
                : null;

            $bobot = (float) ($kriteria['bobot_kriteria'] ?? 0);

            $kriteria['rata_rata_nilai'] = $rataRata;
            $kriteria['bobot_kriteria'] = $bobot;

            $kriteria['nilai_berbobot'] = $rataRata !== null
                ? round($rataRata * $bobot / 100, 4)
                : null;

            if ($rataRata !== null) {
                $totalNilaiKelompok += $rataRata * $bobot / 100;
                $totalBobotKelompok += $bobot;
            }

            $group['kriteria'][] = $kriteria;
        }

        $group['total_bobot_kriteria'] = $totalBobotKelompok;
        $group['nilai_kelompok'] = round($totalNilaiKelompok, 2);

        $group['nilai_kelompok_lengkap'] =
            abs($totalBobotKelompok - (float) $group['bobot']) < 0.0001;

        $totalNilaiAkhir += $totalNilaiKelompok;
        $totalBobot += $totalBobotKelompok;
    }

    unset($group);

    // 8. Konversi nilai berdasarkan konfigurasi database.
    $nilaiAkhir = round($totalNilaiAkhir, 2);
    $hasilKonversi = null;

    foreach ($konversi as $item) {
        if (
            $nilaiAkhir >= (float) $item['skor_min']
            && $nilaiAkhir <= (float) $item['skor_max']
        ) {
            $hasilKonversi = $item;
            break;
        }
    }

    // 9. Kembalikan seluruh data rubrik.
    return [
        'konteks' => $konteks,
        'versi' => $versi,
        'tingkat' => $tingkat,
        'kelompok' => $kelompok,
        'konversi' => $konversi,
        'nilai_rows' => $nilaiRows,
        'rekap' => [
            'nilai_akhir' => $nilaiAkhir,
            'total_bobot' => $totalBobot,
            'konversi' => $hasilKonversi,
            'lengkap' => abs($totalBobot - 100) < 0.0001,
        ],
    ];
}

/**
 * Mengambil rubrik khusus Publikasi Prodi TI.
 */
public function getRubrikPublikasiTI($idSidang)
{
    $rubrik = $this->getRubrikBeritaAcara($idSidang);

    $versi = $rubrik['versi'];

    if (
        strtoupper(trim($rubrik['konteks']['inisial_prodi'] ?? '')) !== 'TI'
        || (int) ($versi['id_jenis_tugas_akhir'] ?? 0) !== 3
    ) {
        throw new \RuntimeException(
            'Rubrik ini bukan rubrik Publikasi Prodi TI.'
        );
    }

    $kelompokWajib = [
        'Lembar Pembimbing',
        'Lembar Penguji Ilmu',
        'Lembar Penguji Agama',
    ];

    $kelompokTersedia = array_column(
        $rubrik['kelompok'],
        'nama_kelompok'
    );

    foreach ($kelompokWajib as $namaKelompok) {
        if (!in_array($namaKelompok, $kelompokTersedia, true)) {
            throw new \RuntimeException(
                'Kelompok rubrik ' . $namaKelompok . ' tidak ditemukan.'
            );
        }
    }

    return $rubrik;
}

}