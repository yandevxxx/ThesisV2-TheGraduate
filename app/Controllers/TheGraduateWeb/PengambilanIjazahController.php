<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\TracerStudyGate;
use App\Models\PendaftaranWisudaModel;
use App\Models\PengambilanIjazahModel;

/**
 * B-42 - Form Pengambilan Ijazah untuk mahasiswa yang sudah berstatus Wisudawan (B-36).
 */
class PengambilanIjazahController extends BaseController
{
    private const ALLOWED_JENIS_PENERIMA = ['DIRI_SENDIRI', 'PERWAKILAN'];

    /**
     * Halaman Form Pengambilan Ijazah (hanya untuk mahasiswa yang sudah berstatus wisudawan).
     */
    public function index()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas', 'prodi', 'kaprodi'])
            && ! AccessControl::hasAnyRole($roles, ['mahasiswa', 'alumni'])) {
            return redirect()->to(base_url('graduate/mahasiswa_wisudawan'));
        }

        if (! AccessControl::hasAnyRole($roles, ['mahasiswa', 'alumni'])) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya mahasiswa wisudawan yang dapat mengakses form pengambilan ijazah.', $roles);
        }

        session()->set('active_side', 'graduate');

        // Untuk role mahasiswa (belum alumni), pastikan prasyarat SK Yudisium & Tracer Study Awal terpenuhi
        if (! in_array('alumni', $roles, true)) {
            $blocked = TracerStudyGate::guardMahasiswaView(
                $userData,
                $roles,
                'Formulir Pengambilan Ijazah',
                'Formulir Pengambilan Ijazah'
            );
            if ($blocked !== null) {
                return $blocked;
            }
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        $pendaftaran = $npm !== '' ? (new PendaftaranWisudaModel())->getByNpm($npm) : null;

        // AC 1 B-42: Form hanya dapat dibuka oleh mahasiswa yang sudah berstatus wisudawan (B-36)
        $statusWisudawan = strtoupper((string) ($pendaftaran['status_wisudawan'] ?? ''));
        if ($pendaftaran === null || $statusWisudawan !== 'DISETUJUI') {
            return view('The-Graduate-Web/mahasiswa/belum_wisudawan', [
                'title'           => 'Pengambilan Ijazah Belum Dibuka',
                'user'            => $userData,
                'role'            => $roles,
                'pendaftaran'     => $pendaftaran,
                'statusWisudawan' => $statusWisudawan,
            ]);
        }

        $pengajuan = (new PengambilanIjazahModel())->getByNpm($npm);

        return view('The-Graduate-Web/mahasiswa/pengambilan_ijazah', [
            'title'       => 'Form Pengambilan Ijazah',
            'user'        => $userData,
            'role'        => $roles,
            'pendaftaran' => $pendaftaran,
            'pengajuan'   => $pengajuan,
        ]);
    }

    /**
     * Simpan pengajuan Form Pengambilan Ijazah -> status menjadi "MENUNGGU" (Menunggu Verifikasi Staf).
     */
    public function submit()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['mahasiswa', 'alumni'])) {
            return AccessControl::forbiddenResponse($this->request, 'Akses ditolak.', $roles);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($npm === '') {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Identitas Tidak Ditemukan',
                'text'  => 'NPM akun Anda tidak ditemukan pada sesi.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah'));
        }

        $pendaftaran = (new PendaftaranWisudaModel())->getByNpm($npm);
        $statusWisudawan = strtoupper((string) ($pendaftaran['status_wisudawan'] ?? ''));
        if ($pendaftaran === null || $statusWisudawan !== 'DISETUJUI') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Belum Berstatus Wisudawan',
                'text'  => 'Form pengambilan ijazah hanya dapat diisi oleh mahasiswa yang sudah ditetapkan sebagai Wisudawan.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah'));
        }

        $model    = new PengambilanIjazahModel();
        $existing = $model->getByNpm($npm);
        if ($existing !== null && in_array(strtoupper((string) ($existing['status'] ?? '')), ['MENUNGGU', 'DISETUJUI'], true)) {
            session()->setFlashdata('message', [
                'icon'  => 'info',
                'title' => 'Form Sudah Dikirim',
                'text'  => 'Form pengambilan ijazah Anda sudah dikirim dan tidak dapat diubah saat berstatus Menunggu Verifikasi atau Disetujui.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah'));
        }

        $jenisBerkas = 'HARDCOVER_SKL';

        // Validasi tanggal pengambilan (wajib)
        $tglCheck = GraduateInputValidator::validateDate(
            (string) $this->request->getPost('tanggal_pengambilan'),
            true,
            'Tanggal Pengambilan'
        );
        if (! $tglCheck['valid']) {
            return $this->rejectInput('Tanggal Pengambilan Tidak Valid', (string) $tglCheck['error']);
        }
        $tanggalPengambilan = (string) $tglCheck['value'];

        // Validasi jenis penerima (DIRI_SENDIRI | PERWAKILAN) & nama penerima (wajib)
        $jenisPenerima = strtoupper(trim((string) ($this->request->getPost('jenis_penerima') ?? '')));
        if (! in_array($jenisPenerima, self::ALLOWED_JENIS_PENERIMA, true)) {
            return $this->rejectInput('Jenis Penerima Wajib Dipilih', 'Silakan pilih apakah ijazah diambil oleh Diri Sendiri atau Perwakilan.');
        }

        $namaMahasiswa = trim((string) ($pendaftaran['nama'] ?? $userData['nama'] ?? ''));
        $rawNamaPenerima = $jenisPenerima === 'DIRI_SENDIRI'
            ? (trim((string) $this->request->getPost('nama_penerima')) ?: $namaMahasiswa)
            : trim((string) $this->request->getPost('nama_penerima'));

        $namaPenerimaCheck = GraduateInputValidator::validateNama($rawNamaPenerima, 150);
        if (! $namaPenerimaCheck['valid']) {
            return $this->rejectInput('Nama Penerima Wajib Diisi', 'Nama penerima ijazah wajib diisi dengan format yang valid.');
        }
        $namaPenerima = $namaPenerimaCheck['value'];

        $hubunganPenerima = null;
        if ($jenisPenerima === 'PERWAKILAN') {
            $rawHub = trim((string) $this->request->getPost('hubungan_penerima'));
            if (mb_strlen($rawHub, 'UTF-8') > 100 || preg_match('/[\x00-\x1F\x7F]/', $rawHub)) {
                return $this->rejectInput('Hubungan Penerima Tidak Valid', 'Hubungan penerima maksimal 100 karakter.');
            }
            $hubunganPenerima = $rawHub !== '' ? $rawHub : null;
        }

        // Validasi unggahan berkas Hardcover / SKL (wajib pada pengajuan baru; opsional saat perbaikan bila berkas lama sudah ada)
        $file          = $this->request->getFile('file_berkas');
        $hasNewFile    = ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE);
        $savedFileName = $existing['file_berkas'] ?? '';

        if (! $hasNewFile && $savedFileName === '') {
            return $this->rejectInput('Berkas Wajib Diunggah', 'Harap unggah berkas bukti Hardcover / SKL (PDF, JPG, atau PNG maks. 5 MB) sebelum mengirim form.');
        }

        if ($hasNewFile) {
            $fileCheck = GraduateInputValidator::validateUploadedFile($file, ['pdf', 'jpg', 'jpeg', 'png'], 5120, 'Berkas Hardcover / SKL');
            if (! $fileCheck['valid']) {
                return $this->rejectInput('Berkas Ditolak', (string) $fileCheck['error']);
            }

            $targetDir = GraduateInputValidator::graduateUploadDir('ijazah');
            if (! is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }

            $newFileName = 'ijazah_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $npm) . '_' . time() . '.' . $fileCheck['ext'];
            try {
                if ($savedFileName !== '') {
                    GraduateInputValidator::deleteGraduateUploadFiles('ijazah', $savedFileName);
                }
                $file->move($targetDir, $newFileName);
                $savedFileName = $newFileName;
            } catch (\Throwable $e) {
                log_message('error', '[PengambilanIjazah] Gagal simpan file: ' . $e->getMessage());
                return $this->rejectInput('Gagal Mengunggah Berkas', 'Terjadi kesalahan saat menyimpan berkas. Silakan coba lagi.');
            }
        }

        $payload = [
            'pendaftaran_id'      => (int) $pendaftaran['id'],
            'npm'                 => $npm,
            'nama'                => $namaMahasiswa ?: 'Mahasiswa',
            'prodi'               => (string) ($pendaftaran['prodi'] ?? ''),
            'kode_semester'       => (string) ($pendaftaran['kode_semester'] ?? ''),
            'jenis_berkas'        => $jenisBerkas,
            'file_berkas'         => $savedFileName,
            'tanggal_pengambilan' => $tanggalPengambilan,
            'jenis_penerima'      => $jenisPenerima,
            'nama_penerima'       => $namaPenerima,
            'hubungan_penerima'   => $hubunganPenerima,
            'status'              => 'MENUNGGU',
            'catatan_staf'        => null,
        ];

        try {
            if ($existing !== null) {
                $model->update((int) $existing['id'], $payload);
            } else {
                $model->insert($payload);
            }

            session()->setFlashdata('message', [
                'icon'  => 'success',
                'title' => 'Form Pengambilan Ijazah Terkirim',
                'text'  => 'Pengajuan pengambilan ijazah Anda berhasil dicatat dan kini berstatus Menunggu Verifikasi Staf.',
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[PengambilanIjazah] Gagal simpan DB: ' . $e->getMessage());
            return $this->rejectInput('Gagal Menyimpan', 'Terjadi kesalahan sistem saat menyimpan form pengambilan ijazah.');
        }

        return redirect()->to(base_url('graduate/pengambilan_ijazah'));
    }

    /**
     * Pratinjau aman berkas Hardcover / SKL pengambilan ijazah.
     */
    public function previewBerkas($fileName = null)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'));
        }

        $fileName = basename((string) $fileName);
        $filePath = GraduateInputValidator::resolveGraduateUploadPath('ijazah', $fileName);
        if ($filePath === null) {
            return $this->response->setStatusCode(404)->setBody('Berkas tidak ditemukan.');
        }

        $roles   = PortalRouter::normalizeRoles($userData);
        $isStaff = AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas', 'prodi', 'kaprodi']);

        if (! $isStaff) {
            $npm = TracerStudyGate::resolveNpm($userData);
            $row = (new PengambilanIjazahModel())->where('file_berkas', $fileName)->first();
            if ($row === null || (string) ($row['npm'] ?? '') !== $npm) {
                return AccessControl::forbiddenResponse($this->request, 'Anda tidak memiliki hak untuk mengakses berkas ini.', $roles);
            }
        }

        $mime = mime_content_type($filePath) ?: 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"')
            ->setBody((string) file_get_contents($filePath));
    }

    private function rejectInput(string $title, string $text)
    {
        session()->setFlashdata('message', [
            'icon'  => 'warning',
            'title' => $title,
            'text'  => $text,
        ]);

        return redirect()->to(base_url('graduate/pengambilan_ijazah'))->withInput();
    }
}
