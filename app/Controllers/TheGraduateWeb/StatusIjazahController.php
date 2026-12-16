<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\PortalRouter;
use App\Models\PengambilanIjazahModel;
use App\Models\StatusIjazahModel;

/**
 * B-47 - Staf mencatat status ijazah per lulusan: Belum Siap, Siap Diambil, Sudah Diambil.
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

        $filterStatus = strtoupper(trim((string) ($this->request->getGet('status') ?? 'ALL')));
        if ($filterStatus !== 'ALL' && ! isset(StatusIjazahModel::LABEL[$filterStatus])) {
            $filterStatus = 'ALL';
        }
        $kataCari = trim((string) ($this->request->getGet('cari') ?? ''));

        $lulusan = self::daftarLulusan();
        $stats   = ['total' => count($lulusan)] + array_fill_keys(array_keys(StatusIjazahModel::LABEL), 0);
        foreach ($lulusan as $row) {
            $stats[$row['status_ijazah']]++;
        }

        $filtered = array_values(array_filter($lulusan, static function (array $r) use ($filterStatus, $kataCari): bool {
            if ($filterStatus !== 'ALL' && $r['status_ijazah'] !== $filterStatus) {
                return false;
            }
            if ($kataCari === '') {
                return true;
            }
            $haystack = mb_strtolower(implode(' ', [$r['npm'], $r['nama'], $r['prodi']]), 'UTF-8');

            return mb_strpos($haystack, mb_strtolower($kataCari, 'UTF-8'), 0, 'UTF-8') !== false;
        }));

        return view('The-Graduate-Web/admin_tendik/status_ijazah', [
            'title'        => 'Status Ijazah',
            'user'         => $userData,
            'role'         => $roles,
            'lulusanList'  => $filtered,
            'stats'        => $stats,
            'filterStatus' => $filterStatus,
            'kataCari'     => $kataCari,
            'canUbah'      => AccessControl::hasAnyRole($roles, self::ROLE_UBAH),
        ]);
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

        $stafId   = isset($userData['id']) && is_numeric($userData['id']) ? (int) $userData['id'] : null;
        $stafNama = trim((string) ($userData['nama'] ?? '')) ?: trim((string) ($userData['username'] ?? '')) ?: 'Staf';

        try {
            (new StatusIjazahModel())->ubahStatus($npm, $status, $stafId, mb_substr($stafNama, 0, 150, 'UTF-8'));
        } catch (\Throwable $e) {
            log_message('error', '[StatusIjazah] Gagal menyimpan status NPM ' . $npm . ': ' . $e->getMessage());

            return $this->gagal('error', 'Gagal Menyimpan', 'Terjadi kesalahan sistem saat menyimpan status ijazah. Silakan coba lagi.');
        }

        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Status Ijazah Dicatat',
            'text'  => 'Status ijazah ' . $lulusan['nama'] . ' kini "' . StatusIjazahModel::label($status) . '".',
        ]);

        return redirect()->to(base_url(self::ROUTE));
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
                'dicatat_oleh_nama' => (string) ($st['dicatat_oleh_nama'] ?? ''),
                'dicatat_pada'      => (string) ($st['dicatat_pada'] ?? ''),
                'riwayat'           => $riwayat[$npm] ?? [],
            ];
        }

        return $hasil;
    }

    private function gagal(string $icon, string $judul, string $pesan)
    {
        session()->setFlashdata('message', ['icon' => $icon, 'title' => $judul, 'text' => $pesan]);

        return redirect()->to(base_url(self::ROUTE));
    }
}
