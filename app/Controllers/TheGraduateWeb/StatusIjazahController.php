<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\PortalRouter;
use App\Libraries\RekapIjazahExcel;
use App\Models\InfoPengambilanIjazahModel;
use App\Models\PengambilanIjazahModel;
use App\Models\SemesterGraduateModel;
use App\Models\StatusIjazahModel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * B-47 - Staf mencatat status ijazah per lulusan: Belum Siap, Siap Diambil, Sudah Diambil.
 * B-58 - Rekap per periode dan status, dapat diunduh ke Excel.
 *
 * Lulusan = pendaftar wisuda yang sudah ditetapkan Wisudawan (B-36). "Sudah Diambil" hanya dapat
 * dipilih bila form pengambilan ijazah lulusan tersebut sudah disetujui Staf (B-46a).
 */
class StatusIjazahController extends BaseController
{
    /** Boleh melihat daftar status ijazah. */
    public const ROLE_LIHAT = ['admin', 'tendik', 'staf', 'fakultas'];

    /** Boleh mengubah status ijazah (Staf). */
    public const ROLE_UBAH = ['admin', 'tendik', 'staf'];

    /** B-58: filter gabungan untuk lulusan yang perlu ditindaklanjuti. */
    public const BELUM_DIAMBIL = 'BELUM_DIAMBIL';

    private const ROUTE = 'graduate/status_ijazah';

    public function index()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_LIHAT)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengakses halaman status ijazah.', $roles);
        }

        session()->set('active_side', 'graduate');

        $lulusan       = self::daftarLulusan();
        $daftarPeriode = self::daftarPeriode($lulusan);
        $filter        = $this->bacaFilter($daftarPeriode);
        $perPeriode    = self::saringPeriode($lulusan, $filter['semester']);

        $infoPengambilanMap = (new InfoPengambilanIjazahModel())->mapAll();
        $selectedPeriode    = trim((string) ($this->request->getGet('periode') ?? ''));
        if ($selectedPeriode === '' || ! isset($daftarPeriode[$selectedPeriode])) {
            $selectedPeriode = $this->resolveDefaultPeriode($daftarPeriode);
        }

        return view('The-Graduate-Web/admin_tendik/status_ijazah', [
            'title'              => 'Status Ijazah',
            'user'               => $userData,
            'role'               => $roles,
            'lulusanList'        => self::saringLulusan($perPeriode, $filter['status'], $filter['cari']),
            'stats'              => self::hitungStatus($perPeriode),
            'rekapPeriode'       => self::rekapPerPeriode($perPeriode, $daftarPeriode),
            'filterSemester'     => $filter['semester'],
            'filterStatus'       => $filter['status'],
            'kataCari'           => $filter['cari'],
            'canUbah'            => AccessControl::hasAnyRole($roles, self::ROLE_UBAH),
            'daftarPeriode'      => $daftarPeriode,
            'selectedPeriode'    => $selectedPeriode,
            'infoPengambilanMap' => $infoPengambilanMap,
        ]);
    }

    /**
     * B-58 - Unduh rekap ijazah (.xlsx) sesuai filter periode, status, dan pencarian di halaman.
     */
    public function eksporRekap()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_LIHAT)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengunduh rekap ijazah.', $roles);
        }

        $lulusan       = self::daftarLulusan();
        $daftarPeriode = self::daftarPeriode($lulusan);
        $filter        = $this->bacaFilter($daftarPeriode);
        $perPeriode    = self::saringPeriode($lulusan, $filter['semester']);
        $baris         = self::saringLulusan($perPeriode, $filter['status'], $filter['cari']);

        if ($baris === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Tidak Ada Data',
                'text'  => 'Tidak ada lulusan yang sesuai dengan filter, sehingga rekap tidak dapat diunduh.',
            ]);

            return redirect()->to(base_url(self::ROUTE) . '?' . http_build_query($filter));
        }

        $keterangan = [
            'Periode'       => $daftarPeriode[$filter['semester']]['label'] ?? 'Semua Periode',
            'Status Ijazah' => self::labelFilterStatus()[$filter['status']] ?? 'Semua Status',
        ];
        if ($filter['cari'] !== '') {
            $keterangan['Pencarian'] = $filter['cari'];
        }
        $keterangan['Diunduh'] = date('d/m/Y H:i');

        $spreadsheet = (new RekapIjazahExcel())->buat(self::rekapPerPeriode($perPeriode, $daftarPeriode), $baris, $keterangan);

        ob_start();
        try {
            (new Xlsx($spreadsheet))->save('php://output');
        } finally {
            $binary = (string) ob_get_clean();
        }

        $slug = $filter['semester'] === 'ALL' ? 'Semua_Periode' : preg_replace('/[^A-Za-z0-9_-]/', '', $filter['semester']);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="Rekap_Ijazah_' . $slug . '_' . date('Ymd_His') . '.xlsx"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    public function simpan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_UBAH)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengubah status ijazah.', $roles);
        }

        $npm    = trim((string) $this->request->getPost('npm'));
        $status = strtoupper(trim((string) $this->request->getPost('status')));

        if (! isset(StatusIjazahModel::LABEL[$status])) {
            return $this->gagal('warning', 'Status Tidak Valid', 'Pilih status ijazah: Belum Siap, Siap Diambil, atau Sudah Diambil.');
        }

        $lulusan = $npm !== '' ? (self::daftarLulusan($npm)[0] ?? null) : null;
        if ($lulusan === null) {
            return $this->gagal('warning', 'Lulusan Tidak Ditemukan', 'Status ijazah hanya dapat dicatat untuk mahasiswa yang sudah berstatus Wisudawan.');
        }

        if ($status === $lulusan['status_ijazah']) {
            return $this->gagal('info', 'Status Tidak Berubah', 'Status ijazah ' . $lulusan['nama'] . ' sudah "' . StatusIjazahModel::label($status) . '".');
        }

        // AC 4: "Sudah Diambil" hanya untuk lulusan yang form pengambilannya sudah disetujui (B-46a).
        if ($status === StatusIjazahModel::SUDAH_DIAMBIL && $lulusan['status_form'] !== 'DISETUJUI') {
            return $this->gagal(
                'warning',
                'Form Pengambilan Belum Disetujui',
                'Status "Sudah Diambil" hanya dapat dipilih setelah form pengambilan ijazah ' . $lulusan['nama'] . ' disetujui Staf.'
            );
        }

        // B-57: email "Siap Diambil" harus memuat lokasi, jadwal, dan dokumen periode lulusan, jadi wajib diisi lebih dulu.
        if ($status === StatusIjazahModel::SIAP_DIAMBIL) {
            $periode = trim($lulusan['kode_semester']);
            if ($periode === '') {
                return $this->gagal('warning', 'Periode Lulusan Belum Tercatat', 'Semester kelulusan ' . $lulusan['nama'] . ' belum tercatat, sehingga info pengambilan ijazahnya tidak dapat ditentukan.');
            }
            if ((new InfoPengambilanIjazahModel())->getByKodeSemester($periode) === null) {
                return $this->gagal(
                    'warning',
                    'Info Pengambilan Belum Diisi',
                    'Isi lokasi, jadwal, dan dokumen pengambilan untuk ' . $this->resolveLabelPeriode($periode) . ' terlebih dahulu, lalu ubah status ' . $lulusan['nama'] . ' menjadi "Siap Diambil".',
                    $periode
                );
            }
        }

        $stafId   = isset($userData['id']) && is_numeric($userData['id']) ? (int) $userData['id'] : null;
        $stafNama = trim((string) ($userData['nama'] ?? '')) ?: trim((string) ($userData['username'] ?? '')) ?: 'Staf';

        try {
            (new StatusIjazahModel())->ubahStatus($npm, $status, $stafId, mb_substr($stafNama, 0, 150, 'UTF-8'));
        } catch (\Throwable $e) {
            log_message('error', '[StatusIjazah] Gagal menyimpan status NPM ' . $npm . ': ' . $e->getMessage());

            return $this->gagal('error', 'Gagal Menyimpan', 'Terjadi kesalahan sistem saat menyimpan status ijazah. Silakan coba lagi.');
        }

        $pesanTeks = 'Status ijazah ' . $lulusan['nama'] . ' kini "' . StatusIjazahModel::label($status) . '".';

        // B-57: kirim notifikasi email otomatis ke Gmail mahasiswa saat status diubah menjadi "Siap Diambil".
        if ($status === StatusIjazahModel::SIAP_DIAMBIL) {
            $emailResult = $this->kirimNotifikasiIjazahSiapDiambil($lulusan);
            if (! empty($emailResult['status'])) {
                $pesanTeks .= ' Notifikasi email telah dikirim ke ' . $emailResult['email'] . '.';
            } elseif (! empty($emailResult['email'])) {
                $pesanTeks .= ' (Catatan: Notifikasi email ke ' . $emailResult['email'] . ' gagal dikirim.)';
            } else {
                $pesanTeks .= ' (Catatan: Email mahasiswa tidak ditemukan, sehingga notifikasi tidak dikirim.)';
            }
        }

        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Status Ijazah Dicatat',
            'text'  => $pesanTeks,
        ]);

        return redirect()->to(base_url(self::ROUTE));
    }

    /**
     * B-57 - Staf menginput / memperbarui lokasi, jadwal pengambilan, dan dokumen yang harus dibawa
     * untuk setiap periode (semester).
     */
    public function simpanInfoPengambilan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_UBAH)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengubah informasi pengambilan ijazah.', $roles);
        }

        $kodeSemester = trim((string) $this->request->getPost('kode_semester'));
        $lokasi       = trim((string) $this->request->getPost('lokasi'));
        $jadwal       = trim((string) $this->request->getPost('jadwal_pengambilan'));
        $dokumen      = trim((string) $this->request->getPost('dokumen_dibawa'));

        if ($kodeSemester === '' || mb_strlen($kodeSemester, 'UTF-8') > 50 || preg_match('/[\x00-\x1F\x7F]/', $kodeSemester)) {
            return $this->gagal('warning', 'Periode Tidak Valid', 'Silakan pilih periode semester yang valid.');
        }

        if ($lokasi === '' || mb_strlen($lokasi, 'UTF-8') > 255 || preg_match('/[\x00-\x1F\x7F]/', $lokasi)) {
            return $this->gagal('warning', 'Lokasi Wajib Diisi', 'Harap isi lokasi pengambilan ijazah (maks. 255 karakter).', $kodeSemester);
        }

        if ($jadwal === '' || mb_strlen($jadwal, 'UTF-8') > 2000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $jadwal)) {
            return $this->gagal('warning', 'Jadwal Pengambilan Wajib Diisi', 'Harap isi jadwal pengambilan ijazah (maks. 2000 karakter).', $kodeSemester);
        }

        if ($dokumen === '' || mb_strlen($dokumen, 'UTF-8') > 2000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $dokumen)) {
            return $this->gagal('warning', 'Dokumen Wajib Diisi', 'Harap isi daftar dokumen yang harus dibawa (maks. 2000 karakter).', $kodeSemester);
        }

        $stafId   = isset($userData['id']) && is_numeric($userData['id']) ? (int) $userData['id'] : null;
        $stafNama = trim((string) ($userData['nama'] ?? '')) ?: trim((string) ($userData['username'] ?? '')) ?: 'Staf';

        try {
            $infoModel = new InfoPengambilanIjazahModel();
            if (! $infoModel->tabelTersedia()) {
                return $this->gagal('error', 'Tabel Belum Tersedia', 'Tabel info_pengambilan_ijazah belum tersedia. Jalankan migrasi terlebih dahulu.', $kodeSemester);
            }

            $infoModel->simpanPeriode($kodeSemester, $lokasi, $jadwal, $dokumen, $stafId, $stafNama);
        } catch (\Throwable $e) {
            log_message('error', '[StatusIjazah::simpanInfoPengambilan] Gagal simpan periode ' . $kodeSemester . ': ' . $e->getMessage());

            return $this->gagal('error', 'Gagal Menyimpan', 'Terjadi kesalahan sistem saat menyimpan informasi pengambilan ijazah.', $kodeSemester);
        }

        $labelPeriode = SemesterGraduateModel::formatNama(null, $kodeSemester);
        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Info Pengambilan Ijazah Disimpan',
            'text'  => 'Lokasi, jadwal pengambilan, dan dokumen untuk periode ' . $labelPeriode . ' berhasil diperbarui.',
        ]);

        return redirect()->to(base_url(self::ROUTE . '?periode=' . rawurlencode($kodeSemester)));
    }

    /**
     * B-82 - Kirim pengingat ambil ijazah ke Gmail lulusan (satuan maupun beberapa sekaligus)
     * yang belum mengambil ijazah, serta catat tanggal pengingat terakhir per lulusan.
     */
    public function kirimPengingat()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_UBAH)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengirim pengingat pengambilan ijazah.', $roles);
        }

        $rawNpms = $this->request->getPost('npms');
        if (! is_array($rawNpms)) {
            $single  = trim((string) ($this->request->getPost('npm') ?? $rawNpms ?? ''));
            $rawNpms = $single !== '' ? [$single] : [];
        }

        $npms = [];
        foreach ($rawNpms as $item) {
            $val = trim((string) $item);
            if ($val !== '' && ! in_array($val, $npms, true)) {
                $npms[] = $val;
            }
        }

        if ($npms === []) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Belum Ada Lulusan Dipilih',
                'text'  => 'Pilih minimal satu lulusan yang belum mengambil ijazah sebelum mengirim pengingat.',
            ]);

            return redirect()->to($this->buildRedirectStatusIjazah());
        }

        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));
        if (mb_strlen($catatan, 'UTF-8') > 500 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $catatan)) {
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Catatan Tidak Valid',
                'text'  => 'Catatan tambahan maksimal 500 karakter.',
            ]);

            return redirect()->to($this->buildRedirectStatusIjazah());
        }

        $semuaLulusan = [];
        foreach (self::daftarLulusan() as $l) {
            $semuaLulusan[(string) $l['npm']] = $l;
        }

        $model        = new StatusIjazahModel();
        $berhasil     = 0;
        $dilewati     = 0;
        $gagalEmail   = 0;
        $waktuSekarang = date('Y-m-d H:i:s');

        foreach ($npms as $npm) {
            $lulusan = $semuaLulusan[$npm] ?? null;
            if ($lulusan === null || ($lulusan['status_ijazah'] ?? '') === StatusIjazahModel::SUDAH_DIAMBIL) {
                $dilewati++;
                continue;
            }

            $hasil = $this->kirimEmailPengingatAmbilIjazah($lulusan, $catatan);
            if (! empty($hasil['status'])) {
                $model->catatPengingat($npm, $waktuSekarang);
                $berhasil++;
            } else {
                $gagalEmail++;
            }
        }

        if ($berhasil > 0) {
            $ringkas = "Pengingat pengambilan ijazah berhasil dikirim ke {$berhasil} lulusan.";
            if ($gagalEmail > 0) {
                $ringkas .= " {$gagalEmail} gagal dikirim (email tidak ditemukan atau kendala SMTP).";
            }
            if ($dilewati > 0) {
                $ringkas .= " {$dilewati} dilewati karena sudah mengambil ijazah atau tidak valid.";
            }
            session()->setFlashdata('message', [
                'icon'  => $gagalEmail > 0 ? 'warning' : 'success',
                'title' => 'Pengingat Terkirim',
                'text'  => $ringkas,
            ]);
        } else {
            $pesan = $gagalEmail > 0
                ? "Gagal mengirim pengingat ke {$gagalEmail} lulusan (email tidak ditemukan atau kendala SMTP)."
                : 'Tidak ada pengingat yang dikirim karena lulusan terpilih sudah mengambil ijazah atau tidak ditemukan.';
            session()->setFlashdata('message', [
                'icon'  => 'warning',
                'title' => 'Pengingat Tidak Terkirim',
                'text'  => $pesan,
            ]);
        }

        return redirect()->to($this->buildRedirectStatusIjazah());
    }

    /**
     * Lulusan (wisudawan disetujui) beserta status form pengambilan (B-46a), status ijazah, dan riwayatnya.
     *
     * @return list<array{npm: string, nama: string, prodi: string, kode_semester: string, tanggal_wisuda: string,
     *                    status_form: string, status_ijazah: string, dicatat_oleh_nama: string, dicatat_pada: string, riwayat: array[]}>
     */
    public static function daftarLulusan(?string $hanyaNpm = null): array
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('pendaftaran_wisuda')) {
            return [];
        }

        $builder = $db->table('pendaftaran_wisuda')
            ->select('npm, nama, prodi, kode_semester, tanggal_wisuda')
            ->where('status_wisudawan', 'DISETUJUI')
            ->orderBy('nama', 'ASC');
        if ($hanyaNpm !== null) {
            $builder->where('npm', $hanyaNpm);
        }

        $rows = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $rows[(string) $row['npm']] ??= $row; // satu baris per NPM
        }
        if ($rows === []) {
            return [];
        }
        $npms = array_map('strval', array_keys($rows)); // kunci NPM numerik menjadi int di PHP

        // Status form terbaru per NPM (B-46a).
        $statusForm = [];
        if ($db->tableExists('pengambilan_ijazah')) {
            $forms = (new PengambilanIjazahModel())->select('npm, status')->whereIn('npm', $npms)->orderBy('id', 'ASC')->findAll();
            foreach ($forms as $f) {
                $statusForm[(string) $f['npm']] = strtoupper((string) $f['status']);
            }
        }

        $model   = new StatusIjazahModel();
        $status  = $model->tabelTersedia() ? $model->mapByNpm($npms) : [];
        $riwayat = $model->tabelTersedia() ? $model->riwayatByNpm($npms) : [];

        $hasil = [];
        foreach ($rows as $npm => $row) {
            $npm = (string) $npm;
            $st  = $status[$npm] ?? null;

            $hasil[] = [
                'npm'               => $npm,
                'nama'              => (string) ($row['nama'] ?? ''),
                'prodi'             => (string) ($row['prodi'] ?? ''),
                'kode_semester'     => (string) ($row['kode_semester'] ?? ''),
                'tanggal_wisuda'    => (string) ($row['tanggal_wisuda'] ?? ''),
                'status_form'       => $statusForm[$npm] ?? '',
                'status_ijazah'     => isset(StatusIjazahModel::LABEL[$st['status'] ?? '']) ? $st['status'] : StatusIjazahModel::BELUM_SIAP,
                'dicatat_oleh_nama'       => (string) ($st['dicatat_oleh_nama'] ?? ''),
                'dicatat_pada'            => (string) ($st['dicatat_pada'] ?? ''),
                'pengingat_terakhir_pada' => (string) ($st['pengingat_terakhir_pada'] ?? ''),
                'riwayat'                 => $riwayat[$npm] ?? [],
            ];
        }

        return $hasil;
    }

    /**
     * B-82 - Kirim email pengingat ambil ijazah ke Gmail lulusan yang belum mengambil ijazah.
     *
     * @return array{status: bool, message: string, email: string|null}
     */
    protected function kirimEmailPengingatAmbilIjazah(array $lulusan, string $catatanStaf = ''): array
    {
        $emailTujuan = $this->resolveEmailMahasiswa($lulusan);
        if ($emailTujuan === null) {
            return [
                'status'  => false,
                'message' => 'Email lulusan tidak ditemukan.',
                'email'   => null,
            ];
        }

        $nama         = (string) ($lulusan['nama'] ?? 'Lulusan');
        $npm          = (string) ($lulusan['npm'] ?? '-');
        $prodi        = (string) ($lulusan['prodi'] ?? '-');
        $kodeSemester = trim((string) ($lulusan['kode_semester'] ?? ''));
        $statusLabel  = StatusIjazahModel::label((string) ($lulusan['status_ijazah'] ?? StatusIjazahModel::BELUM_SIAP));

        $infoPengambilan = (new InfoPengambilanIjazahModel())->getByKodeSemester($kodeSemester);
        $periodeLabel    = $this->resolveLabelPeriode($kodeSemester);

        try {
            $pesanHtml = view('emails/pengingat_ambil_ijazah', [
                'nama'               => $nama,
                'npm'                => $npm,
                'prodi'              => $prodi,
                'periode_label'      => $periodeLabel,
                'status_label'       => $statusLabel,
                'tgl_pengingat'      => date('d F Y'),
                'lokasi'             => (string) ($infoPengambilan['lokasi'] ?? ''),
                'jadwal_pengambilan' => (string) ($infoPengambilan['jadwal_pengambilan'] ?? ''),
                'dokumen_dibawa'     => (string) ($infoPengambilan['dokumen_dibawa'] ?? ''),
                'catatan_staf'       => $catatanStaf,
            ]);

            $subject = 'Pengingat Pengambilan Ijazah - ' . $nama;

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
                log_message('error', '[PengingatAmbilIjazah] Gagal kirim email ke ' . $emailTujuan);

                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Pengingat pengambilan ijazah berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', '[PengingatAmbilIjazah] Exception kirim email ke ' . $emailTujuan . ': ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Gagal mengirim email pengingat pengambilan ijazah.',
                'email'   => $emailTujuan,
            ];
        }
    }

    private function buildRedirectStatusIjazah(): string
    {
        $params = [];
        foreach (['semester', 'status', 'cari'] as $key) {
            $val = trim((string) ($this->request->getPost('filter_' . $key) ?? ''));
            if ($val !== '') {
                $params[$key] = $val;
            }
        }

        return base_url(self::ROUTE) . ($params !== [] ? '?' . http_build_query($params) : '');
    }

    /**
     * B-57 - Kirim email notifikasi "Ijazah Siap Diambil" ke Gmail mahasiswa
     * dengan lokasi, jadwal pengambilan, dan dokumen yang harus dibawa sesuai periode yang berlaku.
     *
     * @return array{status: bool, message: string, email: string|null}
     */
    protected function kirimNotifikasiIjazahSiapDiambil(array $lulusan): array
    {
        $emailTujuan = $this->resolveEmailMahasiswa($lulusan);
        if ($emailTujuan === null) {
            return [
                'status'  => false,
                'message' => 'Email mahasiswa tidak ditemukan.',
                'email'   => null,
            ];
        }

        $nama         = (string) ($lulusan['nama'] ?? 'Mahasiswa');
        $npm          = (string) ($lulusan['npm'] ?? '-');
        $prodi        = (string) ($lulusan['prodi'] ?? '-');
        $kodeSemester = trim((string) ($lulusan['kode_semester'] ?? ''));

        $infoPengambilan = (new InfoPengambilanIjazahModel())->getByKodeSemester($kodeSemester);
        $periodeLabel    = $this->resolveLabelPeriode($kodeSemester);

        try {
            $pesanHtml = view('emails/notifikasi_ijazah_siap_diambil', [
                'nama'               => $nama,
                'npm'                => $npm,
                'prodi'              => $prodi,
                'periode_label'      => $periodeLabel,
                'tgl_notifikasi'     => date('d F Y'),
                'lokasi'             => (string) ($infoPengambilan['lokasi'] ?? ''),
                'jadwal_pengambilan' => (string) ($infoPengambilan['jadwal_pengambilan'] ?? ''),
                'dokumen_dibawa'     => (string) ($infoPengambilan['dokumen_dibawa'] ?? ''),
            ]);

            $subject = 'Ijazah Anda Siap Diambil - ' . $nama;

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
                log_message('error', '[IjazahSiapDiambil] Gagal kirim email ke ' . $emailTujuan);

                return [
                    'status'  => false,
                    'message' => 'Gagal mengirim email melalui SMTP.',
                    'email'   => $emailTujuan,
                ];
            }

            return [
                'status'  => true,
                'message' => 'Email notifikasi ijazah siap diambil berhasil dikirim.',
                'email'   => $emailTujuan,
            ];
        } catch (\Throwable $e) {
            log_message('error', '[IjazahSiapDiambil] Exception kirim email ke ' . $emailTujuan . ': ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Gagal mengirim email notifikasi ijazah siap diambil.',
                'email'   => $emailTujuan,
            ];
        }
    }

    /**
     * Cari alamat email terbaru wisudawan/alumni
     * (prioritas: Data Tambahan B-32 -> Pengajuan SKL -> Pendaftaran Wisuda -> Mahasiswa -> Akun).
     */
    protected function resolveEmailMahasiswa(array $lulusan): ?string
    {
        $npm = trim((string) ($lulusan['npm'] ?? ''));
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

    /**
     * Kumpulkan daftar periode (semester) dari semester_graduate dan data lulusan.
     *
     * @param array[] $lulusan
     *
     * @return array<string, array{kode: string, label: string, aktif: bool}>
     */
    private static function daftarPeriode(array $lulusan): array
    {
        $db      = \Config\Database::connect();
        $periode = [];

        try {
            if ($db->tableExists('semester_graduate')) {
                $semList = (new SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
                foreach ($semList as $sem) {
                    $kode = trim((string) ($sem['kode'] ?? ''));
                    if ($kode === '') {
                        continue;
                    }
                    $periode[$kode] = [
                        'kode'  => $kode,
                        'label' => SemesterGraduateModel::formatNama($sem['nama'] ?? null, $kode),
                        'aktif' => strtoupper((string) ($sem['status'] ?? '')) === 'AKTIF',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        foreach ($lulusan as $row) {
            $kode = trim((string) ($row['kode_semester'] ?? ''));
            if ($kode !== '' && ! isset($periode[$kode])) {
                $periode[$kode] = [
                    'kode'  => $kode,
                    'label' => SemesterGraduateModel::formatNama(null, $kode),
                    'aktif' => false,
                ];
            }
        }

        krsort($periode);

        return $periode;
    }

    /**
     * @param array<string, array{kode: string, label: string, aktif: bool}> $daftarPeriode
     */
    private function resolveDefaultPeriode(array $daftarPeriode): string
    {
        foreach ($daftarPeriode as $kode => $item) {
            if (! empty($item['aktif'])) {
                return (string) $kode;
            }
        }

        $keys = array_keys($daftarPeriode);

        return isset($keys[0]) ? (string) $keys[0] : '';
    }

    private function resolveLabelPeriode(string $kodeSemester): string
    {
        if ($kodeSemester === '') {
            return '-';
        }

        $db = \Config\Database::connect();
        try {
            if ($db->tableExists('semester_graduate')) {
                $sem = (new SemesterGraduateModel())->find($kodeSemester);
                if (is_array($sem)) {
                    return SemesterGraduateModel::formatNama($sem['nama'] ?? null, $kodeSemester);
                }
            }
        } catch (\Throwable $e) {
        }

        return SemesterGraduateModel::formatNama(null, $kodeSemester);
    }

    /** Pilihan filter status: gabungan "Belum Diambil" (B-58), lalu ketiga status. */
    public static function labelFilterStatus(): array
    {
        return [self::BELUM_DIAMBIL => 'Semua yang Belum Diambil'] + StatusIjazahModel::LABEL;
    }

    /**
     * @return array{semester: string, status: string, cari: string} nilai tak dikenal menjadi "ALL"
     */
    private function bacaFilter(array $daftarPeriode): array
    {
        $semester = trim((string) ($this->request->getGet('semester') ?? ''));
        $status   = strtoupper(trim((string) ($this->request->getGet('status') ?? '')));

        return [
            'semester' => isset($daftarPeriode[$semester]) ? $semester : 'ALL',
            'status'   => isset(self::labelFilterStatus()[$status]) ? $status : 'ALL',
            'cari'     => trim((string) ($this->request->getGet('cari') ?? '')),
        ];
    }

    private static function saringPeriode(array $lulusan, string $semester): array
    {
        return $semester === 'ALL'
            ? $lulusan
            : array_values(array_filter($lulusan, static fn (array $r): bool => trim($r['kode_semester']) === $semester));
    }

    private static function saringLulusan(array $lulusan, string $status, string $kataCari): array
    {
        return array_values(array_filter($lulusan, static function (array $r) use ($status, $kataCari): bool {
            if ($status === self::BELUM_DIAMBIL) {
                if ($r['status_ijazah'] === StatusIjazahModel::SUDAH_DIAMBIL) {
                    return false;
                }
            } elseif ($status !== 'ALL' && $r['status_ijazah'] !== $status) {
                return false;
            }
            if ($kataCari === '') {
                return true;
            }
            $haystack = mb_strtolower(implode(' ', [$r['npm'], $r['nama'], $r['prodi']]), 'UTF-8');

            return mb_strpos($haystack, mb_strtolower($kataCari, 'UTF-8'), 0, 'UTF-8') !== false;
        }));
    }

    /** @return array<string, int> jumlah per status ditambah kunci "total" */
    private static function hitungStatus(array $lulusan): array
    {
        $jumlah = ['total' => count($lulusan)] + array_fill_keys(array_keys(StatusIjazahModel::LABEL), 0);
        foreach ($lulusan as $row) {
            $jumlah[$row['status_ijazah']]++;
        }

        return $jumlah;
    }

    /**
     * B-58 - Jumlah lulusan per status untuk setiap periode, terbaru lebih dulu.
     *
     * @return array<string, array> dikunci kode semester; kunci kosong = periode belum tercatat
     */
    private static function rekapPerPeriode(array $lulusan, array $daftarPeriode): array
    {
        $kelompok = [];
        foreach ($lulusan as $row) {
            $kelompok[trim($row['kode_semester'])][] = $row;
        }
        krsort($kelompok);

        $rekap = [];
        foreach ($kelompok as $kode => $baris) {
            $rekap[$kode] = ['label' => $daftarPeriode[$kode]['label'] ?? 'Periode belum tercatat'] + self::hitungStatus($baris);
        }

        return $rekap;
    }

    private function gagal(string $icon, string $judul, string $pesan, ?string $periode = null)
    {
        session()->setFlashdata('message', ['icon' => $icon, 'title' => $judul, 'text' => $pesan]);

        $url = self::ROUTE;
        if ($periode !== null && trim($periode) !== '') {
            $url .= '?periode=' . rawurlencode(trim($periode));
        }

        return redirect()->to(base_url($url));
    }
}
