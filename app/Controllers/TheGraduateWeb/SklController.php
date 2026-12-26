<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\TracerStudyGate;
use App\Models\AkunModel;
use App\Models\BerkasPengajuanSklModel;
use App\Models\MahasiswaModel;
use App\Models\MahasiswaTerplotModel;
use App\Models\PendaftaranWisudaModel;
use App\Models\PengajuanSklModel;
use App\Models\PersyaratanSklModel;
use App\Models\ProgramStudiModel;

/**
 * Controller Layanan & Pengambilan SKL (Surat Keterangan Lulus) Sisi The Graduate
 *
 * Mengelola:
 * - Persyaratan SKL dinamis (CRUD, aktivasi, reorder oleh tendik/admin)
 * - Pengajuan dan upload berkas persyaratan oleh mahasiswa
 * - Verifikasi kelayakan SKL oleh tendik/admin (fakultas hanya melihat)
 */
class SklController extends BaseController
{
    /** Peran yang boleh melihat data pengelolaan SKL. */
    public const ROLE_LIHAT = ['tendik', 'staf', 'admin', 'fakultas'];

    /** BUG-10: peran yang boleh mengubah pengajuan maupun persyaratan SKL. */
    public const ROLE_UBAH = ['tendik', 'staf', 'admin'];

    protected PersyaratanSklModel $persyaratanModel;
    protected PengajuanSklModel $pengajuanModel;
    protected BerkasPengajuanSklModel $berkasModel;

    public function __construct()
    {
        $this->persyaratanModel = new PersyaratanSklModel();
        $this->pengajuanModel   = new PengajuanSklModel();
        $this->berkasModel      = new BerkasPengajuanSklModel();
    }

    /**
     * Memastikan pengguna memiliki salah satu peran pengelola SKL. Bawaannya hanya Staf
     * (ROLE_UBAH); aksi yang hanya membaca dapat memakai ROLE_LIHAT agar Fakultas ikut.
     */
    private function ensureManager(array $peran = self::ROLE_UBAH): ?array
    {
        $userData = session()->get('user_session');

        if (! $userData) {
            return null;
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! PortalRouter::canUseGraduate($roles)) {
            return null;
        }

        if (! AccessControl::hasAnyRole($roles, $peran)) {
            return null;
        }

        return [
            'user'   => $userData,
            'roles'  => $roles,
            'akunId' => $userData['akun_id'] ?? $userData['id'] ?? null,
        ];
    }

    /**
     * Memeriksa apakah mahasiswa telah memiliki biodata wisuda yang berstatus DISETUJUI oleh Tendik.
     */
    public function isBiodataApproved(string $npm): bool
    {
        if ($npm === '') {
            return false;
        }

        try {
            $pendaftaranModel = new \App\Models\PendaftaranWisudaModel();
            $pendaftaran      = $pendaftaranModel->getByNpm($npm);
            if ($pendaftaran === null) {
                return false;
            }

            $statusBiodata = strtoupper((string) ($pendaftaran['status_biodata'] ?? ''));
            $statusVerif   = strtoupper((string) ($pendaftaran['status_verifikasi'] ?? ''));
            return ($statusBiodata === 'DISETUJUI' || $statusVerif === 'DISETUJUI');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Memvalidasi prasyarat SK Yudisium, Tracer Study Awal, dan persetujuan Biodata untuk aksi JSON mahasiswa SKL.
     */
    protected function guardMahasiswaJsonAction(string $npm)
    {
        if ($npm === '') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Identitas NPM tidak ditemukan pada sesi Anda.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ((new MahasiswaTerplotModel())->where('npm', $npm)->first() === null) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengakses layanan SKL.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if (! TracerStudyGate::hasCompletedTracerAwal($npm)) {
            return $this->response->setJSON(TracerStudyGate::lockedJsonPayload('SKL'));
        }

        if (! $this->isBiodataApproved($npm)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Layanan SKL belum dapat diakses: Biodata Wisuda Anda belum disetujui oleh Staf.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        return null;
    }

    /**
     * Endpoint rute langsung: SKL Kelola (graduate/skl_kelola)
     */
    public function sklKelola()
    {
        return $this->indexWithTab('kelola');
    }

    /**
     * Endpoint rute langsung: SKL Mahasiswa (graduate/skl_mahasiswa)
     */
    public function sklMahasiswa()
    {
        return $this->indexWithTab('mahasiswa');
    }

    /**
     * Halaman utama SKL (mengarahkan ke view mahasiswa atau tendik sesuai role)
     */
    public function index()
    {
        $tab = trim((string) ($this->request->getGet('tab') ?? ''));
        return $this->indexWithTab($tab === 'kelola' ? 'kelola' : 'mahasiswa');
    }

    /**
     * Handler utama perutean tab SKL Kelola vs SKL Mahasiswa
     */
    protected function indexWithTab(string $activeTab = 'mahasiswa')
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

        if (in_array('mahasiswa', $roles, true)) {
            return $this->indexMahasiswa($userData, $roles);
        }

        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return $this->indexAdminTendik($userData, $roles, $activeTab);
        }

        return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
    }

    /**
     * Tampilan SKL sisi Mahasiswa
     */
    protected function indexMahasiswa(array $userData, array $roles)
    {
        // Gatekeeper SK Yudisium & Tracer Study Awal
        $terplot = null;
        $blocked = TracerStudyGate::guardMahasiswaView(
            $userData,
            $roles,
            'layanan SKL',
            'layanan SKL',
            $terplot
        );
        if ($blocked !== null) {
            return $blocked;
        }

        $npm = TracerStudyGate::resolveNpm($userData);

        // Gatekeeper: Biodata Wisuda harus DISETUJUI oleh Tendik terlebih dahulu
        $pendaftaranModel = new \App\Models\PendaftaranWisudaModel();
        $pendaftaran      = $npm !== '' ? $pendaftaranModel->getByNpm($npm) : null;
        $statusBiodata    = strtoupper((string) ($pendaftaran['status_biodata'] ?? ''));

        if (! $this->isBiodataApproved($npm)) {
            return view('The-Graduate-Web/mahasiswa/biodata_belum_disetujui', [
                'title'         => 'Akses SKL Belum Dibuka',
                'user'          => $userData,
                'role'          => $roles,
                'pendaftaran'   => $pendaftaran,
                'statusBiodata' => $statusBiodata,
            ]);
        }

        // Ambil daftar persyaratan SKL aktif secara dinamis dari database
        $daftarPersyaratan = $this->persyaratanModel->getPersyaratanAktif();

        // Ambil data pengajuan SKL jika sudah pernah mengajukan
        $pengajuan = $this->pengajuanModel->getByNpm($npm);

        // Ambil peta berkas yang sudah diunggah oleh mahasiswa
        $berkasMap = $this->berkasModel->getBerkasMapByNpm($npm);

        // B-32: data tambahan (HP baru, LinkedIn, Gmail) diisi bersama pengajuan SKL dan dapat diperbarui kapan saja.
        $dataTambahan        = (new \App\Models\DataTambahanMahasiswaModel())->getByNpm($npm);
        $prefillDataTambahan = DataTambahanController::prefill($dataTambahan, $pengajuan, $pendaftaran, $userData);

        return view('The-Graduate-Web/mahasiswa/skl', [
            'dataTambahan'        => $dataTambahan,
            'prefillDataTambahan' => $prefillDataTambahan,
            'emailNotifikasi'     => $prefillDataTambahan['email'],
            'title'             => 'SKL',
            'user'              => $userData,
            'role'              => $roles,
            'daftarPersyaratan' => $daftarPersyaratan,
            'pengajuan'         => $pengajuan,
            'berkasMap'         => $berkasMap,
            'terplot'           => $terplot,
        ]);
    }

    /**
     * Tampilan SKL sisi Admin & Tendik (SKL Kelola + SKL Mahasiswa)
     */
    protected function indexAdminTendik(array $userData, array $roles, string $activeTab = 'mahasiswa')
    {
        // 1. Ambil seluruh persyaratan SKL (untuk tab SKL Kelola Dinamis)
        $semuaPersyaratan = $this->persyaratanModel->orderBy('urutan', 'ASC')->orderBy('id', 'ASC')->findAll();

        // 2. Ambil persyaratan aktif (untuk header kolom dan badge dokumen di tabel pengajuan SKL Mahasiswa)
        $persyaratanAktif = $this->persyaratanModel->getPersyaratanAktif();

        // 3. Ambil daftar semester untuk filter periode
        $semModel          = new \App\Models\SemesterGraduateModel();
        $daftarSemester    = $semModel->orderBy('kode', 'DESC')->findAll();
        $semAktifObj       = $semModel->getActiveSemester();
        $kodeSemesterAktif = ! empty($semAktifObj['kode']) ? (string) $semAktifObj['kode'] : '';

        $rawSemester = $this->request->getGet('semester');
        if ($rawSemester === null) {
            // Default ke semester aktif di The Graduate jika belum ada input filter
            $semesterAktif = $kodeSemesterAktif !== '' ? $kodeSemesterAktif : 'semua';
        } else {
            $semesterAktif = trim((string) $rawSemester);
            if ($semesterAktif === '' || strtolower($semesterAktif) === 'semua') {
                $semesterAktif = 'semua';
            }
        }

        // 4. Filter pencarian, status, dan semester
        $filterStatus = trim((string) ($this->request->getGet('status') ?? ''));
        $kataCari     = trim((string) ($this->request->getGet('cari') ?? ''));

        $daftarPengajuan = $this->pengajuanModel->getFiltered(
            $filterStatus !== '' ? $filterStatus : null,
            $kataCari !== '' ? $kataCari : null,
            $semesterAktif !== 'semua' ? $semesterAktif : null
        );

        // Ambil berkas-berkas per NPM mahasiswa
        $npms = array_column($daftarPengajuan, 'npm');
        $berkasPerMahasiswa = $this->berkasModel->getBerkasMapGroupedByNpm($npms);

        return view('The-Graduate-Web/admin_tendik/skl', [
            'title'              => $activeTab === 'kelola' ? 'SKL Kelola' : 'SKL Mahasiswa',
            'user'               => $userData,
            'role'               => $roles,
            'daftarPengajuan'    => $daftarPengajuan,
            'persyaratanAktif'   => $persyaratanAktif,
            'semuaPersyaratan'   => $semuaPersyaratan,
            'berkasPerMahasiswa' => $berkasPerMahasiswa,
            'daftarSemester'     => $daftarSemester,
            'semesterAktif'      => $semesterAktif,
            'kodeSemesterAktif'  => $kodeSemesterAktif,
            'pilihanStatus'      => $filterStatus,
            'kataCari'           => $kataCari,
            'activeTab'          => $activeTab,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Operasional Mahasiswa: Upload, Hapus Berkas, & Submit Pengajuan
     | ------------------------------------------------------------------ */

    /**
     * Upload dokumen persyaratan SKL oleh mahasiswa (AJAX)
     */
    public function uploadBerkas()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Silakan login terlebih dahulu.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Akses ditolak: Hanya mahasiswa yang dapat mengunggah berkas SKL.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($guardResponse = $this->guardMahasiswaJsonAction($npm)) {
            return $guardResponse;
        }

        // Cek pengajuan yang sudah disetujui (terkunci)
        $pengajuanExisting = $this->pengajuanModel->getByNpm($npm);
        if ($pengajuanExisting !== null && $pengajuanExisting['status'] === 'disetujui') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Pengajuan SKL Anda telah disetujui dan tidak dapat diubah lagi.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $persyaratanId = (int) $this->request->getPost('persyaratan_id');
        $persyaratan   = $this->persyaratanModel->find($persyaratanId);
        if ($persyaratan === null || $persyaratan['status'] !== 'AKTIF') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Persyaratan SKL tidak ditemukan atau sudah tidak aktif.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        // Tentukan ekstensi & batas ukuran dari persyaratan
        $allowedExts = array_filter(array_map('trim', explode(',', strtolower($persyaratan['tipe_file'] ?? 'pdf'))));
        if (empty($allowedExts)) {
            $allowedExts = ['pdf'];
        }
        $maxAllowedKb = (int) ($persyaratan['max_size_kb'] ?? 5120);
        if ($maxAllowedKb <= 0) {
            $maxAllowedKb = 5120;
        }

        $file      = $this->request->getFile('file_berkas') ?? $this->request->getFile('file');
        $fileCheck = GraduateInputValidator::validateUploadedFile($file, $allowedExts, $maxAllowedKb, 'Berkas');
        if (! $fileCheck['valid']) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => (string) $fileCheck['error'],
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $ext    = $fileCheck['ext'];
        $sizeKb = $fileCheck['sizeKb'];

        $targetDir = GraduateInputValidator::graduateUploadDir('skl');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        // Nama simpanan acak (tidak memuat NPM); pemilik dipetakan lewat berkas_pengajuan_skl.
        // Nama yang terbaca (SKL_<npm>_<persyaratan>) diberikan saat berkas dibuka di previewBerkas().
        $newFileName = GraduateInputValidator::randomStoredFileName('skl', $ext);

        try {
            $file->move($targetDir, $newFileName);

            // Cek apakah berkas dengan persyaratan_id ini sudah pernah ada
            $existingBerkas = $this->berkasModel
                ->where('npm', $npm)
                ->where('persyaratan_id', $persyaratanId)
                ->first();

            $dataSimpan = [
                'pengajuan_id'     => $pengajuanExisting['id'] ?? null,
                'npm'              => $npm,
                'persyaratan_id'   => $persyaratanId,
                'nama_persyaratan' => $persyaratan['nama'],
                'nama_file'        => $newFileName,
                'ukuran_kb'        => $sizeKb,
            ];

            if ($existingBerkas !== null) {
                // Hapus file lama jika ada
                GraduateInputValidator::deleteGraduateUploadFiles('skl', (string) ($existingBerkas['nama_file'] ?? ''));
                $this->berkasModel->update($existingBerkas['id'], $dataSimpan);
                $berkasId = (int) $existingBerkas['id'];
            } else {
                $berkasId = (int) $this->berkasModel->insert($dataSimpan);
            }

            return $this->response->setJSON([
                'success'        => true,
                'message'        => 'Berkas ' . $persyaratan['nama'] . ' berhasil diunggah.',
                'berkas_id'      => $berkasId,
                'nama_file'      => $newFileName,
                'persyaratan_id' => $persyaratanId,
                'file_url'       => base_url('graduate/skl/preview/' . $newFileName),
                'csrf_token'     => csrf_token(),
                'csrf_hash'      => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal upload berkas SKL: ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Terjadi kesalahan sistem saat menyimpan berkas. Silakan coba lagi.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Hapus berkas persyaratan SKL oleh mahasiswa (AJAX)
     */
    public function hapusBerkas($berkasId = null)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Silakan login terlebih dahulu.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Akses ditolak.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($guardResponse = $this->guardMahasiswaJsonAction($npm)) {
            return $guardResponse;
        }

        $berkasId = (int) ($berkasId ?? $this->request->getPost('berkas_id'));
        $syaratId = (int) $this->request->getPost('persyaratan_id');

        $berkas = null;
        if ($berkasId > 0) {
            $berkas = $this->berkasModel->find($berkasId);
        } elseif ($syaratId > 0) {
            $berkas = $this->berkasModel->where('npm', $npm)->where('persyaratan_id', $syaratId)->first();
        }

        if ($berkas === null) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas tidak ditemukan.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ($berkas['npm'] !== $npm) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Anda tidak memiliki hak untuk menghapus berkas ini.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        // Cek status pengajuan
        $pengajuan = $this->pengajuanModel->getByNpm($npm);
        if ($pengajuan !== null && $pengajuan['status'] === 'disetujui') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Pengajuan SKL telah disetujui dan berkas tidak dapat dihapus.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        try {
            GraduateInputValidator::deleteGraduateUploadFiles('skl', (string) ($berkas['nama_file'] ?? ''));

            $this->berkasModel->delete($berkas['id']);

            return $this->response->setJSON([
                'success'        => true,
                'message'        => 'Berkas ' . $berkas['nama_persyaratan'] . ' berhasil dihapus.',
                'persyaratan_id' => (int) $berkas['persyaratan_id'],
                'csrf_token'     => csrf_token(),
                'csrf_hash'      => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal hapus berkas SKL: ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Terjadi kesalahan sistem saat menghapus berkas.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Kirim data pengajuan SKL oleh mahasiswa
     */
    public function submit()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($npm === '') {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Identitas NPM tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl'));
        }

        if ((new MahasiswaTerplotModel())->where('npm', $npm)->first() === null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Akses Ditolak',
                'text'  => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengakses layanan SKL.',
            ]);
            return redirect()->to(base_url('graduate/skl'));
        }

        if (! TracerStudyGate::hasCompletedTracerAwal($npm)) {
            return TracerStudyGate::lockedRedirect('layanan SKL');
        }

        // Gatekeeper: Biodata Wisuda harus DISETUJUI terlebih dahulu
        if (! $this->isBiodataApproved($npm)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Akses Ditolak',
                'text'  => 'Layanan SKL belum dapat diakses karena Biodata Wisuda Anda belum disetujui oleh Staf.',
            ]);
            return redirect()->to(base_url('graduate/skl'));
        }

        // B-32 / B-21b: data tambahan (HP baru, Gmail tujuan notifikasi, LinkedIn) diisi bersama pengajuan SKL
        $dataTambahanCheck = DataTambahanController::validasi(
            $this->request->getPost('no_hp'),
            $this->request->getPost('email_notifikasi'),
            $this->request->getPost('linkedin')
        );
        if (! $dataTambahanCheck['valid']) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => $dataTambahanCheck['judul'],
                'text'  => $dataTambahanCheck['pesan'],
            ]);
            return redirect()->to(base_url('graduate/skl'))->withInput();
        }
        $emailCheck = ['value' => $dataTambahanCheck['data']['email']];

        // Validasi kelengkapan semua persyaratan dinamis yang bersifat wajib (is_wajib = 1)
        $persyaratanAktif = $this->persyaratanModel->getPersyaratanAktif();
        $berkasMap        = $this->berkasModel->getBerkasMapByNpm($npm);

        $syaratBelumLengkap = [];
        foreach ($persyaratanAktif as $syarat) {
            if ((int) $syarat['is_wajib'] === 1 && ! isset($berkasMap[(int) $syarat['id']])) {
                $syaratBelumLengkap[] = $syarat['nama'];
            }
        }

        if (! empty($syaratBelumLengkap)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Berkas Belum Lengkap',
                'text'  => 'Harap lengkapi seluruh berkas wajib: ' . implode(', ', $syaratBelumLengkap),
            ]);
            return redirect()->to(base_url('graduate/skl'));
        }

        // Ambil data mahasiswa & semester
        $terplotModel = new MahasiswaTerplotModel();
        $terplot      = $terplotModel->where('npm', $npm)->first();

        $namaMahasiswa = $userData['nama'] ?? ($terplot['nama'] ?? 'Mahasiswa');
        $idProdi       = $this->resolveIdProdi($npm, $terplot);
        $kodeSemester  = $terplot['kode_semester'] ?? null;

        if (empty($kodeSemester)) {
            $pendaftaranModel = new \App\Models\PendaftaranWisudaModel();
            $pendaftaran      = $pendaftaranModel->getByNpm($npm);
            $kodeSemester     = $pendaftaran['kode_semester'] ?? null;
        }

        if (empty($kodeSemester)) {
            $semModel     = new \App\Models\SemesterGraduateModel();
            $semAktif     = $semModel->getActiveSemester();
            $kodeSemester = $semAktif['kode'] ?? null;
        }

        $existing = $this->pengajuanModel->getByNpm($npm);
        $now      = date('Y-m-d H:i:s');

        $dataPengajuan = [
            'npm'           => $npm,
            'nama'          => $namaMahasiswa,
            'email'         => $emailCheck['value'],
            'id_prodi'      => $idProdi,
            'kode_semester' => $kodeSemester,
            'status'        => 'menunggu',
            'catatan'       => null,
            'diajukan_pada' => $now,
        ];

        try {
            if ($existing !== null) {
                $this->pengajuanModel->update($existing['id'], $dataPengajuan);
                $pengajuanId = (int) $existing['id'];
            } else {
                $pengajuanId = (int) $this->pengajuanModel->insert($dataPengajuan);
            }

            // Hubungkan semua berkas mahasiswa ke pengajuan_id ini
            $this->berkasModel->where('npm', $npm)->set(['pengajuan_id' => $pengajuanId])->update();

            // B-32: simpan data tambahan (sekaligus menyamakan Gmail pengajuan SKL)
            DataTambahanController::simpanData($npm, $dataTambahanCheck['data']);

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Pengajuan SKL Berhasil',
                'text'  => 'Pengajuan SKL Anda telah berhasil dikirim dan sedang menunggu verifikasi Staf.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal submit pengajuan SKL: ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Mengirim',
                'text'  => 'Terjadi kesalahan sistem saat mengirim pengajuan SKL. Silakan coba lagi.',
            ]);
        }

        return redirect()->to(base_url('graduate/skl'));
    }

    /* ------------------------------------------------------------------
     |  Operasional Tendik/Admin: Verifikasi Pengajuan SKL
     | ------------------------------------------------------------------ */

    /**
     * Verifikasi (Setujui / Tolak) pengajuan SKL oleh tendik/admin
     */
    public function verifikasi()
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id      = (int) $this->request->getPost('id');
        $status  = strtolower(trim((string) $this->request->getPost('status')));
        $catatan = trim((string) $this->request->getPost('catatan'));

        if (! in_array($status, ['disetujui', 'ditolak', 'menunggu'], true)) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Status Tidak Valid', 'text' => 'Status verifikasi tidak dikenali.']);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        if ($status === 'ditolak' && $catatan === '') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Wajib Diisi',
                'text'  => 'Harap berikan catatan atau alasan penolakan apabila menolak pengajuan SKL mahasiswa.',
            ]);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Data pengajuan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        if (PendaftaranWisudaController::isSklTerbit($pengajuan)) {
            return $this->tolakUbahSklTerbit();
        }

        $updateData = [
            'status'            => $status,
            'catatan'           => $catatan ?: null,
            'diverifikasi_oleh' => (int) ($auth['akunId'] ?? 1),
            'diverifikasi_pada' => date('Y-m-d H:i:s'),
        ];

        try {
            $this->pengajuanModel->update($id, $updateData);

            $statusText = $status === 'disetujui' ? 'disetujui' : ($status === 'ditolak' ? 'ditolak' : 'diperbarui');
            $pesanTeks  = 'Pengajuan SKL untuk mahasiswa ' . $pengajuan['nama'] . ' berhasil ' . $statusText . '.';

            // B-51: kirim notifikasi email otomatis ke Gmail mahasiswa saat disetujui atau ditolak
            if (in_array($status, ['disetujui', 'ditolak'], true)) {
                $emailResult = $this->kirimNotifikasiKeputusanSkl($pengajuan, $status, $catatan);
                if (! empty($emailResult['status'])) {
                    $pesanTeks .= ' Notifikasi keputusan telah dikirimkan ke email mahasiswa (' . $emailResult['email'] . ').';
                } elseif (! empty($emailResult['email'])) {
                    $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' mengalami kendala, namun status verifikasi tetap tersimpan).';
                }
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Verifikasi Berhasil',
                'text'  => $pesanTeks,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal verifikasi SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Verifikasi', 'text' => 'Terjadi kesalahan sistem saat memverifikasi pengajuan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_mahasiswa'));
    }

    /**
     * Ubah status pengajuan SKL menjadi 'proses' oleh Tendik/Admin
     */
    public function ubahKeProses()
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id = (int) $this->request->getPost('id');
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Data pengajuan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        if (PendaftaranWisudaController::isSklTerbit($pengajuan)) {
            return $this->tolakUbahSklTerbit();
        }

        try {
            $this->pengajuanModel->update($id, [
                'status'            => 'proses',
                'diverifikasi_oleh' => (int) ($auth['akunId'] ?? 1),
                'diverifikasi_pada' => date('Y-m-d H:i:s'),
            ]);

            session()->setFlashdata('message', [
                'icon'  => 'info',
                'title' => 'Status Diproses',
                'text'  => 'Pengajuan SKL mahasiswa ' . $pengajuan['nama'] . ' kini berstatus DIPROSES. Silakan unduh template SKL dan siapkan dokumen resmi.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memproses SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Memproses', 'text' => 'Terjadi kesalahan sistem saat memproses pengajuan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_mahasiswa'));
    }

    /**
     * SKL resmi yang sudah terbit dikunci: statusnya tidak boleh diubah menjadi ditolak, menunggu,
     * atau proses karena file SKL resmi tetap tersimpan. Ralat dilakukan lewat Kirim Ulang / Ralat SKL.
     */
    private function tolakUbahSklTerbit()
    {
        session()->setFlashdata('message', [
            'icon'  => 'warning',
            'title' => 'SKL Sudah Terbit',
            'text'  => 'Status pengajuan SKL yang SKL resminya sudah terbit tidak dapat diubah. Gunakan menu Kirim Ulang / Ralat SKL untuk mengganti berkas SKL resmi.',
        ]);

        return redirect()->to(base_url('graduate/skl_mahasiswa'));
    }

    /**
     * Download Template Surat Keterangan Lulus (SKL) Resmi (Word / PDF) untuk Tendik
     */
    public function downloadTemplateSkl($id = null, $format = null)
    {
        $auth = $this->ensureManager(self::ROLE_LIHAT);
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id = (int) ($id ?? $this->request->getGet('id'));
        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Data pengajuan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        $npm = (string) $pengajuan['npm'];

        // Ambil data biodata mahasiswa dari pendaftaran wisuda jika ada
        $pendaftaranModel = new \App\Models\PendaftaranWisudaModel();
        $biodata = $pendaftaranModel->getByNpm($npm);

        // Ambil data terplot SK Yudisium
        $terplotModel = new MahasiswaTerplotModel();
        $terplot = $terplotModel->where('npm', $npm)->first();

        // Siapkan format tanggal Indonesia
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $formatTglIndo = static function (?string $date) use ($bulanIndo): string {
            if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
                return '-';
            }
            $time = strtotime($date);
            if ($time === false || $time <= 0) {
                return '-';
            }
            $d = date('j', $time);
            $m = (int) date('n', $time);
            $y = date('Y', $time);
            return $d . ' ' . ($bulanIndo[$m] ?? '') . ' ' . $y;
        };

        // Format TTL
        $tempatLahir = $biodata['tempat_lahir'] ?? null;
        $tglLahir    = $formatTglIndo($biodata['tanggal_lahir'] ?? null);
        $ttlText = ($tempatLahir && $tglLahir !== '-') ? ($tempatLahir . ', ' . $tglLahir) : ($tglLahir !== '-' ? $tglLahir : '-');

        // Tanggal Lulus / Yudisium
        $tglLulus = $formatTglIndo($biodata['tanggal_lulus'] ?? ($terplot['tanggal_sk_yudisium'] ?? null));

        // Program Studi Resmi, Gelar, dan Tembusan sesuai dokumen resmi FTI YARSI
        $prodi = $biodata['prodi'] ?? null;
        if (empty($prodi)) {
            $prodi = $this->resolveNamaProdi($pengajuan);
            if ($prodi === '-') {
                $prodi = 'Teknik Informatika';
            }
        }

        $prodiLower = strtolower((string) $prodi);
        $isPdsi = str_contains($prodiLower, 'perpustakaan')
            || str_contains($prodiLower, 'pdsi')
            || str_contains($prodiLower, 'sains informasi')
            || str_starts_with($npm, '15');

        if ($isPdsi) {
            $namaProdiResmi = 'Program Studi Perpustakaan dan Sains Informasi';
            $gelarResmi     = 'Sarjana Sains Informasi (S.S.I.)';
            $tembusanProdi  = 'Kepala Prodi PdSI';
        } else {
            $namaProdiResmi = 'Program Studi Teknik Informatika Program Sarjana';
            $gelarResmi     = 'Sarjana Komputer (S.Kom.)';
            $tembusanProdi  = 'Kepala Prodi TI';
        }

        // Logo Base64 (gunakan kop resmi FTI YARSI jika ada)
        $pathLogo = FCPATH . 'assets/img/kop_fti_yarsi.png';
        if (! file_exists($pathLogo)) {
            $pathLogo = FCPATH . 'assets/img/fti.jpg';
        }
        $logoBase64 = '';
        if (file_exists($pathLogo)) {
            $type = pathinfo($pathLogo, PATHINFO_EXTENSION);
            $dataImg = file_get_contents($pathLogo);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
        }

        $romawiBulan = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $bulanRomawi = $romawiBulan[(int) date('n')];
        // Format nomor surat resmi FTI: 023/FTI/S.Ket PP.30/VII/2026
        $defaultNoSurat = !empty($pengajuan['no_surat']) ? $pengajuan['no_surat'] : ('...../FTI/S.Ket PP.30/' . $bulanRomawi . '/' . date('Y'));

        $dataPDF = [
            'logo_src'       => $logoBase64,
            'no_surat'       => $defaultNoSurat,
            'tanggal_surat'  => $formatTglIndo(!empty($pengajuan['tgl_terbit']) ? $pengajuan['tgl_terbit'] : date('Y-m-d')),
            'mhs'            => [
                'nama'              => $pengajuan['nama'],
                'npm'               => $npm,
                'ttl'               => $ttlText,
                'prodi'             => $prodi,
                'nama_prodi_resmi'  => $namaProdiResmi,
                'tanggal_lulus'     => $tglLulus !== '-' ? $tglLulus : $formatTglIndo(date('Y-m-d')),
                'gelar'             => $gelarResmi,
            ],
            'pejabat'        => [
                'nama'    => 'Dr. Ummi Azizah Rachmawati, S.Kom, M.Kom.',
                'jabatan' => 'DEKAN FAKULTAS TEKNOLOGI INFORMASI',
            ],
            'tembusan_prodi' => $tembusanProdi,
        ];

        helper('url');
        // Tindak lanjut code review d99b5be: regex '[/\\\\:*?"<>|]' sebelumnya tidak terbaca
        // sebagai character class sehingga karakter berbahaya tidak pernah dihapus.
        $sanitizedNama = GraduateInputValidator::sanitizeDownloadName($pengajuan['nama'] ?? null);
        $baseFileName = $sanitizedNama . '_' . $npm . '_SKL';

        $requestedFormat = strtolower(trim((string) ($format ?? $this->request->getGet('format') ?? 'docx')));

        // 1. Jika Tendik memilih format PDF
        if ($requestedFormat === 'pdf') {
            $options = new \Dompdf\Options();
            // Template SKL hanya memakai logo base64; tidak perlu mengambil sumber daya dari luar.
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);

            $dompdf = new \Dompdf\Dompdf($options);
            $html   = view('The-Graduate-Web/dokumen/template_skl_pdf', $dataPDF);

            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $fileName = $baseFileName . '.pdf';

            return $this->response->download($fileName, (string) $dompdf->output(), true);
        }

        // 2. Ekspor dalam format Microsoft Word (.docx) agar Tendik dapat mengedit nomor surat & data secara manual
        $baseDocx = FCPATH . 'assets/dokumen/template_skl_base.docx';
        if (! file_exists($baseDocx)) {
            $baseDocx = ROOTPATH . 'public/assets/dokumen/template_skl_base.docx';
        }

        if (class_exists('\ZipArchive') && file_exists($baseDocx)) {
            $tempDir = (is_dir(WRITEPATH . 'cache') && is_writable(WRITEPATH . 'cache')) ? WRITEPATH . 'cache' : sys_get_temp_dir();
            $tempDocx = tempnam($tempDir, 'skl_docx_');
            if (copy($baseDocx, $tempDocx)) {
                $zip = new \ZipArchive();
                if ($zip->open($tempDocx) === true) {
                    $xml = $zip->getFromName('word/document.xml');

                    $replacements = [
                        '${NO_SURAT}'       => htmlspecialchars($defaultNoSurat, ENT_XML1, 'UTF-8'),
                        '${NAMA}'           => htmlspecialchars($pengajuan['nama'], ENT_XML1, 'UTF-8'),
                        '${NPM}'            => htmlspecialchars($npm, ENT_XML1, 'UTF-8'),
                        '${TTL}'            => htmlspecialchars($ttlText, ENT_XML1, 'UTF-8'),
                        '${PRODI_RESMI}'    => htmlspecialchars($namaProdiResmi, ENT_XML1, 'UTF-8'),
                        '${TGL_LULUS}'      => htmlspecialchars($tglLulus !== '-' ? $tglLulus : $formatTglIndo(date('Y-m-d')), ENT_XML1, 'UTF-8'),
                        '${GELAR}'          => htmlspecialchars($gelarResmi, ENT_XML1, 'UTF-8'),
                        '${TGL_SURAT}'      => htmlspecialchars($formatTglIndo(!empty($pengajuan['tgl_terbit']) ? $pengajuan['tgl_terbit'] : date('Y-m-d')), ENT_XML1, 'UTF-8'),
                        '${TEMBUSAN_PRODI}' => htmlspecialchars($tembusanProdi, ENT_XML1, 'UTF-8'),
                    ];

                    $newXml = str_replace(array_keys($replacements), array_values($replacements), $xml);
                    $zip->deleteName('word/document.xml');
                    $zip->addFromString('word/document.xml', $newXml);
                    $zip->close();

                    $docxContent = file_get_contents($tempDocx);
                    @unlink($tempDocx);

                    $fileName = $baseFileName . '.docx';
                    return $this->response->download($fileName, $docxContent, true);
                }
                @unlink($tempDocx);
            }
        }

        // 3. Fallback ke PDF jika format docx tidak dapat diproses
        $options = new \Dompdf\Options();
        // Template SKL hanya memakai logo base64; tidak perlu mengambil sumber daya dari luar.
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $html   = view('The-Graduate-Web/dokumen/template_skl_pdf', $dataPDF);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $fileName  = $baseFileName . '.pdf';

        return $this->response->download($fileName, (string) $dompdf->output(), true);
    }

    /**
     * Kirim & Unggah Berkas SKL Resmi ke Mahasiswa (Otomatis mengubah status jadi 'disetujui')
     */
    public function kirimSkl()
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id        = (int) $this->request->getPost('id');
        $tglTerbit = trim((string) $this->request->getPost('tgl_terbit'));
        $catatan   = trim((string) $this->request->getPost('catatan'));

        $pengajuan = $this->pengajuanModel->find($id);
        if ($pengajuan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Data pengajuan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_mahasiswa'));
        }

        $file      = $this->request->getFile('file_skl');
        $fileCheck = GraduateInputValidator::validateUploadedFile($file, ['pdf', 'jpg', 'jpeg', 'png'], 5120, 'Berkas SKL');
        if (! $fileCheck['valid']) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Berkas Ditolak',
                'text'  => (string) $fileCheck['error'],
            ]);
            return redirect()->to(base_url('graduate/skl_mahasiswa'))->withInput();
        }

        $ext       = $fileCheck['ext'];
        $targetDir = GraduateInputValidator::graduateUploadDir('skl_resmi');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        // Format nama sesuai permintaan dosen. Aman karena disimpan di writable/ (di luar webroot)
        // dan hanya dapat diambil lewat downloadSklResmi() yang memeriksa pemilik.
        $newFileName = GraduateInputValidator::sklResmiFileName((string) $pengajuan['npm'], $pengajuan['nama'] ?? null, time(), $ext);

        try {
            // Hapus file lama jika ada
            if (! empty($pengajuan['file_skl'])) {
                GraduateInputValidator::deleteGraduateUploadFiles('skl_resmi', (string) $pengajuan['file_skl']);
            }

            $file->move($targetDir, $newFileName);

            $this->pengajuanModel->update($id, [
                'status'            => 'disetujui',
                'file_skl'          => $newFileName,
                'tgl_terbit'        => ! empty($tglTerbit) ? $tglTerbit : date('Y-m-d'),
                'dikirim_oleh'      => (int) ($auth['akunId'] ?? 1),
                'dikirim_pada'      => date('Y-m-d H:i:s'),
                'diverifikasi_oleh' => (int) ($auth['akunId'] ?? 1),
                'diverifikasi_pada' => date('Y-m-d H:i:s'),
                'catatan'           => $catatan ?: null,
            ]);

            // Kirim notifikasi email ke Gmail mahasiswa (hanya pemberitahuan tanpa lampiran berkas)
            $emailResult = $this->kirimNotifikasiEmailSkl(
                $pengajuan,
                $tglTerbit,
                $catatan
            );

            $pesanTeks = 'Surat Keterangan Lulus resmi untuk ' . $pengajuan['nama'] . ' berhasil dikirimkan. Status pengajuan otomatis DISETUJUI dan dokumen SKL dapat diunduh.';
            if (! empty($emailResult['status'])) {
                $pesanTeks .= ' Notifikasi kelulusan berhasil dikirimkan ke email mahasiswa (' . $emailResult['email'] . ').';
            } elseif (! empty($emailResult['email'])) {
                $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' mengalami kendala, namun dokumen tetap tersimpan di sistem).';
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'SKL Berhasil Dikirim',
                'text'  => $pesanTeks,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal kirim SKL: ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Mengirim SKL',
                'text'  => 'Terjadi kesalahan sistem saat mengirim SKL resmi. Silakan coba lagi.',
            ]);
        }

        return redirect()->to(base_url('graduate/skl_mahasiswa'));
    }

    /**
     * Mencari id_prodi mahasiswa: data terplot SK Yudisium, lalu tabel mahasiswa.
     *
     * id_prodi pada terplot hanya disalin sekali saat SK Yudisium diimpor, sehingga bisa
     * kosong bila data mahasiswa baru lengkap setelahnya. Bila ditemukan di tabel mahasiswa,
     * baris terplot yang masih kosong ikut dilengkapi.
     */
    protected function resolveIdProdi(string $npm, ?array $terplot = null): ?int
    {
        $fromTerplot = (int) ($terplot['id_prodi'] ?? 0);
        if ($fromTerplot > 0) {
            return $fromTerplot;
        }

        if ($npm === '') {
            return null;
        }

        try {
            $mhs     = (new MahasiswaModel())->select('id_prodi')->where('npm', $npm)->first();
            $fromMhs = (int) ($mhs['id_prodi'] ?? 0);
            if ($fromMhs <= 0) {
                return null;
            }

            if ($terplot !== null && ! empty($terplot['id'])) {
                (new MahasiswaTerplotModel())->update((int) $terplot['id'], ['id_prodi' => $fromMhs]);
            }

            return $fromMhs;
        } catch (\Throwable $e) {
            log_message('error', '[SKL] Gagal mencari id_prodi untuk NPM ' . $npm . ': ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Nama program studi untuk pengajuan SKL. Urutan sumber: id_prodi pengajuan,
     * id_prodi terplot/mahasiswa, lalu teks prodi pada biodata wisuda. Mengembalikan '-'
     * bila tidak ada sumber yang terisi.
     */
    protected function resolveNamaProdi(array $pengajuan): string
    {
        $npm     = trim((string) ($pengajuan['npm'] ?? ''));
        $idProdi = (int) ($pengajuan['id_prodi'] ?? 0);

        try {
            if ($idProdi <= 0 && $npm !== '') {
                $terplot = (new MahasiswaTerplotModel())->where('npm', $npm)->first();
                $idProdi = (int) $this->resolveIdProdi($npm, $terplot);
            }

            if ($idProdi > 0) {
                $nama = trim((string) ((new ProgramStudiModel())->find($idProdi)['nama'] ?? ''));
                if ($nama !== '') {
                    return $nama;
                }
            }

            if ($npm !== '') {
                $biodata = (new PendaftaranWisudaModel())->getByNpm($npm);
                $nama    = trim((string) ($biodata['prodi'] ?? ''));
                if ($nama !== '') {
                    return $nama;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[SKL] Gagal mencari nama prodi untuk NPM ' . $npm . ': ' . $e->getMessage());
        }

        return '-';
    }

    /**
     * Cari email tujuan mahasiswa dari Pendaftaran Wisuda, Mahasiswa, atau Akun.
     */
    private function cariEmailMahasiswa(string $npm, ?array $pengajuan = null): ?string
    {
        // B-32: Gmail terbaru dari Data Tambahan menjadi tujuan utama notifikasi.
        if ($npm !== '') {
            try {
                $dataTambahan = (new \App\Models\DataTambahanMahasiswaModel())->getByNpm($npm);
                $emailTambahan = trim((string) ($dataTambahan['email'] ?? ''));
                if ($emailTambahan !== '' && filter_var($emailTambahan, FILTER_VALIDATE_EMAIL)) {
                    return $emailTambahan;
                }
            } catch (\Throwable $e) {
                log_message('error', 'Gagal cek email data tambahan: ' . $e->getMessage());
            }
        }

        // 0. Gmail yang diisi mahasiswa pada pengajuan SKL (B-21b)
        $emailPengajuan = trim((string) ($pengajuan['email'] ?? ''));
        if ($emailPengajuan !== '' && filter_var($emailPengajuan, FILTER_VALIDATE_EMAIL)) {
            return $emailPengajuan;
        }

        if ($npm === '') {
            return null;
        }

        // 1. Cadangan: biodata pendaftaran wisuda (data lama sebelum isian email pengajuan ada)
        try {
            $pendaftaranModel = new PendaftaranWisudaModel();
            $pendaftaran = $pendaftaranModel->getByNpm($npm);
            if (! empty($pendaftaran['email']) && filter_var($pendaftaran['email'], FILTER_VALIDATE_EMAIL)) {
                return trim($pendaftaran['email']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal cek email pendaftaran wisuda: ' . $e->getMessage());
        }

        // 2. Dari tabel master mahasiswa
        try {
            $mahasiswaModel = new MahasiswaModel();
            $mhs = $mahasiswaModel->find($npm);
            if (! empty($mhs['email']) && filter_var($mhs['email'], FILTER_VALIDATE_EMAIL)) {
                return trim($mhs['email']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal cek email master mahasiswa: ' . $e->getMessage());
        }

        // 3. Dari tabel akun
        try {
            $akunModel = new AkunModel();
            $akun = $akunModel->where('username', $npm)->first();
            if (! empty($akun['email']) && filter_var($akun['email'], FILTER_VALIDATE_EMAIL)) {
                return trim($akun['email']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal cek email akun: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * B-51: Kirim email pemberitahuan keputusan pengajuan SKL (disetujui / ditolak beserta komentar perbaikan)
     */
    protected function kirimNotifikasiKeputusanSkl(array $pengajuan, string $status, string $catatan = ''): array
    {
        $status = strtolower(trim($status));
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            return [
                'status'  => false,
                'message' => 'Status keputusan tidak memerlukan notifikasi email.',
                'email'   => null,
            ];
        }

        $npm         = (string) ($pengajuan['npm'] ?? '');
        $emailTujuan = $this->cariEmailMahasiswa($npm, $pengajuan);

        if (empty($emailTujuan)) {
            return [
                'status'  => false,
                'message' => 'Email mahasiswa tidak ditemukan di database.',
                'email'   => null,
            ];
        }

        try {
            $namaProdi = $this->resolveNamaProdi($pengajuan);

            $emailData = [
                'nama'          => $pengajuan['nama'] ?? 'Mahasiswa',
                'npm'           => $npm,
                'prodi'         => $namaProdi,
                'status'        => $status,
                'tgl_keputusan' => date('d F Y'),
                'catatan'       => $catatan,
            ];

            $pesanHtml = view('emails/notifikasi_keputusan_skl', $emailData);

            $subject = $status === 'disetujui'
                ? 'Pengajuan SKL Disetujui - ' . ($pengajuan['nama'] ?? $npm)
                : 'Pengajuan SKL Ditolak (Perlu Perbaikan) - ' . ($pengajuan['nama'] ?? $npm);

            $email = \Config\Services::email();
            $email->clear(true);
            $emailConfig   = config('Email');
            $pengirimEmail = ! empty($emailConfig->fromEmail) ? $emailConfig->fromEmail : (! empty($emailConfig->SMTPUser) ? $emailConfig->SMTPUser : 'no-reply@yarsi.ac.id');
            $email->setFrom($pengirimEmail, 'Layanan SKL The Graduate');
            $email->setTo($emailTujuan);
            $email->setSubject($subject);
            $email->setMessage($pesanHtml);

            if (! $email->send()) {
                $debugInfo = $email->printDebugger(['headers']);
                log_message('error', 'Gagal kirim email keputusan SKL (' . $status . ') ke ' . $emailTujuan . ': ' . print_r($debugInfo, true));
                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Email keputusan berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Exception saat kirim email keputusan SKL: ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengirim email notifikasi keputusan SKL.',
                'email'   => $emailTujuan,
            ];
        }
    }

    /**
     * Kirim email pemberitahuan SKL resmi ke mahasiswa (pemberitahuan saja tanpa lampiran berkas)
     */
    private function kirimNotifikasiEmailSkl(array $pengajuan, string $tglTerbit, string $catatan, ?string $filePath = null): array
    {
        $npm = (string) ($pengajuan['npm'] ?? '');
        $emailTujuan = $this->cariEmailMahasiswa($npm, $pengajuan);

        if (empty($emailTujuan)) {
            return [
                'status'  => false,
                'message' => 'Email mahasiswa tidak ditemukan di database.',
                'email'   => null,
            ];
        }

        try {
            $namaProdi = $this->resolveNamaProdi($pengajuan);

            $emailData = [
                'nama'       => $pengajuan['nama'] ?? 'Mahasiswa',
                'npm'        => $npm,
                'prodi'      => $namaProdi,
                'tgl_terbit' => ! empty($tglTerbit) ? date('d F Y', strtotime($tglTerbit)) : date('d F Y'),
                'catatan'    => $catatan,
            ];

            $pesanHtml = view('emails/notifikasi_skl_resmi', $emailData);

            $email = \Config\Services::email();
            $email->clear(true);
            $emailConfig   = config('Email');
            $pengirimEmail = ! empty($emailConfig->fromEmail) ? $emailConfig->fromEmail : (! empty($emailConfig->SMTPUser) ? $emailConfig->SMTPUser : 'no-reply@yarsi.ac.id');
            $email->setFrom($pengirimEmail, 'Layanan SKL The Graduate');
            $email->setTo($emailTujuan);
            $email->setSubject('Pemberitahuan Surat Keterangan Lulus (SKL) Resmi - ' . ($pengajuan['nama'] ?? $npm));
            $email->setMessage($pesanHtml);

            // Berkas fisik SKL tidak dilampirkan ke email (hanya notifikasi, unduhan dilakukan di portal)

            if (! $email->send()) {
                $debugInfo = $email->printDebugger(['headers']);
                log_message('error', 'Gagal kirim email SKL ke ' . $emailTujuan . ': ' . print_r($debugInfo, true));
                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Email berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', 'Exception saat kirim email SKL: ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengirim email notifikasi SKL.',
                'email'   => $emailTujuan,
            ];
        }
    }

    /**
     * Download berkas SKL resmi yang telah dikirimkan oleh Tendik
     */
    public function downloadSklResmi($id = null)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'));
        }

        $roles   = PortalRouter::normalizeRoles($userData);
        $isStaff = AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas']);
        $npmSesi = TracerStudyGate::resolveNpm($userData);

        if (! $isStaff) {
            if (! in_array('mahasiswa', $roles, true)) {
                return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
            }

            if ((new MahasiswaTerplotModel())->where('npm', $npmSesi)->first() === null || ! TracerStudyGate::hasCompletedTracerAwal($npmSesi)) {
                return TracerStudyGate::lockedRedirect('layanan SKL', 'graduate/skl');
            }
        }

        $id = (int) ($id ?? $this->request->getGet('id'));
        $pengajuan = $id > 0 ? $this->pengajuanModel->find($id) : null;

        // Jika dipanggil oleh mahasiswa tanpa ID, cari by NPM sesi
        if ($pengajuan === null && ! $isStaff && $npmSesi !== '') {
            $pengajuan = $this->pengajuanModel->getByNpm($npmSesi);
        }

        if ($pengajuan === null || empty($pengajuan['file_skl'])) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Berkas Belum Tersedia',
                'text'  => 'Surat Keterangan Lulus (SKL) resmi belum diterbitkan atau belum dikirimkan oleh pihak akademik.',
            ]);
            return redirect()->to(base_url($isStaff ? 'graduate/skl_mahasiswa' : 'graduate/skl'));
        }

        // Keamanan: Mahasiswa hanya boleh download miliknya sendiri
        if (! $isStaff && (string) $pengajuan['npm'] !== $npmSesi) {
            return AccessControl::forbiddenResponse($this->request, 'Anda tidak memiliki hak untuk mengunduh dokumen ini.', $roles);
        }

        $filePath = GraduateInputValidator::resolveGraduateUploadPath('skl_resmi', (string) $pengajuan['file_skl']);
        if ($filePath === null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Berkas Tidak Ditemukan',
                'text'  => 'File fisik SKL tidak ditemukan di server.',
            ]);
            return redirect()->to(base_url($isStaff ? 'graduate/skl_mahasiswa' : 'graduate/skl'));
        }

        $mime = mime_content_type($filePath) ?: 'application/pdf';
        $waktuKirim   = strtotime((string) ($pengajuan['dikirim_pada'] ?? '')) ?: (int) filemtime($filePath);
        $downloadName = GraduateInputValidator::sklResmiFileName(
            (string) $pengajuan['npm'],
            $pengajuan['nama'] ?? null,
            $waktuKirim,
            (string) pathinfo($filePath, PATHINFO_EXTENSION)
        );

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $downloadName . '"')
            ->setBody((string) file_get_contents($filePath));
    }

    /**
     * Pratinjau / unduh berkas SKL yang diunggah
     */
    public function previewBerkas($fileName = null)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'));
        }

        $roles    = PortalRouter::normalizeRoles($userData);
        $isStaff  = AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas']);
        $fileName = basename((string) $fileName);

        if ($fileName === '' || preg_match('/[^a-zA-Z0-9_\.-]/', $fileName)) {
            return $isStaff
                ? $this->response->setStatusCode(404)->setBody('File tidak ditemukan di server.')
                : AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        // Pemetaan nama berkas -> pemilik selalu diambil dari database.
        $berkasRow = $this->berkasModel->where('nama_file', $fileName)->first();

        // Keamanan (tolak secara bawaan): Tendik/Staf/Admin/Fakultas boleh melihat semua berkas,
        // Mahasiswa hanya berkas yang tercatat atas NPM-nya sendiri. Otorisasi diperiksa sebelum
        // keberadaan berkas agar mahasiswa lain tidak dapat menebak berkas yang ada (403, bukan 404).
        if (! $isStaff) {
            if (! in_array('mahasiswa', $roles, true)) {
                return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
            }

            $npm = TracerStudyGate::resolveNpm($userData);
            if ($npm === '' || $berkasRow === null || (string) ($berkasRow['npm'] ?? '') !== $npm) {
                return AccessControl::forbiddenResponse($this->request, 'Anda tidak memiliki hak untuk melihat berkas ini.', $roles);
            }

            if (! TracerStudyGate::hasCompletedTracerAwal($npm)) {
                return AccessControl::forbiddenResponse($this->request, 'Silakan isi Tracer Study Awal terlebih dahulu sebelum mengakses berkas SKL.', $roles);
            }
        }

        $filePath = GraduateInputValidator::resolveGraduateUploadPath('skl', $fileName);
        if ($filePath === null) {
            return $this->response->setStatusCode(404)->setBody('File tidak ditemukan di server.');
        }

        // Nama tampilan yang terbaca, walaupun nama simpanannya acak.
        $ext         = strtolower((string) pathinfo($filePath, PATHINFO_EXTENSION));
        $displayName = $berkasRow !== null
            ? 'SKL_' . preg_replace('/[^0-9]/', '', (string) $berkasRow['npm']) . '_'
                . GraduateInputValidator::fileNameSlug($berkasRow['nama_persyaratan'] ?? null) . '.' . $ext
            : $fileName;

        $mime = mime_content_type($filePath) ?: 'application/pdf';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $displayName . '"')
            ->setBody((string) file_get_contents($filePath));
    }

    /* ------------------------------------------------------------------
     |  CRUD Persyaratan Pengambilan SKL Dinamis (Tendik/Admin/Fakultas)
     | ------------------------------------------------------------------ */

    /**
     * Tambah persyaratan SKL baru
     */
    public function storePersyaratan()
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $nama       = trim((string) $this->request->getPost('nama'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $tipeFile   = strtolower(trim((string) $this->request->getPost('tipe_file')));
        $maxSizeKb  = (int) $this->request->getPost('max_size_kb');
        $isWajib    = (int) $this->request->getPost('is_wajib');
        $urutan     = (int) $this->request->getPost('urutan');
        $status     = strtoupper(trim((string) $this->request->getPost('status')));

        if ($nama === '') {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Nama persyaratan SKL wajib diisi.']);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }
        if (mb_strlen($nama, 'UTF-8') > 255) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Nama persyaratan SKL maksimal 255 karakter.']);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }

        $existingNama = $this->persyaratanModel->where('LOWER(nama)', strtolower($nama))->first();
        if ($existingNama !== null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Nama Sudah Digunakan',
                'text'  => 'Persyaratan SKL dengan nama "' . $nama . '" sudah terdaftar.',
            ]);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }

        $safeAllowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'zip'];
        $exts = array_filter(array_map('trim', explode(',', strtolower($tipeFile))));
        $exts = array_filter($exts, static fn ($ext) => in_array($ext, $safeAllowedExts, true));
        $tipeFile = ! empty($exts) ? implode(',', array_unique($exts)) : 'pdf';

        if ($maxSizeKb < 256) {
            $maxSizeKb = 5120;
        } elseif ($maxSizeKb > 51200) {
            $maxSizeKb = 51200;
        }

        if (! in_array($status, ['AKTIF', 'NON-AKTIF'], true)) {
            $status = 'AKTIF';
        }

        try {
            $this->persyaratanModel->insert([
                'nama'        => $nama,
                'keterangan'  => $keterangan ?: null,
                'tipe_file'   => $tipeFile,
                'max_size_kb' => $maxSizeKb,
                'is_wajib'    => $isWajib ? 1 : 0,
                'urutan'      => $urutan > 0 ? $urutan : 0,
                'status'      => $status,
            ]);

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Berhasil Menambah',
                'text'  => 'Persyaratan SKL baru "' . $nama . '" berhasil ditambahkan.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menambah persyaratan SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Menambah', 'text' => 'Terjadi kesalahan sistem saat menambah persyaratan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_kelola'));
    }

    /**
     * Ubah persyaratan SKL yang sudah ada
     */
    public function updatePersyaratan()
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id         = (int) $this->request->getPost('id');
        $nama       = trim((string) $this->request->getPost('nama'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));
        $tipeFile   = strtolower(trim((string) $this->request->getPost('tipe_file')));
        $maxSizeKb  = (int) $this->request->getPost('max_size_kb');
        $isWajib    = (int) $this->request->getPost('is_wajib');
        $urutan     = (int) $this->request->getPost('urutan');
        $status     = strtoupper(trim((string) $this->request->getPost('status')));

        $persyaratan = $this->persyaratanModel->find($id);
        if ($persyaratan === null) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Tidak Ditemukan', 'text' => 'Persyaratan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_kelola'));
        }

        if ($nama === '') {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Nama persyaratan SKL tidak boleh kosong.']);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }
        if (mb_strlen($nama, 'UTF-8') > 255) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Nama persyaratan SKL maksimal 255 karakter.']);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }

        $existingNama = $this->persyaratanModel->where('LOWER(nama)', strtolower($nama))->where('id !=', $id)->first();
        if ($existingNama !== null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Nama Sudah Digunakan',
                'text'  => 'Persyaratan SKL dengan nama "' . $nama . '" sudah digunakan oleh dokumen lain.',
            ]);
            return redirect()->to(base_url('graduate/skl_kelola'))->withInput();
        }

        $safeAllowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'zip'];
        $exts = array_filter(array_map('trim', explode(',', strtolower($tipeFile))));
        $exts = array_filter($exts, static fn ($ext) => in_array($ext, $safeAllowedExts, true));
        $tipeFile = ! empty($exts) ? implode(',', array_unique($exts)) : 'pdf';

        if ($maxSizeKb < 256) {
            $maxSizeKb = 5120;
        } elseif ($maxSizeKb > 51200) {
            $maxSizeKb = 51200;
        }

        if (! in_array($status, ['AKTIF', 'NON-AKTIF'], true)) {
            $status = 'AKTIF';
        }

        try {
            $this->persyaratanModel->update($id, [
                'nama'        => $nama,
                'keterangan'  => $keterangan ?: null,
                'tipe_file'   => $tipeFile,
                'max_size_kb' => $maxSizeKb,
                'is_wajib'    => $isWajib ? 1 : 0,
                'urutan'      => $urutan,
                'status'      => $status,
            ]);

            // Sinkronkan nama_persyaratan pada berkas yang sudah pernah terunggah jika nama diubah
            $this->berkasModel->where('persyaratan_id', $id)->set(['nama_persyaratan' => $nama])->update();

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Pembaruan Berhasil',
                'text'  => 'Persyaratan SKL "' . $nama . '" berhasil diperbarui.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memperbarui persyaratan SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Memperbarui', 'text' => 'Terjadi kesalahan sistem saat memperbarui persyaratan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_kelola'));
    }

    /**
     * Hapus persyaratan SKL
     */
    public function deletePersyaratan($id = null)
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id = (int) ($id ?? $this->request->getPost('id'));
        $persyaratan = $this->persyaratanModel->find($id);

        if ($persyaratan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Persyaratan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_kelola'));
        }

        $usedCount = $this->berkasModel->where('persyaratan_id', $id)->countAllResults();
        if ($usedCount > 0) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Dapat Dihapus',
                'text'  => 'Persyaratan SKL "' . $persyaratan['nama'] . '" sudah memiliki ' . $usedCount . ' berkas terunggah oleh mahasiswa. Ubah statusnya menjadi NON-AKTIF agar tidak tampil pada pengajuan baru.',
            ]);
            return redirect()->to(base_url('graduate/skl_kelola'));
        }

        try {
            $this->persyaratanModel->delete($id);
            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Berhasil Menghapus',
                'text'  => 'Persyaratan SKL "' . $persyaratan['nama'] . '" telah dihapus.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menghapus persyaratan SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Menghapus', 'text' => 'Terjadi kesalahan sistem saat menghapus persyaratan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_kelola'));
    }

    /**
     * Toggle status aktif / non-aktif persyaratan SKL
     */
    public function toggleStatusPersyaratan($id = null)
    {
        $auth = $this->ensureManager();
        if ($auth === null) {
            $roles = session()->get('user_session') ? PortalRouter::normalizeRoles(session()->get('user_session')) : [];
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id = (int) ($id ?? $this->request->getPost('id'));
        $persyaratan = $this->persyaratanModel->find($id);

        if ($persyaratan === null) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => 'Tidak Ditemukan', 'text' => 'Persyaratan SKL tidak ditemukan.']);
            return redirect()->to(base_url('graduate/skl_kelola'));
        }

        $statusBaru = ($persyaratan['status'] === 'AKTIF') ? 'NON-AKTIF' : 'AKTIF';

        try {
            $this->persyaratanModel->update($id, ['status' => $statusBaru]);
            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Status Berubah',
                'text'  => 'Status persyaratan "' . $persyaratan['nama'] . '" diubah menjadi ' . $statusBaru . '.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengubah status persyaratan SKL: ' . $e->getMessage());
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Mengubah Status', 'text' => 'Terjadi kesalahan sistem saat mengubah status persyaratan SKL.']);
        }

        return redirect()->to(base_url('graduate/skl_kelola'));
    }
}

