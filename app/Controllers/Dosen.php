<?php



namespace App\Controllers;



use App\Libraries\AccessControl;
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
        if ($currentSemester != null)
            $sidangSkripsi = $this->sidangSkripsiModel->getSidangSkripsiByDosenOrKlienAndKodeSemester($dataAkun['id'], $currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();
        // Ambil semua rubrik yang memiliki versi aktif.
$daftarRubrikAktif = db_connect()
    ->table('rubrik_penilaian rp')
    ->select('
        rp.id_rubrik,
        rp.id_jenis_tugas_akhir,
        rp.nama_rubrik,
        jta.nama_jenis_tugas_akhir,
        jta.id_prodi,
        rv.id_versi,
        rv.nomor_versi,
        rv.nama_versi
    ')
    ->join(
        'jenis_tugas_akhir jta',
        'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir'
    )
    ->join(
        'rubrik_versi rv',
        'rv.id_rubrik = rp.id_rubrik'
    )
    ->where('rv.status', 'aktif')
    ->get()
    ->getResultArray();

        $data = [
            'daftarRubrikAktif' => $daftarRubrikAktif,

            'title' => 'Jadwal Sidang Skripsi',

            'sidangSkripsi' => $sidangSkripsi,

            'dataAkun' => $dataAkun,

            'semesterList' => $allSemester,

            'role' => $role,

            'inisialProdi' => $inisialProdi,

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



private function getRubrikDinamisAktif($idJenisTA, $peranPenilai, $idSidang, $idPenilai)
{
    $db = \Config\Database::connect();

    // Ambil RUBRIK YANG MEMILIKI VERSI AKTIF secara langsung.
    // Jangan mengambil rubrik pertama lalu mencari versinya terpisah,
    // karena jika ada lebih dari satu rubrik untuk jenis TA yang sama,
    // controller bisa memilih rubrik yang tidak memiliki versi aktif.
    $rubrikAktif = $db->table('rubrik_penilaian rp')
        ->select('rp.*, rv.id_versi, rv.nomor_versi, rv.nama_versi')
        ->join('rubrik_versi rv', 'rv.id_rubrik = rp.id_rubrik')
        ->where('rp.id_jenis_tugas_akhir', (int) $idJenisTA)
        ->where('LOWER(rv.status)', 'aktif')
        ->orderBy('rv.nomor_versi', 'DESC')
        ->orderBy('rv.id_versi', 'DESC')
        ->get()
        ->getRowArray();

    if (!$rubrikAktif) {
        log_message('error', 'Rubrik aktif tidak ditemukan: ' . json_encode([
            'id_jenis_tugas_akhir' => $idJenisTA,
            'id_sidang' => $idSidang,
            'peran_penilai' => $peranPenilai,
        ]));
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
            'Rubrik aktif untuk jenis tugas akhir ini tidak ditemukan.'
        );
    }

    $rubrik = $rubrikAktif;
    $idVersi = (int) $rubrikAktif['id_versi'];

    // Normalisasi dibuat lebih toleran terhadap spasi, tanda baca, dan variasi nama peran.
    $normalisasiPeran = static function ($peran) {
        $peran = strtolower(trim((string) $peran));
        return preg_replace('/[^a-z0-9]/', '', $peran);
    };

    $peranNormal = $normalisasiPeran($peranPenilai);

    $aliasPeran = [
        'pembimbingilmu' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
        'pembimbingilmu1' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
        'pembimbingilmu2' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
        'penguji' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
        'pengujiilmu' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
        'dosenpenguji' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
        'pembimbingagama' => ['pembimbingagama', 'pengujiagama'],
        'pengujiagama' => ['pembimbingagama', 'pengujiagama'],
        'klien' => ['klien', 'klienmitra'],
        'klienmitra' => ['klien', 'klienmitra'],
    ];

    $daftarPeranNormal = $aliasPeran[$peranNormal] ?? [$peranNormal];

    // Ambil tingkat rubrik.
    $tingkatRubrik = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // Ambil konversi nilai.
    $konversi = $db->table('rubrik_konversi_nilai')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // Ambil kelompok rubrik pada versi aktif.
    $semuaKelompok = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    $kelompokDinamis = [];

    foreach ($semuaKelompok as $kelompok) {
        // Ambil peran yang diizinkan untuk kelompok ini.
        $peranKelompok = $db->table('rubrik_kelompok_peran')
            ->select('peran_penilai')
            ->where('id_kelompok', $kelompok['id_kelompok'])
            ->get()
            ->getResultArray();

        $peranKelompokNormal = array_map(
            $normalisasiPeran,
            array_column($peranKelompok, 'peran_penilai')
        );

        // Tampilkan kelompok jika salah satu alias perannya sesuai.
        if (empty(array_intersect($daftarPeranNormal, $peranKelompokNormal))) {
            continue;
        }

        // Ambil kriteria pada kelompok.
        $kriteria = $db->table('rubrik_kriteria')
            ->where('id_kelompok', $kelompok['id_kelompok'])
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($kriteria as &$item) {
            // Ambil deskripsi tingkat untuk kriteria ini.
            $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                ->where('id_kriteria', $item['id_kriteria'])
                ->get()
                ->getResultArray();

            $deskripsiMap = [];
            foreach ($deskripsi as $d) {
                $deskripsiMap[$d['id_tingkat']] = $d['deskripsi'];
            }

            // Format ini digunakan oleh view penilaian TI/PDSI.
            $item['tingkat'] = [];
            foreach ($tingkatRubrik as $tingkat) {
                $idTingkat = $tingkat['id_tingkat'];
                $item['tingkat'][] = array_merge($tingkat, [
                    'deskripsi' => $deskripsiMap[$idTingkat] ?? '',
                ]);
            }

            $item['deskripsi_tingkat'] = $deskripsiMap;
        }
        unset($item);

        $kelompok['kriteria'] = $kriteria;

        if (!empty($kriteria)) {
            $kelompokDinamis[] = $kelompok;
        }
    }

    // Fallback pengaman: jika peran dari data penugasan tidak cocok dengan
    // label peran di konfigurasi rubrik, jangan tampilkan halaman rubrik kosong.
    // Tampilkan kelompok yang memang berada pada versi aktif dan memiliki kriteria.
    // Ini menjaga dosen tetap dapat mengisi rubrik; penyimpanan tetap memakai
    // identitas dan peran penilai yang ditentukan controller.
    if (empty($kelompokDinamis)) {
        $semuaKelompokFallback = $db->table('rubrik_kelompok')
            ->where('id_versi', $idVersi)
            ->orderBy('urutan', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($semuaKelompokFallback as $kelompok) {
            $kriteria = $db->table('rubrik_kriteria')
                ->where('id_kelompok', $kelompok['id_kelompok'])
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($kriteria)) {
                continue;
            }

            foreach ($kriteria as &$item) {
                $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', $item['id_kriteria'])
                    ->get()
                    ->getResultArray();

                $deskripsiMap = [];
                foreach ($deskripsi as $d) {
                    $deskripsiMap[$d['id_tingkat']] = $d['deskripsi'];
                }

                $item['tingkat'] = [];
                foreach ($tingkatRubrik as $tingkat) {
                    $idTingkat = $tingkat['id_tingkat'];
                    $item['tingkat'][] = array_merge($tingkat, [
                        'deskripsi' => $deskripsiMap[$idTingkat] ?? '',
                    ]);
                }
                $item['deskripsi_tingkat'] = $deskripsiMap;
            }
            unset($item);

            $kelompok['kriteria'] = $kriteria;
            $kelompokDinamis[] = $kelompok;
        }

        log_message('warning', 'Rubrik fallback ditampilkan karena peran tidak cocok. ' . json_encode([
            'id_jenis_tugas_akhir' => $idJenisTA,
            'id_versi' => $idVersi,
            'peran_penilai' => $peranPenilai,
            'jumlah_kelompok' => count($kelompokDinamis),
        ]));
    }

    // Ambil nilai yang sudah pernah disimpan oleh penilai ini.
    $nilaiRows = $db->table('penilaian_sidang_detail')
        ->where('id_sidang_skripsi', $idSidang)
        ->where('id_penilai', $idPenilai)
        ->where('peran_penilai', $peranPenilai)
        ->where('id_versi', $idVersi)
        ->get()
        ->getResultArray();

    $nilaiMap = [];
    foreach ($nilaiRows as $row) {
        $nilaiMap[$row['id_kriteria']] = $row;
    }

    return [
        'idRubrik' => $rubrik['id_rubrik'],
        'idVersi' => $idVersi,
        'kelompokDinamis' => $kelompokDinamis,
        'tingkatRubrik' => $tingkatRubrik,
        'konversi' => $konversi,
        'nilaiMap' => $nilaiMap,
    ];
}

public function penilaianSidangSkripsiN($idSidangSkripsi)
{
    $detailSidangSkripsi = $this->sidangSkripsiModel
        ->getDetailSidangSkripsiById($idSidangSkripsi);

    if (empty($detailSidangSkripsi)) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $sidangSkripsi = $this->sidangSkripsiModel->find($idSidangSkripsi);
    if (!$sidangSkripsi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    $skripsi = $this->skripsiModel->find($sidangSkripsi['id_skripsi']);
    if (!$skripsi || empty($skripsi['npm'])) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // PENTING: id_jenis_tugas_akhir berada di tabel mahasiswa, BUKAN skripsi.
    // Hubungkan skripsi ke mahasiswa melalui NPM.
    $mahasiswa = $this->mahasiswaModel->find($skripsi['npm']);
    if (!$mahasiswa) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
            'Data mahasiswa untuk skripsi ini tidak ditemukan.'
        );
    }

    $idJenisTA = (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0);

    // Fallback untuk data mahasiswa lama yang belum memiliki id_jenis_tugas_akhir.
    // Pencarian dibatasi berdasarkan prodi mahasiswa agar tidak mengambil jenis TA prodi lain.
    if ($idJenisTA <= 0 && !empty($mahasiswa['id_prodi'])) {
        $namaJenis = trim((string) ($skripsi['jenis'] ?? ''));
        $namaJenisNormal = strtolower($namaJenis);
        if ($namaJenisNormal === 'skripsi reguler') {
            $namaJenis = 'Skripsi';
        } elseif ($namaJenisNormal === 'publikasi ilmiah') {
            $namaJenis = 'Publikasi';
        }

        $jenisTA = db_connect()->table('jenis_tugas_akhir')
            ->select('id_jenis_tugas_akhir')
            ->where('id_prodi', (int) $mahasiswa['id_prodi'])
            ->where('LOWER(nama_jenis_tugas_akhir)', strtolower($namaJenis))
            ->where('status', 'aktif')
            ->get()
            ->getRowArray();

        $idJenisTA = (int) ($jenisTA['id_jenis_tugas_akhir'] ?? 0);
    }

    // Tentukan prodi berdasarkan mahasiswa pemilik skripsi.
    // Jalur TI menggunakan rubrik dinamis langsung, tanpa menu pemilihan rubrik lama.
    $prodiMahasiswa = !empty($mahasiswa['id_prodi'])
        ? $this->prodiModel->find($mahasiswa['id_prodi'])
        : null;
    $inisialProdiMahasiswa = strtolower(trim((string) ($prodiMahasiswa['inisial'] ?? '')));
    $isProdiTI = in_array($inisialProdiMahasiswa, ['ti', 'teknik informatika'], true);

    // Teruskan ID jenis TA hasil relasi mahasiswa ke seluruh proses rubrik.
    $skripsi['id_jenis_tugas_akhir'] = $idJenisTA;
    $skripsi['_mahasiswa'] = $mahasiswa;
    $skripsi['_inisial_prodi_mahasiswa'] = $inisialProdiMahasiswa;

    $memilikiRubrikDinamisAktif = false;
    if ($idJenisTA > 0) {
        $rubrikAktif = db_connect()->table('rubrik_penilaian rp')
            ->select('rp.id_rubrik')
            ->join('rubrik_versi rv', 'rv.id_rubrik = rp.id_rubrik')
            ->where('rp.id_jenis_tugas_akhir', $idJenisTA)
            ->where('LOWER(rv.status)', 'aktif')
            ->limit(1)
            ->get()
            ->getRowArray();

        $memilikiRubrikDinamisAktif = !empty($rubrikAktif);
    }

    if (
        $isProdiTI
        || strtoupper(trim((string) ($skripsi['jenis'] ?? ''))) === 'SKRIPSI REGULER'
        || $memilikiRubrikDinamisAktif
    ) {
        return $this->penilaianSidangNonProyek(
            $idSidangSkripsi,
            $detailSidangSkripsi,
            $skripsi
        );
    }

    return $this->penilaianSidangProyek(
        $idSidangSkripsi,
        $detailSidangSkripsi
    );
}

    private function penilaianSidangNonProyek($idSidangSkripsi, $detailSidangSkripsi, $skripsi)
    {
        $sessionUser = session()->get('user_session');
        $roleAkun = strtolower(trim($sessionUser['roles'][0] ?? ''));

        if (in_array($roleAkun, ['dosen', 'dospem eksternal'], true)) {
            $dataAkun = $this->dosenModel->find($sessionUser['id'] ?? null);
        } elseif ($roleAkun === 'klien') {
            $dataAkun = $this->klienModel->find($sessionUser['id'] ?? null);
        } else {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (empty($dataAkun)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Peran harus ditentukan dari penugasan sidang, bukan dari input form.
        $peran = $this->resolvePeranPenilaiVisibilitas($idSidangSkripsi);
        if ($peran === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $dataRubrik = $this->getRubrikDinamisAktif(
    $skripsi['id_jenis_tugas_akhir'],
    $peran,
    $idSidangSkripsi,
    $dataAkun['id']
);
        $nilaiSebelumnya = $this->penilaianSidangNewModel
            ->getPreviousNilaiSidang($idSidangSkripsi, $dataAkun['id'], $peran);

        $statusPenampilanNilai = $this->penilaianSidangModel
            ->getStatusPenampilanNilai($idSidangSkripsi);

        $statusVisibilitasNilai = $this->getStatusVisibilitasPenilai($idSidangSkripsi);

        // View lama masih menerima variabel rubrik; penilaian dinamis
        // menggunakan kelompokDinamis, tingkatRubrik, dan konversi.
        $rubrik = [];

        // Tampilan TI/PDSI mengikuti prodi MAHASISWA pemilik skripsi,
        // bukan prodi dosen yang sedang login.
        $mahasiswa = $skripsi['_mahasiswa'] ?? null;
        $inisialProdi = strtolower(trim((string) (
            $skripsi['_inisial_prodi_mahasiswa'] ?? ''
        )));

        $data = [
            'inisialProdi' => $inisialProdi,
            'jenisRubrik' => 'Skripsi',
            'title' => 'Penilaian Sidang Skripsi',
            'dataAkun' => $dataAkun,
            'detailSidangSkripsi' => $detailSidangSkripsi[0],
            'rubrik' => $rubrik,
            'statusPenampilanNilai' => $statusPenampilanNilai,
            'peranPenilai' => $peran,
            'statusVisibilitasNilai' => $statusVisibilitasNilai,
            'nilaiSaatIni' => $nilaiSebelumnya,
            'idRubrik'       => $dataRubrik['idRubrik'],
            'idVersi'        => $dataRubrik['idVersi'],
            'kelompokDinamis' => $dataRubrik['kelompokDinamis'],
            'tingkatRubrik'  => $dataRubrik['tingkatRubrik'],
            'konversi'       => $dataRubrik['konversi'],
            'nilaiMap'       => $dataRubrik['nilaiMap'],
            'idJenisTugasAkhir' => $skripsi['id_jenis_tugas_akhir'],
        ];

        return view('dosen/penilaian_sidang_non_proyek', $data);
    }

    private function getRekapNilaiRubrikDinamis(
        $idSidang,
        $idVersi,
        $peranSaatIni,
        array $kelompokSaatIni,
        array $detailSidang,
        $jenisSkripsi
    )
    {
        $db = db_connect();
        $normalisasiPeran = static function ($peran) {
            return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $peran)));
        };
        $aliasPeran = static function ($peran) use ($normalisasiPeran) {
            $normal = $normalisasiPeran($peran);
            $alias = [
                'pembimbingilmu' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
                'pembimbingilmu1' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
                'pembimbingilmu2' => ['pembimbingilmu', 'pembimbingilmu1', 'pembimbingilmu2'],
                'penguji' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
                'pengujiilmu' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
                'dosenpenguji' => ['penguji', 'pengujiilmu', 'dosenpenguji'],
                'pembimbingagama' => ['pembimbingagama', 'pengujiagama'],
                'pengujiagama' => ['pembimbingagama', 'pengujiagama'],
                'klien' => ['klien', 'klienmitra'],
                'klienmitra' => ['klien', 'klienmitra'],
            ];

            return $alias[$normal] ?? [$normal];
        };

        $peranSaatIni = trim((string) $peranSaatIni);
        $aliasSaatIni = $aliasPeran($peranSaatIni);
        $peranDiharapkan = [];
        if (strtoupper(trim((string) $jenisSkripsi)) === 'SKRIPSI REGULER') {
            foreach ($this->pembimbingModel->getAllPembimbingByIdSkripsi(
                (int) ($detailSidang['id_skripsi'] ?? 0)
            ) as $pembimbing) {
                $role = trim((string) ($pembimbing['role'] ?? ''));
                if ($role !== '') {
                    $peranDiharapkan[$role] = $role;
                }
            }
        } elseif (
            !empty($detailSidang['id_pembimbing1'])
            || !empty($detailSidang['id_pembimbing2'])
        ) {
            $peranDiharapkan['Pembimbing Ilmu'] = 'Pembimbing Ilmu';
        }

        if (!empty($detailSidang['id_pembimbing_agama'])) {
            $peranDiharapkan['Pembimbing Agama'] = 'Pembimbing Agama';
        }
        if (!empty($detailSidang['dosen_penguji'])) {
            $peranDiharapkan['Penguji'] = 'Penguji';
        }
        if (!empty($detailSidang['id_klien'])) {
            $peranDiharapkan['Klien'] = 'Klien';
        }
        $peranDiharapkan[$peranSaatIni] = $peranSaatIni;

        $jumlahPeranKeluarga = [];
        foreach ($peranDiharapkan as $role) {
            $keluarga = implode('|', $aliasPeran($role));
            $jumlahPeranKeluarga[$keluarga] = ($jumlahPeranKeluarga[$keluarga] ?? 0) + 1;
        }

        $kelompokPeran = [];
        $aliasPeranTersimpan = [];
        $rubrikPeran = $db->table('rubrik_kelompok rk')
            ->select('rk.id_kelompok, rk.bobot, rkp.peran_penilai')
            ->join('rubrik_kelompok_peran rkp', 'rkp.id_kelompok = rk.id_kelompok')
            ->where('rk.id_versi', $idVersi)
            ->get()
            ->getResultArray();

        foreach ($rubrikPeran as $rubrik) {
            $peranRubrik = trim((string) $rubrik['peran_penilai']);
            if ($peranRubrik === '') {
                continue;
            }

            $aliasRubrik = $aliasPeran($peranRubrik);
            $peranCocok = [];
            foreach ($peranDiharapkan as $role) {
                if ($normalisasiPeran($role) === $normalisasiPeran($peranRubrik)) {
                    $peranCocok[] = $role;
                }
            }
            if (!$peranCocok) {
                foreach ($peranDiharapkan as $role) {
                    if (array_intersect($aliasPeran($role), $aliasRubrik)) {
                        $peranCocok[] = $role;
                    }
                }
            }

            if (!$peranCocok) {
                continue;
            }

            $idKelompok = (int) $rubrik['id_kelompok'];
            foreach ($peranCocok as $role) {
                $peranKey = $normalisasiPeran($role) === $normalisasiPeran($peranSaatIni)
                    ? $peranSaatIni
                    : $role;
                $keluarga = implode('|', $aliasPeran($role));
                $pembagiBobot = max(1, $jumlahPeranKeluarga[$keluarga] ?? 1);
                $kelompokPeran[$peranKey][$idKelompok] =
                    (float) ($rubrik['bobot'] ?? 0) / $pembagiBobot;
                $aliasPeranTersimpan[$peranKey] = array_values(array_unique(array_merge(
                    $aliasPeranTersimpan[$peranKey] ?? [],
                    $aliasRubrik,
                    $aliasPeran($role)
                )));
            }
        }

        if (empty($kelompokPeran[$peranSaatIni])) {
            foreach ($kelompokSaatIni as $kelompok) {
                $idKelompok = (int) ($kelompok['id_kelompok'] ?? 0);
                if ($idKelompok > 0) {
                    $kelompokPeran[$peranSaatIni][$idKelompok] =
                        (float) ($kelompok['bobot'] ?? 0);
                }
            }
            $aliasPeranTersimpan[$peranSaatIni] = $aliasSaatIni;
        }

        $idKelompokAktif = [];
        foreach ($kelompokPeran as $bobotKelompok) {
            $idKelompokAktif = array_merge($idKelompokAktif, array_keys($bobotKelompok));
        }
        $idKelompokAktif = array_values(array_unique(array_map('intval', $idKelompokAktif)));
        $jumlahKriteriaPerKelompok = [];
        if ($idKelompokAktif) {
            $kriteriaAktif = $db->table('rubrik_kriteria')
                ->select('id_kelompok, COUNT(*) AS jumlah')
                ->whereIn('id_kelompok', $idKelompokAktif)
                ->groupBy('id_kelompok')
                ->get()
                ->getResultArray();
            foreach ($kriteriaAktif as $kriteria) {
                $jumlahKriteriaPerKelompok[(int) $kriteria['id_kelompok']] =
                    (int) $kriteria['jumlah'];
            }
        }

        $nilaiTersimpan = [];
        if ($idKelompokAktif) {
            $nilaiTersimpan = $db->table('penilaian_sidang_detail psd')
                ->select('psd.id_penilai, psd.peran_penilai, psd.id_kriteria, psd.nilai, rkr.id_kelompok')
                ->join('rubrik_kriteria rkr', 'rkr.id_kriteria = psd.id_kriteria')
                ->where('psd.id_sidang_skripsi', (int) $idSidang)
                ->where('psd.id_versi', (int) $idVersi)
                ->whereIn('rkr.id_kelompok', $idKelompokAktif)
                ->get()
                ->getResultArray();
        }

        $bobotPeran = [];
        $rekapPeran = [];
        foreach ($kelompokPeran as $peranKey => $bobotKelompok) {
            $bobotPeran[$peranKey] = array_sum($bobotKelompok);
            $nilaiPerKelompok = [];
            $aliasPeranKey = $aliasPeranTersimpan[$peranKey] ?? $aliasPeran($peranKey);
            $nilaiPersisPeran = array_filter(
                $nilaiTersimpan,
                static fn($nilai) => $normalisasiPeran($nilai['peran_penilai']) === $normalisasiPeran($peranKey)
            );
            $keluargaPeran = implode('|', $aliasPeran($peranKey));
            $gunakanAliasNilai = ($jumlahPeranKeluarga[$keluargaPeran] ?? 1) === 1;

            foreach ($nilaiTersimpan as $nilai) {
                $peranNilaiNormal = $normalisasiPeran($nilai['peran_penilai']);
                if (
                    (
                        $nilaiPersisPeran
                            ? $peranNilaiNormal !== $normalisasiPeran($peranKey)
                            : (!$gunakanAliasNilai || !in_array($peranNilaiNormal, $aliasPeranKey, true))
                    )
                    || !isset($bobotKelompok[(int) $nilai['id_kelompok']])
                ) {
                    continue;
                }

                $nilaiPerKelompok[(int) $nilai['id_kelompok']][(int) $nilai['id_kriteria']][] =
                    (float) $nilai['nilai'];
            }

            $totalKontribusi = 0;
            $totalBobot = 0;
            $lengkap = !empty($bobotKelompok);
            foreach ($bobotKelompok as $idKelompok => $bobot) {
                $jumlahKriteria = $jumlahKriteriaPerKelompok[$idKelompok] ?? 0;
                $nilaiKriteria = $nilaiPerKelompok[$idKelompok] ?? [];
                if ($jumlahKriteria <= 0 || count($nilaiKriteria) < $jumlahKriteria) {
                    $lengkap = false;
                    break;
                }

                $semuaNilai = [];
                foreach ($nilaiKriteria as $nilaiPerKriteria) {
                    $semuaNilai = array_merge($semuaNilai, $nilaiPerKriteria);
                }
                if (!$semuaNilai) {
                    $lengkap = false;
                    break;
                }

                $rataKelompok = array_sum($semuaNilai) / count($semuaNilai);
                $totalKontribusi += $rataKelompok * (float) $bobot / 100;
                $totalBobot += (float) $bobot;
            }

            $rekapPeran[$peranKey] = $lengkap && $totalBobot > 0
                ? round($totalKontribusi / $totalBobot * 100, 2)
                : null;
        }

        return [
            'bobotPeran' => $bobotPeran,
            'rekapPeran' => $rekapPeran,
        ];
    }

    private function penilaianSidangProyek($idSidangSkripsi, $detailSidangSkripsi)
    {
        $role = session()->get("user_session")['roles'][0];

        if ($role == "dosen" || $role == "dospem eksternal") {
            $dataAkun = $this->dosenModel->find(session()->get("user_session")['id']);
        } else {
            $dataAkun = $this->klienModel->find(session()->get("user_session")['id']);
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
      

        $rubrik = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan($pemangkuKepentingan);

        $nilaiSebelumnya = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $dataAkun['id'], $pemangkuKepentingan);

        $statusPenampilanNilai = $this->penilaianSidangModel->getStatusPenampilanNilai($idSidangSkripsi);

        $statusVisibilitasNilai = $this->getStatusVisibilitasPenilai($idSidangSkripsi);

        $data = [

            'title' => 'Penilaian Sidang Skripsi',

            'dataAkun' => $dataAkun,

            'detailSidangSkripsi' => $detailSidangSkripsi[0],

            'rubrik' => $rubrik,

            'statusPenampilanNilai' => $statusPenampilanNilai,

            'peranPenilai' => $pemangkuKepentingan,

            'statusVisibilitasNilai' => $statusVisibilitasNilai,

            'nilaiSaatIni' => $nilaiSebelumnya,

        ];

        return view("dosen/penilaian_sidang_proyek", $data);
    }


    /**
     * Menentukan peran penilai berdasarkan penugasan pada sidang yang dipilih.
     * ID penilai dan peran tidak pernah diambil dari input pengguna.
     */
    private function resolvePeranPenilaiVisibilitas($idSidangSkripsi)
    {
        $sessionUser = session()->get('user_session');

        if (
            empty($sessionUser) ||
            empty($sessionUser['id']) ||
            empty($sessionUser['roles'][0])
        ) {
            return null;
        }

        $roleAkun = strtolower(trim($sessionUser['roles'][0]));
        $idPenilai = (int) $sessionUser['id'];
        $sidang = $this->sidangSkripsiModel->find($idSidangSkripsi);

        if (!$sidang) {
            return null;
        }

        $detailRows = $this->sidangSkripsiModel
            ->getDetailSidangSkripsiById($idSidangSkripsi);
        $detail = !empty($detailRows) ? $detailRows[0] : [];

        if ($roleAkun === 'klien') {
            $idKlien = (int) ($detail['id_klien'] ?? $sidang['klien'] ?? 0);
            return $idKlien === $idPenilai ? 'Klien' : null;
        }

        if (!in_array($roleAkun, ['dosen', 'dospem eksternal'], true)) {
            return null;
        }

        // Jenis skripsi reguler menggunakan nama peran dari relasi pembimbing,
        // sedangkan penilaian proyek menggunakan nama peran pada detail sidang.
        $skripsi = $this->skripsiModel->find($sidang['id_skripsi']);
        $jenisSkripsi = strtoupper(trim((string) ($skripsi['jenis'] ?? '')));

        if ($jenisSkripsi === 'SKRIPSI REGULER') {
            $pembimbing = $this->pembimbingModel
                ->getAllPembimbingByIdSkripsi($sidang['id_skripsi']);

            foreach (($pembimbing ?? []) as $item) {
                if ((int) ($item['id_dosen'] ?? 0) === $idPenilai) {
                    $peran = trim((string) ($item['role'] ?? ''));
                    if ($peran !== '') {
                        return ucwords(strtolower($peran));
                    }
                }
            }
        }

        $pemetaan = [
            'id_pembimbing1' => 'Pembimbing Ilmu',
            'id_pembimbing2' => 'Pembimbing Ilmu',
            'id_pembimbing_agama' => 'Pembimbing Agama',
            'dosen_penguji' => 'Penguji',
        ];

        foreach ($pemetaan as $kolom => $namaPeran) {
            if ((int) ($detail[$kolom] ?? $sidang[$kolom] ?? 0) === $idPenilai) {
                return $namaPeran;
            }
        }

        return null;
    }

    /**
     * Mengambil status visibilitas milik penilai yang sedang login.
     * Default Hide agar rincian tidak terbuka sebelum penilai memilih Show.
     */
    private function getStatusVisibilitasPenilai($idSidangSkripsi)
    {
        $peran = $this->resolvePeranPenilaiVisibilitas($idSidangSkripsi);
        $sessionUser = session()->get('user_session');

        if ($peran === null || empty($sessionUser['id'])) {
            return 0;
        }

        $row = db_connect()->table('penilaian_sidang_visibilitas')
            ->where('id_sidang_skripsi', (int) $idSidangSkripsi)
            ->where('id_penilai', (int) $sessionUser['id'])
            ->where('peran_penilai', $peran)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['ditampilkan'] : 0;
    }

    /** Mengubah visibilitas hasil milik penilai yang sedang login. */
    public function ubahVisibilitasHasilPenilaian($idSidangSkripsi)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->back();
        }

        $sessionUser = session()->get('user_session');
        if (empty($sessionUser) || empty($sessionUser['id'])) {
            return redirect()->to(base_url('auth/login'));
        }

        if (!$this->sidangSkripsiModel->find($idSidangSkripsi)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $peran = $this->resolvePeranPenilaiVisibilitas($idSidangSkripsi);
        if ($peran === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $ditampilkan = $this->request->getPost('ditampilkan');
        if (!in_array((string) $ditampilkan, ['0', '1'], true)) {
            return redirect()->back()->with('error', 'Status visibilitas tidak valid.');
        }

        $db = db_connect();
        $builder = $db->table('penilaian_sidang_visibilitas');
        $kunci = [
            'id_sidang_skripsi' => (int) $idSidangSkripsi,
            'id_penilai' => (int) $sessionUser['id'],
            'peran_penilai' => $peran,
        ];
        $existing = $builder->where($kunci)->get()->getRowArray();
        $data = [
            'ditampilkan' => (int) $ditampilkan,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $builder->where('id', (int) $existing['id'])->update($data);
        } else {
            $builder->insert($kunci + $data + ['created_at' => date('Y-m-d H:i:s')]);
        }

        session()->setFlashdata('message', [
            'icon' => 'success',
            'title' => 'Berhasil',
            'text' => ((int) $ditampilkan === 1)
                ? 'Hasil penilaian berhasil ditampilkan kepada mahasiswa.'
                : 'Hasil penilaian berhasil disembunyikan dari mahasiswa.',
        ]);

        return redirect()->back();
    }

    private function simpanPenilaianRubrikDinamis(array $nilaiKriteria)
    {
        $sessionUser = session()->get('user_session');
        $idSidang = (int) $this->request->getPost('id_sidang_skripsi');
        $idPenilai = (int) ($sessionUser['id'] ?? 0);
        $peranPenilai = $this->resolvePeranPenilaiVisibilitas($idSidang);

        if ($idSidang <= 0 || $idPenilai <= 0 || $peranPenilai === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $sidang = $this->sidangSkripsiModel->find($idSidang);
        $skripsi = $sidang ? $this->skripsiModel->find($sidang['id_skripsi']) : null;
        $mahasiswa = $skripsi && !empty($skripsi['npm'])
            ? $this->mahasiswaModel->find($skripsi['npm'])
            : null;

        if (!$mahasiswa) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $idJenisTA = (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0);
        if ($idJenisTA <= 0 && !empty($mahasiswa['id_prodi'])) {
            $namaJenis = trim((string) ($skripsi['jenis'] ?? ''));
            if (strtolower($namaJenis) === 'skripsi reguler') {
                $namaJenis = 'Skripsi';
            } elseif (strtolower($namaJenis) === 'publikasi ilmiah') {
                $namaJenis = 'Publikasi';
            }

            $jenisTA = db_connect()->table('jenis_tugas_akhir')
                ->select('id_jenis_tugas_akhir')
                ->where('id_prodi', (int) $mahasiswa['id_prodi'])
                ->where('LOWER(nama_jenis_tugas_akhir)', strtolower($namaJenis))
                ->where('status', 'aktif')
                ->get()
                ->getRowArray();

            $idJenisTA = (int) ($jenisTA['id_jenis_tugas_akhir'] ?? 0);
        }

        if ($idJenisTA <= 0) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Jenis tugas akhir untuk rubrik ini tidak ditemukan.'
            );
        }

        $rubrik = $this->getRubrikDinamisAktif(
            $idJenisTA,
            $peranPenilai,
            $idSidang,
            $idPenilai
        );

        $kriteriaAktif = [];
        foreach ($rubrik['kelompokDinamis'] as $kelompok) {
            foreach (($kelompok['kriteria'] ?? []) as $kriteria) {
                $kriteriaAktif[(int) $kriteria['id_kriteria']] = $kriteria;
            }
        }

        if (!$kriteriaAktif || count($nilaiKriteria) !== count($kriteriaAktif)) {
            session()->setFlashdata('message', [
                'icon' => 'error',
                'title' => 'Penilaian Belum Lengkap',
                'text' => 'Periksa kembali nilai pada semua kriteria rubrik sebelum menyimpan.',
            ]);
            return redirect()->back()->withInput();
        }

        $nilaiTersimpan = [];
        foreach ($kriteriaAktif as $idKriteria => $kriteria) {
            if (!array_key_exists($idKriteria, $nilaiKriteria)) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Penilaian Belum Lengkap',
                    'text' => 'Nilai untuk setiap kriteria rubrik wajib diisi.',
                ]);
                return redirect()->back()->withInput();
            }

            $nilai = trim((string) $nilaiKriteria[$idKriteria]);
            if ($nilai === '' || !is_numeric($nilai) || (float) $nilai < 0 || (float) $nilai > 100) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Nilai Tidak Valid',
                    'text' => 'Masukkan nilai angka antara 0 dan 100 pada setiap kriteria.',
                ]);
                return redirect()->back()->withInput();
            }

            $idTingkat = null;
            foreach (($kriteria['tingkat'] ?? []) as $tingkat) {
                $minimum = (float) ($tingkat['skor_min'] ?? 0);
                $maksimum = (float) ($tingkat['skor_max'] ?? 100);
                if ((float) $nilai >= $minimum && (float) $nilai <= $maksimum) {
                    $idTingkat = (int) ($tingkat['id_tingkat'] ?? 0);
                    break;
                }
            }

            if (!$idTingkat) {
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Nilai Di Luar Rentang Rubrik',
                    'text' => 'Nilai yang dimasukkan harus sesuai dengan rentang tingkat pada rubrik.',
                ]);
                return redirect()->back()->withInput();
            }

            $nilaiTersimpan[] = [
                'id_sidang_skripsi' => $idSidang,
                'id_penilai' => $idPenilai,
                'peran_penilai' => $peranPenilai,
                'id_versi' => (int) $rubrik['idVersi'],
                'id_kriteria' => $idKriteria,
                'id_tingkat' => $idTingkat,
                'nilai' => (float) $nilai,
            ];
        }

        $db = db_connect();
        $detailModel = new \App\Models\PenilaianSidangDetailModel();
        $db->transBegin();

        foreach ($nilaiTersimpan as $nilai) {
            if ($detailModel->simpanNilaiKriteria($nilai) === false) {
                $db->transRollback();
                log_message('error', 'Gagal menyimpan nilai rubrik dinamis: ' . json_encode([
                    'id_sidang_skripsi' => $idSidang,
                    'id_penilai' => $idPenilai,
                    'peran_penilai' => $peranPenilai,
                    'id_kriteria' => $nilai['id_kriteria'],
                ]));
                session()->setFlashdata('message', [
                    'icon' => 'error',
                    'title' => 'Simpan Penilaian Gagal',
                    'text' => 'Penilaian tidak berhasil disimpan. Silakan coba kembali.',
                ]);
                return redirect()->back()->withInput();
            }
        }

        if (!$db->transStatus()) {
            $db->transRollback();
            log_message('error', 'Transaksi penyimpanan rubrik dinamis gagal untuk sidang ' . $idSidang);
            session()->setFlashdata('message', [
                'icon' => 'error',
                'title' => 'Simpan Penilaian Gagal',
                'text' => 'Penilaian tidak berhasil disimpan. Silakan coba kembali.',
            ]);
            return redirect()->back()->withInput();
        }

        $db->transCommit();
        session()->setFlashdata('message', [
            'icon' => 'success',
            'title' => 'Penilaian Berhasil Disimpan',
            'text' => 'Nilai rubrik berhasil disimpan.',
        ]);

        return redirect()->back();
    }

    public function insertNilaiSidangSkripsiN()
    {
        //autentikasi
     

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $nilaiKriteria = $this->request->getPost('nilai_kriteria');
        if (
            is_array($nilaiKriteria)
            || $this->request->getPost('id_jenis_tugas_akhir') !== null
        ) {
            return $this->simpanPenilaianRubrikDinamis(
                is_array($nilaiKriteria) ? $nilaiKriteria : []
            );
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