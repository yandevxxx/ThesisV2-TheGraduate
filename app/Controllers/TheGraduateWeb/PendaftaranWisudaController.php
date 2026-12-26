<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\RekapKelulusan;
use App\Libraries\SecurityAuditLogger;
use App\Libraries\SecurityExceptions;
use App\Libraries\TracerStudyGate;
use App\Models\BerkasPendaftaranWisudaModel;
use App\Models\DosenModel;
use App\Models\MahasiswaModel;
use App\Models\MahasiswaTerplotModel;
use App\Models\PendaftaranWisudaModel;
use App\Models\PengajuanSklModel;
use App\Models\PersyaratanWisudaModel;
use App\Models\SemesterGraduateModel;
use App\Models\SkripsiModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Controller Pengelolaan Pendaftaran Wisuda Sisi The Graduate
 *
 * Menangani pengajuan pendaftaran wisuda oleh mahasiswa serta
 * verifikasi dan monitoring oleh tendik/admin/fakultas.
 */
class PendaftaranWisudaController extends BaseController
{
    protected PendaftaranWisudaModel $pendaftaranModel;
    protected BerkasPendaftaranWisudaModel $berkasModel;

    public function __construct()
    {
        $this->pendaftaranModel = new PendaftaranWisudaModel();
        $this->berkasModel      = new BerkasPendaftaranWisudaModel();
    }

    /**
     * Halaman utama pendaftaran wisuda.
     * Mengarahkan secara otomatis ke modul terpisah sesuai role aktif:
     * - Mahasiswa -> Biodata Mahasiswa (graduate/biodata_wisuda)
     * - Tendik / Staf / Admin -> Verifikasi Biodata (graduate/biodata_wisuda_verifikasi)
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

        if (in_array('mahasiswa', $roles, true)) {
            return redirect()->to(base_url('graduate/biodata_wisuda'));
        }

        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            $sem = (string) ($this->request->getGet('semester') ?? '');
            $url = base_url('graduate/biodata_wisuda_verifikasi');
            if ($sem !== '') {
                $url .= '?semester=' . urlencode($sem);
            }
            return redirect()->to($url);
        }

        return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
    }

    private function rejectBiodataInput(string $title, string $message, string $redirectUrl)
    {
        $wantsJson = (method_exists($this->request, 'isAJAX') && $this->request->isAJAX())
            || strpos(strtolower($this->request->getHeaderLine('Accept')), 'application/json') !== false;

        if ($wantsJson) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'     => 422,
                'success'    => false,
                'title'      => $title,
                'message'    => $message,
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        session()->setFlashdata('message', [
            'icon'  => 'warning',
            'title' => $title,
            'text'  => $message,
        ]);

        return redirect()->to($redirectUrl)->withInput();
    }

    /**
     * Submit formulir pendaftaran wisuda oleh mahasiswa
     */
    public function submit()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya mahasiswa yang dapat mendaftar wisuda', $roles);
        }

        $npm = (string) ($userData['npm'] ?? $userData['id'] ?? '');
        if ($npm === '') {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal',
                'text'  => 'Identitas NPM tidak ditemukan pada sesi Anda.',
            ]);
            return redirect()->to(base_url('graduate/biodata_wisuda'));
        }

        // Mahasiswa harus terplot di SK Yudisium untuk mendaftar wisuda
        $terplot = (new MahasiswaTerplotModel())->where('npm', $npm)->first();
        if ($terplot === null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Akses Ditolak',
                'text'  => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengajukan pendaftaran wisuda.',
            ]);
            return redirect()->to(base_url('graduate/biodata_wisuda'));
        }

        // Mahasiswa wajib mengisi Tracer Study Awal terlebih dahulu sebelum mengisi biodata
        if (! $this->hasCompletedTracerAwal($npm)) {
            return TracerStudyGate::lockedRedirect('Biodata Mahasiswa');
        }

        // Cek pendaftaran existing: jika biodata sudah disetujui, tolak perubahan sepihak
        $existing = $this->pendaftaranModel->getByNpm($npm);
        if ($existing !== null && ($existing['status_biodata'] === 'DISETUJUI' || $existing['status_verifikasi'] === 'DISETUJUI')) {
            session()->setFlashdata('message', [
                'icon'  => 'info',
                'title' => 'Biodata Sudah Disetujui',
                'text'  => 'Biodata wisuda Anda telah disetujui oleh Staf dan terkunci. Silakan hubungi Staf jika memerlukan perubahan data.',
            ]);
            return redirect()->to(base_url('graduate/biodata_wisuda'));
        }

        $fromBiodata = $this->request->getPost('from_biodata') || (strpos((string) $this->request->getServer('HTTP_REFERER'), 'biodata_wisuda') !== false);
        $redirectUrl = $fromBiodata ? base_url('graduate/biodata_wisuda') : base_url('graduate/pendaftaran_wisuda');

        // Ambil & validasi data POST dengan allowlist server-side
        $namaCheck = GraduateInputValidator::validateNama((string) ($this->request->getPost('nama') ?? $userData['nama'] ?? ''), 150);
        if (! $namaCheck['valid']) {
            return $this->rejectBiodataInput('Nama Tidak Valid', (string) $namaCheck['error'], $redirectUrl);
        }
        $nama = $namaCheck['value'];

        $nikCheck = GraduateInputValidator::validateNik((string) $this->request->getPost('nik'));
        if (! $nikCheck['valid']) {
            return $this->rejectBiodataInput('NIK Tidak Valid', (string) $nikCheck['error'], $redirectUrl);
        }
        $nik = $nikCheck['value'];

        $tempatLahir = trim(preg_replace('/[\s\x{00a0}\x{200b}]+/u', ' ', (string) $this->request->getPost('tempatLahir')) ?? '');
        if ($tempatLahir === '') {
            return $this->rejectBiodataInput('Tempat Lahir Wajib Diisi', 'Tempat lahir wajib diisi.', $redirectUrl);
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $tempatLahir) || mb_strlen($tempatLahir, 'UTF-8') > 100) {
            return $this->rejectBiodataInput('Tempat Lahir Tidak Valid', 'Tempat lahir maksimal 100 karakter dan tidak boleh mengandung karakter kontrol.', $redirectUrl);
        }

        $tahunSemester = (new SemesterGraduateModel())->getActiveSemesterYear();
        $tglLahirCheck = GraduateInputValidator::validateTanggalLahir(
            (string) $this->request->getPost('tanggalLahir'),
            $tahunSemester,
            15
        );
        if (! $tglLahirCheck['valid']) {
            return $this->rejectBiodataInput('Tanggal Lahir Tidak Valid', (string) $tglLahirCheck['error'], $redirectUrl);
        }
        $tanggalLahir = (string) ($tglLahirCheck['value'] ?? '');

        $jenisKelamin = trim((string) $this->request->getPost('jenisKelamin'));
        if (! in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
            return $this->rejectBiodataInput('Jenis Kelamin Tidak Valid', 'Silakan pilih jenis kelamin Laki-laki atau Perempuan.', $redirectUrl);
        }

        $alamat = trim((string) $this->request->getPost('alamat'));
        if ($alamat === '') {
            return $this->rejectBiodataInput('Alamat Wajib Diisi', 'Alamat lengkap sesuai KTP wajib diisi.', $redirectUrl);
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $alamat) || mb_strlen($alamat, 'UTF-8') > 500) {
            return $this->rejectBiodataInput('Alamat Tidak Valid', 'Alamat maksimal 500 karakter dan tidak boleh mengandung karakter kontrol.', $redirectUrl);
        }

        $noHpCheck = GraduateInputValidator::validatePhone((string) $this->request->getPost('noHp'), true, 'Nomor HP');
        if (! $noHpCheck['valid']) {
            return $this->rejectBiodataInput('Nomor HP Tidak Valid', (string) $noHpCheck['error'], $redirectUrl);
        }
        $noHp = $noHpCheck['value'];

        $noTelpCheck = GraduateInputValidator::validatePhone((string) $this->request->getPost('noTelepon'), false, 'Nomor Telepon');
        if (! $noTelpCheck['valid']) {
            return $this->rejectBiodataInput('Nomor Telepon Tidak Valid', (string) $noTelpCheck['error'], $redirectUrl);
        }
        $noTelepon = $noTelpCheck['value'];

        $emailCheck = GraduateInputValidator::validateEmail((string) ($this->request->getPost('email') ?? $userData['email'] ?? ''), true);
        if (! $emailCheck['valid']) {
            return $this->rejectBiodataInput('Email Tidak Valid', (string) $emailCheck['error'], $redirectUrl);
        }
        $email = $emailCheck['value'];

        // B-32: LinkedIn opsional, dinormalisasi menjadi https://www.linkedin.com/in/<nama>
        $linkedinCheck = GraduateInputValidator::validateLinkedin((string) $this->request->getPost('linkedin'), false);
        if (! $linkedinCheck['valid']) {
            return $this->rejectBiodataInput('LinkedIn Tidak Valid', (string) $linkedinCheck['error'], $redirectUrl);
        }
        $linkedin = $linkedinCheck['value'];

        // Program studi resmi mengikuti data master mahasiswa / plottingan SK Yudisium
        $prodi = trim((string) $this->request->getPost('prodi'));
        try {
            $prodiId = $terplot['id_prodi'] ?? null;
            if (empty($prodiId)) {
                $mhsRow = (new MahasiswaModel())->where('npm', $npm)->first();
                $prodiId = $mhsRow['id_prodi'] ?? null;
            }
            if (! empty($prodiId)) {
                $prodiRow = \Config\Database::connect()->table('program_studi')->where('id', $prodiId)->get()->getRowArray();
                if ($prodiRow && ! empty($prodiRow['nama'])) {
                    $prodi = $prodiRow['nama'];
                }
            }
        } catch (\Throwable $e) {
        }

        $sksCheck = GraduateInputValidator::validateSks($this->request->getPost('totalSks'), true);
        if (! $sksCheck['valid']) {
            return $this->rejectBiodataInput('Total SKS Tidak Valid', (string) $sksCheck['error'], $redirectUrl);
        }
        $totalSks = $sksCheck['value'];

        $ipkCheck = GraduateInputValidator::validateIpk($this->request->getPost('ipk'), true);
        if (! $ipkCheck['valid']) {
            return $this->rejectBiodataInput('IPK Tidak Valid', (string) $ipkCheck['error'], $redirectUrl);
        }
        $ipk = $ipkCheck['value'];

        // Semester resmi mengikuti penetapan plotting SK Yudisium oleh Fakultas / Tendik
        $kodeSemester = ! empty($terplot['kode_semester'])
            ? $terplot['kode_semester']
            : trim((string) ($this->request->getPost('kode_semester') ?? ''));
        if ($kodeSemester === '') {
            $semAktif     = (new SemesterGraduateModel())->getActiveSemester();
            $kodeSemester = $semAktif['kode'] ?? '2026-2';
        }
        // Tanggal yudisium resmi mengikuti plot SK Yudisium oleh Fakultas / Tendik (tidak dibuat-buat bila belum ditetapkan)
        $tanggalLulus = ! empty($terplot['tanggal_sk_yudisium'])
            ? (string) $terplot['tanggal_sk_yudisium']
            : (! empty($existing['tanggal_lulus']) ? (string) $existing['tanggal_lulus'] : '');
        if ($tanggalLulus !== '') {
            $tglLulusCheck = GraduateInputValidator::validateDate($tanggalLulus, false, 'Tanggal Yudisium');
            $tanggalLulus  = $tglLulusCheck['valid'] ? (string) ($tglLulusCheck['value'] ?? '') : '';
        }
        $gelombangWisuda  = trim((string) ($this->request->getPost('gelombangWisuda') ?? ($existing['gelombang_wisuda'] ?? '')));
        $pembimbing1      = trim((string) (preg_replace('/\s+/', ' ', (string) $this->request->getPost('pembimbing1')) ?? ''));
        $pembimbing2      = trim((string) (preg_replace('/\s+/', ' ', (string) $this->request->getPost('pembimbing2')) ?? ''));
        $pembimbingAgama  = trim((string) (preg_replace('/\s+/', ' ', (string) $this->request->getPost('pembimbingAgama')) ?? ''));
        $dosenPenguji     = trim((string) (preg_replace('/\s+/', ' ', (string) $this->request->getPost('dosenPenguji')) ?? ''));

        if ($pembimbing1 === '' || $pembimbingAgama === '' || $dosenPenguji === '') {
            return $this->rejectBiodataInput(
                'Data Belum Lengkap',
                'Pembimbing Ilmu 1, Pembimbing Agama, dan Dosen Penguji Sidang wajib dipilih.',
                $redirectUrl
            );
        }

        // Pembimbing Ilmu 1, Pembimbing Ilmu 2, Pembimbing Agama, dan Dosen Penguji Sidang tidak boleh ada yang sama
        $dosenPilihan = array_filter([
            'Pembimbing Ilmu 1'    => $pembimbing1,
            'Pembimbing Ilmu 2'    => $pembimbing2,
            'Pembimbing Agama'     => $pembimbingAgama,
            'Dosen Penguji Sidang' => $dosenPenguji,
        ], static fn ($d) => $d !== '');
        $dosenNormalized = array_map(
            static fn (string $d): string => mb_strtolower($d, 'UTF-8'),
            $dosenPilihan
        );

        if (count($dosenNormalized) !== count(array_unique($dosenNormalized))) {
            return $this->rejectBiodataInput(
                'Dosen Tidak Boleh Sama',
                'Pembimbing Ilmu 1, Pembimbing Ilmu 2, Pembimbing Agama, dan Dosen Penguji Sidang tidak boleh ada yang sama. Silakan pilih dosen yang berbeda untuk setiap peran.',
                $redirectUrl
            );
        }
        $rawJudul   = (string) $this->request->getPost('judulSkripsi');
        $judulClean = trim((string) (preg_replace('/\s+/', ' ', $rawJudul) ?? ''));
        if ($judulClean === '') {
            return $this->rejectBiodataInput('Judul Tugas Akhir Wajib Diisi', 'Judul tugas akhir/skripsi wajib diisi.', $redirectUrl);
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $judulClean) || mb_strlen($judulClean, 'UTF-8') > 500) {
            return $this->rejectBiodataInput('Judul Tugas Akhir Tidak Valid', 'Judul tugas akhir maksimal 500 karakter dan tidak boleh mengandung karakter kontrol.', $redirectUrl);
        }
        $judulSkripsi     = mb_strtoupper($judulClean, 'UTF-8');
        $jenisTugasAkhir  = trim((string) $this->request->getPost('jenis_tugas_akhir'));
        $validJenisTa     = ['Skripsi', 'Publikasi Artikel Ilmiah', 'Proyek Akhir'];
        if (! in_array($jenisTugasAkhir, $validJenisTa, true)) {
            $jenisTugasAkhir = 'Skripsi';
        }

        // Handle upload pas foto jika ada (validasi ekstensi, MIME, dan ukuran)
        $pasFotoNama = $existing['pas_foto'] ?? null;
        $fotoFile    = $this->request->getFile('pas_foto');
        if ($fotoFile && ($fotoFile->isValid() || $fotoFile->getError() !== UPLOAD_ERR_NO_FILE) && ! $fotoFile->hasMoved()) {
            $fotoCheck = GraduateInputValidator::validateUploadedFile($fotoFile, ['jpg', 'jpeg', 'png'], 2048, 'Pas foto');
            if (! $fotoCheck['valid']) {
                $errTitle = strpos((string) $fotoCheck['error'], 'melebihi batas') !== false
                    ? 'Ukuran Pas Foto Terlalu Besar'
                    : 'Format Pas Foto Tidak Valid';
                return $this->rejectBiodataInput($errTitle, (string) $fotoCheck['error'], $redirectUrl);
            }

            $targetDir = GraduateInputValidator::graduateUploadDir('foto');
            if (! is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            if (! empty($existing['pas_foto'])) {
                GraduateInputValidator::deleteGraduateUploadFiles('foto', $existing['pas_foto']);
            }
            $newFotoName = 'foto_' . $npm . '_' . time() . '.' . $fotoCheck['ext'];
            $fotoFile->move($targetDir, $newFotoName);
            $pasFotoNama = 'uploads/graduate/foto/' . $newFotoName;
        }

        // Jika belum ada foto di form biodata, coba ambil dari berkas persyaratan wisuda (Pas Foto Berwarna)
        if (empty($pasFotoNama) && $existing !== null) {
            $berkasFoto = $this->berkasModel
                ->where('pendaftaran_id', (int) $existing['id'])
                ->like('nama_persyaratan', 'foto')
                ->first();
            if ($berkasFoto && !empty($berkasFoto['nama_file'])) {
                $bExt = strtolower(pathinfo($berkasFoto['nama_file'], PATHINFO_EXTENSION));
                if (in_array($bExt, ['jpg', 'jpeg', 'png'], true)) {
                    $pasFotoNama = 'uploads/graduate/berkas/' . $berkasFoto['nama_file'];
                }
            }
        }

        $dataSimpan = [
            'npm'                => $npm,
            'nama'               => $nama,
            'nik'                => $nik ?: null,
            'tempat_lahir'       => $tempatLahir ?: null,
            'tanggal_lahir'      => $tanggalLahir ?: null,
            'jenis_kelamin'      => in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true) ? $jenisKelamin : null,
            'alamat'             => $alamat ?: null,
            'no_hp'              => $noHp ?: null,
            'no_telepon'         => $noTelepon ?: null,
            'email'              => $email ?: null,
            'prodi'              => $prodi ?: null,
            'total_sks'          => ($totalSks !== null && $totalSks > 0) ? $totalSks : null,
            'ipk'                => ($ipk !== null && $ipk > 0) ? $ipk : null,
            'kode_semester'      => $kodeSemester,
            'tanggal_lulus'      => $tanggalLulus ?: null,
            'gelombang_wisuda'   => $gelombangWisuda ?: null,
            'pembimbing1'        => $pembimbing1 ?: null,
            'pembimbing2'        => $pembimbing2 ?: null,
            'pembimbing_agama'   => $pembimbingAgama ?: null,
            'dosen_penguji'      => $dosenPenguji ?: null,
            'judul_skripsi'      => $judulSkripsi ?: null,
            'pas_foto'           => $pasFotoNama,
            'status_biodata'     => 'MENUNGGU',
            'catatan_biodata'    => null,
            'status_verifikasi'  => 'MENUNGGU',
            'catatan_verifikasi' => null,
        ];

        // Pastikan kolom jenis_tugas_akhir tersimpan jika kolom ada di database
        try {
            $db = \Config\Database::connect();
            if ($db->fieldExists('jenis_tugas_akhir', 'pendaftaran_wisuda')) {
                $dataSimpan['jenis_tugas_akhir'] = $jenisTugasAkhir;
            }
            // B-32: LinkedIn hanya disimpan bila migrasi kolomnya sudah dijalankan
            if ($db->fieldExists('linkedin', 'pendaftaran_wisuda')) {
                $dataSimpan['linkedin'] = $linkedin !== '' ? $linkedin : null;
            }
        } catch (\Throwable $e) {
            $dataSimpan['jenis_tugas_akhir'] = $jenisTugasAkhir;
        }

        try {
            if ($existing !== null) {
                $updated = $this->pendaftaranModel->update($existing['id'], $dataSimpan);
                if ($updated === false) {
                    $errors    = $this->pendaftaranModel->errors();
                    $errorText = ! empty($errors) ? implode(', ', $errors) : 'Gagal memperbarui formulir pendaftaran.';
                    session()->setFlashdata('message', [
                        'icon'  => 'error',
                        'title' => 'Gagal Mengirim',
                        'text'  => $errorText,
                    ]);
                    return redirect()->to($redirectUrl)->withInput();
                }
                $pendaftaranId = (int) $existing['id'];
            } else {
                $insertedId = $this->pendaftaranModel->insert($dataSimpan);
                if ($insertedId === false) {
                    $errors    = $this->pendaftaranModel->errors();
                    $errorText = ! empty($errors) ? implode(', ', $errors) : 'Gagal menyimpan formulir pendaftaran.';
                    session()->setFlashdata('message', [
                        'icon'  => 'error',
                        'title' => 'Gagal Mengirim',
                        'text'  => $errorText,
                    ]);
                    return redirect()->to($redirectUrl)->withInput();
                }
                $pendaftaranId = (int) $insertedId;
            }

            $this->syncOverallStatus($pendaftaranId);

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Biodata Berhasil Dikirim',
                'text'  => 'Data formulir biodata wisuda berhasil disimpan dan sedang menunggu verifikasi Staf.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Error submit pendaftaran: ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Mengirim',
                'text'  => 'Terjadi kesalahan sistem saat menyimpan formulir pendaftaran. Silakan coba lagi.',
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Upload dokumen persyaratan wisuda oleh mahasiswa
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
                'message'    => 'Akses ditolak',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $npm = (string) ($userData['npm'] ?? $userData['id'] ?? '');
        if ($npm === '') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'NPM tidak ditemukan',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        // Mahasiswa harus terplot di SK Yudisium untuk mengunggah berkas
        $terplot = (new MahasiswaTerplotModel())->where('npm', $npm)->first();
        if ($terplot === null) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengunggah berkas wisuda.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if (! $this->hasCompletedTracerAwal($npm)) {
            return $this->response->setJSON(TracerStudyGate::lockedJsonPayload('Berkas Wisuda & Biodata'));
        }

        // Cek pendaftaran existing, jika belum ada, buat draft pendaftaran otomatis
        $pendaftaran = $this->pendaftaranModel->getByNpm($npm);
        if ($pendaftaran === null) {
            $semAktif = (new SemesterGraduateModel())->getActiveSemester();
            $prodiDraft = null;
            try {
                $prodiId = $terplot['id_prodi'] ?? null;
                if (empty($prodiId)) {
                    $mhsRow = (new MahasiswaModel())->where('npm', $npm)->first();
                    $prodiId = $mhsRow['id_prodi'] ?? null;
                }
                if (! empty($prodiId)) {
                    $prodiRow = \Config\Database::connect()->table('program_studi')->where('id', $prodiId)->get()->getRowArray();
                    if ($prodiRow && ! empty($prodiRow['nama'])) {
                        $prodiDraft = $prodiRow['nama'];
                    }
                }
            } catch (\Throwable $e) {}

            $draftId  = $this->pendaftaranModel->insert([
                'npm'               => $npm,
                'nama'              => (string) ($userData['nama'] ?? 'Mahasiswa'),
                'email'             => (string) ($userData['email'] ?? null),
                'prodi'             => $prodiDraft,
                // Ikuti semester terplot mahasiswa (sama seperti saat biodata dikirim); semester aktif hanya cadangan.
                'kode_semester'     => ! empty($terplot['kode_semester']) ? $terplot['kode_semester'] : ($semAktif['kode'] ?? '2026-2'),
                'tanggal_lulus'     => $terplot['tanggal_sk_yudisium'] ?? null,
                'status_biodata'    => 'DRAFT',
                'status_berkas'     => 'DRAFT',
                'status_verifikasi' => 'DRAFT',
            ]);
            $pendaftaran = $this->pendaftaranModel->find($draftId);
        }

        // B-31: aturan tipe/ukuran & nama dokumen selalu diambil dari master persyaratan yang AKTIF,
        // bukan dari isian browser (mencegah bypass validasi per dokumen).
        $persyaratanId = (int) $this->request->getPost('persyaratan_id');
        $syarat        = $persyaratanId > 0 ? (new PersyaratanWisudaModel())->find($persyaratanId) : null;
        if (! is_array($syarat) || strtoupper((string) ($syarat['status'] ?? '')) !== 'AKTIF') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Dokumen persyaratan tidak valid atau sudah tidak aktif.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
        $namaPersyaratan = (string) $syarat['nama'];

        if (self::isPersyaratanSkl($syarat)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Dokumen SKL diisi otomatis dari SKL resmi yang diterbitkan Staf dan tidak perlu diunggah manual.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $statusBerkas = strtoupper((string) ($pendaftaran['status_berkas'] ?? 'DRAFT'));
        $statusVerif  = strtoupper((string) ($pendaftaran['status_verifikasi'] ?? 'DRAFT'));
        if ($statusBerkas === 'DISETUJUI' || in_array($statusVerif, ['DISETUJUI', 'VALID', 'DITERIMA', 'SELESAI'], true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas persyaratan wisuda Anda telah disetujui dan tidak dapat diubah lagi.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ($statusBerkas === 'MENUNGGU') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas persyaratan sedang menunggu verifikasi Staf dan tidak dapat diubah.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $aturan       = self::aturanUnggahPersyaratan($syarat);
        $allowedExts  = $aturan['exts'];
        $maxAllowedKb = $aturan['maxKb'];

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

        $targetDir = GraduateInputValidator::graduateUploadDir('berkas');
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $cleanPersyaratanSlug = url_title($namaPersyaratan, '_', true);
        $newFileName = 'berkas_' . $npm . '_' . $cleanPersyaratanSlug . '_' . time() . '.' . $ext;

        try {
            $file->move($targetDir, $newFileName);

            $pendaftaranId = (int) $pendaftaran['id'];

            // Cek apakah berkas dengan persyaratan ini sudah ada (utamakan persyaratan_id, fallback ke nama_persyaratan)
            $existingBerkas = null;
            if ($persyaratanId > 0) {
                $existingBerkas = $this->berkasModel->getByPendaftaranAndPersyaratan($pendaftaranId, $persyaratanId);
            }
            if ($existingBerkas === null) {
                $existingBerkas = $this->berkasModel->getByPendaftaranAndNama($pendaftaranId, $namaPersyaratan);
            }
            if ($existingBerkas !== null) {
                // Hapus file lama jika ada di disk
                GraduateInputValidator::deleteGraduateUploadFiles('berkas', (string) ($existingBerkas['nama_file'] ?? ''));

                $this->berkasModel->update($existingBerkas['id'], [
                    'persyaratan_id'   => $persyaratanId ?: null,
                    'nama_persyaratan' => $namaPersyaratan,
                    'nama_file'        => $newFileName,
                    'ukuran_kb'        => $sizeKb,
                    'status_berkas'    => 'MENUNGGU',
                ]);
                $berkasId = (int) $existingBerkas['id'];
            } else {
                $berkasId = (int) $this->berkasModel->insert([
                    'pendaftaran_id'   => $pendaftaranId,
                    'persyaratan_id'   => $persyaratanId ?: null,
                    'nama_persyaratan' => $namaPersyaratan,
                    'nama_file'        => $newFileName,
                    'ukuran_kb'        => $sizeKb,
                    'status_berkas'    => 'MENUNGGU',
                ]);
            }

            // Jika dokumen yang diunggah adalah Pas Foto berformat gambar valid, sinkronkan ke pas_foto pendaftaran_wisuda
            if (stripos($namaPersyaratan, 'foto') !== false && in_array($fileCheck['mime'], ['image/jpeg', 'image/pjpeg', 'image/png'], true)) {
                $this->pendaftaranModel->update($pendaftaranId, [
                    'pas_foto' => 'uploads/graduate/berkas/' . $newFileName,
                ]);
            }

            $totalBerkas = $this->berkasModel->where('pendaftaran_id', $pendaftaranId)->countAllResults();

            return $this->response->setJSON([
                'success'      => true,
                'message'      => 'Dokumen ' . $namaPersyaratan . ' berhasil diunggah',
                'berkas_id'    => $berkasId,
                'nama_file'    => $newFileName,
                'url'          => base_url('graduate/berkas/view/' . $newFileName),
                'total_berkas' => $totalBerkas,
                'csrf_token'   => csrf_token(),
                'csrf_hash'    => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal upload berkas: ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Terjadi kesalahan sistem saat menyimpan berkas ke server.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Hapus berkas persyaratan yang sudah diunggah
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
                'message'    => 'Akses ditolak',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($npm === '' || (new MahasiswaTerplotModel())->where('npm', $npm)->first() === null) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengelola berkas wisuda.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if (! $this->hasCompletedTracerAwal($npm)) {
            return $this->response->setJSON(TracerStudyGate::lockedJsonPayload('Berkas Wisuda'));
        }

        $berkasId = (int) ($berkasId ?? $this->request->getPost('berkas_id'));
        $berkas   = $this->berkasModel->find($berkasId);
        if ($berkas === null) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas tidak ditemukan',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        // Validasi kepemilikan berkas
        $pendaftaran = $this->pendaftaranModel->find($berkas['pendaftaran_id']);
        if ($pendaftaran === null || $pendaftaran['npm'] !== $npm) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Anda tidak memiliki hak untuk menghapus berkas ini',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $statusBerkas = strtoupper((string) ($pendaftaran['status_berkas'] ?? 'DRAFT'));
        $statusVerif  = strtoupper((string) ($pendaftaran['status_verifikasi'] ?? 'DRAFT'));
        if ($statusBerkas === 'DISETUJUI' || in_array($statusVerif, ['DISETUJUI', 'VALID', 'DITERIMA', 'SELESAI'], true)) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas pendaftaran telah disetujui dan tidak dapat dihapus.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ($statusBerkas === 'MENUNGGU') {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Berkas persyaratan sedang dalam antrean verifikasi Staf dan tidak dapat dihapus.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if (self::isBerkasSklOtomatis((string) ($berkas['nama_file'] ?? ''))) {
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Dokumen SKL diisi otomatis dari SKL resmi dan tidak dapat dihapus.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        try {
            // Hapus file fisik (WRITEPATH maupun legacy FCPATH)
            GraduateInputValidator::deleteGraduateUploadFiles('berkas', (string) ($berkas['nama_file'] ?? ''));

            $this->berkasModel->delete($berkasId);

            // Jika berkas yang dihapus adalah Pas Foto, reset field pas_foto di pendaftaran_wisuda
            if (! empty($pendaftaran['pas_foto']) && (basename($pendaftaran['pas_foto']) === $berkas['nama_file'] || stripos($berkas['nama_persyaratan'], 'foto') !== false)) {
                $this->pendaftaranModel->update((int) $pendaftaran['id'], [
                    'pas_foto' => null,
                ]);
            }

            $totalBerkas = $this->berkasModel->where('pendaftaran_id', (int) $pendaftaran['id'])->countAllResults();

            return $this->response->setJSON([
                'success'      => true,
                'message'      => 'Berkas ' . $berkas['nama_persyaratan'] . ' berhasil dihapus',
                'total_berkas' => $totalBerkas,
                'csrf_token'   => csrf_token(),
                'csrf_hash'    => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal hapus berkas: ' . $e->getMessage());
            return $this->response->setJSON([
                'success'    => false,
                'message'    => 'Terjadi kesalahan sistem saat menghapus berkas dari server.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    /**
     * Helper menyusun data prefill form pendaftaran mahasiswa
     */
    protected function getMahasiswaPrefillData(string $npm, array $userData, ?array $terplot, ?array $pendaftaran): array
    {
        $db = \Config\Database::connect();

        // 1. Data dasar: prioritaskan data yang sudah pernah diisi/disimpan mahasiswa pada pendaftaran
        $nama  = ! empty($pendaftaran['nama']) ? (string) $pendaftaran['nama'] : '';
        $email = ! empty($pendaftaran['email']) ? (string) $pendaftaran['email'] : '';
        $prodi = ! empty($pendaftaran['prodi']) ? (string) $pendaftaran['prodi'] : '';
        $sks   = (isset($pendaftaran['total_sks']) && $pendaftaran['total_sks'] !== null && (int) $pendaftaran['total_sks'] > 0)
            ? (int) $pendaftaran['total_sks']
            : null;
        $ipk   = (isset($pendaftaran['ipk']) && $pendaftaran['ipk'] !== null && (float) $pendaftaran['ipk'] > 0)
            ? (float) $pendaftaran['ipk']
            : null;

        try {
            $mhsRow = (new MahasiswaModel())->where('npm', $npm)->first();
            if ($mhsRow) {
                if ($nama === '' && ! empty($mhsRow['nama'])) $nama = (string) $mhsRow['nama'];
                if ($email === '' && ! empty($mhsRow['email'])) $email = (string) $mhsRow['email'];
                if ($sks === null && ! empty($mhsRow['sks_lulus'])) $sks = (int) $mhsRow['sks_lulus'];
                if ($prodi === '' && ! empty($mhsRow['id_prodi'])) {
                    $prodiRow = $db->table('program_studi')->where('id', $mhsRow['id_prodi'])->get()->getRowArray();
                    if ($prodiRow && ! empty($prodiRow['nama'])) $prodi = (string) $prodiRow['nama'];
                }
            }
        } catch (\Throwable $e) {}

        if ($nama === '') {
            $nama = (string) ($userData['nama'] ?? ($terplot['nama'] ?? ''));
        }
        if ($email === '') {
            $email = (string) ($userData['email'] ?? '');
        }
        if ($sks === null) {
            $sks = 144;
        }
        if ($ipk === null) {
            $ipk = 3.50;
        }

        if ($prodi === '' && ! empty($terplot['id_prodi'])) {
            try {
                $prodiRow = $db->table('program_studi')->where('id', $terplot['id_prodi'])->get()->getRowArray();
                if ($prodiRow && ! empty($prodiRow['nama'])) $prodi = (string) $prodiRow['nama'];
            } catch (\Throwable $e) {}
        }

        // 2. Data skripsi & pembimbing dari SkripsiModel
        $judulSkripsi    = $pendaftaran['judul_skripsi'] ?? '';
        $pembimbing1     = $pendaftaran['pembimbing1'] ?? '';
        $pembimbing2     = $pendaftaran['pembimbing2'] ?? '';
        $pembimbingAgama = $pendaftaran['pembimbing_agama'] ?? '';

        if (empty($judulSkripsi)) {
            try {
                $skripsiList = (new SkripsiModel())->getSkripsiByNpm($npm);
                if (! empty($skripsiList) && isset($skripsiList[0])) {
                    $skripsi = $skripsiList[0];
                    $judulSkripsi    = $skripsi['judul'] ?? '';
                    if (empty($pembimbing1)) $pembimbing1 = $skripsi['nama_p1'] ?? '';
                    if (empty($pembimbing2)) $pembimbing2 = $skripsi['nama_p2'] ?? '';
                    if (empty($pembimbingAgama)) $pembimbingAgama = $skripsi['nama_pagama'] ?? '';
                }
            } catch (\Throwable $e) {}
        }

        // 3. Tanggal lulus dari SK Yudisium (prioritaskan penetapan resmi SK Yudisium oleh Tendik)
        $tanggalLulus = ! empty($terplot['tanggal_sk_yudisium'])
            ? $terplot['tanggal_sk_yudisium']
            : ($pendaftaran['tanggal_lulus'] ?? date('Y-m-d'));

        // 4. Semester
        $kodeSemester = $pendaftaran['kode_semester'] ?? ($terplot['kode_semester'] ?? '');
        if (empty($kodeSemester)) {
            $semAktif     = (new SemesterGraduateModel())->getActiveSemester();
            $kodeSemester = $semAktif['kode'] ?? '2026-2';
        }

        return [
            'npm'              => $npm,
            'nama'             => $nama,
            'nik'              => $pendaftaran['nik'] ?? '',
            'tempatLahir'      => $pendaftaran['tempat_lahir'] ?? '',
            'tanggalLahir'     => $pendaftaran['tanggal_lahir'] ?? '',
            'jenisKelamin'     => $pendaftaran['jenis_kelamin'] ?? 'Laki-laki',
            'alamat'           => $pendaftaran['alamat'] ?? '',
            'noHp'             => $pendaftaran['no_hp'] ?? '',
            'noTelepon'        => $pendaftaran['no_telepon'] ?? '',
            'email'            => $email,
            'linkedin'         => $pendaftaran['linkedin'] ?? '',
            'prodi'            => $prodi ?: 'Teknik Informatika',
            'totalSks'         => $sks,
            'ipk'              => $ipk,
            'kode_semester'    => $kodeSemester,
            'tanggalLulus'     => $tanggalLulus,
            'gelombangWisuda'  => $pendaftaran['gelombang_wisuda'] ?? '',
            'pembimbing1'      => $pembimbing1,
            'pembimbing2'      => $pembimbing2,
            'pembimbingAgama'  => $pembimbingAgama,
            'dosenPenguji'     => $pendaftaran['dosen_penguji'] ?? '',
            'judulSkripsi'     => mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $judulSkripsi)), 'UTF-8'),
            'jenisTugasAkhir'  => $pendaftaran['jenis_tugas_akhir'] ?? 'Skripsi',
            'pas_foto'         => $pendaftaran['pas_foto'] ?? null,
        ];
    }

    /**
     * Preview / download dokumen berkas pendaftaran wisuda secara aman.
     * Hanya pemilik berkas (mahasiswa bersangkutan) atau staf/tendik/admin yang diizinkan.
     */

    /**
     * Sinkronisasi status_verifikasi keseluruhan berdasarkan status_biodata dan status_berkas.
     */
    public function syncOverallStatus(int $id): void
    {
        $row = $this->pendaftaranModel->find($id);
        if (! $row) {
            return;
        }

        $sBio = strtoupper((string) ($row['status_biodata'] ?? 'DRAFT'));
        $sBer = strtoupper((string) ($row['status_berkas'] ?? 'DRAFT'));

        if ($sBio === 'DISETUJUI' && $sBer === 'DISETUJUI') {
            $overall = 'DISETUJUI';
        } elseif ($sBio === 'DITOLAK' || $sBer === 'DITOLAK') {
            $overall = 'DITOLAK';
        } elseif ($sBio === 'MENUNGGU' || $sBer === 'MENUNGGU') {
            $overall = 'MENUNGGU';
        } else {
            $overall = 'DRAFT';
        }

        $this->pendaftaranModel->update($id, ['status_verifikasi' => $overall]);
    }

    /**
     * Tampilan pengisian biodata wisuda sisi Mahasiswa
     */
    public function biodata()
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
            $terplot = null;
            $blocked = TracerStudyGate::guardMahasiswaView(
                $userData,
                $roles,
                'Form Tracer Study Awal dan Form Pendaftaran Wisuda',
                'Biodata Mahasiswa',
                $terplot
            );
            if ($blocked !== null) {
                return $blocked;
            }

            $npm = TracerStudyGate::resolveNpm($userData);

            $pendaftaran = $this->pendaftaranModel->getByNpm($npm);
            $prefill = $this->getMahasiswaPrefillData($npm, $userData, $terplot, $pendaftaran);

            $dosenModel  = new DosenModel();
            $daftarDosen = array_column($dosenModel->findAll(), 'nama');

            $daftarSemester = (new SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();

            return view('The-Graduate-Web/mahasiswa/biodata_wisuda', [
                'title'                 => 'Biodata Mahasiswa',
                'user'                  => $userData,
                'role'                  => $roles,
                'pendaftaran'           => $pendaftaran,
                'prefill'               => $prefill,
                'daftarDosen'           => $daftarDosen,
                'daftarSemester'        => $daftarSemester,
                'daftarJenisTugasAkhir' => ['Skripsi', 'Publikasi Artikel Ilmiah', 'Proyek Akhir'],
            ]);
        }

        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return redirect()->to(base_url('graduate/biodata_wisuda_verifikasi'));
        }

        return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
    }

    /**
     * Memeriksa apakah mahasiswa sudah mengirim jawaban Tracer Study Awal.
     */
    protected function hasCompletedTracerAwal(string $npm): bool
    {
        return TracerStudyGate::hasCompletedTracerAwal($npm);
    }

    /**
     * Mengambil data pengajuan SKL terbaru berdasarkan NPM mahasiswa.
     */
    public function getPengajuanSklByNpm(string $npm): ?array
    {
        if ($npm === '') {
            return null;
        }

        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pengajuan_skl')) {
                return null;
            }

            return (new PengajuanSklModel())->getByNpm($npm);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Memeriksa apakah SKL mahasiswa sudah TERBIT: pengajuan berstatus disetujui
     * dan SKL bertanda tangan (file_skl) sudah diunggah Staf lewat kirimSkl().
     * Status disetujui tanpa berkas SKL resmi belum dianggap terbit.
     */
    public function isSklApproved(string $npm): bool
    {
        return self::isSklTerbit($this->getPengajuanSklByNpm($npm));
    }

    /**
     * @param array<string, mixed>|null $pengajuan
     */
    public static function isSklTerbit(?array $pengajuan): bool
    {
        if ($pengajuan === null) {
            return false;
        }

        return strtolower(trim((string) ($pengajuan['status'] ?? ''))) === 'disetujui'
            && trim((string) ($pengajuan['file_skl'] ?? '')) !== '';
    }

    /**
     * Daftar syarat pengiriman berkas pendaftaran wisuda beserta status terpenuhinya.
     *
     * @param array<string, mixed>|null $pengajuanSkl
     *
     * @return array<int, array{kunci: string, label: string, terpenuhi: bool, keterangan: string, link: string|null}>
     */
    public static function syaratPendaftaranWisuda(bool $terplot, bool $tracerAwal, ?array $pengajuanSkl): array
    {
        $statusSkl = strtolower(trim((string) ($pengajuanSkl['status'] ?? '')));
        $sklTerbit = self::isSklTerbit($pengajuanSkl);

        if ($sklTerbit) {
            $tgl           = (string) ($pengajuanSkl['tgl_terbit'] ?? '');
            $keteranganSkl = 'SKL resmi telah terbit' . ($tgl !== '' && $tgl !== '0000-00-00' ? ' pada ' . date('d/m/Y', strtotime($tgl)) : '') . '.';
        } elseif ($pengajuanSkl === null) {
            $keteranganSkl = 'Anda belum mengajukan SKL.';
        } elseif ($statusSkl === 'disetujui') {
            $keteranganSkl = 'Pengajuan SKL disetujui, namun SKL bertanda tangan belum diunggah oleh Staf.';
        } elseif ($statusSkl === 'ditolak') {
            $keteranganSkl = 'Pengajuan SKL ditolak dan perlu diperbaiki.';
        } elseif ($statusSkl === 'proses') {
            $keteranganSkl = 'SKL sedang diproses oleh Staf.';
        } else {
            $keteranganSkl = 'Pengajuan SKL menunggu verifikasi Staf.';
        }

        return [
            [
                'kunci'      => 'terplot',
                'label'      => 'Terdaftar dalam SK Yudisium',
                'terpenuhi'  => $terplot,
                'keterangan' => $terplot ? 'NPM Anda tercatat dalam daftar terplot SK Yudisium.' : 'NPM Anda belum tercatat dalam daftar terplot SK Yudisium. Hubungi Staf.',
                'link'       => null,
            ],
            [
                'kunci'      => 'tracer_awal',
                'label'      => 'Mengisi Tracer Study Awal',
                'terpenuhi'  => $tracerAwal,
                'keterangan' => $tracerAwal ? 'Tracer Study Awal sudah diisi.' : 'Tracer Study Awal belum diisi.',
                'link'       => $tracerAwal ? null : 'graduate/tracer_studi',
            ],
            [
                'kunci'      => 'skl_terbit',
                'label'      => 'SKL resmi sudah terbit',
                'terpenuhi'  => $sklTerbit,
                'keterangan' => $keteranganSkl,
                'link'       => $sklTerbit ? null : 'graduate/skl',
            ],
        ];
    }

    /**
     * Endpoint submit biodata wisuda
     */
    public function submitBiodata()
    {
        return $this->submit();
    }

    /**
     * Tampilan pengunggahan berkas persyaratan wisuda sisi Mahasiswa
     */
    public function berkasWisuda()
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
            $npm          = TracerStudyGate::resolveNpm($userData);
            $isTerplot    = $npm !== '' && (new MahasiswaTerplotModel())->where('npm', $npm)->first() !== null;
            $isTracerAwal = $isTerplot && $this->hasCompletedTracerAwal($npm);
            $pengajuanSkl = $isTerplot ? $this->getPengajuanSklByNpm($npm) : null;

            // Daftar syarat selalu ditampilkan agar mahasiswa tahu syarat mana yang belum terpenuhi.
            $syaratPendaftaran = self::syaratPendaftaranWisuda($isTerplot, $isTracerAwal, $pengajuanSkl);

            if (! $isTerplot) {
                return view('The-Graduate-Web/mahasiswa/belum_terplot', [
                    'title'             => 'Akses Ditolak',
                    'user'              => $userData,
                    'role'              => $roles,
                    'fitur'             => 'Form Pendaftaran Wisuda',
                    'syaratPendaftaran' => $syaratPendaftaran,
                ]);
            }

            if (! $isTracerAwal) {
                return view('The-Graduate-Web/mahasiswa/tracer_belum_diisi', [
                    'title'             => 'Tracer Study Awal Diperlukan',
                    'user'              => $userData,
                    'role'              => $roles,
                    'fitur'             => 'Berkas Wisuda',
                    'syaratPendaftaran' => $syaratPendaftaran,
                ]);
            }

            // Berkas boleh diunggah bertahap; pengiriman baru dibuka setelah SKL resmi terbit.
            $pendaftaran   = $this->pendaftaranModel->getByNpm($npm);
            $statusSkl     = strtolower(trim((string) ($pengajuanSkl['status'] ?? '')));
            $isSklApproved = self::isSklTerbit($pengajuanSkl);

            $persyaratanModel = new PersyaratanWisudaModel();
            $persyaratanAktif = $persyaratanModel->getPersyaratanAktif();

            // B-31: dokumen SKL diisi otomatis dari SKL resmi yang sudah terbit.
            $this->sinkronkanBerkasSklOtomatis($npm, $pendaftaran, $pengajuanSkl, $persyaratanAktif);

            $sklOtomatisIds = [];
            foreach ($persyaratanAktif as $syarat) {
                if (self::isPersyaratanSkl($syarat)) {
                    $sklOtomatisIds[] = (int) $syarat['id'];
                }
            }

            $berkasMap            = [];
            $jumlahBerkasDiunggah = 0;
            if ($pendaftaran !== null) {
                $berkasRows           = $this->berkasModel->getByPendaftaranId((int) $pendaftaran['id']);
                $jumlahBerkasDiunggah = count($berkasRows);
                $berkasMap            = $this->berkasModel->getBerkasMapByPendaftaranId((int) $pendaftaran['id']);
            }

            return view('The-Graduate-Web/mahasiswa/berkas_wisuda', [
                'title'                => 'Berkas Persyaratan Wisuda',
                'user'                 => $userData,
                'role'                 => $roles,
                'pendaftaran'          => $pendaftaran,
                'persyaratanAktif'     => $persyaratanAktif,
                'berkasMap'            => $berkasMap,
                'jumlahBerkasDiunggah' => $jumlahBerkasDiunggah,
                'pengajuanSkl'         => $pengajuanSkl,
                'statusSkl'            => $statusSkl,
                'isSklApproved'        => $isSklApproved,
                'syaratPendaftaran'    => $syaratPendaftaran,
                'sklOtomatisIds'       => $sklOtomatisIds,
            ]);
        }

        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
    }

    /**
     * Submit berkas persyaratan wisuda oleh mahasiswa
     */
    public function submitBerkas()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! in_array('mahasiswa', $roles, true)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya mahasiswa yang dapat mengirim berkas wisuda', $roles);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($npm === '' || (new MahasiswaTerplotModel())->where('npm', $npm)->first() === null) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Akses Ditolak',
                'text'  => 'Anda belum terdaftar dalam SK Yudisium, sehingga belum dapat mengirim berkas wisuda.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda'));
        }

        if (! $this->hasCompletedTracerAwal($npm)) {
            return TracerStudyGate::lockedRedirect('Berkas Wisuda');
        }

        if (! $this->isSklApproved($npm)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Pengajuan SKL Belum Selesai',
                'text'  => 'Anda belum dapat mengirim berkas wisuda. Berkas baru dapat dikirim setelah SKL resmi terbit (SKL bertanda tangan sudah diunggah Staf).',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda'));
        }

        $pendaftaran = $this->pendaftaranModel->getByNpm($npm);
        if ($pendaftaran === null) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Belum Ada Berkas',
                'text'  => 'Anda belum mengunggah dokumen persyaratan wisuda apapun.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda'));
        }

        // B-31: pastikan dokumen SKL sudah terisi otomatis dari SKL resmi sebelum cek kelengkapan.
        $persyaratanModel = new PersyaratanWisudaModel();
        $persyaratanAktif = $persyaratanModel->getPersyaratanAktif();
        $this->sinkronkanBerkasSklOtomatis($npm, $pendaftaran, $this->getPengajuanSklByNpm($npm), $persyaratanAktif);

        $berkasRows = $this->berkasModel->getByPendaftaranId((int) $pendaftaran['id']);
        if (empty($berkasRows)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Berkas Belum Diunggah',
                'text'  => 'Harap unggah minimal dokumen persyaratan yang wajib sebelum mengirim berkas.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda'));
        }

        // Cek persyaratan wajib
        $berkasMap       = $this->berkasModel->getBerkasMapByPendaftaranId((int) $pendaftaran['id']);

        $missingWajib = [];
        foreach ($persyaratanAktif as $syarat) {
            if (! empty($syarat['is_wajib'])) {
                $nama = $syarat['nama'];
                $idS  = $syarat['id'];
                if (! isset($berkasMap[$nama]) && ! isset($berkasMap['id_' . $idS])) {
                    $missingWajib[] = $nama;
                }
            }
        }

        if (! empty($missingWajib)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Berkas Wajib Belum Lengkap',
                'text'  => 'Harap lengkapi dokumen wajib berikut: ' . implode(', ', $missingWajib),
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda'));
        }

        // Update status_berkas menjadi MENUNGGU
        $this->pendaftaranModel->update($pendaftaran['id'], [
            'status_berkas'  => 'MENUNGGU',
            'catatan_berkas' => null,
        ]);

        // Update status berkas di berkas_pendaftaran_wisuda
        $this->berkasModel->where('pendaftaran_id', (int) $pendaftaran['id'])
            ->set(['status_berkas' => 'MENUNGGU'])
            ->update();

        $this->syncOverallStatus((int) $pendaftaran['id']);

        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Berkas Berhasil Dikirim',
            'text'  => 'Seluruh berkas persyaratan wisuda berhasil dikirimkan dan sedang menunggu verifikasi Staf.',
        ]);

        return redirect()->to(base_url('graduate/berkas_wisuda'));
    }

    /**
     * Tampilan antrean verifikasi Biodata Wisuda oleh Tendik / Staf / Admin
     */
    public function indexBiodataTendik()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        $semModel       = new SemesterGraduateModel();
        $daftarSemester = $semModel->orderBy('kode', 'DESC')->findAll();
        $semAktif       = $semModel->getActiveSemester();

        $filterSem    = $this->request->getGet('semester') ?? ($semAktif['kode'] ?? 'semua');
        $filterStatus = $this->request->getGet('status') ?? '';
        $filterCari   = trim((string) ($this->request->getGet('cari') ?? ''));

        $daftarBiodata = $this->pendaftaranModel->getFilteredBiodata(
            $filterSem === 'semua' ? null : $filterSem,
            $filterStatus === '' || $filterStatus === 'semua' ? null : $filterStatus,
            $filterCari !== '' ? $filterCari : null
        );

        $metrics = [
            'total'     => count($daftarBiodata),
            'menunggu'  => count(array_filter($daftarBiodata, static fn($b) => ($b['status_biodata'] ?? '') === 'MENUNGGU')),
            'disetujui' => count(array_filter($daftarBiodata, static fn($b) => ($b['status_biodata'] ?? '') === 'DISETUJUI')),
            'ditolak'   => count(array_filter($daftarBiodata, static fn($b) => ($b['status_biodata'] ?? '') === 'DITOLAK')),
        ];

        $currentUrlWithQuery = current_url() . (! empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

        return view('The-Graduate-Web/admin_tendik/biodata_wisuda', [
            'title'               => 'Verifikasi Biodata Wisuda',
            'user'                => $userData,
            'role'                => $roles,
            'daftarBiodata'       => $daftarBiodata,
            'daftarSemester'      => $daftarSemester,
            'semesterAktif'       => $filterSem,
            'statusFilter'        => $filterStatus,
            'kataCari'            => $filterCari,
            'metrics'             => $metrics,
            'currentUrlWithQuery' => $currentUrlWithQuery,
            'exportColumns'       => self::biodataExportColumns(),
        ]);
    }

    /**
     * Verifikasi Biodata Wisuda oleh Tendik / Staf / Admin
     */
    public function verifikasiBiodata()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id      = (int) $this->request->getPost('id');
        $status  = strtoupper(trim((string) $this->request->getPost('status')));
        $catatan = trim((string) $this->request->getPost('catatan_biodata'));

        $redirectUrl = $this->resolveBiodataVerifikasiRedirect($this->request->getPost('redirect_to'));

        if (! in_array($status, ['DISETUJUI', 'DITOLAK', 'MENUNGGU'], true)) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Status Tidak Valid',
                'text'  => 'Status verifikasi biodata harus DISETUJUI, DITOLAK, atau MENUNGGU.',
            ]);
            return redirect()->to($redirectUrl);
        }

        if ($status === 'DITOLAK' && $catatan === '') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Wajib Diisi',
                'text'  => 'Harap berikan catatan verifikasi atau alasan perbaikan jika menolak biodata mahasiswa.',
            ]);
            return redirect()->to($redirectUrl);
        }

        $pendaftaran = $this->pendaftaranModel->find($id);
        if ($pendaftaran === null) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Ditemukan',
                'text'  => 'Data pendaftaran wisuda tidak ditemukan.',
            ]);
            return redirect()->to($redirectUrl);
        }

        $updateData = [
            'status_biodata'    => $status,
            'catatan_biodata'   => $catatan ?: null,
            'diverifikasi_oleh' => (int) ($userData['id'] ?? $userData['akun_id'] ?? 1),
            'diverifikasi_pada' => date('Y-m-d H:i:s'),
        ];

        try {
            $this->pendaftaranModel->update($id, $updateData);
            $this->syncOverallStatus($id);

            $statusText = $status === 'DISETUJUI' ? 'disetujui' : ($status === 'DITOLAK' ? 'ditolak' : 'dikembalikan ke status Menunggu');
            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Verifikasi Biodata Berhasil',
                'text'  => 'Biodata wisuda mahasiswa ' . $pendaftaran['nama'] . ' berhasil ' . $statusText . '.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[PendaftaranWisudaController] ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Memproses',
                'text'  => 'Terjadi kesalahan sistem saat memproses data. Silakan coba lagi.',
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    /**
     * Definisi kolom biodata yang dapat dipilih untuk ekspor Excel oleh Tendik/Admin.
     *
     * @return array<string, array{label: string, group: string, type: string, default: bool, wrap?: bool}>
     */
    public static function biodataExportColumns(): array
    {
        return [
            'npm' => [
                'label'   => 'NPM',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'nama' => [
                'label'   => 'Nama Lengkap',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'nik' => [
                'label'   => 'NIK (KTP)',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'tempat_lahir' => [
                'label'   => 'Tempat Lahir',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'tanggal_lahir' => [
                'label'   => 'Tanggal Lahir',
                'group'   => 'Data Diri',
                'type'    => 'date',
                'default' => true,
            ],
            'jenis_kelamin' => [
                'label'   => 'Jenis Kelamin',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'no_hp' => [
                'label'   => 'No. HP / WA',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'no_telepon' => [
                'label'   => 'No. Telepon Alternatif',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => false,
            ],
            'email' => [
                'label'   => 'E-mail',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
            ],
            'linkedin' => [
                'label'   => 'LinkedIn',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => false,
            ],
            'alamat' => [
                'label'   => 'Alamat Lengkap',
                'group'   => 'Data Diri',
                'type'    => 'string',
                'default' => true,
                'wrap'    => true,
            ],
            'prodi' => [
                'label'   => 'Program Studi',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => true,
            ],
            'total_sks' => [
                'label'   => 'Total SKS',
                'group'   => 'Data Akademik',
                'type'    => 'int',
                'default' => true,
            ],
            'ipk' => [
                'label'   => 'IPK',
                'group'   => 'Data Akademik',
                'type'    => 'decimal',
                'default' => true,
            ],
            'kode_semester' => [
                'label'   => 'Semester Kelulusan',
                'group'   => 'Data Akademik',
                'type'    => 'semester',
                'default' => true,
            ],
            'tanggal_lulus' => [
                'label'   => 'Tanggal Yudisium',
                'group'   => 'Data Akademik',
                'type'    => 'date',
                'default' => true,
            ],
            'tanggal_wisuda' => [
                'label'   => 'Tanggal Wisuda',
                'group'   => 'Data Akademik',
                'type'    => 'date',
                'default' => false,
            ],
            'jenis_tugas_akhir' => [
                'label'   => 'Jenis Tugas Akhir',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => true,
            ],
            'judul_skripsi' => [
                'label'   => 'Judul Tugas Akhir',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => true,
                'wrap'    => true,
            ],
            'pembimbing1' => [
                'label'   => 'Pembimbing Ilmu 1',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => false,
            ],
            'pembimbing2' => [
                'label'   => 'Pembimbing Ilmu 2',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => false,
            ],
            'pembimbing_agama' => [
                'label'   => 'Pembimbing Agama',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => false,
            ],
            'dosen_penguji' => [
                'label'   => 'Dosen Penguji Sidang',
                'group'   => 'Data Akademik',
                'type'    => 'string',
                'default' => false,
                'wrap'    => true,
            ],
            'status_biodata' => [
                'label'   => 'Status Biodata',
                'group'   => 'Verifikasi',
                'type'    => 'string',
                'default' => true,
            ],
            'catatan_biodata' => [
                'label'   => 'Catatan Verifikasi Biodata',
                'group'   => 'Verifikasi',
                'type'    => 'string',
                'default' => false,
                'wrap'    => true,
            ],
            'status_berkas' => [
                'label'   => 'Status Berkas',
                'group'   => 'Verifikasi',
                'type'    => 'string',
                'default' => false,
            ],
            'status_verifikasi' => [
                'label'   => 'Status Verifikasi Keseluruhan',
                'group'   => 'Verifikasi',
                'type'    => 'string',
                'default' => false,
            ],
            'diverifikasi_pada' => [
                'label'   => 'Waktu Verifikasi',
                'group'   => 'Verifikasi',
                'type'    => 'datetime',
                'default' => false,
            ],
        ];
    }

    /**
     * Ekspor data Biodata Mahasiswa terfilter ke berkas Excel (.xlsx)
     * sesuai daftar kolom yang dipilih oleh Tendik/Staf/Admin/Fakultas.
     */
    public function exportBiodataExcel()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $redirectUrl = $this->resolveBiodataVerifikasiRedirect((string) $this->request->getGet('redirect_to'));

        $catalog       = self::biodataExportColumns();
        $requestedCols = $this->request->getGet('fields');
        $requestedCols = is_array($requestedCols) ? $requestedCols : [];
        $selectedKeys  = array_values(array_intersect(array_keys($catalog), array_map('strval', $requestedCols)));
        $includeNo     = (string) ($this->request->getGet('include_no') ?? '1') === '1';

        if ($selectedKeys === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Pilih Minimal 1 Data',
                'text'  => 'Harap pilih minimal satu kolom data biodata mahasiswa untuk diunduh.',
            ]);
            return redirect()->to($redirectUrl);
        }

        $semModel  = new SemesterGraduateModel();
        $semAktif  = $semModel->getActiveSemester();
        $filterSem = (string) ($this->request->getGet('semester') ?? ($semAktif['kode'] ?? 'semua'));
        $filterSt  = (string) ($this->request->getGet('status') ?? '');
        $filterQ   = trim((string) ($this->request->getGet('cari') ?? ''));

        $rows = $this->pendaftaranModel->getFilteredBiodata(
            $filterSem === 'semua' ? null : $filterSem,
            $filterSt === '' || strtolower($filterSt) === 'semua' ? null : $filterSt,
            $filterQ !== '' ? $filterQ : null
        );

        if ($rows === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Ada Data',
                'text'  => 'Tidak ada data biodata mahasiswa yang sesuai dengan filter yang dipilih.',
            ]);
            return redirect()->to($redirectUrl);
        }

        $spreadsheet = $this->buildBiodataSpreadsheet($rows, $selectedKeys, $includeNo);
        $writer      = new Xlsx($spreadsheet);

        $semSlug  = ($filterSem !== '' && strtolower($filterSem) !== 'semua')
            ? preg_replace('/[^A-Za-z0-9_-]/', '', $filterSem)
            : 'SemuaSemester';
        $filename = 'Biodata_Wisuda_' . ($semSlug !== '' ? $semSlug : 'Export') . '_' . date('Ymd_His') . '.xlsx';

        ob_start();
        try {
            $writer->save('php://output');
            $binary = (string) ob_get_clean();
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment;filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    /** B-68/69: kolom Excel data wisudawan untuk rektorat (urutan = urutan kolom). */
    public const KOLOM_EKSPOR_WISUDAWAN = [
        'npm', 'nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'no_hp', 'email', 'alamat',
        'prodi', 'total_sks', 'ipk', 'kode_semester', 'tanggal_lulus', 'tanggal_wisuda', 'jenis_tugas_akhir', 'judul_skripsi',
    ];

    /**
     * B-68/69 - Staf mengekspor data wisudawan ke Excel sesuai filter halaman Mahasiswa Wisudawan:
     * periode semester (termasuk semester lalu atau semua), pencarian, dan bila ada, hanya baris yang dicentang.
     */
    public function eksporWisudawan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin'])) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengekspor data wisudawan.', $roles);
        }

        $daftarSemester = (new SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
        $semester       = RekapKelulusan::pilihSemester((string) $this->request->getGet('semester'), $daftarSemester);
        $q              = trim((string) $this->request->getGet('q'));
        $rawIds         = $this->request->getGet('ids');
        $ids            = is_array($rawIds) ? array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $id): bool => $id > 0))) : [];

        $rows = self::dataEksporWisudawan($semester, $q, $ids, RekapKelulusan::syaratProdi($userData));
        if ($rows === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Ada Data',
                'text'  => 'Tidak ada wisudawan yang sesuai dengan periode dan pilihan Anda.',
            ]);

            return redirect()->to(base_url('graduate/mahasiswa_wisudawan?' . http_build_query(['semester' => $semester, 'q' => $q])));
        }

        $spreadsheet = $this->buildBiodataSpreadsheet($rows, self::KOLOM_EKSPOR_WISUDAWAN);
        $spreadsheet->getActiveSheet()->setTitle('Data Wisudawan');

        $slug     = $semester === RekapKelulusan::SEMUA ? 'SemuaSemester' : preg_replace('/[^A-Za-z0-9_-]/', '', $semester);
        $filename = 'Data_Wisudawan_' . $slug . ($ids !== [] ? '_Terpilih' : '') . '_' . date('Ymd_His') . '.xlsx';

        ob_start();
        try {
            (new Xlsx($spreadsheet))->save('php://output');
            $binary = (string) ob_get_clean();
        } catch (\Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment;filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    /**
     * Baris wisudawan untuk ekspor, urut nama. $ids kosong = semua yang sesuai filter.
     *
     * @param int[] $ids
     */
    public static function dataEksporWisudawan(string $semester, string $q, array $ids, ?string $syaratProdi): array
    {
        $builder = (new PendaftaranWisudaModel())->builderWisudawan($semester, $q, $syaratProdi);
        if ($ids !== []) {
            $builder->whereIn('id', $ids);
        }

        return $builder->orderBy('nama', 'ASC')->get()->getResultArray();
    }

    /**
     * Menyusun objek Spreadsheet berisi kolom biodata wisuda terpilih.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param string[]                         $selectedKeys
     */
    public function buildBiodataSpreadsheet(array $rows, array $selectedKeys, bool $includeNo = true): Spreadsheet
    {
        $catalog     = self::biodataExportColumns();
        $validKeys   = array_values(array_intersect(array_keys($catalog), $selectedKeys));
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Biodata Wisuda');

        $headers = [];
        if ($includeNo) {
            $headers[] = ['key' => '_no', 'label' => 'No', 'type' => 'no', 'wrap' => false];
        }
        foreach ($validKeys as $key) {
            $headers[] = array_merge(['key' => $key, 'wrap' => false], $catalog[$key]);
        }

        $totalCols  = count($headers);
        $lastColStr = Coordinate::stringFromColumnIndex($totalCols);
        $maxLengths = array_fill(1, $totalCols, 10);

        foreach ($headers as $idx => $colMeta) {
            $colNum = $idx + 1;
            $coord  = Coordinate::stringFromColumnIndex($colNum) . '1';
            $sheet->setCellValueExplicit($coord, $colMeta['label'], DataType::TYPE_STRING);
            $len                  = function_exists('mb_strlen') ? mb_strlen($colMeta['label']) : strlen($colMeta['label']);
            $maxLengths[$colNum]  = max($maxLengths[$colNum], $len);
        }

        $sheet->getStyle("A1:{$lastColStr}1")->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1C476C'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $rowNum = 2;
        $seq    = 1;
        foreach ($rows as $row) {
            foreach ($headers as $idx => $colMeta) {
                $colNum = $idx + 1;
                $coord  = Coordinate::stringFromColumnIndex($colNum) . $rowNum;

                if ($colMeta['key'] === '_no') {
                    $sheet->setCellValueExplicit($coord, $seq, DataType::TYPE_NUMERIC);
                    $sheet->getStyle($coord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                } else {
                    $val = $this->formatBiodataExportValue($row, $colMeta['key'], $colMeta['type']);

                    if ($colMeta['type'] === 'int' && is_int($val)) {
                        $sheet->setCellValueExplicit($coord, $val, DataType::TYPE_NUMERIC);
                        $sheet->getStyle($coord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    } elseif ($colMeta['type'] === 'decimal' && is_float($val)) {
                        $sheet->setCellValueExplicit($coord, $val, DataType::TYPE_NUMERIC);
                        $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('0.00');
                        $sheet->getStyle($coord)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    } else {
                        $sheet->setCellValueExplicit($coord, (string) $val, DataType::TYPE_STRING);
                    }

                    if (! empty($colMeta['wrap'])) {
                        $sheet->getStyle($coord)->getAlignment()->setWrapText(true);
                    }

                    $strVal              = (string) $val;
                    $len                 = function_exists('mb_strlen') ? mb_strlen($strVal) : strlen($strVal);
                    $maxLengths[$colNum] = max($maxLengths[$colNum], $len);
                }
            }
            $sheet->getStyle("A{$rowNum}:{$lastColStr}{$rowNum}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            $rowNum++;
            $seq++;
        }

        $lastRow = max(1, $rowNum - 1);
        $sheet->getStyle("A1:{$lastColStr}{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D1D3E2');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColStr}1");

        foreach ($headers as $idx => $colMeta) {
            $colNum    = $idx + 1;
            $colLetter = Coordinate::stringFromColumnIndex($colNum);
            if ($colMeta['key'] === '_no') {
                $sheet->getColumnDimension($colLetter)->setWidth(7);
            } else {
                $width = min(max($maxLengths[$colNum] + 4, 14), 45);
                $sheet->getColumnDimension($colLetter)->setWidth($width);
            }
        }

        return $spreadsheet;
    }

    /**
     * Memformat satu nilai kolom biodata untuk penulisan sel Excel.
     *
     * @param array<string, mixed> $row
     * @return string|int|float
     */
    private function formatBiodataExportValue(array $row, string $field, string $type)
    {
        $raw = $row[$field] ?? null;

        if ($type === 'date') {
            if (empty($raw) || $raw === '0000-00-00') {
                return '-';
            }
            $ts = strtotime((string) $raw);
            return ($ts !== false && $ts > 0) ? date('d/m/Y', $ts) : '-';
        }

        if ($type === 'datetime') {
            if (empty($raw) || $raw === '0000-00-00 00:00:00') {
                return '-';
            }
            $ts = strtotime((string) $raw);
            return ($ts !== false && $ts > 0) ? date('d/m/Y H:i', $ts) : '-';
        }

        if ($type === 'semester') {
            $kode = trim((string) ($raw ?? ''));
            return $kode !== '' ? SemesterGraduateModel::formatNama('', $kode) : '-';
        }

        if ($type === 'int') {
            return ($raw !== null && $raw !== '' && is_numeric($raw)) ? (int) $raw : '-';
        }

        if ($type === 'decimal') {
            return ($raw !== null && $raw !== '' && is_numeric($raw)) ? (float) $raw : '-';
        }

        $text = trim((string) ($raw ?? ''));
        if ($field === 'jenis_tugas_akhir' && $text === '') {
            return 'Skripsi';
        }

        return $text !== '' ? $text : '-';
    }

    private function resolveBiodataVerifikasiRedirect(?string $candidate): string
    {
        $fallback  = base_url('graduate/biodata_wisuda_verifikasi');
        $candidate = trim((string) $candidate);
        if ($candidate !== '' && str_starts_with($candidate, $fallback)) {
            return $candidate;
        }

        $referer = (string) $this->request->getServer('HTTP_REFERER');
        if ($referer !== '' && str_starts_with($referer, $fallback)) {
            return $referer;
        }

        return $fallback;
    }

    /**
     * Tampilan antrean verifikasi Berkas Persyaratan Wisuda oleh Tendik / Staf / Admin
     */
    public function indexBerkasTendik()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        session()->set('active_side', 'graduate');

        $semModel       = new SemesterGraduateModel();
        $daftarSemester = $semModel->orderBy('kode', 'DESC')->findAll();
        $semAktif       = $semModel->getActiveSemester();

        $filterSem    = $this->request->getGet('semester') ?? ($semAktif['kode'] ?? 'semua');
        $filterStatus = $this->request->getGet('status') ?? '';
        $filterCari   = trim((string) ($this->request->getGet('cari') ?? ''));

        $daftarBerkasPendaftaran = $this->pendaftaranModel->getFilteredBerkas(
            $filterSem === 'semua' ? null : $filterSem,
            $filterStatus === '' || $filterStatus === 'semua' ? null : $filterStatus,
            $filterCari !== '' ? $filterCari : null
        );

        $berkasPerPendaftaran = [];
        foreach ($daftarBerkasPendaftaran as $p) {
            $berkasPerPendaftaran[$p['id']] = $this->berkasModel->getByPendaftaranId((int) $p['id']);
        }

        return view('The-Graduate-Web/admin_tendik/berkas_wisuda', [
            'title'                   => 'Verifikasi Berkas Persyaratan Wisuda',
            'user'                    => $userData,
            'role'                    => $roles,
            'daftarBerkasPendaftaran' => $daftarBerkasPendaftaran,
            'berkasPerPendaftaran'    => $berkasPerPendaftaran,
            'daftarSemester'          => $daftarSemester,
            'semesterAktif'           => $filterSem,
            'statusFilter'            => $filterStatus,
            'kataCari'                => $filterCari,
        ]);
    }

    /**
     * Verifikasi Berkas Persyaratan Wisuda oleh Tendik / Staf / Admin
     */
    public function verifikasiBerkas()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $id      = (int) $this->request->getPost('id');
        $status  = strtoupper(trim((string) $this->request->getPost('status')));
        $catatan = trim((string) $this->request->getPost('catatan_berkas'));

        if (! in_array($status, ['DISETUJUI', 'DITOLAK', 'MENUNGGU'], true)) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Status Tidak Valid',
                'text'  => 'Status verifikasi berkas harus DISETUJUI atau DITOLAK.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        if ($status === 'DITOLAK' && $catatan === '') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Wajib Diisi',
                'text'  => 'Harap berikan catatan verifikasi atau alasan perbaikan jika menolak berkas persyaratan.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        $pendaftaran = $this->pendaftaranModel->find($id);
        if ($pendaftaran === null) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Ditemukan',
                'text'  => 'Data pendaftaran wisuda tidak ditemukan.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        // B-30b: Staf hanya dapat memutuskan berkas yang sudah dikirim mahasiswa.
        $statusSaatIni = strtoupper((string) ($pendaftaran['status_berkas'] ?? 'DRAFT'));
        $pesanTolak    = self::alasanVerifikasiBerkasDitolak($statusSaatIni, $status);
        if ($pesanTolak !== null) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Berkas Belum Dapat Diverifikasi',
                'text'  => $pesanTolak,
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        $updateData = [
            'status_berkas'     => $status,
            'catatan_berkas'    => $catatan ?: null,
            'diverifikasi_oleh' => (int) ($userData['id'] ?? $userData['akun_id'] ?? 1),
            'diverifikasi_pada' => date('Y-m-d H:i:s'),
        ];

        try {
            $this->pendaftaranModel->update($id, $updateData);

            // Perbarui juga status setiap baris berkas di berkas_pendaftaran_wisuda
            $this->berkasModel->where('pendaftaran_id', $id)
                ->set(['status_berkas' => $status])
                ->update();

            $this->syncOverallStatus($id);

            $statusText = $status === 'DISETUJUI' ? 'disetujui' : ($status === 'DITOLAK' ? 'ditolak' : 'diperbarui');
            $pesanTeks  = 'Berkas persyaratan wisuda mahasiswa ' . $pendaftaran['nama'] . ' berhasil ' . $statusText . '.';

            // B-53: kirim notifikasi email keputusan pendaftaran wisuda ke Gmail mahasiswa
            if (in_array($status, ['DISETUJUI', 'DITOLAK'], true)) {
                $emailResult = $this->kirimNotifikasiKeputusanWisuda($pendaftaran, $status, $catatan);
                if (! empty($emailResult['status'])) {
                    $pesanTeks .= ' Notifikasi keputusan telah dikirimkan ke email mahasiswa (' . $emailResult['email'] . ').';
                } elseif (! empty($emailResult['email'])) {
                    $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' mengalami kendala, namun status verifikasi tetap tersimpan).';
                }
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Verifikasi Berkas Berhasil',
                'text'  => $pesanTeks,
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[PendaftaranWisudaController] ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Memproses',
                'text'  => 'Terjadi kesalahan sistem saat memproses data. Silakan coba lagi.',
            ]);
        }

        return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
    }

    /**
     * B-34b: Verifikasi (Setujui / Tolak) berkas pendaftaran wisuda secara massal oleh Staf.
     * Hanya pendaftaran berstatus MENUNGGU verifikasi yang diproses; penolakan wajib menyertakan alasan.
     */
    public function verifikasiBerkasMassal()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $rawIds = $this->request->getPost('ids');
        $ids    = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawId) {
                $intId = (int) $rawId;
                if ($intId > 0 && ! in_array($intId, $ids, true)) {
                    $ids[] = $intId;
                }
            }
        }

        if ($ids === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Belum Ada Pendaftaran Dipilih',
                'text'  => 'Silakan pilih minimal satu pendaftaran berstatus Menunggu Verifikasi terlebih dahulu.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        $status  = strtoupper(trim((string) $this->request->getPost('status')));
        $catatan = trim((string) $this->request->getPost('catatan_berkas'));

        if (! in_array($status, ['DISETUJUI', 'DITOLAK'], true)) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Status Tidak Valid',
                'text'  => 'Status verifikasi massal harus DISETUJUI atau DITOLAK.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        if ($status === 'DITOLAK' && $catatan === '') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Wajib Diisi',
                'text'  => 'Harap berikan alasan atau keterangan kekurangan apabila menolak pendaftaran wisuda secara massal.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        $rows = $this->pendaftaranModel->whereIn('id', $ids)->findAll();
        if (empty($rows)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Data Tidak Ditemukan',
                'text'  => 'Data pendaftaran wisuda yang dipilih tidak ditemukan.',
            ]);
            return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
        }

        $actorId       = (int) ($userData['id'] ?? $userData['akun_id'] ?? 1);
        $now           = date('Y-m-d H:i:s');
        $berhasil      = 0;
        $dilewati      = 0;
        $emailTerkirim = 0;

        try {
            foreach ($rows as $row) {
                $statusSaatIni = strtoupper((string) ($row['status_berkas'] ?? 'DRAFT'));
                if ($statusSaatIni !== 'MENUNGGU') {
                    $dilewati++;
                    continue;
                }

                $rowId = (int) $row['id'];
                $this->pendaftaranModel->update($rowId, [
                    'status_berkas'     => $status,
                    'catatan_berkas'    => $catatan ?: null,
                    'diverifikasi_oleh' => $actorId,
                    'diverifikasi_pada' => $now,
                ]);

                $this->berkasModel->where('pendaftaran_id', $rowId)
                    ->set(['status_berkas' => $status])
                    ->update();

                $this->syncOverallStatus($rowId);
                $berhasil++;

                // B-53: kirim notifikasi email keputusan pendaftaran wisuda untuk tiap mahasiswa
                $emailRes = $this->kirimNotifikasiKeputusanWisuda($row, $status, $catatan);
                if (! empty($emailRes['status'])) {
                    $emailTerkirim++;
                }
            }

            if ($berhasil === 0) {
                session()->setFlashdata('message', [
                    'icon'  => 'warning',
                    'title' => 'Tidak Ada Data Diproses',
                    'text'  => 'Hanya pendaftaran berstatus Menunggu Verifikasi yang dapat diproses secara massal.',
                ]);
                return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
            }

            $statusText = $status === 'DISETUJUI' ? 'disetujui' : 'ditolak';
            $pesan      = "{$berhasil} pendaftaran wisuda berhasil {$statusText} secara massal.";
            if ($emailTerkirim > 0) {
                $pesan .= " Notifikasi email terkirim ke {$emailTerkirim} mahasiswa.";
            }
            if ($dilewati > 0) {
                $pesan .= " ({$dilewati} data dilewati karena bukan berstatus Menunggu Verifikasi).";
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Verifikasi Massal Berhasil',
                'text'  => $pesan,
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[PendaftaranWisudaController::verifikasiBerkasMassal] ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Memproses',
                'text'  => 'Terjadi kesalahan sistem saat memproses verifikasi massal. Silakan coba lagi.',
            ]);
        }

        return redirect()->to(base_url('graduate/berkas_wisuda_verifikasi'));
    }

    /**
     * B-30b: aturan transisi status berkas oleh Staf.
     * - Berkas DRAFT (belum dikirim mahasiswa) tidak dapat diverifikasi sama sekali.
     * - Persetujuan hanya untuk berkas yang sedang MENUNGGU verifikasi.
     *
     * @return string|null Pesan penolakan, atau null bila transisi diizinkan.
     */
    public static function alasanVerifikasiBerkasDitolak(string $statusSaatIni, string $statusBaru): ?string
    {
        $statusSaatIni = strtoupper(trim($statusSaatIni));
        $statusBaru    = strtoupper(trim($statusBaru));

        if ($statusSaatIni === '' || $statusSaatIni === 'DRAFT') {
            return 'Berkas persyaratan wisuda mahasiswa ini masih berstatus DRAFT dan belum dikirim oleh mahasiswa.';
        }

        if ($statusBaru === 'DISETUJUI' && $statusSaatIni !== 'MENUNGGU') {
            return 'Berkas hanya dapat disetujui ketika berstatus MENUNGGU verifikasi (sudah dikirim ulang oleh mahasiswa).';
        }

        return null;
    }

    /**
     * B-31: aturan unggah (ekstensi & ukuran maksimal) sebuah persyaratan wisuda.
     *
     * @return array{exts: string[], maxKb: int}
     */
    public static function aturanUnggahPersyaratan(array $syarat): array
    {
        $exts = [];
        foreach (explode(',', strtolower((string) ($syarat['tipe_file'] ?? ''))) as $ext) {
            $ext = trim($ext, " .\t\n\r\0\x0B");
            if ($ext !== '') {
                $exts[] = $ext;
            }
        }

        $maxKb = (int) ($syarat['max_size_kb'] ?? 0);

        return [
            'exts'  => $exts !== [] ? array_values(array_unique($exts)) : ['pdf', 'jpg', 'jpeg', 'png'],
            'maxKb' => $maxKb > 0 ? $maxKb : 5120,
        ];
    }

    /**
     * B-31: persyaratan SKL tidak diunggah manual, melainkan diisi otomatis dari SKL resmi.
     */
    public static function isPersyaratanSkl(array $syarat): bool
    {
        $nama = (string) ($syarat['nama'] ?? '');

        return (bool) preg_match('/\bSKL\b|surat\s+keterangan\s+(kelulusan|lulus)\b/i', $nama);
    }

    /**
     * Penanda nama berkas salinan SKL resmi (dibuat oleh sistem, bukan unggahan mahasiswa).
     */
    public static function isBerkasSklOtomatis(string $namaFile): bool
    {
        return (bool) preg_match('/^berkas_[A-Za-z0-9]+_skl_resmi_[a-f0-9]{12}\.[a-z0-9]+$/', $namaFile);
    }

    public static function namaBerkasSklOtomatis(string $npm, string $fileSkl): string
    {
        $ext = strtolower(pathinfo($fileSkl, PATHINFO_EXTENSION)) ?: 'pdf';

        return 'berkas_' . $npm . '_skl_resmi_' . substr(sha1($fileSkl), 0, 12) . '.' . $ext;
    }

    /**
     * B-31: isi dokumen persyaratan SKL secara otomatis dengan salinan SKL resmi yang sudah terbit.
     * Hanya berjalan saat berkas masih dapat diubah (DRAFT / DITOLAK). Idempoten.
     */
    protected function sinkronkanBerkasSklOtomatis(string $npm, ?array $pendaftaran, ?array $pengajuanSkl, array $persyaratanAktif): void
    {
        if ($pendaftaran === null || ! self::isSklTerbit($pengajuanSkl)) {
            return;
        }

        $statusBerkas = strtoupper((string) ($pendaftaran['status_berkas'] ?? 'DRAFT'));
        if (! in_array($statusBerkas, ['', 'DRAFT', 'DITOLAK'], true)) {
            return;
        }

        $fileSkl = basename((string) $pengajuanSkl['file_skl']);
        $sumber  = GraduateInputValidator::resolveGraduateUploadPath('skl_resmi', $fileSkl);
        if ($sumber === null) {
            log_message('warning', '[PendaftaranWisuda] SKL resmi ' . $fileSkl . ' tidak ditemukan untuk NPM ' . $npm);
            return;
        }

        $pendaftaranId = (int) $pendaftaran['id'];
        $namaBaru      = self::namaBerkasSklOtomatis($npm, $fileSkl);
        $targetDir     = GraduateInputValidator::graduateUploadDir('berkas');

        foreach ($persyaratanAktif as $syarat) {
            if (! self::isPersyaratanSkl($syarat)) {
                continue;
            }

            $existing = $this->berkasModel->getByPendaftaranAndPersyaratan($pendaftaranId, (int) $syarat['id'])
                ?? $this->berkasModel->getByPendaftaranAndNama($pendaftaranId, (string) $syarat['nama']);

            $targetPath = rtrim($targetDir, '\\/') . DIRECTORY_SEPARATOR . $namaBaru;
            if ($existing !== null && ($existing['nama_file'] ?? '') === $namaBaru && is_file($targetPath)) {
                continue; // sudah sinkron
            }

            if (! is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
            if (! is_file($targetPath) && ! @copy($sumber, $targetPath)) {
                log_message('error', '[PendaftaranWisuda] Gagal menyalin SKL resmi ke berkas wisuda NPM ' . $npm);
                continue;
            }

            $data = [
                'persyaratan_id'   => (int) $syarat['id'],
                'nama_persyaratan' => (string) $syarat['nama'],
                'nama_file'        => $namaBaru,
                'ukuran_kb'        => (int) round(((int) @filesize($targetPath)) / 1024),
                'status_berkas'    => 'MENUNGGU',
            ];

            if ($existing !== null) {
                if (($existing['nama_file'] ?? '') !== $namaBaru) {
                    GraduateInputValidator::deleteGraduateUploadFiles('berkas', (string) ($existing['nama_file'] ?? ''));
                }
                $this->berkasModel->update((int) $existing['id'], $data);
            } else {
                $this->berkasModel->insert($data + ['pendaftaran_id' => $pendaftaranId]);
            }
        }
    }

    public function previewBerkas($fileName = null)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $fileName = basename((string) ($fileName ?? $this->request->getGet('file') ?? ''));
        if ($fileName === '' || preg_match('/[^a-zA-Z0-9_\.-]/', $fileName)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Nama berkas tidak valid.');
        }

        // Cari berkas di folder berkas atau folder foto (WRITEPATH lebih dulu, lalu fallback FCPATH legacy)
        $filePath = GraduateInputValidator::resolveGraduateUploadPath('berkas', $fileName)
            ?? GraduateInputValidator::resolveGraduateUploadPath('foto', $fileName);

        if ($filePath === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Berkas tidak ditemukan.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        $isStaff = AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas']);

        // Prodi/Kaprodi hanya boleh membuka pas foto mahasiswanya sendiri, bukan berkas lain.
        $fotoProdiSendiri = ! $isStaff
            && AccessControl::hasAnyRole($roles, ['prodi', 'kaprodi'])
            && $this->isPasFotoDalamProdi($userData, $fileName);

        if (! $isStaff && ! $fotoProdiSendiri) {
            if (! in_array('mahasiswa', $roles, true)) {
                return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
            }

            $npm = TracerStudyGate::resolveNpm($userData);
            if (! $this->hasCompletedTracerAwal($npm)) {
                return AccessControl::forbiddenResponse($this->request, 'Silakan isi Tracer Study Awal terlebih dahulu sebelum mengakses berkas.', $roles);
            }

            $isOwner = false;

            // 1. Cek dari prefix nama file jika mengandung NPM
            if ($npm !== '' && (strpos($fileName, 'berkas_' . $npm . '_') === 0 || strpos($fileName, 'foto_' . $npm . '_') === 0)) {
                $isOwner = true;
            }

            // 2. Cek dari database berkas_pendaftaran_wisuda
            if (! $isOwner) {
                $berkasRow = $this->berkasModel->where('nama_file', $fileName)->first();
                if ($berkasRow) {
                    $pendaftaran = $this->pendaftaranModel->find($berkasRow['pendaftaran_id']);
                    if ($pendaftaran && (string) ($pendaftaran['npm'] ?? '') === $npm) {
                        $isOwner = true;
                    }
                }
            }

            // 3. Cek dari field pas_foto di pendaftaran_wisuda
            if (! $isOwner) {
                $pendaftaranFoto = $this->pendaftaranModel->where('npm', $npm)->first();
                if ($pendaftaranFoto && ! empty($pendaftaranFoto['pas_foto']) && basename($pendaftaranFoto['pas_foto']) === $fileName) {
                    $isOwner = true;
                }
            }

            if (! $isOwner) {
                return AccessControl::forbiddenResponse($this->request, 'Anda tidak memiliki hak untuk melihat berkas ini.', $roles);
            }
        }

        $mime = mime_content_type($filePath) ?: 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->setBody(file_get_contents($filePath));
    }

    /**
     * Menyetujui Calon Wisudawan menjadi Mahasiswa Wisudawan
     */
    public function approveWisudawan(int $id)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'prodi', 'kaprodi'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $pendaftaran = $this->pendaftaranDalamProdi($userData)->find($id);
        if (! $pendaftaran) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Data Tidak Ditemukan',
                'text'  => 'Data pendaftaran calon wisudawan tidak ditemukan.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
        }

        $sBio = strtoupper((string) ($pendaftaran['status_biodata'] ?? ''));
        $sBer = strtoupper((string) ($pendaftaran['status_berkas'] ?? ''));
        if ($sBio !== 'DISETUJUI' || $sBer !== 'DISETUJUI') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Syarat Belum Terpenuhi',
                'text'  => 'Mahasiswa harus memiliki biodata dan berkas yang telah disetujui terlebih dahulu.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
        }

        // B-36: Validasi tanggal wisuda wajib diisi saat menetapkan calon wisudawan menjadi wisudawan
        $tglWisudaCheck = GraduateInputValidator::validateDate(
            (string) $this->request->getPost('tanggal_wisuda'),
            true,
            'Tanggal Wisuda'
        );
        if (! $tglWisudaCheck['valid']) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tanggal Wisuda Tidak Valid',
                'text'  => (string) $tglWisudaCheck['error'],
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
        }
        $tanggalWisuda = (string) $tglWisudaCheck['value'];

        try {
            $updatePayload = [
                'status_wisudawan'       => 'DISETUJUI',
                'tgl_approval_wisudawan' => date('Y-m-d H:i:s'),
                'tanggal_wisuda'         => $tanggalWisuda,
                'catatan_wisudawan'      => trim((string) $this->request->getPost('catatan')) ?: null,
            ];
            $this->pendaftaranModel->update($id, $updatePayload);

            // Sinkronisasi hak akses role alumni jika akun mahasiswa ada
            $npm     = (string) ($pendaftaran['npm'] ?? '');
            $sasaran = $this->aksesAlumniMahasiswa($npm);
            if ($sasaran !== null) {
                $db       = \Config\Database::connect();
                $hasAkses = $db->table('akses')
                    ->where('id_akun', $sasaran['id_akun'])
                    ->where('id_role', $sasaran['id_role'])
                    ->countAllResults();
                if ($hasAkses === 0) {
                    $db->table('akses')->insert($sasaran);
                }
            }

            $actor = (string) ($userData['username'] ?? $userData['email'] ?? 'tendik');
            SecurityAuditLogger::logRoleChange(
                $npm !== '' ? $npm : ('pendaftaran#' . $id),
                'calon_wisudawan',
                'alumni',
                $actor,
                'success',
                $this->request,
                ['akun_id' => $userData['akun_id'] ?? null]
            );

            $tglWisudaLabel = date('d/m/Y', strtotime($tanggalWisuda));
            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Approval Wisudawan Berhasil',
                'text'  => 'Mahasiswa ' . ($pendaftaran['nama'] ?? '') . ' (' . $npm . ') resmi ditetapkan menjadi Mahasiswa Wisudawan dengan tanggal wisuda ' . $tglWisudaLabel . '.',
            ]);
        } catch (\Throwable $e) {
            $eventId = SecurityExceptions::report($e, 'graduate.approveWisudawan', $this->request);
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Approval',
                'text'  => SecurityExceptions::publicErrorMessage($eventId, 'Terjadi kesalahan sistem saat menyetujui wisudawan.'),
            ]);
        }

        return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
    }

    /**
     * Membatalkan penetapan Mahasiswa Wisudawan kembali menjadi Calon Wisudawan
     */
    public function batalWisudawan(int $id)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'prodi', 'kaprodi'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $pendaftaran = $this->pendaftaranDalamProdi($userData)->find($id);
        if (! $pendaftaran) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Data Tidak Ditemukan',
                'text'  => 'Data pendaftaran calon wisudawan tidak ditemukan.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
        }

        try {
            $this->pendaftaranModel->update($id, [
                'status_wisudawan'       => 'MENUNGGU',
                'tgl_approval_wisudawan' => null,
                'tanggal_wisuda'         => null,
            ]);
            $this->cabutRoleAlumni((string) ($pendaftaran['npm'] ?? ''));

            $actor = (string) ($userData['username'] ?? $userData['email'] ?? 'tendik');
            $npm   = (string) ($pendaftaran['npm'] ?? ('pendaftaran#' . $id));
            SecurityAuditLogger::logRoleChange(
                $npm,
                'alumni',
                'calon_wisudawan',
                $actor,
                'success',
                $this->request,
                ['akun_id' => $userData['akun_id'] ?? null]
            );

            session()->setFlashdata('message', [
                'icon'  => 'info',
                'title' => 'Status Dibatalkan',
                'text'  => 'Status wisudawan mahasiswa ' . ($pendaftaran['nama'] ?? '') . ' berhasil dikembalikan menjadi Calon Wisudawan.',
            ]);
        } catch (\Throwable $e) {
            $eventId = SecurityExceptions::report($e, 'graduate.batalWisudawan', $this->request);
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Membatalkan',
                'text'  => SecurityExceptions::publicErrorMessage($eventId, 'Terjadi kesalahan sistem saat membatalkan status wisudawan.'),
            ]);
        }

        return redirect()->to($this->resolveWisudawanRedirect('graduate/calon_wisudawan'));
    }

    /**
     * Pasangan id_akun & id_role alumni untuk akun mahasiswa ber-NPM ini (dicari lewat email
     * di tabel mahasiswa, lalu username = NPM). Null bila tabel, role, atau akun tidak ada.
     *
     * @return array{id_akun: int, id_role: int}|null
     */
    private function aksesAlumniMahasiswa(string $npm): ?array
    {
        $db = \Config\Database::connect();
        if ($npm === '' || ! $db->tableExists('role') || ! $db->tableExists('akses') || ! $db->tableExists('akun')) {
            return null;
        }

        $role = $db->table('role')->where('nama', 'alumni')->get()->getRowArray();
        if (! $role) {
            return null;
        }

        $akun = null;
        $mhs  = $db->tableExists('mahasiswa') ? $db->table('mahasiswa')->where('npm', $npm)->get()->getRowArray() : null;
        if ($mhs && ! empty($mhs['email'])) {
            $akun = $db->table('akun')->where('email', $mhs['email'])->get()->getRowArray();
        }
        if (! $akun) {
            $akun = $db->table('akun')->where('username', $npm)->get()->getRowArray();
        }

        return $akun ? ['id_akun' => (int) $akun['id'], 'id_role' => (int) $role['id']] : null;
    }

    /**
     * BUG-01: mencabut role alumni yang ditambahkan saat penetapan wisudawan, kecuali NPM ini
     * masih memiliki pendaftaran lain yang berstatus wisudawan DISETUJUI.
     */
    private function cabutRoleAlumni(string $npm): void
    {
        if ($npm === '') {
            return;
        }

        $masihWisudawan = (new PendaftaranWisudaModel())
            ->where('npm', $npm)
            ->where('status_wisudawan', 'DISETUJUI')
            ->countAllResults();
        if ($masihWisudawan > 0) {
            return;
        }

        $sasaran = $this->aksesAlumniMahasiswa($npm);
        if ($sasaran !== null) {
            \Config\Database::connect()->table('akses')->where($sasaran)->delete();
        }
    }

    /**
     * B-37: Aksi massal (batch action) untuk banyak Mahasiswa Wisudawan sekaligus.
     * Mendukung:
     * - kirim_tracer_lanjutan: mengirim notifikasi email Tracer Study Lanjutan ke seluruh wisudawan terpilih
     * - batal_wisudawan: membatalkan status wisudawan secara massal kembali menjadi Calon Wisudawan
     */
    public function bulkActionWisudawan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'prodi', 'kaprodi'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak', $roles);
        }

        $rawIds = $this->request->getPost('ids');
        $ids    = [];
        if (is_array($rawIds)) {
            foreach ($rawIds as $rawId) {
                $intId = (int) $rawId;
                if ($intId > 0 && ! in_array($intId, $ids, true)) {
                    $ids[] = $intId;
                }
            }
        }

        if ($ids === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Belum Ada Wisudawan Dipilih',
                'text'  => 'Silakan pilih minimal satu wisudawan terlebih dahulu untuk menjalankan aksi massal.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
        }

        $action = strtolower(trim((string) $this->request->getPost('bulk_action')));
        if (! in_array($action, ['kirim_tracer_lanjutan', 'batal_wisudawan'], true)) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Aksi Tidak Valid',
                'text'  => 'Jenis aksi massal tidak dikenali.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
        }

        $rows = $this->pendaftaranDalamProdi($userData)
            ->whereIn('id', $ids)
            ->where('status_wisudawan', 'DISETUJUI')
            ->findAll();

        if (empty($rows)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Data Tidak Ditemukan',
                'text'  => 'Tidak ada data Mahasiswa Wisudawan yang valid dari pilihan Anda.',
            ]);
            return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
        }

        if ($action === 'kirim_tracer_lanjutan') {
            $pesanTambahan = trim((string) $this->request->getPost('pesan_tambahan'));
            $modeKirim     = strtolower(trim((string) ($this->request->getPost('mode_kirim') ?? 'sekarang')));
            $rawTanggal    = trim((string) ($this->request->getPost('tanggal_kirim') ?? ''));
            $today         = date('Y-m-d');

            $db             = \Config\Database::connect();
            $hasJadwalCols  = $db->fieldExists('jadwal_tracer_lanjutan', 'pendaftaran_wisuda')
                && $db->fieldExists('notif_tracer_lanjutan_dikirim_pada', 'pendaftaran_wisuda');

            // B-40: Jika Staf/Prodi memilih jadwal tanggal kustom
            if ($modeKirim === 'jadwalkan' || ($rawTanggal !== '' && $rawTanggal > $today)) {
                $tglCheck = GraduateInputValidator::validateDate($rawTanggal, true, 'Tanggal Kirim');
                if (! $tglCheck['valid']) {
                    session()->setFlashdata('message', [
                        'icon'  => 'warning',
                        'title' => 'Tanggal Jadwal Tidak Valid',
                        'text'  => (string) $tglCheck['error'],
                    ]);
                    return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
                }

                $tanggalJadwal = (string) $tglCheck['value'];

                // BUG-17: tanggal jadwal yang sudah lewat ditolak, bukan dikirim langsung.
                // Hari ini tetap diterima (sama dengan batas min di form) dan dikirim saat itu juga.
                if ($tanggalJadwal < $today) {
                    session()->setFlashdata('message', [
                        'icon'  => 'warning',
                        'title' => 'Tanggal Jadwal Tidak Valid',
                        'text'  => 'Tanggal jadwal pengiriman tidak boleh sebelum hari ini (' . date('d/m/Y', strtotime($today)) . ').',
                    ]);
                    return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
                }

                if ($tanggalJadwal > $today) {
                    $dijadwalkan = 0;
                    foreach ($rows as $row) {
                        if ($hasJadwalCols) {
                            $this->pendaftaranModel->update((int) $row['id'], [
                                'jadwal_tracer_lanjutan'             => $tanggalJadwal,
                                'pesan_tracer_lanjutan'              => $pesanTambahan ?: null,
                                'notif_tracer_lanjutan_dikirim_pada' => null,
                            ]);
                        }
                        $dijadwalkan++;
                    }

                    $tglFmt = date('d/m/Y', strtotime($tanggalJadwal));
                    session()->setFlashdata('message', [
                        'icon'  => 'success',
                        'title' => 'Jadwal Pengiriman Tersimpan',
                        'text'  => "Notifikasi Tracer Study Lanjutan untuk {$dijadwalkan} wisudawan berhasil dijadwalkan pada tanggal {$tglFmt} (menggantikan jadwal otomatis 2 tahun).",
                    ]);

                    return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
                }
            }

            // Kirim langsung hari ini (mode sekarang atau tanggal kustom = hari ini)
            $tautanForm = (new \App\Models\PengaturanGraduateModel())->getTautanTracerLanjutan();
            $berhasil   = 0;
            $gagal      = 0;
            $tanpaEmail = 0;

            foreach ($rows as $row) {
                $kirim = \App\Libraries\TracerLanjutanNotifier::kirimEmailKeWisudawan(
                    $row,
                    $tautanForm,
                    $pesanTambahan,
                    'manual'
                );

                if ($kirim['status']) {
                    $berhasil++;
                    if ($hasJadwalCols) {
                        $this->pendaftaranModel->update((int) $row['id'], [
                            'jadwal_tracer_lanjutan'             => $today,
                            'pesan_tracer_lanjutan'              => $pesanTambahan ?: null,
                            'notif_tracer_lanjutan_dikirim_pada' => date('Y-m-d H:i:s'),
                        ]);
                    }
                } elseif ($kirim['reason'] === 'tanpa_email') {
                    $tanpaEmail++;
                } else {
                    $gagal++;
                }
            }

            $ringkasan = "Notifikasi Tracer Study Lanjutan berhasil dikirim ke {$berhasil} wisudawan.";
            if ($gagal > 0) {
                $ringkasan .= " {$gagal} gagal terkirim (kendala SMTP).";
            }
            if ($tanpaEmail > 0) {
                $ringkasan .= " {$tanpaEmail} dilewati karena belum memiliki alamat email valid.";
            }

            session()->setFlashdata('message', [
                'icon'  => $berhasil > 0 ? 'success' : 'warning',
                'title' => $berhasil > 0 ? 'Notifikasi Massal Diproses' : 'Tidak Ada Email Terkirim',
                'text'  => $ringkasan,
            ]);

            return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
        }

        // Action: batal_wisudawan (massal)
        $actor = (string) ($userData['username'] ?? $userData['email'] ?? 'tendik');
        $count = 0;
        try {
            foreach ($rows as $row) {
                $rowId = (int) $row['id'];
                $this->pendaftaranModel->update($rowId, [
                    'status_wisudawan'       => 'MENUNGGU',
                    'tgl_approval_wisudawan' => null,
                    'tanggal_wisuda'         => null,
                ]);
                $this->cabutRoleAlumni((string) ($row['npm'] ?? ''));
                $npm = (string) ($row['npm'] ?? ('pendaftaran#' . $rowId));
                SecurityAuditLogger::logRoleChange(
                    $npm,
                    'alumni',
                    'calon_wisudawan',
                    $actor,
                    'success',
                    $this->request,
                    ['akun_id' => $userData['akun_id'] ?? null, 'bulk' => true]
                );
                $count++;
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Pembatalan Massal Berhasil',
                'text'  => "{$count} Mahasiswa Wisudawan berhasil dikembalikan statusnya menjadi Calon Wisudawan.",
            ]);
        } catch (\Throwable $e) {
            $eventId = SecurityExceptions::report($e, 'graduate.bulkActionWisudawan', $this->request);
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Aksi Massal',
                'text'  => SecurityExceptions::publicErrorMessage($eventId, 'Terjadi kesalahan sistem saat memproses aksi massal.'),
            ]);
        }

        return redirect()->to($this->resolveWisudawanRedirect('graduate/mahasiswa_wisudawan'));
    }

    /**
     * B-53: Kirim email notifikasi keputusan pendaftaran wisuda (DISETUJUI / DITOLAK beserta alasan)
     * ke Gmail mahasiswa (memprioritaskan Data Tambahan B-32).
     *
     * @return array{status: bool, message: string, email: string|null}
     */
    protected function kirimNotifikasiKeputusanWisuda(array $pendaftaran, string $status, string $catatan = ''): array
    {
        $status = strtoupper(trim($status));
        if (! in_array($status, ['DISETUJUI', 'DITOLAK'], true)) {
            return [
                'status'  => false,
                'message' => 'Status keputusan tidak memerlukan notifikasi email.',
                'email'   => null,
            ];
        }

        $emailTujuan = $this->resolveEmailWisudawan($pendaftaran);
        if ($emailTujuan === null) {
            return [
                'status'  => false,
                'message' => 'Email mahasiswa tidak ditemukan.',
                'email'   => null,
            ];
        }

        $nama = (string) ($pendaftaran['nama'] ?? 'Mahasiswa');
        $npm  = (string) ($pendaftaran['npm'] ?? '-');

        try {
            $pesanHtml = view('emails/notifikasi_keputusan_wisuda', [
                'nama'          => $nama,
                'npm'           => $npm,
                'prodi'         => (string) ($pendaftaran['prodi'] ?? '-'),
                'status'        => $status,
                'tgl_keputusan' => date('d F Y'),
                'catatan'       => $catatan,
            ]);

            $subject = $status === 'DISETUJUI'
                ? 'Selamat! Pendaftaran Wisuda Disetujui - ' . $nama
                : 'Pendaftaran Wisuda Ditolak (Perlu Perbaikan) - ' . $nama;

            $email         = \Config\Services::email();
            $email->clear(true);
            $emailConfig   = config('Email');
            $pengirimEmail = ! empty($emailConfig->fromEmail)
                ? $emailConfig->fromEmail
                : (! empty($emailConfig->SMTPUser) ? $emailConfig->SMTPUser : 'no-reply@yarsi.ac.id');

            $email->setFrom($pengirimEmail, 'Layanan Wisuda The Graduate');
            $email->setTo($emailTujuan);
            $email->setSubject($subject);
            $email->setMessage($pesanHtml);

            if (! $email->send()) {
                log_message('error', '[KeputusanWisuda] Gagal kirim email (' . $status . ') ke ' . $emailTujuan);
                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Email keputusan pendaftaran wisuda berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', '[KeputusanWisuda] Exception kirim email ke ' . $emailTujuan . ': ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengirim email notifikasi keputusan pendaftaran wisuda.',
                'email'   => $emailTujuan,
            ];
        }
    }

    /**
     * Cari alamat email terbaru wisudawan (prioritas: Data Tambahan B-32 -> Pengajuan SKL -> Biodata -> Mahasiswa -> Akun).
     */
    private function resolveEmailWisudawan(array $pendaftaran): ?string
    {
        $npm = trim((string) ($pendaftaran['npm'] ?? ''));
        $db  = \Config\Database::connect();

        if ($npm !== '') {
            try {
                if ($db->tableExists('data_tambahan_mahasiswa')) {
                    $dt    = $db->table('data_tambahan_mahasiswa')->where('npm', $npm)->get()->getRowArray();
                    $email = trim((string) ($dt['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if ($db->tableExists('pengajuan_skl') && $db->fieldExists('email', 'pengajuan_skl')) {
                    $skl   = $db->table('pengajuan_skl')->where('npm', $npm)->orderBy('id', 'DESC')->get()->getRowArray();
                    $email = trim((string) ($skl['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $emailBio = trim((string) ($pendaftaran['email'] ?? ''));
        if ($emailBio !== '' && filter_var($emailBio, FILTER_VALIDATE_EMAIL)) {
            return $emailBio;
        }

        if ($npm !== '') {
            try {
                if ($db->tableExists('mahasiswa')) {
                    $mhs   = $db->table('mahasiswa')->where('npm', $npm)->get()->getRowArray();
                    $email = trim((string) ($mhs['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if ($db->tableExists('akun')) {
                    $akun  = $db->table('akun')->where('username', $npm)->get()->getRowArray();
                    $email = trim((string) ($akun['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    private function isPasFotoDalamProdi(array $userData, string $fileName): bool
    {
        $rows = $this->pendaftaranDalamProdi($userData)
            ->select('pas_foto')
            ->like('pas_foto', $fileName, 'before')
            ->findAll();

        // pas_foto bisa berisi path lengkap, jadi nama berkasnya dicocokkan persis di sini.
        return in_array($fileName, array_map('basename', array_column($rows, 'pas_foto')), true);
    }

    /** Model pendaftaran yang, untuk Prodi/Kaprodi, hanya memuat mahasiswa program studinya sendiri. */
    private function pendaftaranDalamProdi(array $userData): PendaftaranWisudaModel
    {
        $syarat = RekapKelulusan::syaratProdi($userData);
        if ($syarat !== null) {
            $this->pendaftaranModel->where($syarat, null, false);
        }

        return $this->pendaftaranModel;
    }

    /**
     * Tentukan URL redirect aman untuk aksi approve/batal wisudawan agar tidak pernah
     * mengarah ke URL aset gambar (berkas/view) yang menimpa _ci_previous_url di session.
     */
    private function resolveWisudawanRedirect(string $defaultRoute): string
    {
        $allowedPrefixes = [
            base_url('graduate/calon_wisudawan'),
            base_url('graduate/mahasiswa_wisudawan'),
        ];

        $referer = trim((string) $this->request->getServer('HTTP_REFERER'));
        foreach ($allowedPrefixes as $prefix) {
            if ($referer !== '' && str_starts_with($referer, $prefix)) {
                return $referer;
            }
        }

        return base_url($defaultRoute);
    }
}
