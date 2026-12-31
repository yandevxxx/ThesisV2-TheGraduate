<?php

namespace App\Models;



use CodeIgniter\Model;



class SidangSkripsiModel extends Model

{

    protected $table = "sidang_skripsi";

    protected $primaryKey = "id";

    protected $useAutoIncrement = true;

    protected $returnType = "array";

    protected $useSoftDeletes = false;

    protected $allowedFields = ['id_skripsi', 'tanggal', 'ruangan', 'ketua_sidang', 'dosen_penguji', 'total_nilai', 'grade', 'status', 'klien', 'nomor_berita_acara'];

    protected $useTimestamps = false;



    public function getSidangSkripsiByProdiAndKodeSemester($idProdi, $kode_semester)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT m.npm, m.nama AS nama_mahasiswa, s.judul, b.nama AS nama_bidang, b.inisial AS inisial_bidang,

        kli.inisial as inisial_klien, kli.instansi as instansi_klien, kli.id as id_klien,

        ss.*, 
        
        -- [BARU] Data Ketua Sidang
        ketua.nama as nama_ketua, ketua.inisial as inisial_ketua,

        penguji.nama as nama_penguji, penguji.inisial as inisial_penguji, 

        d1.nama AS nama_pembimbing1, d2.nama AS nama_pembimbing2, d3.nama as nama_pembimbing_agama, 

        d1.inisial AS inisial_pembimbing1, d2.inisial AS inisial_pembimbing2, d3.inisial as inisial_pembimbing_agama, 
        IFNULL(
            (SELECT NULLIF(count(ps.id), 0) FROM penilaian_sidang as ps where ps.id_sidang_skripsi = ss.id), 
            (SELECT count(psn.nilai) FROM penilaian_sidang_new as psn where psn.id_sidang_skripsi = ss.id)
        ) as jumlah_nilai_masuk

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s ON s.id = ss.id_skripsi

        INNER JOIN mahasiswa AS m ON m.npm = s.npm

        INNER JOIN bidang AS b ON b.id = s.id_bidang

        INNER JOIN pembimbing as p1 on p1.id_skripsi = s.id

        INNER JOIN pembimbing as p2 on p2.id_skripsi = s.id

        INNER JOIN pembimbing as p3 on p3.id_skripsi = s.id

        INNER JOIN dosen AS penguji ON penguji.id = ss.dosen_penguji

        -- [BARU] Join ke Dosen sebagai Ketua Sidang
        LEFT JOIN dosen AS ketua ON ketua.id = ss.ketua_sidang

        INNER JOIN dosen AS d1 ON d1.id = p1.id_dosen

        LEFT JOIN dosen AS d2 ON d2.id = p2.id_dosen

        INNER JOIN dosen AS d3 ON d3.id = p3.id_dosen

        left join klien as kli on kli.id = ss.klien

        WHERE m.id_prodi = ? and

        p1.role = 'Pembimbing Ilmu 1' and

        p2.role = 'Pembimbing Ilmu 2' and

        p3.role = 'Pembimbing Agama' and

        s.kode_semester = ?

        order by ss.tanggal DESC

        ";

        $result = $db->query($sql, [$idProdi, $kode_semester]);

        return $result->getResultArray();
    }


    public function getSidangSkripsiByKodeSemester($kode_semester)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT m.npm, m.nama AS nama_mahasiswa, s.judul, b.nama AS nama_bidang, b.inisial AS inisial_bidang,

        ss.*, penguji.nama as nama_penguji, penguji.inisial as inisial_penguji, 

        d1.nama AS nama_pembimbing1, d2.nama AS nama_pembimbing2, d3.nama as nama_pembimbing_agama, 

        d1.inisial AS inisial_pembimbing1, d2.inisial AS inisial_pembimbing2, d3.inisial as inisial_pembimbing_agama, 
        
        IFNULL(
            (SELECT NULLIF(count(ps.id), 0) FROM penilaian_sidang as ps where ps.id_sidang_skripsi = ss.id), 
            (SELECT count(psn.nilai) FROM penilaian_sidang_new as psn where psn.id_sidang_skripsi = ss.id)
        ) as jumlah_nilai_masuk,

        prodi.nama as nama_prodi, prodi.inisial as inisial_prodi

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s ON s.id = ss.id_skripsi

        INNER JOIN mahasiswa AS m ON m.npm = s.npm

        INNER JOIN bidang AS b ON b.id = s.id_bidang

        INNER JOIN pembimbing as p1 on p1.id_skripsi = s.id

        INNER JOIN pembimbing as p2 on p2.id_skripsi = s.id

        INNER JOIN pembimbing as p3 on p3.id_skripsi = s.id

        INNER JOIN dosen AS penguji ON penguji.id = ss.dosen_penguji

        INNER JOIN dosen AS d1 ON d1.id = p1.id_dosen

        LEFT JOIN dosen AS d2 ON d2.id = p2.id_dosen

        INNER JOIN dosen AS d3 ON d3.id = p3.id_dosen

        inner join program_studi as prodi on prodi.id = m.id_prodi

        WHERE

        p1.role = 'Pembimbing Ilmu 1' and

        p2.role = 'Pembimbing Ilmu 2' and

        p3.role = 'Pembimbing Agama' and

        s.kode_semester = ?

        order by ss.tanggal DESC

        ";

        $result = $db->query($sql, [$kode_semester]);

        return $result->getResultArray();
    }



    public function getSidangSkripsiByDateRange($idProdi, $dari, $hingga)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT m.npm, m.nama AS nama_mahasiswa, s.judul, b.nama AS nama_bidang, b.inisial AS inisial_bidang,

        ss.*, penguji.nama as nama_penguji, penguji.inisial as inisial_penguji, 

        d1.nama AS nama_pembimbing1, d2.nama AS nama_pembimbing2, d3.nama as nama_pembimbing_agama, 

        d1.inisial AS inisial_pembimbing1, d2.inisial AS inisial_pembimbing2, d3.inisial as inisial_pembimbing_agama

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s ON s.id = ss.id_skripsi

        INNER JOIN mahasiswa AS m ON m.npm = s.npm

        INNER JOIN bidang AS b ON b.id = s.id_bidang

        INNER JOIN pembimbing as p1 on p1.id_skripsi = s.id

        INNER JOIN pembimbing as p2 on p2.id_skripsi = s.id

        INNER JOIN pembimbing as p3 on p3.id_skripsi = s.id

        INNER JOIN dosen AS penguji ON penguji.id = ss.dosen_penguji

        INNER JOIN dosen AS d1 ON d1.id = p1.id_dosen

        LEFT JOIN dosen AS d2 ON d2.id = p2.id_dosen

        INNER JOIN dosen AS d3 ON d3.id = p3.id_dosen

        WHERE m.id_prodi = ? and

        p1.role = 'Pembimbing Ilmu 1' and

        p2.role = 'Pembimbing Ilmu 2' and

        p3.role = 'Pembimbing Agama' and

        ss.tanggal between ? and ?

        order by ss.tanggal DESC";

        $result = $db->query($sql, [$idProdi, $dari, $hingga]);

        return $result->getResultArray();
    }





    public function getSidangSkripsiByDosenOrKlienAndKodeSemester($idDosen, $kode_semester)
    {
        $db = \Config\Database::connect();

        $sql = "SELECT
        ss.*,

        m.nama AS nama_mahasiswa,

        s.judul,
        s.npm,
        s.kode_semester,
        
        m.nama AS nama_mahasiswa,
        m.id_prodi,
        s.judul,
        s.npm,
        s.kode_semester,

        b.nama AS nama_bidang,
        b.inisial AS inisial_bidang,

        p1.id_dosen AS id_pembimbing_1,
        p2.id_dosen AS id_pembimbing_2,
        p3.id_dosen AS id_pembimbing_agama,

        kli.id AS id_klien,

        COALESCE(
            NULLIF(
                TRIM((
                    SELECT pr.jenis_skripsi
                    FROM proposal pr
                    WHERE pr.npm = s.npm
                      AND pr.status = 'DITERIMA'
                      AND pr.kode_semester = s.kode_semester
                      AND pr.jenis_skripsi IS NOT NULL
                      AND TRIM(pr.jenis_skripsi) <> ''
                    ORDER BY pr.id DESC
                    LIMIT 1
                )),
                ''
            ),
            NULLIF(TRIM(s.jenis), ''),
            '-'
        ) AS jenis_tugas_akhir,

        NULLIF(
            (
                SELECT COUNT(ps.id)
                FROM penilaian_sidang ps
                WHERE ps.id_sidang_skripsi = ss.id
                  AND ps.id_dosen = ?
            ) = 0
            AND
            (
                SELECT COUNT(psn.nilai)
                FROM penilaian_sidang_new psn
                WHERE psn.id_sidang_skripsi = ss.id
                  AND psn.id_penilai = ?
            ) = 0
            AND
            (
                SELECT COUNT(psd.id_detail)
                FROM penilaian_sidang_detail psd
                WHERE psd.id_sidang_skripsi = ss.id
                  AND psd.id_penilai = ?
            ) = 0,
            1
        ) AS status_nilai

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s
            ON s.id = ss.id_skripsi

        INNER JOIN mahasiswa AS m
            ON m.npm = s.npm

        INNER JOIN bidang AS b
            ON b.id = s.id_bidang

        INNER JOIN pembimbing AS p1
            ON p1.id_skripsi = s.id

        INNER JOIN pembimbing AS p2
            ON p2.id_skripsi = s.id

        INNER JOIN pembimbing AS p3
            ON p3.id_skripsi = s.id

        LEFT JOIN klien AS kli
            ON kli.id = ss.klien

        WHERE
            (
                ss.dosen_penguji = ?
                OR p1.id_dosen = ?
                OR p2.id_dosen = ?
                OR p3.id_dosen = ?
                OR ss.klien = ?
            )

            AND p1.role = 'Pembimbing Ilmu 1'
            AND p2.role = 'Pembimbing Ilmu 2'
            AND p3.role = 'Pembimbing Agama'

            AND s.kode_semester = ?

        ORDER BY ss.tanggal DESC";

        $result = $db->query($sql, [
            $idDosen,
            $idDosen,
            $idDosen, // Tambahan untuk pemeriksaan penilaian dinamis.
            $idDosen,
            $idDosen,
            $idDosen,
            $idDosen,
            $idDosen,
            $kode_semester
        ]);

        return $result->getResultArray();
    }



    public function getSidangSkripsiByKlienAndKodeSemester($idKlien, $kode_semester)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT ss.*, 

        m.nama as nama_mahasiswa,

        s.judul, s.npm,

        b.nama AS nama_bidang, b.inisial AS inisial_bidang, 

        kli.id as kli_id

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s ON s.id = ss.id_skripsi

        inner join mahasiswa as m on m.npm = s.npm

        INNER JOIN bidang AS b ON b.id = s.id_bidang

        INNER JOIN pembimbing as p1 on p1.id_skripsi = s.id

        INNER JOIN pembimbing as p2 on p2.id_skripsi = s.id

        INNER JOIN pembimbing as p3 on p3.id_skripsi = s.id

        inner join klien as kli on kli.id = ss.klien

        WHERE kli.id = ? and s.kode_semester = ?      

        ORDER BY ss.tanggal DESC";

        $result = $db->query($sql, [$idKlien, $kode_semester]);

        return $result->getResultArray();
    }

    public function getSidangSkripsiByDosenDateRange($idDosen, $dari, $hingga)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT ss.*, 

        m.nama as nama_mahasiswa,

        s.judul, s.npm,

        b.nama AS nama_bidang, b.inisial AS inisial_bidang, 

        p1.id_dosen as id_pembimbing_1, 

        p2.id_dosen as id_pembimbing_2, 

        p3.id_dosen as id_pembimbing_agama,

        (select ps.status from penilaian_sidang as ps where ps.id_sidang_skripsi = ss.id and ps.id_dosen = ?) as status_nilai 

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s ON s.id = ss.id_skripsi

        inner join mahasiswa as m on m.npm = s.npm

        INNER JOIN bidang AS b ON b.id = s.id_bidang

        INNER JOIN pembimbing as p1 on p1.id_skripsi = s.id

        INNER JOIN pembimbing as p2 on p2.id_skripsi = s.id

        INNER JOIN pembimbing as p3 on p3.id_skripsi = s.id

        WHERE 

        (ss.dosen_penguji = ? or p1.id_dosen = ? or p2.id_dosen = ? or p3.id_dosen = ?) and

        p1.role = 'Pembimbing Ilmu 1' and

        p2.role = 'Pembimbing Ilmu 2' and

        p3.role = 'Pembimbing Agama' and

        ss.tanggal between ? and ?

        ORDER BY ss.tanggal DESC";

        $result = $db->query($sql, [$idDosen, $idDosen, $idDosen, $idDosen, $idDosen, $dari, $hingga]);

        return $result->getResultArray();
    }





    public function getDetailSidangSkripsiById($idSidang)
    {
        $db = \Config\Database::connect();

        $sql = "SELECT
                m.nama AS nama_mahasiswa,
                m.npm,

                pr.nama AS nama_prodi,
                pr.inisial AS inisial_prodi,

                s.judul,
                s.jenis AS jenis_skripsi,

                b.nama AS bidang,
                b.inisial AS inisial_bidang,

                ss.*,
                ss.tanggal AS tanggal_sidang,
                pengajuan.file_draft_final,
                pengajuan.file_form_bimbingan,
                pengajuan.file_persyaratan_sidang,

                COALESCE(
                NULLIF(TRIM(k.nama), ''),
                NULLIF(TRIM(s.klien), ''),
                '-'
            ) AS nama_klien,

            COALESCE(
                NULLIF(TRIM(k.instansi), ''),
                NULLIF(TRIM(s.klien), ''),
                '-'
            ) AS instansi_klien,

                -- Ketua Sidang
                ketua.id AS id_ketua_sidang,
                ketua.nama AS ketua_sidang_nama,
                ketua.inisial AS nip_ketua,

                -- Dosen Penguji
                penguji.id AS id_dosen_penguji,
                penguji.nama AS penguji,
                penguji.nama AS nama_penguji,
                penguji.inisial AS nip_penguji,

                -- Pembimbing Ilmu 1
                d1.id AS id_pembimbing1,
                d1.nama AS pembimbing1,
                d1.nama AS nama_pembimbing1,
                d1.inisial AS nip_pembimbing1,

                -- Pembimbing Ilmu 2
                d2.id AS id_pembimbing2,
                d2.nama AS pembimbing2,
                d2.nama AS nama_pembimbing2,
                d2.inisial AS nip_pembimbing2,

                -- Pembimbing Agama
                da.id AS id_pembimbing_agama,
                da.nama AS pembimbing_agama,
                da.nama AS nama_pembimbing_agama,
                da.inisial AS nip_pembimbing_agama,

                -- Reviewer Seminar Proposal
                CONCAT_WS(
                    ' / ',
                    NULLIF(reviewer1.nama, ''),
                    NULLIF(reviewer2.nama, '')
                ) AS nama_reviewer_sempro,

                -- Komentar Seminar Proposal
                prop.komentar AS komentar_sempro_1,
                prop.komentar_2 AS komentar_sempro_2,
                prop.status AS status_sempro,

                -- Informasi Seminar Prasidang
                sp.komentar_reviewer AS komentar_sempra,
                sp.rekomendasi_nilai AS rekomendasi_nilai,
                sp.status AS status_sempra,
                reviewer_sempra.nama AS nama_reviewer_sempra

            FROM sidang_skripsi ss

            JOIN skripsi s
                ON s.id = ss.id_skripsi

            JOIN mahasiswa m
                ON m.npm = s.npm

            LEFT JOIN program_studi pr
                ON pr.id = m.id_prodi

            LEFT JOIN bidang b
                ON b.id = s.id_bidang

            LEFT JOIN klien k
                ON k.id = ss.klien

            -- Ambil proposal yang sesuai dengan skripsi mahasiswa
            LEFT JOIN proposal prop
                ON prop.id = (
                    SELECT p2.id
                    FROM proposal p2
                    WHERE p2.npm = s.npm
                      AND p2.judul = s.judul
                      AND p2.kode_semester = s.kode_semester
                      AND p2.status = 'DITERIMA'
                    ORDER BY p2.id DESC
                    LIMIT 1
                )

            -- Ambil data seminar proposal terakhir
            LEFT JOIN seminar_proposal sempro
                ON sempro.id = (
                    SELECT sp2.id
                    FROM seminar_proposal sp2
                    WHERE sp2.id_proposal = prop.id
                    ORDER BY sp2.id DESC
                    LIMIT 1
                )

            LEFT JOIN dosen reviewer1
                ON reviewer1.id = sempro.dosen_penguji1

            LEFT JOIN dosen reviewer2
                ON reviewer2.id = sempro.dosen_penguji2

            -- Ambil seminar prasidang terakhir
            LEFT JOIN seminar_prasidang sp
                ON sp.id = (
                    SELECT sp3.id
                    FROM seminar_prasidang sp3
                    WHERE sp3.id_skripsi = s.id
                    ORDER BY sp3.id DESC
                    LIMIT 1
                )

            LEFT JOIN dosen reviewer_sempra
                ON reviewer_sempra.id = sp.dosen_reviewer

            LEFT JOIN dosen penguji
                ON penguji.id = ss.dosen_penguji

            LEFT JOIN dosen ketua
                ON ketua.id = ss.ketua_sidang

            LEFT JOIN pengajuan_sidang pengajuan
                ON pengajuan.id = (
                    SELECT ps.id
                    FROM pengajuan_sidang ps
                    WHERE ps.id_skripsi = s.id
                      AND ps.status = 'DISETUJUI'
                    ORDER BY ps.tanggal_pengajuan DESC, ps.id DESC
                    LIMIT 1
                )

            LEFT JOIN pembimbing p1
                ON p1.id_skripsi = s.id
                AND p1.role = 'Pembimbing Ilmu 1'

            LEFT JOIN dosen d1
                ON d1.id = p1.id_dosen

            LEFT JOIN pembimbing p2
                ON p2.id_skripsi = s.id
                AND p2.role = 'Pembimbing Ilmu 2'

            LEFT JOIN dosen d2
                ON d2.id = p2.id_dosen

            LEFT JOIN pembimbing pa
                ON pa.id_skripsi = s.id
                AND pa.role = 'Pembimbing Agama'

            LEFT JOIN dosen da
                ON da.id = pa.id_dosen

            WHERE ss.id = ?";

        $query = $db->query($sql, [$idSidang]);

        return $query->getResultArray();
    }






    public function getJadwalByNPM($npm)
    {
        $db = \Config\Database::connect();

        $sql = "SELECT
        ss.*,
        s.judul,

        penguji.nama AS nama_penguji,
        penguji.inisial AS inisial_penguji,

        d1.nama AS nama_pembimbing1,
        d1.inisial AS inisial_pembimbing1,

        d2.nama AS nama_pembimbing2,
        d2.inisial AS inisial_pembimbing2,

        d3.nama AS nama_pembimbing_agama,
        d3.inisial AS inisial_pembimbing_agama,

        COALESCE(
            NULLIF(TRIM(kli.instansi), ''),
            NULLIF(TRIM(s.klien), ''),
            '-'
        ) AS instansi_klien,

        COALESCE(
            NULLIF(TRIM(kli.inisial), ''),
            NULLIF(TRIM(s.klien), ''),
            '-'
        ) AS inisial_klien

        FROM sidang_skripsi AS ss

        INNER JOIN skripsi AS s
            ON s.id = ss.id_skripsi

        INNER JOIN pembimbing AS p1
            ON p1.id_skripsi = s.id

        INNER JOIN pembimbing AS p2
            ON p2.id_skripsi = s.id

        INNER JOIN pembimbing AS p3
            ON p3.id_skripsi = s.id

        INNER JOIN dosen AS penguji
            ON penguji.id = ss.dosen_penguji

        INNER JOIN dosen AS d1
            ON d1.id = p1.id_dosen

        LEFT JOIN dosen AS d2
            ON d2.id = p2.id_dosen

        INNER JOIN dosen AS d3
            ON d3.id = p3.id_dosen

        LEFT JOIN klien AS kli
            ON kli.id = ss.klien

        WHERE s.npm = ?
            AND p1.role = 'Pembimbing Ilmu 1'
            AND p2.role = 'Pembimbing Ilmu 2'
            AND p3.role = 'Pembimbing Agama'

        ORDER BY ss.tanggal ASC";

        $result = $db->query($sql, [$npm]);

        return $result->getResultArray();
    }




    public function getAllSidangSkripsiByProdiAndKodeSemester($id_prodi, $kode_semester)
    {

        $db = \Config\Database::connect();

        $sql = "SELECT mhs.nama as nama_mahasiswa, mhs.npm as npm,

        skri.judul as judul, skri.id as id_skripsi,

        ss.tanggal, ss.ruangan, ss.total_nilai, ss.grade, ss.status,

        penguji.inisial as inisial_penguji, penguji.nama as nama_penguji 

        from sidang_skripsi as ss

        inner join skripsi as skri on skri.id = ss.id_skripsi

        inner join mahasiswa as mhs on mhs.npm = skri.npm

        inner join dosen as penguji on penguji.id = ss.dosen_penguji

        where mhs.id_prodi = ? and skri.kode_semester = ?

        order by ss.tanggal DESC";

        $result = $db->query($sql, [$id_prodi, $kode_semester]);

        return $result->getResultArray();
    }




    public function getAllSidangSkripsiByKodeSemester($kode_semester)
    {
        $db = \Config\Database::connect();

        $sql = "SELECT
        mhs.nama AS nama_mahasiswa,
        mhs.npm AS npm,
        prodi.inisial AS inisial_prodi,
        prodi.nama AS nama_prodi,
        skri.judul AS judul,
        skri.id AS id_skripsi,
        ss.id AS id_sidang,
        ss.tanggal,
        ss.ruangan,
        ss.total_nilai,
        ss.grade,
        ss.status,
        ss.nomor_berita_acara,
        penguji.inisial AS inisial_penguji,
        penguji.nama AS nama_penguji,

        (
            SELECT COUNT(ps.id)
            FROM penilaian_sidang ps
            WHERE ps.id_sidang_skripsi = ss.id
        ) AS jumlah_nilai_lama,

        (
            SELECT COUNT(psn.nilai)
            FROM penilaian_sidang_new psn
            WHERE psn.id_sidang_skripsi = ss.id
        ) AS jumlah_nilai_baru

    FROM sidang_skripsi AS ss

    INNER JOIN skripsi AS skri
        ON skri.id = ss.id_skripsi

    INNER JOIN mahasiswa AS mhs
        ON mhs.npm = skri.npm

    INNER JOIN program_studi AS prodi
        ON prodi.id = mhs.id_prodi

    INNER JOIN dosen AS penguji
        ON penguji.id = ss.dosen_penguji

    WHERE skri.kode_semester = ?

    ORDER BY ss.tanggal DESC";

        $result = $db->query($sql, [$kode_semester]);

        return $result->getResultArray();
    }



    public function getAllSidangSkripsiByFakultasAndKodeSemester($id_fakultas, $kode_semester)
    {
        $db = \Config\Database::connect();

        $sql = "SELECT
        mhs.nama AS nama_mahasiswa,
        mhs.npm AS npm,
        prodi.inisial AS inisial_prodi,
        prodi.nama AS nama_prodi,
        skri.judul AS judul,
        skri.id AS id_skripsi,
        ss.id AS id_sidang,
        ss.tanggal,
        ss.ruangan,
        ss.total_nilai,
        ss.grade,
        ss.status,
        penguji.inisial AS inisial_penguji,
        penguji.nama AS nama_penguji,
        ketua.inisial AS inisial_ketua,
        ketua.nama AS nama_ketua
    FROM sidang_skripsi AS ss
    INNER JOIN skripsi AS skri
        ON skri.id = ss.id_skripsi
    INNER JOIN mahasiswa AS mhs
        ON mhs.npm = skri.npm
    INNER JOIN program_studi AS prodi
        ON prodi.id = mhs.id_prodi
    INNER JOIN dosen AS penguji
        ON penguji.id = ss.dosen_penguji
    LEFT JOIN dosen AS ketua
        ON ketua.id = ss.ketua_sidang
    WHERE prodi.id_fakultas = ?
        AND skri.kode_semester = ?
    ORDER BY ss.tanggal DESC";

        $result = $db->query($sql, [$id_fakultas, $kode_semester]);

        return $result->getResultArray();
    }


    /**
     * Cek apakah jadwal bentrok dengan jadwal lain yang sudah ada.
     * Mengembalikan true jika bentrok, false jika aman.
     * * @param string $tanggal Waktu mulai sidang (format Y-m-d H:i:s)
     * @param string $ruangan Nama ruangan
     * @param int $dosenPenguji ID Dosen Penguji
     * @param int|null $excludeId ID Sidang yang sedang diedit (opsional, agar tidak bentrok dengan diri sendiri saat update)
     */
    /**
     * Cek Bentrok LENGKAP (Ruangan & Semua Dosen terlibat).
     */
    public function isJadwalBentrok($tanggal, $ruangan, $dosenPengujiBaru, $ketuaSidangBaru, $idSkripsiBaru, $excludeIdSidang = null)
    {
        $db = \Config\Database::connect();
        $durasiMenit = 90;

        $waktuMulaiBaru = strtotime($tanggal);
        $waktuSelesaiBaru = $waktuMulaiBaru + ($durasiMenit * 60);

        // --- KUMPULKAN ORANG DI JADWAL BARU ---
        $participantsBaru = [];
        if ($dosenPengujiBaru) $participantsBaru[] = $dosenPengujiBaru;
        if ($ketuaSidangBaru) $participantsBaru[] = $ketuaSidangBaru; // <--- Cek Ketua juga

        // Ambil Pembimbing
        $queryPembimbing = $db->table('pembimbing')
            ->select('id_dosen')
            ->where('id_skripsi', $idSkripsiBaru)
            ->get()
            ->getResultArray();

        foreach ($queryPembimbing as $pem) {
            if ($pem['id_dosen'] != null) $participantsBaru[] = $pem['id_dosen'];
        }

        // --- AMBIL JADWAL EKSISTING ---
        $hariH = date('Y-m-d', $waktuMulaiBaru);
        $builder = $this->builder();
        $builder->select('id, id_skripsi, tanggal, ruangan, dosen_penguji, ketua_sidang'); // Ambil ketua_sidang lama
        $builder->like('tanggal', $hariH, 'after');

        if ($excludeIdSidang) {
            $builder->where('id !=', $excludeIdSidang);
        }

        $existingSchedules = $builder->get()->getResultArray();

        // --- LOOP CHECK ---
        foreach ($existingSchedules as $jadwal) {
            $existingStart = strtotime($jadwal['tanggal']);
            $existingEnd = $existingStart + ($durasiMenit * 60);

            if ($waktuMulaiBaru < $existingEnd && $waktuSelesaiBaru > $existingStart) {

                // Cek Ruangan
                $ruanganBaruNorm = strtolower(str_replace(['ruang ', 'ruangan '], '', strtolower($ruangan)));
                $ruanganLamaNorm = strtolower(str_replace(['ruang ', 'ruangan '], '', strtolower($jadwal['ruangan'])));

                if (trim($ruanganBaruNorm) == trim($ruanganLamaNorm)) {
                    return "Bentrok Ruangan: " . $jadwal['ruangan'] . " sudah terpakai.";
                }

                // Cek Personil (Sekarang termasuk Ketua Sidang)
                $participantsLama = [];
                if ($jadwal['dosen_penguji']) $participantsLama[] = $jadwal['dosen_penguji'];
                if ($jadwal['ketua_sidang']) $participantsLama[] = $jadwal['ketua_sidang']; // <--- Masukkan Ketua Lama

                $queryPembimbingLama = $db->table('pembimbing')->select('id_dosen')->where('id_skripsi', $jadwal['id_skripsi'])->get()->getResultArray();
                foreach ($queryPembimbingLama as $pemLama) {
                    if ($pemLama['id_dosen'] != null) $participantsLama[] = $pemLama['id_dosen'];
                }

                $bentrokOrang = array_intersect($participantsBaru, $participantsLama);

                if (!empty($bentrokOrang)) {
                    $idDosenBentrok = reset($bentrokOrang);
                    $dosen = $db->table('dosen')->getWhere(['id' => $idDosenBentrok])->getRowArray();
                    $namaDosen = $dosen ? $dosen['nama'] : 'Dosen';
                    return "Bentrok Dosen: " . $namaDosen . " sibuk di jadwal lain (sebagai Ketua/Penguji/Pembimbing).";
                }
            }
        }
        return false;
    }
}
