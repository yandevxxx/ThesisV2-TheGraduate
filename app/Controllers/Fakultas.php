<?php

namespace App\Controllers;

use App\Libraries\AccessControl;

class Fakultas extends BaseController
{
    protected $kalenderSkripsiModel;
    protected $skripsiModel;
    protected $proposalModel;
    protected $dosenModel;
    protected $bidangModel;
    protected $makalahModel;
    protected $mahasiswaModel;
    protected $prodiModel;
    protected $sidangSkripsiModel;
    protected $pembimbingModel;
    protected $penilaianSidangModel;
    protected $semesterModel;
    protected $akunModel;
    protected $fakultasModel;
    protected $penilaianSidangNewModel;
    protected $penilaianSidangParamModel;
    protected $dashboardModel;
    protected $semproModel;


    // MODE TESTING EMAIL
// true  = email hanya dikirim ke alamat testing
// false = email dikirim ke mahasiswa aktif sesuai prodi
private $modeTestingEmail = true;

private $emailTesting = 'khansanabilah541@gmail.com';


    public function __construct()
    {
        $this->kalenderSkripsiModel = new \App\Models\KalenderSkripsiModel();
        $this->skripsiModel = new \App\Models\SkripsiModel();
        $this->proposalModel = new \App\Models\ProposalModel();
        $this->dosenModel = new \App\Models\DosenModel();
        $this->bidangModel = new \App\Models\BidangModel();
        $this->makalahModel = new \App\Models\MakalahModel();
        $this->mahasiswaModel = new \App\Models\MahasiswaModel();
        $this->prodiModel = new \App\Models\ProgramStudiModel();
        $this->sidangSkripsiModel = new \App\Models\SidangSkripsiModel();
        $this->pembimbingModel = new \App\Models\PembimbingModel();
        $this->penilaianSidangModel = new \App\Models\PenilaianSidangModel();
        $this->semesterModel = new \App\Models\SemesterModel();
        $this->akunModel = new \App\Models\AkunModel();
        $this->fakultasModel = new \App\Models\FakultasModel();
        $this->penilaianSidangNewModel = new \App\Models\PenilaianSidangNewModel();
        $this->penilaianSidangParamModel = new \App\Models\PenilaianSidangParamModel();
        $this->dashboardModel = new \App\Models\DashboardModel();
        $this->semproModel = new \App\Models\SeminarProposalModel();
    }

    public function dashboard()

    {

         

        $db = \Config\Database::connect();
        $id_ti = 1;
        $id_pdsi = 2;

        // ==========================================================
        // A. LOGIKA DROPDOWN SEMESTER
        // ==========================================================
        $list_semester = $db->table('semester')->orderBy('kode', 'DESC')->get()->getResultArray();
        $selected_semester = $this->request->getVar('filter_semester');

        // Default semester aktif jika belum dipilih
        if (empty($selected_semester)) {
            $sem_aktif = $db->table('semester')->where('status', 'AKTIF')->get()->getRow();
            $selected_semester = ($sem_aktif) ? $sem_aktif->kode : ($list_semester[0]['kode'] ?? null);
        }

        // ==========================================================
        // FUNGSI BANTUAN: SORTING A-Z (INISIAL/NAMA)
        // ==========================================================
        // Kita taruh sini biar bisa dipake sama semua grafik di bawah
        $sort_az = function ($a, $b) {
            $nameA = !empty($a['inisial']) ? $a['inisial'] : $a['nama'];
            $nameB = !empty($b['inisial']) ? $b['inisial'] : $b['nama'];
            return strcasecmp($nameA, $nameB);
        };

        // ==========================================================
        // B. DATA PIE CHART  - Status TA)
        // ==========================================================

        // --- 1. PRODI TI ---
        $builderTiSempro = $db->table('seminar_proposal')
            ->join('proposal', 'proposal.id = seminar_proposal.id_proposal')
            ->join('mahasiswa', 'mahasiswa.npm = proposal.npm')
            ->where('mahasiswa.id_prodi', $id_ti);
        if ($selected_semester) $builderTiSempro->where('proposal.kode_semester', $selected_semester);
        $ti_sempro = $builderTiSempro->countAllResults();

        $builderTiPrasidang = $db->table('seminar_prasidang')
            ->join('skripsi', 'skripsi.id = seminar_prasidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_ti);
        if ($selected_semester) $builderTiPrasidang->where('skripsi.kode_semester', $selected_semester);
        $ti_prasidang = $builderTiPrasidang->countAllResults();

        $builderTiSidang = $db->table('sidang_skripsi')
            ->join('skripsi', 'skripsi.id = sidang_skripsi.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_ti);
        if ($selected_semester) $builderTiSidang->where('skripsi.kode_semester', $selected_semester);
        $ti_sidang = $builderTiSidang->countAllResults();

        // --- 2. PRODI PdSI ---
        $builderPdsiSempro = $db->table('seminar_proposal')->join('proposal', 'proposal.id = seminar_proposal.id_proposal')->join('mahasiswa', 'mahasiswa.npm = proposal.npm')->where('mahasiswa.id_prodi', $id_pdsi);
        if ($selected_semester) $builderPdsiSempro->where('proposal.kode_semester', $selected_semester);
        $pdsi_sempro = $builderPdsiSempro->countAllResults();

        $builderPdsiPrasidang = $db->table('seminar_prasidang')->join('skripsi', 'skripsi.id = seminar_prasidang.id_skripsi')->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')->where('mahasiswa.id_prodi', $id_pdsi);
        if ($selected_semester) $builderPdsiPrasidang->where('skripsi.kode_semester', $selected_semester);
        $pdsi_prasidang = $builderPdsiPrasidang->countAllResults();

        $builderPdsiSidang = $db->table('sidang_skripsi')->join('skripsi', 'skripsi.id = sidang_skripsi.id_skripsi')->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')->where('mahasiswa.id_prodi', $id_pdsi);
        if ($selected_semester) $builderPdsiSidang->where('skripsi.kode_semester', $selected_semester);
        $pdsi_sidang = $builderPdsiSidang->countAllResults();


        // ==========================================================
        // C. DATA BAR CHART  - Beban Pembimbing)
        // ==========================================================

        // --- 1. Beban Dosen TI ---
        $queryBarTI = $db->table('dosen')
            ->select('dosen.inisial, dosen.nama, COUNT(pembimbing.id) as jumlah_bimbingan')
            ->join('pembimbing', 'pembimbing.id_dosen = dosen.id')
            ->join('skripsi', 'skripsi.id = pembimbing.id_skripsi')
            ->where('dosen.id_prodi', $id_ti)
            ->where('skripsi.kode_semester', $selected_semester)
            ->groupBy('dosen.id')
            // ->orderBy('jumlah_bimbingan', 'DESC') // <-- HAPUS INI (Karna minta urut Abjad)
            ->orderBy('dosen.inisial', 'ASC')        // <-- GANTI JADI INI
            ->get()->getResultArray();

        // URUTKAN LAGI PAKAI PHP BIAR PASTI (Inisial/Nama)
        usort($queryBarTI, $sort_az);

        $label_dosen_ti = [];
        $value_dosen_ti = [];
        foreach ($queryBarTI as $row) {
            $label_dosen_ti[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_dosen_ti[] = $row['jumlah_bimbingan'];
        }

        // --- 2. Beban Dosen PdSI ---
        $queryBarPdSI = $db->table('dosen')
            ->select('dosen.inisial, dosen.nama, COUNT(pembimbing.id) as jumlah_bimbingan')
            ->join('pembimbing', 'pembimbing.id_dosen = dosen.id')
            ->join('skripsi', 'skripsi.id = pembimbing.id_skripsi')
            ->where('dosen.id_prodi', $id_pdsi)
            ->where('skripsi.kode_semester', $selected_semester)
            ->groupBy('dosen.id')
            // ->orderBy('jumlah_bimbingan', 'DESC') // <-- HAPUS INI
            ->orderBy('dosen.inisial', 'ASC')        // <-- GANTI JADI INI
            ->get()->getResultArray();

        // URUTKAN LAGI PAKAI PHP BIAR PASTI
        usort($queryBarPdSI, $sort_az);

        $label_dosen_pdsi = [];
        $value_dosen_pdsi = [];
        foreach ($queryBarPdSI as $row) {
            $label_dosen_pdsi[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_dosen_pdsi[] = $row['jumlah_bimbingan'];
        }

        // ==========================================================
        // D. DATA BAR CHART  - Beban Reviewer Sempro)
        // ==========================================================

        // --- 1. Reviewer Sempro TI ---
        $data_reviewer_ti = $this->dashboardModel->getBebanReviewerSempro($selected_semester, $id_ti);
        usort($data_reviewer_ti, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_reviewer_ti = [];
        $value_reviewer_ti = [];
        foreach ($data_reviewer_ti as $row) {
            $label_reviewer_ti[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_reviewer_ti[] = $row['jumlah_uji'];
        }

        // --- 2. Reviewer Sempro PdSI ---
        $data_reviewer_pdsi = $this->dashboardModel->getBebanReviewerSempro($selected_semester, $id_pdsi);
        usort($data_reviewer_pdsi, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_reviewer_pdsi = [];
        $value_reviewer_pdsi = [];
        foreach ($data_reviewer_pdsi as $row) {
            $label_reviewer_pdsi[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_reviewer_pdsi[] = $row['jumlah_uji'];
        }

        // ==========================================================
        // E. DATA BAR CHART  - Beban Reviewer Pra-Sidang)
        // ==========================================================

        // --- 1. Reviewer Pra-Sidang TI ---
        $data_pra_ti = $this->dashboardModel->getBebanReviewerPrasidang($selected_semester, $id_ti);
        usort($data_pra_ti, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_pra_ti = [];
        $value_pra_ti = [];
        foreach ($data_pra_ti as $row) {
            $label_pra_ti[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_pra_ti[] = $row['jumlah_uji'];
        }

        // --- 2. Reviewer Pra-Sidang PdSI ---
        $data_pra_pdsi = $this->dashboardModel->getBebanReviewerPrasidang($selected_semester, $id_pdsi);
        usort($data_pra_pdsi, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_pra_pdsi = [];
        $value_pra_pdsi = [];
        foreach ($data_pra_pdsi as $row) {
            $label_pra_pdsi[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_pra_pdsi[] = $row['jumlah_uji'];
        }

        // ==========================================================
        // F. DATA BAR CHART  - Beban Penguji Sidang Akhir)
        // ==========================================================

        // --- 1. Penguji Sidang TI ---
        $data_sidang_ti = $this->dashboardModel->getBebanPengujiSidang($selected_semester, $id_ti);
        usort($data_sidang_ti, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_sidang_ti = [];
        $value_sidang_ti = [];
        foreach ($data_sidang_ti as $row) {
            $label_sidang_ti[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_sidang_ti[] = $row['jumlah_uji'];
        }

        // --- 2. Penguji Sidang PdSI ---
        $data_sidang_pdsi = $this->dashboardModel->getBebanPengujiSidang($selected_semester, $id_pdsi);
        usort($data_sidang_pdsi, $sort_az); // <--- TAMBAHAN: Sorting A-Z

        $label_sidang_pdsi = [];
        $value_sidang_pdsi = [];
        foreach ($data_sidang_pdsi as $row) {
            $label_sidang_pdsi[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_sidang_pdsi[] = $row['jumlah_uji'];
        }


        // ==========================================================
        // KIRIM DATA KE VIEW
        // ==========================================================
        $data = [
            'title' => 'Dasbor Akademik',
            'list_semester'     => $list_semester,
            'selected_semester' => $selected_semester,

            // Pie Chart Data (US 33)
            'ti_sempro'    => $ti_sempro,
            'ti_prasidang' => $ti_prasidang,
            'ti_sidang'    => $ti_sidang,
            'pdsi_sempro'    => $pdsi_sempro,
            'pdsi_prasidang' => $pdsi_prasidang,
            'pdsi_sidang'    => $pdsi_sidang,

            // Bar Chart Pembimbing (US 34)
            'label_dosen_ti' => json_encode($label_dosen_ti),
            'value_dosen_ti' => json_encode($value_dosen_ti),
            'label_dosen_pdsi' => json_encode($label_dosen_pdsi),
            'value_dosen_pdsi' => json_encode($value_dosen_pdsi),

            // Bar Chart Reviewer Sempro (US 35)
            'label_reviewer_ti' => json_encode($label_reviewer_ti),
            'value_reviewer_ti' => json_encode($value_reviewer_ti),
            'label_reviewer_pdsi' => json_encode($label_reviewer_pdsi),
            'value_reviewer_pdsi' => json_encode($value_reviewer_pdsi),

            // Bar Chart Reviewer Pra-Sidang (US 36)
            'label_pra_ti' => json_encode($label_pra_ti),
            'value_pra_ti' => json_encode($value_pra_ti),
            'label_pra_pdsi' => json_encode($label_pra_pdsi),
            'value_pra_pdsi' => json_encode($value_pra_pdsi),

            // Bar Chart Penguji Sidang (US 37)
            'label_sidang_ti' => json_encode($label_sidang_ti),
            'value_sidang_ti' => json_encode($value_sidang_ti),
            'label_sidang_pdsi' => json_encode($label_sidang_pdsi),
            'value_sidang_pdsi' => json_encode($value_sidang_pdsi),
        ];

        return view('fakultas/dashboard', $data);
    }

    public function index()
    {
         

        return redirect()->to(base_url('fakultas/dashboard'));
    }

    


public function jalurKelulusanMahasiswa()
{
    if (!$this->authenticate(["fakultas"])) {
        return redirect()->to(base_url("unauthorized.php"));
    }

    $db = \Config\Database::connect();

    // Ambil daftar semester untuk dropdown.
    $semesterList = $this->semesterModel
        ->orderBy("status", "ASC")
        ->orderBy("kode", "DESC")
        ->findAll();

    // Ambil semester yang dipilih atau semester aktif.
    $selectedSemester = $this->request->getGet("semester");
    $currentSemester = $this->semesterModel->getActiveSemester();

    if ($selectedSemester !== null && $selectedSemester !== '') {
        $currentSemester = $this->semesterModel->find($selectedSemester);

        if (!$currentSemester) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    $daftarJalurKelulusan = [];

    // Ambil mahasiswa yang memiliki Proposal pada semester terpilih.
    if ($currentSemester !== null) {
        $daftarJalurKelulusan = $db->query("
            SELECT
                m.npm,
                m.nama,
                m.angkatan,
                ps.nama AS prodi,
                p.kode_semester AS semester_pengajuan
            FROM mahasiswa m
            INNER JOIN (
                SELECT npm, MAX(id) AS id_proposal
                FROM proposal
                WHERE kode_semester = ?
                GROUP BY npm
            ) data_proposal ON data_proposal.npm = m.npm
            INNER JOIN proposal p ON p.id = data_proposal.id_proposal
            LEFT JOIN program_studi ps ON ps.id = m.id_prodi
            ORDER BY m.angkatan DESC, m.nama ASC
        ", [$currentSemester['kode']])->getResultArray();
    }

    $hasilJalurKelulusan = [];

    foreach ($daftarJalurKelulusan as $mahasiswa) {

        $angkatan = (int) $mahasiswa['angkatan'];
        $kodeSemester = $mahasiswa['semester_pengajuan'];

        if (empty($kodeSemester) || $angkatan <= 0) {
            $mahasiswa['jalur_kelulusan'] = 'Belum ditentukan';
        } else {
            $bagianSemester = explode('-', $kodeSemester);

            if (count($bagianSemester) !== 2) {
                $mahasiswa['jalur_kelulusan'] = 'Belum ditentukan';
            } else {
                $tahunAkademik = (int) $bagianSemester[0];
                $semester = (int) $bagianSemester[1];

                $totalSemester =
                    (($tahunAkademik - $angkatan) * 2) + $semester;

                if ($totalSemester === 7) {
                    $mahasiswa['jalur_kelulusan'] = '3,5 Tahun';
                } elseif ($totalSemester === 8) {
                    $mahasiswa['jalur_kelulusan'] = '4 Tahun';
               } elseif ($totalSemester > 8) {
                    $mahasiswa['jalur_kelulusan'] = 'Melebihi 4 Tahun';
                } else {
                    $mahasiswa['jalur_kelulusan'] = 'Belum ditentukan';
                }
            }
        }

        $hasilJalurKelulusan[] = $mahasiswa;
    }

    $data = [
        "title" => "Jalur Kelulusan Mahasiswa",
        "daftarJalurKelulusan" => $hasilJalurKelulusan,
        "semesterList" => $semesterList,
        "currentSemester" => $currentSemester
    ];

    return view("fakultas/jalur_kelulusan_mahasiswa", $data);
}



    public function semester()
    {
         

        $data = [
            "title" => "Kelola Semester",
            "semester" => $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray()
        ];

        return view("fakultas/semester", $data);
    }



    public function insertSemester()
    {
        

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $tahunAkademik = $this->request->getPost("tahunAkademik");
        $semester = $this->request->getPost("semester");
        $kodeSemester = "$tahunAkademik-$semester";

        //periksa apakah semester udah pernah dibuat sebelomnya
        if ($this->semesterModel->find($kodeSemester)) {
            session()->setFlashdata(
                "message",
                [
                    "icon" => "error",
                    "title" => "Penambahan Semester Gagal",
                    "text" => "Semester dan Tahun akademik tersebut telah ada!"
                ]
            );
            return redirect()->to(base_url("fakultas/semester"));
        }

        $namaSemester = "Tahun Akademik " . $tahunAkademik . "/" . ($tahunAkademik + 1) . " Semester " . ($semester == 1 ? "Ganjil" : "Genap");
        $this->semesterModel->insert([
            'kode' => $kodeSemester,
            'nama' => $namaSemester,
            'status' => 'NON-AKTIF'
        ]);

        session()->setFlashdata(
            "message",
            [
                "icon" => "success",
                "title" => "Penambahan Semester Berhasil",
                "text" => "Semester berhasil ditambahkan!"
            ]
        );
        return redirect()->to(base_url("fakultas/semester"));
    }

    public function deleteSemester($kode)
    {
        

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        //periksa apakah kode semester beneran ada atau gak
        $dataSemester = $this->semesterModel->find($kode);
        if (!$dataSemester) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Hapus Semester Gagal",
                "text" => "Kode Semester tidak ditemukan"
            ]);
            return redirect()->to(base_url("fakultas/semester"));
        }

        //kalo semester statusnya aktif, gak boleh diapus
        if ($dataSemester['status'] == 'AKTIF') {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Hapus Semester Gagal",
                "text" => "Tidak dapat menghapus semester yang sedang aktif"
            ]);
            return redirect()->to(base_url("fakultas/semester"));
        }

        //kalo semester udah jadi FK ditempat lain, gak boleh diapus
        if (!$this->semesterModel->isSemesterDeleteable($kode)) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Hapus Semester Gagal",
                "text" => "Semester ini sudah digunakan"
            ]);
            return redirect()->to(base_url("fakultas/semester"));
        }

        $this->semesterModel->delete($kode);

        session()->setFlashdata("message", [
            "icon" => "success",
            "title" => "Hapus Semester Berhasil",
            "text" => "Semester Berhasil dihapus"
        ]);

        return redirect()->to(base_url("fakultas/semester"));
    }


    public function activateSemester($kode)
    {
         

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        if (count($this->semesterModel->where("status", 'AKTIF')->get()->getResultArray()) > 0) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Aktivasi Semester Gagal",
                "text" => "Hanya boleh ada satu semester yang aktif dalam satu waktu!"
            ]);
            return redirect()->to(base_url("fakultas/semester"));
        }

        $this->semesterModel->update($kode, ['status' => 'AKTIF']);

        session()->setFlashdata("message", [
            "icon" => "success",
            "title" => "Aktivasi Semester Berhasil",
            "text" => "Semester Berhasil diaktifkan"
        ]);

        return redirect()->to(base_url("fakultas/semester"));
    }


    public function nonactivateSemester($kode)
    {
         

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $this->semesterModel->update($kode, ['status' => 'NON-AKTIF']);

        session()->setFlashdata("message", [
            "icon" => "success",
            "title" => "Non-Aktivasi Semester Berhasil",
            "text" => "Semester Berhasil dinonaktifkan"
        ]);

        return redirect()->to(base_url("fakultas/semester"));
    }


    public function hasilSempro()
    {

            // Memastikan hanya Fakultas yang dapat mengakses.
            if (!$this->authenticate(["fakultas"])) {
                return redirect()->to(base_url("unauthorized.php"));
            }

            // Mengambil data Fakultas dari sesi login.
            $userSession = session()->get("user_session");
            $dataFakultas = $this->fakultasModel->find($userSession['id'] ?? null);

            if (!$dataFakultas) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }

            // Mengambil semester yang dipilih atau semester aktif.
            $kodeSemester = $this->request->getGet("semester");

            $currentSemester = $this->semesterModel->getActiveSemester();

            if ($kodeSemester !== null && $kodeSemester !== '') {
                $currentSemester = $this->semesterModel->find($kodeSemester);

                if (!$currentSemester) {
                    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
                }
            }

            // Mengambil hasil Sempro sesuai Fakultas dan semester.
            $hasilSempro = [];

            if ($currentSemester !== null) {
                $hasilSempro = $this->semproModel
                    ->getHasilSemproByFakultasAndKodeSemester(
                        $dataFakultas['id'],
                        $currentSemester['kode']
                    );
            }

            // Mengambil daftar semester untuk filter.
            $allSemester = $this->semesterModel
                ->orderBy("status", "ASC")
                ->orderBy("kode", "DESC")
                ->get()
                ->getResultArray();

            $data = [
                "title" => "Hasil Seminar Proposal",
                "hasilSempro" => $hasilSempro,
                "semesterList" => $allSemester,
                "currentSemester" => $currentSemester,
                "dataFakultas" => $dataFakultas
            ];

            return view("fakultas/hasil_sempro", $data);
        }

        public function hasilSidangSkripsiList()
{
    // Memastikan hanya Fakultas yang dapat mengakses.
    if (!$this->authenticate(["fakultas"])) {
        return redirect()->to(base_url("unauthorized.php"));
    }

    // Mengambil data Fakultas dari sesi login.
    $userSession = session()->get("user_session");
    $dataFakultas = $this->fakultasModel->find($userSession['id'] ?? null);

    if (!$dataFakultas) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Mengambil semester yang dipilih atau semester aktif.
    $kodeSemester = $this->request->getGet("semester");

    $currentSemester = $this->semesterModel->getActiveSemester();

    if ($kodeSemester !== null && $kodeSemester !== '') {
        $currentSemester = $this->semesterModel->find($kodeSemester);

        if (!$currentSemester) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    // Mengambil hasil Sidang Skripsi berdasarkan semester.
    $hasilSidangSkripsi = [];

if ($currentSemester !== null) {
    $hasilSidangSkripsi = $this->sidangSkripsiModel
        ->getAllSidangSkripsiByFakultasAndKodeSemester(
            $dataFakultas['id'],
            $currentSemester['kode']
        );

    // Sinkronkan kolom daftar dengan hasil rubrik dinamis TI/PDSI.
    // Jangan mengubah rumus atau data penilaian yang sudah tersimpan.
    foreach ($hasilSidangSkripsi as &$rowSidang) {
        $inisial = strtoupper(trim((string) ($rowSidang['inisial_prodi'] ?? '')));
        $idSidang = (int) ($rowSidang['id_sidang'] ?? 0);

        if ($idSidang <= 0 || !in_array($inisial, ['TI', 'PDSI'], true)) {
            continue;
        }

        $hasilDinamis = $inisial === 'TI'
            ? $this->hitungHasilRubrikDinamisTI($idSidang)
            : $this->hitungHasilRubrikDinamisPDSI($idSidang);

        // Hanya timpa nilai lama jika kalkulasi dinamis menghasilkan nilai valid.
        if (is_array($hasilDinamis) && ($hasilDinamis['nilai'] ?? null) !== null) {
            $rowSidang['total_nilai'] = $hasilDinamis['nilai'];
            $rowSidang['grade'] = $hasilDinamis['predikat'] ?? $rowSidang['grade'] ?? '-';
            $rowSidang['status'] = $hasilDinamis['status'] ?? $rowSidang['status'] ?? '-';
        }
    }
    unset($rowSidang);
}

    // Mengambil daftar semester untuk filter.
    $allSemester = $this->semesterModel
        ->orderBy("status", "ASC")
        ->orderBy("kode", "DESC")
        ->get()
        ->getResultArray();

    $data = [
        "title" => "Hasil Sidang Skripsi",
        "hasilSidangSkripsi" => $hasilSidangSkripsi,
        "semesterList" => $allSemester,
        "currentSemester" => $currentSemester,
        "dataFakultas" => $dataFakultas
    ];

    return view("fakultas/hasil_sidang_skripsi_list", $data);
}

        
        public function proposal()
    {

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $proposal = [];
        if ($currentSemester != null)
            $proposal = $this->proposalModel->getAllProposalMahasiswaByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();


        $dosen = $this->dosenModel->findAll();

        $bidang = $this->bidangModel->findAll();

        $data = [

            "title" => "Proposal Mahasiswa FTI",

            "proposal" => $proposal,

            "bidang" => $bidang,

            "dosen" => $dosen,

            "semesterList" => $allSemester

        ];

        return view("fakultas/proposal", $data);
    }



    public function skripsi()
    {

        //autentikasi

         

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $skripsi = [];
        if ($currentSemester != null)
            $skripsi = $this->skripsiModel->getAllSkripsiMahasiswaByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            "title" => "Skripsi Mahasiswa FTI",

            "skripsi" => $skripsi,

            "semesterList" => $allSemester

        ];

        return view("fakultas/skripsi", $data);
    }



    public function makalah()
    {

        //autentikasi

        



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $makalah = [];
        if ($currentSemester != null)
            $makalah = $this->makalahModel->getAllMakalahByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            "title" => "Makalah Mahasiswa FTI",

            "makalah" => $makalah,

            "semesterList" => $allSemester,

        ];

        return view("fakultas/makalah", $data);
    }



    public function pembimbing()
    {

         

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $pembimbing = [];
        if ($currentSemester != null)
            $pembimbing = $this->mahasiswaModel->getAllPembimbingMahasiswaByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [
            "title" => "Pembimbing Mahasiswa FTI",
            "pembimbing" => $pembimbing,
            "semesterList" => $allSemester,
        ];

        return view("fakultas/pembimbing", $data);
    }



    public function hasilSidangSkripsi($idSkripsi)
    {
        


        $lastSkripsi = $this->skripsiModel->find($idSkripsi);
        if ($lastSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $returnUrl = $this->request->getGet('return');

            $defaultReturnUrl = base_url('fakultas/hasil-sidang-skripsi');

            // Hanya izinkan kembali ke halaman rekapitulasi yang ditentukan
            $allowedReturnUrl = base_url('fakultas/hasil-sidang-skripsi');

            if (
                !is_string($returnUrl) ||
                strpos($returnUrl, $allowedReturnUrl) !== 0
            ) {
                $returnUrl = $defaultReturnUrl;
            }


        $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);
        $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

        $sidangSkripsi = $this->sidangSkripsiModel->getWhere(['id_skripsi' => $idSkripsi])->getResultArray();
        if (count($sidangSkripsi) == 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $sidangSkripsi = $this->sidangSkripsiModel->getWhere(['id_skripsi' => $idSkripsi])->getResultArray()[0];

        // TI dan PDSI menggunakan halaman hasil sidang dengan rubrik dinamis,
        // sama seperti halaman Kaprodi. Data dihitung dari penilaian yang tersimpan.
        $prodiMahasiswa = $this->prodiModel->find($mahasiswa['id_prodi'] ?? null);
        $inisialProdi = strtoupper(trim((string) ($prodiMahasiswa['inisial'] ?? '')));

        if ($inisialProdi === 'TI') {
            $hasilDinamis = $this->hitungHasilRubrikDinamisTI($sidangSkripsi['id']);

            if ($hasilDinamis !== null) {
                return $this->hasilSidangSkripsiDinamisTI(
                    $lastSkripsi,
                    $mahasiswa,
                    [$sidangSkripsi],
                    $hasilDinamis
                );
            }
        } elseif ($inisialProdi === 'PDSI') {
            // PDSI memakai pembacaan penilaian dan pengelompokan khusus PDSI,
            // sama seperti hasil sidang pada halaman Kaprodi.
            $hasilDinamis = $this->hitungHasilRubrikDinamisPDSI($sidangSkripsi['id']);

            if ($hasilDinamis !== null) {
                return $this->hasilSidangSkripsiDinamisTI(
                    $lastSkripsi,
                    $mahasiswa,
                    [$sidangSkripsi],
                    $hasilDinamis
                );
            }
        }

        $tahunAkademik = explode("-", $lastSkripsi['kode_semester'])[0];
        $semester = explode("-", $lastSkripsi['kode_semester'])[1];

        if ($tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA && $semester <= BATAS_SEMESTER_LAMA) {
            return $this->hasilSidangSkripsiOld($lastSkripsi, $sidangSkripsi, $mahasiswa, $prodi, $returnUrl);
        } else {
            return $this->hasilSidangSkripsiNew($lastSkripsi, $sidangSkripsi, $mahasiswa, $prodi, $returnUrl);
        }
    }

    private function hitungHasilRubrikDinamisPDSI($idSidang)
    {
        $db = \Config\Database::connect();

        $nilaiRows = $db->table('penilaian_sidang_detail psd')
            ->select('psd.id_detail, psd.id_sidang_skripsi, psd.id_penilai, psd.peran_penilai, psd.id_versi, psd.id_kriteria, psd.id_tingkat, psd.nilai, d.nama AS nama_penilai, rkr.nama_kriteria, rkr.bobot_kriteria, rk.id_kelompok, rk.nama_kelompok, rk.bobot AS bobot_kelompok, rk.urutan AS urutan_kelompok, rkr.urutan AS urutan_kriteria')
            ->join('dosen d', 'd.id = psd.id_penilai', 'left')
            ->join('rubrik_kriteria rkr', 'rkr.id_kriteria = psd.id_kriteria', 'left')
            ->join('rubrik_kelompok rk', 'rk.id_kelompok = rkr.id_kelompok', 'left')
            ->where('psd.id_sidang_skripsi', $idSidang)
            ->orderBy('rk.urutan', 'ASC')
            ->orderBy('rkr.urutan', 'ASC')
            ->orderBy('psd.id_detail', 'ASC')
            ->get()->getResultArray();

        if (empty($nilaiRows)) {
            return null;
        }

        $peranPDSI = [
            'Pembimbing Ilmu 1' => 'Pembimbing Ilmu',
            'Pembimbing Ilmu 2' => 'Pembimbing Ilmu',
            'Pembimbing Agama' => 'Pembimbing Agama',
            'Penguji' => 'Penguji Ilmu',
            'Dosen Penguji' => 'Penguji Ilmu',
            'Penguji Ilmu' => 'Penguji Ilmu',
            'Klien' => 'Klien',
            'Klien/Mitra' => 'Klien / Mitra',
        ];

        // Rata-rata nilai seluruh kriteria per penilai (sama dengan halaman mahasiswa).
        $mapPenilai = [];
        foreach ($nilaiRows as $row) {
            $peranAsli = trim((string) ($row['peran_penilai'] ?? ''));
            $kategori = $peranPDSI[$peranAsli] ?? $peranAsli;
            $idPenilai = (string) ($row['id_penilai'] ?? '');
            $key = $kategori . '|' . $idPenilai;

            if (!isset($mapPenilai[$key])) {
                $mapPenilai[$key] = [
                    'kategori' => $kategori,
                    'nama' => $row['nama_penilai'] ?? '',
                    'total_nilai' => 0.0,
                    'jumlah_nilai' => 0,
                    'nilai' => null,
                    'bobot' => 0.0,
                    'kontribusi' => null,
                ];
            }

            if (isset($row['nilai']) && $row['nilai'] !== '' && is_numeric($row['nilai'])) {
                $mapPenilai[$key]['total_nilai'] += (float) $row['nilai'];
                $mapPenilai[$key]['jumlah_nilai']++;
            }
        }

        foreach ($mapPenilai as &$item) {
            $item['nilai'] = $item['jumlah_nilai'] > 0
                ? round($item['total_nilai'] / $item['jumlah_nilai'], 2)
                : null;
            unset($item['total_nilai'], $item['jumlah_nilai']);
        }
        unset($item);

        // Nilai akhir sama dengan halaman mahasiswa: rata-rata setiap kategori.
        $nilaiPerKategori = [];
        foreach ($mapPenilai as $item) {
            if ($item['nilai'] === null) {
                continue;
            }
            $kategori = trim((string) $item['kategori']);
            if (in_array($kategori, ['Pembimbing Ilmu', 'Penguji Ilmu', 'Pembimbing Agama'], true)) {
                $nilaiPerKategori[$kategori][] = (float) $item['nilai'];
            }
        }

        $nilaiKategori = [];
        foreach ($nilaiPerKategori as $kategori => $daftarNilai) {
            if (!empty($daftarNilai)) {
                $nilaiKategori[$kategori] = array_sum($daftarNilai) / count($daftarNilai);
            }
        }

        $nilaiAkhir = !empty($nilaiKategori)
            ? round(array_sum($nilaiKategori) / count($nilaiKategori), 2)
            : null;

        // Bobot tampilan: tiga kategori utama berbagi bobot sama.
        // Pembimbing Ilmu 1 dan 2 berbagi porsi kategori Pembimbing Ilmu.
        $jumlahPenilaiKategori = [];
        foreach ($mapPenilai as $item) {
            $jumlahPenilaiKategori[$item['kategori']] = ($jumlahPenilaiKategori[$item['kategori']] ?? 0) + 1;
        }
        foreach ($mapPenilai as &$item) {
            $kategori = $item['kategori'];
            if (in_array($kategori, ['Pembimbing Ilmu', 'Penguji Ilmu', 'Pembimbing Agama'], true)) {
                $bobotKategori = 100 / 3;
                $jumlahDalamKategori = max(1, (int) ($jumlahPenilaiKategori[$kategori] ?? 1));
                $item['bobot'] = $bobotKategori / $jumlahDalamKategori;
                $item['kontribusi'] = $item['nilai'] !== null
                    ? round($item['nilai'] * $item['bobot'] / 100, 2)
                    : null;
            }
        }
        unset($item);
        $daftarPenilai = array_values($mapPenilai);

        // Susun rincian berdasarkan kelompok rubrik dan bobot kelompok.
        $kelompokMap = [];
        foreach ($nilaiRows as $row) {
            $idKelompok = (int) ($row['id_kelompok'] ?? 0);
            $idKriteria = (int) ($row['id_kriteria'] ?? 0);
            if ($idKelompok <= 0 || $idKriteria <= 0) {
                continue;
            }

            if (!isset($kelompokMap[$idKelompok])) {
                $kelompokMap[$idKelompok] = [
                    'nama' => trim((string) ($row['nama_kelompok'] ?? '')),
                    'bobot' => $row['bobot_kelompok'] ?? '-',
                    'kriteria' => [],
                ];
            }
            if (!isset($kelompokMap[$idKelompok]['kriteria'][$idKriteria])) {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria] = [
                    'bobot' => (float) ($row['bobot_kriteria'] ?? 0),
                    'nilai_pembimbing' => [],
                    'nilai_penguji' => [],
                    'nilai_agama' => [],
                    'nilai_klien' => [],
                ];
            }

            if (!isset($row['nilai']) || $row['nilai'] === '' || !is_numeric($row['nilai'])) {
                continue;
            }
            $peranAsli = trim((string) ($row['peran_penilai'] ?? ''));
            $kategori = $peranPDSI[$peranAsli] ?? $peranAsli;
            if ($kategori === 'Pembimbing Ilmu') {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_pembimbing'][] = (float) $row['nilai'];
            } elseif ($kategori === 'Penguji Ilmu') {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_penguji'][] = (float) $row['nilai'];
            } elseif ($kategori === 'Pembimbing Agama') {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_agama'][] = (float) $row['nilai'];
            } elseif (in_array($kategori, ['Klien', 'Klien / Mitra'], true)) {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_klien'][] = (float) $row['nilai'];
            }
        }

        $daftarAspek = [];
        foreach ($kelompokMap as $kelompok) {
            $aspek = [
                'nama' => $kelompok['nama'],
                'bobot' => $kelompok['bobot'],
                'klien' => null,
            ];
            foreach ([
                'pembimbing' => 'nilai_pembimbing',
                'penguji' => 'nilai_penguji',
                'agama' => 'nilai_agama',
                'klien' => 'nilai_klien',
            ] as $kolom => $fieldNilai) {
                $totalNilaiBerbobot = 0.0;
                $totalBobotKriteria = 0.0;
                $nilaiCadangan = [];
                foreach ($kelompok['kriteria'] as $kriteria) {
                    $nilaiKriteria = $kriteria[$fieldNilai] ?? [];
                    if (empty($nilaiKriteria)) {
                        continue;
                    }
                    $rataKriteria = array_sum($nilaiKriteria) / count($nilaiKriteria);
                    $bobotKriteria = (float) ($kriteria['bobot'] ?? 0);
                    $nilaiCadangan[] = $rataKriteria;
                    if ($bobotKriteria > 0) {
                        $totalNilaiBerbobot += $rataKriteria * $bobotKriteria;
                        $totalBobotKriteria += $bobotKriteria;
                    }
                }
                $aspek[$kolom] = $totalBobotKriteria > 0
                    ? round($totalNilaiBerbobot / $totalBobotKriteria, 2)
                    : (!empty($nilaiCadangan) ? round(array_sum($nilaiCadangan) / count($nilaiCadangan), 2) : null);
            }
            $angka = array_filter(
                [$aspek['pembimbing'], $aspek['penguji'], $aspek['agama'], $aspek['klien']],
                static fn($v) => $v !== null
            );
            $aspek['rata'] = empty($angka) ? null : round(array_sum($angka) / count($angka), 2);
            $daftarAspek[] = $aspek;
        }

        $versiIds = array_values(array_unique(array_map(
            'intval',
            array_filter(array_column($nilaiRows, 'id_versi'), static fn($id) => $id !== null && $id !== '')
        )));
        $hasil = [
            'nilai' => $nilaiAkhir,
            'nilai_angka' => null,
            'predikat' => null,
            'status' => null,
            'total_bobot' => 100,
            'daftar_penilai' => $daftarPenilai,
            'daftar_aspek' => $daftarAspek,
            'versi_ids' => $versiIds,
        ];

        if (($hasil['nilai'] ?? null) !== null && count($versiIds) === 1) {
            $nilaiAkhir = (float) $hasil['nilai'];
            $konversiRows = $db->table('rubrik_konversi_nilai')
                ->where('id_versi', $versiIds[0])
                ->orderBy('urutan', 'ASC')
                ->get()->getResultArray();
            foreach ($konversiRows as $konversi) {
                if (
                    $nilaiAkhir >= (float) ($konversi['skor_min'] ?? 0)
                    && $nilaiAkhir <= (float) ($konversi['skor_max'] ?? 0)
                ) {
                    $hasil['nilai_angka'] = isset($konversi['nilai_angka']) ? (float) $konversi['nilai_angka'] : null;
                    $hasil['predikat'] = $konversi['nilai_huruf'] ?? null;
                    $hasil['status'] = $konversi['status_kelulusan'] ?? null;
                    break;
                }
            }
        }

        return $hasil;
    }

    /**
     * Menghitung hasil sidang TI dari rubrik dinamis yang benar-benar dipakai
     * ketika dosen menyimpan penilaian (penilaian_sidang_detail).
     */

    private function hitungHasilRubrikDinamisTI($idSidang)
    {
        $db = \Config\Database::connect();

        $nilaiRows = $db->table('penilaian_sidang_detail psd')
            ->select('psd.*, rkr.id_kelompok, rkr.nama_kriteria, rkr.bobot_kriteria, rkr.urutan AS urutan_kriteria, rk.nama_kelompok, rk.bobot, rk.urutan AS urutan_kelompok, d.nama AS nama_penilai')
            ->join('rubrik_kriteria rkr', 'rkr.id_kriteria = psd.id_kriteria', 'left')
            ->join('rubrik_kelompok rk', 'rk.id_kelompok = rkr.id_kelompok', 'left')
            ->join('dosen d', 'd.id = psd.id_penilai', 'left')
            ->where('psd.id_sidang_skripsi', $idSidang)
            ->orderBy('rk.urutan', 'ASC')
            ->orderBy('rkr.urutan', 'ASC')
            ->get()->getResultArray();

        if (empty($nilaiRows)) {
            return null;
        }

        $versiIds = array_values(array_unique(array_filter(array_map(
            'intval',
            array_column($nilaiRows, 'id_versi')
        ))));

        $rubrikRows = [];
        if (!empty($versiIds)) {
            $rubrikRows = $db->table('rubrik_kelompok rk')
                ->select('rk.id_kelompok, rk.nama_kelompok, rk.bobot, rk.urutan, rkr.id_kriteria, rkr.nama_kriteria, rkr.bobot_kriteria, rkr.urutan AS urutan_kriteria, rkp.peran_penilai')
                ->join('rubrik_kriteria rkr', 'rkr.id_kelompok = rk.id_kelompok', 'left')
                ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok', 'left')
                ->whereIn('rk.id_versi', $versiIds)
                ->orderBy('rk.urutan', 'ASC')
                ->orderBy('rkr.urutan', 'ASC')
                ->get()->getResultArray();
        }

        $peranTampil = [
            'Pembimbing Ilmu 1' => 'Pembimbing Ilmu',
            'Pembimbing Ilmu 2' => 'Pembimbing Ilmu',
            'Pembimbing Ilmu' => 'Pembimbing Ilmu',
            'Penguji' => 'Penguji Ilmu',
            'Penguji Ilmu' => 'Penguji Ilmu',
            'Penguji Agama' => 'Penguji Agama',
            'Pembimbing Agama' => 'Pembimbing Agama',
            'Klien/Mitra' => 'Klien / Mitra',
            'Klien' => 'Klien / Mitra',
        ];

        $penilaiMap = [];
        foreach ($nilaiRows as $row) {
            $peranAsli = trim((string) ($row['peran_penilai'] ?? ''));
            $kategori = $peranTampil[$peranAsli] ?? $peranAsli;
            $key = $kategori . '|' . (int) $row['id_penilai'];
            if (!isset($penilaiMap[$key])) {
                $penilaiMap[$key] = [
                    'kategori' => $kategori,
                    'nama' => $row['nama_penilai'] ?? '',
                    'nilai' => null,
                    'bobot' => 0,
                    'kontribusi' => null,
                ];
            }
        }

        $jumlahPenilaiPerKategori = [];
        foreach ($penilaiMap as $item) {
            $jumlahPenilaiPerKategori[$item['kategori']] =
                ($jumlahPenilaiPerKategori[$item['kategori']] ?? 0) + 1;
        }

        foreach ($penilaiMap as $key => &$penilai) {
            [$kategori, $idPenilai] = explode('|', $key, 2);
            $peranAsliList = array_keys($peranTampil, $kategori, true);
            $nilaiPerKelompok = [];
            $bobotPerKelompok = [];

            foreach ($rubrikRows as $rubrik) {
                if (in_array($rubrik['peran_penilai'], $peranAsliList, true)) {
                    $bobotPerKelompok[(int) $rubrik['id_kelompok']] = (float) ($rubrik['bobot'] ?? 0);
                }
            }

            foreach ($nilaiRows as $row) {
                if ((int) $row['id_penilai'] !== (int) $idPenilai) {
                    continue;
                }
                $peranRow = $peranTampil[$row['peran_penilai']] ?? $row['peran_penilai'];
                if ($peranRow !== $kategori) {
                    continue;
                }
                $idKelompok = (int) ($row['id_kelompok'] ?? 0);
                $nilaiPerKelompok[$idKelompok][] = (float) $row['nilai'];
            }

            $jumlahBobot = 0;
            $jumlahKontribusi = 0;
            foreach ($nilaiPerKelompok as $idKelompok => $nilaiKelompok) {
                if (empty($nilaiKelompok)) {
                    continue;
                }
                $bobot = $bobotPerKelompok[$idKelompok] ?? 0;
                $rataKelompok = array_sum($nilaiKelompok) / count($nilaiKelompok);
                $jumlahBobot += $bobot;
                $jumlahKontribusi += $rataKelompok * $bobot / 100;
            }

            if ($kategori === 'Pembimbing Ilmu' && ($jumlahPenilaiPerKategori[$kategori] ?? 0) > 1) {
                $jumlahBobot /= $jumlahPenilaiPerKategori[$kategori];
                $jumlahKontribusi /= $jumlahPenilaiPerKategori[$kategori];
            }

            $penilai['bobot'] = $jumlahBobot;
            $penilai['nilai'] = $jumlahBobot > 0
                ? round(($jumlahKontribusi / $jumlahBobot) * 100, 2)
                : null;
            $penilai['kontribusi'] = $jumlahBobot > 0
                ? round($jumlahKontribusi, 2)
                : null;
        }
        unset($penilai);

        $daftarPenilai = array_values($penilaiMap);
        $totalBobot = array_sum(array_map(
            static fn($item) => (float) ($item['bobot'] ?? 0),
            $daftarPenilai
        ));

        $semuaPenilaiAdaNilai = !empty($daftarPenilai);
        $totalKontribusi = 0;
        $bobotTerpakai = 0;
        foreach ($daftarPenilai as $item) {
            if ($item['nilai'] === null || $item['kontribusi'] === null) {
                $semuaPenilaiAdaNilai = false;
                break;
            }
            $totalKontribusi += (float) $item['kontribusi'];
            $bobotTerpakai += (float) $item['bobot'];
        }

        $nilaiAkhir = ($semuaPenilaiAdaNilai && $bobotTerpakai > 0)
            ? round(($totalKontribusi / $bobotTerpakai) * 100, 2)
            : null;

        $hasil = [
            'nilai' => $nilaiAkhir,
            'nilai_angka' => null,
            'predikat' => null,
            'status' => null,
            'total_bobot' => $totalBobot,
            'daftar_penilai' => $daftarPenilai,
            'daftar_aspek' => [],
            'versi_ids' => $versiIds,
        ];

        // Rincian TI hanya menampilkan kelompok yang benar-benar memiliki
        // detail penilaian pada sidang ini. Jangan mengambil seluruh kelompok
        // dari semua versi rubrik karena akan memunculkan baris kosong/ganda.
        $kelompokMap = [];
        foreach ($nilaiRows as $row) {
            $idKelompok = (int) ($row['id_kelompok'] ?? 0);
            $idKriteria = (int) ($row['id_kriteria'] ?? 0);

            if (
                $idKelompok <= 0
                || $idKriteria <= 0
                || !is_numeric($row['nilai'] ?? null)
            ) {
                continue;
            }

            if (!isset($kelompokMap[$idKelompok])) {
                $kelompokMap[$idKelompok] = [
                    'nama' => $row['nama_kelompok'] ?? '-',
                    'bobot' => (float) ($row['bobot'] ?? 0),
                    'kriteria' => [],
                ];
            }

            if (!isset($kelompokMap[$idKelompok]['kriteria'][$idKriteria])) {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria] = [
                    'bobot' => (float) ($row['bobot_kriteria'] ?? 0),
                    'nilai_pembimbing' => [],
                    'nilai_penguji' => [],
                    'nilai_klien' => [],
                    'nilai_agama' => [],
                ];
            }

            $peranBaris = trim((string) ($row['peran_penilai'] ?? ''));
            $kategoriBaris = $peranTampil[$peranBaris] ?? $peranBaris;
            $nilaiBaris = (float) $row['nilai'];

            if ($kategoriBaris === 'Pembimbing Ilmu') {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_pembimbing'][] = $nilaiBaris;
            } elseif ($kategoriBaris === 'Penguji Ilmu') {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_penguji'][] = $nilaiBaris;
            } elseif (in_array($kategoriBaris, ['Klien', 'Klien / Mitra'], true)) {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_klien'][] = $nilaiBaris;
            } elseif (in_array($kategoriBaris, ['Penguji Agama', 'Pembimbing Agama'], true)) {
                $kelompokMap[$idKelompok]['kriteria'][$idKriteria]['nilai_agama'][] = $nilaiBaris;
            }
        }

        foreach ($kelompokMap as $idKelompok => $kelompok) {
            $aspek = [
                'nama' => $kelompok['nama'],
                'bobot' => $kelompok['bobot'],
                'pembimbing' => null,
                'penguji' => null,
                'klien' => null,
                'agama' => null,
            ];

            $kolomPeran = [
                'pembimbing' => 'nilai_pembimbing',
                'penguji' => 'nilai_penguji',
                'klien' => 'nilai_klien',
                'agama' => 'nilai_agama',
            ];

            foreach ($kolomPeran as $kolom => $fieldNilai) {
                $jumlahBerbobot = 0.0;
                $totalBobotKriteria = 0.0;
                $nilaiCadangan = [];

                foreach ($kelompok['kriteria'] as $infoKriteria) {
                    $nilaiKriteria = $infoKriteria[$fieldNilai] ?? [];
                    if (empty($nilaiKriteria)) {
                        continue;
                    }

                    $rataKriteria = array_sum($nilaiKriteria) / count($nilaiKriteria);
                    $bobotKriteria = (float) ($infoKriteria['bobot'] ?? 0);
                    $nilaiCadangan[] = $rataKriteria;

                    if ($bobotKriteria > 0) {
                        $jumlahBerbobot += $rataKriteria * $bobotKriteria;
                        $totalBobotKriteria += $bobotKriteria;
                    }
                }

                $aspek[$kolom] = $totalBobotKriteria > 0
                    ? round($jumlahBerbobot / $totalBobotKriteria, 2)
                    : (!empty($nilaiCadangan)
                        ? round(array_sum($nilaiCadangan) / count($nilaiCadangan), 2)
                        : null);
            }

            $nilaiTerisi = array_filter(
                [$aspek['pembimbing'], $aspek['penguji'], $aspek['klien'], $aspek['agama']],
                static fn($nilai) => $nilai !== null
            );

            $aspek['rata'] = empty($nilaiTerisi)
                ? null
                : round(array_sum($nilaiTerisi) / count($nilaiTerisi), 2);

            $hasil['daftar_aspek'][] = $aspek;
        }

        // Konversi tetap dilakukan meskipun detail sidang memakai lebih dari
        // satu versi rubrik. Gunakan versi terbaru yang memiliki data konversi.
        if ($nilaiAkhir !== null && !empty($versiIds)) {
            rsort($versiIds, SORT_NUMERIC);

            foreach ($versiIds as $idVersiKonversi) {
                $konversiRows = $db->table('rubrik_konversi_nilai')
                    ->where('id_versi', $idVersiKonversi)
                    ->orderBy('urutan', 'ASC')
                    ->get()
                    ->getResultArray();

                if (empty($konversiRows)) {
                    continue;
                }

                foreach ($konversiRows as $konversi) {
                    if (
                        $nilaiAkhir >= (float) ($konversi['skor_min'] ?? 0)
                        && $nilaiAkhir <= (float) ($konversi['skor_max'] ?? 0)
                    ) {
                        $hasil['nilai_angka'] = isset($konversi['nilai_angka'])
                            ? (float) $konversi['nilai_angka']
                            : null;
                        $hasil['predikat'] = $konversi['nilai_huruf'] ?? null;
                        $hasil['status'] = $konversi['status_kelulusan'] ?? null;
                        break 2;
                    }
                }

                // Versi terbaru punya tabel konversi, tetapi nilainya tidak
                // masuk rentang. Jangan memakai konversi versi yang lebih lama.
                break;
            }
        }

        return $hasil;
    }

    private function hasilSidangSkripsiDinamisTI($lastSkripsi, $mahasiswa, $sidangSkripsi, $hasil)
    {
        $prodiMahasiswa = $this->prodiModel->find($mahasiswa['id_prodi'] ?? null);
        $inisialProdi = strtoupper(trim((string) ($prodiMahasiswa['inisial'] ?? '')));
        $returnUrl = base_url('fakultas/hasil-sidang-skripsi');
        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'hasilAkhir' => $hasil,
            'daftarPenilai' => $hasil['daftar_penilai'],
            'daftarAspek' => $hasil['daftar_aspek'],
            'totalBobot' => $hasil['total_bobot'],
            'versiRubrik' => $inisialProdi === 'TI' ? ($hasil['versi_ids'] ?? []) : [],
            'tampilkanKlien' => (bool) array_filter(
                $hasil['daftar_penilai'] ?? [],
                static fn($penilai) => in_array(
                    trim((string) ($penilai['kategori'] ?? '')),
                    ['Klien', 'Klien/Mitra', 'Klien / Mitra'],
                    true
                )
            ),
            'returnUrl' => $returnUrl,
        ];

        return view('fakultas/hasil_sidang_skripsi_dinamis', $data);
    }

    private function hasilSidangSkripsiOld($lastSkripsi, $sidangSkripsi, $mahasiswa, $prodi, $returnUrl)
    {
        $idSidangSkripsi = $sidangSkripsi['id'];

        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);


        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();
        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();
        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();
        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();


        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu1' => $pembimbingIlmu1,
            'pembimbingIlmu2' => $pembimbingIlmu2,
            'pembimbingAgama' => $pembimbingAgama,
            'penguji' => $penguji,
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'returnUrl' => $returnUrl,
        ];

        return view("fakultas/hasil_sidang_skripsi", $data);
    }

    private function hasilSidangSkripsiNew($lastSkripsi, $sidangSkripsi, $mahasiswa, $prodi, $returnUrl)
    {
        $idSidangSkripsi = $sidangSkripsi['id'];
        $detailSidangSkripsi = $this->sidangSkripsiModel->getDetailSidangSkripsiById($idSidangSkripsi);

        if (count($detailSidangSkripsi) == 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($lastSkripsi['jenis'] == JENIS_SKRIPSI_REGULER) {
    return $this->hasilSidangSkripsiNonProyek(
        $idSidangSkripsi,
        $sidangSkripsi,
        $lastSkripsi,
        $detailSidangSkripsi,
        $mahasiswa,
        $prodi,
        $returnUrl
    );
} else {
    return $this->hasilSidangSkripsiProyek(
        $idSidangSkripsi,
        $sidangSkripsi,
        $lastSkripsi,
        $detailSidangSkripsi,
        $mahasiswa,
        $prodi,
        $returnUrl
    );
}
    }

    private function hasilSidangSkripsiNonProyek($idSidangSkripsi, $sidangSkripsi, $lastSkripsi, $detailSidangSkripsi, $mahasiswa, $prodi, $returnUrl)
    {
        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi["id"]);
        $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['id_pembimbing1'], 'Pembimbing Ilmu 1', $sidangSkripsi["id"]);
        $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['id_pembimbing2'], 'Pembimbing Ilmu 2', $sidangSkripsi["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['id_pembimbing_agama'], 'Pembimbing Agama', $sidangSkripsi["id"]);

        $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

        $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
            $lastSkripsi['id'],
            $idSidangSkripsi,
            $detailSidangSkripsi[0]['dosen_penguji'],
            $detailSidangSkripsi[0]['id_pembimbing1'],
            $detailSidangSkripsi[0]['id_pembimbing2'],
            $detailSidangSkripsi[0]['id_pembimbing_agama']
        );

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'detailSidangSkripsi' => $detailSidangSkripsi[0],
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'rubrikNilai' => $rubrikNilai,
            'avgNilai' => $rataRataNilai,
            'returnUrl' => $returnUrl,
        ];

        return view("fakultas/hasil_sidang_skripsi_non_proyek", $data);
    }

    private function hasilSidangSkripsiProyek($idSidangSkripsi, $sidangSkripsi, $lastSkripsi, $detailSidangSkripsi, $mahasiswa, $prodi, $returnUrl)
    {
        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['dosen_penguji'], 'Penguji', $sidangSkripsi["id"]);
        $nilaiPembimbing = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['id_pembimbing1'], 'Pembimbing Ilmu', $sidangSkripsi["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($detailSidangSkripsi[0]['id_pembimbing_agama'], 'Pembimbing Agama', $sidangSkripsi["id"]);
        // ID klien tidak selalu tersedia pada detail sidang proyek.
        $idKlien = $detailSidangSkripsi[0]['id_klien'] ?? null;

        $nilaiKlien = !empty($idKlien)
            ? $this->penilaianSidangNewModel->getPenilaianSidang(
                $idKlien,
                'Klien',
                $sidangSkripsi["id"]
            )
            : [];

        $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Penguji');
        $rubrikPembimbing = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Ilmu');
        $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Agama');
        $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Klien');

        $totalBobot = $this->penilaianSidangParamModel->getAllSumBobot();
        $totalNilai = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($lastSkripsi['id'], $idSidangSkripsi, $lastSkripsi['jenis']);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'detailSidangSkripsi' => $detailSidangSkripsi[0],
            'nilaiPembimbing' => $nilaiPembimbing,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'nilaiKlien' => $nilaiKlien,
            'rubrikPenguji' => $rubrikPenguji,
            'rubrikPembimbing' => $rubrikPembimbing,
            'rubrikPembimbingAgama' => $rubrikPembimbingAgama,
            'rubrikKlien' => $rubrikKlien,
            'totalBobot' => $totalBobot,
            'totalNilai' => $totalNilai,
            'returnUrl' => $returnUrl,
        ];

        return view("fakultas/hasil_sidang_skripsi_proyek", $data);
    }
private function kirimNotifikasiKalender(
    $idProdi,
    $namaKegiatan,
    $jenisKegiatan,
    $tanggalMulai,
    $tanggalSelesai,
    $status
) {
    // MODE TESTING: hanya kirim ke email milik sendiri
    if ($this->modeTestingEmail) {

        $mahasiswa = [
            [
                'nama' => 'Testing',
                'email' => $this->emailTesting
            ]
        ];

    } else {

        // MODE PRODUKSI: ambil mahasiswa aktif berdasarkan prodi
        $mahasiswa = $this->mahasiswaModel
            ->getEmailMahasiswaAktifByProdi($idProdi);
    }

    if (empty($mahasiswa)) {
        log_message(
            'warning',
            'Tidak ada penerima notifikasi untuk prodi: ' . implode(',', (array) $idProdi)
        );

        return;
    }

    $email = \Config\Services::email();

    $berhasil = 0;
    $gagal = 0;

    foreach ($mahasiswa as $mhs) {

        $email->clear(true);

        $email->setTo($mhs['email']);

        $email->setSubject(
            'Pemberitahuan Jadwal ' . $namaKegiatan
        );

        $namaPenerima = esc($mhs['nama']);
        $namaKegiatanEmail = esc($namaKegiatan);
        $jenisKegiatanEmail = esc($jenisKegiatan ?? '-');
        $tanggalMulaiEmail = esc($tanggalMulai);
        $tanggalSelesaiEmail = esc($tanggalSelesai);
        $statusEmail = esc($status);

        $pesan = "
            <h3>Pemberitahuan Kalender Skripsi</h3>

            <p>Halo {$namaPenerima},</p>

            <p>Berikut informasi jadwal kegiatan skripsi:</p>

            <p><b>Status:</b> {$statusEmail}</p>
            <p><b>Kegiatan:</b> {$namaKegiatanEmail}</p>
            <p><b>Jenis:</b> {$jenisKegiatanEmail}</p>
            <p><b>Tanggal Mulai:</b> {$tanggalMulaiEmail}</p>
            <p><b>Tanggal Selesai:</b> {$tanggalSelesaiEmail}</p>

            <p>Silakan perhatikan informasi jadwal tersebut melalui sistem Thesis-NG.</p>

            <p>Salam,<br>TheSIS Graduate</p>
        ";

        $email->setMessage($pesan);

        if ($email->send()) {
            $berhasil++;
        } else {
            $gagal++;

            log_message(
                'error',
                'Gagal mengirim notifikasi kalender ke: ' . $mhs['email']
            );
        }
    }

    log_message(
        'info',
        'Notifikasi kalender: ' . $status .
        ' | Berhasil: ' . $berhasil .
        ' | Gagal: ' . $gagal .
        ' | Mode testing: ' . ($this->modeTestingEmail ? 'AKTIF' : 'NONAKTIF')
    );
}


    public function kalender()

    {

         



        // Ambil Semester Aktif
        $semesterAktif = $this->semesterModel->where('status', 'AKTIF')->first();
        
        $jadwalGrouped = []; // Array untuk menampung data yang sudah digabung

       if ($semesterAktif) {
            // 1. Ambil data mentah
            $rawJadwal = $this->kalenderSkripsiModel
                            ->select('kalender_skripsi.*, program_studi.nama as nama_prodi')
                            ->join('program_studi', 'program_studi.id = kalender_skripsi.id_prodi')
                            ->where('kalender_skripsi.kode_semester', $semesterAktif['kode'])
                            ->orderBy('tanggal_mulai', 'DESC')
                            ->findAll();

            // 2. Lakukan Grouping Logic
            foreach ($rawJadwal as $row) {
                // Buat unique key berdasarkan atribut kegiatan (selain ID dan Prodi)
                // Kita anggap kegiatan sama jika Nama, Jenis, Mulai, dan Selesai-nya SAMA.
                $key = md5($row['nama_kegiatan'] . $row['jenis_kegiatan'] . $row['tanggal_mulai'] . $row['tanggal_selesai']);

                if (!isset($jadwalGrouped[$key])) {
                    // Jika belum ada, buat entry baru
                    $jadwalGrouped[$key] = [
                        'id_utama' => $row['id'], // ID ini dipakai sebagai referensi update
                        'nama_kegiatan' => $row['nama_kegiatan'],
                        'jenis_kegiatan' => $row['jenis_kegiatan'],
                        'tanggal_mulai' => $row['tanggal_mulai'],
                        'tanggal_selesai' => $row['tanggal_selesai'],
                        'prodi_list' => [], // Array nama prodi
                        'prodi_ids' => []   // Array ID prodi (untuk checkbox)
                    ];
                }

                // Masukkan data prodi ke entry tersebut
                $jadwalGrouped[$key]['prodi_list'][] = $row['nama_prodi'];
                $jadwalGrouped[$key]['prodi_ids'][] = $row['id_prodi'];
            }
        }

        $data = [
            "title" => "Kelola Kalender Skripsi (" . ($semesterAktif['nama'] ?? 'Tidak Ada Semester Aktif') . ")",
            "kegiatanSkripsi" => $jadwalGrouped, // Kirim data yang sudah di-group
            "listProdi" => $this->prodiModel->findAll(),
            "semesterAktif" => $semesterAktif
        ];

        return view("fakultas/kalender", $data);
    }



   public function insertKalender()
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    // Ambil semester aktif
    $semesterAktif = $this->semesterModel
        ->where('status', 'AKTIF')
        ->first();

    if (!$semesterAktif) {
        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Tidak ada Semester Aktif! Harap aktifkan semester terlebih dahulu."
        ]);

        return redirect()->to(base_url("fakultas/kalender"));
    }

    // Ambil data input
    $nama = $this->request->getPost(
        "namaKegiatan",
        FILTER_SANITIZE_SPECIAL_CHARS
    );

    $tglMulai = $this->request->getPost("tanggalMulai");
    $tglSelesai = $this->request->getPost("tanggalSelesai");
    $prodiDipilih = $this->request->getPost("prodi");
    $jenis = $this->request->getPost("jenis_kegiatan");

    if (empty($jenis)) {
        $jenis = null;
    }

    if (empty($prodiDipilih)) {
        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Pilih minimal satu Prodi!"
        ]);

        return redirect()->to(base_url("fakultas/kalender"));
    }

    // Simpan jadwal
    $db = \Config\Database::connect();
    $db->transBegin();

    foreach ($prodiDipilih as $idProdi) {
        $berhasilSimpan = $this->kalenderSkripsiModel->insert([
            'nama_kegiatan'   => $nama,
            'jenis_kegiatan'  => $jenis,
            'id_prodi'        => $idProdi,
            'kode_semester'   => $semesterAktif['kode'],
            'tanggal_mulai'   => $tglMulai,
            'tanggal_selesai' => $tglSelesai
        ]);

        if ($berhasilSimpan === false) {
            $db->transRollback();

            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Gagal",
                "text" => "Jadwal gagal disimpan."
            ]);

            return redirect()->to(base_url("fakultas/kalender"));
        }
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Terjadi kesalahan saat menyimpan jadwal."
        ]);

        return redirect()->to(base_url("fakultas/kalender"));
    }

    $db->transCommit();

    // Kirim notifikasi setelah seluruh jadwal berhasil disimpan
    foreach ($prodiDipilih as $idProdi) {
        $this->kirimNotifikasiKalender(
            $idProdi,
            $nama,
            $jenis,
            $tglMulai,
            $tglSelesai,
            'Jadwal Baru'
        );
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Berhasil",
        "text" => "Jadwal berhasil ditambahkan pada Semester Aktif."
    ]);

    return redirect()->to(base_url("fakultas/kalender"));
}


    public function updateKalender()
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    // 1. Ambil data input
    $idRef = $this->request->getPost('id');

    $namaBaru = $this->request->getPost(
        "namaKegiatan",
        FILTER_SANITIZE_SPECIAL_CHARS
    );

    $jenisBaru = $this->request->getPost("jenis_kegiatan");
    $mulaiBaru = $this->request->getPost("tanggalMulai");
    $selesaiBaru = $this->request->getPost("tanggalSelesai");
    $prodiInput = $this->request->getPost("prodi");

    if (empty($prodiInput)) {
        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Minimal satu prodi harus dipilih!"
        ]);

        return redirect()->back();
    }

    // Hilangkan ID prodi duplikat
    $prodiInput = array_unique($prodiInput);

    // 2. Ambil data lama
    $oldData = $this->kalenderSkripsiModel->find($idRef);

    if (!$oldData) {
        return redirect()->back();
    }

    // Simpan informasi jadwal lama untuk notifikasi pembatalan
    $namaLama = $oldData['nama_kegiatan'];
    $jenisLama = $oldData['jenis_kegiatan'];
    $mulaiLama = $oldData['tanggal_mulai'];
    $selesaiLama = $oldData['tanggal_selesai'];

    // 3. Cari semua record dalam satu kelompok jadwal
    $siblings = $this->kalenderSkripsiModel
        ->where('nama_kegiatan', $oldData['nama_kegiatan'])
        ->where('jenis_kegiatan', $oldData['jenis_kegiatan'])
        ->where('tanggal_mulai', $oldData['tanggal_mulai'])
        ->where('tanggal_selesai', $oldData['tanggal_selesai'])
        ->where('kode_semester', $oldData['kode_semester'])
        ->findAll();

    // Format: [id_prodi => id_record_kalender]
    $existingRecordsMap = [];

    foreach ($siblings as $sib) {
        $existingRecordsMap[$sib['id_prodi']] = $sib['id'];
    }

    // Simpan daftar prodi lama sebelum map diubah
    $prodiLama = array_keys($existingRecordsMap);

    // Tentukan prodi yang dihapus
    $prodiDihapus = array_diff($prodiLama, $prodiInput);

    // 4. Proses sinkronisasi database
    $db = \Config\Database::connect();
    $db->transBegin();

    foreach ($prodiInput as $idProdi) {

        if (array_key_exists($idProdi, $existingRecordsMap)) {

            // Prodi lama yang tetap dipilih: UPDATE
            $idToUpdate = $existingRecordsMap[$idProdi];

            $berhasil = $this->kalenderSkripsiModel->update(
                $idToUpdate,
                [
                    'nama_kegiatan'   => $namaBaru,
                    'jenis_kegiatan'  => $jenisBaru,
                    'tanggal_mulai'   => $mulaiBaru,
                    'tanggal_selesai' => $selesaiBaru
                ]
            );

            if ($berhasil === false) {
                $db->transRollback();

                session()->setFlashdata("message", [
                    "icon" => "error",
                    "title" => "Gagal",
                    "text" => "Gagal memperbarui jadwal."
                ]);

                return redirect()->to(base_url("fakultas/kalender"));
            }

            unset($existingRecordsMap[$idProdi]);

        } else {

            // Prodi baru: INSERT
            $berhasil = $this->kalenderSkripsiModel->insert([
                'nama_kegiatan'   => $namaBaru,
                'jenis_kegiatan'  => $jenisBaru,
                'id_prodi'        => $idProdi,
                'kode_semester'   => $oldData['kode_semester'],
                'tanggal_mulai'   => $mulaiBaru,
                'tanggal_selesai' => $selesaiBaru
            ]);

            if ($berhasil === false) {
                $db->transRollback();

                session()->setFlashdata("message", [
                    "icon" => "error",
                    "title" => "Gagal",
                    "text" => "Gagal menambahkan jadwal untuk prodi baru."
                ]);

                return redirect()->to(base_url("fakultas/kalender"));
            }
        }
    }

    // Hapus prodi lama yang tidak lagi dipilih
    foreach ($existingRecordsMap as $idProdi => $idToDelete) {

        $berhasil = $this->kalenderSkripsiModel->delete($idToDelete);

        if ($berhasil === false) {
            $db->transRollback();

            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Gagal",
                "text" => "Gagal menghapus jadwal prodi."
            ]);

            return redirect()->to(base_url("fakultas/kalender"));
        }
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Terjadi kesalahan saat memperbarui jadwal."
        ]);

        return redirect()->to(base_url("fakultas/kalender"));
    }

    $db->transCommit();

    // 5. Kirim notifikasi kepada prodi yang tetap dipilih dan prodi baru
    foreach ($prodiInput as $idProdi) {

        $statusNotifikasi = in_array($idProdi, $prodiLama)
            ? 'Jadwal Diperbarui'
            : 'Jadwal Baru';

        $this->kirimNotifikasiKalender(
            $idProdi,
            $namaBaru,
            $jenisBaru,
            $mulaiBaru,
            $selesaiBaru,
            $statusNotifikasi
        );
    }

    // 6. Kirim notifikasi pembatalan kepada prodi yang dihapus
    foreach ($prodiDihapus as $idProdi) {

        $this->kirimNotifikasiKalender(
            $idProdi,
            $namaLama,
            $jenisLama,
            $mulaiLama,
            $selesaiLama,
            'Jadwal Dibatalkan'
        );
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Berhasil",
        "text" => "Jadwal kegiatan berhasil diperbarui!"
    ]);

    return redirect()->to(base_url("fakultas/kalender"));
}

    public function deleteKalender($id)
    {

        



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $this->kalenderSkripsiModel->delete($id);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Kegiatan Berhasil", "text" => "Kegiatan Berhasil dihapus"]);

        return redirect()->to(base_url("fakultas/kalender"));// 1. Ambil data referensi
        $target = $this->kalenderSkripsiModel->find($id);
        
        if ($target) {
            // 2. Hapus BATCH (Hapus semua yang nama, jenis, dan tanggalnya sama di semester ini)
            $this->kalenderSkripsiModel
                 ->where('nama_kegiatan', $target['nama_kegiatan'])
                 ->where('jenis_kegiatan', $target['jenis_kegiatan'])
                 ->where('tanggal_mulai', $target['tanggal_mulai'])
                 ->where('tanggal_selesai', $target['tanggal_selesai'])
                 ->where('kode_semester', $target['kode_semester'])
                 ->delete();
        }
        
        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Kegiatan Berhasil", "text" => "Kegiatan Berhasil dihapus"]);

        return redirect()->to(base_url("fakultas/kalender"));

    }



    public function dosen()
    {
        

        $listDosen = $this->dosenModel->getAllDosenInfo();
        $listProdi = $this->prodiModel->findAll();

        $data = [
            "title" => "Kelola Dosen FTI",
            "listDosen" => $listDosen,
            "listProdi" => $listProdi,
        ];

        return view("fakultas/dosen", $data);
    }

    public function updateDosen()
    {
         

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dosenId = $this->request->getPost("idDosen");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);
        $prodiId = $this->request->getPost("prodi", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->dosenModel->isInitialAlreadyUsed($dosenId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Dosen Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("Fakultas/dosen"));
        }

        $dataDosen = $this->dosenModel->getDosenInfo($dosenId);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "email" => $email,
        ]);

        $this->dosenModel->update($dosenId, [
            "nama" => $nama,
            "email" => $email,
            "inisial" => $inisial,
            "id_prodi" => $prodiId,
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Dosen Berhasil", "text" => "Data dosen berhasil diubah!"]);
        return redirect()->to(base_url("Fakultas/dosen"));
    }



    public function profile()
    {
         

        $dataAkun = $this->fakultasModel->getFakultasInfo(session()->get("user_session")['id']);
        if ($dataAkun == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'title' => 'Ubah Data Diri',
            'dataDiri' => $dataAkun,
        ];

        return view("Fakultas/profile", $data);
    }


    public function saveProfile()
    {
         

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $idFakultas = $this->request->getPost("id");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);

        $dataFakultas = $this->fakultasModel->getFakultasInfo($idFakultas);
        if ($dataFakultas == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($this->akunModel->isEmailAlreadyUsed($dataFakultas['id_akun'], $email)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Diri Gagal", "text" => "Email telah digunakan!"]);
            return redirect()->to(base_url("Fakultas/profile"));
        }

        $this->akunModel->update($dataFakultas['id_akun'], [
            "email" => $email,
        ]);

        $this->fakultasModel->update($idFakultas, [
            "nama" => $nama,
            "email" => $email,
        ]);


        session()->set("user_session", [
            'id' => $dataFakultas['id'],
            'nama' => $nama,
            'email' => $email,
            'prodi' => "-",
            'roles' => ['fakultas'],
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Diri Berhasil", "text" => "Data diri berhasil diubah!"]);
        return redirect()->to(base_url("Fakultas/profile"));
    }


    public function rekapDosenPembimbing()
    {

         

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $pembimbing = [];
        if ($currentSemester != null)
            $pembimbing = $this->dosenModel->getDosenWithCountMahasiswaBimbinganByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [
            "title" => "Rekap Dosen Pembimbing FTI",
            "pembimbing" => $pembimbing,
            "semesterList" => $allSemester,
        ];

        return view("fakultas/rekap_dosen_pembimbing", $data);
    }


    public function detailRekapDospem($id_dosen, $kode_semester)
    {

         

        $dosen = $this->dosenModel->find($id_dosen);
        if ($dosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $semester = $this->semesterModel->find($kode_semester);
        if ($semester == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $mahasiswaBimbingan = $this->dosenModel->getMahasiswaBimbinganByIdDosenAndKodeSemester($dosen['id'], $kode_semester);

        $data = [
            "title" => "Detail Mahasiswa Bimbingan",
            "mahasiswaBimbingan" => $mahasiswaBimbingan,
            "dosen" => $dosen,
            "semester" => $semester,
        ];

        return view("fakultas/detail_rekap_dospem", $data);
    }


    private function authenticate($roles)
    {
        $userSession = session("user_session");

        if ($userSession == null) {
            return false;
        }

        $userRoles = AccessControl::rolesFromSession($userSession);

        if (AccessControl::isSuperAdmin($userRoles)) {
            return true;
        }

        return AccessControl::hasAnyRole($userRoles, (array) $roles);
    }
}
