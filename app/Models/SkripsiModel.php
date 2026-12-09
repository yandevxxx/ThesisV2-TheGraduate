<?php 

namespace App\Models;



use CodeIgniter\Model;



class SkripsiModel extends Model 

{

    protected $table = "skripsi";

    protected $primaryKey = "id";

    protected $useAutoIncrement = true;

    protected $returnType = "array";

    protected $useSoftDeletes = false;

    protected $allowedFields = ['judul', 'sumber', 'sifat', 'npm', 'id_bidang', 'tanggal_skripsi', 'status', 'file_skripsi', 'tanggal_selesai_skripsi', 'kode_semester', 'jenis', 'klien', 'jumlah_penolakan_sidang'];

    protected $useTimestamps = false;



    
public function getSkripsiByNpm($npm)
{
    $db = \Config\Database::connect();

    $sql = "SELECT
        s.id,
        s.judul,
        s.sumber,
        s.sifat,
        s.npm,
        s.id_bidang,
        s.file_skripsi,
        s.jenis,
        s.klien,

        pr.sumber AS sumber_proposal,

        CASE
            WHEN pr.sumber = 'Dosen' THEN pr.nama_dosen_sumber
            WHEN pr.sumber = 'Eksternal' THEN pr.nama_institusi
            ELSE '-'
        END AS detail_sumber,

        pr.jenis_skripsi AS jenis_skripsi_proposal,

        b.inisial AS inisial_bidang,
        b.nama AS nama_bidang,

        s.status,

        d1.nama AS nama_p1,
        d2.nama AS nama_p2,
        dagama.nama AS nama_pagama,

        d1.inisial AS inisial_p1,
        d2.inisial AS inisial_p2,
        dagama.inisial AS inisial_pagama

    FROM skripsi AS s

    INNER JOIN bidang AS b
        ON b.id = s.id_bidang

    LEFT JOIN proposal AS pr
        ON pr.id = (
            SELECT MAX(p2.id)
            FROM proposal AS p2
            WHERE p2.npm = s.npm
              AND p2.kode_semester = s.kode_semester
              AND p2.status IN ('DITERIMA', 'REVISI')
        )

    LEFT JOIN pembimbing AS p1
        ON p1.id_skripsi = s.id
        AND p1.role = 'Pembimbing Ilmu 1'

    LEFT JOIN pembimbing AS p2
        ON p2.id_skripsi = s.id
        AND p2.role = 'Pembimbing Ilmu 2'

    LEFT JOIN pembimbing AS pagama
        ON pagama.id_skripsi = s.id
        AND pagama.role = 'Pembimbing Agama'

    LEFT JOIN dosen AS d1
        ON d1.id = p1.id_dosen

    LEFT JOIN dosen AS d2
        ON d2.id = p2.id_dosen

    LEFT JOIN dosen AS dagama
        ON dagama.id = pagama.id_dosen

    WHERE s.npm = ?";

    $result = $db->query($sql, [$npm]);

    return $result->getResultArray();
    }



    public function getAllSkripsiMahasiswa() {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, prodi.nama as nama_prodi, prodi.inisial as inisial_prodi,

        b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        inner join program_studi as prodi on prodi.id = m.id_prodi

        inner join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        inner join pembimbing as p3 on p3.id_skripsi = s.id

        inner join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        inner join dosen as d3 on d3.id = p3.id_dosen

        where 

        p1.role = "Pembimbing Ilmu 1" and

        p2.role = "Pembimbing Ilmu 2" and

        p3.role = "Pembimbing Agama" 

        order by s.tanggal_skripsi DESC';

        $result = $db->query($sql);

        return $result->getResultArray();

    }

    public function getAllSkripsiMahasiswaByKodeSemester($kodeSemester) {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, prodi.nama as nama_prodi, prodi.inisial as inisial_prodi,

        b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        inner join program_studi as prodi on prodi.id = m.id_prodi

        left join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        left join pembimbing as p3 on p3.id_skripsi = s.id

        left join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        left join dosen as d3 on d3.id = p3.id_dosen

        where 

        (p1.role = "Pembimbing Ilmu 1" or p1.id is null) and

        (p2.role = "Pembimbing Ilmu 2" or p2.id is null) and

        (p3.role = "Pembimbing Agama" or p3.id is null) and

        s.kode_semester = ?

        order by s.tanggal_skripsi DESC';

        $result = $db->query($sql, [$kodeSemester]);

        return $result->getResultArray();

    }



    public function getAllSkripsiMahasiswaByDateRange($dari, $hingga) {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, prodi.nama as nama_prodi, prodi.inisial as inisial_prodi,

        b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        inner join program_studi as prodi on prodi.id = m.id_prodi

        inner join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        inner join pembimbing as p3 on p3.id_skripsi = s.id

        inner join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        inner join dosen as d3 on d3.id = p3.id_dosen

        where 

        p1.role = "Pembimbing Ilmu 1" and

        p2.role = "Pembimbing Ilmu 2" and

        p3.role = "Pembimbing Agama" and

        s.tanggal_skripsi between ? and ?

        order by s.tanggal_skripsi DESC';

        $result = $db->query($sql, [$dari, $hingga]);

        return $result->getResultArray();

    }



    public function getSkripsiMahasiswaByProdi($idProdi) {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        inner join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        inner join pembimbing as p3 on p3.id_skripsi = s.id

        inner join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        inner join dosen as d3 on d3.id = p3.id_dosen

        where 

        m.id_prodi = ? and

        p1.role = "Pembimbing Ilmu 1" and

        p2.role = "Pembimbing Ilmu 2" and

        p3.role = "Pembimbing Agama" 

        order by s.tanggal_skripsi DESC';

        $result = $db->query($sql, [$idProdi]);

        return $result->getResultArray();

    }

    public function getSkripsiMahasiswaByProdiAndKodeSemester($idProdi, $kodeSemester) {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        left join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        left join pembimbing as p3 on p3.id_skripsi = s.id

        left join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        left join dosen as d3 on d3.id = p3.id_dosen

        where 

        m.id_prodi = ? and

        (p1.role = "Pembimbing Ilmu 1" or p1.role is null) and

        (p2.role = "Pembimbing Ilmu 2" or p2.role is null) and

        (p3.role = "Pembimbing Agama" or p3.role is null) and

        s.kode_semester = ?

        order by s.tanggal_skripsi DESC';

        $result = $db->query($sql, [$idProdi, $kodeSemester]);

        return $result->getResultArray();

    }

    public function getSkripsiMahasiswaByDateRange($idProdi, $dari, $hingga) {

        $db = \Config\Database::connect();

        $sql = 'SELECT s.*, m.nama as nama_mahasiswa, b.nama as nama_bidang, b.inisial as inisial_bidang, 

        d1.nama as nama_pembimbing1, d1.inisial as inisial_pembimbing1,

        d2.nama as nama_pembimbing2, d2.inisial as inisial_pembimbing2,

        d3.nama as nama_pembimbing_agama, d3.inisial as inisial_pembimbing_agama, mak.id as id_makalah, mak.file_makalah

        from skripsi as s

        left join makalah as mak on mak.npm = s.npm

        inner join bidang as b on b.id = s.id_bidang

        inner join mahasiswa as m on m.npm = s.npm

        inner join pembimbing as p1 on p1.id_skripsi = s.id

        left join pembimbing as p2 on p2.id_skripsi = s.id

        inner join pembimbing as p3 on p3.id_skripsi = s.id

        inner join dosen as d1 on d1.id = p1.id_dosen

        left join dosen as d2 on d2.id = p2.id_dosen

        inner join dosen as d3 on d3.id = p3.id_dosen

        where 

        m.id_prodi = ? and

        p1.role = "Pembimbing Ilmu 1" and

        p2.role = "Pembimbing Ilmu 2" and

        p3.role = "Pembimbing Agama" and

        s.tanggal_skripsi between ? and ?

        order by s.tanggal_skripsi DESC

        ';

        $result = $db->query($sql, [$idProdi, $dari, $hingga]);

        return $result->getResultArray();

    }



    public function getMahasiswaLastSkripsi($npm) {
        $db = \Config\Database::connect();
        $sql = "SELECT skr.* 
        FROM skripsi as skr
        inner join semester as sem on sem.kode = skr.kode_semester
        where skr.npm = ? and sem.status = 'AKTIF'";
        $result = $db->query($sql, [$npm]);
        $arraySkripsi = $result->getResultArray();

        if (count($arraySkripsi) == 0) {
            return null;
        }

        return $arraySkripsi[0];
    }



    
public function getDetailSkripsiById($idSkripsi)
{
    $db = \Config\Database::connect();

    $sql = "SELECT
        s.*,

        pr.sumber AS sumber_proposal,

        CASE
            WHEN pr.sumber = 'Dosen' THEN pr.nama_dosen_sumber
            WHEN pr.sumber = 'Eksternal' THEN pr.nama_institusi
            ELSE NULL
        END AS detail_sumber,

        pr.jenis_skripsi AS jenis_skripsi_proposal,
        pr.rekomendasi_jenis_skripsi AS rekomendasi_jenis,

        d1.nama AS nama_pembimbing1,
        d1.inisial AS inisial_pembimbing1,

        d2.nama AS nama_pembimbing2,
        d2.inisial AS inisial_pembimbing2,

        d3.nama AS nama_pembimbing3,
        d3.inisial AS inisial_pembimbing3,

        (
            SELECT COUNT(cb.id)
            FROM catatan_bimbingan AS cb
            WHERE cb.id_pembimbing = p1.id
            AND cb.status = 'DISETUJUI'
        ) AS total_bimbingan1,

        (
            SELECT COUNT(cb.id)
            FROM catatan_bimbingan AS cb
            WHERE cb.id_pembimbing = p2.id
            AND cb.status = 'DISETUJUI'
        ) AS total_bimbingan2,

        (
            SELECT COUNT(cb.id)
            FROM catatan_bimbingan AS cb
            WHERE cb.id_pembimbing = p3.id
            AND cb.status = 'DISETUJUI'
        ) AS total_bimbingan3

        FROM skripsi AS s

        LEFT JOIN proposal AS pr ON pr.id = (
            SELECT MAX(pro.id)
            FROM proposal AS pro
            WHERE pro.npm = s.npm
            AND pro.kode_semester = s.kode_semester
            AND pro.status IN ('DITERIMA', 'REVISI')
        )

        LEFT JOIN pembimbing AS p1
            ON p1.id_skripsi = s.id
            AND p1.role = 'Pembimbing Ilmu 1'

        LEFT JOIN pembimbing AS p2
            ON p2.id_skripsi = s.id
            AND p2.role = 'Pembimbing Ilmu 2'

        LEFT JOIN pembimbing AS p3
            ON p3.id_skripsi = s.id
            AND p3.role = 'Pembimbing Agama'

        LEFT JOIN dosen AS d1 ON d1.id = p1.id_dosen
        LEFT JOIN dosen AS d2 ON d2.id = p2.id_dosen
        LEFT JOIN dosen AS d3 ON d3.id = p3.id_dosen

        WHERE s.id = ?";

    return $db->query($sql, [$idSkripsi])->getRowArray();
}


    // [FITUR BARU] Mengambil Statistik Beban Kerja Dosen
    public function getStatistikBimbingan($idDosen) {
        $db = \Config\Database::connect();

        // 1. Hitung Mahasiswa Tahap Seminar Proposal (Proposal Diterima tapi belum ada SK Pembimbing/Skripsi)
        // Asumsi: Dosen menjadi 'dosen_usulan1' atau 'dosen_usulan2'
        $sqlSempro = "SELECT COUNT(id) as total FROM proposal
                      WHERE (dosen_usulan1 = ? OR dosen_usulan2 = ?)
                      AND status = 'DITERIMA'";
        $sempro = $db->query($sqlSempro, [$idDosen, $idDosen])->getRow()->total;

        // 2. Hitung Mahasiswa Tahap Prasidang (Sudah punya Skripsi & Pembimbing, sudah ajuin Prasidang, tapi belum Lulus Sidang)
        // Menggunakan tabel pembimbing untuk link ke dosen
        $sqlPrasidang = "SELECT COUNT(DISTINCT s.id) as total
                         FROM skripsi s
                         JOIN pembimbing p ON p.id_skripsi = s.id
                         JOIN seminar_prasidang sp ON sp.id_skripsi = s.id
                         WHERE p.id_dosen = ?
                         AND s.status != 'Lulus'
                         AND sp.status != 'DITOLAK'";
        $prasidang = $db->query($sqlPrasidang, [$idDosen])->getRow()->total;

        // 3. Hitung Mahasiswa Tahap Sidang (Sudah ajuin Sidang, belum lulus atau baru lulus periode ini)
        $sqlSidang = "SELECT COUNT(DISTINCT s.id) as total
                      FROM skripsi s
                      JOIN pembimbing p ON p.id_skripsi = s.id
                      JOIN sidang_skripsi ss ON ss.id_skripsi = s.id
                      WHERE p.id_dosen = ?
                      AND (s.status = 'Dalam Pengerjaan' OR s.status = 'Lulus')"; // Bisa disesuaikan jika hanya ingin yang aktif
        $sidang = $db->query($sqlSidang, [$idDosen])->getRow()->total;

        // Note: Logic di atas bisa tumpang tindih tergantung flow sistem (misal mhs prasidang pasti masuk sempro).
        // Logic ini mengasumsikan 'Tahap Terakhir' yang dicapai.
        
        return [
            'sempro' => $sempro,
            'prasidang' => $prasidang,
            'sidang' => $sidang,
            'total' => $sempro + $prasidang + $sidang
        ];
    }


    /**
     * Mengambil progres tahapan skripsi mahasiswa pada semester aktif.
     * current_step bernilai 1-9 dan checkbox dibuat kumulatif di view.
     */
    public function getThesisProgress($npm)
    {
        $skripsi = $this->getMahasiswaLastSkripsi($npm);

        if (!$skripsi) {
            return [
                'skripsi' => null,
                'current_step' => 0,
                'tahapan' => [
                    "Penyusunan", "Draft Proposal", "Jadwal Sempro", "Judul Final",
                    "Draft Prasidang", "Pra Sidang", "Draft Sidang", "Jadwal Sidang", "Sidang Akhir"
                ]
            ];
        }

        $db = \Config\Database::connect();
        $idSkripsi = $skripsi['id'];
        $kodeSemester = $skripsi['kode_semester'];

        // Proposal mahasiswa pada semester skripsi yang aktif.
        $proposal = $db->query(
            "SELECT * FROM proposal WHERE npm = ? AND kode_semester = ? ORDER BY id DESC LIMIT 1",
            [$npm, $kodeSemester]
        )->getRowArray();

        $hasDraftProposal = !empty($proposal['file_proposal']);
        // jika statusnya DITERIMA atau REVISI.
        $proposalAccepted = isset($proposal['status'])&& in_array($proposal['status'], ['DITERIMA', 'REVISI'], true);

        // Jadwal Sempro tersimpan melalui id_proposal.
        $hasSemproSchedule = false;
        if ($proposal) {
            $hasSemproSchedule = (bool) $db->query(
                "SELECT id FROM seminar_proposal WHERE id_proposal = ? LIMIT 1",
                [$proposal['id']]
            )->getRowArray();
        }

        // Pengajuan Prasidang.
        $pengajuanPrasidang = $db->query(
            "SELECT * FROM pengajuan_prasidang WHERE id_skripsi = ? ORDER BY id DESC LIMIT 1",
            [$idSkripsi]
        )->getRowArray();
        $hasDraftPrasidang = !empty($pengajuanPrasidang['file_draft']);
        $prasidangApproved = isset($pengajuanPrasidang['status']) && $pengajuanPrasidang['status'] === 'DISETUJUI';

        // Pelaksanaan / hasil Prasidang.
        $seminarPrasidang = $db->query(
            "SELECT * FROM seminar_prasidang WHERE id_skripsi = ? ORDER BY id DESC LIMIT 1",
            [$idSkripsi]
        )->getRowArray();
        $hasPrasidang = !empty($seminarPrasidang)
            && isset($seminarPrasidang['status'])
            && $seminarPrasidang['status'] !== 'TERTUNDA';

        // Pengajuan Sidang.
        $pengajuanSidang = $db->query(
            "SELECT * FROM pengajuan_sidang WHERE id_skripsi = ? ORDER BY id DESC LIMIT 1",
            [$idSkripsi]
        )->getRowArray();
        $hasDraftSidang = !empty($pengajuanSidang['file_draft_final']);
        $sidangApproved = isset($pengajuanSidang['status']) && $pengajuanSidang['status'] === 'DISETUJUI';

        // Jadwal dan hasil Sidang Skripsi.
        $sidang = $db->query(
            "SELECT * FROM sidang_skripsi WHERE id_skripsi = ? ORDER BY id DESC LIMIT 1",
            [$idSkripsi]
        )->getRowArray();
        $hasSidangSchedule = !empty($sidang['tanggal']);
        $sidangLulus = isset($sidang['status']) && $sidang['status'] === 'LULUS';

        // Tahap yang sudah tercapai. Progres bersifat kumulatif.
        $completed = [
            1 => true, // Data skripsi sudah terbentuk.
            2 => $hasDraftProposal,
            3 => $hasSemproSchedule,
            4 => $proposalAccepted,
            5 => $hasDraftPrasidang,
            6 => $hasPrasidang,
            7 => $hasDraftSidang,
            8 => $hasSidangSchedule,
            9 => $sidangLulus || (isset($skripsi['status']) && $skripsi['status'] === 'Lulus')
        ];

        // Cari tahap tertinggi yang tercapai secara berurutan.
        $currentStep = 0;
        for ($i = 1; $i <= 9; $i++) {
            if (!empty($completed[$i])) {
                $currentStep = $i;
            } else {
                break;
            }
        }

        return [
            'skripsi' => $skripsi,
            'current_step' => $currentStep,
            'tahapan' => [
                "Penyusunan", "Draft Proposal", "Jadwal Sempro", "Judul Final",
                "Draft Prasidang", "Pra Sidang", "Draft Sidang", "Jadwal Sidang", "Sidang Akhir"
            ],
            'progress_detail' => $completed
        ];
    }

}