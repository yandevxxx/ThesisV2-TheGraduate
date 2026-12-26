<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\BimbinganDosen;
use App\Libraries\DasborWisudawan;
use App\Libraries\PortalRouter;
use App\Libraries\RekapKelulusan;
use App\Libraries\TracerStudyGate;
use App\Models\MahasiswaTerplotModel;
use App\Models\SemesterModel;

/**
 * Controller Sisi "The Graduate" (Gateway & Router Utama)
 *
 * Menangani:
 * - Halaman pilihan (gateway) Thesis / Graduate setelah login: graduate/choose
 * - Pindah sisi: graduate/enter/{thesis|graduate}
 * - Dashboard per role: graduate/{admin_tendik|fakultas|prodi|alumni|dosen|mahasiswa}
 * - Halaman menu operasional & delegasi ke controller modular (Semester, SK Yudisium, Notifikasi, Profile)
 */
class Graduate extends BaseController
{
    /**
     * Batas bawah tanggal SK Yudisium yang dianggap terisi (filter "Sudah/Belum Ada SK").
     */
    public const TANGGAL_SK_MINIMUM = '1000-01-01';

    /**
     * Kolom nama dosen pembimbing di pendaftaran_wisuda yang dihitung kartu Dosen Pembimbing.
     */
    public const KOLOM_PEMBIMBING = ['pembimbing1', 'pembimbing2', 'pembimbing_agama'];

    /**
     * Pintu masuk sisi Graduate. Semua role diarahkan ke folder dashboard-nya.
     */
    public function index()
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);

        if (! PortalRouter::canUseGraduate($roles)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        return redirect()->to(base_url(PortalRouter::graduateLanding($roles)));
    }

    /* ------------------------------------------------------------------
     |  Dashboard per Role
     | ------------------------------------------------------------------ */

    public function admin_tendik()
    {
        $semesterGradModel = new \App\Models\SemesterGraduateModel();
        $daftarSemester    = $semesterGradModel->orderBy('kode', 'DESC')->findAll();
        $semesterAktif     = $semesterGradModel->getActiveSemester();

        // B-59: filter semester yang sama dengan statistik lain (tak dikenal = semester aktif, pilihan diingat).
        $selectedSemester = RekapKelulusan::semesterStatistik((string) $this->request->getGet('semester'), $daftarSemester, $semesterAktif);

        // Tabel dan kolom kode_semester dijamin oleh migrasi, sehingga tidak perlu
        // dicek ulang (SHOW TABLES / SHOW FIELDS) di setiap request dashboard.
        $filterSemester = $selectedSemester !== 'SEMUA';

        $terplotModel = new MahasiswaTerplotModel();
        $selesaiQuery = (new MahasiswaTerplotModel())->where('tanggal_sk_yudisium IS NOT NULL');
        $pendingQuery = (new MahasiswaTerplotModel())->where('tanggal_sk_yudisium IS NULL');
        $listQuery    = (new MahasiswaTerplotModel())->orderBy('nama', 'ASC');

        if ($filterSemester) {
            $terplotModel->where('kode_semester', $selectedSemester);
            $selesaiQuery->where('kode_semester', $selectedSemester);
            $pendingQuery->where('kode_semester', $selectedSemester);
            $listQuery->where('kode_semester', $selectedSemester);
        }

        $jumlahYudisium        = $terplotModel->countAllResults();
        $jumlahYudisiumSelesai = $selesaiQuery->countAllResults();
        $jumlahYudisiumPending = $pendingQuery->countAllResults();
        $semuaTerplot          = $listQuery->findAll();

        // Ambil mahasiswa terplot yang belum mendaftar wisuda (pada semester terpilih)
        $registeredNpms       = $this->getRegisteredWisudaNpms($selectedSemester !== 'SEMUA' ? $selectedSemester : null);
        $registeredMap        = array_flip($registeredNpms);
        $mahasiswaBelumDaftar = [];
        foreach ($semuaTerplot as $mhs) {
            $npmStr = (string) ($mhs['npm'] ?? '');
            if (! isset($registeredMap[$npmStr])) {
                $mahasiswaBelumDaftar[] = $mhs;
            }
        }
        $jumlahBelumDaftar = count($mahasiswaBelumDaftar);

        // Ambil jumlah pendaftaran wisuda dari tabel pendaftaran_wisuda (kecuali status DRAFT)
        $jumlahPendaftaran = null;
        try {
            $pendaftaranQuery = (new \App\Models\PendaftaranWisudaModel());
            $pendaftaranQuery->where('status_verifikasi !=', 'DRAFT');
            if ($filterSemester) {
                $pendaftaranQuery->where('kode_semester', $selectedSemester);
            }
            $jumlahPendaftaran = $pendaftaranQuery->countAllResults();
        } catch (\Throwable $e) {
            $jumlahPendaftaran = null;
        }

        // Ambil jumlah pengajuan SKL dari tabel pengajuan_skl (data riil)
        $jumlahPengajuanSkl = 0;
        try {
            $sklModel = new \App\Models\PengajuanSklModel();
            if ($filterSemester) {
                $sklModel->where('kode_semester', $selectedSemester);
            }
            $jumlahPengajuanSkl = $sklModel->countAllResults();
        } catch (\Throwable $e) {
            $jumlahPengajuanSkl = 0;
        }

        // Ambil jumlah calon wisudawan (biodata & berkas DISETUJUI, namun belum di-approve menjadi wisudawan)
        $jumlahCalonWisudawan = 0;
        try {
            $calonQuery = (new \App\Models\PendaftaranWisudaModel())
                ->groupStart()
                    ->groupStart()
                        ->where('status_biodata', 'DISETUJUI')
                        ->where('status_berkas', 'DISETUJUI')
                    ->groupEnd()
                    ->orWhere('status_verifikasi', 'DISETUJUI')
                ->groupEnd()
                ->groupStart()
                    ->where('status_wisudawan IS NULL', null, false)
                    ->orWhere('status_wisudawan !=', 'DISETUJUI')
                ->groupEnd();
            if ($filterSemester) {
                $calonQuery->where('kode_semester', $selectedSemester);
            }
            $jumlahCalonWisudawan = $calonQuery->countAllResults();
        } catch (\Throwable $e) {
            $jumlahCalonWisudawan = 0;
        }

        // Ambil jumlah wisudawan (calon wisudawan yang telah diapprove oleh tendik menjadi wisudawan)
        $jumlahWisudawan = 0;
        try {
            $wisudawanQuery = (new \App\Models\PendaftaranWisudaModel())
                ->groupStart()
                    ->groupStart()
                        ->where('status_biodata', 'DISETUJUI')
                        ->where('status_berkas', 'DISETUJUI')
                    ->groupEnd()
                    ->orWhere('status_verifikasi', 'DISETUJUI')
                ->groupEnd()
                ->where('status_wisudawan', 'DISETUJUI');
            if ($filterSemester) {
                $wisudawanQuery->where('kode_semester', $selectedSemester);
            }
            $jumlahWisudawan = $wisudawanQuery->countAllResults();
        } catch (\Throwable $e) {
            $jumlahWisudawan = 0;
        }

        // BUG-20: jumlah dosen pembimbing (ilmu 1, ilmu 2, agama) yang unik dari pendaftaran wisuda
        // yang sudah dikirim pada semester terpilih, menggantikan angka contoh di view.
        $jumlahDosenPembimbing = 0;
        try {
            $dosenQuery = \Config\Database::connect()->table('pendaftaran_wisuda')
                ->select(implode(', ', self::KOLOM_PEMBIMBING))
                ->where('status_verifikasi !=', 'DRAFT');
            if ($filterSemester) {
                $dosenQuery->where('kode_semester', $selectedSemester);
            }
            $jumlahDosenPembimbing = self::hitungDosenUnik($dosenQuery->get()->getResultArray());
        } catch (\Throwable $e) {
            $jumlahDosenPembimbing = 0;
        }

        return $this->dashboard('admin_tendik', 'The Graduate', [
            'jumlahDosenPembimbing' => $jumlahDosenPembimbing,
            'jumlahYudisium'        => $jumlahYudisium,
            'jumlahYudisiumSelesai' => $jumlahYudisiumSelesai,
            'jumlahYudisiumPending' => $jumlahYudisiumPending,
            'jumlahPendaftaran'     => $jumlahPendaftaran,
            'jumlahPengajuanSkl'    => $jumlahPengajuanSkl,
            'jumlahCalonWisudawan'  => $jumlahCalonWisudawan,
            'jumlahWisudawan'       => $jumlahWisudawan,
            'daftarSemester'        => $daftarSemester,
            'semesterAktif'         => $semesterAktif,
            'selectedSemester'      => $selectedSemester,
            'jumlahBelumDaftar'     => $jumlahBelumDaftar,
            'mahasiswaBelumDaftar'  => $mahasiswaBelumDaftar,
        ]);
    }

    /**
     * Jumlah nama dosen pembimbing yang berbeda; huruf besar/kecil dan spasi ganda diabaikan,
     * isian kosong atau "-" tidak dihitung.
     *
     * @param array<int, array<string, mixed>> $rows baris pendaftaran_wisuda
     */
    public static function hitungDosenUnik(array $rows): int
    {
        $nama = [];
        foreach ($rows as $row) {
            foreach (self::KOLOM_PEMBIMBING as $kolom) {
                $dosen = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) ($row[$kolom] ?? ''))));
                if ($dosen !== '' && $dosen !== '-') {
                    $nama[$dosen] = true;
                }
            }
        }

        return count($nama);
    }

    public function fakultas()
    {
        return $this->dashboard('fakultas', 'The Graduate');
    }

    public function prodi()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        // B-60: jumlah lulus dan calon wisuda program studi ini, sesuai filter semester.
        $daftarSemester   = (new \App\Models\SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
        $selectedSemester = RekapKelulusan::semesterStatistik((string) $this->request->getGet('semester'), $daftarSemester);
        $prodi            = RekapKelulusan::prodiPengguna($userData);

        return $this->dashboard('prodi', 'The Graduate', [
            'daftarSemester'   => $daftarSemester,
            'selectedSemester' => $selectedSemester,
            'namaProdi'        => $prodi['nama'] ?? '',
            'rekap'            => $prodi !== null ? (new RekapKelulusan())->hitung((int) $prodi['id'], $selectedSemester) : null,
        ]);
    }

    public function alumni()
    {
        $userData = session()->get('user_session');

        return $this->dashboard('alumni', 'The Graduate', [
            // BUG-25: status dasbor dibaca dari data wisudawan, bukan data contoh.
            'ringkasan' => is_array($userData) ? DasborWisudawan::ringkasan(TracerStudyGate::resolveNpm($userData)) : null,
        ]);
    }

    /**
     * Dosen melihat mahasiswa yang memilihnya di Biodata Wisuda sebagai Pembimbing Ilmu 1/2,
     * Pembimbing Agama, atau Dosen Penguji Sidang (hanya baca).
     */
    public function dosen()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $daftarSemester   = (new \App\Models\SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
        $selectedSemester = RekapKelulusan::semesterStatistik((string) $this->request->getGet('semester'), $daftarSemester);
        $peran            = (string) $this->request->getGet('peran');
        if (! isset(BimbinganDosen::PERAN[$peran])) {
            $peran = 'pembimbing1';
        }

        // Akun yang tidak terhubung ke tabel dosen tidak mendapat data siapa pun.
        $dosen  = BimbinganDosen::dosenPengguna($userData);
        $daftar = $dosen !== null ? BimbinganDosen::daftar((string) $dosen['nama'], $peran, $selectedSemester) : [];

        return $this->dashboard('dosen', 'Mahasiswa Bimbingan', [
            'dosen'            => $dosen,
            'jumlah'           => $dosen !== null ? BimbinganDosen::hitung((string) $dosen['nama'], $selectedSemester) : [],
            'daftar'           => $daftar,
            // B-71/72, B-74/75: berkas mahasiswa yang diunggah Staf.
            'petaBerkas'       => \App\Libraries\BerkasMahasiswa::peta(array_column($daftar, 'npm')),
            'peranAktif'       => $peran,
            'daftarSemester'   => $daftarSemester,
            'selectedSemester' => $selectedSemester,
        ]);
    }

    public function mahasiswa()
    {
        return $this->dashboard('mahasiswa', 'The Graduate');
    }

    /* ------------------------------------------------------------------
     |  Menu Halaman Operasional
     | ------------------------------------------------------------------ */

    public function berkas()
    {
        return $this->halamanMenu('berkas', 'Berkas');
    }

    public function pendaftaran_wisuda()
    {
        $controller = new PendaftaranWisudaController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->index();
    }

    public function previewBerkas($fileName = null)
    {
        $controller = new PendaftaranWisudaController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->previewBerkas($fileName);
    }

    public function belum_mendaftar()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! PortalRouter::canUseGraduate($roles)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $folder = PortalRouter::graduateFolder($roles);
        if ($folder !== 'admin_tendik' && $folder !== 'fakultas') {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $semesterGradModel = new \App\Models\SemesterGraduateModel();
        $daftarSemester    = $semesterGradModel->orderBy('kode', 'DESC')->findAll();
        $semesterAktifObj  = $semesterGradModel->getActiveSemester();
        $kodeSemesterAktif = ! empty($semesterAktifObj['kode']) ? (string) $semesterAktifObj['kode'] : '';

        $semesterMap = [];
        foreach ($daftarSemester as $sem) {
            $semesterMap[(string) $sem['kode']] = \App\Models\SemesterGraduateModel::formatNama($sem['nama'] ?? null, $sem['kode'] ?? null);
        }

        $rawSemester = $this->request->getGet('semester');
        if ($rawSemester === null) {
            // Default ke semester aktif di The Graduate jika tidak ada parameter URL
            $selectedSemester = $kodeSemesterAktif !== '' ? $kodeSemesterAktif : 'SEMUA';
        } else {
            $selectedSemester = trim((string) $rawSemester);
            if ($selectedSemester === '' || strtoupper($selectedSemester) === 'SEMUA') {
                $selectedSemester = 'SEMUA';
            }
        }

        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'status'   => strtolower(trim((string) $this->request->getGet('status'))),
            'sk'       => strtolower(trim((string) $this->request->getGet('sk'))),
            'semester' => $selectedSemester,
        ];

        if (! in_array($filters['status'], ['baru', 'transfer'], true)) {
            $filters['status'] = '';
        }
        if (! in_array($filters['sk'], ['ada', 'belum'], true)) {
            $filters['sk'] = '';
        }

        // Kolom kode_semester dijamin oleh migrasi AddKodeSemesterToMahasiswaTerplot.
        $semesterParam  = ($filters['semester'] !== '' && $filters['semester'] !== 'SEMUA') ? $filters['semester'] : null;
        $registeredNpms = $this->getRegisteredWisudaNpms($semesterParam);
        $registeredMap  = array_flip($registeredNpms);

        // 1. Query dasar untuk menghitung total mahasiswa terplot belum mendaftar (sesuai scope semester)
        $baseTerplotModel = new MahasiswaTerplotModel();
        if ($semesterParam !== null) {
            $baseTerplotModel->where('kode_semester', $semesterParam);
        }
        $baseTerplotList = $baseTerplotModel->findAll();
        $totalBelumDaftar = 0;
        foreach ($baseTerplotList as $mhs) {
            $npmStr = (string) ($mhs['npm'] ?? '');
            if (! isset($registeredMap[$npmStr])) {
                $totalBelumDaftar++;
            }
        }

        // 2. Query dengan filter pencarian, status, dan SK Yudisium
        $terplotModel = new MahasiswaTerplotModel();
        $terplotModel->orderBy('nama', 'ASC');

        if ($semesterParam !== null) {
            $terplotModel->where('kode_semester', $semesterParam);
        }
        if ($filters['status'] !== '') {
            $terplotModel->where('status', $filters['status']);
        }
        // BUG-19: kolom DATE tidak boleh dibandingkan dengan '' atau '0000-00-00'; MySQL mode strict
        // menolaknya (error 1525) dan daftar menjadi kosong. Pembanding tanggal valid tetap menyaring
        // tanggal nol yang mungkin tersimpan di server tanpa mode strict.
        if ($filters['sk'] === 'ada') {
            $terplotModel->where('tanggal_sk_yudisium >', self::TANGGAL_SK_MINIMUM);
        } elseif ($filters['sk'] === 'belum') {
            $terplotModel->groupStart()
                ->where('tanggal_sk_yudisium IS NULL')
                ->orWhere('tanggal_sk_yudisium <', self::TANGGAL_SK_MINIMUM)
                ->groupEnd();
        }
        if ($filters['q'] !== '') {
            $terplotModel->groupStart()
                ->like('npm', $filters['q'])
                ->orLike('nama', $filters['q'])
                ->groupEnd();
        }

        $semuaTerplot = $terplotModel->findAll();

        $daftarBelumDaftar = [];
        foreach ($semuaTerplot as $mhs) {
            $npmStr = (string) ($mhs['npm'] ?? '');
            if (! isset($registeredMap[$npmStr])) {
                $daftarBelumDaftar[] = $mhs;
            }
        }

        session()->set('active_side', 'graduate');

        return view('The-Graduate-Web/admin_tendik/belum_mendaftar', [
            'title'             => 'Mahasiswa Belum Mendaftar Wisuda',
            'user'              => $userData,
            'role'              => $roles,
            'daftarBelumDaftar' => $daftarBelumDaftar,
            'daftarSemester'    => $daftarSemester,
            'semesterMap'       => $semesterMap,
            'kodeSemesterAktif' => $kodeSemesterAktif,
            'totalBelumDaftar'  => $totalBelumDaftar,
            'filters'           => $filters,
        ]);
    }

    public function tracer_studi()
    {
        $controller = new TracerStudiController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->formMahasiswa();
    }

    public function pertanyaan_tracer_studi()
    {
        $controller = new TracerStudiController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->daftarPertanyaan();
    }

    public function skl()
    {
        $controller = new SklController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->index();
    }

    public function pengambilan_ijazah()
    {
        $controller = new PengambilanIjazahController();
        $controller->initController($this->request, $this->response, $this->logger);

        return $controller->index();
    }

    public function calon_wisudawan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! PortalRouter::canUseGraduate($roles)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        $semModel       = new \App\Models\SemesterGraduateModel();
        $daftarSemester = $semModel->orderBy('kode', 'DESC')->findAll();
        $semAktif       = $semModel->getActiveSemester();

        $selectedSemester = trim((string) ($this->request->getGet('semester') ?? ''));
        if ($selectedSemester === '') {
            $selectedSemester = $semAktif['kode'] ?? ($daftarSemester[0]['kode'] ?? 'SEMUA');
        }

        $q = trim((string) ($this->request->getGet('cari') ?? $this->request->getGet('q') ?? ''));

        // Prodi/Kaprodi hanya melihat mahasiswa program studinya sendiri.
        $syaratProdi = RekapKelulusan::syaratProdi($userData);

        $pendaftaranModel = new \App\Models\PendaftaranWisudaModel();
        $builder = $pendaftaranModel->builder();
        if ($syaratProdi !== null) {
            $builder->where($syaratProdi, null, false);
        }
        $builder->groupStart()
            ->where('status_verifikasi', 'DISETUJUI')
            ->orGroupStart()
                ->where('status_biodata', 'DISETUJUI')
                ->where('status_berkas', 'DISETUJUI')
            ->groupEnd()
        ->groupEnd()
        ->groupStart()
            ->where('status_wisudawan IS NULL', null, false)
            ->orWhere('status_wisudawan !=', 'DISETUJUI')
        ->groupEnd();

        if ($selectedSemester !== 'SEMUA') {
            $builder->where('kode_semester', $selectedSemester);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('npm', $q)
                ->orLike('nama', $q)
                ->orLike('nik', $q)
                ->orLike('prodi', $q)
                ->groupEnd();
        }

        $daftarCalon = $builder->orderBy('id', 'DESC')->get()->getResultArray();

        $folder = PortalRouter::graduateFolder($roles) ?? 'admin_tendik';
        if ($folder !== 'admin_tendik' && $folder !== 'fakultas') {
            $folder = 'admin_tendik';
        }

        return view("The-Graduate-Web/{$folder}/calon_wisudawan", [
            'title'            => 'Calon Wisudawan',
            'user'             => $userData,
            'role'             => $roles,
            'daftarCalon'      => $daftarCalon,
            'dataTambahanMap'  => (new \App\Models\DataTambahanMahasiswaModel())->mapByNpm(array_column($daftarCalon, 'npm')),
            'daftarSemester'   => $daftarSemester,
            'selectedSemester' => $selectedSemester,
            'kataCari'         => $q,
        ]);
    }

    public function mahasiswa_wisudawan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! PortalRouter::canUseGraduate($roles)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        $semModel       = new \App\Models\SemesterGraduateModel();
        $daftarSemester = $semModel->orderBy('kode', 'DESC')->findAll();
        $semAktif       = $semModel->getActiveSemester();

        $selectedSemester = trim((string) ($this->request->getGet('semester') ?? ''));
        if ($selectedSemester === '') {
            $selectedSemester = $semAktif['kode'] ?? ($daftarSemester[0]['kode'] ?? 'SEMUA');
        }

        $q = trim((string) ($this->request->getGet('q') ?? ''));

        // Prodi/Kaprodi hanya melihat mahasiswa program studinya sendiri.
        $syaratProdi = RekapKelulusan::syaratProdi($userData);

        $daftarWisudawan = (new \App\Models\PendaftaranWisudaModel())
            ->builderWisudawan($selectedSemester, $q, $syaratProdi)
            ->orderBy('id', 'DESC')->get()->getResultArray();

        $folder = PortalRouter::graduateFolder($roles) ?? 'admin_tendik';
        if ($folder !== 'admin_tendik' && $folder !== 'fakultas') {
            $folder = 'admin_tendik';
        }

        return view("The-Graduate-Web/{$folder}/mahasiswa_wisudawan", [
            'title'                => 'Mahasiswa Wisudawan',
            'user'                 => $userData,
            'role'                 => $roles,
            'daftarWisudawan'      => $daftarWisudawan,
            'dataTambahanMap'      => (new \App\Models\DataTambahanMahasiswaModel())->mapByNpm(array_column($daftarWisudawan, 'npm')),
            'daftarSemester'       => $daftarSemester,
            'selectedSemester'     => $selectedSemester,
            'kataCari'             => $q,
            'tautanTracerLanjutan' => (new \App\Models\PengaturanGraduateModel())->getTautanTracerLanjutan(),
            'tanggalSkMap'         => \App\Libraries\TracerLanjutanNotifier::mapTanggalSkYudisiumByNpm(array_column($daftarWisudawan, 'npm')),
            'angkatanMap'          => $this->angkatanMap(array_column($daftarWisudawan, 'npm')),
        ]);
    }

    /** B-63: tahun angkatan per NPM untuk menghitung masa studi di detail wisudawan. */
    private function angkatanMap(array $npms): array
    {
        $npms = array_values(array_unique(array_filter(array_map('strval', $npms))));
        if ($npms === []) {
            return [];
        }
        $rows = \Config\Database::connect()->table('mahasiswa')
            ->select('npm, angkatan')->whereIn('npm', $npms)->get()->getResultArray();

        return array_column($rows, 'angkatan', 'npm');
    }

    public function dosen_pembimbing()
    {
        return $this->halamanMenu('dosen_pembimbing', 'Dosen Pembimbing');
    }

    public function persyaratan()
    {
        return (new PersyaratanWisudaController())->index();
    }

    public function persyaratanStore()
    {
        return (new PersyaratanWisudaController())->store();
    }

    public function persyaratanUpdate()
    {
        return (new PersyaratanWisudaController())->update();
    }

    public function persyaratanDelete($id = null)
    {
        return (new PersyaratanWisudaController())->delete($id);
    }

    public function persyaratanToggleStatus($id = null)
    {
        return (new PersyaratanWisudaController())->toggleStatus($id);
    }

    public function persyaratanReorder()
    {
        return (new PersyaratanWisudaController())->reorder();
    }

    /* ------------------------------------------------------------------
     |  Delegasi Modul Semester (SemesterController)
     | ------------------------------------------------------------------ */

    public function semester()
    {
        return (new SemesterController())->index();
    }

    public function semesterStore()
    {
        return (new SemesterController())->store();
    }

    public function semesterUpdate()
    {
        return (new SemesterController())->update();
    }

    public function semesterActivate($kode = null)
    {
        return (new SemesterController())->activate($kode);
    }

    public function semesterNonactivate($kode = null)
    {
        return (new SemesterController())->nonactivate($kode);
    }

    public function semesterDelete($kode = null)
    {
        return (new SemesterController())->delete($kode);
    }

    /* ------------------------------------------------------------------
     |  Delegasi Modul SK Yudisium (SkYudisiumController)
     | ------------------------------------------------------------------ */

    public function sk_yudisium()
    {
        return (new SkYudisiumController())->index();
    }

    public function skYudisiumDownloadTemplate()
    {
        return (new SkYudisiumController())->downloadTemplate();
    }

    public function skYudisiumUpload()
    {
        return (new SkYudisiumController())->upload();
    }

    public function skYudisiumPreview()
    {
        return (new SkYudisiumController())->preview();
    }

    public function skYudisiumSave()
    {
        return (new SkYudisiumController())->save();
    }

    public function skYudisiumClearPreview()
    {
        return (new SkYudisiumController())->clearPreview();
    }

    public function skYudisiumSetTanggal()
    {
        return (new SkYudisiumController())->setTanggal();
    }

    public function skYudisiumBulkSetTanggal()
    {
        return (new SkYudisiumController())->bulkSetTanggal();
    }

    public function skYudisiumUpdateStatus()
    {
        return (new SkYudisiumController())->updateStatus();
    }

    public function skYudisiumDelete()
    {
        return (new SkYudisiumController())->delete();
    }

    public function skYudisiumStore()
    {
        return (new SkYudisiumController())->store();
    }

    /* ------------------------------------------------------------------
     |  Delegasi Modul Notifikasi (NotificationController)
     | ------------------------------------------------------------------ */

    public function fetchNotif()
    {
        return (new NotificationController())->fetchNotif();
    }

    public function markAsRead()
    {
        return (new NotificationController())->markAsRead();
    }

    public function semua_notifikasi()
    {
        return (new NotificationController())->semua_notifikasi();
    }

    /* ------------------------------------------------------------------
     |  Delegasi Modul Profil (ProfileController)
     | ------------------------------------------------------------------ */

    public function profile()
    {
        return (new ProfileController())->profile();
    }

    public function saveProfile()
    {
        return (new ProfileController())->saveProfile();
    }

    /* ------------------------------------------------------------------
     |  Chooser & Portal Switcher
     | ------------------------------------------------------------------ */

    /**
     * Halaman pilihan: Thesis atau The Graduate.
     * Semua user yang sudah login boleh melihat chooser; kartu Graduate
     * disembunyikan untuk role yang belum memiliki akses.
     */
    public function choose()
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);

        return view('The-Graduate-Web/choose', [
            'title'           => 'Pilih Sisi Portal',
            'user'            => $userData,
            'role'            => $roles,
            'canUseGraduate'  => PortalRouter::canUseGraduate($roles),
            'graduateLanding' => PortalRouter::graduateLanding($roles),
            'thesisLanding'   => PortalRouter::thesisLanding($roles),
        ]);
    }

    /**
     * Menentukan sisi yang dipilih: /graduate/enter/thesis | /graduate/enter/graduate
     */
    public function enter($sisi = 'thesis')
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);

        if ($sisi === 'graduate') {
            if (! PortalRouter::canUseGraduate($roles)) {
                return redirect()->to(base_url(PortalRouter::CHOOSER))
                    ->with('error', 'The Graduate belum tersedia untuk peran Anda.');
            }

            session()->set('active_side', 'graduate');

            return redirect()->to(base_url(PortalRouter::graduateLanding($roles)));
        }

        session()->set('active_side', 'thesis');

        return redirect()->to(base_url(PortalRouter::thesisLanding($roles)));
    }

    /* ------------------------------------------------------------------
     |  Helper Private
     | ------------------------------------------------------------------ */

    private function ensureMahasiswaPlotted(): ?array
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return null;
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return $userData;
        }

        $npm = $userData['npm'] ?? $userData['id'] ?? null;
        if (! $npm) {
            return null;
        }

        $terplotModel = new MahasiswaTerplotModel();
        $isPlotted    = $terplotModel->where('npm', $npm)->countAllResults() > 0;

        if (! $isPlotted) {
            return false;
        }

        return $userData;
    }

    private function dashboard($folder, $title, array $extraData = [])
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);

        if (PortalRouter::graduateFolder($roles) !== $folder) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        $view = "The-Graduate-Web/{$folder}/dashboard";

        if (! is_file(APPPATH . "Views/{$view}.php")) {
            $view = 'The-Graduate-Web/dashboard';
        }

        $viewData = array_merge([
            'title' => $title,
            'user'  => $userData,
            'role'  => $roles,
        ], $extraData);

        return view($view, $viewData);
    }

    private function halamanMenu($halaman, $judul, $fiturTerplot = null, bool $wajibTracerAwal = false)
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);

        if (! PortalRouter::canUseGraduate($roles)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $folder = PortalRouter::graduateFolder($roles);

        if ($folder === null) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        // Fitur khusus mahasiswa hanya boleh dibuka setelah terplot SK Yudisium
        // dan (jika diwajibkan) telah mengisi Tracer Study Awal.
        if ($folder === 'mahasiswa' && $fiturTerplot !== null) {
            if ($this->mahasiswaBelumTerplot($userData)) {
                session()->set('active_side', 'graduate');

                return view('The-Graduate-Web/mahasiswa/belum_terplot', [
                    'title' => 'Akses Ditolak',
                    'user'  => $userData,
                    'role'  => $roles,
                    'fitur' => $fiturTerplot,
                ]);
            }

            if ($wajibTracerAwal && ! TracerStudyGate::hasCompletedTracerAwal(TracerStudyGate::resolveNpm($userData))) {
                session()->set('active_side', 'graduate');

                return TracerStudyGate::lockedView($userData, $roles, $fiturTerplot);
            }
        }

        // Halaman belum tersedia untuk role ini -> fallback ke admin_tendik jika fakultas, atau kembali ke dashboard.
        if (! is_file(APPPATH . "Views/The-Graduate-Web/{$folder}/{$halaman}.php")) {
            if ($folder === 'fakultas' && is_file(APPPATH . "Views/The-Graduate-Web/admin_tendik/{$halaman}.php")) {
                $folder = 'admin_tendik';
            } else {
                return redirect()->to(base_url(PortalRouter::graduateLanding($roles)));
            }
        }

        session()->set('active_side', 'graduate');

        return view("The-Graduate-Web/{$folder}/{$halaman}", [
            'title' => $judul,
            'user'  => $userData,
            'role'  => $roles,
        ]);
    }

    private function mahasiswaBelumTerplot(array $userData): bool
    {
        $npm = $userData['npm'] ?? $userData['id'] ?? null;

        if (! $npm) {
            return true;
        }

        $terplotModel = new MahasiswaTerplotModel();

        return $terplotModel->where('npm', $npm)->countAllResults() === 0;
    }

    /**
     * Mendapatkan daftar NPM mahasiswa yang sudah mengajukan pendaftaran wisuda.
     *
     * @param string|null $semester Kode semester opsional untuk memfilter pendaftaran
     * @return string[]
     */
    public function getRegisteredWisudaNpms(?string $semester = null): array
    {
        $registered = [];

        // BUG-07: tanpa tabel pendaftaran_wisuda hasilnya kosong, bukan NPM contoh.
        // BUG-09: tabel dan kolom kode_semester dijamin oleh migrasi, jadi tidak dicek ulang
        // (SHOW TABLES / SHOW COLUMNS) di setiap request; bila tabel tidak ada, query gagal dan
        // ditangkap di bawah sehingga hasilnya tetap kosong.
        try {
            $builder = \Config\Database::connect()->table('pendaftaran_wisuda')->select('npm');
            $builder->where('status_verifikasi !=', 'DRAFT');
            if ($semester !== null && $semester !== '' && $semester !== 'SEMUA') {
                $builder->where('kode_semester', $semester);
            }
            $rows       = $builder->get()->getResultArray();
            $registered = array_map('strval', array_column($rows, 'npm'));
        } catch (\Throwable $e) {
            $registered = [];
        }

        return $registered;
    }
}
