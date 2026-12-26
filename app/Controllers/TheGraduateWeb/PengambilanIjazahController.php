<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\TracerStudyGate;
use App\Models\DataTambahanMahasiswaModel;
use App\Models\PendaftaranWisudaModel;
use App\Models\PengajuanSklModel;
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
        if (AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas'])
            && ! AccessControl::hasAnyRole($roles, ['mahasiswa', 'alumni'])) {
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }
        if (AccessControl::hasAnyRole($roles, ['prodi', 'kaprodi'])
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

        // B-32: data tambahan kontak (HP, Gmail, LinkedIn) juga dapat diperbarui dari halaman ini.
        $dataTambahan = null;
        $pengajuanSkl = null;
        try {
            $dataTambahan = (new DataTambahanMahasiswaModel())->getByNpm($npm);
            $pengajuanSkl = (new PengajuanSklModel())->getByNpm($npm);
        } catch (\Throwable $e) {
            log_message('error', '[PengambilanIjazah] Gagal memuat data tambahan NPM ' . $npm . ': ' . $e->getMessage());
        }

        return view('The-Graduate-Web/mahasiswa/pengambilan_ijazah', [
            'title'               => 'Form Pengambilan Ijazah',
            'user'                => $userData,
            'role'                => $roles,
            'pendaftaran'         => $pendaftaran,
            'pengajuan'           => $pengajuan,
            'dataTambahan'        => $dataTambahan,
            'prefillDataTambahan' => DataTambahanController::prefill($dataTambahan, $pengajuanSkl, $pendaftaran, $userData),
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

        $jenisBerkas = 'SKL';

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

        // BUG-23: tanggal pengambilan yang sudah lewat ditolak (hari ini tetap diterima).
        $hariIni = date('Y-m-d');
        if ($tanggalPengambilan < $hariIni) {
            return $this->rejectInput(
                'Tanggal Pengambilan Tidak Valid',
                'Tanggal pengambilan tidak boleh sebelum hari ini (' . date('d/m/Y', strtotime($hariIni)) . ').'
            );
        }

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

        // Validasi unggahan berkas SKL (wajib pada pengajuan baru; opsional saat perbaikan bila berkas lama sudah ada)
        $file          = $this->request->getFile('file_berkas');
        $hasNewFile    = ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE);
        $savedFileName = $existing['file_berkas'] ?? '';

        if (! $hasNewFile && $savedFileName === '') {
            return $this->rejectInput('Berkas Wajib Diunggah', 'Harap unggah berkas SKL (PDF, JPG, atau PNG maks. 5 MB) sebelum mengirim form.');
        }

        if ($hasNewFile) {
            $fileCheck = GraduateInputValidator::validateUploadedFile($file, ['pdf', 'jpg', 'jpeg', 'png'], 5120, 'Berkas SKL');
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
            'diverifikasi_oleh'   => null,
            'diverifikasi_pada'   => null,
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
     * B-46a - Halaman Staf melihat daftar & detail form pengambilan ijazah yang masuk untuk diverifikasi.
     */
    public function indexVerifikasi()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['admin', 'tendik', 'staf', 'fakultas'])) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengakses halaman verifikasi pengambilan ijazah.', $roles);
        }

        session()->set('active_side', 'graduate');

        $filterStatus = strtoupper(trim((string) ($this->request->getGet('status') ?? 'ALL')));
        if (! in_array($filterStatus, ['ALL', 'MENUNGGU', 'DISETUJUI', 'DITOLAK'], true)) {
            $filterStatus = 'ALL';
        }
        $kataCari = trim((string) ($this->request->getGet('cari') ?? ''));

        $db = \Config\Database::connect();
        $rows = [];
        if ($db->tableExists('pengambilan_ijazah')) {
            $rows = (new PengambilanIjazahModel())->orderBy('id', 'DESC')->findAll();
        }

        // Lengkapi info tanggal_wisuda dari pendaftaran_wisuda jika tersedia
        $wisudaMap = [];
        if ($rows !== [] && $db->tableExists('pendaftaran_wisuda')) {
            $npms = array_values(array_unique(array_filter(array_column($rows, 'npm'))));
            if ($npms !== []) {
                $pendaftaranRows = $db->table('pendaftaran_wisuda')
                    ->select('npm, tanggal_wisuda, tgl_approval_wisudawan')
                    ->whereIn('npm', $npms)
                    ->get()
                    ->getResultArray();
                foreach ($pendaftaranRows as $p) {
                    $wisudaMap[(string) ($p['npm'] ?? '')] = $p;
                }
            }
        }

        $stats = [
            'total'     => count($rows),
            'menunggu'  => 0,
            'disetujui' => 0,
            'ditolak'   => 0,
        ];

        foreach ($rows as &$row) {
            $st = strtoupper((string) ($row['status'] ?? 'MENUNGGU'));
            if ($st === 'MENUNGGU') {
                $stats['menunggu']++;
            } elseif ($st === 'DISETUJUI') {
                $stats['disetujui']++;
            } elseif ($st === 'DITOLAK') {
                $stats['ditolak']++;
            }

            $pInfo = $wisudaMap[(string) ($row['npm'] ?? '')] ?? [];
            $row['tanggal_wisuda'] = ! empty($pInfo['tanggal_wisuda'])
                ? (string) $pInfo['tanggal_wisuda']
                : (string) ($pInfo['tgl_approval_wisudawan'] ?? '');
            $row['email'] = (string) ($pInfo['email'] ?? '');
        }
        unset($row);

        // Urutkan prioritas: MENUNGGU di atas, lalu DITOLAK, lalu DISETUJUI (terbaru lebih dulu)
        $priority = ['MENUNGGU' => 0, 'DITOLAK' => 1, 'DISETUJUI' => 2];
        usort($rows, static function (array $a, array $b) use ($priority): int {
            $pa = $priority[strtoupper((string) ($a['status'] ?? ''))] ?? 9;
            $pb = $priority[strtoupper((string) ($b['status'] ?? ''))] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
        });

        $filteredRows = array_values(array_filter($rows, static function (array $r) use ($filterStatus, $kataCari): bool {
            if ($filterStatus !== 'ALL' && strtoupper((string) ($r['status'] ?? '')) !== $filterStatus) {
                return false;
            }
            if ($kataCari !== '') {
                $needle = mb_strtolower($kataCari, 'UTF-8');
                $haystack = mb_strtolower(
                    implode(' ', [
                        (string) ($r['npm'] ?? ''),
                        (string) ($r['nama'] ?? ''),
                        (string) ($r['prodi'] ?? ''),
                        (string) ($r['nama_penerima'] ?? ''),
                    ]),
                    'UTF-8'
                );
                if (mb_strpos($haystack, $needle, 0, 'UTF-8') === false) {
                    return false;
                }
            }
            return true;
        }));

        $canVerify = AccessControl::hasAnyRole($roles, ['admin', 'tendik', 'staf']);

        return view('The-Graduate-Web/admin_tendik/pengambilan_ijazah_verifikasi', [
            'title'         => 'Verifikasi Pengambilan Ijazah',
            'user'          => $userData,
            'role'          => $roles,
            'pengajuanList' => $filteredRows,
            'stats'         => $stats,
            'filterStatus'  => $filterStatus,
            'kataCari'      => $kataCari,
            'canVerify'     => $canVerify,
        ]);
    }

    /**
     * B-46a - Staf menyetujui atau menolak form pengambilan ijazah (alasan penolakan wajib jika ditolak).
     */
    public function verifikasi()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['admin', 'tendik', 'staf'])) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat memverifikasi form pengambilan ijazah.', $roles);
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        $rawAksi = strtoupper(trim((string) ($this->request->getPost('aksi') ?? $this->request->getPost('status') ?? '')));
        $catatan = trim((string) ($this->request->getPost('catatan_staf') ?? $this->request->getPost('alasan_penolakan') ?? ''));

        if ($id <= 0) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Data Tidak Valid',
                'text'  => 'ID pengajuan pengambilan ijazah tidak valid.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        $statusBaru = null;
        if (in_array($rawAksi, ['DISETUJUI', 'SETUJUI', 'APPROVE', 'ACC'], true)) {
            $statusBaru = 'DISETUJUI';
        } elseif (in_array($rawAksi, ['DITOLAK', 'TOLAK', 'REJECT'], true)) {
            $statusBaru = 'DITOLAK';
        }

        if ($statusBaru === null) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Aksi Tidak Valid',
                'text'  => 'Pilih keputusan verifikasi yang valid (Setujui atau Tolak).',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        // AC 3 B-46a: Jika ditolak, Staf wajib mengisi alasan penolakan
        if ($statusBaru === 'DITOLAK' && $catatan === '') {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Alasan Penolakan Wajib Diisi',
                'text'  => 'Harap isi alasan penolakan sebelum menolak form pengambilan ijazah mahasiswa.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        if ($catatan !== '' && (mb_strlen($catatan, 'UTF-8') > 1000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $catatan))) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Tidak Valid',
                'text'  => 'Alasan / catatan staf maksimal 1000 karakter.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        $model = new PengambilanIjazahModel();
        $row   = $model->find($id);
        if (! is_array($row)) {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Pengajuan Tidak Ditemukan',
                'text'  => 'Data form pengambilan ijazah tidak ditemukan.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        // BUG-24: hanya form berstatus Menunggu Verifikasi yang boleh diputuskan.
        // Form Ditolak harus dikirim ulang wisudawan dulu; keputusan Disetujui bersifat final.
        $statusSaatIni = strtoupper(trim((string) ($row['status'] ?? '')));
        if ($statusSaatIni !== 'MENUNGGU') {
            $labelStatus = $statusSaatIni === 'DISETUJUI' ? 'disetujui' : ($statusSaatIni === 'DITOLAK' ? 'ditolak' : 'tidak menunggu verifikasi');
            session()->setFlashdata('message', [
                'icon'  => 'info',
                'title' => 'Form Sudah Diverifikasi',
                'text'  => 'Form pengambilan ijazah ini sudah ' . $labelStatus . '. Verifikasi hanya dapat dilakukan pada form yang berstatus Menunggu Verifikasi.',
            ]);
            return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
        }

        $verifikator = trim((string) ($userData['nama'] ?? $userData['username'] ?? $userData['id'] ?? 'Staf'));

        try {
            $model->update($id, [
                'status'            => $statusBaru,
                'catatan_staf'      => $catatan !== '' ? $catatan : null,
                'diverifikasi_oleh' => $verifikator,
                'diverifikasi_pada' => date('Y-m-d H:i:s'),
            ]);

            $emailResult = $this->kirimNotifikasiKeputusanIjazah($row, $statusBaru, $catatan);

            $namaMhs = (string) ($row['nama'] ?? $row['npm'] ?? 'Mahasiswa');
            if ($statusBaru === 'DISETUJUI') {
                $pesanTeks = "Form pengambilan ijazah milik {$namaMhs} telah disetujui.";
                if (! empty($emailResult['status'])) {
                    $pesanTeks .= ' Notifikasi keputusan telah dikirimkan ke email ' . $emailResult['email'] . '.';
                } elseif (! empty($emailResult['email'])) {
                    $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' gagal dikirim.)';
                } else {
                    $pesanTeks .= ' (Catatan: Email mahasiswa tidak ditemukan, sehingga notifikasi tidak dikirim.)';
                }

                session()->setFlashdata('message', [
                    'icon'  => 'success',
                    'title' => 'Form Pengambilan Ijazah Disetujui',
                    'text'  => $pesanTeks,
                ]);
            } else {
                $pesanTeks = "Form pengambilan ijazah milik {$namaMhs} telah ditolak dengan alasan yang dicatat.";
                if (! empty($emailResult['status'])) {
                    $pesanTeks .= ' Notifikasi keputusan telah dikirimkan ke email ' . $emailResult['email'] . '.';
                } elseif (! empty($emailResult['email'])) {
                    $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' gagal dikirim.)';
                } else {
                    $pesanTeks .= ' (Catatan: Email mahasiswa tidak ditemukan, sehingga notifikasi tidak dikirim.)';
                }

                session()->setFlashdata('message', [
                    'icon'  => 'info',
                    'title' => 'Form Pengambilan Ijazah Ditolak',
                    'text'  => $pesanTeks,
                ]);
            }
        } catch (\Throwable $e) {
            log_message('error', '[PengambilanIjazah::verifikasi] Gagal update: ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Menyimpan Verifikasi',
                'text'  => 'Terjadi kesalahan sistem saat menyimpan keputusan verifikasi.',
            ]);
        }

        return redirect()->to(base_url('graduate/pengambilan_ijazah_verifikasi'));
    }

    /**
     * Pratinjau aman berkas SKL pengambilan ijazah.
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

        $roles = PortalRouter::normalizeRoles($userData);
        // BUG-26: hanya peran yang memverifikasi pengambilan ijazah (Staf) yang boleh membuka berkas
        // siapa pun. Prodi/Kaprodi tidak memiliki halaman verifikasi, sehingga diperlakukan seperti
        // pengguna lain: hanya pemilik form yang boleh membuka berkasnya.
        $isStaff = AccessControl::hasAnyRole($roles, ['tendik', 'staf', 'admin', 'fakultas']);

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

    /**
     * Kirim notifikasi email keputusan verifikasi pengambilan ijazah (DISETUJUI / DITOLAK)
     * ke Gmail mahasiswa/alumni (prioritas Data Tambahan B-32).
     *
     * @return array{status: bool, message: string, email: string|null}
     */
    protected function kirimNotifikasiKeputusanIjazah(array $pengajuan, string $status, string $catatan = ''): array
    {
        $status = strtoupper(trim($status));
        if (! in_array($status, ['DISETUJUI', 'DITOLAK'], true)) {
            return [
                'status'  => false,
                'message' => 'Status keputusan tidak memerlukan notifikasi email.',
                'email'   => null,
            ];
        }

        $emailTujuan = $this->resolveEmailMahasiswa($pengajuan);
        if ($emailTujuan === null) {
            return [
                'status'  => false,
                'message' => 'Email mahasiswa tidak ditemukan.',
                'email'   => null,
            ];
        }

        $nama = (string) ($pengajuan['nama'] ?? 'Mahasiswa');
        $npm  = (string) ($pengajuan['npm'] ?? '-');

        $tglPengambilanRaw = (string) ($pengajuan['tanggal_pengambilan'] ?? '');
        $tsPengambilan     = $tglPengambilanRaw !== '' ? strtotime($tglPengambilanRaw) : false;
        $tglPengambilan    = ($tsPengambilan !== false && $tsPengambilan > 0) ? date('d/m/Y', $tsPengambilan) : '-';

        try {
            $pesanHtml = view('emails/notifikasi_keputusan_pengambilan_ijazah', [
                'nama'              => $nama,
                'npm'               => $npm,
                'prodi'             => (string) ($pengajuan['prodi'] ?? '-'),
                'tgl_pengambilan'   => $tglPengambilan,
                'jenis_penerima'    => (string) ($pengajuan['jenis_penerima'] ?? 'DIRI_SENDIRI'),
                'nama_penerima'     => (string) ($pengajuan['nama_penerima'] ?? '-'),
                'hubungan_penerima' => (string) ($pengajuan['hubungan_penerima'] ?? ''),
                'status'            => $status,
                'tgl_keputusan'     => date('d F Y'),
                'catatan'           => $catatan,
            ]);

            $subject = $status === 'DISETUJUI'
                ? 'Form Pengambilan Ijazah Disetujui - ' . $nama
                : 'Form Pengambilan Ijazah Ditolak (Perlu Perbaikan) - ' . $nama;

            $email         = \Config\Services::email();
            $email->clear(true);
            $emailConfig   = config('Email');
            $pengirimEmail = ! empty($emailConfig->fromEmail)
                ? $emailConfig->fromEmail
                : (! empty($emailConfig->SMTPUser) ? $emailConfig->SMTPUser : 'no-reply@yarsi.ac.id');

            $email->setFrom($pengirimEmail, 'Layanan Pengambilan Ijazah The Graduate');
            $email->setTo($emailTujuan);
            $email->setSubject($subject);
            $email->setMessage($pesanHtml);

            if (! $email->send()) {
                log_message('error', '[KeputusanPengambilanIjazah] Gagal kirim email (' . $status . ') ke ' . $emailTujuan);
                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Email keputusan pengambilan ijazah berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', '[KeputusanPengambilanIjazah] Exception kirim email ke ' . $emailTujuan . ': ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => 'Gagal mengirim email notifikasi keputusan pengambilan ijazah.',
                'email'   => $emailTujuan,
            ];
        }
    }

    /**
     * Cari alamat email terbaru wisudawan/alumni
     * (prioritas: Data Tambahan B-32 -> Pengajuan SKL -> Pendaftaran Wisuda -> Mahasiswa -> Akun).
     */
    protected function resolveEmailMahasiswa(array $pengajuan): ?string
    {
        $npm = trim((string) ($pengajuan['npm'] ?? ''));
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

            try {
                if ($db->tableExists('pendaftaran_wisuda') && $db->fieldExists('email', 'pendaftaran_wisuda')) {
                    $pw    = $db->table('pendaftaran_wisuda')->where('npm', $npm)->orderBy('id', 'DESC')->get()->getRowArray();
                    $email = trim((string) ($pw['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }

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
