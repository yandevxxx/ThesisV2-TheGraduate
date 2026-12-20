<?php



namespace App\Controllers;



use App\Libraries\AccessControl;
use App\Models\PenilaianSidangDetailModel;
use CodeIgniter\I18n\Time;



class Dosen extends BaseController
{

    protected $proposalModel;

    protected $dosenModel;

    protected $mahasiswaModel;

    protected $bidangModel;

    protected $prodiModel;

    protected $jenisTugasAkhirModel;

    protected $semproModel;

    protected $pembimbingModel;

    protected $catatanBimbinganModel;

    protected $skripsiModel;

    protected $seminarPrasidangModel;

    protected $sidangSkripsiModel;

    protected $penilaianSidangModel;

    protected $penelitianDosenModel;

    protected $semesterModel;

    protected $akunModel;

    protected $modeSemproModel;

    protected $klienModel;

    protected $penilaianSidangNewModel;

    protected $penilaianSidangParamModel;

    protected $penilaianSidangDetailModel;



    public function __construct()
    {

        $this->proposalModel = new \App\Models\ProposalModel();

        $this->dosenModel = new \App\Models\DosenModel();

        $this->mahasiswaModel = new \App\Models\MahasiswaModel();

        $this->bidangModel = new \App\Models\BidangModel();

        $this->prodiModel = new \App\Models\ProgramStudiModel();

        $this->jenisTugasAkhirModel = new \App\Models\JenisTugasAkhirModel();

        $this->semproModel = new \App\Models\SeminarProposalModel();

        $this->pembimbingModel = new \App\Models\PembimbingModel();

        $this->catatanBimbinganModel = new \App\Models\CatatanBimbinganModel();

        $this->skripsiModel = new \App\Models\SkripsiModel();

        $this->seminarPrasidangModel = new \App\Models\SeminarPrasidangModel();

        $this->sidangSkripsiModel = new \App\Models\SidangSkripsiModel();

        $this->penilaianSidangModel = new \App\Models\PenilaianSidangModel();

        $this->penelitianDosenModel = new \App\Models\PenelitianDosenModel();

        $this->semesterModel = new \App\Models\SemesterModel();

        $this->akunModel = new \App\Models\AkunModel();

        $this->modeSemproModel = new \App\Models\ModeSemproModel();

        $this->klienModel = new \App\Models\KlienModel();

        $this->penilaianSidangNewModel = new \App\Models\PenilaianSidangNewModel();

        $this->penilaianSidangParamModel = new \App\Models\PenilaianSidangParamModel();

        $this->penilaianSidangDetailModel = new \App\Models\PenilaianSidangDetailModel();

    }



    public function index()
    {

        //autentikasi


        // 2. Ambil Data Dosen yang sedang login
        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        // 3. Ambil Statistik Bimbingan dari SkripsiModel
        // (Pastikan SkripsiModel sudah ada fungsi getStatistikBimbingan yang kita buat sebelumnya)
        $statistik = $this->skripsiModel->getStatistikBimbingan($dataAkun['id']);

        $data = [
            'title' => 'Dashboard Dosen',
            'dataAkun' => $dataAkun,
            'statistik' => $statistik
        ];

        // 4. Tampilkan View Dashboard, BUKAN redirect ke home
        return view("dosen/dashboard", $data);

    }



    public function pengujiSeminarProposal()
    {

        //autentikasi

    



        $dataDosen = $this->dosenModel->find(session()->get("user_session")['id']);

        $prodi = $this->prodiModel->find($dataDosen['id_prodi']);

        $dosen = $this->dosenModel->getDosenByProdi($dataDosen['id_prodi']);

        $kodeSemester = $this->request->getGet("semester");



        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $modeSempro = $this->modeSemproModel->getModeSempro($currentSemester['kode'], $prodi['id']);

        $seminarProposal = [];
        if ($modeSempro != null && $modeSempro['mode'] == 'Asinkronus') {

            if ($currentSemester != null)
                $seminarProposal = $this->semproModel->getSemproByProdiAndKodeSemester($prodi['id'], $currentSemester['kode']);

        } else if ($modeSempro != null && ($modeSempro['mode'] == 'Sinkronus Daring' || $modeSempro['mode'] == 'Sinkronus Luring')) {

            if ($currentSemester != null)
                $seminarProposal = $this->semproModel->getSemproByDosenAndKodeSemester($dataDosen['id'], $currentSemester['kode']);

        }

        $data = [

            'title' => 'Review Seminar Proposal',

            'prodi' => $prodi,

            'dosen' => $dosen,

            'modeSempro' => $modeSempro,

            'seminarProposal' => $seminarProposal,

            'semesterList' => $allSemester,

        ];

        return view("dosen/penguji_seminar_proposal", $data);

    }



    public function insertPenilaianSempro($idSempro)
    {

        //autentikasi
        if (!$this->authenticate(["dosen"])) {
        return redirect()->to(base_url("unauthorized.php"));
    }





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }


        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        if (!$dataAkun) {
            return redirect()->to(base_url("unauthorized.php"));
        }

        $sempro = $this->semproModel->find($idSempro);

        if (!$sempro) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Hanya Penguji 1 dan Penguji 2 yang boleh memberikan komentar.
        if (
            (int) $dataAkun['id'] !== (int) $sempro['dosen_penguji1'] &&
            (int) $dataAkun['id'] !== (int) $sempro['dosen_penguji2']
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $proposal = $this->proposalModel->find($sempro['id_proposal']);

        if (!$proposal) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // $komentar = $this->request->getPost("komentar", FILTER_SANITIZE_SPECIAL_CHARS);
        $komentarInput = $this->request->getPost("komentar", FILTER_SANITIZE_SPECIAL_CHARS);

        $status = strtoupper(trim((string) $this->request->getPost('status')));

        $statusDiizinkan = ['DITERIMA', 'REVISI', 'DITOLAK'];

        if (!in_array($status, $statusDiizinkan, true)) {
            session()->setFlashdata('error', 'Status proposal tidak valid.');
            return redirect()->back();
        }

        $dataUpdate = [
            'status' => $status,
            'pembuat_komentar' => $dataAkun['id'],
        ];

        // LOGIKA PEMISAH KOLOM:
        // Cek apakah Dosen yang login adalah Penguji 1 atau Penguji 2?
        if ($dataAkun['id'] == $sempro['dosen_penguji1']) {
            // Dosen 1 mengisi kolom 'komentar' (lama)
            $dataUpdate['komentar'] = $komentarInput;
        }
        elseif ($dataAkun['id'] == $sempro['dosen_penguji2']) {
            // Dosen 2 mengisi kolom 'komentar_2' (baru)
            $dataUpdate['komentar_2'] = $komentarInput;
        }
        else {
            // Fallback: Jika admin/kaprodi yang edit, default ke kolom 1
            $dataUpdate['komentar'] = $komentarInput;
        }

        $this->proposalModel->update($sempro['id_proposal'], $dataUpdate);



        // $this->proposalModel->update($sempro['id_proposal'], [

        //     'komentar' => $komentar,

        //     'status' => $this->request->getPost("status"),

        //     'pembuat_komentar' => $dataAkun['id'],

        //     'jenis_skripsi' => $this->request->getPost("jenis_skripsi"),

        // ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Penilaian Seminar Proposal Berhasil", "text" => "Seminar Proposal berhasil dinilai!"]);

        return redirect()->to(base_url("dosen/pengujiSeminarProposal"));

    }













    public function bimbingan()
    {

        //autentikasi



        $dosen = $this->dosenModel->find(session()->get("user_session")['id']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $mahasiswaBimbingan = [];
        if ($currentSemester != null) {

            $mahasiswaBimbingan = $this->pembimbingModel->getAllMahasiswaBimbinganByKodeSemester($dosen['id'], $currentSemester['kode']);

            for ($i = 0; $i < count($mahasiswaBimbingan); $i++) {

                $idPembimbing = $mahasiswaBimbingan[$i]['id'];

                $hasilBimbingan = $this->catatanBimbinganModel->getWhere(['id_pembimbing' => $idPembimbing])->getResultArray();

                $mahasiswaBimbingan[$i]['jumlah_bimbingan'] = count($hasilBimbingan);

            }
        }

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            'title' => 'Mahasiswa Bimbingan',

            'mahasiswaBimbingan' => $mahasiswaBimbingan,

            'semesterList' => $allSemester,

        ];



        return view('dosen/bimbingan', $data);

    }



    public function detailBimbingan($idBimbingan)
    {

        //autentikasi





        $dosen = $this->dosenModel->find(session()->get("user_session")['id']);

        $dataPembimbing = $this->pembimbingModel->find($idBimbingan);
        if ($dataPembimbing == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($dataPembimbing['id_dosen'] != $dosen['id']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $lastSkripsi = $this->skripsiModel->find($dataPembimbing['id_skripsi']);
        if ($lastSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $semester = $this->semesterModel->find($lastSkripsi['kode_semester']);

        $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);
        if ($mahasiswa == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $catatanBimbingan = $this->catatanBimbinganModel->getWhere(['id_pembimbing' => $dataPembimbing['id']])->getResultArray();

        $data = [

            'title' => 'Detail Bimbingan',

            'mahasiswa' => $mahasiswa,

            'semester' => $semester,

            'catatanBimbingan' => $catatanBimbingan,

            'pembimbing' => $dataPembimbing,

        ];

        return view("dosen/detail_bimbingan", $data);

    }



    
public function setujuiBimbingan($idCatatan)
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    // Ambil catatan bimbingan
    $catatan = $this->catatanBimbinganModel->find($idCatatan);

    if (!$catatan) {
        return redirect()->back();
    }

    // Ambil data pembimbing
    $pembimbing = $this->pembimbingModel->find($catatan['id_pembimbing']);

    if (!$pembimbing) {
        return redirect()->back();
    }

    // Pastikan catatan milik dosen yang sedang login
    $idDosen = session()->get("user_session")['id'];

    if ((int) $pembimbing['id_dosen'] !== (int) $idDosen) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Ambil data mahasiswa dan dosen
    $skripsi = $this->skripsiModel->find($pembimbing['id_skripsi']);

    $mahasiswa = $skripsi
        ? $this->mahasiswaModel->find($skripsi['npm'])
        : null;

    $dosen = $this->dosenModel->find($idDosen);

    // Ubah status menjadi DISETUJUI
    $berhasil = $this->catatanBimbinganModel->update($idCatatan, [
        'status' => 'DISETUJUI',
    ]);

    if (!$berhasil) {
        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Catatan bimbingan gagal disetujui."
        ]);

        return redirect()->back();
    }

    // Kirim email kepada mahasiswa
    if ($mahasiswa && !empty($mahasiswa['email'])) {
        try {
            $email = \Config\Services::email();
            $email->clear(true);

            $email->setFrom(
                env('email.fromEmail'),
                env('email.fromName', 'Thesis-NG')
            );

            $email->setTo($mahasiswa['email']);
            $email->setSubject('Catatan Hasil Bimbingan Disetujui');

            $email->setMessage("
                <h3>Catatan Hasil Bimbingan Disetujui</h3>
                <p>Yth. <strong>" . esc($mahasiswa['nama']) . "</strong>,</p>
                <p>Catatan hasil bimbingan Anda telah
                <strong>DISETUJUI</strong> oleh dosen pembimbing.</p>
                <p><strong>Dosen Pembimbing:</strong> "
                . esc($dosen['nama'] ?? 'Dosen Pembimbing') .
                "</p>
                <p><strong>Tanggal Bimbingan:</strong> "
                . esc(date_format(
                    date_create($catatan['tanggal_bimbingan']),
                    'd-m-Y'
                )) .
                "</p>
                <p><strong>Materi Bimbingan:</strong><br>"
                . nl2br(esc($catatan['hasil_bimbingan'])) .
                "</p>
                <p>Silakan login ke sistem Thesis-NG untuk melihat
                status catatan bimbingan Anda.</p>
            ");

            if (!$email->send()) {
                log_message(
                    'error',
                    'Email persetujuan bimbingan gagal dikirim: '
                    . $email->printDebugger(['headers'])
                );
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Kesalahan email persetujuan bimbingan: '
                . $e->getMessage()
            );
        }
    } else {
        log_message(
            'warning',
            'Email mahasiswa tidak ditemukan untuk catatan ID: '
            . $idCatatan
        );
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Catatan Bimbingan Disetujui",
        "text" => "Catatan Bimbingan berhasil disetujui!"
    ]);

    return redirect()->back();
}


    
public function setujuiSemua($idPembimbing)
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    $pembimbing = $this->pembimbingModel->find($idPembimbing);

    if (!$pembimbing) {
        return redirect()->back();
    }

    $idDosen = session()->get("user_session")['id'];

    if ((int) $pembimbing['id_dosen'] !== (int) $idDosen) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $skripsi = $this->skripsiModel->find($pembimbing['id_skripsi']);
    $mahasiswa = $skripsi
        ? $this->mahasiswaModel->find($skripsi['npm'])
        : null;

    $dosen = $this->dosenModel->find($idDosen);

    // Ambil catatan sebelum status diperbarui
    $catatanList = $this->catatanBimbinganModel
        ->where('id_pembimbing', $idPembimbing)
        ->findAll();

    $this->catatanBimbinganModel->updateAllToDisetujui($idPembimbing);

    // Kirim satu email berisi seluruh catatan
    if ($mahasiswa && !empty($mahasiswa['email']) && !empty($catatanList)) {
        try {
            $isiCatatan = '';

            foreach ($catatanList as $catatan) {
                $isiCatatan .= "
                    <li>
                        <strong>Tanggal:</strong> "
                        . esc(date('d-m-Y', strtotime($catatan['tanggal_bimbingan']))) . "
                        <br><strong>Materi:</strong> "
                        . nl2br(esc($catatan['hasil_bimbingan'])) . "
                    </li>
                ";
            }

            $email = \Config\Services::email();
            $email->clear(true);

            $email->setFrom(
                env('email.fromEmail'),
                env('email.fromName', 'Thesis-NG')
            );

            $email->setTo($mahasiswa['email']);
            $email->setSubject('Semua Catatan Hasil Bimbingan Disetujui');

            $email->setMessage("
                <h3>Semua Catatan Hasil Bimbingan Disetujui</h3>
                <p>Yth. <strong>" . esc($mahasiswa['nama']) . "</strong>,</p>
                <p>Seluruh catatan hasil bimbingan Anda telah
                <strong>DISETUJUI</strong> oleh dosen pembimbing.</p>
                <p><strong>Dosen Pembimbing:</strong> "
                . esc($dosen['nama'] ?? 'Dosen Pembimbing') . "</p>
                <p><strong>Daftar Catatan:</strong></p>
                <ol>" . $isiCatatan . "</ol>
                <p>Silakan login ke sistem Thesis-NG untuk melihat status catatan Anda.</p>
            ");

            if (!$email->send()) {
                log_message('error', 'Email persetujuan semua bimbingan gagal: ' . $email->printDebugger(['headers']));
            }
        } catch (\Throwable $e) {
            log_message('error', 'Kesalahan email persetujuan semua bimbingan: ' . $e->getMessage());
        }
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Catatan Bimbingan Disetujui",
        "text" => "Semua Catatan Bimbingan berhasil disetujui!"
    ]);

    return redirect()->back();
}


    
public function tolakBimbingan($idCatatan)
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    // Ambil catatan bimbingan
    $catatan = $this->catatanBimbinganModel->find($idCatatan);

    if (!$catatan) {
        return redirect()->back();
    }

    // Ambil data pembimbing
    $pembimbing = $this->pembimbingModel->find($catatan['id_pembimbing']);

    if (!$pembimbing) {
        return redirect()->back();
    }

    // Pastikan catatan milik dosen yang sedang login
    $idDosen = session()->get("user_session")['id'];

    if ((int) $pembimbing['id_dosen'] !== (int) $idDosen) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Ambil data skripsi dan mahasiswa
    $skripsi = $this->skripsiModel->find($pembimbing['id_skripsi']);
    $mahasiswa = $skripsi
        ? $this->mahasiswaModel->find($skripsi['npm'])
        : null;

    // Ambil data dosen
    $dosen = $this->dosenModel->find($idDosen);

    // Ubah status catatan menjadi DITOLAK
    $berhasil = $this->catatanBimbinganModel->update($idCatatan, [
        'status' => 'DITOLAK',
    ]);

    if (!$berhasil) {
        session()->setFlashdata("message", [
            "icon" => "error",
            "title" => "Gagal",
            "text" => "Catatan bimbingan gagal ditolak."
        ]);

        return redirect()->back();
    }

    // Kirim email pemberitahuan kepada mahasiswa
    if ($mahasiswa && !empty($mahasiswa['email'])) {
        try {
            $email = \Config\Services::email();
            $email->clear(true);

            $email->setFrom(
                env('email.fromEmail'),
                env('email.fromName', 'Thesis-NG')
            );

            $email->setTo($mahasiswa['email']);
            $email->setSubject('Catatan Hasil Bimbingan Ditolak');

            $email->setMessage("
                <h3>Catatan Hasil Bimbingan Ditolak</h3>
                <p>Yth. <strong>" . esc($mahasiswa['nama']) . "</strong>,</p>
                <p>Catatan hasil bimbingan Anda telah
                <strong>DITOLAK</strong> oleh dosen pembimbing.</p>
                <p><strong>Dosen Pembimbing:</strong> "
                . esc($dosen['nama'] ?? 'Dosen Pembimbing') .
                "</p>
                <p><strong>Tanggal Bimbingan:</strong> "
                . esc(date_format(
                    date_create($catatan['tanggal_bimbingan']),
                    'd-m-Y'
                )) .
                "</p>
                <p><strong>Materi Bimbingan:</strong><br>"
                . nl2br(esc($catatan['hasil_bimbingan'])) .
                "</p>
                <p>Silakan login ke sistem Thesis-NG untuk memeriksa
                status catatan bimbingan Anda.</p>
            ");

            if (!$email->send()) {
                log_message(
                    'error',
                    'Email penolakan bimbingan gagal dikirim: '
                    . $email->printDebugger(['headers'])
                );
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Kesalahan email penolakan bimbingan: '
                . $e->getMessage()
            );
        }
    } else {
        log_message(
            'warning',
            'Email mahasiswa tidak ditemukan untuk catatan ID: '
            . $idCatatan
        );
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Catatan Bimbingan Ditolak",
        "text" => "Catatan Bimbingan berhasil ditolak!"
    ]);

    return redirect()->back();
}



    
public function tolakSemua($idPembimbing)
{
    if ($this->request->getMethod() != 'post') {
        return redirect()->back();
    }

    $pembimbing = $this->pembimbingModel->find($idPembimbing);

    if (!$pembimbing) {
        return redirect()->back();
    }

    $idDosen = session()->get("user_session")['id'];

    if ((int) $pembimbing['id_dosen'] !== (int) $idDosen) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $skripsi = $this->skripsiModel->find($pembimbing['id_skripsi']);
    $mahasiswa = $skripsi
        ? $this->mahasiswaModel->find($skripsi['npm'])
        : null;

    $dosen = $this->dosenModel->find($idDosen);

    // Ambil catatan sebelum status diperbarui
    $catatanList = $this->catatanBimbinganModel
        ->where('id_pembimbing', $idPembimbing)
        ->findAll();

    $this->catatanBimbinganModel->updateAllToDitolak($idPembimbing);

    // Kirim satu email berisi seluruh catatan
    if ($mahasiswa && !empty($mahasiswa['email']) && !empty($catatanList)) {
        try {
            $isiCatatan = '';

            foreach ($catatanList as $catatan) {
                $isiCatatan .= "
                    <li>
                        <strong>Tanggal:</strong> "
                        . esc(date('d-m-Y', strtotime($catatan['tanggal_bimbingan']))) . "
                        <br><strong>Materi:</strong> "
                        . nl2br(esc($catatan['hasil_bimbingan'])) . "
                    </li>
                ";
            }

            $email = \Config\Services::email();
            $email->clear(true);

            $email->setFrom(
                env('email.fromEmail'),
                env('email.fromName', 'Thesis-NG')
            );

            $email->setTo($mahasiswa['email']);
            $email->setSubject('Semua Catatan Hasil Bimbingan Ditolak');

            $email->setMessage("
                <h3>Semua Catatan Hasil Bimbingan Ditolak</h3>
                <p>Yth. <strong>" . esc($mahasiswa['nama']) . "</strong>,</p>
                <p>Seluruh catatan hasil bimbingan Anda telah
                <strong>DITOLAK</strong> oleh dosen pembimbing.</p>
                <p><strong>Dosen Pembimbing:</strong> "
                . esc($dosen['nama'] ?? 'Dosen Pembimbing') . "</p>
                <p><strong>Daftar Catatan:</strong></p>
                <ol>" . $isiCatatan . "</ol>
                <p>Silakan login ke sistem Thesis-NG untuk melihat status catatan Anda.</p>
            ");

            if (!$email->send()) {
                log_message('error', 'Email penolakan semua bimbingan gagal: ' . $email->printDebugger(['headers']));
            }
        } catch (\Throwable $e) {
            log_message('error', 'Kesalahan email penolakan semua bimbingan: ' . $e->getMessage());
        }
    }

    session()->setFlashdata("message", [
        "icon" => "success",
        "title" => "Catatan Bimbingan Ditolak",
        "text" => "Semua Catatan Bimbingan berhasil ditolak!"
    ]);

    return redirect()->back();
}











    public function pengujiSeminarPrasidang()
    {

        //autentikasi





        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        $dosen = $this->dosenModel->getDosenByProdi($dataAkun['id_prodi']);

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $seminarPrasidang = [];
        if ($currentSemester != null)
            $seminarPrasidang = $this->seminarPrasidangModel->getSeminarPrasidangByDosenAndKodeSemester($dataAkun['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            'title' => 'Jadwal Seminar Prasidang',

            'dosen' => $dosen,

            'seminarPrasidang' => $seminarPrasidang,

            'semesterList' => $allSemester,

        ];



        return view("dosen/penguji_seminar_prasidang", $data);

    }



    public function reviewSeminarPrasidang($idSeminarPrasidang)
    {

        //autentikasi





        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        $detailSeminarPrasidang = $this->seminarPrasidangModel->getDetailSeminarPrasidangById($idSeminarPrasidang);

        //dd($detailSeminarPrasidang);

        if (count($detailSeminarPrasidang) == 0) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        }







        $data = [

            'title' => 'Review Seminar Prasidang',

            'dataAkun' => $dataAkun,

            'detailSeminarPrasidang' => $detailSeminarPrasidang[0]

        ];



        return view("dosen/review_seminar_prasidang", $data);

    }



    public function komentariSeminarPrasidang($idSeminarPrasidang)
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $komentar = $this->request->getPost("komentar", FILTER_SANITIZE_SPECIAL_CHARS);

        $status = $this->request->getPost("status");

        $rekomendasi_nilai = $this->request->getPost("rekomendasi_nilai");

        if ($status == 'TIDAK LAYAK SIDANG') {

            $npm = $this->request->getPost("npm");

            $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

            if ($lastSkripsi['jumlah_penolakan_sidang'] == (BATAS_PENGULANGAN_SEMINAR - 1) && $status == 'TIDAK LAYAK SIDANG') {
                $this->skripsiModel->update($lastSkripsi['id'], [
                    'status' => 'TIDAK LULUS',
                    'jumlah_penolakan_sidang' => $lastSkripsi['jumlah_penolakan_sidang'] + 1,
                    'tanggal_selesai_skripsi' => date_format(Time::now('Asia/Jakarta', 'en_us'), 'Y-m-d H:i:s'),
                ]);
            } else {
                $this->skripsiModel->update($lastSkripsi['id'], [
                    'jumlah_penolakan_sidang' => $lastSkripsi['jumlah_penolakan_sidang'] + 1,
                ]);
            }
        }

        $this->seminarPrasidangModel->update($idSeminarPrasidang, [

            'komentar_reviewer' => $komentar,

            'status' => $status,

            'rekomendasi_nilai' => $rekomendasi_nilai,

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Hasil Review Seminar Prasidang Terkirim", "text" => "Hasil Review telah terkirim kepada mahasiswa"]);

        return redirect()->to(base_url("dosen/pengujiSeminarPrasidang"));

    }













    public function pengujiSidangSkripsi()
    {

        //autentikasi



        $userSession = session()->get("user_session");
        $role = $userSession['roles'][0] ?? '';

        if ($role == "dosen" || $role == "dospem eksternal") {
            $dataAkun = $this->dosenModel->find($userSession['id']);
        } else {
            $dataAkun = $this->klienModel->find($userSession['id']);
        }

        // Identifikasi program studi untuk memisahkan alur PDSI dan TI.
        // Klien tidak memiliki identitas program studi dosen.
        $inisialProdi = '';
        if (($role == "dosen" || $role == "dospem eksternal") && !empty($dataAkun['id_prodi'])) {
            $prodi = $this->prodiModel->find($dataAkun['id_prodi']);
            $inisialProdi = strtolower(trim($prodi['inisial'] ?? ''));
        }

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $sidangSkripsi = [];
        if ($currentSemester != null) {
            $sidangSkripsi = $this->sidangSkripsiModel->getSidangSkripsiByDosenOrKlienAndKodeSemester(
                $dataAkun['id'],
                $currentSemester['kode']
            );
        }

        /*
         * Status lama di model hanya memeriksa tabel penilaian_sidang dan
         * penilaian_sidang_new. Rubrik dinamis menyimpan nilai pada
         * penilaian_sidang_detail, sehingga perlu ikut diperiksa.
         * Jika minimal satu kriteria sudah tersimpan oleh penilai yang login,
         * status pada daftar harus menjadi "Sudah dinilai".
         */
        $dbStatusNilai = \Config\Database::connect();

        if ($dbStatusNilai->tableExists('penilaian_sidang_detail')) {
            foreach ($sidangSkripsi as &$itemSidang) {
                $jumlahNilaiDinamis = $dbStatusNilai
                    ->table('penilaian_sidang_detail')
                    ->where('id_sidang_skripsi', (int) $itemSidang['id'])
                    ->where('id_penilai', (int) $dataAkun['id'])
                    ->countAllResults();

                if ($jumlahNilaiDinamis > 0) {
                    // Nilai non-null menandakan penilai ini sudah mengisi rubrik.
                    $itemSidang['status_nilai'] = 0;
                }
            }
            unset($itemSidang);
        }

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

       
        
$daftarRubrikAktif = [];

if (
    ($role === 'dosen' || $role === 'dospem eksternal') &&
    !empty($dataAkun['id_prodi'])
) {
    $db = \Config\Database::connect();

    $daftarRubrikAktif = $db->table('rubrik_penilaian rp')
        ->select([
            'rp.id_rubrik',
            'rp.nama_rubrik',
            'rp.deskripsi',
            'rp.id_jenis_tugas_akhir',
            'jta.nama_jenis_tugas_akhir',
            'jta.id_prodi',
            'rv.id_versi',
            'rv.nomor_versi'
        ])
        ->join(
            'jenis_tugas_akhir jta',
            'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir'
        )
        ->join(
            'rubrik_versi rv',
            'rv.id_rubrik = rp.id_rubrik'
        )
        // Prodi diambil dari tabel jenis_tugas_akhir
        ->where('jta.id_prodi', (int) $dataAkun['id_prodi'])
        // Jenis tugas akhir harus aktif
        ->where('jta.status', 'aktif')
        // Versi rubrik harus aktif
        ->where('rv.status', 'aktif')
        ->orderBy('jta.id_jenis_tugas_akhir', 'ASC')
        ->orderBy('rv.nomor_versi', 'DESC')
        ->get()
        ->getResultArray();
}

        $data = [

            'title' => 'Jadwal Sidang Skripsi',

            'sidangSkripsi' => $sidangSkripsi,

            'dataAkun' => $dataAkun,

            'semesterList' => $allSemester,

            'role' => $role,

            'inisialProdi' => $inisialProdi,

            'daftarRubrikAktif' => $daftarRubrikAktif,

        ];



        return view("dosen/penguji_sidang_skripsi", $data);

    }



    public function penilaianSidangSkripsi($idSidangSkripsi)
    {

        //autentikasi





        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        $detailSidangSkripsi = $this->sidangSkripsiModel->getDetailSidangSkripsiById($idSidangSkripsi);

        if (count($detailSidangSkripsi) == 0) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        }







        $nilaiSidang = $this->penilaianSidangModel->getWhere([

            'id_sidang_skripsi' => $idSidangSkripsi,

            'id_dosen' => $dataAkun['id'],

        ])->getResultArray();



        $statusPenampilanNilai = $this->penilaianSidangModel->getStatusPenampilanNilai($idSidangSkripsi);


        $data = [

            'title' => 'Penilaian Sidang Skripsi',

            'dataAkun' => $dataAkun,

            'detailSidangSkripsi' => $detailSidangSkripsi[0],

            'nilaiSidang' => $nilaiSidang,

            'statusPenampilanNilai' => $statusPenampilanNilai,

        ];



        return view("dosen/penilaian_sidang_skripsi", $data);

    }



    public function insertNilaiSidangSkripsi()
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $idSidangSkripsi = $this->request->getPost("idSidangSkripsi");



        $detailSidangSkripsi = $this->sidangSkripsiModel->getDetailSidangSkripsiById($idSidangSkripsi);

        if (count($detailSidangSkripsi) == 0) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        }



        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);







        $idDosen = $this->request->getPost("idDosen");

        $nilai_1 = $this->request->getPost("nilai_1");

        $nilai_2 = $this->request->getPost("nilai_2");

        $nilai_3 = $this->request->getPost("nilai_3");

        $nilai_4 = $this->request->getPost("nilai_4");

        $nilai_5 = $this->request->getPost("nilai_5");

        $nilai_6 = $this->request->getPost("nilai_6");

        $nilai_7 = $this->request->getPost("nilai_7");

        $nilai_8 = $this->request->getPost("nilai_8");

        $nilai_9 = $this->request->getPost("nilai_9");

        $nilai_10 = $this->request->getPost("nilai_10");

        $nilai_11 = $this->request->getPost("nilai_11");

        $nilai_12 = $this->request->getPost("nilai_12");

        $nilai_akhir = $this->request->getPost("nilai_akhir");

        $grade = $this->request->getPost("grade");

        $status = $this->request->getPost("status");

        $tunda_nilai = $this->request->getPost("tundaNilai");



        $this->penilaianSidangModel->insert([

            'id_dosen' => $idDosen,

            'id_sidang_skripsi' => $idSidangSkripsi,

            'nilai_1' => $nilai_1,

            'nilai_2' => $nilai_2,

            'nilai_3' => $nilai_3,

            'nilai_4' => $nilai_4,

            'nilai_5' => $nilai_5,

            'nilai_6' => $nilai_6,

            'nilai_7' => $nilai_7,

            'nilai_8' => $nilai_8,

            'nilai_9' => $nilai_9,

            'nilai_10' => $nilai_10,

            'nilai_11' => $nilai_11,

            'nilai_12' => $nilai_12,

            'nilai_akhir' => $nilai_akhir,

            'grade' => $grade,

            'status' => $status,

            'tunda_nilai' => $tunda_nilai != null ? 'YA' : 'TIDAK',

        ]);



        $this->perbaruiStatusKelulusan($idSidangSkripsi);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Beri Penilaian Sidang Berhasil", "text" => "Penilaian Sidang Skripsi telah berhasil disimpan"]);

        return redirect()->back();

    }



    public function updateNilaiSidangSkripsi()
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $idPenilaianSidang = $this->request->getPost("idPenilaianSidang");

        $idSidangSkripsi = $this->request->getPost("idSidangSkripsi");

        $idDosen = $this->request->getPost("idDosen");

        $nilai_1 = $this->request->getPost("nilai_1");

        $nilai_2 = $this->request->getPost("nilai_2");

        $nilai_3 = $this->request->getPost("nilai_3");

        $nilai_4 = $this->request->getPost("nilai_4");

        $nilai_5 = $this->request->getPost("nilai_5");

        $nilai_6 = $this->request->getPost("nilai_6");

        $nilai_7 = $this->request->getPost("nilai_7");

        $nilai_8 = $this->request->getPost("nilai_8");

        $nilai_9 = $this->request->getPost("nilai_9");

        $nilai_10 = $this->request->getPost("nilai_10");

        $nilai_11 = $this->request->getPost("nilai_11");

        $nilai_12 = $this->request->getPost("nilai_12");

        $nilai_akhir = $this->request->getPost("nilai_akhir");

        $grade = $this->request->getPost("grade");

        $status = $this->request->getPost("status");

        $tunda_nilai = $this->request->getPost("tundaNilai");



        $this->penilaianSidangModel->update($idPenilaianSidang, [

            'id_dosen' => $idDosen,

            'id_sidang_skripsi' => $idSidangSkripsi,

            'nilai_1' => $nilai_1,

            'nilai_2' => $nilai_2,

            'nilai_3' => $nilai_3,

            'nilai_4' => $nilai_4,

            'nilai_5' => $nilai_5,

            'nilai_6' => $nilai_6,

            'nilai_7' => $nilai_7,

            'nilai_8' => $nilai_8,

            'nilai_9' => $nilai_9,

            'nilai_10' => $nilai_10,

            'nilai_11' => $nilai_11,

            'nilai_12' => $nilai_12,

            'nilai_akhir' => $nilai_akhir,

            'grade' => $grade,

            'status' => $status,

            'tunda_nilai' => $tunda_nilai != null ? 'YA' : 'TIDAK',

        ]);



        $this->perbaruiStatusKelulusan($idSidangSkripsi);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Beri Penilaian Sidang Berhasil", "text" => "Penilaian Sidang Skripsi telah berhasil disimpan"]);

        return redirect()->back();

    }



    public function perbaruiStatusKelulusan($idSidangSkripsi)
    {

        $sidangSkripsi = $this->sidangSkripsiModel->find($idSidangSkripsi);

        if ($sidangSkripsi == null) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();

        }



        $lastSkripsi = $this->skripsiModel->find($sidangSkripsi['id_skripsi']);



        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);

        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);

        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);

        $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);



        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();



        //set data kelulusan

        if (count($nilaiPembimbing1) == 1 && ($pembimbingIlmu2[0]['id_dosen'] == null || ($pembimbingIlmu2[0]['id_dosen'] != null && count($nilaiPembimbing2) == 1)) && count($nilaiPembimbingAgama) == 1 && count($nilaiPenguji) == 1) {

            $jumlah = 0.0;

            $total_nilai = 0.0;



            //jika punya pembimbing 2

            if ($pembimbingIlmu2[0]['id_dosen'] != null) {

                $jumlah = floatval($nilaiPembimbing1[0]['nilai_akhir']) + floatval($nilaiPembimbing2[0]['nilai_akhir']) + floatval($nilaiPembimbingAgama[0]['nilai_akhir']) + floatval($nilaiPenguji[0]['nilai_akhir']);

                $total_nilai = (float) $jumlah / (float) 4;

            } //jika gak punya pembimbing 2 
            else if ($pembimbingIlmu2[0]['id_dosen'] == null) {

                $jumlah = floatval($nilaiPembimbing1[0]['nilai_akhir']) + floatval($nilaiPembimbingAgama[0]['nilai_akhir']) + floatval($nilaiPenguji[0]['nilai_akhir']);

                $total_nilai = (float) $jumlah / (float) 3;

            }



            $grade = "";



            if ($total_nilai >= 3.76) {

                $grade = "A";

            } else if ($total_nilai >= 3.51) {

                $grade = "A-";

            } else if ($total_nilai >= 3.10) {

                $grade = "B+";

            } else if ($total_nilai >= 2.76) {

                $grade = "B";

            }



            $status = "";



            if ($total_nilai >= 2.76) {

                $status = 'LULUS';

            } else {

                $status = 'TIDAK LULUS';

            }



            //update sidang skripsi

            $this->sidangSkripsiModel->update($idSidangSkripsi, [

                'total_nilai' => $total_nilai,

                'grade' => $grade,

                'status' => $status,

            ]);

            $sidangSkripsi = $this->sidangSkripsiModel->find($idSidangSkripsi);



            //update skripsi

            $this->skripsiModel->update($lastSkripsi['id'], [

                'status' => $status,

            ]);

        }

    }





    
/**
     * Membuka formulir PDSI berdasarkan pilihan rubrik pada modal.
     */
    public function pilihRubrikPenilaian($idSidangSkripsi, $jenisRubrik)
    {
        if (!$this->authenticate(["dosen", "dospem eksternal", "klien"])) {
            return redirect()->to(base_url("unauthorized.php"));
        }

        $detailSidangSkripsi = $this->sidangSkripsiModel
            ->getDetailSidangSkripsiById($idSidangSkripsi);

        if (empty($detailSidangSkripsi)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();
        $mahasiswaSidang = $db->table('sidang_skripsi ss')
            ->select('m.id_prodi')
            ->join('skripsi s', 's.id = ss.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->where('ss.id', $idSidangSkripsi)
            ->get()->getRowArray();

        $idProdiMahasiswa = (int) ($mahasiswaSidang['id_prodi'] ?? 0);
        $slug = static function ($value) {
            $value = strtolower(trim((string) $value));
            $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
            return trim($value, '-');
        };

        $jenis = null;
        $daftarJenis = $db->table('jenis_tugas_akhir')
            ->where('id_prodi', $idProdiMahasiswa)
            ->where('status', 'aktif')
            ->get()->getResultArray();

        foreach ($daftarJenis as $item) {
            // URL dari halaman jadwal sekarang mengirim ID jenis tugas akhir.
            // Pencocokan slug tetap disediakan untuk kompatibilitas URL lama.
            $cocokId = ctype_digit((string) $jenisRubrik)
                && (int) $item['id_jenis_tugas_akhir'] === (int) $jenisRubrik;

            $cocokSlug = $slug($item['nama_jenis_tugas_akhir']) === $slug($jenisRubrik);

            if ($cocokId || $cocokSlug) {
                $jenis = $item;
                break;
            }
        }

        if (!$jenis) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $userSession = session()->get("user_session");
        $role = strtolower((string) ($userSession["roles"][0] ?? ""));
        $idPenilai = (int) ($userSession["id"] ?? 0);
        $dataAkun = ($role === "klien")
            ? $this->klienModel->find($idPenilai)
            : $this->dosenModel->find($idPenilai);

        if (!$dataAkun) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $detail = $detailSidangSkripsi[0];
        $peran = null;

        if ($role === "klien" && (int) ($detail["id_klien"] ?? 0) === $idPenilai) {
            $peran = "Klien";
        } elseif ((int) ($detail["id_pembimbing1"] ?? 0) === $idPenilai) {
            $peran = "Pembimbing Ilmu 1";
        } elseif ((int) ($detail["id_pembimbing2"] ?? 0) === $idPenilai) {
            $peran = "Pembimbing Ilmu 2";
        } elseif ((int) ($detail["id_pembimbing_agama"] ?? 0) === $idPenilai) {
            $peran = "Pembimbing Agama";
        } elseif ((int) ($detail["dosen_penguji"] ?? 0) === $idPenilai) {
            $peran = "Penguji";
        }

        if ($peran === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->penilaianSidangNonProyek(
            $idSidangSkripsi,
            $detailSidangSkripsi,
            (int) $jenis['id_jenis_tugas_akhir'],
            $peran
        );
    }

    public function penilaianSidangSkripsiN($idSidangSkripsi)
{
    $detailSidangSkripsi = $this->sidangSkripsiModel
        ->getDetailSidangSkripsiById($idSidangSkripsi);

    if (empty($detailSidangSkripsi)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Jalur khusus Teknik Informatika. Jalur PDSI dan PI tetap memakai
    // proses lama tanpa perubahan.
    $detailAwal = $detailSidangSkripsi[0];
    $inisialAwal = strtolower(trim((string) ($detailAwal['inisial_prodi'] ?? '')));
    if ($inisialAwal === '' && !empty($detailAwal['id_prodi'])) {
        $prodiAwal = $this->prodiModel->find($detailAwal['id_prodi']);
        $inisialAwal = strtolower(trim((string) ($prodiAwal['inisial'] ?? '')));
    }
    if ($inisialAwal === 'ti') {
        return $this->penilaianTiDinamis($idSidangSkripsi, $detailAwal);
    }

    // Ambil data sidang berdasarkan ID
    $sidangSkripsi = $this->sidangSkripsiModel->find($idSidangSkripsi);

    if (!$sidangSkripsi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // Ambil jenis skripsi dari tabel skripsi
    $skripsi = $this->skripsiModel->find($sidangSkripsi['id_skripsi']);

    if (!$skripsi || !isset($skripsi['jenis'])) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    if (strtoupper(trim($skripsi['jenis'])) == 'SKRIPSI REGULER') {
        return $this->penilaianSidangNonProyek(
            $idSidangSkripsi,
            $detailSidangSkripsi
        );
    } else {
        return $this->penilaianSidangProyek(
            $idSidangSkripsi,
            $detailSidangSkripsi
        );
    }
}


    
private function penilaianSidangNonProyek(
    $idSidangSkripsi,
    $detailSidangSkripsi,
    $jenisRubrik = null,
    $peran = null
) {
    $userSession = session()->get('user_session');
    $role = strtolower((string) ($userSession['roles'][0] ?? ''));
    $idPenilai = (int) ($userSession['id'] ?? 0);

    $dataAkun = ($role === 'klien')
        ? $this->klienModel->find($idPenilai)
        : $this->dosenModel->find($idPenilai);

    if (!$dataAkun || empty($detailSidangSkripsi)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $detail = $detailSidangSkripsi[0];

    // Dokumen persyaratan sidang disimpan di tabel pengajuan_sidang,
    // bukan di tabel skripsi. Ambil pengajuan terbaru untuk skripsi ini.
    $db = \Config\Database::connect();
    $dokumenMahasiswa = $db->table('sidang_skripsi ss')
        ->select('ps.file_draft_final, ps.file_form_bimbingan, ps.file_persyaratan_sidang')
        ->join('skripsi s', 's.id = ss.id_skripsi')
        ->join('pengajuan_sidang ps', 'ps.id_skripsi = s.id', 'left')
        ->where('ss.id', (int) $idSidangSkripsi)
        ->orderBy('ps.tanggal_pengajuan', 'DESC')
        ->orderBy('ps.id', 'DESC')
        ->get()
        ->getRowArray();

    if ($dokumenMahasiswa) {
        $detail = array_merge($detail, $dokumenMahasiswa);
    }

    if ($peran === null) {
        if ($role === 'klien' &&
            (int) ($detail['id_klien'] ?? 0) === $idPenilai) {
            $peran = 'Klien';
        } elseif ((int) ($detail['id_pembimbing1'] ?? 0) === $idPenilai) {
            $peran = 'Pembimbing Ilmu 1';
        } elseif ((int) ($detail['id_pembimbing2'] ?? 0) === $idPenilai) {
            $peran = 'Pembimbing Ilmu 2';
        } elseif ((int) ($detail['id_pembimbing_agama'] ?? 0) === $idPenilai) {
            $peran = 'Pembimbing Agama';
        } elseif ((int) ($detail['dosen_penguji'] ?? 0) === $idPenilai) {
            $peran = 'Penguji';
        } else {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    $statusPenampilanNilai =
        $this->penilaianSidangModel
            ->getStatusPenampilanNilai($idSidangSkripsi);

    $db = \Config\Database::connect();

$mahasiswaSidang = $db->table('sidang_skripsi ss')
    ->select('m.id_prodi, m.npm, m.nama')
    ->join('skripsi s', 's.id = ss.id_skripsi')
    ->join('mahasiswa m', 'm.npm = s.npm')
    ->where('ss.id', $idSidangSkripsi)
    ->get()
    ->getRowArray();

if (!$mahasiswaSidang || empty($mahasiswaSidang['id_prodi'])) {
    throw new \RuntimeException(
        'Data prodi mahasiswa tidak ditemukan.'
    );
}

$idProdi = (int) $mahasiswaSidang['id_prodi'];

    $rubrikPdsi = $this->getRubrikPdsiDinamis(
        $idProdi,
        $idSidangSkripsi,
        $idPenilai,
        $peran,
        $jenisRubrik
    );

    $namaJenisTugasAkhir = $db->table('rubrik_penilaian')
    ->select('nama_rubrik')
    ->where('id_rubrik', $rubrikPdsi['id_rubrik'] ?? 0)
    ->get()
    ->getRowArray()['nama_rubrik'] ?? 'Tugas Akhir';

    return view('dosen/penilaian_sidang_pdsi', [
        'title' => 'Penilaian Sidang',
        'dataAkun' => $dataAkun,
        'detailSidangSkripsi' => $detail,
        'peranPenilai' => $peran,
        'jenisRubrik' => $namaJenisTugasAkhir,
        'idJenisTugasAkhir' => $rubrikPdsi['idJenisTugasAkhir'],
        'idVersi' => $rubrikPdsi['idVersi'],
        'kelompokDinamis' => $rubrikPdsi['kelompok'],
        'tingkatRubrik' => $rubrikPdsi['tingkat'],
        'nilaiMap' => $rubrikPdsi['nilaiMap'],
        'konversi' => $rubrikPdsi['konversi'],
    ]);
}





private function penilaianTiDinamis($idSidangSkripsi, array $detail)
{
    $db = \Config\Database::connect();

    /*
     * Ambil dokumen dari pengajuan_sidang berdasarkan ID skripsi sidang.
     * Query sebelumnya memakai JOIN berantai dari sidang_skripsi sehingga
     * data dokumen bisa tidak terbaca apabila detail JOIN tidak membawa
     * relasi yang diharapkan. Ambil ID skripsi secara langsung dari sidang,
     * lalu cari pengajuan terbarunya.
     */
    $sidangDokumen = $this->sidangSkripsiModel->find((int) $idSidangSkripsi);
    $idSkripsiDokumen = (int) (
        $detail['id_skripsi']
        ?? $sidangDokumen['id_skripsi']
        ?? 0
    );

    $dokumenMahasiswa = [
        'file_draft_final' => null,
        'file_form_bimbingan' => null,
        'file_persyaratan_sidang' => null,
    ];

    if ($idSkripsiDokumen > 0 && $db->tableExists('pengajuan_sidang')) {
        $pengajuanTerbaru = $db->table('pengajuan_sidang')
            ->select('file_draft_final, file_form_bimbingan, file_persyaratan_sidang')
            ->where('id_skripsi', $idSkripsiDokumen)
            ->orderBy('tanggal_pengajuan', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if ($pengajuanTerbaru) {
            $dokumenMahasiswa = array_merge(
                $dokumenMahasiswa,
                $pengajuanTerbaru
            );
        }
    }

    // Pastikan ketiga field tersedia pada data detail yang dikirim ke view.
    $detail = array_merge($detail, $dokumenMahasiswa);

    $session = session()->get('user_session') ?? [];
    $roleLogin = strtolower((string) ($session['roles'][0] ?? ''));
    $idLogin = (int) ($session['id'] ?? 0);

    $peran = null;
    $akun = null;

    if ($roleLogin === 'klien' && (int) ($detail['id_klien'] ?? 0) === $idLogin) {
        $peran = 'Klien';
        $akun = $this->klienModel->find($idLogin);
    } else {
        $akun = $this->dosenModel->find($idLogin);
        if ((int) ($detail['id_pembimbing1'] ?? 0) === $idLogin) {
            $peran = 'Pembimbing Ilmu 1';
        } elseif ((int) ($detail['id_pembimbing2'] ?? 0) === $idLogin) {
            $peran = 'Pembimbing Ilmu 2';
        } elseif ((int) ($detail['id_pembimbing_agama'] ?? 0) === $idLogin) {
            $peran = 'Pembimbing Agama';
        } elseif ((int) ($detail['dosen_penguji'] ?? 0) === $idLogin) {
            $peran = 'Penguji';
        }
    }

    if (!$akun || !$peran) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $mahasiswaSidang = $db->table('sidang_skripsi ss')
            ->select('m.id_prodi, m.npm, m.nama, s.id_bidang')
            ->join('skripsi s', 's.id = ss.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->where('ss.id', (int) $idSidangSkripsi)
            ->get()
            ->getRowArray();

    if (!$mahasiswaSidang || empty($mahasiswaSidang['id_prodi'])) {
        throw new \RuntimeException('Data mahasiswa/prodi pada sidang tidak ditemukan.');
    }

        if (!empty($mahasiswaSidang['id_bidang'])) {
        $dataBidang = $this->bidangModel->find(
            (int) $mahasiswaSidang['id_bidang']
        );

        $detail['nama_bidang'] = $dataBidang['nama'] ?? '-';
    } else {
        $detail['nama_bidang'] = '-';
    }

    $slug = strtolower(trim((string) $this->request->getGet('rubrik')));
    $slug = trim(preg_replace('/[^a-z0-9]+/i', '-', $slug), '-');

    // Samakan slug URL dengan nama jenis tugas akhir yang tersimpan di database.
    $slugAlias = [
        'publikasi-ilmiah' => 'publikasi',
        'publikasi-ilmiah-ti' => 'publikasi',
        'proyek' => 'proyek-akhir',
    ];
    $slugCari = $slugAlias[$slug] ?? $slug;

    $jenisList = $db->table('jenis_tugas_akhir')
        ->where('id_prodi', (int) $mahasiswaSidang['id_prodi'])
        ->where('status', 'aktif')
        ->get()->getResultArray();

    $jenisDipilih = null;
    $idJenisDariUrl = ctype_digit($slug) ? (int) $slug : 0;

    foreach ($jenisList as $jenis) {
        $namaSlug = strtolower(trim((string) ($jenis['nama_jenis_tugas_akhir'] ?? '')));
        $namaSlug = trim(preg_replace('/[^a-z0-9]+/i', '-', $namaSlug), '-');

        $cocokId = $idJenisDariUrl > 0
            && (int) ($jenis['id_jenis_tugas_akhir'] ?? 0) === $idJenisDariUrl;

        $cocokSlug = $slugCari === ''
            || $namaSlug === $slugCari
            || strpos($namaSlug, $slugCari) !== false
            || ($slug === 'publikasi-ilmiah' && $namaSlug === 'publikasi')
            || ($slug === 'proyek' && $namaSlug === 'proyek-akhir');

        if ($cocokId || $cocokSlug) {
            $jenisDipilih = $jenis;
            if ($idJenisDariUrl > 0 || $slugCari !== '') {
                break;
            }
        }
    }

    if (!$jenisDipilih) {
        throw new \RuntimeException('Jenis tugas akhir tidak ditemukan atau belum aktif.');
    }

    $detail['jenis_skripsi'] = $jenisDipilih['nama_jenis_tugas_akhir'];

    $rubrik = $this->getRubrikTiDinamis(
        (int) $jenisDipilih['id_jenis_tugas_akhir'],
        (int) $idSidangSkripsi,
        $idLogin,
        $peran
    );

    // Bobot per peran dihitung dari total bobot kelompok yang ditetapkan Kaprodi.
    $kelompokPeran = $db->table('rubrik_kelompok rk')
        ->select('rk.id_kelompok, rk.bobot, rkp.peran_penilai')
        ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok')
        ->where('rk.id_versi', (int) $rubrik['idVersi'])
        ->orderBy('rk.urutan', 'ASC')
        ->get()->getResultArray();

    $bobotPeran = [];
    foreach ($kelompokPeran as $item) {
        $namaPeran = trim((string) $item['peran_penilai']);
        if ($namaPeran === '') {
            continue;
        }
        $bobotPeran[$namaPeran] = ($bobotPeran[$namaPeran] ?? 0)
            + (float) ($item['bobot'] ?? 0);
    }

    // Bobot Pembimbing Ilmu adalah bobot gabungan 35%, dibagi rata untuk dua pembimbing.
    // Nilai per pembimbing tetap direkap sendiri-sendiri, tetapi kontribusinya masing-masing 17,5%.
    foreach (['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2'] as $peranPembimbing) {
        if (isset($bobotPeran[$peranPembimbing])) {
            $bobotPeran[$peranPembimbing] = (float) $bobotPeran[$peranPembimbing] / 2;
        }
    }

    // Rekap nilai tiap peran memakai bobot kelompok dan nilai yang benar-benar tersimpan.
    $rekapPeran = [];
    foreach ($bobotPeran as $namaPeran => $totalBobotPeran) {
        $dataKelompokPeran = $db->table('rubrik_kelompok rk')
            ->select('rk.id_kelompok, rk.bobot, COUNT(DISTINCT kr.id_kriteria) AS jumlah_kriteria, COUNT(DISTINCT psd.id_kriteria) AS jumlah_dinilai, AVG(psd.nilai) AS rata_kelompok')
            ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok')
            ->join('rubrik_kriteria kr', 'kr.id_kelompok = rk.id_kelompok')
            ->join(
                'penilaian_sidang_detail psd',
                'psd.id_kriteria = kr.id_kriteria'
                    . ' AND psd.id_sidang_skripsi = ' . (int) $idSidangSkripsi
                    . ' AND psd.id_versi = ' . (int) $rubrik['idVersi']
                    . ' AND psd.peran_penilai = ' . $db->escape($namaPeran),
                'left'
            )
            ->where('rk.id_versi', (int) $rubrik['idVersi'])
            ->where('rkp.peran_penilai', $namaPeran)
            ->groupBy('rk.id_kelompok, rk.bobot')
            ->get()->getResultArray();

        $jumlahBobotTerisi = 0;
        $totalKontribusi = 0;
        $lengkap = count($dataKelompokPeran) > 0;

        foreach ($dataKelompokPeran as $kelompok) {
            $jumlahKriteria = (int) ($kelompok['jumlah_kriteria'] ?? 0);
            $jumlahDinilai = (int) ($kelompok['jumlah_dinilai'] ?? 0);
            $bobotKelompok = (float) ($kelompok['bobot'] ?? 0);

            if ($jumlahKriteria === 0 || $jumlahDinilai < $jumlahKriteria || $kelompok['rata_kelompok'] === null) {
                $lengkap = false;
                continue;
            }

            $totalKontribusi += (float) $kelompok['rata_kelompok'] * $bobotKelompok;
            $jumlahBobotTerisi += $bobotKelompok;
        }

        $rekapPeran[$namaPeran] = ($lengkap && $jumlahBobotTerisi > 0)
            ? $totalKontribusi / $jumlahBobotTerisi
            : null;
    }

    $detail['semester_sidang'] = $detail['semester_sidang'] ?? $detail['semester'] ?? null;

    // Tentukan view dari nama jenis tugas akhir hasil database, bukan dari
    // parameter URL. Parameter ?rubrik=2 adalah ID, bukan slug 'proyek-akhir'.
    $slugJenisDipilih = strtolower(trim((string) ($jenisDipilih['nama_jenis_tugas_akhir'] ?? '')));
    $slugJenisDipilih = trim(preg_replace('/[^a-z0-9]+/i', '-', $slugJenisDipilih), '-');

    if ($peran === 'Penguji') {
        // Tiga jenis tugas akhir bawaan tetap memakai view lama.
        // Jenis tugas akhir tambahan dari Kaprodi memakai form TI dinamis.
        if ($slugJenisDipilih === 'skripsi') {
            $viewPenilaianTi = 'dosen/ti_penguji_ilmu/skripsi';
        } elseif (in_array($slugJenisDipilih, ['proyek-akhir', 'proyek'], true)) {
            $viewPenilaianTi = 'dosen/ti_penguji_ilmu/proyek';
        } elseif (in_array($slugJenisDipilih, ['publikasi', 'publikasi-ilmiah'], true)) {
            $viewPenilaianTi = 'dosen/ti_penguji_ilmu/publikasi';
        } else {
            // Contoh: Proyek Tim atau jenis baru lainnya.
            $viewPenilaianTi = 'dosen/penilaian_ti/form_penguji';
        }
    } elseif (in_array($peran, ['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2'], true)) {
        // Pembimbing Ilmu menggunakan view khusus berdasarkan jenis tugas akhir.
        // Ini memastikan Proyek Akhir memanggil view yang sedang dikerjakan:
        // app/Views/dosen/ti_pembimbing_proyek/proyek.php
        if ($slugJenisDipilih === 'skripsi') {
            $viewPenilaianTi = 'dosen/ti_pembimbing_proyek/skripsi';
        } elseif (in_array($slugJenisDipilih, ['proyek-akhir', 'proyek'], true)) {
            $viewPenilaianTi = 'dosen/ti_pembimbing_proyek/proyek';
        } elseif (in_array($slugJenisDipilih, ['publikasi', 'publikasi-ilmiah'], true)) {
            $viewPenilaianTi = 'dosen/ti_pembimbing_proyek/publikasi';
        } else {
            // Jenis tugas akhir tambahan tetap memakai form pembimbing dinamis umum.
            $viewPenilaianTi = 'dosen/penilaian_ti/form_pembimbing_ilmu';
        }
    } elseif ($peran === 'Klien') {
        // Klien TI memakai view khusus berdasarkan jenis tugas akhir.
        if (in_array($slugJenisDipilih, ['proyek-akhir', 'proyek'], true)) {
            $viewPenilaianTi = 'dosen/ti_klien/proyek';
        } else {
            // Jenis tugas akhir lain tetap memakai form Klien umum.
            $viewPenilaianTi = 'dosen/penilaian_ti/form_klien';
        }
    } elseif ($peran === 'Pembimbing Agama') {
        // Struktur folder saat ini hanya menyediakan form Pembimbing Agama umum.
        // Semua jenis tugas akhir diarahkan ke view yang benar-benar tersedia.
        $viewPenilaianTi = 'dosen/penilaian_ti/form_pembimbing_agama';
    }

    return view($viewPenilaianTi, [
        'title' => 'Form Penilaian ' . ($jenisDipilih['nama_jenis_tugas_akhir'] ?? 'Tugas Akhir'),
        'dataAkun' => $akun,
        'detailSidangSkripsi' => $detail,
        // Dikirim juga secara langsung agar view Pembimbing Agama dapat
        // mengakses nama file tanpa bergantung pada struktur detail lainnya.
        'file_draft_final' => $dokumenMahasiswa['file_draft_final'] ?? null,
        'file_form_bimbingan' => $dokumenMahasiswa['file_form_bimbingan'] ?? null,
        'file_persyaratan_sidang' => $dokumenMahasiswa['file_persyaratan_sidang'] ?? null,
        'dokumenMahasiswa' => $dokumenMahasiswa,
        'peranPenilai' => $peran,
        'jenisRubrik' => $jenisDipilih['nama_jenis_tugas_akhir'],
        'idJenisTugasAkhir' => (int) $jenisDipilih['id_jenis_tugas_akhir'],
        'idVersi' => (int) $rubrik['idVersi'],
        'kelompokDinamis' => $rubrik['kelompok'],
        'nilaiMap' => $rubrik['nilaiMap'],
        'konversi' => $rubrik['konversi'],
        'tingkatRubrik' => $rubrik['tingkat'],
        'rekapPeran' => $rekapPeran,
        'bobotPeran' => $bobotPeran,
        'semesterAktif' => $detail['semester_sidang'] ?? '-',
    ]);
}

private function getRubrikTiDinamis($idJenis, $idSidang, $idPenilai, $peran)
{
    $db = \Config\Database::connect();

    $versi = $db->table('rubrik_penilaian rp')
        ->select('rp.id_rubrik, rp.nama_rubrik, rv.id_versi, rv.nomor_versi')
        ->join('rubrik_versi rv', 'rv.id_rubrik = rp.id_rubrik')
        ->where('rp.id_jenis_tugas_akhir', (int) $idJenis)
        ->where('rv.status', 'aktif')
        ->orderBy('rv.nomor_versi', 'DESC')
        ->get()->getRowArray();

    if (!$versi) {
        throw new \RuntimeException('Rubrik aktif belum tersedia untuk jenis tugas akhir ini.');
    }

    $idVersi = (int) $versi['id_versi'];

    // Hanya tampilkan kelompok yang memang ditetapkan Kaprodi untuk peran login.
    $groups = $db->table('rubrik_kelompok rk')
        ->select('rk.*')
        ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok')
        ->where('rk.id_versi', $idVersi)
        ->where('rkp.peran_penilai', $peran)
        ->orderBy('rk.urutan', 'ASC')
        ->get()->getResultArray();

    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()->getResultArray();

    foreach ($groups as &$group) {
        $group['kriteria'] = $db->table('rubrik_kriteria')
            ->where('id_kelompok', (int) $group['id_kelompok'])
            ->orderBy('urutan', 'ASC')
            ->get()->getResultArray();

        foreach ($group['kriteria'] as &$kriteria) {
            $kriteria['tingkat'] = [];
            foreach ($tingkat as $level) {
                $desc = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', (int) $kriteria['id_kriteria'])
                    ->where('id_tingkat', (int) $level['id_tingkat'])
                    ->get()->getRowArray();

                if ($desc) {
                    $kriteria['tingkat'][] = [
                        'id_tingkat' => $level['id_tingkat'],
                        'nama_tingkat' => $level['nama_tingkat'],
                        'skor_min' => $level['skor_min'],
                        'skor_max' => $level['skor_max'],
                        'deskripsi' => $desc['deskripsi'],
                    ];
                }
            }
        }
        unset($kriteria);
    }
    unset($group);

    $saved = $db->table('penilaian_sidang_detail')
        ->where('id_sidang_skripsi', (int) $idSidang)
        ->where('id_penilai', (int) $idPenilai)
        ->where('peran_penilai', $peran)
        ->where('id_versi', $idVersi)
        ->get()->getResultArray();

    $nilaiMap = [];
    foreach ($saved as $row) {
        $nilaiMap[(int) $row['id_kriteria']] = $row;
    }

    $konversi = $db->table('rubrik_konversi_nilai')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()->getResultArray();

    return [
        'idVersi' => $idVersi,
        'idRubrik' => (int) $versi['id_rubrik'],
        'kelompok' => $groups,
        'tingkat' => $tingkat,
        'nilaiMap' => $nilaiMap,
        'konversi' => $konversi,
    ];
}

private function getRubrikPdsiDinamis(
    $idProdi,
    $idSidang,
    $idPenilai,
    $peran,
    $jenisRubrik = null
) {
    $db = \Config\Database::connect();

    // Jenis tugas akhir dibaca dinamis dari database, bukan daftar hardcode.
    $idJenisTugasAkhir = (int) $jenisRubrik;
    $jenis = $db->table('jenis_tugas_akhir')
        ->where('id_jenis_tugas_akhir', $idJenisTugasAkhir)
        ->where('id_prodi', (int) $idProdi)
        ->where('status', 'aktif')
        ->get()
        ->getRowArray();

    $namaJenis = $jenis['nama_jenis_tugas_akhir'] ?? 'Jenis tugas akhir';

    if (!$jenis) {
        throw new \RuntimeException(
            'Jenis tugas akhir ' . $namaJenis .
            ' belum tersedia atau tidak aktif untuk program studi ini.'
        );
    }

    // Ambil rubrik dengan versi aktif sesuai jenis tugas akhir.
    $versi = $db->table('rubrik_penilaian rp')
        ->select('rp.id_rubrik, rp.nama_rubrik, rv.id_versi, rv.nomor_versi')
        ->join(
            'rubrik_versi rv',
            'rv.id_rubrik = rp.id_rubrik'
        )
        ->where(
            'rp.id_jenis_tugas_akhir',
            $jenis['id_jenis_tugas_akhir']
        )
        ->where('rv.status', 'aktif')
        ->orderBy('rv.nomor_versi', 'DESC')
        ->get()
        ->getRowArray();

    if (!$versi) {
        throw new \RuntimeException(
            'Rubrik aktif untuk ' . $namaJenis .
            ' belum tersedia.'
        );
    }

    $idVersi = (int) $versi['id_versi'];

    // Ambil kelompok rubrik.
    $kelompok = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // Ambil tingkat penilaian.
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // Ambil kriteria dan deskripsi setiap tingkat.
    foreach ($kelompok as &$g) {
        $g['kriteria'] = $db->table('rubrik_kriteria')
            ->where('id_kelompok', $g['id_kelompok'])
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($g['kriteria'] as &$k) {
            $k['tingkat'] = [];

            foreach ($tingkat as $t) {
                $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', $k['id_kriteria'])
                    ->where('id_tingkat', $t['id_tingkat'])
                    ->get()
                    ->getRowArray();

                if ($deskripsi) {
                    $k['tingkat'][] = [
                        'id_tingkat' => $t['id_tingkat'],
                        'nama_tingkat' => $t['nama_tingkat'],
                        'skor_min' => $t['skor_min'],
                        'skor_max' => $t['skor_max'],
                        'deskripsi' => $deskripsi['deskripsi'],
                    ];
                }
            }
        }
        unset($k);
    }
    unset($g);

        
    // Ambil nilai rubrik lama. ID rubrik lama disimpan berdasarkan urutan
    // pada penilaian_sidang_param, sehingga dipetakan ke kriteria baru lewat konten.
    $nilaiLama = $db->table('penilaian_sidang_new psn')
        ->select('psn.id_rubrik, psn.nilai, psn.peran_penilai, p.konten, p.kode, p.urutan')
        ->join('penilaian_sidang_param p', 'p.id = psn.id_rubrik', 'inner')
        ->where('psn.id_sidang_skripsi', $idSidang)
        ->where('psn.id_penilai', $idPenilai)
        ->where('p.kode', 'PDSI-DETAIL-DESKRIPSI-2023')
        ->get()
        ->getResultArray();

    // Ambil nilai yang sudah tersimpan pada format dinamis.
    $nilaiBaru = $this->penilaianSidangDetailModel
        ->getNilaiByVersi($idSidang, $idPenilai, $peran, $idVersi);

    $normalisasi = static function ($teks) {
        $teks = strtolower(trim((string) $teks));
        $teks = preg_replace('/[^a-z0-9]+/u', ' ', $teks);
        return trim(preg_replace('/\s+/', ' ', $teks));
    };

    $nilaiMap = [];
    $sumberNilai = 'kosong';

    // Isi dahulu dari data lama agar nilai lama yang belum dimigrasikan tetap terlihat.
    if (!empty($nilaiLama)) {
        foreach ($kelompok as $group) {
            foreach (($group['kriteria'] ?? []) as $kriteria) {
                $namaKriteria = $normalisasi($kriteria['nama_kriteria'] ?? '');
                foreach ($nilaiLama as $lama) {
                    $namaLama = $normalisasi($lama['konten'] ?? '');
                    if ($namaKriteria !== '' && $namaLama !== '' &&
                        ($namaKriteria === $namaLama ||
                         strpos($namaLama, $namaKriteria) !== false ||
                         strpos($namaKriteria, $namaLama) !== false)) {
                        $nilaiMap[(int) $kriteria['id_kriteria']] = [
                            'nilai' => $lama['nilai'],
                            'nilai_lama' => true,
                            'id_rubrik_lama' => $lama['id_rubrik'],
                        ];
                        break;
                    }
                }
            }
        }
        $sumberNilai = 'lama';
    }

    // Jika sudah ada penilaian dinamis, nilainya menimpa nilai lama pada kriteria yang sama.
    foreach ($nilaiBaru as $nilai) {
        $nilaiMap[(int) $nilai['id_kriteria']] = $nilai;
        $sumberNilai = 'baru';
    }

    // Ambil konversi nilai.
    $konversi = $db->table('rubrik_konversi_nilai')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    
    return [
        'id_rubrik' => $versi['id_rubrik'],
        'nama_rubrik' => $versi['nama_rubrik'],
        'idJenisTugasAkhir' => $jenis['id_jenis_tugas_akhir'],
        'idVersi' => $idVersi,
        'kelompok' => $kelompok,
        'tingkat' => $tingkat,
        'nilaiMap' => $nilaiMap,
        'nilaiLama' => $nilaiLama,
        'sumberNilai' => $sumberNilai,
        'konversi' => $konversi,
    ];

}



    private function penilaianSidangProyek($idSidangSkripsi, $detailSidangSkripsi)
    {
        $userSession = session()->get("user_session");
        $role = strtolower((string) ($userSession['roles'][0] ?? ''));
        $idPenilai = (int) ($userSession['id'] ?? 0);
        $dataAkun = ($role === "klien")
            ? $this->klienModel->find($idPenilai)
            : $this->dosenModel->find($idPenilai);

        if (!$dataAkun) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $pemangkuKepentingan = null;
        $idPenilai = (int) $dataAkun['id'];
        $detail = $detailSidangSkripsi[0];

        if ($role == "klien") {
            if ((int) $detail['id_klien'] === $idPenilai) {
                $pemangkuKepentingan = 'Klien';
            }
        } elseif (
            (int) $detail['id_pembimbing1'] === $idPenilai ||
            (int) $detail['id_pembimbing2'] === $idPenilai
        ) {
            $pemangkuKepentingan = 'Pembimbing Ilmu';
        } elseif ((int) $detail['id_pembimbing_agama'] === $idPenilai) {
            $pemangkuKepentingan = 'Pembimbing Agama';
        } elseif ((int) $detail['dosen_penguji'] === $idPenilai) {
            $pemangkuKepentingan = 'Penguji';
        }

        if ($pemangkuKepentingan === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $rubrik = $this->penilaianSidangParamModel
            ->getRubrikByPemangkuKepentingan($pemangkuKepentingan);

        $nilaiSebelumnya = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $dataAkun['id'], $pemangkuKepentingan);

        $statusPenampilanNilai = $this->penilaianSidangModel->getStatusPenampilanNilai($idSidangSkripsi);

        // Prodi mahasiswa pada sidang dipakai untuk dosen maupun Klien.
        $detail = $detailSidangSkripsi[0];
        $prodi = null;
        $inisialProdi = strtolower(trim((string) ($detail['inisial_prodi'] ?? '')));
        if ($inisialProdi === '' && !empty($detail['id_prodi'])) {
            $prodi = $this->prodiModel->find($detail['id_prodi']);
            $inisialProdi = strtolower(trim((string) ($prodi['inisial'] ?? '')));
        }

        $data = [
            'title' => 'Penilaian Sidang Skripsi',
            'dataAkun' => $dataAkun,
            'detailSidangSkripsi' => $detailSidangSkripsi[0],
            'rubrik' => $rubrik,
            'statusPenampilanNilai' => $statusPenampilanNilai,
            'peranPenilai' => $pemangkuKepentingan,
            'nilaiSaatIni' => $nilaiSebelumnya,
            'prodi' => $prodi,
            'inisialProdi' => $inisialProdi,
        ];

        return view("dosen/penilaian_sidang_proyek", $data);
    }


    public function insertNilaiSidangSkripsiN()
    {
        //autentikasi
     

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $peranPenilai = $this->request->getPost("peran_penilai");
        $idPenilai = $this->request->getPost("id_penilai");
        $dataAkun = null;
        switch (strtoupper($peranPenilai)) {
            case "PEMBIMBING ILMU":
            case "PEMBIMBING ILMU 1":
            case "PEMBIMBING ILMU 2":
            case "PEMBIMBING AGAMA":
            case "DOSEN PENGUJI":
            case "PENGUJI":
                $dataAkun = $this->dosenModel->find($idPenilai);
                break;
            case "KLIEN":
                $dataAkun = $this->klienModel->find($idPenilai);
                break;
        }

        if ($dataAkun == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }


        $idSidangSkripsi = $this->request->getPost("id_sidang_skripsi");
        $sidangSkripsi = $this->sidangSkripsiModel->find($idSidangSkripsi);
        if ($sidangSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Alur khusus dosen PDSI yang menilai mahasiswa PDSI pada skripsi reguler.
        // Data lama dipakai sebagai nilai awal; penyimpanan berikutnya masuk ke tabel detail.
        $userSession = session()->get('user_session');
        $roleLogin = strtolower((string) ($userSession['roles'][0] ?? ''));
        $idLogin = (int) ($userSession['id'] ?? 0);
        $detailSidang = $this->sidangSkripsiModel->getDetailSidangSkripsiById($idSidangSkripsi);
        if (empty($detailSidang)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $detail = $detailSidang[0];
        $skripsiSidang = $this->skripsiModel->find($sidangSkripsi['id_skripsi']);
        $mahasiswa = $skripsiSidang
            ? $this->mahasiswaModel->find($skripsiSidang['npm'])
            : null;
        $idProdiMahasiswa = (int) ($mahasiswa['id_prodi'] ?? 0);

        $prodiLogin = null;
        if ($roleLogin !== 'klien' && !empty($dataAkun['id_prodi'])) {
            $prodiLogin = $this->prodiModel->find($dataAkun['id_prodi']);
        }
        $inisialLogin = strtolower(trim((string) ($prodiLogin['inisial'] ?? '')));

        $prodiMahasiswa = $idProdiMahasiswa > 0
            ? $this->prodiModel->find($idProdiMahasiswa)
            : null;
        $inisialProdiMahasiswa = strtolower(trim((string) ($prodiMahasiswa['inisial'] ?? '')));

        // Penyimpanan dinamis khusus TI. Tidak mengubah cabang PDSI di bawah.
        if ($inisialProdiMahasiswa === 'ti') {
            $peranAktual = null;
            if ($roleLogin === 'klien' && (int) ($detail['id_klien'] ?? 0) === $idLogin) {
                $peranAktual = 'Klien';
            } elseif ((int) ($detail['id_pembimbing1'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Ilmu 1';
            } elseif ((int) ($detail['id_pembimbing2'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Ilmu 2';
            } elseif ((int) ($detail['id_pembimbing_agama'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Agama';
            } elseif ((int) ($detail['dosen_penguji'] ?? 0) === $idLogin) {
                $peranAktual = 'Penguji';
            }
            if (!$peranAktual) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }

            $idJenis = (int) $this->request->getPost('id_jenis_tugas_akhir');
            if ($idJenis <= 0) {
                return redirect()->back()->with('message', [
                    'icon' => 'error', 'title' => 'Jenis tugas akhir tidak valid',
                    'text' => 'ID jenis tugas akhir tidak ditemukan.'
                ]);
            }

            $rubrik = $this->getRubrikTiDinamis($idJenis, $idSidangSkripsi, $idLogin, $peranAktual);
            $allowed = [];
            foreach ($rubrik['kelompok'] as $group) {
                foreach (($group['kriteria'] ?? []) as $kriteria) {
                    $allowed[(int) $kriteria['id_kriteria']] = $kriteria;
                }
            }
            $posted = $this->request->getPost('nilai_kriteria') ?? [];
            if (empty($allowed)) {
                return redirect()->back()->with('message', [
                    'icon' => 'error', 'title' => 'Rubrik kosong',
                    'text' => 'Tidak ada kriteria untuk peran penilai ini.'
                ]);
            }

            $db = \Config\Database::connect();
            $db->transBegin();
            foreach ($allowed as $idKriteria => $kriteria) {
                $raw = $posted[$idKriteria] ?? null;
                if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('message', [
                        'icon' => 'error', 'title' => 'Nilai belum lengkap',
                        'text' => 'Isi seluruh nilai kriteria dengan angka 0–100.'
                    ]);
                }
                $nilai = (float) $raw;
                $levelTerpilih = null;
                foreach (($kriteria['tingkat'] ?? []) as $level) {
                    if ($nilai >= (float) $level['skor_min'] && $nilai <= (float) $level['skor_max']) {
                        $levelTerpilih = $level;
                        break;
                    }
                }
                if (!$levelTerpilih) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('message', [
                        'icon' => 'error', 'title' => 'Nilai di luar rentang',
                        'text' => 'Nilai harus sesuai rentang tingkat pada rubrik.'
                    ]);
                }
                $db->query(
                    'INSERT INTO penilaian_sidang_detail
                    (id_sidang_skripsi,id_penilai,peran_penilai,id_versi,id_kriteria,id_tingkat,nilai,created_at,updated_at)
                    VALUES (?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE id_tingkat=VALUES(id_tingkat),nilai=VALUES(nilai),updated_at=VALUES(updated_at)',
                    [$idSidangSkripsi,$idLogin,$peranAktual,$rubrik['idVersi'],$idKriteria,
                     (int) $levelTerpilih['id_tingkat'],$nilai,date('Y-m-d H:i:s'),date('Y-m-d H:i:s')]
                );
            }
            $db->transCommit();
            session()->setFlashdata('message', [
                'icon' => 'success', 'title' => 'Penilaian tersimpan',
                'text' => 'Nilai rubrik Teknik Informatika berhasil disimpan.'
            ]);
            return redirect()->to(
                base_url('dosen/penilaianSidangSkripsiN/' . $idSidangSkripsi)
                . '?rubrik=' . $idJenis
            );
        }

        if (in_array($roleLogin, ['dosen', 'dospem eksternal'], true)
            && $inisialLogin === 'pdsi'
            && $inisialProdiMahasiswa === 'pdsi') {

            $peranAktual = null;
            if ((int) ($detail['id_pembimbing1'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Ilmu 1';
            } elseif ((int) ($detail['id_pembimbing2'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Ilmu 2';
            } elseif ((int) ($detail['id_pembimbing_agama'] ?? 0) === $idLogin) {
                $peranAktual = 'Pembimbing Agama';
            } elseif ((int) ($detail['dosen_penguji'] ?? 0) === $idLogin) {
                $peranAktual = 'Penguji';
            }

            if ($peranAktual === null || $idProdiMahasiswa <= 0) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }

            $idJenisTugasAkhir = (int) (
                $this->request->getPost('id_jenis_tugas_akhir')
                ?? $this->request->getPost('jenis_rubrik')
                ?? 0
            );

            if ($idJenisTugasAkhir <= 0) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Jenis Tugas Akhir Tidak Ditemukan',
                    'text' => 'Form penilaian belum mengirim ID jenis tugas akhir.'
                ]);
                return redirect()->back()->withInput();
            }

            $rubrikAktif = $this->getRubrikPdsiDinamis(
                $idProdiMahasiswa,
                $idSidangSkripsi,
                $idLogin,
                $peranAktual,
                $idJenisTugasAkhir
            );

            $nilaiInput = $this->request->getPost('nilai_kriteria') ?? [];
            $allowed = [];
            foreach ($rubrikAktif['kelompok'] as $grp) {
                foreach (($grp['kriteria'] ?? []) as $kriteria) {
                    $idKriteria = (int) $kriteria['id_kriteria'];
                    $allowed[$idKriteria] = [
                        'kriteria' => $kriteria,
                        'tingkat' => $kriteria['tingkat'] ?? [],
                    ];
                }
            }

            if (empty($allowed)) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Rubrik Kosong',
                    'text' => 'Kriteria rubrik aktif belum tersedia.'
                ]);
                return redirect()->back()->withInput();
            }

            $dataSimpan = [];
            foreach ($allowed as $idKriteria => $item) {
                $nilai = $nilaiInput[$idKriteria] ?? null;
                if (!is_numeric($nilai) || (float) $nilai < 0 || (float) $nilai > 100) {
                    session()->setFlashdata('message', [
                        'icon' => 'error',
                        'title' => 'Nilai Tidak Valid',
                        'text' => 'Isi nilai 0 sampai 100 untuk seluruh kriteria.'
                    ]);
                    return redirect()->back()->withInput();
                }

                $tingkatTerpilih = null;
                foreach ($item['tingkat'] as $tingkat) {
                    if ((float) $nilai >= (float) $tingkat['skor_min']
                        && (float) $nilai <= (float) $tingkat['skor_max']) {
                        $tingkatTerpilih = $tingkat;
                        break;
                    }
                }

                if (!$tingkatTerpilih) {
                    session()->setFlashdata('message', [
                        'icon' => 'error',
                        'title' => 'Nilai Di Luar Rentang',
                        'text' => 'Pastikan nilai sesuai rentang tingkat pada setiap kriteria.'
                    ]);
                    return redirect()->back()->withInput();
                }

                $dataSimpan[] = [
                    'id_sidang_skripsi' => $idSidangSkripsi,
                    'id_penilai' => $idLogin,
                    'peran_penilai' => $peranAktual,
                    'id_versi' => (int) $rubrikAktif['idVersi'],
                    'id_kriteria' => $idKriteria,
                    'id_tingkat' => (int) $tingkatTerpilih['id_tingkat'],
                    'nilai' => (float) $nilai,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
            }

            $db = \Config\Database::connect();
            $db->transStart();
            foreach ($dataSimpan as $row) {
                $db->query(
                    'INSERT INTO penilaian_sidang_detail
                    (id_sidang_skripsi, id_penilai, peran_penilai, id_versi, id_kriteria, id_tingkat, nilai, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    id_tingkat = VALUES(id_tingkat),
                    nilai = VALUES(nilai),
                    updated_at = VALUES(updated_at)',
                    [
                        $row['id_sidang_skripsi'],
                        $row['id_penilai'],
                        $row['peran_penilai'],
                        $row['id_versi'],
                        $row['id_kriteria'],
                        $row['id_tingkat'],
                        $row['nilai'],
                        $row['created_at'],
                        $row['updated_at'],
                    ]
                );
            }
            $db->transComplete();

            if ($db->transStatus() === false) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Gagal Menyimpan',
                    'text' => 'Penilaian gagal disimpan. Periksa struktur tabel penilaian_sidang_detail.'
                ]);
                return redirect()->back()->withInput();
            }

            session()->setFlashdata('message', [
                'icon' => 'success',
                'title' => 'Penilaian Tersimpan',
                'text' => 'Penilaian sidang berhasil disimpan.'
            ]);
            return redirect()->back();
        }

        $jenisSkripsi = $this->request->getPost("jenis_skripsi");

        $rubrikNilai = null;
        if ($jenisSkripsi == JENIS_SKRIPSI_PROYEK_TIM || $jenisSkripsi == JENIS_SKRIPSI_PROYEK_MANDIRI) {
            $rubrikNilai = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan($peranPenilai);
        } else {
            $rubrikNilai = $this->penilaianSidangParamModel->where(["kode" => "PDSI-DETAIL-DESKRIPSI-2023"])->findAll();
        }

        $dataPenilaian = [];
        foreach ($rubrikNilai as $r) {
            $id = $r['urutan'];
            $nilai = $this->request->getPost("nilai_" . $id, FILTER_SANITIZE_SPECIAL_CHARS);
            array_push($dataPenilaian, [
                'id_rubrik' => $id,
                'id_penilai' => $dataAkun["id"],
                'peran_penilai' => $peranPenilai,
                'nilai' => $nilai,
                'id_sidang_skripsi' => $sidangSkripsi['id'],
            ]);
        }

        $this->penilaianSidangNewModel->upsertNilaiSidang($dataPenilaian);

        //itung jumlah orang yang seharusnya menilai skripsi ini
        $pembimbingSkripsi = $this->pembimbingModel->getAllPembimbingByIdSkripsi($sidangSkripsi['id_skripsi']);
        $jumlahPenilai = count($pembimbingSkripsi);
        $jumlahPenilai += ($sidangSkripsi['dosen_penguji'] != null ? 1 : 0);
        $jumlahPenilai += ($sidangSkripsi['klien'] != null ? 1 : 0);

        //itung jumlah nilai yang udah diberikan
        $jumlahNilaiMasuk = count($this->penilaianSidangNewModel->getPeranPenilaiByIdSidangSkripsi($sidangSkripsi['id']));

        //kalo setiap orang udah ngasih nilai maka
        if ($jumlahPenilai == $jumlahNilaiMasuk) {

            $idPembimbing1 = null;
            $idPembimbing2 = null;
            $idPembimbingAgama = null;
            foreach ($pembimbingSkripsi as $p) {
                $idPembimbing1 = strcmp(strtolower(trim($p['role'])), 'pembimbing ilmu 1') == 0 ? $p['id_dosen'] : $idPembimbing1;
                $idPembimbing2 = strcmp(strtolower(trim($p['role'])), 'pembimbing ilmu 2') == 0 ? $p['id_dosen'] : $idPembimbing2;
                $idPembimbingAgama = strcmp(strtolower(trim($p['role'])), 'pembimbing agama') == 0 ? $p['id_dosen'] : $idPembimbingAgama;
            }

            //ambil nilai akhirnya berdasarkan jenis skripsi
            $nilaiAkhir = null;
            if ($jenisSkripsi == JENIS_SKRIPSI_PROYEK_TIM || $jenisSkripsi == JENIS_SKRIPSI_PROYEK_MANDIRI) {
                $nilaiAkhir = $this->penilaianSidangNewModel->getNilaiAkhirSidangProyekById($sidangSkripsi['id'])['nilai_akhir'];
            } else if ($jenisSkripsi == JENIS_SKRIPSI_REGULER) {
                $nilaiAkhir = $this->penilaianSidangNewModel->getAverageByIdSidang($sidangSkripsi['id_skripsi'], $sidangSkripsi['id'], $sidangSkripsi['dosen_penguji'], $idPembimbing1, $idPembimbing2, $idPembimbingAgama)['nilai_akhir'];
            }

            //cek apakah lulus atau tidak
            $statusKelulusan = null;
            if ($jenisSkripsi == JENIS_SKRIPSI_PROYEK_TIM || $jenisSkripsi == JENIS_SKRIPSI_PROYEK_MANDIRI) {
                $statusKelulusan = $nilaiAkhir >= BATAS_NILAI_KELULUSAN_PROYEK ? STATUS_SKRIPSI_LULUS : STATUS_SKRIPSI_TIDAKLULUS;
            } else if ($jenisSkripsi == JENIS_SKRIPSI_REGULER) {
                $statusKelulusan = $nilaiAkhir >= BATAS_NILAI_KELULUSAN_SKRIPSI_REGULER ? STATUS_SKRIPSI_LULUS : STATUS_SKRIPSI_TIDAKLULUS;
            }

            $grade = "-";
            if ($nilaiAkhir >= BATAS_BAWAH_NILAI_A) {
                $grade = 'A';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_AMIN) {
                $grade = 'A-';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_AB) {
                $grade = 'AB';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_BPLUS) {
                $grade = 'B+';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_B) {
                $grade = 'B';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_BMIN) {
                $grade = 'B-';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_BC) {
                $grade = 'BC';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_CPLUS) {
                $grade = 'C+';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_C) {
                $grade = 'C';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_CMIN) {
                $grade = 'C-';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_CD) {
                $grade = 'CD';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_DPLUS) {
                $grade = 'D+';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_D) {
                $grade = 'D';
            } elseif ($nilaiAkhir >= BATAS_BAWAH_NILAI_E) {
                $grade = 'E';
            }

            //update status kelulusan dan nilai di sidang skripsi
            $this->sidangSkripsiModel->update($sidangSkripsi['id'], [
                "total_nilai" => $nilaiAkhir,
                "status" => strtoupper($statusKelulusan),
                "grade" => $grade,
            ]);

            //update status kelulusan di skripsi
            $this->skripsiModel->update($sidangSkripsi['id_skripsi'], [
                "status" => $statusKelulusan
            ]);
        }

        session()->setFlashdata("message", ["icon" => "success", "title" => "Beri Penilaian Sidang Berhasil", "text" => "Penilaian Sidang Skripsi telah berhasil disimpan"]);

        return redirect()->back();

    }


    public function penelitian()
    {

        //autentikasi

     



        $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);

        $daftarPenelitian = $this->penelitianDosenModel->getAllPenelitianByIdDosen($dataAkun['id']);

        $bidang = $this->bidangModel->getBidangByProdi($dataAkun['id_prodi']);



        $data = [

            'title' => 'Kelola Penelitian',

            'daftarPenelitian' => $daftarPenelitian,

            'bidang' => $bidang,

            'dataAkun' => $dataAkun,

        ];



        return view("dosen/penelitian", $data);

    }



    public function insertPenelitian()
    {

        //autentikasi

      



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $id_dosen = $this->request->getPost("id_dosen");

        $id_bidang = $this->request->getPost("bidang");

        $judul = $this->request->getPost("judul", FILTER_SANITIZE_SPECIAL_CHARS);

        $deskripsi = $this->request->getPost("deskripsi", FILTER_SANITIZE_SPECIAL_CHARS);

        $jumlah_peneliti = $this->request->getPost("jumlah_peneliti", FILTER_SANITIZE_SPECIAL_CHARS);



        $this->penelitianDosenModel->insert([

            'id_dosen' => $id_dosen,

            'id_bidang' => $id_bidang,

            'judul' => $judul,

            'deskripsi' => $deskripsi,

            'jumlah_peneliti' => $jumlah_peneliti,

            'status' => 'TERSEDIA',

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Tambah Penelitian Berhasil", "text" => "Penelitian berhasil ditambahkan!"]);

        return redirect()->to(base_url("dosen/penelitian"));

    }



    public function updatePenelitian($idPenelitian)
    {

        //autentikasi

   



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $id_bidang = $this->request->getPost("bidang");

        $judul = $this->request->getPost("judul", FILTER_SANITIZE_SPECIAL_CHARS);

        $deskripsi = $this->request->getPost("deskripsi", FILTER_SANITIZE_SPECIAL_CHARS);

        $jumlah_peneliti = $this->request->getPost("jumlah_peneliti", FILTER_SANITIZE_SPECIAL_CHARS);

        $status = $this->request->getPost("status");



        $this->penelitianDosenModel->update($idPenelitian, [

            'id_bidang' => $id_bidang,

            'judul' => $judul,

            'deskripsi' => $deskripsi,

            'jumlah_peneliti' => $jumlah_peneliti,

            'status' => $status,

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Penelitian Berhasil", "text" => "Penelitian berhasil diubah!"]);

        return redirect()->to(base_url("dosen/penelitian"));

    }



    public function deletePenelitian($idPenelitian)
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();

        }



        $this->penelitianDosenModel->delete($idPenelitian);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Hapus Penelitian Berhasil", "text" => "Penelitian berhasil dihapus!"]);

        return redirect()->to(base_url("dosen/penelitian"));

    }


    public function profile()
    {

        $dataAkun = $this->dosenModel->getDosenInfo(session()->get("user_session")['id']);
        if ($dataAkun == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'title' => 'Ubah Data Diri',
            'dataDiri' => $dataAkun,
        ];

        return view("dosen/profile", $data);
    }


    public function saveProfile()
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dosenId = $this->request->getPost("id");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);
        $instansi = $this->request->getPost("instansi", FILTER_SANITIZE_SPECIAL_CHARS);


        $dataDosen = $this->dosenModel->getDosenInfo($dosenId);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($this->dosenModel->isInitialAlreadyUsed($dosenId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Diri Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("Dosen/profile"));
        }

        if ($this->akunModel->isEmailAlreadyUsed($dataDosen['id_akun'], $email)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Diri Gagal", "text" => "Email telah digunakan!"]);
            return redirect()->to(base_url("Dosen/profile"));
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "email" => $email,
        ]);

        $this->dosenModel->update($dosenId, [
            "nama" => $nama,
            "email" => $email,
            "inisial" => $inisial,
            "instansi" => $instansi,
        ]);


        session()->set("user_session", [
            'id' => $dataDosen['id'],
            'nama' => $nama,
            'email' => $email,
            'prodi' => $dataDosen['inisial_prodi'],
            'roles' => ['dosen'],
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Diri Berhasil", "text" => "Data diri berhasil diubah!"]);
        return redirect()->to(base_url("Dosen/profile"));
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