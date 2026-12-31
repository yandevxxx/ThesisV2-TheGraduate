<?php


namespace App\Controllers;


use App\Libraries\AccessControl;
use CodeIgniter\I18n\Time;

use App\Models\MataKuliahModel;

class Kaprodi extends BaseController

{

    protected $proposalModel;

    protected $dosenModel;

    protected $mahasiswaModel;

    protected $bidangModel;

    protected $jenisTugasAkhirModel;

    protected $prodiModel;

    protected $semproModel;

    protected $pembimbingModel;

    protected $skripsiModel;

    protected $seminarPrasidangModel;

    protected $pengajuanPrasidangModel;

    protected $pengajuanSidangModel;

    protected $sidangSkripsiModel;

    protected $penilaianSidangModel;

    protected $makalahModel;

    protected $semesterModel;

    protected $akunModel;

    protected $modeSemproModel;

    protected $klienModel;

    protected $penilaianSidangNewModel;

    protected $penilaianSidangParamModel;

    protected $dashboardModel;

    protected $sidangAkhirModel;

    protected $rubrikPenilaianModel;

    protected $rubrikVersiModel;

    protected $rubrikKelompokModel;

    protected $rubrikKriteriaModel;

    protected $rubrikTingkatModel;

    protected $rubrikDeskripsiTingkatModel;

    protected $rubrikKonversiNilaiModel;

    public function __construct()
    {

        $this->proposalModel = new \App\Models\ProposalModel();

        $this->dosenModel = new \App\Models\DosenModel();

        $this->jenisTugasAkhirModel = new \App\Models\JenisTugasAkhirModel();

        $this->mahasiswaModel = new \App\Models\MahasiswaModel();

        $this->bidangModel = new \App\Models\BidangModel();

        $this->prodiModel = new \App\Models\ProgramStudiModel();

        $this->semproModel = new \App\Models\SeminarProposalModel();

        $this->pembimbingModel = new \App\Models\PembimbingModel();

        $this->skripsiModel = new \App\Models\SkripsiModel();

        $this->pengajuanPrasidangModel = new \App\Models\PengajuanPrasidangModel();

        $this->pengajuanSidangModel = new \App\Models\PengajuanSidangModel();

        $this->seminarPrasidangModel = new \App\Models\SeminarPrasidangModel();

        $this->sidangSkripsiModel = new \App\Models\SidangSkripsiModel();

        $this->penilaianSidangModel = new \App\Models\PenilaianSidangModel();

        $this->makalahModel = new \App\Models\MakalahModel();

        $this->semesterModel = new \App\Models\SemesterModel();

        $this->akunModel = new \App\Models\AkunModel();

        $this->modeSemproModel = new \App\Models\ModeSemproModel();

        $this->klienModel = new \App\Models\KlienModel();

        $this->penilaianSidangNewModel = new \App\Models\PenilaianSidangNewModel();

        $this->penilaianSidangParamModel = new \App\Models\PenilaianSidangParamModel();

        $this->dashboardModel = new \App\Models\DashboardModel();

        $this->sidangAkhirModel = model('App\Models\SidangAkhirModel');

        $this->rubrikPenilaianModel = new \App\Models\RubrikPenilaianModel();

        $this->rubrikVersiModel = new \App\Models\RubrikVersiModel();

        $this->rubrikKelompokModel = new \App\Models\RubrikKelompokModel();

        $this->rubrikKriteriaModel = new \App\Models\RubrikKriteriaModel();

        $this->rubrikTingkatModel = new \App\Models\RubrikTingkatModel();

        $this->rubrikDeskripsiTingkatModel = new \App\Models\RubrikDeskripsiTingkatModel();
        
        $this->rubrikKonversiNilaiModel = new \App\Models\RubrikKonversiNilaiModel();
    }



    public function index()
    {

        

        return redirect()->to(base_url('kaprodi/dashboard'));
    }




    public function dashboard()
    {
        $db = \Config\Database::connect();

        // ==========================================================
        // 1. DETEKSI "JALUR KHUSUS" (SOLUSI FINAL)
        // ==========================================================
        // Ambil email dari session
        $sess_data   = session()->get('user_session');
        $email_login = $sess_data['email'] ?? '';

        // LOGIKA PENENTUAN ID PRODI (HARDCODE BIAR PASTI BENAR)
        if ($email_login == 'pdsi.yarsi@gmail.com') {
            // Kalau email ini yg login, LANGSUNG SET KE 2 (PdSI)
            $id_prodi = 2;
        } elseif ($email_login == 'teknik.informatika@gmail.com') {
            // Kalau email ini yg login, LANGSUNG SET KE 1 (TI)
            $id_prodi = 1;
        } else {
            // Kalau bukan dua email sakti di atas, baru cari di database
            // (Siapa tau Kaprodi beneran yg login pake NIDN)
            $dosen = $db->table('dosen')->where('email', $email_login)->get()->getRowArray();
            $id_prodi = ($dosen && !empty($dosen['id_prodi'])) ? $dosen['id_prodi'] : 1;
        }

        // Judul Dinamis
        $nama_prodi = ($id_prodi == 1) ? 'Teknik Informatika' : 'Perpustakaan & Sains Informasi';


        // ==========================================================
        // 2. LOGIKA SEMESTER (JANGAN DIHAPUS, BIAR GAK ERROR)
        // ==========================================================
        $list_semester = $db->table('semester')->orderBy('kode', 'DESC')->get()->getResultArray();
        $selected_semester = $this->request->getVar('filter_semester');

        if (empty($selected_semester)) {
            $sem_aktif = $db->table('semester')->where('status', 'AKTIF')->get()->getRow();
            $selected_semester = ($sem_aktif) ? $sem_aktif->kode : ($list_semester[0]['kode'] ?? null);
        }

        // ==========================================================
        // STATISTIK DASHBOARD KAPRODI
        // ==========================================================

        // Total mahasiswa TA pada prodi dan semester terpilih
        $total_mahasiswa_ta = $db->table('skripsi')
        ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
        ->where('mahasiswa.id_prodi', $id_prodi)
        ->where('skripsi.kode_semester', $selected_semester)
        ->countAllResults();

        // Mahasiswa yang sudah lulus
        $total_lulus = $db->table('skripsi')
        ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
        ->where('mahasiswa.id_prodi', $id_prodi)
        ->where('skripsi.kode_semester', $selected_semester)
        ->where('skripsi.status', 'Lulus')
        ->countAllResults();

        // Mahasiswa yang belum lulus (Dalam Pengerjaan)
        $total_belum_lulus = $db->table('skripsi')
        ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
        ->where('mahasiswa.id_prodi', $id_prodi)
        ->where('skripsi.kode_semester', $selected_semester)
        ->where('skripsi.status', 'Dalam Pengerjaan')
        ->countAllResults();

// Total dosen pada prodi
$total_dosen = $db->table('dosen')
    ->where('id_prodi', $id_prodi)
    ->countAllResults();

// Persentase kelulusan
$persentase_lulus = $total_mahasiswa_ta > 0
    ? round(($total_lulus / $total_mahasiswa_ta) * 100, 1)
    : 0;

$persentase_belum_lulus = $total_mahasiswa_ta > 0
    ? round(($total_belum_lulus / $total_mahasiswa_ta) * 100, 1)
    : 0;

        // ==========================================================
        // 3. QUERY DATA PIE CHART (Sesuai ID Prodi yg sudah dipaksa tadi)
        // ==========================================================

        // Sempro
        $builderSempro = $db->table('seminar_proposal')
            ->join('proposal', 'proposal.id = seminar_proposal.id_proposal')
            ->join('mahasiswa', 'mahasiswa.npm = proposal.npm')
            ->where('mahasiswa.id_prodi', $id_prodi);
        if ($selected_semester) $builderSempro->where('proposal.kode_semester', $selected_semester);
        $jumlah_sempro = $builderSempro->countAllResults();

        // Prasidang
        $builderPrasidang = $db->table('seminar_prasidang')
            ->join('skripsi', 'skripsi.id = seminar_prasidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_prodi);
        if ($selected_semester) $builderPrasidang->where('skripsi.kode_semester', $selected_semester);

        // ==========================================================
        // 3A. QUERY DAFTAR MAHASISWA BERDASARKAN TAHAP
        // ==========================================================

        // A. Mahasiswa Seminar Proposal
        $mahasiswa_sempro = $db->table('seminar_proposal')
            ->select('mahasiswa.npm, mahasiswa.nama, MAX(seminar_proposal.tanggal) AS tanggal_terbaru')
            ->join('proposal', 'proposal.id = seminar_proposal.id_proposal')
            ->join('mahasiswa', 'mahasiswa.npm = proposal.npm')
            ->where('mahasiswa.id_prodi', $id_prodi)
            ->where('proposal.kode_semester', $selected_semester)
            ->groupBy('mahasiswa.npm, mahasiswa.nama')
            ->orderBy('tanggal_terbaru', 'DESC')
            ->get()
            ->getResultArray();


        $mahasiswa_prasidang = $db->table('seminar_prasidang')
            ->select('mahasiswa.npm, mahasiswa.nama, MAX(seminar_prasidang.tanggal) AS tanggal_terbaru')
            ->join('skripsi', 'skripsi.id = seminar_prasidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_prodi)
            ->where('skripsi.kode_semester', $selected_semester)
            ->groupBy('mahasiswa.npm, mahasiswa.nama')
            ->orderBy('tanggal_terbaru', 'DESC')
            ->get()
            ->getResultArray();

        // C. Mahasiswa Sidang Skripsi
        $mahasiswa_sidang = $db->table('sidang_skripsi')
            ->select('mahasiswa.npm, mahasiswa.nama, MAX(sidang_skripsi.tanggal) AS tanggal_terbaru')
            ->join('skripsi', 'skripsi.id = sidang_skripsi.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_prodi)
            ->where('skripsi.kode_semester', $selected_semester)
            ->groupBy('mahasiswa.npm, mahasiswa.nama')
            ->orderBy('tanggal_terbaru', 'DESC')
            ->get()
            ->getResultArray();

        $jumlah_prasidang = $builderPrasidang->countAllResults();

        // Sidang
        $builderSidang = $db->table('sidang_skripsi')
            ->join('skripsi', 'skripsi.id = sidang_skripsi.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('mahasiswa.id_prodi', $id_prodi);
        if ($selected_semester) $builderSidang->where('skripsi.kode_semester', $selected_semester);
        $jumlah_sidang = $builderSidang->countAllResults();


        // ==========================================================
        // 4. QUERY BAR CHART PEMBIMBING (URUTKAN ALFABET A-Z)
        // ==========================================================
        $queryBar = $db->table('dosen')
            ->select('dosen.inisial, dosen.nama, COUNT(pembimbing.id) as jumlah_bimbingan')
            ->join('pembimbing', 'pembimbing.id_dosen = dosen.id')
            ->join('skripsi', 'skripsi.id = pembimbing.id_skripsi')
            ->where('dosen.id_prodi', $id_prodi)
            ->where('skripsi.kode_semester', $selected_semester)
            ->groupBy('dosen.id')
            ->orderBy('dosen.inisial', 'ASC') // <--- UBAH INI (Biar urut A-Z)
            ->get()->getResultArray();

        $label_pembimbing = [];
        $value_pembimbing = [];
        foreach ($queryBar as $row) {
            $label_pembimbing[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $value_pembimbing[] = $row['jumlah_bimbingan'];
        }


        // ==========================================================
        // 5. QUERY SISANYA (URUTKAN ALFABET MANUAL DI PHP)
        // ==========================================================
        
        // Fungsi pembantu buat ngurutin Array berdasarkan Inisial/Nama
        $sort_by_name = function($a, $b) {
            $nameA = !empty($a['inisial']) ? $a['inisial'] : $a['nama'];
            $nameB = !empty($b['inisial']) ? $b['inisial'] : $b['nama'];
            return strcasecmp($nameA, $nameB); // A-Z sorting
        };

        // --- A. Reviewer Sempro ---
        $data_rev_sempro = $this->dashboardModel->getBebanReviewerSempro($selected_semester, $id_prodi);
        usort($data_rev_sempro, $sort_by_name); // <--- Urutkan A-Z
        
        $lbl_rev_sempro = []; $val_rev_sempro = [];
        foreach ($data_rev_sempro as $row) {
            $lbl_rev_sempro[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $val_rev_sempro[] = $row['jumlah_uji'];
        }

        // --- B. Reviewer Pra-Sidang ---
        $data_rev_pra = $this->dashboardModel->getBebanReviewerPrasidang($selected_semester, $id_prodi);
        usort($data_rev_pra, $sort_by_name); // <--- Urutkan A-Z

        $lbl_rev_pra = []; $val_rev_pra = [];
        foreach ($data_rev_pra as $row) {
            $lbl_rev_pra[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $val_rev_pra[] = $row['jumlah_uji'];
        }

        // --- C. Penguji Sidang ---
        $data_sidang_akhir = $this->dashboardModel->getBebanPengujiSidang($selected_semester, $id_prodi);
        usort($data_sidang_akhir, $sort_by_name); // <--- Urutkan A-Z

        $lbl_sidang_akhir = []; $val_sidang_akhir = [];
        foreach ($data_sidang_akhir as $row) {
            $lbl_sidang_akhir[] = !empty($row['inisial']) ? $row['inisial'] : $row['nama'];
            $val_sidang_akhir[] = $row['jumlah_uji'];
        }


        // ==========================================================
        // 6. PACKING DATA
        // ==========================================================
        $data = [
            'total_mahasiswa_ta'    => $total_mahasiswa_ta,
            'total_lulus'           => $total_lulus,
            'total_belum_lulus'     => $total_belum_lulus,
            'total_dosen'            => $total_dosen,
            'persentase_lulus'       => $persentase_lulus,
            'persentase_belum_lulus' => $persentase_belum_lulus,

            'title'             => 'Dasbor Prodi ' . $nama_prodi,
            'list_semester'     => $list_semester,      
            'selected_semester' => $selected_semester,  

            'pie_sempro'    => $jumlah_sempro,
            'pie_prasidang' => $jumlah_prasidang,
            'pie_sidang'    => $jumlah_sidang,

            'mahasiswa_sempro'    => $mahasiswa_sempro,
            'mahasiswa_prasidang' => $mahasiswa_prasidang,
            'mahasiswa_sidang'    => $mahasiswa_sidang,

            'lbl_pembimbing' => json_encode($label_pembimbing), 
            'val_pembimbing' => json_encode($value_pembimbing), 

            'lbl_sempro'     => json_encode($lbl_rev_sempro), 
            'val_sempro'     => json_encode($val_rev_sempro),

            'lbl_pra'        => json_encode($lbl_rev_pra),    
            'val_pra'        => json_encode($val_rev_pra),

            'lbl_sidang'     => json_encode($lbl_sidang_akhir),
            'val_sidang'     => json_encode($val_sidang_akhir),
        ];

        return view('kaprodi/dashboard', $data);
    }



    public function proposal()
    {

        


        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $proposal = [];
        if ($currentSemester != null)
            $proposal = $this->proposalModel->getProposalMahasiswaByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $bidang = $this->bidangModel->findAll();

        $data = [

            "title" => "Proposal Mahasiswa " . $prodi['inisial'],

            "proposal" => $proposal,

            "bidang" => $bidang,

            "dosen" => $dosen,

            "semesterList" => $allSemester,

        ];

        return view("kaprodi/proposal", $data);
    }



    public function skripsi()
    {

        //autentikasi

       

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $skripsi = [];
        if ($currentSemester != null)
            $skripsi = $this->skripsiModel->getSkripsiMahasiswaByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            "title" => "Skripsi Mahasiswa " . $prodi['inisial'],

            "skripsi" => $skripsi,

            "semesterList" => $allSemester,

        ];

        return view("kaprodi/skripsi", $data);
    }

    public function ubahStatusSkripsi()
    {
        //autentikasi
       

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $id = $this->request->getPost("id", FILTER_SANITIZE_SPECIAL_CHARS);

        $skripsi = $this->skripsiModel->find($id);
        if ($skripsi == null) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Status Skripsi Gagal", "text" => "Data Skripsi tidak ditemukan"]);
            return redirect()->to(base_url("Kaprodi/skripsi"));
        }

        $status = $this->request->getPost("status", FILTER_SANITIZE_SPECIAL_CHARS);
        if ($status != STATUS_SKRIPSI_DALAMPENGERJAAN && $status != STATUS_SKRIPSI_TIDAKLULUS && $status != STATUS_SKRIPSI_LULUS) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Status Skripsi Gagal", "text" => "Status tidak sesuai"]);
            return redirect()->to(base_url("Kaprodi/skripsi"));
        }

        $this->skripsiModel->update($id, [
            'status' => $status,
            'tanggal_selesai_skripsi' => date_format(Time::now('Asia/Jakarta', 'en_us'), 'Y-m-d H:i:s'),
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Status Skripsi Berhasil", "text" => "Status Skripsi milik " . $skripsi['npm'] . " berhasil diubah menjadi $status"]);
        return redirect()->back();
    }



    public function makalah()
    {

        



        //$dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $makalah = [];
        if ($currentSemester != null)
            $makalah = $this->makalahModel->getAllMakalahByIdProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            "title" => "Makalah Mahasiswa " . $prodi['inisial'],

            "makalah" => $makalah,

            "semesterList" => $allSemester,

        ];

        return view("kaprodi/makalah", $data);
    }





    public function rekapDosenPembimbing()
    {

        //autentikasi
       
        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $pembimbing = [];
        if ($currentSemester != null)
            $pembimbing = $this->dosenModel->getDosenWithCountMahasiswaBimbinganByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [
            "title" => "Rekap Dosen Pembimbing " . $prodi['inisial'],
            "pembimbing" => $pembimbing,
            "semesterList" => $allSemester,
        ];

        return view("kaprodi/rekap_dosen_pembimbing", $data);
    }



    public function detailRekapDospem($id_dosen, $kode_semester)
    {

        //autentikasi
       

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

        return view("kaprodi/detail_rekap_dospem", $data);
    }



    public function penilaianSidang()
    {

        //autentikasi

       

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $mahasiswa = [];
        if ($currentSemester != null)
            $mahasiswa = $this->sidangSkripsiModel->getAllSidangSkripsiByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            'title' => 'Penilaian Sidang Mahasiswa',

            'mahasiswa' => $mahasiswa,

            'semesterList' => $allSemester,

        ];

        return view("kaprodi/penilaian_sidang", $data);
    }



    
public function hasilSidangSkripsi($idSkripsi)
{
    // Autentikasi

    // Ambil data skripsi
    $lastSkripsi = $this->skripsiModel->find($idSkripsi);

    if ($lastSkripsi == null || $idSkripsi == null) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Ambil data mahasiswa
    $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);

    // Ambil data sidang
    $sidangSkripsi = $this->sidangSkripsiModel
        ->where(['id_skripsi' => $idSkripsi])
        ->find();

    if ($sidangSkripsi == null || $idSkripsi == null) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Ambil informasi program studi
    $prodiMahasiswa = $this->prodiModel->find(
        $mahasiswa['id_prodi'] ?? null
    );

    $inisialProdi = strtoupper(
        trim((string) ($prodiMahasiswa['inisial'] ?? ''))
    );

    // Ambil jenis tugas akhir
    $jenisTA = $lastSkripsi['jenis'];

    // =====================================================
    // 1. SIDANG LAMA
    // =====================================================

    $tahunAkademik = explode("-", $lastSkripsi['kode_semester'])[0];
    $semester = explode("-", $lastSkripsi['kode_semester'])[1];

    if (
        $tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA &&
        $semester <= BATAS_SEMESTER_LAMA
    ) {
        return $this->hasilSidangSkripsiOld(
            $lastSkripsi,
            $mahasiswa,
            $sidangSkripsi
        );
    }

    // =====================================================
    // 2. PROYEK AKHIR
    // =====================================================
    // Proyek Akhir harus diperiksa terlebih dahulu.
    // Jangan sampai masuk ke perhitungan rubrik dinamis TI
    // yang menggunakan rumus berbeda.

    if (
        in_array(
            $jenisTA,
            [
                JENIS_SKRIPSI_PROYEK_MANDIRI,
                JENIS_SKRIPSI_PROYEK_TIM
            ],
            true
        )
    ) {
        return $this->hasilSidangSkripsiProyek(
            $lastSkripsi,
            $mahasiswa,
            $sidangSkripsi
        );
    }

    // =====================================================
    // 3. SKRIPSI REGULER TI
    // =====================================================

    if ($inisialProdi === 'TI') {

        $hasilDinamis = $this->hitungHasilRubrikDinamisTI(
            $sidangSkripsi[0]['id'],
            $mahasiswa['id_prodi'] ?? null,
            $jenisTA
        );

        if ($hasilDinamis !== null) {
            return $this->hasilSidangSkripsiDinamisTI(
                $lastSkripsi,
                $mahasiswa,
                $sidangSkripsi,
                $hasilDinamis
            );
        }

    }

    // =====================================================
    // 4. SKRIPSI PDSI
    // =====================================================

    elseif ($inisialProdi === 'PDSI') {

        // PDSI menggunakan perhitungan rubrik tersendiri.
        // Tidak menggunakan tabel rubrik_kelompok_peran TI.

        $hasilDinamis = $this->hitungHasilRubrikDinamisPDSI(
            $sidangSkripsi[0]['id'],
            $mahasiswa['id_prodi'] ?? null,
            $jenisTA
        );

        if ($hasilDinamis !== null) {
            return $this->hasilSidangSkripsiDinamisTI(
                $lastSkripsi,
                $mahasiswa,
                $sidangSkripsi,
                $hasilDinamis
            );
        }
    }

    // =====================================================
    // 5. SKRIPSI REGULER NON-PROYEK
    // =====================================================

    if ($jenisTA == JENIS_SKRIPSI_REGULER) {

        return $this->hasilSidangSkripsiNonProyek(
            $lastSkripsi,
            $mahasiswa,
            $sidangSkripsi
        );
    }

    // Jika jenis tugas akhir tidak dikenali
    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
}



    /**
     * Menampilkan hasil sidang PDSI dari sumber penilaian yang sama dengan
     * halaman hasil penilaian mahasiswa (penilaian_sidang_new).
     * Pembimbing Ilmu 1 dan 2 digabung sebagai satu kelompok penilai.
     */
    private function hasilSidangSkripsiPDSI($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $db = \Config\Database::connect();
        $sidang = $sidangSkripsi[0];

        $rows = $db->table('penilaian_sidang_new psn')
            ->select('psn.id_rubrik, psn.id_penilai, psn.peran_penilai, psn.nilai, d.nama AS nama_penilai, psp.konten, psp.tipe')
            ->join('dosen d', 'd.id = psn.id_penilai', 'left')
            ->join('penilaian_sidang_param psp', 'psp.id = psn.id_rubrik', 'left')
            ->where('psn.id_sidang_skripsi', $sidang['id'])
            ->orderBy('psn.id_rubrik', 'ASC')
            ->get()->getResultArray();

        $normalisasiPeran = static function ($peran) {
            $peran = strtoupper(trim((string) $peran));
            if (in_array($peran, ['PEMBIMBING ILMU 1', 'PEMBIMBING ILMU 2', 'PEMBIMBING ILMU'], true)) {
                return 'Pembimbing Ilmu';
            }
            if (in_array($peran, ['DOSEN PENGUJI', 'PENGUJI', 'PENGUJI ILMU'], true)) {
                return 'Penguji Ilmu';
            }
            if (in_array($peran, ['PEMBIMBING AGAMA', 'PENGUJI AGAMA'], true)) {
                return 'Pembimbing Agama';
            }
            return trim((string) $peran);
        };

        $urutanKategori = ['Pembimbing Ilmu', 'Penguji Ilmu', 'Pembimbing Agama'];
        $penilaiPerKategori = [];
        $aspekMap = [];

        foreach ($rows as $row) {
            $kategori = $normalisasiPeran($row['peran_penilai'] ?? '');
            if ($kategori === '') {
                continue;
            }

            if (!isset($penilaiPerKategori[$kategori])) {
                $penilaiPerKategori[$kategori] = [
                    'nama' => [],
                    'nilai_per_penilai' => [],
                    'nilai' => null,
                    'kategori' => $kategori,
                    'bobot' => 0,
                    'kontribusi' => null,
                ];
            }

            $idPenilai = (string) ($row['id_penilai'] ?? '');
            if (!empty($row['nama_penilai'])) {
                $penilaiPerKategori[$kategori]['nama'][$idPenilai] = $row['nama_penilai'];
            }
            $penilaiPerKategori[$kategori]['nilai_per_penilai'][$idPenilai][] = (float) $row['nilai'];

            $namaAspek = trim((string) ($row['konten'] ?? ''));
            if ($namaAspek !== '') {
                if (!isset($aspekMap[$namaAspek])) {
                    $aspekMap[$namaAspek] = [
                        'nama' => $namaAspek,
                        'bobot' => '',
                        'pembimbing' => null,
                        'penguji' => null,
                        'agama' => null,
                    ];
                }
                $kolom = $kategori === 'Pembimbing Ilmu' ? 'pembimbing'
                    : ($kategori === 'Penguji Ilmu' ? 'penguji'
                    : ($kategori === 'Pembimbing Agama' ? 'agama' : null));
                if ($kolom !== null) {
                    $aspekMap[$namaAspek][$kolom] = isset($aspekMap[$namaAspek][$kolom])
                        ? array_merge((array) $aspekMap[$namaAspek][$kolom], [(float) $row['nilai']])
                        : [(float) $row['nilai']];
                }
            }
        }

        $daftarPenilai = [];
        foreach ($urutanKategori as $kategori) {
            if (!isset($penilaiPerKategori[$kategori])) {
                continue;
            }
            $semuaNilaiPenilai = [];
            foreach ($penilaiPerKategori[$kategori]['nilai_per_penilai'] as $nilaiPenilai) {
                if (!empty($nilaiPenilai)) {
                    $semuaNilaiPenilai[] = array_sum($nilaiPenilai) / count($nilaiPenilai);
                }
            }
            $daftarPenilai[] = [
                'kategori' => $kategori,
                'nama' => implode(' / ', array_values(array_unique($penilaiPerKategori[$kategori]['nama']))),
                'nilai' => empty($semuaNilaiPenilai) ? null : round(array_sum($semuaNilaiPenilai) / count($semuaNilaiPenilai), 2),
                'bobot' => 0,
                'kontribusi' => null,
            ];
        }

        $daftarAspek = [];
        foreach ($aspekMap as $aspek) {
            foreach (['pembimbing', 'penguji', 'agama'] as $kolom) {
                if (is_array($aspek[$kolom])) {
                    $aspek[$kolom] = empty($aspek[$kolom])
                        ? null
                        : round(array_sum($aspek[$kolom]) / count($aspek[$kolom]), 2);
                }
            }
            $nilaiAspek = array_filter(
                [$aspek['pembimbing'], $aspek['penguji'], $aspek['agama']],
                static fn($nilai) => $nilai !== null
            );
            $aspek['rata'] = empty($nilaiAspek)
                ? null
                : round(array_sum($nilaiAspek) / count($nilaiAspek), 2);
            $daftarAspek[] = $aspek;
        }

        // Halaman mahasiswa PDSI menggunakan total_nilai sidang sebagai nilai gabungan.
        $nilaiAkhir = isset($sidang['total_nilai']) && $sidang['total_nilai'] !== ''
            ? (float) $sidang['total_nilai']
            : null;

        $hasilAkhir = [
            'nilai' => $nilaiAkhir,
            'nilai_angka' => null,
            'predikat' => $sidang['grade'] ?? null,
            'status' => $sidang['status'] ?? null,
            'total_bobot' => 100,
        ];

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'hasilAkhir' => $hasilAkhir,
            'daftarPenilai' => $daftarPenilai,
            'daftarAspek' => $daftarAspek,
            'totalBobot' => 100,
            'versiRubrik' => [],
        ];

        return view('kaprodi/hasil_sidang_skripsi_dinamis', $data);
    }

    /**
     * Menghitung hasil sidang PDSI dari penilaian_sidang_detail.
     * Perhitungan dibuat sama dengan halaman hasil penilaian mahasiswa PDSI:
     * nilai tiap penilai adalah rata-rata nilai kriterianya, lalu nilai akhir
     * merupakan rata-rata kategori Pembimbing Ilmu, Penguji Ilmu, dan Agama.
     * Bobot kelompok dipakai untuk rincian aspek, bukan untuk mengubah nilai akhir.
     */
    private function hitungHasilRubrikDinamisPDSI($idSidang, $idProdi = null, $jenisTA = null)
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

        // Susun rincian berdasarkan NAMA kelompok dan kriteria, bukan ID.
        // ID kelompok/kriteria berbeda antarversi rubrik, sehingga pengelompokan
        // berdasarkan ID membuat rincian tampil dobel/acak saat ada versi lama.
        $normalisasiNama = static function ($nama) {
            $nama = preg_replace('/\s+/', ' ', trim((string) $nama));
            return mb_strtolower($nama);
        };

        // Cari versi rubrik aktif milik prodi dan jenis TA mahasiswa.
        $idVersiAktif = null;
        if ($idProdi !== null && $jenisTA !== null) {
            $jenisRows = $db->table('jenis_tugas_akhir')
                ->where('id_prodi', $idProdi)
                ->get()->getResultArray();

            foreach ($jenisRows as $jenisRow) {
                if ($normalisasiNama($jenisRow['nama_jenis_tugas_akhir'] ?? '') === $normalisasiNama($jenisTA)) {
                    $rubrik = $db->table('rubrik_penilaian')
                        ->where('id_jenis_tugas_akhir', $jenisRow['id_jenis_tugas_akhir'])
                        ->get()->getRowArray();
                    if ($rubrik) {
                        $versiAktif = $db->table('rubrik_versi')
                            ->where('id_rubrik', $rubrik['id_rubrik'])
                            ->where('status', 'aktif')
                            ->orderBy('nomor_versi', 'DESC')
                            ->get()->getRowArray();
                        $idVersiAktif = $versiAktif['id_versi'] ?? null;
                    }
                    break;
                }
            }
        }

        $bobotKelompokAktif = [];
        if ($idVersiAktif) {
            $kelompokAktif = $db->table('rubrik_kelompok')
                ->where('id_versi', $idVersiAktif)
                ->orderBy('urutan', 'ASC')
                ->get()->getResultArray();
            foreach ($kelompokAktif as $kelompokAktifRow) {
                $key = $normalisasiNama($kelompokAktifRow['nama_kelompok'] ?? '');
                if ($key !== '') {
                    $bobotKelompokAktif[$key] = (float) ($kelompokAktifRow['bobot'] ?? 0);
                }
            }
        }

        $kelompokMap = [];
        foreach ($nilaiRows as $row) {
            $namaKelompok = trim((string) ($row['nama_kelompok'] ?? ''));
            $namaKriteria = trim((string) ($row['nama_kriteria'] ?? ''));
            $keyKelompok = $normalisasiNama($namaKelompok);
            $keyKriteria = $normalisasiNama($namaKriteria);
            if ($keyKelompok === '' || $keyKriteria === '') {
                continue;
            }

            if (!isset($kelompokMap[$keyKelompok])) {
                $kelompokMap[$keyKelompok] = [
                    'nama' => $namaKelompok,
                    'urutan' => (int) ($row['urutan_kelompok'] ?? 999999),
                    'bobot' => $bobotKelompokAktif[$keyKelompok] ?? (float) ($row['bobot_kelompok'] ?? 0),
                    'kriteria' => [],
                ];
            }

            if (!isset($kelompokMap[$keyKelompok]['kriteria'][$keyKriteria])) {
                $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria] = [
                    'nama' => $namaKriteria,
                    'urutan' => (int) ($row['urutan_kriteria'] ?? 999999),
                    'bobot' => (float) ($row['bobot_kriteria'] ?? 0),
                    'nilai_pembimbing' => [],
                    'nilai_penguji' => [],
                    'nilai_agama' => [],
                ];
            }

            if (!is_numeric($row['nilai'] ?? null)) {
                continue;
            }

            $peranAsli = trim((string) ($row['peran_penilai'] ?? ''));
            $kategori = $peranPDSI[$peranAsli] ?? $peranAsli;
            $nilai = (float) $row['nilai'];
            if ($kategori === 'Pembimbing Ilmu') {
                $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_pembimbing'][] = $nilai;
            } elseif ($kategori === 'Penguji Ilmu') {
                $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_penguji'][] = $nilai;
            } elseif ($kategori === 'Pembimbing Agama') {
                $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_agama'][] = $nilai;
            }
        }

        uasort($kelompokMap, static fn($a, $b) => $a['urutan'] <=> $b['urutan']);

        $daftarAspek = [];
        foreach ($kelompokMap as $kelompok) {
            uasort($kelompok['kriteria'], static fn($a, $b) => $a['urutan'] <=> $b['urutan']);
            $aspek = [
                'nama' => $kelompok['nama'],
                'bobot' => $kelompok['bobot'],
            ];
            foreach ([
                'pembimbing' => 'nilai_pembimbing',
                'penguji' => 'nilai_penguji',
                'agama' => 'nilai_agama',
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
                [$aspek['pembimbing'], $aspek['penguji'], $aspek['agama']],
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

        if (($hasil['nilai'] ?? null) !== null && ($idVersiAktif || count($versiIds) === 1)) {
            $nilaiAkhir = (float) $hasil['nilai'];
            $idVersiKonversi = $idVersiAktif ?: $versiIds[0];
            $konversiRows = $db->table('rubrik_konversi_nilai')
                ->where('id_versi', $idVersiKonversi)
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
 * Menghitung hasil sidang TI berdasarkan rubrik dinamis
 * yang benar-benar digunakan saat dosen menyimpan penilaian.
 *
 * Perhitungan nilai penilai dan nilai akhir disamakan dengan
 * halaman hasil penilaian mahasiswa.
 */
private function hitungHasilRubrikDinamisTI($idSidang, $idProdi = null, $jenisTA = null)
{
    $db = \Config\Database::connect();

    // ==========================================================
    // 1. AMBIL NILAI YANG TERSIMPAN
    // ==========================================================
    $nilaiRows = $db->table('penilaian_sidang_detail psd')
        ->select('
            psd.*,
            rkr.id_kelompok,
            rkr.nama_kriteria,
            rkr.bobot_kriteria,
            rkr.urutan AS urutan_kriteria,
            rk.nama_kelompok,
            rk.bobot AS bobot_kelompok,
            rk.urutan AS urutan_kelompok,
            d.nama AS nama_penilai
        ')
        ->join('rubrik_kriteria rkr', 'rkr.id_kriteria = psd.id_kriteria', 'left')
        ->join('rubrik_kelompok rk', 'rk.id_kelompok = rkr.id_kelompok', 'left')
        ->join('dosen d', 'd.id = psd.id_penilai', 'left')
        ->where('psd.id_sidang_skripsi', $idSidang)
        ->orderBy('rk.urutan', 'ASC')
        ->orderBy('rkr.urutan', 'ASC')
        ->get()
        ->getResultArray();

    if (empty($nilaiRows)) {
        return null;
    }

    // ==========================================================
    // 2. AMBIL VERSI RUBRIK YANG DIGUNAKAN SAAT PENILAIAN
    // ==========================================================
    $versiIds = array_values(array_unique(array_filter(
        array_map(
            'intval',
            array_column($nilaiRows, 'id_versi')
        ),
        static fn($id) => $id > 0
    )));

    $rubrikRows = [];

    if (!empty($versiIds)) {
        $rubrikRows = $db->table('rubrik_kelompok rk')
            ->select('
                rk.id_kelompok,
                rk.nama_kelompok,
                rk.bobot,
                rk.urutan,
                rkr.id_kriteria,
                rkr.nama_kriteria,
                rkr.bobot_kriteria,
                rkr.urutan AS urutan_kriteria,
                rkp.peran_penilai
            ')
            ->join('rubrik_kriteria rkr', 'rkr.id_kelompok = rk.id_kelompok', 'left')
            ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok', 'left')
            ->whereIn('rk.id_versi', $versiIds)
            ->orderBy('rk.urutan', 'ASC')
            ->orderBy('rkr.urutan', 'ASC')
            ->get()
            ->getResultArray();
    }

    // ==========================================================
    // 3. NORMALISASI PERAN PENILAI
    // Harus sama dengan halaman Mahasiswa.
    // ==========================================================
    $peranTampil = [
        'Pembimbing Ilmu 1' => 'Pembimbing Ilmu',
        'Pembimbing Ilmu 2' => 'Pembimbing Ilmu',
        'Pembimbing Ilmu'   => 'Pembimbing Ilmu',

        'Penguji'           => 'Penguji Ilmu',
        'Penguji Ilmu'      => 'Penguji Ilmu',

        'Penguji Agama'     => 'Penguji Agama',
        'Pembimbing Agama'  => 'Pembimbing Agama',

        'Klien/Mitra'       => 'Klien / Mitra',
        'Klien'             => 'Klien / Mitra',
    ];

    // ==========================================================
    // 4. KELOMPOKKAN PENILAI BERDASARKAN PERAN DAN ID DOSEN
    // ==========================================================
    $penilaiMap = [];

    foreach ($nilaiRows as $row) {
        $peranAsli = trim((string) ($row['peran_penilai'] ?? ''));
        $kategori = $peranTampil[$peranAsli] ?? $peranAsli;
        $idPenilai = (string) ($row['id_penilai'] ?? '');

        if ($kategori === '' || $idPenilai === '') {
            continue;
        }

        $key = $kategori . '|' . $idPenilai;

        if (!isset($penilaiMap[$key])) {
            $penilaiMap[$key] = [
                'kategori'   => $kategori,
                'nama'       => $row['nama_penilai'] ?? '-',
                'nilai'      => null,
                'bobot'      => 0,
                'kontribusi' => null,
            ];
        }
    }

    // Hitung jumlah penilai pada setiap kategori.
    $jumlahPenilaiPerKategori = [];

    foreach ($penilaiMap as $itemPenilai) {
        $kategori = $itemPenilai['kategori'];

        $jumlahPenilaiPerKategori[$kategori] =
            ($jumlahPenilaiPerKategori[$kategori] ?? 0) + 1;
    }

    // ==========================================================
    // 5. HITUNG NILAI SETIAP PENILAI BERDASARKAN BOBOT KELOMPOK
    // Rumus mengikuti halaman Mahasiswa.
    // ==========================================================
    foreach ($penilaiMap as $key => &$penilai) {
        [$kategori, $idPenilai] = explode('|', $key, 2);

        // Cari peran asli yang termasuk kategori penilai ini.
        $peranAsliList = array_keys(
            $peranTampil,
            $kategori,
            true
        );

        $nilaiPerKelompok = [];
        $bobotPerKelompok = [];

        // Ambil bobot kelompok berdasarkan peran penilai
        // dari versi rubrik yang benar-benar digunakan.
        foreach ($rubrikRows as $rubrik) {
            if (
                !in_array(
                    $rubrik['peran_penilai'] ?? '',
                    $peranAsliList,
                    true
                )
            ) {
                continue;
            }

            $idKelompok = (int) ($rubrik['id_kelompok'] ?? 0);

            if ($idKelompok <= 0) {
                continue;
            }

            $bobotPerKelompok[$idKelompok] =
                (float) ($rubrik['bobot'] ?? 0);
        }

        // Kumpulkan nilai kelompok dari dosen yang bersangkutan.
        foreach ($nilaiRows as $row) {
            if ((string) ($row['id_penilai'] ?? '') !== (string) $idPenilai) {
                continue;
            }

            $peranRow = $peranTampil[$row['peran_penilai'] ?? '']
                ?? ($row['peran_penilai'] ?? '');

            if ($peranRow !== $kategori) {
                continue;
            }

            if (
                !isset($row['nilai'])
                || $row['nilai'] === ''
                || !is_numeric($row['nilai'])
            ) {
                continue;
            }

            $idKelompok = (int) ($row['id_kelompok'] ?? 0);

            if ($idKelompok <= 0) {
                continue;
            }

            if (!isset($nilaiPerKelompok[$idKelompok])) {
                $nilaiPerKelompok[$idKelompok] = [];
            }

            $nilaiPerKelompok[$idKelompok][] =
                (float) $row['nilai'];
        }

        $jumlahBobot = 0;
        $jumlahKontribusi = 0;

        // Hitung rata-rata tiap kelompok, kemudian kalikan bobot kelompok.
        foreach ($nilaiPerKelompok as $idKelompok => $nilaiKelompok) {
            if (empty($nilaiKelompok)) {
                continue;
            }

            $bobot = $bobotPerKelompok[$idKelompok] ?? 0;

            $rataKelompok =
                array_sum($nilaiKelompok) / count($nilaiKelompok);

            $jumlahBobot += $bobot;

            $jumlahKontribusi +=
                $rataKelompok * $bobot / 100;
        }

        // Pembimbing Ilmu 1 dan 2 berbagi bobot Pembimbing Ilmu.
        if (
            $kategori === 'Pembimbing Ilmu'
            && ($jumlahPenilaiPerKategori[$kategori] ?? 0) > 1
        ) {
            $jumlahBobot /=
                $jumlahPenilaiPerKategori[$kategori];

            $jumlahKontribusi /=
                $jumlahPenilaiPerKategori[$kategori];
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

    // Ambil versi rubrik aktif untuk bobot akhir per peran.
    // Nilai masing-masing penilai tetap dihitung dari detail rubrik historisnya.
    $idVersiAktif = null;
    $bobotPeranAktif = [];

    $normalisasiPeran = static function ($peran) use ($peranTampil) {
        $peran = trim((string) $peran);
        return $peranTampil[$peran] ?? $peran;
    };

    $normalisasiNamaJenis = static function ($nama) {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $nama)));
    };

    if ($idProdi !== null && $jenisTA !== null) {
        $jenisRows = $db->table('jenis_tugas_akhir')
            ->where('id_prodi', $idProdi)
            ->get()->getResultArray();

        $jenisId = null;
        foreach ($jenisRows as $jenisRow) {
            if ($normalisasiNamaJenis($jenisRow['nama_jenis_tugas_akhir'] ?? '') === $normalisasiNamaJenis($jenisTA)) {
                $jenisId = (int) ($jenisRow['id_jenis_tugas_akhir'] ?? 0);
                break;
            }
        }

        if ($jenisId > 0) {
            $rubrik = $db->table('rubrik_penilaian')
                ->where('id_jenis_tugas_akhir', $jenisId)
                ->get()->getRowArray();

            if ($rubrik) {
                $versiAktif = $db->table('rubrik_versi')
                    ->where('id_rubrik', $rubrik['id_rubrik'])
                    ->where('status', 'aktif')
                    ->orderBy('nomor_versi', 'DESC')
                    ->get()->getRowArray();

                $idVersiAktif = $versiAktif['id_versi'] ?? null;
            }
        }
    }

    if ($idVersiAktif) {
        $bobotRowsAktif = $db->table('rubrik_kelompok rk')
            ->select('rk.id_kelompok, rk.bobot, rkp.peran_penilai')
            ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok', 'inner')
            ->where('rk.id_versi', $idVersiAktif)
            ->get()->getResultArray();

        $bobotPeranAsliAktif = [];
        foreach ($bobotRowsAktif as $bobotRow) {
            $peranAsli = trim((string) ($bobotRow['peran_penilai'] ?? ''));
            $kategori = $normalisasiPeran($peranAsli);
            if ($kategori === '') {
                continue;
            }
            $bobotPeranAsliAktif[$kategori][$peranAsli] =
                ($bobotPeranAsliAktif[$kategori][$peranAsli] ?? 0)
                + (float) ($bobotRow['bobot'] ?? 0);
        }

        foreach ($bobotPeranAsliAktif as $kategori => $bobotPeranAsli) {
            $daftarBobot = array_values($bobotPeranAsli);
            // Pembimbing Ilmu 1 dan 2 adalah dua penilai untuk satu
            // porsi bobot bersama, sehingga jangan dijumlahkan dua kali.
            $bobotPeranAktif[$kategori] = $kategori === 'Pembimbing Ilmu'
                ? (empty($daftarBobot) ? 0 : max($daftarBobot))
                : array_sum($daftarBobot);
        }

        $jumlahPenilaiAktif = [];
        foreach ($penilaiMap as $item) {
            $kategori = $item['kategori'];
            $jumlahPenilaiAktif[$kategori] = ($jumlahPenilaiAktif[$kategori] ?? 0) + 1;
        }

        foreach ($penilaiMap as &$item) {
            $kategori = $item['kategori'];
            if (!array_key_exists($kategori, $bobotPeranAktif)) {
                continue;
            }

            $jumlahDalamPeran = max(1, (int) ($jumlahPenilaiAktif[$kategori] ?? 1));
            $item['bobot'] = $bobotPeranAktif[$kategori] / $jumlahDalamPeran;
            $item['kontribusi'] = $item['nilai'] !== null
                ? round((float) $item['nilai'] * (float) $item['bobot'] / 100, 2)
                : null;
        }
        unset($item);
    }

    $daftarPenilai = array_values($penilaiMap);

    $totalBobot = array_sum(array_map(
        static fn($item) => (float) ($item['bobot'] ?? 0),
        $daftarPenilai
    ));

    // ==========================================================
    // 6. SUSUN RINCIAN NILAI PER KELOMPOK / ASPEK
    // Gabungkan kelompok dengan nama sama dari versi rubrik berbeda.
    // ==========================================================
    $normalisasiNama = static function ($nama) {
        $nama = preg_replace('/\s+/', ' ', trim((string) $nama));
        return mb_strtolower($nama);
    };

    // Bobot kelompok untuk tampilan diambil dari versi aktif jika tersedia.
    $bobotKelompokAktif = [];
    if ($idVersiAktif) {
        $kelompokAktif = $db->table('rubrik_kelompok')
            ->where('id_versi', $idVersiAktif)
            ->orderBy('urutan', 'ASC')
            ->get()->getResultArray();

        foreach ($kelompokAktif as $kelompokAktifRow) {
            $keyNama = $normalisasiNama($kelompokAktifRow['nama_kelompok'] ?? '');
            if ($keyNama !== '') {
                $bobotKelompokAktif[$keyNama] = (float) ($kelompokAktifRow['bobot'] ?? 0);
            }
        }
    }

    $kelompokMap = [];
    foreach ($nilaiRows as $row) {
        $idKelompok = (int) ($row['id_kelompok'] ?? 0);
        $idKriteria = (int) ($row['id_kriteria'] ?? 0);
        if ($idKelompok <= 0 || $idKriteria <= 0) {
            continue;
        }

        $namaKelompok = trim((string) ($row['nama_kelompok'] ?? ''));
        $keyKelompok = $normalisasiNama($namaKelompok);
        $namaKriteria = trim((string) ($row['nama_kriteria'] ?? ''));
        $keyKriteria = $normalisasiNama($namaKriteria);
        if ($keyKelompok === '' || $keyKriteria === '') {
            continue;
        }

        if (!isset($kelompokMap[$keyKelompok])) {
            $kelompokMap[$keyKelompok] = [
                'nama' => $namaKelompok,
                'bobot' => $bobotKelompokAktif[$keyKelompok] ?? (float) ($row['bobot_kelompok'] ?? 0),
                'kriteria' => [],
            ];
        } elseif (isset($bobotKelompokAktif[$keyKelompok])) {
            $kelompokMap[$keyKelompok]['bobot'] = $bobotKelompokAktif[$keyKelompok];
        }

        if (!isset($kelompokMap[$keyKelompok]['kriteria'][$keyKriteria])) {
            $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria] = [
                'nama' => $namaKriteria,
                'bobot' => (float) ($row['bobot_kriteria'] ?? 0),
                'nilai_pembimbing' => [],
                'nilai_penguji' => [],
                'nilai_klien' => [],
                'nilai_agama' => [],
            ];
        }

        if (!is_numeric($row['nilai'] ?? null)) {
            continue;
        }

        $peranRow = $peranTampil[$row['peran_penilai'] ?? ''] ?? ($row['peran_penilai'] ?? '');
        $nilai = (float) $row['nilai'];
        if ($peranRow === 'Pembimbing Ilmu') {
            $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_pembimbing'][] = $nilai;
        } elseif ($peranRow === 'Penguji Ilmu') {
            $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_penguji'][] = $nilai;
        } elseif ($peranRow === 'Klien / Mitra') {
            $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_klien'][] = $nilai;
        } elseif (in_array($peranRow, ['Penguji Agama', 'Pembimbing Agama'], true)) {
            $kelompokMap[$keyKelompok]['kriteria'][$keyKriteria]['nilai_agama'][] = $nilai;
        }
    }

    $daftarAspek = [];
    foreach ($kelompokMap as $kelompok) {
        $aspek = [
            'nama' => $kelompok['nama'],
            'bobot' => $kelompok['bobot'],
            'pembimbing' => null,
            'penguji' => null,
            'klien' => null,
            'agama' => null,
        ];

        $kolomNilai = [
            'pembimbing' => 'nilai_pembimbing',
            'penguji' => 'nilai_penguji',
            'klien' => 'nilai_klien',
            'agama' => 'nilai_agama',
        ];

        foreach ($kolomNilai as $kolom => $field) {
            $totalBerbobot = 0.0;
            $totalBobot = 0.0;
            $nilaiCadangan = [];

            foreach ($kelompok['kriteria'] as $kriteria) {
                $daftarNilai = $kriteria[$field] ?? [];
                if (empty($daftarNilai)) {
                    continue;
                }

                $rata = array_sum($daftarNilai) / count($daftarNilai);
                $bobotKriteria = (float) ($kriteria['bobot'] ?? 0);
                $nilaiCadangan[] = $rata;
                if ($bobotKriteria > 0) {
                    $totalBerbobot += $rata * $bobotKriteria;
                    $totalBobot += $bobotKriteria;
                }
            }

            $aspek[$kolom] = $totalBobot > 0
                ? round($totalBerbobot / $totalBobot, 2)
                : (!empty($nilaiCadangan) ? round(array_sum($nilaiCadangan) / count($nilaiCadangan), 2) : null);
        }

        $nilaiUtama = array_filter(
            [$aspek['pembimbing'], $aspek['penguji'], $aspek['agama']],
            static fn($nilai) => $nilai !== null
        );
        $aspek['rata'] = empty($nilaiUtama)
            ? null
            : round(array_sum($nilaiUtama) / count($nilaiUtama), 2);

        $daftarAspek[] = $aspek;
    }

    // ==========================================================
    // 7. HITUNG NILAI AKHIR DARI KONTRIBUSI PENILAI
    // ==========================================================
    $totalKontribusi = 0;
    $bobotTerpakai = 0;

    $semuaPenilaiAdaNilai = !empty($daftarPenilai);

    foreach ($daftarPenilai as $itemPenilai) {
        if (
            $itemPenilai['nilai'] === null
            || $itemPenilai['kontribusi'] === null
        ) {
            $semuaPenilaiAdaNilai = false;
            break;
        }

        $totalKontribusi +=
            (float) $itemPenilai['kontribusi'];

        $bobotTerpakai +=
            (float) $itemPenilai['bobot'];
    }

    $nilaiAkhir = null;

    if ($semuaPenilaiAdaNilai && $bobotTerpakai > 0) {
        $nilaiAkhir = round($totalKontribusi, 2);
    } else {
        // Gunakan total_nilai sebagai cadangan jika rincian
        // penilaian belum lengkap, sama seperti halaman Mahasiswa.
        $sidang = $db->table('sidang_skripsi')
            ->where('id', $idSidang)
            ->get()
            ->getRowArray();

        if (
            isset($sidang['total_nilai'])
            && (float) $sidang['total_nilai'] > 0
        ) {
            $nilaiAkhir = (float) $sidang['total_nilai'];
        }
    }

    // ==========================================================
    // 8. SIAPKAN HASIL
    // ==========================================================
    $hasil = [
        'nilai'         => $nilaiAkhir,
        'nilai_angka'   => null,
        'predikat'      => null,
        'status'        => null,
        'total_bobot'   => $totalBobot,
        'daftar_penilai'=> $daftarPenilai,
        'daftar_aspek'  => $daftarAspek,
        'versi_ids'     => $versiIds,
    ];

    // ==========================================================
    // 9. KONVERSI NILAI BERDASARKAN VERSI RUBRIK YANG DIPAKAI
    // ==========================================================
    $idVersiKonversi = $idVersiAktif ?: (count($versiIds) === 1 ? $versiIds[0] : null);
    if ($nilaiAkhir !== null && $idVersiKonversi) {
        $konversiRows = $db->table('rubrik_konversi_nilai')
            ->where('id_versi', $idVersiKonversi)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($konversiRows as $konversi) {
            $skorMin = (float) ($konversi['skor_min'] ?? 0);
            $skorMax = (float) ($konversi['skor_max'] ?? 0);

            if (
                $nilaiAkhir >= $skorMin
                && $nilaiAkhir <= $skorMax
            ) {
                $hasil['nilai_angka'] =
                    isset($konversi['nilai_angka'])
                    ? (float) $konversi['nilai_angka']
                    : null;

                $hasil['predikat'] =
                    $konversi['nilai_huruf'] ?? null;

                $hasil['status'] =
                    $konversi['status_kelulusan'] ?? null;

                break;
            }
        }
    }

    return $hasil;
}

    private function hasilSidangSkripsiDinamisTI($lastSkripsi, $mahasiswa, $sidangSkripsi, $hasil)
    {
        $sidang = $sidangSkripsi[0];
        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'hasilAkhir' => $hasil,
            'daftarPenilai' => $hasil['daftar_penilai'],
            'daftarAspek' => $hasil['daftar_aspek'],
            'totalBobot' => $hasil['total_bobot'],
            'versiRubrik' => $hasil['versi_ids'],
            'tampilkanKlien' => !empty(array_filter(
                $hasil['daftar_penilai'] ?? [],
                static fn($item) => in_array(
                    trim((string) ($item['kategori'] ?? '')),
                    ['Klien', 'Klien/Mitra', 'Klien / Mitra'],
                    true
                )
            )),
        ];

        return view('kaprodi/hasil_sidang_skripsi_dinamis', $data);
    }

    private function hasilSidangSkripsiOld($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $idSidangSkripsi = $sidangSkripsi[0]['id'];

        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi[0]['dosen_penguji']])->getResultArray();

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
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
        ];
        return view("kaprodi/hasil_sidang_skripsi", $data);
    }

    private function hasilSidangSkripsiNonProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $sidangSkripsi[0]['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi[0]['id']);
        $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu1[0]['id_dosen'], 'Pembimbing Ilmu 1', $sidangSkripsi[0]["id"]);
        $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu2[0]['id_dosen'], 'Pembimbing Ilmu 2', $sidangSkripsi[0]["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi[0]["id"]);

        $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

        $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
            $lastSkripsi['id'],
            $sidangSkripsi[0]['id'],
            $sidangSkripsi[0]['dosen_penguji'],
            $pembimbingIlmu1[0]['id_dosen'],
            $pembimbingIlmu2[0]['id_dosen'],
            $pembimbingAgama[0]['id_dosen']
        );

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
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
            'rubrikNilai' => $rubrikNilai,
            'avgNilai' => $rataRataNilai,
        ];
        return view("kaprodi/hasil_sidang_skripsi_non_proyek", $data);
    }

    private function hasilSidangSkripsiProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $klien = $sidangSkripsi[0]['klien'] == null ? null : $this->klienModel->find($sidangSkripsi[0]['klien']);
        $penguji = $sidangSkripsi[0]['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['dosen_penguji'], 'Penguji', $sidangSkripsi[0]["id"]);
        $nilaiPembimbing = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu[0]['id_dosen'], 'Pembimbing Ilmu', $sidangSkripsi[0]["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi[0]["id"]);
        $nilaiKlien = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['klien'], 'Klien', $sidangSkripsi[0]["id"]);

        $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Penguji');
        $rubrikPembimbing = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Ilmu');
        $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Agama');
        $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Klien');

        $totalBobot = $this->penilaianSidangParamModel->getAllSumBobot();
        $totalNilai = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($lastSkripsi['id'], $sidangSkripsi[0]["id"], $lastSkripsi['jenis']);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu' => $pembimbingIlmu,
            'pembimbingAgama' => $pembimbingAgama,
            'klien' => $klien,
            'penguji' => $penguji,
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
        ];
        return view("kaprodi/hasil_sidang_skripsi_proyek", $data);
    }


    public function cetakBeritaAcara($id_skripsi)
    {

        //autentikasi
        

        $lastSkripsi = $this->skripsiModel->find($id_skripsi);
        if ($lastSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);

        $sidangSkripsi = $this->sidangSkripsiModel->getWhere(['id_skripsi' => $id_skripsi])->getResultArray();
        if (count($sidangSkripsi) == 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $sidangSkripsi = $this->sidangSkripsiModel->getWhere(['id_skripsi' => $id_skripsi])->getResultArray()[0];

        $tahunAkademik = explode("-", $lastSkripsi['kode_semester'])[0];
        $semester = explode("-", $lastSkripsi['kode_semester'])[1];

        if ($tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA && $semester <= BATAS_SEMESTER_LAMA) {
            return $this->cetakBeritaAcaraOld($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }

        if ($lastSkripsi['jenis'] == JENIS_SKRIPSI_REGULER) {
            return $this->cetakBeritaAcaraNonProyek($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }

        if (in_array($lastSkripsi['jenis'], [JENIS_SKRIPSI_PROYEK_MANDIRI, JENIS_SKRIPSI_PROYEK_TIM])) {
            return $this->cetakBeritaAcaraProyek($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }
    }

    private function cetakBeritaAcaraOld($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $idSidangSkripsi = $sidangSkripsi['id'];

        $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);

        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();


        $arrBeritaAcara = [];

        array_push($arrBeritaAcara, [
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
        ]);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("kaprodi/berita_acara", $data);
    }

    private function cetakBeritaAcaraNonProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $sidangSkripsi['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi['dosen_penguji']);

        $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi['id']);
        $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu1[0]['id_dosen'], 'Pembimbing Ilmu 1', $sidangSkripsi["id"]);
        $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu2[0]['id_dosen'], 'Pembimbing Ilmu 2', $sidangSkripsi["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi["id"]);

        $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

        $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
            $lastSkripsi['id'],
            $sidangSkripsi['id'],
            $sidangSkripsi['dosen_penguji'],
            $pembimbingIlmu1[0]['id_dosen'],
            $pembimbingIlmu2[0]['id_dosen'],
            $pembimbingAgama[0]['id_dosen']
        );

        $arrBeritaAcara = [];

        array_push($arrBeritaAcara, [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu1' => $pembimbingIlmu1[0],
            'pembimbingIlmu2' => $pembimbingIlmu2[0]['id_dosen'] == null ? null : $pembimbingIlmu2[0],
            'pembimbingAgama' => $pembimbingAgama[0],
            'penguji' => $penguji,
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'rubrikNilai' => $rubrikNilai,
            'avgNilai' => $rataRataNilai,
        ]);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("kaprodi/berita_acara_new", $data);
    }

    private function cetakBeritaAcaraProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);
        $klien = $this->klienModel->find($sidangSkripsi['klien']);

        $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

        $idSidangSkripsi = $sidangSkripsi['id'];

        $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PENGUJI");
        $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("KLIEN");
        $rubrikPembimbingIlmu = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING ILMU");
        $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING AGAMA");

        $nilaiPenguji = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $penguji['id'], "PENGUJI");
        $nilaiKlien = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $klien['id'], "KLIEN");
        $nilaiPembimbingIlmu = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingIlmu[0]['id_dosen'], "PEMBIMBING ILMU");
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingAgama[0]['id_dosen'], "PEMBIMBING AGAMA");

        $nilaiAkhir = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($lastSkripsi['id'], $idSidangSkripsi, $lastSkripsi['jenis']);

        $arrBeritaAcara = [];

        array_push($arrBeritaAcara, [
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu' => $pembimbingIlmu,
            'pembimbingAgama' => $pembimbingAgama,
            'klien' => $klien,
            'penguji' => $penguji,
            'nilaiPembimbingIlmu' => $nilaiPembimbingIlmu,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'nilaiKlien' => $nilaiKlien,
            'rubrikPenguji' => $rubrikPenguji,
            'rubrikKlien' => $rubrikKlien,
            'rubrikPembimbingIlmu' => $rubrikPembimbingIlmu,
            'rubrikPembimbingAgama' => $rubrikPembimbingAgama,
            'nilaiAkhir' => $nilaiAkhir,
        ]);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("kaprodi/berita_acara_new", $data);
    }

    public function cetakBeritaAcaraBulk()
    {

        //autentikasi

        

        $semester = $this->semesterModel->where(['status' => 'AKTIF'])->first();
        $kodeSemester = $semester['kode'];

        $tahunAkademik = explode("-", $kodeSemester)[0];
        $semester = explode("-", $kodeSemester)[1];

        $listSkripsi = $this->skripsiModel->getWhere(['status' => 'LULUS', 'kode_semester' => $kodeSemester])->getResultArray();

        if ($tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA && $semester <= BATAS_SEMESTER_LAMA) {
            return $this->printBeritaAcaraBulkOld($listSkripsi);
        } else {
            return $this->printBeritaAcaraBulkNew($listSkripsi);
        }
    }

    private function printBeritaAcaraBulkOld($listSkripsi)
    {
        $arrBeritaAcara = [];

        foreach ($listSkripsi as $skripsi) {

            $mahasiswa = $this->mahasiswaModel->find($skripsi['npm']);
            $listSidangSkripsi = $this->sidangSkripsiModel->getWhere(["id_skripsi" => $skripsi['id']])->getResultArray();

            if ($mahasiswa['id_prodi'] != session()->get("user_session")['id']) {
                continue;
            }

            if ($listSidangSkripsi == null || count($listSidangSkripsi) == 0) {
                continue;
            }

            $sidangSkripsi = $listSidangSkripsi[0];
            $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);


            $idSidangSkripsi = $sidangSkripsi['id'];

            $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);

            $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($skripsi['id']);

            $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);

            $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);



            $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

            $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

            $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

            $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();



            array_push($arrBeritaAcara, [
                'mahasiswa' => $mahasiswa,

                'prodi' => $prodi,

                'lastSkripsi' => $skripsi,

                'sidangSkripsi' => $sidangSkripsi,

                'pembimbingIlmu1' => $pembimbingIlmu1,

                'pembimbingIlmu2' => $pembimbingIlmu2,

                'pembimbingAgama' => $pembimbingAgama,

                'penguji' => $penguji,

                'nilaiPembimbing1' => $nilaiPembimbing1,

                'nilaiPembimbing2' => $nilaiPembimbing2,

                'nilaiPembimbingAgama' => $nilaiPembimbingAgama,

                'nilaiPenguji' => $nilaiPenguji
            ]);
        }



        $data = [

            'title' => 'Hasil Sidang Skripsi',

            'arrBeritaAcara' => $arrBeritaAcara,

        ];



        return view("kaprodi/berita_acara", $data);
    }


    private function printBeritaAcaraBulkNew($listSkripsi)
    {
        $arrBeritaAcara = [];

        foreach ($listSkripsi as $skripsi) {
            $mahasiswa = $this->mahasiswaModel->find($skripsi['npm']);
            $listSidangSkripsi = $this->sidangSkripsiModel->getWhere(["id_skripsi" => $skripsi['id']])->getResultArray();

            if ($mahasiswa['id_prodi'] != session()->get("user_session")['id']) {
                continue;
            }

            if ($listSidangSkripsi == null || count($listSidangSkripsi) == 0) {
                continue;
            }

            $sidangSkripsi = $listSidangSkripsi[0];
            $idSidangSkripsi = $sidangSkripsi['id'];

            $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

            if ($skripsi['jenis'] == JENIS_SKRIPSI_PROYEK_MANDIRI || $skripsi['jenis'] == JENIS_SKRIPSI_PROYEK_TIM) {
                $pembimbingIlmu = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);
                $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);
                $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);
                $klien = $this->klienModel->find($sidangSkripsi['klien']);

                $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PENGUJI");
                $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("KLIEN");
                $rubrikPembimbingIlmu = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING ILMU");
                $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING AGAMA");

                $nilaiPenguji = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $penguji['id'], "PENGUJI");
                $nilaiKlien = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $klien['id'], "KLIEN");
                $nilaiPembimbingIlmu = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingIlmu[0]['id_dosen'], "PEMBIMBING ILMU");
                $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingAgama[0]['id_dosen'], "PEMBIMBING AGAMA");

                $nilaiAkhir = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($skripsi['id'], $idSidangSkripsi, $skripsi['jenis']);

                array_push($arrBeritaAcara, [
                    'mahasiswa' => $mahasiswa,
                    'prodi' => $prodi,
                    'lastSkripsi' => $skripsi,
                    'sidangSkripsi' => $sidangSkripsi,
                    'pembimbingIlmu' => $pembimbingIlmu,
                    'pembimbingAgama' => $pembimbingAgama,
                    'klien' => $klien,
                    'penguji' => $penguji,
                    'nilaiPembimbingIlmu' => $nilaiPembimbingIlmu,
                    'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
                    'nilaiPenguji' => $nilaiPenguji,
                    'nilaiKlien' => $nilaiKlien,
                    'rubrikPenguji' => $rubrikPenguji,
                    'rubrikKlien' => $rubrikKlien,
                    'rubrikPembimbingIlmu' => $rubrikPembimbingIlmu,
                    'rubrikPembimbingAgama' => $rubrikPembimbingAgama,
                    'nilaiAkhir' => $nilaiAkhir,
                ]);
            } else if ($skripsi['jenis'] == JENIS_SKRIPSI_REGULER) {
                $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);
                $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($skripsi['id']);
                $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);
                $penguji = $sidangSkripsi['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi['dosen_penguji']);

                $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi['id']);
                $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu1[0]['id_dosen'], 'Pembimbing Ilmu 1', $sidangSkripsi["id"]);
                $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu2[0]['id_dosen'], 'Pembimbing Ilmu 2', $sidangSkripsi["id"]);
                $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi["id"]);

                $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

                $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
                    $skripsi['id'],
                    $sidangSkripsi['id'],
                    $sidangSkripsi['dosen_penguji'],
                    $pembimbingIlmu1[0]['id_dosen'],
                    $pembimbingIlmu2[0]['id_dosen'],
                    $pembimbingAgama[0]['id_dosen']
                );

                array_push($arrBeritaAcara, [
                    'title' => 'Hasil Sidang Skripsi',
                    'mahasiswa' => $mahasiswa,
                    'prodi' => $prodi,
                    'lastSkripsi' => $skripsi,
                    'sidangSkripsi' => $sidangSkripsi,
                    'pembimbingIlmu1' => $pembimbingIlmu1[0],
                    'pembimbingIlmu2' => $pembimbingIlmu2[0]['id_dosen'] == null ? null : $pembimbingIlmu2[0],
                    'pembimbingAgama' => $pembimbingAgama[0],
                    'penguji' => $penguji,
                    'nilaiPembimbing1' => $nilaiPembimbing1,
                    'nilaiPembimbing2' => $nilaiPembimbing2,
                    'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
                    'nilaiPenguji' => $nilaiPenguji,
                    'rubrikNilai' => $rubrikNilai,
                    'avgNilai' => $rataRataNilai,
                ]);
            }
        }

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("tenagaKependidikan/berita_acara_new", $data);
    }













    public function seminarProposal()
    {

        //autentikasi

        

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $seminarProposal = [];
        if ($currentSemester != null)
            $seminarProposal = $this->semproModel->getSemproByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $mahasiswa = $this->mahasiswaModel->getMahasiswaBelumDapatSemproByProdi($prodi['id']);

        $dosen = $this->dosenModel->getDosenByProdi($prodi['id']);

        $modeSempro = $this->modeSemproModel->getModeSempro($currentSemester['kode'], $prodi['id']);

        $data = [

            "title" => "Seminar Proposal Mahasiswa " . $prodi['inisial'],

            "prodi" => $prodi,

            "modeSempro" => $modeSempro,

            "seminarProposal" => $seminarProposal,

            "mahasiswa" => $mahasiswa,

            "dosen" => $dosen,

            "semesterList" => $allSemester,

            "currentSemester" => $currentSemester,
        ];



        return view("kaprodi/seminar_proposal", $data);
    }

    public function detailSeminarProposal($idSeminar)
{
    // Ambil data detail seminar proposal berdasarkan ID
    $detailSeminar = $this->semproModel->getDetailSeminar($idSeminar);

    // Jika data seminar tidak ditemukan
    if (!$detailSeminar) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
            'Data seminar proposal tidak ditemukan.'
        );
    }

    // Data yang dikirim ke view
    $data = [
        'title' => 'Detail Seminar Proposal',
        'detailSeminar' => $detailSeminar
    ];

    return view('kaprodi/detail_seminar_proposal', $data);
}

    /**
     * Menampilkan detail Seminar Prasidang untuk Kaprodi.
     */
    public function detailSeminarPrasidang($idSeminarPrasidang)
    {
        $userSession = session()->get("user_session");
        $idProdi = $userSession['id'] ?? null;

        if (!$idProdi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Pastikan jadwal yang diminta memang milik program studi Kaprodi.
        $akses = \Config\Database::connect()->table('seminar_prasidang sp')
            ->select('sp.id')
            ->join('skripsi s', 's.id = sp.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->where('sp.id', $idSeminarPrasidang)
            ->where('m.id_prodi', $idProdi)
            ->get()
            ->getRowArray();

        if (!$akses) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Data seminar prasidang tidak ditemukan.'
            );
        }

        $hasil = $this->seminarPrasidangModel
            ->getDetailSeminarPrasidangById($idSeminarPrasidang);

        if (empty($hasil)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Detail seminar prasidang tidak ditemukan.'
            );
        }

        return view('kaprodi/detail_seminar_prasidang', [
            'title' => 'Detail Seminar Prasidang',
            'detailSeminarPrasidang' => $hasil[0],
        ]);
    }


    /**
     * Menampilkan detail Sidang Skripsi untuk Kaprodi.
     */
    public function detailSidangSkripsi($idSidangSkripsi)
    {
        $userSession = session()->get("user_session");
        $idProdi = $userSession['id'] ?? null;

        if (!$idProdi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Pastikan jadwal yang diminta memang milik program studi Kaprodi.
        $akses = \Config\Database::connect()->table('sidang_skripsi ss')
            ->select('ss.id')
            ->join('skripsi s', 's.id = ss.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->where('ss.id', $idSidangSkripsi)
            ->where('m.id_prodi', $idProdi)
            ->get()
            ->getRowArray();

        if (!$akses) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Data sidang skripsi tidak ditemukan.'
            );
        }

        $hasil = $this->sidangSkripsiModel
            ->getDetailSidangSkripsiById($idSidangSkripsi);

        if (empty($hasil)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Detail sidang skripsi tidak ditemukan.'
            );
        }

        return view('kaprodi/detail_sidang_skripsi', [
            'title' => 'Detail Sidang Skripsi',
            'detailSidangSkripsi' => $hasil[0],
        ]);
    }

    public function updateModeSempro($idProdi, $kodeSemester)
    {

        //autentikasi
       
        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $mode_sempro = $this->request->getPost("mode_sempro", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->modeSemproModel->getModeSempro($kodeSemester, $idProdi) == null) {
            $this->modeSemproModel->insert([
                "mode" => $mode_sempro,
                "kode_semester" => $kodeSemester,
                "id_prodi" => $idProdi
            ]);
        } else {
            $this->modeSemproModel->updateModeSempro($mode_sempro, $kodeSemester, $idProdi);
        }

        session()->setFlashdata("message", ["icon" => "success", "title" => "Atur Mode Seminar Proposal Berhasil", "text" => "Seminar Proposal diatur menjadi " . $mode_sempro]);
        return redirect()->to(base_url("Kaprodi/seminarProposal"));
    }



    public function insertJadwalSempro()
{
    // autentikasi
    

    // buat mencegah access langsung dari link
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    $npm = $this->request->getPost("mahasiswa", FILTER_SANITIZE_SPECIAL_CHARS);
    $proposal = $this->proposalModel->getMahasiswaLastProposal($npm);

    $tanggal_seminar = date_format(date_create($this->request->getPost("tanggal")), 'Y-m-d');
    $jam_seminar = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);

    $mode_sempro = $this->request->getPost("mode_sempro", FILTER_SANITIZE_SPECIAL_CHARS);

    // 1. Proses Simpan Data
    if ($mode_sempro == 'Sinkronus Daring') {
        $this->semproModel->save([
            'id_proposal' => $proposal['id'],
            'tanggal' => $tanggal_seminar . " " . $jam_seminar,
            'link_konferensi' => $this->request->getPost("link_konferensi", FILTER_SANITIZE_URL),
            'dosen_penguji1' => $this->request->getPost("dosen_penguji1"),
            'dosen_penguji2' => $this->request->getPost("dosen_penguji2"),
        ]);
    } elseif ($mode_sempro == 'Sinkronus Luring') {
        $this->semproModel->save([
            'id_proposal' => $proposal['id'],
            'tanggal' => $tanggal_seminar . " " . $jam_seminar,
            'ruangan' => $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS),
            'dosen_penguji1' => $this->request->getPost("dosen_penguji1"),
            'dosen_penguji2' => $this->request->getPost("dosen_penguji2"),
        ]);
    }

    // 2. AMBIL ID YANG BARU SAJA DISIMPAN
    $idBaru = $this->semproModel->getInsertID();

    // Notifikasi untuk Kaprodi
    $mahasiswa = $this->mahasiswaModel->find($npm);

    if ($mahasiswa && $idBaru) {
        $db = \Config\Database::connect();

        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Tugas Akhir',
            'jenis_event'     => 'Jadwal Seminar Proposal Baru',
            'jenis_referensi' => 'seminar_proposal',
            'referensi_id'    => $idBaru,
            'pesan'           => 'Jadwal Seminar Proposal mahasiswa '
                                . $mahasiswa['nama']
                                . ' telah ditambahkan.',
            'link'            => base_url('Kaprodi/detailSeminarProposal/' . $idBaru),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);
    }
    // Kirim email notifikasi jadwal Seminar Proposal kepada Kaprodi TI/PdSI
        if ($mahasiswa && $idBaru) {
            $this->kirimEmailNotifikasiKaprodi(
                $mahasiswa['id_prodi'],
                'Jadwal Seminar Proposal Baru',
                'Jadwal Seminar Proposal mahasiswa ' . $mahasiswa['nama'] . ' telah ditambahkan.',
                base_url('Kaprodi/detailseminarProposal/' . $idBaru)
            );
        }

        // Notifikasi kategori Dosen untuk penetapan penguji Seminar Proposal
    if ($mahasiswa && $idBaru) {
        $idPenguji1 = $this->request->getPost("dosen_penguji1");
        $idPenguji2 = $this->request->getPost("dosen_penguji2");

        $penguji1 = $this->dosenModel->find($idPenguji1);
        $penguji2 = !empty($idPenguji2)
            ? $this->dosenModel->find($idPenguji2)
            : null;

        $namaPenguji = [];

        if ($penguji1) {
            $namaPenguji[] = $penguji1['nama'];
        }

        if ($penguji2) {
            $namaPenguji[] = $penguji2['nama'];
        }

        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Dosen',
            'jenis_event'     => 'Penetapan Dosen Penguji Seminar Proposal',
            'jenis_referensi' => 'seminar_proposal',
            'referensi_id'    => $idBaru,
            'pesan'           => 'Dosen '
                                . implode(' dan ', $namaPenguji)
                                . ' ditetapkan sebagai penguji Seminar Proposal mahasiswa '
                                . $mahasiswa['nama'] . '.',
            'link'            => base_url('Kaprodi/detailSeminarProposal/' . $idBaru),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);
        // Kirim email notifikasi penetapan dosen penguji Seminar Proposal
        $this->kirimEmailNotifikasiKaprodi(
            $mahasiswa['id_prodi'],
            'Penetapan Dosen Penguji Seminar Proposal',
            'Dosen ' . implode(' dan ', $namaPenguji)
                . ' ditetapkan sebagai penguji Seminar Proposal mahasiswa '
                . $mahasiswa['nama'] . '.',
            base_url('Kaprodi/detailSeminarProposal/' . $idBaru)
);
    }

    // 3. PANGGIL FUNGSI KIRIM EMAIL (PENTING!)
    $this->kirimEmailReviewer($idBaru);

    session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Seminar Proposal Berhasil dibuat", "text" => "Jadwal seminar telah dibuat & Email terkirim ke Reviewer"]);

    return redirect()->to(base_url("Kaprodi/seminarProposal"));
}


    public function updateJadwalSempro($idSempro)
    {

        //autentikasi

      



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



       $mahasiswaInput = $this->request->getPost("mahasiswa", FILTER_SANITIZE_SPECIAL_CHARS);
        $npm = trim(explode('|', $mahasiswaInput)[0]);

        $proposal = $this->proposalModel->getMahasiswaLastProposal($npm);



        $tanggal_seminar = date_format(date_create($this->request->getPost("tanggal")), 'Y-m-d');

        $jam_seminar = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);



        $mode_sempro = $this->request->getPost("mode_sempro", FILTER_SANITIZE_SPECIAL_CHARS);

        // Ambil data jadwal sebelum diperbarui
        $jadwalLama = $this->semproModel->find($idSempro);

        if ($mode_sempro == 'Sinkronus Daring') {

            $this->semproModel->update($idSempro, [

                'tanggal' => $tanggal_seminar . " " . $jam_seminar,

                'link_konferensi' => $this->request->getPost("link_konferensi", FILTER_SANITIZE_URL),

                'dosen_penguji1' => $this->request->getPost("dosen_penguji1"),

                'dosen_penguji2' => $this->request->getPost("dosen_penguji2"),

            ]);
            $this->kirimEmailReviewer($idSempro);
        } elseif ($mode_sempro == 'Sinkronus Luring') {

            $this->semproModel->update($idSempro, [

                'tanggal' => $tanggal_seminar . " " . $jam_seminar,

                'ruangan' => $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS),

                'dosen_penguji1' => $this->request->getPost("dosen_penguji1"),

                'dosen_penguji2' => $this->request->getPost("dosen_penguji2"),

            ]);
           $this->kirimEmailReviewer($idSempro);

        }

        // Notifikasi Kaprodi saat jadwal Seminar Proposal diperbarui
        $mahasiswa = $this->mahasiswaModel->find($npm);
       
        if ($mahasiswa) {
            $db = \Config\Database::connect();

            $db->table('notifikasi_kaprodi')->insert([
                'id_prodi' => $mahasiswa['id_prodi'],
                'kategori'        => 'Tugas Akhir',
                'jenis_event'     => 'Jadwal Seminar Proposal Diperbarui',
                'jenis_referensi' => 'seminar_proposal',
                'referensi_id'    => $idSempro,
                'pesan'           => 'Jadwal Seminar Proposal mahasiswa '
                                    . $mahasiswa['nama']
                                    . ' telah diperbarui.',
                'link'            => base_url('Kaprodi/detailSeminarProposal/' . $idSempro),
                'is_read'         => 0,
                'created_at'      => date('Y-m-d H:i:s')
            ]);
            // Kirim email notifikasi pembaruan jadwal Seminar Proposal
$this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Jadwal Seminar Proposal Diperbarui',
    'Jadwal Seminar Proposal mahasiswa ' . $mahasiswa['nama'] . ' telah diperbarui.',
    base_url('Kaprodi/detailSeminarProposal/' . $idSempro)
);

            // Notifikasi Dosen jika penguji mengalami perubahan
$idPenguji1 = $this->request->getPost("dosen_penguji1");
$idPenguji2 = $this->request->getPost("dosen_penguji2");

$pengujiBerubah =
    ($jadwalLama['dosen_penguji1'] ?? null) != $idPenguji1 ||
    ($jadwalLama['dosen_penguji2'] ?? null) != $idPenguji2;

if ($pengujiBerubah) {
    $penguji1 = !empty($idPenguji1)
        ? $this->dosenModel->find($idPenguji1)
        : null;

    $penguji2 = !empty($idPenguji2)
        ? $this->dosenModel->find($idPenguji2)
        : null;

    $namaPenguji = [];

    if ($penguji1) {
        $namaPenguji[] = $penguji1['nama'];
    }

    if ($penguji2) {
        $namaPenguji[] = $penguji2['nama'];
    }

    $db->table('notifikasi_kaprodi')->insert([
        'id_prodi'        => $mahasiswa['id_prodi'],
        'kategori'        => 'Dosen',
        'jenis_event'     => 'Perubahan Dosen Penguji Seminar Proposal',
        'jenis_referensi' => 'seminar_proposal',
        'referensi_id'    => $idSempro,
        'pesan'           => 'Dosen penguji Seminar Proposal mahasiswa '
                            . $mahasiswa['nama']
                            . ' diperbarui menjadi '
                            . implode(' dan ', $namaPenguji) . '.',
        'link'            => base_url('Kaprodi/detailSeminarProposal/' . $idSempro),
        'is_read'         => 0,
        'created_at'      => date('Y-m-d H:i:s')
    ]);
    $this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Perubahan Dosen Penguji Seminar Proposal',
    'Dosen penguji Seminar Proposal mahasiswa '
        . $mahasiswa['nama']
        . ' diperbarui menjadi '
        . implode(' dan ', $namaPenguji) . '.',
    base_url('Kaprodi/detailSeminarProposal/' . $idSempro)
);
}
        }

        



        session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Seminar Proposal Berhasil diperbarui", "text" => "Jadwal seminar telah diperbarui"]);

        return redirect()->to(base_url("Kaprodi/seminarProposal"));
    }



    public function deleteJadwalSempro($idSempro)
    {

        //autentikasi

       



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $this->semproModel->delete($idSempro);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Jadwal SemPro Berhasil", "text" => "Jadwal Seminar Proposal Berhasil dihapus"]);

        return redirect()->to(base_url("Kaprodi/seminarProposal"));
    }



    public function insertJadwalSemproBatch()
    {

        //autentikasi
       


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }


        //$dataAkun = $this->dosenModel->find(session()->get('user_session')['id']);
        $dataAkun = $this->prodiModel->find(session()->get("user_session")['id']);
        $validationRules = [
            'fileJadwal' => [
                'rules' => 'uploaded[fileJadwal]|mime_in[fileJadwal,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet]|ext_in[fileJadwal,xls,xlsx]|max_size[fileJadwal,10000]',
                'errors' => [
                    'uploaded' => 'Pilih File Jadwal Seminar Proposal terlebih dahulu',
                    'mime_in' => 'File Jadwal Seminar Proposal harus berupa Excel',
                    'ext_in' => 'File Jadwal Seminar Proposal harus berekstensi .xls atau .xlsx',
                    'max_size' => 'Ukuran File Jadwal Seminar Proposal tidak boleh lebih dari 10MB'
                ]
            ]
        ];


        if (!$this->validate($validationRules)) {
            $validation = \Config\Services::validation();
            session()->setFlashdata("message", ["icon" => "error", "title" => "Upload File Jadwal Seminar Proposal Gagal", "text" => $validation->getError("fileJadwal")]);
            return redirect()->to(base_url("Kaprodi/seminarProposal"))->withInput();
        }


        $file = $this->request->getFile("fileJadwal");
        $reader = '';
        if ($file->getExtension() == 'xls') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls');
        } else if ($file->getExtension() == 'xlsx') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        }


        $reader->setReadDataOnly(TRUE);
        $spreadsheet = $reader->load($file->getTempName());


        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();


        $mode_sempro = $this->request->getPost("mode_sempro", FILTER_SANITIZE_SPECIAL_CHARS);

        $isAllSuccess = true;
        $htmlErrorMessage = '<table class="table table-bordered">';
        $htmlErrorMessage .= "<thead><tr><td>NPM</td><td>Pesan Error</td></tr></thead>";
        $htmlErrorMessage .= "<tbody>";
        for ($row = 2; $row <= $highestRow; ++$row) {
            $strNPM = strval($worksheet->getCell("A$row")->getValue());

            $mahasiswa = $this->mahasiswaModel->find($strNPM);
            if ($mahasiswa == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak terdaftar</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $lastProposal = $this->proposalModel->getMahasiswaLastProposal($mahasiswa['npm']);
            if ($lastProposal == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki proposal</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($lastProposal['status'] != 'TERTUNDA') {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki proposal dengan status 'TERTUNDA'</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $id_sempro = null;

            $id_proposal = $lastProposal['id'];

            $jadwalSemproByIdProposal = $this->semproModel->getWhere(['id_proposal' => $id_proposal])->getResultArray();

            $isJadwalExist = count($jadwalSemproByIdProposal) != 0;
            if ($isJadwalExist) {
                $id_sempro = $jadwalSemproByIdProposal[0]['id'];
            }


            $kolomTanggalSeminar = $worksheet->getCell("B$row")->getValue();
            if ($kolomTanggalSeminar == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Tanggal Seminar' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if (!preg_match("/^(0[1-9]|[1-2][0-9]|3[0-1])-(0[1-9]|1[0-2])-[0-9]{4} ([0-1][0-9]|2[0-3]):([0-5][0-9])$/", $kolomTanggalSeminar)) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Format 'Tanggal Seminar' tidak sesuai</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $tanggal = date_format(date_create_from_format('d-m-Y H:i', $kolomTanggalSeminar), 'Y-m-d H:i');

            if ($worksheet->getCell("C$row")->getValue() == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Ruangan'/'Link Konferensi' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $ruangan = "";
            $link_konferensi = "";
            if ($mode_sempro == 'Sinkronus Daring') {
                $link_konferensi = $worksheet->getCell("C$row")->getValue();
            } elseif ($mode_sempro == 'Sinkronus Luring') {
                $ruangan = $worksheet->getCell("C$row")->getValue();
            }


            $penguji1 = $this->dosenModel->getDosenByInisial($worksheet->getCell("D$row")->getValue());
            $penguji2 = $this->dosenModel->getDosenByInisial($worksheet->getCell("E$row")->getValue());

            if ($penguji1 == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Penguji 1 untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($penguji2 == null && $worksheet->getCell("E$row")->getValue() != "-") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Penguji 2 untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($penguji1['id_prodi'] != $dataAkun['id']) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Penguji 1 berasal dari prodi yang berbeda dengan Mahasiswa</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($penguji2 != null && $penguji2['id_prodi'] != $dataAkun['id']) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Penguji 2 berasal dari prodi yang berbeda dengan Mahasiswa</td></tr>";
                $isAllSuccess = false;
                continue;
            }


            $dosen_penguji1 = $penguji1['id'];
            $dosen_penguji2 = null;
            if ($penguji2 != null) {
                $dosen_penguji2 = $penguji2['id'];
            }


            $jadwal = [
                'id_proposal' => $id_proposal,
                'tanggal' => $tanggal,
                'dosen_penguji1' => $dosen_penguji1,
                'dosen_penguji2' => $dosen_penguji2,
            ];


            if ($mode_sempro == 'Sinkronus Daring') {
                $jadwal['link_konferensi'] =  $link_konferensi;
            } elseif ($mode_sempro == 'Sinkronus Luring') {
                $jadwal['ruangan'] = $ruangan;
            }


            if ($id_sempro == null) {
                $this->semproModel->insert($jadwal);
            } else {
                $this->semproModel->update($id_sempro, $jadwal);
            }
        }

        $htmlErrorMessage .= "</tbody>";
        $htmlErrorMessage .= "</table>";

        $htmlErrorMessage = str_replace("<", "&lt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace(">", "&gt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace("/", "&#47;", $htmlErrorMessage);

        if ($isAllSuccess) {
            session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Seminar Proposal Berhasil dibuat", "text" => "Jadwal Seminar Proposal berhasil dibuat sepenuhnya"]);
        } else {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Jadwal Seminar Proposal Gagal dibuat", "html" => $htmlErrorMessage]);
        }

        return redirect()->to(base_url("Kaprodi/seminarProposal"));
    }



    public function downloadFormatJadwalSempro($mode_sempro)
    {

        //autentikasi

        



        redirect()->to(base_url("Kaprodi/seminarProposal"));

        if ($mode_sempro == 'Sinkronus Daring') {

            return $this->response->download("folderResource/Format_Jadwal_SemPro_Sinkronus_Daring.xlsx", null);
        } else if ($mode_sempro == 'Sinkronus Luring') {

            return $this->response->download("folderResource/Format_Jadwal_SemPro_Sinkronus_Luring.xlsx", null);
        }
    }















    public function seminarPrasidang()
    {

        //autentikasi

       



        //$dataAkun = $this->dosenModel->find(session()->get('user_session')['id']);

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $mahasiswa = $this->mahasiswaModel->getMahasiswaBelumDapatSempraByProdi($prodi['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $seminarPrasidang = [];
        if ($currentSemester != null)
            $seminarPrasidang = $this->seminarPrasidangModel->getPrasidangByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $data = [

            "title" => "Seminar Prasidang Mahasiswa " . $prodi['inisial'],

            "prodi" => $prodi,

            "seminarPrasidang" => $seminarPrasidang,

            "mahasiswa" => $mahasiswa,

            "dosen" => $dosen,

            "semesterList" => $allSemester,

            "currentSemester" => $currentSemester,

        ];



        return view("kaprodi/seminar_prasidang", $data);
    }



  public function insertJadwalSeminarPrasidang()
{
    if ($this->request->getMethod() != 'post') return redirect()->back();

    // Ambil data dasar
    $prodi = $this->prodiModel->find(session()->get("user_session")['id']);
    $npm = $this->request->getPost("mahasiswa", FILTER_SANITIZE_SPECIAL_CHARS);
    $skripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);
    $mahasiswa = $this->mahasiswaModel->where('npm', $npm)->first(); 

    // Konversi tanggal ke String agar tidak error DateTime
    $input_tanggal = $this->request->getPost("tanggal");
    $tanggal_seminar = date("Y-m-d", strtotime((string)$input_tanggal)); 
    
    $jam_seminar = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);
    $ruangan = $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS);
    $link_seminar = $this->request->getPost("link_seminar", FILTER_SANITIZE_URL); 

    $reviewer = $this->dosenModel->find($this->request->getPost("dosen_reviewer"));

    $undangan = [
        'title'         => 'Undangan Review Seminar Prasidang',
        'nama_dosen'    => $reviewer['nama'],
        'nama_prodi'    => $prodi['nama'],
        'inisial_prodi' => $prodi['inisial'],
        'nama_kegiatan' => 'Seminar Prasidang',
        'selaku'        => 'Reviewer Seminar Prasidang',
        'nama_mhs'      => $mahasiswa['nama'], 
        'npm_mhs'       => $npm,
        'judul_skripsi' => $skripsi['judul'], 
        'tanggal'       => $tanggal_seminar,
        'jam'           => $jam_seminar,
        'ruangan'       => $ruangan,
        'link_seminar'  => $link_seminar 
    ];

    // Simpan ke Database DULU (agar data aman jika email lambat)
    $this->seminarPrasidangModel->insert([
        'id_skripsi'     => $skripsi['id'],
        'tanggal'        => $tanggal_seminar . " " . $jam_seminar,
        'ruangan'        => $ruangan,
        'link_seminar'   => $link_seminar,
        'dosen_reviewer' => $this->request->getPost("dosen_reviewer"),
    ]);

    $idSeminarPrasidang = $this->seminarPrasidangModel->getInsertID();
    // Email notifikasi jadwal baru kepada mahasiswa dan reviewer
$this->kirimEmailNotifikasiJadwalTA(
    $npm,
    [$this->request->getPost("dosen_reviewer")],
    'Seminar Prasidang',
    $tanggal_seminar . ' ' . $jam_seminar,
    $ruangan,
    'Jadwal Baru'
);

    if ($mahasiswa && $idSeminarPrasidang) {
        $db = \Config\Database::connect();

        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Tugas Akhir',
            'jenis_event'     => 'Jadwal Seminar Prasidang Baru',
            'jenis_referensi' => 'seminar_prasidang',
            'referensi_id'    => $idSeminarPrasidang,
            'pesan'           => 'Jadwal Seminar Prasidang mahasiswa '
                                . $mahasiswa['nama']
                                . ' telah ditambahkan.',
            'link'            => base_url('Kaprodi/seminarPrasidang'),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        // Email notifikasi jadwal Seminar Prasidang baru
        $this->kirimEmailNotifikasiKaprodi(
            $mahasiswa['id_prodi'],
            'Jadwal Seminar Prasidang Baru',
            'Jadwal Seminar Prasidang mahasiswa '
                . $mahasiswa['nama'] . ' telah ditambahkan.',
            base_url('Kaprodi/seminarPrasidang')
        );

        // Notifikasi Dosen sebagai reviewer Seminar Prasidang
        $idReviewer = $this->request->getPost("dosen_reviewer");
        $reviewer = $this->dosenModel->find($idReviewer);

        if ($reviewer) {
            $db->table('notifikasi_kaprodi')->insert([
                'id_prodi'        => $mahasiswa['id_prodi'],
                'kategori'        => 'Dosen',
                'jenis_event'     => 'Penugasan Reviewer Seminar Prasidang',
                'jenis_referensi' => 'seminar_prasidang',
                'referensi_id'    => $idSeminarPrasidang,
                'pesan'           => 'Dosen '
                                    . $reviewer['nama']
                                    . ' ditugaskan sebagai reviewer Seminar Prasidang mahasiswa '
                                    . $mahasiswa['nama'] . '.',
                'link'            => base_url('Kaprodi/seminarPrasidang'),
                'is_read'         => 0,
                'created_at'      => date('Y-m-d H:i:s')
            ]);
            // Email notifikasi penugasan reviewer
        $this->kirimEmailNotifikasiKaprodi(
            $mahasiswa['id_prodi'],
            'Penugasan Reviewer Seminar Prasidang',
            'Dosen ' . $reviewer['nama']
                . ' ditugaskan sebagai reviewer Seminar Prasidang mahasiswa '
                . $mahasiswa['nama'] . '.',
            base_url('Kaprodi/seminarPrasidang')
        );
        }
    }

    // Baru Kirim Email
    $this->sendEmail(null, $reviewer['email'], "Undangan Prasidang", view("undangan_email", $undangan));

    session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Jadwal dibuat & Email terkirim"]);
    return redirect()->to(base_url("Kaprodi/seminarPrasidang"));
}
    public function updateJadwalSeminarPrasidang($idSeminarPrasidang)
    {

        //autentikasi

       



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $npm = $this->request->getPost("mahasiswa", FILTER_SANITIZE_SPECIAL_CHARS);

        $skripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

        $mahasiswa = $this->mahasiswaModel->where('npm', $npm)->first();

        // Ambil data jadwal lama sebelum diperbarui
        $jadwalLama = $this->seminarPrasidangModel->find($idSeminarPrasidang);
        $idReviewerLama = $jadwalLama['dosen_reviewer'] ?? null;


        $tanggal_seminar = date_format(date_create($this->request->getPost("tanggal")), 'Y-m-d');

        $jam_seminar = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);

        $idReviewerBaru = $this->request->getPost("dosen_reviewer");



        $this->seminarPrasidangModel->update($idSeminarPrasidang, [

            'tanggal' => $tanggal_seminar . " " . $jam_seminar,

            'ruangan' => $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS),

            'dosen_reviewer' => $this->request->getPost("dosen_reviewer")

        ]);
        // Email perubahan jadwal kepada mahasiswa dan reviewer
$this->kirimEmailNotifikasiJadwalTA(
    $npm,
    [$idReviewerBaru],
    'Seminar Prasidang',
    $tanggal_seminar . ' ' . $jam_seminar,
    $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS),
    'Perubahan Jadwal'
);

        if ($mahasiswa) {
    $db = \Config\Database::connect();

    $builderNotif = $db->table('notifikasi_kaprodi');

    // Cari notifikasi berdasarkan jadwal Seminar Prasidang
    $notifikasiLama = $builderNotif
        ->where('id_prodi', $mahasiswa['id_prodi'])
        ->where('kategori', 'Tugas Akhir')
        ->where('jenis_referensi', 'seminar_prasidang')
        ->where('referensi_id', $idSeminarPrasidang)
        ->get()
        ->getRowArray();

    $dataNotifikasi = [
        'id_prodi'        => $mahasiswa['id_prodi'],
        'kategori'        => 'Tugas Akhir',
        'jenis_event'     => 'Perubahan Jadwal Seminar Prasidang',
        'jenis_referensi' => 'seminar_prasidang',
        'referensi_id'    => $idSeminarPrasidang,
        'pesan'           => 'Jadwal Seminar Prasidang mahasiswa '
                            . $mahasiswa['nama']
                            . ' telah diperbarui.',
        'link'            => base_url('Kaprodi/seminarPrasidang'),
        'is_read'         => 0,
        'created_at'      => date('Y-m-d H:i:s')
    ];

    if ($notifikasiLama) {
        // Perbarui notifikasi jadwal yang sudah ada
        $db->table('notifikasi_kaprodi')
            ->where('id', $notifikasiLama['id'])
            ->update($dataNotifikasi);
    } else {
        // Buat notifikasi jika belum tersedia
        $db->table('notifikasi_kaprodi')
            ->insert($dataNotifikasi);
    }

    // Email notifikasi pembaruan jadwal Seminar Prasidang
$this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Jadwal Seminar Prasidang Diperbarui',
    'Jadwal Seminar Prasidang mahasiswa '
        . $mahasiswa['nama'] . ' telah diperbarui.',
    base_url('Kaprodi/seminarPrasidang')
);
    // Notifikasi Dosen jika reviewer Seminar Prasidang berubah
if ($idReviewerLama != $idReviewerBaru && !empty($idReviewerBaru)) {

    $reviewerBaru = $this->dosenModel->find($idReviewerBaru);

    if ($reviewerBaru) {
        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Dosen',
            'jenis_event'     => 'Perubahan Reviewer Seminar Prasidang',
            'jenis_referensi' => 'seminar_prasidang',
            'referensi_id'    => $idSeminarPrasidang,
            'pesan'           => 'Dosen '
                                . $reviewerBaru['nama']
                                . ' ditetapkan sebagai reviewer Seminar Prasidang mahasiswa '
                                . $mahasiswa['nama'] . '.',
            'link'            => base_url('Kaprodi/seminarPrasidang'),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        // Email notifikasi perubahan reviewer
$this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Perubahan Reviewer Seminar Prasidang',
    'Dosen ' . $reviewerBaru['nama']
        . ' ditetapkan sebagai reviewer Seminar Prasidang mahasiswa '
        . $mahasiswa['nama'] . '.',
    base_url('Kaprodi/seminarPrasidang')
);
    }
}
}

        session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Seminar Prasidang Berhasil diperbarui", "text" => "Jadwal seminar prasidang telah diperbarui"]);

        return redirect()->to(base_url("Kaprodi/seminarPrasidang"));
    }



    public function deleteJadwalSeminarPrasidang($idSeminarPrasidang)
    {

        //autentikasi

       



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $this->seminarPrasidangModel->delete($idSeminarPrasidang);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Jadwal Seminar Prasidang Berhasil", "text" => "Jadwal Seminar Prasidang Berhasil dihapus"]);

        return redirect()->to(base_url("Kaprodi/seminarPrasidang"));
    }



    public function downloadFormatJadwalSeminarPrasidang()
    {

        //autentikasi

       



        redirect()->to(base_url("Kaprodi/seminarPrasidang"));

        return $this->response->download("folderResource/Format_Jadwal_Seminar_Prasidang.xlsx", null);
    }



    public function insertJadwalSeminarPrasidangBatch()
    {

        //autentikasi
       


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }


        //$dataAkun = $this->dosenModel->find(session()->get('user_session')['id']);
        $dataAkun = $this->prodiModel->find(session()->get("user_session")['id']);
        $validationRules = [
            'fileJadwal' => [
                'rules' => 'uploaded[fileJadwal]|mime_in[fileJadwal,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet]|ext_in[fileJadwal,xls,xlsx]|max_size[fileJadwal,10000]',
                'errors' => [
                    'uploaded' => 'Pilih File Jadwal Seminar Prasidang terlebih dahulu',
                    'mime_in' => 'File Jadwal Seminar Prasidang harus berupa Excel',
                    'ext_in' => 'File Jadwal Seminar Prasidang harus berekstensi .xls atau .xlsx',
                    'max_size' => 'Ukuran File Jadwal Seminar Prasidang tidak boleh lebih dari 10MB'
                ]
            ]
        ];


        if (!$this->validate($validationRules)) {
            $validation = \Config\Services::validation();
            session()->setFlashdata("message", ["icon" => "error", "title" => "Upload File Jadwal Seminar Prasidang Gagal", "text" => $validation->getError("fileJadwal")]);
            return redirect()->to(base_url("Kaprodi/seminarPrasidang"))->withInput();
        }


        $file = $this->request->getFile("fileJadwal");
        $reader = '';
        if ($file->getExtension() == 'xls') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls');
        } else if ($file->getExtension() == 'xlsx') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        }


        $reader->setReadDataOnly(TRUE);
        $spreadsheet = $reader->load($file->getTempName());


        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();


        $isAllSuccess = true;
        $htmlErrorMessage = '<table class="table table-bordered">';
        $htmlErrorMessage .= "<thead><tr><td>NPM</td><td>Pesan Error</td></tr></thead>";
        $htmlErrorMessage .= "<tbody>";
        for ($row = 2; $row <= $highestRow; ++$row) {
            if ($worksheet->getCell("A$row")->getValue() == null || $worksheet->getCell("A$row")->getValue() == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'NPM' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $strNPM = strval(trim($worksheet->getCell("A$row")->getValue()));

            $mahasiswa = $this->mahasiswaModel->find($strNPM);
            if ($mahasiswa == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak terdaftar</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($mahasiswa['npm']);
            if ($lastSkripsi == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki skripsi</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($lastSkripsi['status'] != STATUS_SKRIPSI_DALAMPENGERJAAN) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki skripsi dengan status 'Dalam Pengerjaan'</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $pengajuanPrasidang = $this->pengajuanPrasidangModel->where("id_skripsi", $lastSkripsi['id'])->orderBy("tanggal_pengajuan", "desc")->findAll();
            if (count($pengajuanPrasidang) == 0) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut belum melakukan pengajuan seminar prasidang</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $jadwalSempraByIdSkripsi = $this->seminarPrasidangModel->where('id_skripsi', $lastSkripsi['id'])->orderBy('tanggal', 'desc')->findAll();

            $id_sempra = null;

            if ($lastSkripsi['jumlah_penolakan_sidang'] == 0) {
                if ($pengajuanPrasidang[0]['status'] != 'DISETUJUI') {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Status Pengajuan Seminar Prasidang bukan 'DISETUJUI'</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }

                //belom pernah ketolak sempra tapi jadwalnya pengen diubah tapi statusnya bukan tertunda
                if (count($jadwalSempraByIdSkripsi) != 0 && $jadwalSempraByIdSkripsi[0]['status'] != 'TERTUNDA') {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Jadwal Seminar Prasidang tidak bisa ubah karena statusnya bukan 'TERTUNDA'</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            } else {
                if ($pengajuanPrasidang[0]['status'] != 'DISETUJUI') {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Status Pengajuan Seminar Prasidang bukan 'DISETUJUI'</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }

                //udah pernah ketolak, tapi belum buat pengajuan baru
                if ($jadwalSempraByIdSkripsi[0]['status'] == 'TIDAK LAYAK SIDANG' && $jadwalSempraByIdSkripsi[0]['tanggal'] > $pengajuanPrasidang[0]['tanggal_pengajuan']) {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut belum membuat Pengajuan Seminar Prasidang</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }

                //UDAH BUAT PENGAJUAN TAPI SEMPRANYA MAU DIEDIT TAPI STATUSNYA BUKAN TERTUNDA
                if ($jadwalSempraByIdSkripsi[0]['status'] != 'TERTUNDA' && $jadwalSempraByIdSkripsi[0]['tanggal'] > $pengajuanPrasidang[0]['tanggal_pengajuan']) {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Jadwal Seminar Prasidang tidak bisa ubah karena statusnya bukan 'TERTUNDA'</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            }

            if (count($jadwalSempraByIdSkripsi) != 0 && $jadwalSempraByIdSkripsi[0]['tanggal'] > $pengajuanPrasidang[0]['tanggal_pengajuan']) {
                $id_sempra = $jadwalSempraByIdSkripsi[0]['id'];
            }

            $id_skripsi = $lastSkripsi['id'];

            $kolomTanggalSeminar = $worksheet->getCell("B$row")->getValue();
            if ($kolomTanggalSeminar == null || trim($kolomTanggalSeminar) == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Tanggal Seminar' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if (!preg_match("/^(0[1-9]|[1-2][0-9]|3[0-1])-(0[1-9]|1[0-2])-[0-9]{4} ([0-1][0-9]|2[0-3]):([0-5][0-9])$/", trim($kolomTanggalSeminar))) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Format 'Tanggal Seminar' tidak sesuai</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $tanggal = date_format(date_create_from_format('d-m-Y H:i', trim($kolomTanggalSeminar)), 'Y-m-d H:i');

            if ($worksheet->getCell("C$row")->getValue() == null || trim($worksheet->getCell("C$row")->getValue()) == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Ruangan' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }
            $ruangan = trim($worksheet->getCell("C$row")->getValue());


            if ($worksheet->getCell("D$row")->getValue() == null || trim($worksheet->getCell("D$row")->getValue()) == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Inisial Dosen Reviewer' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $reviewer = $this->dosenModel->getDosenByInisial(trim($worksheet->getCell("D$row")->getValue()));
            if ($reviewer == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Inisial Reviewer untuk NPM ini tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $jadwal = [
                'id_skripsi' => $id_skripsi,
                'tanggal' => $tanggal,
                'ruangan' => $ruangan,
                'dosen_reviewer' => $reviewer['id'],
            ];

            if ($id_sempra == null) {
                $this->seminarPrasidangModel->insert($jadwal);
            } else {
                $this->seminarPrasidangModel->update($id_sempra, $jadwal);
            }
        }

        $htmlErrorMessage .= "</tbody>";
        $htmlErrorMessage .= "</table>";

        $htmlErrorMessage = str_replace("<", "&lt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace(">", "&gt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace("/", "&#47;", $htmlErrorMessage);

        if ($isAllSuccess) {
            session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Seminar Prasidang Berhasil dibuat", "text" => "Jadwal Seminar Prasidang berhasil dibuat sepenuhnya"]);
        } else {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Jadwal Seminar Prasidang Gagal dibuat", "html" => $htmlErrorMessage]);
        }

        return redirect()->to(base_url("Kaprodi/seminarPrasidang"));
    }



    public function sidangSkripsi()
    {

        //autentikasi

       



        //$dataAkun = $this->dosenModel->find(session()->get('user_session')['id']);

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);

        $mahasiswa = $this->mahasiswaModel->getMahasiswaBelumDapatSidangByProdi($prodi['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $sidangSkripsi = [];
        if ($currentSemester != null)
            $sidangSkripsi = $this->sidangSkripsiModel->getSidangSkripsiByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $listKlien = $this->klienModel->findAll();

        $data = [

            "title" => "Sidang Skripsi",

            "prodi" => $prodi,

            "sidangSkripsi" => $sidangSkripsi,

            "mahasiswa" => $mahasiswa,

            "dosen" => $dosen,

            "listKlien" => $listKlien,

            "semesterList" => $allSemester,

            "currentSemester" => $currentSemester,

        ];



        return view("kaprodi/sidang_skripsi", $data);
    }



    public function insertJadwalSidangSkripsi()
    {
        // 1. Autentikasi
       

        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        // 2. Ambil Data Dasar
        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);
        $npm = $this->request->getPost("mahasiswa", FILTER_SANITIZE_SPECIAL_CHARS);
        
        // Ambil data skripsi & mahasiswa untuk keperluan Email
        $skripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);
        $mahasiswa = $this->mahasiswaModel->where('npm', $npm)->first();

        // Kode Baru (Dengan Pengaman)
        $rawTanggal = $this->request->getPost("tanggal");

        // Cek dulu: Kalau kosong, JANGAN DIPAKSA FORMAT (Nanti Crash!)
        if (empty($rawTanggal)) {
            // Kembalikan ke form dengan pesan error yang manusiawi
            return redirect()->back()->with('error', 'Tanggal wajib diisi!');
        }
        
        // 3. Ambil Input Jadwal
        $tanggal_sidang = date_format(date_create($this->request->getPost("tanggal", FILTER_SANITIZE_SPECIAL_CHARS)), 'Y-m-d');
        $jam_sidang = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);
        $ruangan = $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS);
        
        // ID Dosen
        $dosen_penguji = $this->request->getPost("dosen_penguji");
        $ketua_sidang = $this->request->getPost("ketua_sidang");
        $klien = $this->request->getPost("klien");

        // Gabung Waktu
        $waktu_lengkap = $tanggal_sidang . " " . $jam_sidang;

        // 4. [FITUR UTAMA] Cek Bentrok Jadwal
        // Fungsi ini ada di SidangSkripsiModel yang sudah kita update
        $statusBentrok = $this->sidangSkripsiModel->isJadwalBentrok($waktu_lengkap, $ruangan, $dosen_penguji, $ketua_sidang, $skripsi['id']);

        if ($statusBentrok !== false) {
            session()->setFlashdata("message", [
                "icon" => "error", 
                "title" => "Gagal Menambahkan Jadwal", 
                "text" => $statusBentrok 
            ]);
            return redirect()->back()->withInput();
        }

        // 5. Persiapan Data Email (Ambil Nama Dosen)
        $dataPenguji = $this->dosenModel->find($dosen_penguji);
        $dataKetua = $this->dosenModel->find($ketua_sidang);
        
        // Jaga-jaga kalau judul di tabel skripsi kosong, ambil dari tabel lain/set default
        $judulFix = $skripsi['judul'] ?? 'Judul Skripsi Mahasiswa';

        // Template Data Email
        $emailData = [
            'nama_prodi'    => $prodi['nama'],
            'inisial_prodi' => $prodi['inisial'],
            'nama_mhs'      => $mahasiswa['nama'] ?? $npm, // Fallback ke NPM kalau nama ga ketemu
            'npm_mhs'       => $npm,
            'judul_skripsi' => $judulFix,
            'tanggal'       => date('d F Y', strtotime($tanggal_sidang)),
            'jam'           => $jam_sidang,
            'ruangan'       => $ruangan,

            // [FIX] Tambahkan ini agar tidak error di view undangan
            'nama_kegiatan' => 'Sidang Skripsi',
        ];

        // --- KIRIM EMAIL 1: KE PENGUJI ---
        $emailPenguji = $emailData;
        $emailPenguji['title'] = "Undangan Penguji Sidang";
        $emailPenguji['nama_dosen'] = $dataPenguji['nama'];
        $emailPenguji['selaku'] = "Penguji Sidang Skripsi";
        
        // Pastikan file view 'undangan' atau 'undangan_sidang_email' ada di folder Views
        // Kita pakai 'undangan' sesuai code kamu, tapi isinya nanti sesuaikan
        $this->sendEmail("", $dataPenguji['email'], "Undangan Penguji Sidang - " . $emailData['nama_mhs'], view("undangan", $emailPenguji));

        // --- KIRIM EMAIL 2: KE KETUA SIDANG (Fitur Baru) ---
        if ($dataKetua) {
            $emailKetua = $emailData;
            $emailKetua['title'] = "Undangan Ketua Sidang";
            $emailKetua['nama_dosen'] = $dataKetua['nama'];
            $emailKetua['selaku'] = "Ketua Komisi Sidang";
            
            $this->sendEmail("", $dataKetua['email'], "Undangan Ketua Sidang - " . $emailData['nama_mhs'], view("undangan", $emailKetua));
        }

        // 1. Simpan jadwal Sidang Skripsi
$this->sidangSkripsiModel->insert([
    'id_skripsi'    => $skripsi['id'],
    'tanggal'       => $waktu_lengkap,
    'ruangan'       => $ruangan,
    'dosen_penguji' => $dosen_penguji,
    'ketua_sidang'  => $ketua_sidang,
    'klien'         => empty($klien) ? null : $klien,
    'status'        => 'DAFTAR',
    'total_nilai'   => 0
]);

// 2. Ambil ID jadwal yang baru dibuat
$idSidangBaru = $this->sidangSkripsiModel->getInsertID();

// Email notifikasi jadwal baru kepada mahasiswa, penguji, dan ketua sidang
$this->kirimEmailNotifikasiJadwalTA(
    $npm,
    [$dosen_penguji, $ketua_sidang],
    'Sidang Skripsi',
    $waktu_lengkap,
    $ruangan,
    'Jadwal Baru'
);

$db = \Config\Database::connect();

// 3. Simpan notifikasi ke database
$db->table('notifikasi_kaprodi')->insert([
    'id_prodi'        => $mahasiswa['id_prodi'],
    'kategori'        => 'Tugas Akhir',
    'jenis_event'     => 'Jadwal Sidang Skripsi Baru',
    'jenis_referensi' => 'sidang_skripsi',
    'referensi_id'    => $idSidangBaru,
    'pesan'           => 'Jadwal Sidang Skripsi mahasiswa '
                        . ($mahasiswa['nama'] ?? $npm)
                        . ' telah ditambahkan.',
    'link'            => base_url('Kaprodi/sidangSkripsi'),
    'is_read'         => 0,
    'created_at'      => date('Y-m-d H:i:s')
]);

// 4. Baru kirim email notifikasi Kaprodi
$this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Jadwal Sidang Skripsi Baru',
    'Jadwal Sidang Skripsi mahasiswa '
        . ($mahasiswa['nama'] ?? $npm)
        . ' telah ditambahkan.',
    base_url('Kaprodi/sidangSkripsi')
);

// Notifikasi Ketua Sidang Skripsi
if ($dataKetua) {
    $db->table('notifikasi_kaprodi')->insert([
        'id_prodi'        => $mahasiswa['id_prodi'],
        'kategori'        => 'Dosen',
        'jenis_event'     => 'Penugasan Ketua Sidang Skripsi',
        'jenis_referensi' => 'sidang_skripsi',
        'referensi_id'    => $idSidangBaru,
        'pesan'           => 'Dosen ' . $dataKetua['nama']
                            . ' ditugaskan sebagai ketua sidang mahasiswa '
                            . ($mahasiswa['nama'] ?? $npm) . '.',
        'link'            => base_url('Kaprodi/sidangSkripsi'),
        'is_read'         => 0,
        'created_at'      => date('Y-m-d H:i:s')
    ]);
    $this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Penugasan Ketua Sidang Skripsi',
    'Dosen ' . $dataKetua['nama']
        . ' ditugaskan sebagai ketua sidang mahasiswa '
        . ($mahasiswa['nama'] ?? $npm) . '.',
    base_url('Kaprodi/sidangSkripsi')
);
}

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Jadwal sidang berhasil dibuat dan undangan telah dikirim."]);
        return redirect()->to(base_url("Kaprodi/sidangSkripsi"));
    }

    public function updateJadwalSidangSkripsi($idSidangSkripsi)
    {

       


        // 1. Autentikasi
        
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        // 2. [PERBAIKAN] Ambil ID Skripsi dari Database (Bukan dari Input Form yang disabled)
        // Kita cari data jadwal yang sedang diedit
        $jadwalExisting = $this->sidangSkripsiModel->find($idSidangSkripsi);

        if (!$jadwalExisting) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Gagal", "text" => "Data jadwal tidak ditemukan."]);
            return redirect()->back();
        }

        $id_skripsi = $jadwalExisting['id_skripsi']; // Ambil ID Skripsi dari data yang sudah ada

        // Simpan ID dosen sebelum jadwal diperbarui
        $idPengujiLama = $jadwalExisting['dosen_penguji'] ?? null;
        $idKetuaLama = $jadwalExisting['ketua_sidang'] ?? null;

        // 3. Ambil Data Inputan Baru
        $tanggal_input = $this->request->getPost("tanggal");
        $jam_sidang = $this->request->getPost("jam", FILTER_SANITIZE_SPECIAL_CHARS);
        $tanggal_sidang = date_format(date_create($tanggal_input), 'Y-m-d');

        $waktu_lengkap = $tanggal_sidang . " " . $jam_sidang;

        $ruangan = $this->request->getPost("ruangan", FILTER_SANITIZE_SPECIAL_CHARS);
        $dosen_penguji = $this->request->getPost("dosen_penguji");
        $ketua_sidang = $this->request->getPost("ketua_sidang");

        // 4. Cek Bentrok
        // Gunakan $id_skripsi yang kita ambil dari database tadi
        $statusBentrok = $this->sidangSkripsiModel->isJadwalBentrok($waktu_lengkap, $ruangan, $dosen_penguji, $ketua_sidang, $id_skripsi, $idSidangSkripsi);

        if ($statusBentrok !== false) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Gagal Mengubah Jadwal",
                "text" => $statusBentrok
            ]);
            return redirect()->back()->withInput();
        }

        // 5. Lakukan Update
        $this->sidangSkripsiModel->update($idSidangSkripsi, [
            'tanggal' => $waktu_lengkap,
            'ruangan' => $ruangan,
            'dosen_penguji' => $dosen_penguji,
            'ketua_sidang' => $ketua_sidang,
            'klien' => $this->request->getPost("klien")
        ]);

        // Notifikasi Kaprodi saat jadwal Sidang Skripsi diperbarui
$db = \Config\Database::connect();

$skripsi = $this->skripsiModel->find($id_skripsi);
$mahasiswa = $skripsi
    ? $this->mahasiswaModel->find($skripsi['npm'])
    : null;
    // Email perubahan jadwal kepada mahasiswa, penguji, dan ketua sidang
$this->kirimEmailNotifikasiJadwalTA(
    $mahasiswa['npm'],
    [$dosen_penguji, $ketua_sidang],
    'Sidang Skripsi',
    $waktu_lengkap,
    $ruangan,
    'Perubahan Jadwal'
);

if ($mahasiswa) {
    $dataNotifikasi = [
        'id_prodi'        => $mahasiswa['id_prodi'],
        'kategori'        => 'Tugas Akhir',
        'jenis_event'     => 'Jadwal Sidang Skripsi Diperbarui',
        'jenis_referensi' => 'sidang_skripsi',
        'referensi_id'    => $idSidangSkripsi,
        'pesan'           => 'Jadwal Sidang Skripsi mahasiswa '
                            . $mahasiswa['nama']
                            . ' telah diperbarui.',
        'link'            => base_url('Kaprodi/sidangSkripsi'),
        'is_read'         => 0,
        'created_at'      => date('Y-m-d H:i:s')
    ];

    $builderNotifikasi = $db->table('notifikasi_kaprodi');

    $notifikasiLama = $builderNotifikasi
        ->where('id_prodi', $mahasiswa['id_prodi'])
        ->where('kategori', 'Tugas Akhir')
        ->where('jenis_referensi', 'sidang_skripsi')
        ->where('referensi_id', $idSidangSkripsi)
        ->get()
        ->getRowArray();

    if ($notifikasiLama) {
        $builderNotifikasi
            ->where('id', $notifikasiLama['id'])
            ->update($dataNotifikasi);
    } else {
        $builderNotifikasi->insert($dataNotifikasi);
    }

        // Email notifikasi pembaruan jadwal Sidang Skripsi
    $this->kirimEmailNotifikasiKaprodi(
        $mahasiswa['id_prodi'],
        'Jadwal Sidang Skripsi Diperbarui',
        'Jadwal Sidang Skripsi mahasiswa '
            . $mahasiswa['nama'] . ' telah diperbarui.',
        base_url('Kaprodi/sidangSkripsi')
    );

    // Notifikasi jika Dosen Penguji berubah
if ($idPengujiLama != $dosen_penguji && !empty($dosen_penguji)) {
    $pengujiBaru = $this->dosenModel->find($dosen_penguji);

    if ($pengujiBaru) {
        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Dosen',
            'jenis_event'     => 'Perubahan Dosen Penguji Sidang Skripsi',
            'jenis_referensi' => 'sidang_skripsi',
            'referensi_id'    => $idSidangSkripsi,
            'pesan'           => 'Dosen ' . $pengujiBaru['nama']
                                . ' ditetapkan sebagai penguji Sidang Skripsi mahasiswa '
                                . $mahasiswa['nama'] . '.',
            'link'            => base_url('Kaprodi/sidangSkripsi'),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);
        $this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Perubahan Dosen Penguji Sidang Skripsi',
    'Dosen ' . $pengujiBaru['nama']
        . ' ditetapkan sebagai penguji Sidang Skripsi mahasiswa '
        . $mahasiswa['nama'] . '.',
    base_url('Kaprodi/sidangSkripsi')
);
    }
}

// Notifikasi jika Ketua Sidang berubah
if ($idKetuaLama != $ketua_sidang && !empty($ketua_sidang)) {
    $ketuaBaru = $this->dosenModel->find($ketua_sidang);

    if ($ketuaBaru) {
        $db->table('notifikasi_kaprodi')->insert([
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Dosen',
            'jenis_event'     => 'Perubahan Ketua Sidang Skripsi',
            'jenis_referensi' => 'sidang_skripsi',
            'referensi_id'    => $idSidangSkripsi,
            'pesan'           => 'Dosen ' . $ketuaBaru['nama']
                                . ' ditetapkan sebagai ketua sidang Skripsi mahasiswa '
                                . $mahasiswa['nama'] . '.',
            'link'            => base_url('Kaprodi/sidangSkripsi'),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ]);
        $this->kirimEmailNotifikasiKaprodi(
    $mahasiswa['id_prodi'],
    'Perubahan Ketua Sidang Skripsi',
    'Dosen ' . $ketuaBaru['nama']
        . ' ditetapkan sebagai ketua sidang mahasiswa '
        . $mahasiswa['nama'] . '.',
    base_url('Kaprodi/sidangSkripsi')
);
    }
}
}

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Jadwal sidang berhasil diperbarui"]);
        return redirect()->to(base_url("Kaprodi/sidangSkripsi"));
    }



    public function deleteJadwalSidangSkripsi($idSidangSkripsi)
    {

        //autentikasi

      



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $this->sidangSkripsiModel->delete($idSidangSkripsi);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Jadwal Sidang Skripsi Berhasil", "text" => "Jadwal Sidang Skripsi Berhasil dihapus"]);

        return redirect()->to(base_url("Kaprodi/sidangSkripsi"));
    }



    public function downloadFormatJadwalSidangSkripsi()
    {

        //autentikasi

        



        redirect()->to(base_url("Kaprodi/sidangSkripsi"));

        return $this->response->download("folderResource/Format_Jadwal_Sidang_Skripsi.xlsx", null);
    }



    public function insertJadwalSidangSkripsiBatch()
    {

        //autentikasi
        

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dataAkun = $this->prodiModel->find(session()->get("user_session")['id']);
        $validationRules = [
            'fileJadwal' => [
                'rules' => 'uploaded[fileJadwal]|mime_in[fileJadwal,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet]|ext_in[fileJadwal,xls,xlsx]|max_size[fileJadwal,10000]',
                'errors' => [
                    'uploaded' => 'Pilih File Jadwal Sidang Skripsi terlebih dahulu',
                    'mime_in' => 'File Jadwal Sidang Skripsi harus berupa Excel',
                    'ext_in' => 'File Jadwal Sidang Skripsi harus berekstensi .xls atau .xlsx',
                    'max_size' => 'Ukuran File Jadwal Sidang Skripsi tidak boleh lebih dari 10MB'
                ]
            ]
        ];

        if (!$this->validate($validationRules)) {
            $validation = \Config\Services::validation();
            session()->setFlashdata("message", ["icon" => "error", "title" => "Upload File Jadwal Sidang Skripsi Gagal", "text" => $validation->getError("fileJadwal")]);
            return redirect()->to(base_url("Kaprodi/sidangSkripsi"))->withInput();
        }


        $file = $this->request->getFile("fileJadwal");
        $reader = '';
        if ($file->getExtension() == 'xls') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls');
        } else if ($file->getExtension() == 'xlsx') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        }

        $reader->setReadDataOnly(TRUE);
        $spreadsheet = $reader->load($file->getTempName());

        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        $isAllSuccess = true;
        $htmlErrorMessage = '<table class="table table-bordered">';
        $htmlErrorMessage .= "<thead><tr><td>NPM</td><td>Pesan Error</td></tr></thead>";
        $htmlErrorMessage .= "<tbody>";
        for ($row = 2; $row <= $highestRow; ++$row) {
            if ($worksheet->getCell("A$row")->getValue() == null || trim($worksheet->getCell("A$row")->getValue() == "")) {
                $htmlErrorMessage .= "<tr><td></td><td>Kolom 'NPM' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $strNPM = strval(trim($worksheet->getCell("A$row")->getValue()));

            $mahasiswa = $this->mahasiswaModel->find($strNPM);
            if ($mahasiswa == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak terdaftar</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($mahasiswa['npm']);
            if ($lastSkripsi == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki skripsi</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($lastSkripsi['status'] != STATUS_SKRIPSI_DALAMPENGERJAAN) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut tidak memiliki skripsi dengan status 'Dalam Pengerjaan'</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $pengajuanSidang = $this->pengajuanSidangModel->where("id_skripsi", $lastSkripsi['id'])->orderBy("tanggal_pengajuan", "desc")->findAll();
            if (count($pengajuanSidang) == 0) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>NPM tersebut belum melakukan Pengajuan Sidang Skripsi</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($pengajuanSidang[0]['status'] != 'DISETUJUI') {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Pengajuan Sidang Skripsi NPM ini belum Disetujui</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $jadwalSidangByIdSkripsi = $this->sidangSkripsiModel->where("id_skripsi", $lastSkripsi['id'])->orderBy("tanggal", "desc")->findAll();

            $id_sidang = null;

            $isJadwalExist = count($jadwalSidangByIdSkripsi) != 0;

            if ($isJadwalExist) {
                $id_sidang = $jadwalSidangByIdSkripsi[0]['id'];

                $isReviewedOld = count($this->penilaianSidangModel->where('id_sidang_skripsi', $id_sidang)->findAll()) > 0;

                $isReviewedNew = count($this->penilaianSidangNewModel->where('id_sidang_skripsi', $id_sidang)->findAll()) > 0;

                if ($isReviewedOld || $isReviewedNew) {
                    $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Jadwal Sidang Skripsi ini tidak dapat diubah karena sudah dinilai</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            }

            if ($worksheet->getCell("B$row")->getValue() == null || trim($worksheet->getCell("B$row")->getValue()) == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Tanggal Sidang Skripsi' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $kolomTanggalSeminar = trim($worksheet->getCell("B$row")->getValue());

            if (!preg_match("/^(0[1-9]|[1-2][0-9]|3[0-1])-(0[1-9]|1[0-2])-[0-9]{4} ([0-1][0-9]|2[0-3]):([0-5][0-9])$/", $kolomTanggalSeminar)) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Format 'Tanggal Sidang Skripsi' tidak sesuai</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $tanggal = date_format(date_create_from_format('d-m-Y H:i', $kolomTanggalSeminar), 'Y-m-d H:i');


            if ($worksheet->getCell("C$row")->getValue() == null  || trim($worksheet->getCell("C$row")->getValue() == "")) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Ruangan' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $ruangan = trim($worksheet->getCell("C$row")->getValue());

            if ($worksheet->getCell("D$row")->getValue() == null || trim($worksheet->getCell("D$row")->getValue()) == "") {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Inisial Dosen Penguji' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $penguji1 = $this->dosenModel->getDosenByInisial(trim($worksheet->getCell("D$row")->getValue()));

            if ($penguji1 == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Dosen penguji untuk NPM ini tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($worksheet->getCell("E$row")->getValue() == null  || trim($worksheet->getCell("E$row")->getValue() == "")) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Kolom 'Inisial Klien' tidak boleh kosong (isi dengan '-' jika tidak memiliki klien)</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            $klien = $this->klienModel->where('inisial', trim($worksheet->getCell("E$row")->getValue()))->find();

            if (trim($worksheet->getCell("E$row")->getValue()) != '-' && $klien == null) {
                $htmlErrorMessage .= "<tr><td>$strNPM</td><td>Klien untuk NPM ini tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }


            $jadwal = [
                'id_skripsi' => $lastSkripsi['id'],
                'tanggal' => $tanggal,
                'ruangan' => $ruangan,
                'dosen_penguji' => $penguji1['id'],
                'klien' => $klien == null ? null : $klien[0]['id'],
            ];


            if ($id_sidang == null) {
                $this->sidangSkripsiModel->insert($jadwal);
            } else {
                $this->sidangSkripsiModel->update($id_sidang, $jadwal);
            }
        }

        $htmlErrorMessage .= "</tbody>";
        $htmlErrorMessage .= "</table>";

        $htmlErrorMessage = str_replace("<", "&lt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace(">", "&gt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace("/", "&#47;", $htmlErrorMessage);

        if ($isAllSuccess) {
            session()->setFlashdata("message", ["icon" => "success", "title" => "Jadwal Sidang Skripsi Berhasil dibuat", "text" => "Jadwal Sidang Skripsi berhasil dibuat sepenuhnya"]);
        } else {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Jadwal Sidang Skripsi Gagal dibuat", "html" => $htmlErrorMessage]);
        }

        return redirect()->to(base_url("Kaprodi/sidangSkripsi"));
    }


    public function dosen()
    {
        //autentikasi
        
        $inisialProdi = session()->get("user_session")['prodi'];
        $dataProdi = $this->prodiModel->getWhere(["inisial" => $inisialProdi])->getResultArray();
        if (count($dataProdi) == 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }


        $listDosen = $this->dosenModel->getDosenInfoByIdProdi($dataProdi[0]['id']);

        $data = [
            "title" => "Kelola Dosen " . $inisialProdi,
            "listDosen" => $listDosen,
        ];

        return view("kaprodi/dosen", $data);
    }

    public function updateDosen()
    {
        //autentikasi
        

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dosenId = $this->request->getPost("idDosen");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->dosenModel->isInitialAlreadyUsed($dosenId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Dosen Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("Kaprodi/dosen"));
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
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Dosen Berhasil", "text" => "Data dosen berhasil diubah!"]);
        return redirect()->to(base_url("Kaprodi/dosen"));
    }


    public function profile()
    {
        //autentikasi
       

        $dataAkun = $this->prodiModel->getProdiInfo(session()->get("user_session")['id']);
        if ($dataAkun == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'title' => 'Ubah Data Diri',
            'dataDiri' => $dataAkun,
        ];

        return view("Kaprodi/profile", $data);
    }


    public function saveProfile()
    {
        //autentikasi
        

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $idProdi = $this->request->getPost("id");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);

        $dataProdi = $this->prodiModel->getProdiInfo($idProdi);
        if ($dataProdi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($this->akunModel->isEmailAlreadyUsed($dataProdi['id_akun'], $email)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Diri Gagal", "text" => "Email telah digunakan!"]);
            return redirect()->to(base_url("Kaprodi/profile"));
        }

        $this->akunModel->update($dataProdi['id_akun'], [
            "email" => $email,
        ]);

        $this->prodiModel->update($idProdi, [
            "nama" => $nama,
            "email" => $email,
        ]);


        session()->set("user_session", [
            'id' => $dataProdi['id'],
            'nama' => $nama,
            'email' => $email,
            'prodi' => $dataProdi['inisial'],
            'roles' => ['kaprodi'],
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Diri Berhasil", "text" => "Data diri berhasil diubah!"]);
        return redirect()->to(base_url("Kaprodi/profile"));
    }


    public function pembimbing()
    {

        //autentikasi
        

        $prodi = $this->prodiModel->find(session()->get("user_session")['id']);
        if ($prodi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $pembimbing = [];
        if ($currentSemester != null)
            $pembimbing = $this->mahasiswaModel->getPembimbingMahasiswaByIdProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [
            "title" => "Pembimbing Mahasiswa " . $prodi['inisial'],
            "pembimbing" => $pembimbing,
            "semesterList" => $allSemester,
        ];

        return view("kaprodi/pembimbing", $data);
    }






    private function sendEmail($attachment, $to, $title, $message)
{
    $email = \Config\Services::email();
    
    // 1. Tambahkan ini agar tidak ada sisa data dari pengiriman sebelumnya
    $email->clear(true); 

    // 2. JANGAN pakai $email->initialize($config) lagi. 
    // Biarkan dia otomatis ambil dari Config/Email.php (Gmail)

    $emailConfig = config('Email');
    $pengirimEmail = ! empty($emailConfig->fromEmail) ? $emailConfig->fromEmail : 'zianbertanya2@gmail.com';
    $email->setFrom($pengirimEmail, 'Sistem Informasi Skripsi');
    $email->setTo($to);
    $email->setSubject($title);
    $email->setMessage($message);

    // 3. Hanya lampirkan jika variabel $attachment tidak kosong
    if (!empty($attachment)) {
        $email->attach($attachment);
    }

    if (!$email->send()) {
        // Jika gagal, log errornya untuk dibaca
        log_message('error', $email->printDebugger(['headers']));
        return false;
    }
    
    return true;
}


/**
 * Mengirim email notifikasi kepada Kaprodi TI dan PdSI.
 */
private function kirimEmailNotifikasiKaprodi($idProdi, $judul, $pesan, $link)
{
    $prodi = $this->prodiModel->find($idProdi);

    if (!$prodi || empty($prodi['email'])) {
        return false;
    }

    // Email hanya dikirim kepada Kaprodi TI dan PdSI.
    $inisialProdi = strtolower(trim($prodi['inisial'] ?? ''));

    if (!in_array($inisialProdi, ['ti', 'pdsi'], true)) {
        return false;
    }

    $isiEmail = '
        <h3>Notifikasi Thesis-NG</h3>
        <p>Program Studi: ' . esc($prodi['nama']) . '</p>
        <p>' . esc($pesan) . '</p>
        <p>
            <a href="' . esc($link) . '">
                Buka Sistem Thesis-NG
            </a>
        </p>
    ';

    return $this->sendEmail(
        null,
        $prodi['email'],
        '[Thesis-NG] ' . $judul,
        $isiEmail
    );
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


private function kirimEmailNotifikasiJadwalTA(
    $npm,
    $idDosen,
    $namaKegiatan,
    $tanggalWaktu,
    $ruangan,
    $status
) {
    $mahasiswa = $this->mahasiswaModel->where('npm', $npm)->first();
    $skripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

    if (!$mahasiswa) {
        log_message('error', 'Mahasiswa tidak ditemukan untuk email jadwal ' . $namaKegiatan);
        return false;
    }

    $tanggal = date('d-m-Y', strtotime($tanggalWaktu));
    $jam = date('H:i', strtotime($tanggalWaktu));
    $judul = $skripsi['judul'] ?? '-';

    $penerima = [];

    // Email mahasiswa
    if (!empty($mahasiswa['email'])) {
        $penerima[$mahasiswa['email']] = $mahasiswa['nama'];
    }

    // Email dosen yang terlibat
    foreach ((array) $idDosen as $id) {
        if (empty($id)) {
            continue;
        }

        $dosen = $this->dosenModel->find($id);

        if ($dosen && !empty($dosen['email'])) {
            $penerima[$dosen['email']] = $dosen['nama'];
        }
    }

    $semuaBerhasil = true;

    foreach ($penerima as $alamat => $nama) {
        $isiEmail = '
            <h3>' . esc($status) . ' ' . esc($namaKegiatan) . '</h3>
            <p>Yth. ' . esc($nama) . ',</p>
            <p>Berikut informasi ' . esc($status) . ' jadwal ' . esc($namaKegiatan) . ':</p>
            <p><strong>Nama Mahasiswa:</strong> ' . esc($mahasiswa['nama']) . '</p>
            <p><strong>NPM:</strong> ' . esc($npm) . '</p>
            <p><strong>Judul Skripsi:</strong> ' . esc($judul) . '</p>
            <p><strong>Tanggal:</strong> ' . esc($tanggal) . '</p>
            <p><strong>Jam:</strong> ' . esc($jam) . '</p>
            <p><strong>Ruangan:</strong> ' . esc($ruangan ?: '-') . '</p>
            <p>Silakan login ke sistem Thesis-NG untuk melihat informasi selengkapnya.</p>
        ';

        $berhasil = $this->sendEmail(
            null,
            $alamat,
            '[Thesis-NG] ' . $status . ' ' . $namaKegiatan,
            $isiEmail
        );

        if (!$berhasil) {
            $semuaBerhasil = false;
            log_message('error', 'Gagal mengirim email jadwal ' . $namaKegiatan . ' ke ' . $alamat);
        }
    }

    return $semuaBerhasil;
}

 
private function kirimEmailReviewer($idSempro)
{
    $db = \Config\Database::connect();

    $data = $db->table('seminar_proposal sp')
        ->select('
            sp.*,
            p.judul,
            m.nama as nama_mhs,
            m.npm,
            m.email as email_mhs,
            d1.nama as nama_penguji1,
            d1.email as email_penguji1,
            d2.nama as nama_penguji2,
            d2.email as email_penguji2
        ')
        ->join('proposal p', 'sp.id_proposal = p.id')
        ->join('mahasiswa m', 'p.npm = m.npm')
        ->join('dosen d1', 'sp.dosen_penguji1 = d1.id')
        ->join('dosen d2', 'sp.dosen_penguji2 = d2.id', 'left')
        ->where('sp.id', $idSempro)
        ->get()
        ->getRowArray();

    if (!$data) {
        log_message('error', 'Data Seminar Proposal tidak ditemukan: ' . $idSempro);
        return false;
    }

    $tanggal = date('d-m-Y', strtotime($data['tanggal']));
    $jam = date('H:i', strtotime($data['tanggal']));

    $penerima = [];

    if (!empty($data['email_mhs'])) {
        $penerima[$data['email_mhs']] = [
            'nama' => $data['nama_mhs'],
            'peran' => 'Mahasiswa'
        ];
    }

    if (!empty($data['email_penguji1'])) {
        $penerima[$data['email_penguji1']] = [
            'nama' => $data['nama_penguji1'],
            'peran' => 'Dosen Penguji 1'
        ];
    }

    if (!empty($data['email_penguji2'])) {
        $penerima[$data['email_penguji2']] = [
            'nama' => $data['nama_penguji2'],
            'peran' => 'Dosen Penguji 2'
        ];
    }

    foreach ($penerima as $alamatEmail => $orang) {
        $isiEmail = '
            <h3>Informasi Jadwal Seminar Proposal</h3>
            <p>Yth. ' . esc($orang['nama']) . '</p>
            <p>Anda menerima pemberitahuan jadwal Seminar Proposal.</p>
            <p><strong>Nama Mahasiswa:</strong> ' . esc($data['nama_mhs']) . '</p>
            <p><strong>NPM:</strong> ' . esc($data['npm']) . '</p>
            <p><strong>Judul Proposal:</strong> ' . esc($data['judul']) . '</p>
            <p><strong>Tanggal:</strong> ' . esc($tanggal) . '</p>
            <p><strong>Jam:</strong> ' . esc($jam) . '</p>
            <p>Silakan login ke sistem Thesis-NG untuk melihat informasi selengkapnya.</p>
        ';

        $berhasil = $this->sendEmail(
            null,
            $alamatEmail,
            '[Thesis-NG] Jadwal Seminar Proposal',
            $isiEmail
        );

        if (!$berhasil) {
            log_message('error', 'Email Seminar Proposal gagal dikirim ke: ' . $alamatEmail);
        }
    }

    return true;
}


private function sendEmailSidang($to, $title, $message)
{
    $email = \Config\Services::email();
    $email->clear(true); 

    $email->setTo($to);
    $email->setSubject($title);
    $email->setMessage($message);

    return $email->send();
}

public function mataKuliah()
{
    

    // Mengikuti pola yang digunakan fitur Kaprodi lainnya di project ini.
    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
    return redirect()->back()->with('message', [
        'icon'  => 'error',
        'title' => 'Gagal',
        'text'  => 'Program studi akun Kaprodi tidak ditemukan.',
    ]);
}

    $model = new MataKuliahModel();

    return view('kaprodi/mata_kuliah', [
        'title' => 'Kelola Mata Kuliah',
        'mataKuliah' => $model->getMataKuliahByProdi((int) $idProdi),
        'kurikulumList' => $model->getKurikulumByProdi((int) $idProdi),
    ]);
}



public function simpanMataKuliah()
{
    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return redirect()->back()->withInput()->with('message', [
            'icon' => 'error',
            'title' => 'Gagal',
            'text' => 'Program studi akun Kaprodi tidak ditemukan.',
        ]);
    }

    // Ambil data dari form
    $kode = strtoupper(trim((string) $this->request->getPost('kode_matkul')));
    $nama = trim((string) $this->request->getPost('nama_matkul'));
    $sks = (int) $this->request->getPost('sks');
    $kategori = $this->request->getPost('kategori');
    $semester = (int) $this->request->getPost('semester_kurikulum');

    // Ambil nama kurikulum dan tahun berlaku dari dua input terpisah
    $namaKurikulum = trim((string) $this->request->getPost('nama_kurikulum'));
    $tahunBerlaku = (int) $this->request->getPost('tahun_berlaku');

    // Validasi data
    $fieldErrors = [];

    if ($kode === '') {
        $fieldErrors['kode_matkul'] = 'Kode mata kuliah harus diisi.';
    }

    if ($nama === '') {
        $fieldErrors['nama_matkul'] = 'Nama mata kuliah harus diisi.';
    }

    if ($sks < 1 || $sks > 20) {
        $fieldErrors['sks'] = 'Jumlah SKS harus antara 1 sampai 20.';
    }

    if ($fieldErrors) {
        return redirect()->back()->withInput()
            ->with('field_errors', $fieldErrors)
            ->with('form_type', 'add');
    }

    $db = \Config\Database::connect();

    // Periksa kode mata kuliah
    $existingCode = $db->table('mata_kuliah')
        ->where('kode_matkul', $kode)
        ->get()
        ->getRowArray();

    if ($existingCode) {
        return redirect()->back()->withInput()
            ->with('field_errors', [
                'kode_matkul' => 'Kode mata kuliah sudah ada.'
            ])
            ->with('form_type', 'add');
    }

    // Periksa nama mata kuliah
    $existingName = $db->table('mata_kuliah')
        ->where('id_prodi', $idProdi)
        ->where('nama_matkul', $nama)
        ->get()
        ->getRowArray();

    if ($existingName) {
        return redirect()->back()->withInput()
            ->with('field_errors', [
                'nama_matkul' => 'Nama mata kuliah sudah ada.'
            ])
            ->with('form_type', 'add');
    }

    // Validasi kurikulum
    if (
        $namaKurikulum === '' ||
        $tahunBerlaku < 1900 ||
        $tahunBerlaku > 2099 ||
        !in_array($kategori, ['Wajib', 'Pilihan'], true) ||
        $semester < 1 ||
        $semester > 8
    ) {
        return redirect()->back()->withInput()->with('message', [
            'icon' => 'warning',
            'title' => 'Data belum valid',
            'text' => 'Periksa kurikulum, tahun, kategori, dan semester. Contoh: Kurikulum Merdeka 2024.',
        ]);
    }

    $db->transBegin();

    try {
        // Cari kurikulum berdasarkan nama, tahun, dan prodi
        $kurikulum = $db->table('kurikulum')
            ->where('nama_kurikulum', $namaKurikulum)
            ->where('tahun_berlaku', $tahunBerlaku)
            ->where('id_prodi', $idProdi)
            ->get()
            ->getRowArray();

        // Buat kurikulum jika belum tersedia
        if (!$kurikulum) {
            $db->table('kurikulum')->insert([
                'nama_kurikulum' => $namaKurikulum,
                'tahun_berlaku' => $tahunBerlaku,
                'id_prodi' => $idProdi,
            ]);

            $idKurikulum = $db->insertID();
        } else {
            $idKurikulum = $kurikulum['id_kurikulum'];
        }

        if (!$idKurikulum) {
            throw new \RuntimeException('ID kurikulum gagal diperoleh.');
        }

        // Simpan data mata kuliah
        $db->table('mata_kuliah')->insert([
            'kode_matkul' => $kode,
            'nama_matkul' => $nama,
            'id_prodi' => $idProdi,
            'sks' => $sks,
        ]);

        // Simpan relasi mata kuliah dengan kurikulum
        $db->table('detail_kurikulum')->insert([
            'id_kurikulum' => $idKurikulum,
            'kode_matkul' => $kode,
            'kategori' => $kategori,
            'semester_kurikulum' => $semester,
        ]);

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Penyimpanan database gagal.');
        }

        $db->transCommit();

    } catch (\Throwable $e) {
        $db->transRollback();

        log_message('error', 'Simpan mata kuliah gagal: ' . $e->getMessage());

        if (
            (string) $e->getCode() === '1062' ||
            strpos($e->getMessage(), 'Duplicate entry') !== false
        ) {
            return redirect()->back()->withInput()
                ->with('field_errors', [
                    'kode_matkul' => 'Kode mata kuliah sudah ada.'
                ])
                ->with('form_type', 'add');
        }

        return redirect()->back()->withInput()->with('message', [
            'icon' => 'error',
            'title' => 'Gagal menambahkan mata kuliah',
            'text' => 'Data mata kuliah gagal disimpan. Silakan coba kembali.',
        ]);
    }

    return redirect()->to(base_url('Kaprodi/mataKuliah'))->with('message', [
        'icon' => 'success',
        'title' => 'Berhasil menambahkan mata kuliah',
        'text' => 'Data mata kuliah berhasil ditambahkan.',
    ]);
}


/**
 * API GET: Mengambil daftar mata kuliah berdasarkan prodi Kaprodi.
 * URL: GET /api/kaprodi/mata-kuliah
 */
public function apiMataKuliah()
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    $model = new \App\Models\MataKuliahModel();
    $data = $model->getMataKuliahByProdi((int) $idProdi);

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Daftar mata kuliah berhasil diambil.',
        'data' => $data,
    ]);
}
public function bidang()
{
    $userSession = session()->get('user_session');

    $prodi = $this->prodiModel->find(
        $userSession['id'] ?? null
    );

    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return redirect()->back()->with('message', [
            'icon'  => 'error',
            'title' => 'Gagal',
            'text'  => 'Program studi akun Kaprodi tidak ditemukan.',
        ]);
    }

    return view('kaprodi/bidang', [
        'title' => 'Kelola Bidang',
    ]);
}
/**
 * API GET: Mengambil daftar bidang berdasarkan prodi Kaprodi.
 * URL: GET /api/kaprodi/bidang
 */
public function apiBidang()
{
    // Memastikan pengguna sudah login sebagai Kaprodi
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    // Mengambil data prodi dari session
    $userSession = session()->get('user_session');

    $prodi = $this->prodiModel->find(
        $userSession['id'] ?? null
    );

    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    // Mengambil data bidang dari database
    $data = $this->bidangModel
        ->where('id_prodi', $idProdi)
        ->orderBy('nama', 'ASC')
        ->findAll();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Daftar bidang berhasil diambil.',
        'data' => $data,
    ]);
}

/**
 * API POST: Menambahkan bidang skripsi.
 * URL: POST /api/kaprodi/bidang
 */
public function apiSimpanBidang()
{
    // Memastikan pengguna login sebagai Kaprodi
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    // Mengambil prodi berdasarkan akun yang login
    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    // Mengambil data dari form
    $nama = trim((string) $this->request->getPost('nama'));
    $inisial = strtoupper(trim((string) $this->request->getPost('inisial')));

    // Validasi input
    if ($nama === '' || $inisial === '') {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Nama bidang dan inisial wajib diisi.',
            ]);
    }

    // Menyimpan data bidang
    try {
        $this->bidangModel->insert([
            'nama' => $nama,
            'inisial' => $inisial,
            'id_prodi' => $idProdi,
        ]);

        $idBaru = $this->bidangModel->getInsertID();
        $dataBaru = $this->bidangModel->find($idBaru);

        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'status' => 'success',
                'message' => 'Bidang berhasil ditambahkan.',
                'data' => $dataBaru,
            ]);

    } catch (\Throwable $e) {
        log_message('error', 'Gagal menyimpan bidang: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Bidang gagal ditambahkan. Silakan coba kembali.',
            ]);
    }
}


/**
 * API PUT: Memperbarui data bidang.
 * URL: PUT /api/kaprodi/bidang/{id}
 */
public function apiUpdateBidang($id)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    // Memastikan bidang milik prodi yang sedang login
    $bidang = $this->bidangModel
        ->where('id_prodi', $idProdi)
        ->find($id);

    if (!$bidang) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data bidang tidak ditemukan.',
            ]);
    }

    // Mengambil input dari request PUT
    $input = $this->request->getRawInput();

    $nama = trim((string) ($input['nama'] ?? ''));
    $inisial = strtoupper(trim((string) ($input['inisial'] ?? '')));

    if ($nama === '' || $inisial === '') {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Nama bidang dan inisial wajib diisi.',
            ]);
    }

    try {
        $this->bidangModel->update($id, [
            'nama' => $nama,
            'inisial' => $inisial,
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data bidang berhasil diperbarui.',
            'data' => $this->bidangModel->find($id),
        ]);

    } catch (\Throwable $e) {
        log_message('error', 'Update bidang gagal: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data bidang gagal diperbarui.',
            ]);
    }
}


/**
 * API DELETE: Menghapus data bidang.
 * URL: DELETE /api/kaprodi/bidang/{id}
 */
public function apiHapusBidang($id)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    // Memastikan bidang milik prodi yang sedang login
    $bidang = $this->bidangModel
        ->where('id_prodi', $idProdi)
        ->find($id);

    if (!$bidang) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data bidang tidak ditemukan.',
            ]);
    }

    try {
        $this->bidangModel->delete($id);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data bidang berhasil dihapus.',
        ]);

    } catch (\Throwable $e) {
        log_message('error', 'Hapus bidang gagal: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data bidang gagal dihapus. Data mungkin masih digunakan.',
            ]);
    }
}


/**
 * HALAMAN KELOLA JENIS TUGAS AKHIR
 */
public function jenisTugasAkhir()
{
    if (!$this->authenticate(['kaprodi'])) {
        return redirect()->to(base_url('login'));
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);

    if (!$prodi) {
        return redirect()->back()->with(
            'message',
            [
                'icon' => 'error',
                'title' => 'Gagal',
                'text' => 'Program studi akun Kaprodi tidak ditemukan.'
            ]
        );
    }

    return view('kaprodi/jenis_tugas_akhir', [
        'title' => 'Kelola Jenis Tugas Akhir'
    ]);
}


/**
 * API GET: Mengambil jenis tugas akhir berdasarkan prodi.
 */
public function apiJenisTugasAkhir()
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.'
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi tidak ditemukan.'
            ]);
    }

    $data = $this->jenisTugasAkhirModel
        ->where('id_prodi', $idProdi)
        ->orderBy('nama_jenis_tugas_akhir', 'ASC')
        ->findAll();

    // Status jenis tugas akhir terpisah dari status rubrik.
    $db = \Config\Database::connect();
    foreach ($data as &$jenis) {
        $jenis['status'] = $jenis['status'] ?? 'aktif';
        $rubrik = $db->table('rubrik_penilaian')
            ->where('id_jenis_tugas_akhir', $jenis['id_jenis_tugas_akhir'])
            ->get()->getRowArray();
        $versi = null;
        if ($rubrik) {
            $versi = $db->table('rubrik_versi')
                ->where('id_rubrik', $rubrik['id_rubrik'])
                ->orderBy('nomor_versi', 'DESC')
                ->get()->getRowArray();
        }
        $jenis['status_rubrik'] = $versi['status'] ?? 'belum dibuat';
    }
    unset($jenis);

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Data jenis tugas akhir berhasil diambil.',
        'data' => $data
    ]);
}


/**
 * API POST: Menambahkan jenis tugas akhir.
 */
public function apiSimpanJenisTugasAkhir()
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.'
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi tidak ditemukan.'
            ]);
    }

    $nama = trim((string) $this->request->getPost(
        'nama_jenis_tugas_akhir'
    ));

    // Validasi nama jenis tugas akhir
    $validation = \Config\Services::validation();

    $validation->setRules([
        'nama_jenis_tugas_akhir' => [
            'rules' => 'required|max_length[100]',
            'errors' => [
                'required' => 'Nama jenis tugas akhir wajib diisi.',
                'max_length' => 'Nama jenis tugas akhir maksimal 100 karakter.'
            ]
        ]
    ]);

    if (!$validation->run([
        'nama_jenis_tugas_akhir' => $nama
    ])) {
        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status' => 'error',
                'message' => $validation->getError(
                    'nama_jenis_tugas_akhir'
                )
            ]);
    }
    
    // Memeriksa nama duplikat dalam prodi yang sama
    $duplikat = $this->jenisTugasAkhirModel
        ->where('id_prodi', $idProdi)
        ->where('nama_jenis_tugas_akhir', $nama)
        ->first();

    if ($duplikat) {
        return $this->response
            ->setStatusCode(409)
            ->setJSON([
                'status' => 'error',
                'message' => 'Nama jenis tugas akhir sudah tersedia.'
            ]);
    }

    try {
        $this->jenisTugasAkhirModel->insert([
            'nama_jenis_tugas_akhir' => $nama,
            'id_prodi' => $idProdi
        ]);

        $idBaru = $this->jenisTugasAkhirModel->getInsertID();

        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'status' => 'success',
                'message' => 'Jenis tugas akhir berhasil ditambahkan.',
                'data' => $this->jenisTugasAkhirModel->find($idBaru)
            ]);

    } catch (\Throwable $e) {
        log_message(
            'error',
            'Gagal menyimpan jenis tugas akhir: ' . $e->getMessage()
        );

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Jenis tugas akhir gagal ditambahkan.'
            ]);
    }
}


/**
 * API PUT: Mengubah jenis tugas akhir.
 * URL: PUT /api/kaprodi/jenis-tugas-akhir/{id}
 */
public function apiUpdateJenisTugasAkhir($id)
{
    // Autentikasi Kaprodi
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.'
            ]);
    }

    // Mengambil program studi Kaprodi yang login
    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi tidak ditemukan.'
            ]);
    }

    // Memastikan ID valid
    if (!is_numeric($id) || (int) $id < 1) {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'ID jenis tugas akhir tidak valid.'
            ]);
    }

    // Memastikan data dimiliki prodi Kaprodi
    $jenisTugasAkhir = $this->jenisTugasAkhirModel
        ->where('id_jenis_tugas_akhir', $id)
        ->where('id_prodi', $idProdi)
        ->first();

    if (!$jenisTugasAkhir) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Jenis tugas akhir tidak ditemukan.'
            ]);
    }

    // Mengambil data JSON
    $data = $this->request->getJSON(true) ?? [];
    $nama = trim((string) ($data['nama_jenis_tugas_akhir'] ?? ''));

    // Validasi nama
    $validation = \Config\Services::validation();

    $validation->setRules([
        'nama_jenis_tugas_akhir' => [
            'rules' => 'required|max_length[100]',
            'errors' => [
                'required' => 'Nama jenis tugas akhir wajib diisi.',
                'max_length' => 'Nama jenis tugas akhir maksimal 100 karakter.'
            ]
        ]
    ]);

    if (!$validation->run([
        'nama_jenis_tugas_akhir' => $nama
    ])) {
        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status' => 'error',
                'message' => $validation->getError(
                    'nama_jenis_tugas_akhir'
                )
            ]);
    }

    // Memeriksa nama duplikat dalam prodi yang sama
    $duplikat = $this->jenisTugasAkhirModel
        ->where('id_prodi', $idProdi)
        ->where('nama_jenis_tugas_akhir', $nama)
        ->where('id_jenis_tugas_akhir !=', $id)
        ->first();

    if ($duplikat) {
        return $this->response
            ->setStatusCode(409)
            ->setJSON([
                'status' => 'error',
                'message' => 'Nama jenis tugas akhir sudah digunakan.'
            ]);
    }

    // Memperbarui data
    try {
        $this->jenisTugasAkhirModel->update($id, [
            'nama_jenis_tugas_akhir' => $nama
        ]);

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'status' => 'success',
                'message' => 'Jenis tugas akhir berhasil diperbarui.',
                'data' => $this->jenisTugasAkhirModel->find($id)
            ]);

    } catch (\Throwable $e) {
        log_message('error', 'Gagal mengubah jenis tugas akhir: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Jenis tugas akhir gagal diperbarui.'
            ]);
    }
}


/**
 * API PUT: Mengaktifkan atau menonaktifkan jenis tugas akhir.
 * Status rubrik tidak ikut diubah.
 */
public function apiUbahStatusJenisTugasAkhir($id)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response->setStatusCode(401)->setJSON([
            'status' => 'error', 'message' => 'Silakan login sebagai Kaprodi.'
        ]);
    }

    if (!is_numeric($id) || (int) $id < 1) {
        return $this->response->setStatusCode(400)->setJSON([
            'status' => 'error', 'message' => 'ID jenis tugas akhir tidak valid.'
        ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;
    if (!$idProdi) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error', 'message' => 'Program studi tidak ditemukan.'
        ]);
    }

    $jenis = $this->jenisTugasAkhirModel
        ->where('id_jenis_tugas_akhir', (int) $id)
        ->where('id_prodi', $idProdi)
        ->first();
    if (!$jenis) {
        return $this->response->setStatusCode(404)->setJSON([
            'status' => 'error', 'message' => 'Jenis tugas akhir tidak ditemukan.'
        ]);
    }

    $payload = $this->request->getJSON(true) ?? [];
    $status = strtolower(trim((string) ($payload['status'] ?? '')));
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        return $this->response->setStatusCode(422)->setJSON([
            'status' => 'error', 'message' => 'Status harus Aktif atau Nonaktif.'
        ]);
    }

    try {
        // Update langsung agar tidak bergantung pada allowedFields model.
        \Config\Database::connect()->table('jenis_tugas_akhir')
            ->where('id_jenis_tugas_akhir', (int) $id)
            ->where('id_prodi', $idProdi)
            ->update(['status' => $status]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Jenis tugas akhir berhasil ' . ($status === 'aktif' ? 'diaktifkan.' : 'dinonaktifkan.') . ' Status rubrik tetap terpisah.',
            'data' => ['id_jenis_tugas_akhir' => (int) $id, 'status' => $status]
        ]);
    } catch (\Throwable $e) {
        log_message('error', 'Gagal mengubah status jenis tugas akhir: ' . $e->getMessage());
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error', 'message' => 'Status jenis tugas akhir gagal diperbarui.'
        ]);
    }
}


/**
 * API DELETE: Menghapus jenis tugas akhir.
 * URL: DELETE /api/kaprodi/jenis-tugas-akhir/{id}
 */
public function apiHapusJenisTugasAkhir($id)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response->setStatusCode(401)->setJSON([
            'status' => 'error', 'message' => 'Silakan login sebagai Kaprodi.'
        ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;
    if (!$idProdi || !is_numeric($id) || (int) $id < 1) {
        return $this->response->setStatusCode(400)->setJSON([
            'status' => 'error', 'message' => 'Data atau akses tidak valid.'
        ]);
    }

    $id = (int) $id;
    $jenis = $this->jenisTugasAkhirModel
        ->where('id_jenis_tugas_akhir', $id)
        ->where('id_prodi', $idProdi)
        ->first();
    if (!$jenis) {
        return $this->response->setStatusCode(404)->setJSON([
            'status' => 'error', 'message' => 'Jenis tugas akhir tidak ditemukan.'
        ]);
    }

    $db = \Config\Database::connect();

    // Jangan menghapus jenis TA yang sudah dipakai mahasiswa.
    $jumlahMahasiswa = $db->table('mahasiswa')
        ->where('id_jenis_tugas_akhir', $id)->countAllResults();
    if ($jumlahMahasiswa > 0) {
        return $this->response->setStatusCode(409)->setJSON([
            'status' => 'error',
            'message' => 'Jenis tugas akhir tidak dapat dihapus karena sudah digunakan mahasiswa. Nonaktifkan saja agar riwayat tetap aman.',
            'data' => ['jumlah_mahasiswa' => $jumlahMahasiswa]
        ]);
    }

    $rubrik = $db->table('rubrik_penilaian')
        ->where('id_jenis_tugas_akhir', $id)->get()->getResultArray();
    $idRubrik = array_map('intval', array_column($rubrik, 'id_rubrik'));
    $idVersi = [];

    if (!empty($idRubrik)) {
        $versi = $db->table('rubrik_versi')->whereIn('id_rubrik', $idRubrik)->get()->getResultArray();
        $idVersi = array_map('intval', array_column($versi, 'id_versi'));

        // Jika tabel penilaian/riwayat benar-benar menyimpan referensi rubrik,
        // hentikan penghapusan agar data historis tidak ikut hilang.
        $tabelInternal = ['rubrik_penilaian','rubrik_versi','rubrik_tingkat','rubrik_kelompok','rubrik_kriteria','rubrik_deskripsi_tingkat','rubrik_konversi_nilai'];
        $kolomReferensi = $db->query("SELECT TABLE_NAME, COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME IN ('id_rubrik','id_versi')")->getResultArray();
        foreach ($kolomReferensi as $ref) {
            $namaTabel = $ref['TABLE_NAME'];
            if (in_array($namaTabel, $tabelInternal, true)) continue;
            $cek = $db->table($namaTabel);
            if ($ref['COLUMN_NAME'] === 'id_rubrik') {
                $cek->whereIn('id_rubrik', $idRubrik);
            } elseif (!empty($idVersi)) {
                $cek->whereIn('id_versi', $idVersi);
            } else {
                continue;
            }
            if ($cek->countAllResults() > 0) {
                return $this->response->setStatusCode(409)->setJSON([
                    'status' => 'error',
                    'message' => 'Jenis tugas akhir tidak dapat dihapus karena rubriknya sudah memiliki riwayat penilaian. Nonaktifkan jenis tugas akhir/rubrik agar riwayat tetap tersimpan.'
                ]);
            }
        }
    }

    $db->transBegin();
    try {
        // Hapus seluruh komponen rubrik percobaan secara berurutan.
        if (!empty($idVersi)) {
            $kelompok = $db->table('rubrik_kelompok')->whereIn('id_versi', $idVersi)->get()->getResultArray();
            $idKelompok = array_map('intval', array_column($kelompok, 'id_kelompok'));
            if (!empty($idKelompok)) {
                $kriteria = $db->table('rubrik_kriteria')->whereIn('id_kelompok', $idKelompok)->get()->getResultArray();
                $idKriteria = array_map('intval', array_column($kriteria, 'id_kriteria'));
                if (!empty($idKriteria)) {
                    $db->table('rubrik_deskripsi_tingkat')->whereIn('id_kriteria', $idKriteria)->delete();
                    $db->table('rubrik_kriteria')->whereIn('id_kriteria', $idKriteria)->delete();
                }
                $db->table('rubrik_kelompok')->whereIn('id_kelompok', $idKelompok)->delete();
            }
            $db->table('rubrik_konversi_nilai')->whereIn('id_versi', $idVersi)->delete();
            $db->table('rubrik_tingkat')->whereIn('id_versi', $idVersi)->delete();
            $db->table('rubrik_versi')->whereIn('id_versi', $idVersi)->delete();
        }
        if (!empty($idRubrik)) {
            $db->table('rubrik_penilaian')->whereIn('id_rubrik', $idRubrik)->delete();
        }
        $this->jenisTugasAkhirModel->delete($id);

        if ($db->transStatus() === false) throw new \RuntimeException('Transaksi database gagal.');
        $db->transCommit();
        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Jenis tugas akhir beserta rubrik percobaannya berhasil dihapus.'
        ]);
    } catch (\Throwable $e) {
        $db->transRollback();
        log_message('error', 'Gagal menghapus jenis tugas akhir beserta rubrik: ' . $e->getMessage());
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Penghapusan dibatalkan karena masih ada relasi database atau terjadi kesalahan. Data tidak dihapus sebagian.'
        ]);
    }
}



public function rubrik()
{
    if (!$this->authenticate(['kaprodi'])) {
        return redirect()->to(base_url('login'));
    }

    $session = session()->get('user_session');
    $prodi = $this->prodiModel->find($session['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return redirect()->back()->with('message', [
            'icon' => 'error',
            'title' => 'Gagal',
            'text' => 'Program studi tidak ditemukan.'
        ]);
    }

    $db = \Config\Database::connect();

    $jenis = $db->table('jenis_tugas_akhir')
        ->where('id_prodi', $idProdi)
        ->orderBy('id_jenis_tugas_akhir', 'ASC')
        ->get()->getResultArray();

    $rubrikData = [];

    foreach ($jenis as $j) {
        $rubrik = $db->table('rubrik_penilaian')
            ->where(
                'id_jenis_tugas_akhir',
                $j['id_jenis_tugas_akhir']
            )
            ->get()->getRowArray();

        $data = [
            'id_jenis_tugas_akhir' => (int) $j['id_jenis_tugas_akhir'],
            'id_rubrik' => $rubrik['id_rubrik'] ?? null,
            'nama_jenis_tugas_akhir' => $j['nama_jenis_tugas_akhir'],
            'versi' => [],
            'versi_aktif' => null,
            'kelompok' => [],
            'tingkat' => [],
            'konversi' => []
        ];

        if ($rubrik) {
            $versi = $db->table('rubrik_versi')
                ->where('id_rubrik', $rubrik['id_rubrik'])
                ->orderBy('nomor_versi', 'DESC')
                ->get()->getResultArray();

            // Prioritaskan draft terbaru.
            $versiAktif = null;

            foreach ($versi as $v) {
                if (strtolower($v['status']) === 'draft') {
                    $versiAktif = $v;
                    break;
                }
            }

            // Jika tidak ada draft, gunakan versi aktif.
            if (!$versiAktif) {
                foreach ($versi as $v) {
                    if (strtolower($v['status']) === 'aktif') {
                        $versiAktif = $v;
                        break;
                    }
                }
            }

            // Jika rubrik dinonaktifkan, Kaprodi tetap dapat mengelola
            // versi arsip terbaru dari halaman yang sama.
            if (!$versiAktif) {
                foreach ($versi as $v) {
                    if (strtolower($v['status']) === 'arsip') {
                        $versiAktif = $v;
                        break;
                    }
                }
            }

            $data['versi'] = $versi;
            $data['versi_aktif'] = $versiAktif;

            
if ($versiAktif) {
    $idVersi = $versiAktif['id_versi'];

    // Ambil tingkat capaian yang sudah tersedia.
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()->getResultArray();

    // Jika belum ada, buat empat tingkat capaian.
    if (count($tingkat) === 0) {
        $namaTingkat = [
            'Sangat Memuaskan',
            'Memuaskan',
            'Kurang Memuaskan',
            'Tidak Memuaskan'
        ];

        foreach ($namaTingkat as $i => $nama) {
            $db->table('rubrik_tingkat')->insert([
                'id_versi' => $idVersi,
                'nama_tingkat' => $nama,
                'skor_min' => null,
                'skor_max' => null,
                'nilai_huruf' => null,
                'urutan' => $i + 1
            ]);
        }

        // Ambil ulang data setelah dibuat.
        $tingkat = $db->table('rubrik_tingkat')
            ->where('id_versi', $idVersi)
            ->orderBy('urutan', 'ASC')
            ->get()->getResultArray();
    }

    $data['tingkat'] = $tingkat;


                $data['konversi'] = $db->table('rubrik_konversi_nilai')
                    ->where('id_versi', $idVersi)
                    ->orderBy('urutan', 'ASC')
                    ->get()->getResultArray();

                $kelompok = $db->table('rubrik_kelompok')
                    ->where('id_versi', $idVersi)
                    ->orderBy('urutan', 'ASC')
                    ->get()->getResultArray();

                foreach ($kelompok as &$k) {
                    $k['peran_penilai'] = array_column(
                        $db->table('rubrik_kelompok_peran')
                            ->select('peran_penilai')
                            ->where('id_kelompok', $k['id_kelompok'])
                            ->get()->getResultArray(),
                        'peran_penilai'
                    );

                    $kriteria = $db->table('rubrik_kriteria')
                        ->where('id_kelompok', $k['id_kelompok'])
                        ->orderBy('urutan', 'ASC')
                        ->get()->getResultArray();

                    foreach ($kriteria as &$kr) {
                        $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                            ->where('id_kriteria', $kr['id_kriteria'])
                            ->get()->getResultArray();

                        $kr['deskripsi_tingkat'] = [];

                        foreach ($deskripsi as $d) {
                            $kr['deskripsi_tingkat'][$d['id_tingkat']] =
                                $d['deskripsi'];
                        }
                    }

                    unset($kr);
                    $k['kriteria'] = $kriteria;
                }

                unset($k);

                $data['kelompok'] = $kelompok;
            }
        }

        $rubrikData[$j['id_jenis_tugas_akhir']] = $data;
    }

    return view('kaprodi/rubrik', [
        'title' => 'Rubrik Penilaian',
        'prodi' => $prodi,
        'rubrikData' => $rubrikData
    ]);
}




/**
 * Mengambil ID prodi dari akun Kaprodi yang sedang login.
 */
private function getProdiRubrik()
{
    if (!$this->authenticate(['kaprodi'])) {
        return null;
    }

    // Ikuti pola autentikasi dan pemetaan prodi yang digunakan
    // pada method Kaprodi lainnya di project ini.
    $session = session()->get('user_session');
    $idAkun = $session['id'] ?? null;

    if (empty($idAkun)) {
        return null;
    }

    $prodi = $this->prodiModel->find($idAkun);

    return !empty($prodi['id']) ? (int) $prodi['id'] : null;
}

/**
 * Memastikan versi rubrik milik prodi Kaprodi.
 */
private function cekVersiRubrik($idVersi, $idProdi)
{
    $db = \Config\Database::connect();

    return $db->table('rubrik_versi v')
        ->join('rubrik_penilaian r', 'r.id_rubrik = v.id_rubrik')
        ->join(
            'jenis_tugas_akhir j',
            'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir'
        )
        ->where('v.id_versi', $idVersi)
        ->where('j.id_prodi', $idProdi)
        ->get()->getRowArray();
}



/**
 * Memastikan versi rubrik milik prodi yang sedang login dan dapat dikelola.
 * Status Draft dan Nonaktif (arsip) boleh tambah, edit, dan hapus.
 * Status Aktif dikunci agar rubrik yang sedang digunakan tidak berubah.
 */
private function cekVersiBisaKelolaRubrik($idVersi, $idProdi)
{
    $db = \Config\Database::connect();

    return $db->table('rubrik_versi v')
        ->join('rubrik_penilaian r', 'r.id_rubrik = v.id_rubrik')
        ->join('jenis_tugas_akhir j', 'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir')
        ->where('v.id_versi', $idVersi)
        ->where('j.id_prodi', $idProdi)
        ->whereIn('v.status', ['draft', 'arsip'])
        ->get()->getRowArray();
}

private function cekVersiDraftRubrik($idVersi, $idProdi)
{
    $db = \Config\Database::connect();

    return $db->table('rubrik_versi v')
        ->join('rubrik_penilaian r', 'r.id_rubrik = v.id_rubrik')
        ->join(
            'jenis_tugas_akhir j',
            'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir'
        )
        ->where('v.id_versi', $idVersi)
        ->where('j.id_prodi', $idProdi)
        ->where('v.status', 'draft')
        ->get()
        ->getRowArray();
}




/**
 * MEMBUAT RUBRIK PERTAMA KALI
 */

/**
 * MEMBUAT RUBRIK PERTAMA KALI
 * Menyimpan rubrik, versi draft, empat tingkat capaian,
 * dan seluruh kelompok penilaian.
 */
public function apiBuatRubrikAwal()
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    if (!$idProdi) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error',
            'message' => 'Akses ditolak.'
        ]);
    }

    $idJenis = (int) $this->request->getPost('id_jenis_tugas_akhir');
    $namaRubrik = trim((string) $this->request->getPost('nama_rubrik'));
    $deskripsi = trim((string) $this->request->getPost('deskripsi'));
    $kelompok = $this->request->getPost('kelompok');

    // Validasi informasi rubrik
    if ($idJenis <= 0 || $namaRubrik === '') {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Jenis tugas akhir dan nama rubrik wajib diisi.'
        ]);
    }

    if (mb_strlen($namaRubrik) > 100 || mb_strlen($deskripsi) > 250) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Nama atau deskripsi rubrik melebihi batas karakter.'
        ]);
    }

    // Pastikan jenis tugas akhir milik prodi yang sedang login
    $jenis = $db->table('jenis_tugas_akhir')
        ->where('id_jenis_tugas_akhir', $idJenis)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$jenis) {
        return $this->response->setStatusCode(404)->setJSON([
            'status' => 'error',
            'message' => 'Jenis tugas akhir tidak ditemukan.'
        ]);
    }

    if (($jenis['status'] ?? 'aktif') !== 'aktif') {
        return $this->response->setStatusCode(409)->setJSON([
            'status' => 'error',
            'message' => 'Jenis tugas akhir sedang Nonaktif. Aktifkan jenis tugas akhir terlebih dahulu untuk membuat rubrik.'
        ]);
    }

    // Cegah rubrik ganda untuk jenis tugas akhir yang sama
    $sudahAda = $db->table('rubrik_penilaian')
        ->where('id_jenis_tugas_akhir', $idJenis)
        ->countAllResults();

    if ($sudahAda > 0) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Rubrik untuk jenis tugas akhir ini sudah tersedia.'
        ]);
    }

    // Validasi kelompok penilaian
    if (!is_array($kelompok) || count($kelompok) === 0) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Tambahkan minimal satu kelompok penilaian.'
        ]);
    }

    $totalBobot = 0;
    $kelompokValid = [];

    foreach ($kelompok as $item) {
        $namaKelompok = trim((string) ($item['nama_kelompok'] ?? ''));
        $bobotInput = $item['bobot'] ?? null;

        if (
            $namaKelompok === '' ||
            mb_strlen($namaKelompok) > 150 ||
            !is_numeric($bobotInput) ||
            (float) $bobotInput < 0 ||
            (float) $bobotInput > 100
        ) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Nama atau bobot kelompok penilaian tidak valid.'
            ]);
        }

        $bobot = (float) $bobotInput;
        $totalBobot += $bobot;

        $kelompokValid[] = [
            'nama_kelompok' => $namaKelompok,
            'bobot' => $bobot
        ];
    }

    if (abs($totalBobot - 100) > 0.0001) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Total bobot kelompok harus tepat 100%. Total saat ini: '
                . number_format($totalBobot, 2, ',', '.') . '%.'
        ]);
    }

    try {
        $db->transBegin();

        // 1. Simpan data rubrik
        $db->table('rubrik_penilaian')->insert([
            'id_jenis_tugas_akhir' => $idJenis,
            'nama_rubrik' => $namaRubrik,
            'deskripsi' => $deskripsi !== '' ? $deskripsi : null
        ]);

        $idRubrik = $db->insertID();

        if (!$idRubrik) {
            throw new \RuntimeException('Gagal membuat data rubrik.');
        }

        // 2. Buat versi pertama dengan status draft
        $db->table('rubrik_versi')->insert([
            'id_rubrik' => $idRubrik,
            'nomor_versi' => 1,
            'nama_versi' => 'Versi 1',
            'status' => 'draft'
        ]);

        $idVersi = $db->insertID();

        if (!$idVersi) {
            throw new \RuntimeException('Gagal membuat versi rubrik.');
        }

        // 3. Buat empat tingkat capaian
        $namaTingkat = [
            'Sangat Memuaskan',
            'Memuaskan',
            'Kurang Memuaskan',
            'Tidak Memuaskan'
        ];

        foreach ($namaTingkat as $i => $nama) {
            $db->table('rubrik_tingkat')->insert([
                'id_versi' => $idVersi,
                'nama_tingkat' => $nama,
                'skor_min' => null,
                'skor_max' => null,
                'nilai_huruf' => null,
                'urutan' => $i + 1
            ]);
        }

        // 4. Simpan seluruh kelompok dan bobotnya
        foreach ($kelompokValid as $i => $item) {
            $db->table('rubrik_kelompok')->insert([
                'id_versi' => $idVersi,
                'nama_kelompok' => $item['nama_kelompok'],
                'bobot' => $item['bobot'],
                'urutan' => $i + 1
            ]);
        }

        // Periksa seluruh operasi database
        if ($db->transStatus() === false) {
            throw new \RuntimeException('Terjadi kesalahan saat menyimpan data rubrik.');
        }

        $db->transCommit();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Rubrik dan kelompok penilaian berhasil disimpan.',
            'id_rubrik' => $idRubrik,
            'id_versi' => $idVersi
        ]);

    } catch (\Throwable $e) {
        $db->transRollback();

        log_message(
            'error',
            'Gagal membuat rubrik awal: ' . $e->getMessage()
        );

        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Gagal menyimpan rubrik. Periksa log aplikasi.'
        ]);
    }
}


/**
 * FORM TAMBAH DAN EDIT KRITERIA RUBRIK
 */
public function formKriteriaRubrik($idKelompok = 0, $idKriteria = null)
{
    if (!$this->authenticate(['kaprodi'])) {
        return redirect()->to(base_url('login'));
    }

    $idProdi = $this->getProdiRubrik();

    if (!$idProdi) {
        return redirect()->to(base_url('Kaprodi/rubrik'));
    }

    $db = \Config\Database::connect();

    // Ambil kelompok penilaian
    if ($idKriteria) {
        $kriteria = $db->table('rubrik_kriteria')
            ->where('id_kriteria', $idKriteria)
            ->get()->getRowArray();

        if (!$kriteria) {
            return redirect()->to(base_url('Kaprodi/rubrik'));
        }

        $idKelompok = $kriteria['id_kelompok'];
    } else {
        $kriteria = null;
    }

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $idKelompok)
        ->get()->getRowArray();

    if (!$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)) {
        return redirect()->to(base_url('Kaprodi/rubrik'))->with('message', [
            'icon' => 'warning',
            'title' => 'Rubrik Tidak Dapat Dikelola',
            'text' => 'Kriteria hanya dapat dikelola saat rubrik berstatus Draft atau Nonaktif.'
        ]);
    }

    // Ambil tingkat capaian
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $kelompok['id_versi'])
        ->orderBy('urutan', 'ASC')
        ->get()->getResultArray();

    // Ambil deskripsi lama ketika edit
    $deskripsi = [];

    if ($kriteria) {
        $dataDeskripsi = $db->table('rubrik_deskripsi_tingkat')
            ->where('id_kriteria', $idKriteria)
            ->get()->getResultArray();

        foreach ($dataDeskripsi as $item) {
            $deskripsi[$item['id_tingkat']] = $item['deskripsi'];
        }
    }

    // Pilih form berdasarkan program studi Kaprodi yang sedang login.
    // ID 1 = Teknik Informatika, ID 2 = Perpustakaan dan Sains Informasi.
    if ((int) $idProdi === 1) {
        $viewFormKriteria = 'kaprodi/form_kriteria_rubrik_ti';
    } elseif ((int) $idProdi === 2) {
        $viewFormKriteria = 'kaprodi/form_kriteria_rubrik_pdsi';
    } else {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
            'Form kriteria rubrik untuk program studi ini belum tersedia.'
        );
    }

    return view($viewFormKriteria, [
        'title' => $kriteria
            ? 'Edit Kriteria Penilaian'
            : 'Tambah Kriteria Penilaian',

        'kelompok' => $kelompok,
        'tingkat' => $tingkat,
        'kriteria' => $kriteria,
        'deskripsi' => $deskripsi,
        'modeEdit' => !empty($kriteria)
    ]);
}

/**
 * TAMBAH KELOMPOK
 */

public function apiSimpanKelompokRubrik()
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    if (!$idProdi) {
        return $this->response->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Akses ditolak.'
            ]);
    }

    $idVersi = (int) $this->request->getPost('id_versi');
    $nama = trim((string) $this->request->getPost('nama_kelompok'));
    $bobotInput = $this->request->getPost('bobot');
    $peranPenilai = $this->request->getPost('peran_penilai');
    $daftarPeranValid = ['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2', 'Penguji', 'Klien', 'Pembimbing Agama'];
    if (!is_array($peranPenilai)) $peranPenilai = [];
    $peranPenilai = array_values(array_unique(array_intersect($daftarPeranValid, $peranPenilai)));

    // Tambah kelompok diperbolehkan ketika versi berstatus Draft atau Nonaktif (arsip).
    if (!$this->cekVersiBisaKelolaRubrik($idVersi, $idProdi)) {
        return $this->response->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    if (
        $nama === '' ||
        count($peranPenilai) === 0 ||
        !is_numeric($bobotInput) ||
        (float) $bobotInput <= 0 ||
        (float) $bobotInput > 100
    ) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Nama dan bobot kelompok tidak valid.'
        ]);
    }

    $bobot = (float) $bobotInput;

    $total = $db->table('rubrik_kelompok')
        ->selectSum('bobot')
        ->where('id_versi', $idVersi)
        ->get()
        ->getRowArray();

    if ((float) ($total['bobot'] ?? 0) + $bobot > 100) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Total bobot kelompok tidak boleh melebihi 100%.'
        ]);
    }

    $urutan = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->countAllResults() + 1;

    $db->transBegin();
    $ok = $db->table('rubrik_kelompok')->insert([
        'id_versi' => $idVersi,
        'nama_kelompok' => $nama,
        'bobot' => $bobot,
        'urutan' => $urutan
    ]);
    $idKelompokBaru = $db->insertID();
    if ($ok && $idKelompokBaru) {
        foreach ($peranPenilai as $peran) {
            $db->table('rubrik_kelompok_peran')->insert([
                'id_kelompok' => $idKelompokBaru,
                'peran_penilai' => $peran
            ]);
        }
    }
    if (!$ok || !$idKelompokBaru || $db->transStatus() === false) {
        $db->transRollback();
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error', 'message' => 'Gagal menyimpan kelompok dan peran penilai.'
        ]);
    }
    $db->transCommit();
    return $this->response->setJSON([
        'status' => 'success', 'message' => 'Kelompok berhasil ditambahkan.'
    ]);
}


/**
 * UPDATE KELOMPOK
 */
public function apiUpdateKelompokRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $id)
        ->get()->getRowArray();

    if (
        !$idProdi ||
        !$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)
    ) {
        return $this->response->setStatusCode(404)
            ->setJSON(['status' => 'error', 'message' => 'Kelompok tidak ditemukan atau rubrik berstatus Aktif. Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.']);
    }

    $nama = trim((string) $this->request->getPost('nama_kelompok'));
    $bobotInput = $this->request->getPost('bobot');
    $bobot = is_numeric($bobotInput) ? (float) $bobotInput : 0;
    $peranPenilai = $this->request->getPost('peran_penilai');
    $daftarPeranValid = ['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2', 'Penguji', 'Klien', 'Pembimbing Agama'];
    if (!is_array($peranPenilai)) $peranPenilai = [];
    $peranPenilai = array_values(array_unique(array_intersect($daftarPeranValid, $peranPenilai)));

    if ($nama === '' || count($peranPenilai) === 0 || $bobot <= 0 || $bobot > 100) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Data kelompok tidak valid.'
        ]);
    }

    $total = $db->table('rubrik_kelompok')
        ->selectSum('bobot')
        ->where('id_versi', $kelompok['id_versi'])
        ->where('id_kelompok !=', $id)
        ->get()->getRowArray();

    if ((float) ($total['bobot'] ?? 0) + $bobot > 100) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Total bobot kelompok tidak boleh melebihi 100%.'
        ]);
    }

    $db->transBegin();
    $db->table('rubrik_kelompok')
        ->where('id_kelompok', $id)
        ->update(['nama_kelompok' => $nama, 'bobot' => $bobot]);

    $db->table('rubrik_kelompok_peran')->where('id_kelompok', $id)->delete();
    foreach ($peranPenilai as $peran) {
        $db->table('rubrik_kelompok_peran')->insert([
            'id_kelompok' => $id,
            'peran_penilai' => $peran
        ]);
    }
    if ($db->transStatus() === false) {
        $db->transRollback();
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error', 'message' => 'Gagal memperbarui kelompok dan peran penilai.'
        ]);
    }
    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Kelompok berhasil diperbarui.'
    ]);
}

/**
 * HAPUS KELOMPOK
 */

public function apiHapusKelompokRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $id)
        ->get()->getRowArray();

    if (
        !$idProdi ||
        !$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)
    ) {
        return $this->response->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Kelompok tidak ditemukan atau rubrik berstatus Aktif. Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    $kriteria = $db->table('rubrik_kriteria')
        ->select('id_kriteria')
        ->where('id_kelompok', $id)
        ->get()->getResultArray();

    $db->transBegin();

    $db->table('rubrik_kelompok_peran')
        ->where('id_kelompok', $id)
        ->delete();

    foreach ($kriteria as $kr) {
        $db->table('rubrik_deskripsi_tingkat')
            ->where('id_kriteria', $kr['id_kriteria'])
            ->delete();
    }

    $db->table('rubrik_kriteria')
        ->where('id_kelompok', $id)
        ->delete();

    $db->table('rubrik_kelompok')
        ->where('id_kelompok', $id)
        ->delete();

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Gagal menghapus kelompok.'
        ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Kelompok berhasil dihapus.'
    ]);
}

/**
 * TAMBAH KRITERIA BESERTA DESKRIPSI TINGKAT
 */
public function apiSimpanKriteriaRubrik()
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    if (!$idProdi) {
        return $this->response->setStatusCode(403)
            ->setJSON(['status' => 'error', 'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.']);
    }

    $idKelompok = (int) $this->request->getPost('id_kelompok');

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $idKelompok)
        ->get()->getRowArray();

    if (!$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)) {
        return $this->response->setStatusCode(404)
            ->setJSON(['status' => 'error', 'message' => 'Kelompok tidak ditemukan atau rubrik berstatus Aktif. Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.']);
    }

    $kode = trim((string) $this->request->getPost('kode_kriteria'));
    $nama = trim((string) $this->request->getPost('nama_kriteria'));
    $deskripsi = $this->request->getPost('deskripsi');

    if ($kode === '' || $nama === '') {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Kode dan nama kriteria wajib diisi.'
        ]);
    }

    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $kelompok['id_versi'])
        ->orderBy('urutan', 'ASC')
        ->get()->getResultArray();

    if (count($tingkat) === 0) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Versi rubrik belum memiliki tingkat capaian.'
        ]);
    }

    $db->transBegin();

    $urutan = $db->table('rubrik_kriteria')
        ->where('id_kelompok', $idKelompok)
        ->countAllResults() + 1;

    $db->table('rubrik_kriteria')->insert([
        'id_kelompok' => $idKelompok,
        'kode_kriteria' => $kode,
        'nama_kriteria' => $nama,
        'urutan' => $urutan
    ]);

    $idKriteria = $db->insertID();

    foreach ($tingkat as $t) {
        $isi = trim((string) ($deskripsi[$t['id_tingkat']] ?? ''));

        $db->table('rubrik_deskripsi_tingkat')->insert([
            'id_kriteria' => $idKriteria,
            'id_tingkat' => $t['id_tingkat'],
            'deskripsi' => $isi !== '' ? $isi : '-'
        ]);
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Gagal menyimpan kriteria.'
        ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Kriteria berhasil ditambahkan.'
    ]);
}

/**
 * UPDATE KRITERIA
 */
public function apiUpdateKriteriaRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $kriteria = $db->table('rubrik_kriteria')
        ->where('id_kriteria', $id)
        ->get()->getRowArray();

    if (!$idProdi || !$kriteria) {
        return $this->response->setStatusCode(404)
            ->setJSON(['status' => 'error', 'message' => 'Kriteria tidak ditemukan atau rubrik berstatus Aktif. Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.']);
    }

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $kriteria['id_kelompok'])
        ->get()->getRowArray();

    if (!$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)) {
        return $this->response->setStatusCode(403)
            ->setJSON(['status' => 'error', 'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.']);
    }

    $kode = trim((string) $this->request->getPost('kode_kriteria'));
    $nama = trim((string) $this->request->getPost('nama_kriteria'));
    $deskripsi = $this->request->getPost('deskripsi');

    if ($kode === '' || $nama === '') {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Kode dan nama kriteria wajib diisi.'
        ]);
    }

    $db->transBegin();

    $db->table('rubrik_kriteria')
        ->where('id_kriteria', $id)
        ->update([
            'kode_kriteria' => $kode,
            'nama_kriteria' => $nama
        ]);

    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $kelompok['id_versi'])
        ->get()->getResultArray();

    foreach ($tingkat as $t) {
        $isi = trim((string) ($deskripsi[$t['id_tingkat']] ?? ''));

        $ada = $db->table('rubrik_deskripsi_tingkat')
            ->where('id_kriteria', $id)
            ->where('id_tingkat', $t['id_tingkat'])
            ->countAllResults();

        $data = [
            'deskripsi' => $isi !== '' ? $isi : '-'
        ];

        if ($ada) {
            $db->table('rubrik_deskripsi_tingkat')
                ->where('id_kriteria', $id)
                ->where('id_tingkat', $t['id_tingkat'])
                ->update($data);
        } else {
            $db->table('rubrik_deskripsi_tingkat')->insert([
                'id_kriteria' => $id,
                'id_tingkat' => $t['id_tingkat'],
                'deskripsi' => $data['deskripsi']
            ]);
        }
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Gagal memperbarui kriteria.'
        ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Kriteria berhasil diperbarui.'
    ]);
}

/**
 * HAPUS KRITERIA
 */

public function apiHapusKriteriaRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $kriteria = $db->table('rubrik_kriteria')
        ->where('id_kriteria', $id)
        ->get()->getRowArray();

    if (!$idProdi || !$kriteria) {
        return $this->response->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Kriteria tidak ditemukan atau rubrik berstatus Aktif. Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_kelompok', $kriteria['id_kelompok'])
        ->get()->getRowArray();

    if (
        !$kelompok ||
        !$this->cekVersiBisaKelolaRubrik($kelompok['id_versi'], $idProdi)
    ) {
        return $this->response->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    $db->transBegin();

    $db->table('rubrik_deskripsi_tingkat')
        ->where('id_kriteria', $id)
        ->delete();

    $db->table('rubrik_kriteria')
        ->where('id_kriteria', $id)
        ->delete();

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Gagal menghapus kriteria.'
        ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Kriteria berhasil dihapus.'
    ]);
}


/**
 * AKTIFKAN RUBRIK DRAFT ATAU RUBRIK NONAKTIF.
 * Mengubah status versi yang sama menjadi aktif; tidak membuat versi baru.
 */
public function apiAktifkanRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();
    $idRubrik = (int) $id;

    if (!$idProdi || $idRubrik <= 0) {
        return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
    }

    $rubrik = $db->table('rubrik_penilaian r')
        ->select('r.id_rubrik, r.id_jenis_tugas_akhir, j.id_prodi, j.status AS status_jenis')
        ->join('jenis_tugas_akhir j', 'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir')
        ->where('r.id_rubrik', $idRubrik)
        ->where('j.id_prodi', $idProdi)
        ->get()->getRowArray();

    if (!$rubrik) {
        return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Rubrik tidak ditemukan.']);
    }

    if (strtolower((string) ($rubrik['status_jenis'] ?? '')) !== 'aktif') {
        return $this->response->setStatusCode(409)->setJSON([
            'status' => 'error',
            'message' => 'Rubrik tidak dapat diaktifkan karena Jenis Tugas Akhir sedang Nonaktif.'
        ]);
    }

    $sudahAktif = $db->table('rubrik_versi')
        ->where('id_rubrik', $idRubrik)->where('status', 'aktif')->countAllResults();
    if ($sudahAktif > 0) {
        return $this->response->setJSON(['status' => 'error', 'message' => 'Rubrik sudah aktif.']);
    }

    // Gunakan versi terbaru yang sama; tidak membuat versi baru.
    $versiTerbaru = $db->table('rubrik_versi')
        ->where('id_rubrik', $idRubrik)
        ->whereIn('status', ['draft', 'arsip'])
        ->orderBy('nomor_versi', 'DESC')
        ->get()->getRowArray();

    if (!$versiTerbaru) {
        return $this->response->setJSON(['status' => 'error', 'message' => 'Versi rubrik tidak ditemukan.']);
    }

    $db->transBegin();
    $db->table('rubrik_versi')->where('id_versi', $versiTerbaru['id_versi'])->update(['status' => 'aktif']);

    if ($db->transStatus() === false) {
        $db->transRollback();
        return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => 'Gagal mengaktifkan rubrik.']);
    }

    $db->transCommit();
    return $this->response->setJSON(['status' => 'success', 'message' => 'Rubrik berhasil diaktifkan. Data yang digunakan tetap rubrik yang sama, tanpa membuat ulang.']);
}

public function apiNonaktifkanRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();
    $idRubrik = (int) $id;

    if (!$idProdi || $idRubrik <= 0) {
        return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
    }

    $rubrik = $db->table('rubrik_penilaian r')
        ->select('r.id_rubrik, r.id_jenis_tugas_akhir, j.id_prodi, j.status AS status_jenis')
        ->join('jenis_tugas_akhir j', 'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir')
        ->where('r.id_rubrik', $idRubrik)
        ->where('j.id_prodi', $idProdi)
        ->get()->getRowArray();

    if (!$rubrik) {
        return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Rubrik tidak ditemukan.']);
    }

    $versiAktif = $db->table('rubrik_versi')
        ->where('id_rubrik', $idRubrik)
        ->where('status', 'aktif')
        ->get()->getRowArray();

    if (!$versiAktif) {
        return $this->response->setJSON(['status' => 'error', 'message' => 'Hanya rubrik berstatus Aktif yang dapat dinonaktifkan.']);
    }

    // Hanya status versi yang berubah. Data rubrik dan penilaian tidak dihapus.
    $db->transBegin();
    $db->table('rubrik_versi')->where('id_versi', $versiAktif['id_versi'])->update(['status' => 'arsip']);

    if ($db->transStatus() === false) {
        $db->transRollback();
        return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => 'Gagal menonaktifkan rubrik.']);
    }

    $db->transCommit();
    return $this->response->setJSON(['status' => 'success', 'message' => 'Rubrik berhasil dinonaktifkan. Data rubrik dan riwayat penilaian tetap tersimpan.']);
}

/**
 * MENGHAPUS RUBRIK DRAFT YANG BELUM DIGUNAKAN.
 * Hanya mengizinkan penghapusan jika semua versi masih draft dan tidak ada
 * tabel lain di database yang mereferensikan id_rubrik/id_versi.
 */
public function apiHapusRubrik($id)
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();
    $idRubrik = (int) $id;

    if (!$idProdi || $idRubrik <= 0) {
        return $this->response->setStatusCode(403)->setJSON([
            'status' => 'error',
            'message' => 'Akses ditolak.'
        ]);
    }

    $rubrik = $db->table('rubrik_penilaian r')
        ->join('jenis_tugas_akhir j', 'j.id_jenis_tugas_akhir = r.id_jenis_tugas_akhir')
        ->where('r.id_rubrik', $idRubrik)
        ->where('j.id_prodi', $idProdi)
        ->get()->getRowArray();

    if (!$rubrik) {
        return $this->response->setStatusCode(404)->setJSON([
            'status' => 'error',
            'message' => 'Rubrik tidak ditemukan.'
        ]);
    }

    $versi = $db->table('rubrik_versi')
        ->where('id_rubrik', $idRubrik)
        ->get()->getResultArray();

    if (empty($versi)) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Versi rubrik tidak ditemukan. Penghapusan dibatalkan.'
        ]);
    }

    foreach ($versi as $itemVersi) {
        if (strtolower($itemVersi['status'] ?? '') !== 'draft') {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Rubrik yang pernah aktif atau sudah diarsipkan tidak dapat dihapus. Gunakan fitur nonaktifkan agar riwayat tetap aman.'
            ]);
        }
    }

    // Periksa DATA relasi yang benar-benar menunjuk ke rubrik/versinya.
    // Keberadaan nama kolom saja tidak cukup untuk memblokir penghapusan.
    $tabelRubrik = [
        'rubrik_penilaian', 'rubrik_versi', 'rubrik_tingkat',
        'rubrik_kelompok', 'rubrik_kriteria',
        'rubrik_deskripsi_tingkat', 'rubrik_konversi_nilai'
    ];
    $idVersiUntukCek = array_map('intval', array_column($versi, 'id_versi'));
    $referensiLuar = $db->query(
        "SELECT TABLE_NAME, COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND COLUMN_NAME IN ('id_rubrik', 'id_versi')"
    )->getResultArray();

    foreach ($referensiLuar as $referensi) {
        $namaTabel = $referensi['TABLE_NAME'];
        $namaKolom = $referensi['COLUMN_NAME'];
        if (in_array($namaTabel, $tabelRubrik, true)) {
            continue;
        }

        $queryCek = $db->table($namaTabel);
        if ($namaKolom === 'id_rubrik') {
            $queryCek->where($namaKolom, $idRubrik);
        } else {
            $queryCek->whereIn($namaKolom, $idVersiUntukCek);
        }

        if ($queryCek->countAllResults() > 0) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Rubrik tidak dapat dihapus karena masih memiliki data terkait pada tabel ' . $namaTabel . '. Gunakan Nonaktifkan Rubrik agar riwayat tetap aman.'
            ]);
        }
    }

    $idVersi = array_map('intval', array_column($versi, 'id_versi'));
    $db->transBegin();

    // Hapus detail turunan secara berurutan agar tidak meninggalkan data yatim.
    $kelompok = $db->table('rubrik_kelompok')
        ->whereIn('id_versi', $idVersi)->get()->getResultArray();
    $idKelompok = array_map('intval', array_column($kelompok, 'id_kelompok'));

    if (!empty($idKelompok)) {
        $kriteria = $db->table('rubrik_kriteria')
            ->whereIn('id_kelompok', $idKelompok)->get()->getResultArray();
        $idKriteria = array_map('intval', array_column($kriteria, 'id_kriteria'));

        if (!empty($idKriteria)) {
            $db->table('rubrik_deskripsi_tingkat')->whereIn('id_kriteria', $idKriteria)->delete();
            $db->table('rubrik_kriteria')->whereIn('id_kriteria', $idKriteria)->delete();
        }
        $db->table('rubrik_kelompok')->whereIn('id_kelompok', $idKelompok)->delete();
    }

    $db->table('rubrik_konversi_nilai')->whereIn('id_versi', $idVersi)->delete();
    $db->table('rubrik_tingkat')->whereIn('id_versi', $idVersi)->delete();
    $db->table('rubrik_versi')->where('id_rubrik', $idRubrik)->delete();
    $db->table('rubrik_penilaian')->where('id_rubrik', $idRubrik)->delete();

    if ($db->transStatus() === false) {
        $db->transRollback();
        return $this->response->setStatusCode(500)->setJSON([
            'status' => 'error',
            'message' => 'Gagal menghapus rubrik draft. Tidak ada perubahan yang disimpan.'
        ]);
    }

    $db->transCommit();
    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Rubrik draft berhasil dihapus.'
    ]);
}


/**
 * TAMBAH VERSI RUBRIK
 */


public function apiBuatVersiRubrik()
{
    return $this->response->setStatusCode(410)->setJSON([
        'status' => 'error',
        'message' => 'Pembuatan versi baru tidak digunakan. Kelola rubrik yang sama melalui status Nonaktif.'
    ]);
}

public function apiSimpanTingkatRubrik()
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $idVersi = (int) $this->request->getPost('id_versi');
    $data = $this->request->getPost('tingkat');

    // Rentang skor hanya dapat diperbarui ketika rubrik berstatus Draft atau Nonaktif (arsip).
    $versiRubrik = $this->cekVersiBisaKelolaRubrik($idVersi, $idProdi);

    if (!$idProdi || $idVersi <= 0 || !$versiRubrik) {
        return $this->response->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    // Jumlah tingkat mengikuti data pada versi rubrik yang sedang diedit.
    // TI menggunakan 3 tingkat, sedangkan PDSI menggunakan 4 tingkat.
    // Dengan membaca jumlah dari database, endpoint ini tidak memaksakan
    // semua program studi memakai jumlah tingkat yang sama.
    $tingkatDatabase = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    $jumlahTingkat = count($tingkatDatabase);

    if ($jumlahTingkat === 0 || !is_array($data) || count($data) !== $jumlahTingkat) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Data harus berisi ' . $jumlahTingkat . ' tingkat capaian sesuai program studi.'
        ]);
    }

    // Pastikan ID tingkat yang dikirim berbeda dan sesuai jumlah tingkat versi ini.
    $idTingkat = array_map('intval', array_keys($data));

    if (count(array_unique($idTingkat)) !== $jumlahTingkat || in_array(0, $idTingkat, true)) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'ID tingkat capaian tidak valid.'
        ]);
    }

    $idDatabase = array_map(
        'intval',
        array_column($tingkatDatabase, 'id_tingkat')
    );

    sort($idDatabase);
    sort($idTingkat);

    if ($idDatabase !== $idTingkat) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Data tingkat capaian tidak sesuai dengan versi.'
        ]);
    }

    $hasil = [];
    $rentang = [];

    foreach ($data as $id => $row) {
        if (!is_array($row)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Format data tingkat capaian tidak valid.'
            ]);
        }

        $minInput = trim((string) ($row['skor_min'] ?? ''));
        $maxInput = trim((string) ($row['skor_max'] ?? ''));

        if (($minInput === '') !== ($maxInput === '')) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Skor minimum dan maksimum harus diisi bersamaan.'
            ]);
        }

        $min = null;
        $max = null;

        if ($minInput !== '') {
            if (
                !is_numeric($minInput) ||
                !is_numeric($maxInput) ||
                (float) $minInput < 0 ||
                (float) $maxInput > 100 ||
                (float) $minInput > (float) $maxInput
            ) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Rentang skor harus valid antara 0 sampai 100.'
                ]);
            }

            $min = (float) $minInput;
            $max = (float) $maxInput;

            $rentang[] = [
                'min' => $min,
                'max' => $max
            ];
        }

        $hasil[] = [
            'id_tingkat' => (int) $id,
            'skor_min' => $min,
            'skor_max' => $max
        ];
    }

    // Tolak rentang yang saling bertabrakan.
    usort($rentang, function ($a, $b) {
        return $a['min'] <=> $b['min'];
    });

    for ($i = 1; $i < count($rentang); $i++) {
        if ($rentang[$i]['min'] <= $rentang[$i - 1]['max']) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Rentang skor antar tingkat tidak boleh bertabrakan.'
            ]);
        }
    }

    $db->transBegin();

    foreach ($hasil as $row) {
        $db->table('rubrik_tingkat')
            ->where('id_tingkat', $row['id_tingkat'])
            ->where('id_versi', $idVersi)
            ->update([
                'skor_min' => $row['skor_min'],
                'skor_max' => $row['skor_max']
            ]);
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Gagal menyimpan rentang skor.'
            ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Rentang skor berhasil disimpan.'
    ]);
}


/**
 * SIMPAN KONVERSI NILAI
 * Menerima array data konversi dari form.
 */

public function apiSimpanKonversiRubrik()
{
    $idProdi = $this->getProdiRubrik();
    $db = \Config\Database::connect();

    $idVersi = (int) $this->request->getPost('id_versi');
    $data = $this->request->getPost('konversi');

    if (!$idProdi || !$this->cekVersiBisaKelolaRubrik($idVersi, $idProdi)) {
        return $this->response->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Rubrik hanya dapat dikelola saat berstatus Draft atau Nonaktif.'
            ]);
    }

    if (!is_array($data) || count($data) === 0) {
        return $this->response->setJSON([
            'status' => 'error',
            'message' => 'Data konversi belum diisi.'
        ]);
    }

    $hasil = [];
    $rentang = [];

    foreach ($data as $i => $row) {
        if (!is_array($row)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Format data konversi tidak valid.'
            ]);
        }

        $minInput = trim((string) ($row['skor_min'] ?? ''));
        $maxInput = trim((string) ($row['skor_max'] ?? ''));
        $angkaInput = trim((string) ($row['nilai_angka'] ?? ''));

        $huruf = trim((string) ($row['nilai_huruf'] ?? ''));
        $status = $row['status_kelulusan'] ?? '';

        if (
            $minInput === '' ||
            $maxInput === '' ||
            $angkaInput === '' ||
            !is_numeric($minInput) ||
            !is_numeric($maxInput) ||
            !is_numeric($angkaInput)
        ) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Rentang skor dan nilai angka wajib berupa angka.'
            ]);
        }

        $min = (float) $minInput;
        $max = (float) $maxInput;
        $angka = (float) $angkaInput;

        if (
            $min < 0 ||
            $max > 100 ||
            $min > $max ||
            $angka < 0 ||
            $angka > 100 ||
            $huruf === '' ||
            !in_array($status, ['Lulus', 'Tidak Lulus'], true)
        ) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Ada rentang atau nilai konversi yang tidak valid.'
            ]);
        }

        $rentang[] = [
            'min' => $min,
            'max' => $max
        ];

        $hasil[] = [
            'id_versi' => $idVersi,
            'skor_min' => $min,
            'skor_max' => $max,
            'nilai_angka' => $angka,
            'nilai_huruf' => $huruf,
            'status_kelulusan' => $status,
            'urutan' => $i + 1
        ];
    }

    usort($rentang, function ($a, $b) {
        return $a['min'] <=> $b['min'];
    });

    for ($i = 1; $i < count($rentang); $i++) {
        if ($rentang[$i]['min'] <= $rentang[$i - 1]['max']) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Rentang konversi nilai tidak boleh bertabrakan.'
            ]);
        }
    }

    $db->transBegin();

    $db->table('rubrik_konversi_nilai')
        ->where('id_versi', $idVersi)
        ->delete();

    foreach ($hasil as $row) {
        $db->table('rubrik_konversi_nilai')->insert($row);
    }

    if ($db->transStatus() === false) {
        $db->transRollback();

        return $this->response->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Gagal menyimpan konversi nilai.'
            ]);
    }

    $db->transCommit();

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Konversi nilai berhasil disimpan.'
    ]);
}



/**
 * API POST: Menambahkan mata kuliah ke kurikulum prodi.
 * URL: POST /api/kaprodi/mata-kuliah
 */
public function apiSimpanMataKuliah()
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi akun Kaprodi tidak ditemukan.',
            ]);
    }

    $kode = strtoupper(trim((string) $this->request->getPost('kode_matkul')));
    $nama = trim((string) $this->request->getPost('nama_matkul'));
    $sks = (int) $this->request->getPost('sks');
    $idKurikulum = (int) $this->request->getPost('id_kurikulum');
    $kategori = $this->request->getPost('kategori');
    $semester = (int) $this->request->getPost('semester_kurikulum');

    if (
        $kode === '' ||
        $nama === '' ||
        $sks < 1 ||
        $sks > 20 ||
        $idKurikulum < 1 ||
        !in_array($kategori, ['Wajib', 'Pilihan'], true) ||
        $semester < 1 ||
        $semester > 8
    ) {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Periksa kembali data mata kuliah.',
            ]);
    }

    $db = \Config\Database::connect();

    // Pastikan kurikulum dimiliki oleh prodi Kaprodi yang login.
    $kurikulum = $db->table('kurikulum')
        ->where('id_kurikulum', $idKurikulum)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$kurikulum) {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Kurikulum tidak ditemukan untuk program studi ini.',
            ]);
    }

    // Kode mata kuliah merupakan primary key.
    $existing = $db->table('mata_kuliah')
        ->where('kode_matkul', $kode)
        ->get()
        ->getRowArray();

    if ($existing) {
        return $this->response
            ->setStatusCode(409)
            ->setJSON([
                'status' => 'error',
                'message' => 'Kode mata kuliah sudah digunakan.',
            ]);
    }

    $db->transBegin();

    try {
        // Simpan identitas mata kuliah.
        $db->table('mata_kuliah')->insert([
            'kode_matkul' => $kode,
            'nama_matkul' => $nama,
            'id_prodi' => $idProdi,
            'sks' => $sks,
        ]);

        // Simpan kategori dan semester pada detail kurikulum.
        $db->table('detail_kurikulum')->insert([
            'id_kurikulum' => $idKurikulum,
            'kode_matkul' => $kode,
            'kategori' => $kategori,
            'semester_kurikulum' => $semester,
        ]);

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Transaksi database gagal.');
        }

        $db->transCommit();

        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'status' => 'success',
                'message' => 'Mata kuliah berhasil ditambahkan.',
                'data' => [
                    'kode_matkul' => $kode,
                    'nama_matkul' => $nama,
                    'sks' => $sks,
                    'id_prodi' => $idProdi,
                    'id_kurikulum' => $idKurikulum,
                    'kategori' => $kategori,
                    'semester_kurikulum' => $semester,
                ],
            ]);
    } catch (\Throwable $e) {
        $db->transRollback();

        log_message(
            'error',
            'API simpan mata kuliah gagal: ' . $e->getMessage()
        );

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Mata kuliah gagal disimpan. Periksa log aplikasi.',
            ]);
    }
}


public function updateMataKuliah()
{
    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return redirect()->back()->withInput()->with('message', [
            'icon' => 'error',
            'title' => 'Gagal',
            'text' => 'Program studi akun Kaprodi tidak ditemukan.',
        ]);
    }

    // Ambil data dari form
    $kodeLama = strtoupper(trim((string) $this->request->getPost('kode_matkul_lama')));
    $kode = strtoupper(trim((string) $this->request->getPost('kode_matkul')));
    $nama = trim((string) $this->request->getPost('nama_matkul'));
    $sks = (int) $this->request->getPost('sks');
    $kategori = $this->request->getPost('kategori');
    $semester = (int) $this->request->getPost('semester_kurikulum');

    // Ambil nama kurikulum dan tahun berlaku dari dua input terpisah
    $namaKurikulum = trim((string) $this->request->getPost('nama_kurikulum'));
    $tahunBerlaku = (int) $this->request->getPost('tahun_berlaku');

    // Validasi data wajib
    $fieldErrors = [];

    if ($kode === '') {
        $fieldErrors['kode_matkul'] = 'Kode mata kuliah harus diisi.';
    }

    if ($nama === '') {
        $fieldErrors['nama_matkul'] = 'Nama mata kuliah harus diisi.';
    }

    if ($sks < 1 || $sks > 20) {
        $fieldErrors['sks'] = 'Jumlah SKS harus antara 1 sampai 20.';
    }

    if ($fieldErrors) {
        return redirect()->back()->withInput()
            ->with('field_errors', $fieldErrors)
            ->with('form_type', 'edit')
            ->with('edit_code', $kodeLama);
    }

    $db = \Config\Database::connect();

    // Pastikan mata kuliah yang akan diedit memang ada
    $mataKuliah = $db->table('mata_kuliah')
        ->where('kode_matkul', $kodeLama)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$mataKuliah) {
        return redirect()->back()->with('message', [
            'icon' => 'error',
            'title' => 'Mata kuliah tidak ditemukan',
            'text' => 'Data mata kuliah yang akan diedit tidak ditemukan.',
        ]);
    }

    // Periksa kode baru jika kode diubah
    if ($kode !== $kodeLama) {
        $existingCode = $db->table('mata_kuliah')
            ->where('kode_matkul', $kode)
            ->get()
            ->getRowArray();

        if ($existingCode) {
            return redirect()->back()->withInput()
                ->with('field_errors', [
                    'kode_matkul' => 'Kode mata kuliah sudah digunakan.'
                ])
                ->with('form_type', 'edit')
                ->with('edit_code', $kodeLama);
        }
    }

    // Periksa nama mata kuliah agar tidak duplikat
    $existingName = $db->table('mata_kuliah')
        ->where('id_prodi', $idProdi)
        ->where('nama_matkul', $nama)
        ->where('kode_matkul !=', $kodeLama)
        ->get()
        ->getRowArray();

    if ($existingName) {
        return redirect()->back()->withInput()
            ->with('field_errors', [
                'nama_matkul' => 'Nama mata kuliah sudah ada.'
            ])
            ->with('form_type', 'edit')
            ->with('edit_code', $kodeLama);
    }

    // Validasi kurikulum, tahun, kategori, dan semester
    if (
        $namaKurikulum === '' ||
        $tahunBerlaku < 1900 ||
        $tahunBerlaku > 2099 ||
        !in_array($kategori, ['Wajib', 'Pilihan'], true) ||
        $semester < 1 ||
        $semester > 8
    ) {
        return redirect()->back()->withInput()->with('message', [
            'icon' => 'warning',
            'title' => 'Data belum valid',
            'text' => 'Periksa kembali kurikulum, tahun, kategori, dan semester. Contoh kurikulum: Kurikulum Merdeka 2024.',
        ]);
    }

    $db->transBegin();

    try {
        // Cari kurikulum berdasarkan nama, tahun, dan program studi
        $kurikulum = $db->table('kurikulum')
            ->where('nama_kurikulum', $namaKurikulum)
            ->where('tahun_berlaku', $tahunBerlaku)
            ->where('id_prodi', $idProdi)
            ->get()
            ->getRowArray();

        // Jika kurikulum belum ada, buat data kurikulum baru
        if (!$kurikulum) {
            $db->table('kurikulum')->insert([
                'id_prodi' => $idProdi,
                'nama_kurikulum' => $namaKurikulum,
                'tahun_berlaku' => $tahunBerlaku,
            ]);

            $idKurikulum = $db->insertID();
        } else {
            $idKurikulum = $kurikulum['id_kurikulum'];
        }

        if (!$idKurikulum) {
            throw new \RuntimeException('ID kurikulum gagal diperoleh.');
        }

        // Perbarui data mata kuliah
        $db->table('mata_kuliah')
            ->where('kode_matkul', $kodeLama)
            ->where('id_prodi', $idProdi)
            ->update([
                'kode_matkul' => $kode,
                'nama_matkul' => $nama,
                'sks' => $sks,
            ]);

        // Perbarui relasi detail kurikulum
        $detail = $db->table('detail_kurikulum')
            ->where('kode_matkul', $kodeLama)
            ->get()
            ->getRowArray();

        if ($detail) {
            $db->table('detail_kurikulum')
                ->where('kode_matkul', $kodeLama)
                ->update([
                    'kode_matkul' => $kode,
                    'id_kurikulum' => $idKurikulum,
                    'kategori' => $kategori,
                    'semester_kurikulum' => $semester,
                ]);
        } else {
            $db->table('detail_kurikulum')->insert([
                'id_kurikulum' => $idKurikulum,
                'kode_matkul' => $kode,
                'kategori' => $kategori,
                'semester_kurikulum' => $semester,
            ]);
        }

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Pembaruan database gagal.');
        }

        $db->transCommit();

    } catch (\Throwable $e) {
        $db->transRollback();

        log_message('error', 'Update mata kuliah gagal: ' . $e->getMessage());

        return redirect()->back()->withInput()->with('message', [
            'icon' => 'error',
            'title' => 'Gagal mengedit mata kuliah',
            'text' => 'Perubahan gagal disimpan. Periksa log aplikasi dan relasi database.',
        ]);
    }

    return redirect()->to(base_url('Kaprodi/mataKuliah'))->with('message', [
        'icon' => 'success',
        'title' => 'Berhasil mengedit mata kuliah',
        'text' => 'Data mata kuliah berhasil diperbarui.',
    ]);
}


public function hapusMataKuliah()
{
    

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return redirect()->back()->with('message', [
            'icon' => 'error', 'title' => 'Gagal',
            'text' => 'Program studi akun Kaprodi tidak ditemukan.',
        ]);
    }

    $kode = strtoupper(trim((string) $this->request->getPost('kode_matkul')));
    if ($kode === '') {
        return redirect()->back()->with('message', [
            'icon' => 'warning', 'title' => 'Kode mata kuliah tidak ditemukan',
            'text' => 'Pilih mata kuliah yang akan dihapus.',
        ]);
    }

    $db = \Config\Database::connect();
    $mataKuliah = $db->table('mata_kuliah')
        ->where('kode_matkul', $kode)
        ->where('id_prodi', $idProdi)
        ->get()->getRowArray();

    if (!$mataKuliah) {
        return redirect()->back()->with('message', [
            'icon' => 'error', 'title' => 'Mata kuliah tidak ditemukan',
            'text' => 'Data mata kuliah yang akan dihapus tidak ditemukan.',
        ]);
    }

    $db->transBegin();
    try {
        $db->table('detail_kurikulum')->where('kode_matkul', $kode)->delete();
        $db->table('mata_kuliah')
            ->where('kode_matkul', $kode)
            ->where('id_prodi', $idProdi)
            ->delete();

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Penghapusan database gagal.');
        }
        $db->transCommit();
    } catch (\Throwable $e) {
        $db->transRollback();
        log_message('error', 'Hapus mata kuliah gagal: ' . $e->getMessage());
        return redirect()->back()->with('message', [
            'icon' => 'error', 'title' => 'Gagal menghapus mata kuliah',
            'text' => 'Data mata kuliah gagal dihapus. Silakan coba kembali.',
        ]);
    }

    return redirect()->to(base_url('Kaprodi/mataKuliah'))->with('message', [
        'icon' => 'success', 'title' => 'Berhasil menghapus mata kuliah',
        'text' => 'Data mata kuliah berhasil dihapus.',
    ]);
}

/**
 * API PUT: Memperbarui data mata kuliah.
 * URL: PUT /api/kaprodi/mata-kuliah/{kode}
 */
public function apiUpdateMataKuliah($kode)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi tidak ditemukan.',
            ]);
    }

    $data = $this->request->getJSON(true) ?? [];

    $nama = trim((string) ($data['nama_matkul'] ?? ''));
    $namaKurikulum = trim((string) ($data['nama_kurikulum'] ?? ''));
    $sks = (int) ($data['sks'] ?? 0);
    $kategori = $data['kategori'] ?? '';
    $semester = (int) ($data['semester_kurikulum'] ?? 0);

    if (
    $nama === '' ||
    $namaKurikulum === '' ||
    $sks < 1 ||
    $sks > 20 ||
    !in_array($kategori, ['Wajib', 'Pilihan'], true) ||
    $semester < 1 ||
    $semester > 8
) {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Periksa kembali data mata kuliah.',
            ]);
    }

    $db = \Config\Database::connect();

    $mataKuliah = $db->table('mata_kuliah')
        ->where('kode_matkul', $kode)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$mataKuliah) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Mata kuliah tidak ditemukan.',
            ]);
    }

    $kurikulum = $db->table('kurikulum')
        ->where('nama_kurikulum', $namaKurikulum)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$kurikulum) {
        return $this->response
            ->setStatusCode(400)
            ->setJSON([
                'status' => 'error',
                'message' => 'Kurikulum tidak ditemukan untuk program studi ini.',
            ]);
    }

    $db->transBegin();

    try {
        $db->table('mata_kuliah')
            ->where('kode_matkul', $kode)
            ->where('id_prodi', $idProdi)
            ->update([
                'nama_matkul' => $nama,
                'sks' => $sks,
            ]);

        $detail = $db->table('detail_kurikulum')
            ->where('kode_matkul', $kode)
            ->get()
            ->getRowArray();

        if ($detail) {
            $db->table('detail_kurikulum')
                ->where('kode_matkul', $kode)
                ->update([
                    'id_kurikulum' => $kurikulum['id_kurikulum'],
                    'kategori' => $kategori,
                    'semester_kurikulum' => $semester,
                ]);
        } else {
            $db->table('detail_kurikulum')->insert([
                'id_kurikulum' => $kurikulum['id_kurikulum'],
                'kode_matkul' => $kode,
                'kategori' => $kategori,
                'semester_kurikulum' => $semester,
            ]);
        }

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Pembaruan gagal.');
        }

        $db->transCommit();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Mata kuliah berhasil diperbarui.',
            'data' => [
                'kode_matkul' => $kode,
                'nama_matkul' => $nama,
                'nama_kurikulum' => $namaKurikulum,
                'sks' => $sks,
                'kategori' => $kategori,
                'semester_kurikulum' => $semester,
            ],
        ]);
    } catch (\Throwable $e) {
        $db->transRollback();
        log_message('error', 'API update mata kuliah gagal: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Mata kuliah gagal diperbarui.',
            ]);
    }
}

/**
 * API DELETE: Menghapus mata kuliah.
 * URL: DELETE /api/kaprodi/mata-kuliah/{kode}
 */
public function apiHapusMataKuliah($kode)
{
    if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Silakan login sebagai Kaprodi.',
            ]);
    }

    $userSession = session()->get('user_session');
    $prodi = $this->prodiModel->find($userSession['id'] ?? null);
    $idProdi = $prodi['id'] ?? null;

    if (!$idProdi) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'error',
                'message' => 'Program studi tidak ditemukan.',
            ]);
    }

    $db = \Config\Database::connect();

    $mataKuliah = $db->table('mata_kuliah')
        ->where('kode_matkul', $kode)
        ->where('id_prodi', $idProdi)
        ->get()
        ->getRowArray();

    if (!$mataKuliah) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Mata kuliah tidak ditemukan.',
            ]);
    }

    $db->transBegin();

    try {
        $db->table('detail_kurikulum')
            ->where('kode_matkul', $kode)
            ->delete();

        $db->table('mata_kuliah')
            ->where('kode_matkul', $kode)
            ->where('id_prodi', $idProdi)
            ->delete();

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Penghapusan gagal.');
        }

        $db->transCommit();

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Mata kuliah berhasil dihapus.',
            'data' => [
                'kode_matkul' => $kode,
            ],
        ]);
    } catch (\Throwable $e) {
        $db->transRollback();
        log_message('error', 'API hapus mata kuliah gagal: ' . $e->getMessage());

        return $this->response
            ->setStatusCode(500)
            ->setJSON([
                'status' => 'error',
                'message' => 'Mata kuliah gagal dihapus.',
            ]);
    }
}


/**
 * Mengambil notifikasi khusus Kaprodi berdasarkan program studi.
 */
public function fetchNotif()
{

if (!$this->authenticate(['kaprodi'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'unread' => 0,
                'list' => [],
                'message' => 'Silakan login sebagai Kaprodi.'
            ]);
    }

    $userData = session()->get('user_session');

    if (!$userData) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON(['unread' => 0, 'list' => []]);
    }

    // Ambil ID prodi dari session Kaprodi.
    $idProdi = $userData['id'];

    $db = \Config\Database::connect();

    $notifikasi = $db->table('notifikasi_kaprodi')
        ->where('id_prodi', $idProdi)
        ->orderBy('created_at', 'DESC')
        ->limit(20)
        ->get()
        ->getResultArray();

    $unread = $db->table('notifikasi_kaprodi')
        ->where('id_prodi', $idProdi)
        ->where('is_read', 0)
        ->countAllResults();

    return $this->response->setJSON([
        'unread' => $unread,
        'list'   => array_map(function ($item) {
            return [
                'id'            => $item['id'],
                'pesan'         => $item['pesan'],
                'kategori'      => $item['kategori'],
                'jenis_event'   => $item['jenis_event'],
                'link'          => $item['link'],
                'is_read_admin' => (int) $item['is_read'],
                'created_at'    => $item['created_at'],
            ];
        }, $notifikasi),
    ]);
}

public function markAsRead()
{

    if (!$this->authenticate(['kaprodi'])) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Silakan login sebagai Kaprodi.'
                ]);
        }
    $userData = session()->get('user_session');

    if (!$userData) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Sesi pengguna tidak ditemukan.'
            ]);
    }

    $idProdi = $userData['id'];

    $db = \Config\Database::connect();

    $db->table('notifikasi_kaprodi')
        ->where('id_prodi', $idProdi)
        ->where('is_read', 0)
        ->update([
            'is_read' => 1
        ]);

    return $this->response->setJSON([
        'status' => 'success',
        'message' => 'Semua notifikasi berhasil ditandai sudah dibaca.'
    ]);
}

public function semua_notifikasi()
{
    if (!$this->authenticate(['kaprodi'])) {
        return redirect()->to(base_url('login'));
    }

    $userData = session()->get('user_session');
    $idProdi = $userData['id'] ?? null;

    if (!$idProdi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $db = \Config\Database::connect();

    $notifikasi = $db->table('notifikasi_kaprodi')
        ->where('id_prodi', $idProdi)
        ->orderBy('created_at', 'DESC')
        ->get()
        ->getResultArray();

    return view('kaprodi/semua_notifikasi', [
        'title' => 'Semua Notifikasi',
        'notifikasi' => $notifikasi
    ]);
}


}