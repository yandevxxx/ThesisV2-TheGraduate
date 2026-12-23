<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\BerkasMahasiswa;
use App\Libraries\BimbinganDosen;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\RekapKelulusan;
use App\Models\SemesterGraduateModel;

/**
 * B-70 s.d. B-76 - Halaman Berkas: Staf mengunggah berkas mahasiswa terplot (PDF),
 * Staf dan Dosen pembimbing/penguji mahasiswa itu dapat melihat dan mengunduhnya.
 * Mahasiswa dan Wisudawan ditolak.
 */
class BerkasMahasiswaController extends BaseController
{
    public const ROLE_STAF  = ['admin', 'tendik', 'staf'];
    public const ROLE_DOSEN = ['dosen', 'dospem eksternal'];

    public function index()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }
        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_STAF)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat membuka halaman Berkas.', $roles);
        }
        session()->set('active_side', 'graduate');

        $daftarSemester   = (new SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
        $selectedSemester = RekapKelulusan::pilihSemester((string) ($this->request->getGet('semester') ?? ''), $daftarSemester);
        $cari             = trim((string) ($this->request->getGet('cari') ?? ''));

        $db        = \Config\Database::connect();
        $namaProdi = array_column($db->table('program_studi')->select('id, nama')->get()->getResultArray(), 'nama', 'id');
        $builder   = $db->table('mahasiswa_terplot_sk_yudisium')->select('npm, nama, id_prodi, kode_semester')->orderBy('nama', 'ASC');
        if ($selectedSemester !== RekapKelulusan::SEMUA) {
            $builder->where('kode_semester', $selectedSemester);
        }
        if ($cari !== '') {
            $builder->groupStart()->like('npm', $cari)->orLike('nama', $cari)->groupEnd();
        }
        $mahasiswa = $builder->get()->getResultArray();
        foreach ($mahasiswa as &$m) {
            $m['prodi'] = (string) ($namaProdi[(int) ($m['id_prodi'] ?? 0)] ?? '');
        }
        unset($m);

        return view('The-Graduate-Web/admin_tendik/berkas', [
            'title'            => 'Berkas',
            'user'             => $userData,
            'role'             => $roles,
            'mahasiswa'        => $mahasiswa,
            'petaBerkas'       => BerkasMahasiswa::peta(array_column($mahasiswa, 'npm')),
            'daftarSemester'   => $daftarSemester,
            'selectedSemester' => $selectedSemester,
            'kataCari'         => $cari,
        ]);
    }

    /** B-70, B-73, B-76 (dan berita acara): Staf mengunggah satu berkas PDF untuk satu mahasiswa terplot. */
    public function unggah()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }
        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_STAF)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf yang dapat mengunggah berkas mahasiswa.', $roles);
        }

        $npm      = trim((string) $this->request->getPost('npm'));
        $jenis    = trim((string) $this->request->getPost('jenis'));
        $kembali  = $this->urlKembali();
        $gagal    = function (string $pesan) use ($kembali) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Mengunggah', 'text' => $pesan]);

            return redirect()->to($kembali);
        };

        if (! in_array($jenis, BerkasMahasiswa::JENIS_UNGGAH, true)) {
            return $gagal('Jenis berkas tidak dikenal.');
        }
        $terplot = $npm === '' ? null : \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')
            ->select('npm, nama')->where('npm', $npm)->get()->getRowArray();
        if ($terplot === null) {
            return $gagal('Mahasiswa tidak ditemukan di daftar mahasiswa terplot.');
        }

        $label = BerkasMahasiswa::DOKUMEN[$jenis]['label'];
        $file  = $this->request->getFile('berkas');
        $cek   = GraduateInputValidator::validateUploadedFile($file, ['pdf'], BerkasMahasiswa::MAKS_KB, $label);
        if (! $cek['valid']) {
            return $gagal((string) $cek['error']);
        }

        $dir = GraduateInputValidator::graduateUploadDir(BerkasMahasiswa::SUBDIR);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $namaFile = preg_replace('/[^0-9A-Za-z]/', '', $npm) . '_' . $jenis . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.pdf';

        try {
            $file->move($dir, $namaFile, true);
            BerkasMahasiswa::simpan(
                $npm,
                $jenis,
                $namaFile,
                mb_substr((string) $file->getClientName(), 0, 255),
                (int) $cek['sizeKb'],
                isset($userData['akun_id']) ? (int) $userData['akun_id'] : (isset($userData['id']) ? (int) $userData['id'] : null)
            );
        } catch (\Throwable $e) {
            GraduateInputValidator::deleteGraduateUploadFiles(BerkasMahasiswa::SUBDIR, $namaFile);
            log_message('error', 'Unggah berkas mahasiswa gagal: ' . $e->getMessage());

            return $gagal('Berkas gagal disimpan. Silakan coba lagi.');
        }

        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Berhasil',
            'text'  => $label . ' untuk ' . $terplot['nama'] . ' (' . $npm . ') berhasil diunggah.',
        ]);

        return redirect()->to($kembali);
    }

    /** B-71, B-74: membuka berkas di browser tanpa mengunduh. */
    public function lihat($npm = null, $jenis = null)
    {
        return $this->kirimBerkas((string) $npm, (string) $jenis, 'inline');
    }

    /** B-72, B-75: mengunduh berkas persis seperti yang diunggah. */
    public function unduh($npm = null, $jenis = null)
    {
        return $this->kirimBerkas((string) $npm, (string) $jenis, 'attachment');
    }

    private function kirimBerkas(string $npm, string $jenis, string $cara)
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }
        $roles  = PortalRouter::normalizeRoles($userData);
        $isStaf = AccessControl::hasAnyRole($roles, self::ROLE_STAF);
        if (! $isStaf && ! AccessControl::hasAnyRole($roles, self::ROLE_DOSEN)) {
            return AccessControl::forbiddenResponse($this->request, 'Anda tidak memiliki akses ke berkas ini.', $roles);
        }
        if (! BerkasMahasiswa::jenisDikenal($jenis)) {
            return AccessControl::forbiddenResponse($this->request, 'Jenis berkas tidak dikenal.', $roles);
        }
        if (! $isStaf) {
            $dosen = BimbinganDosen::dosenPengguna($userData);
            if ($dosen === null || ! BimbinganDosen::membimbing((string) $dosen['nama'], $npm)) {
                return AccessControl::forbiddenResponse($this->request, 'Berkas ini hanya untuk dosen pembimbing atau penguji mahasiswa tersebut.', $roles);
            }
        }

        $kembali  = $isStaf ? base_url('graduate/berkas') : base_url('graduate/dosen');
        $label    = BerkasMahasiswa::DOKUMEN[$jenis]['label'];
        $namaFile = BerkasMahasiswa::namaFile($npm, $jenis);
        if ($namaFile === null) {
            session()->setFlashdata('message', ['icon' => 'info', 'title' => 'Belum Tersedia', 'text' => $label . ' untuk mahasiswa ini belum diunggah.']);

            return redirect()->to($kembali);
        }
        $lokasi = BerkasMahasiswa::lokasi($jenis, $namaFile);
        $isi    = $lokasi === null ? false : @file_get_contents($lokasi);
        if ($isi === false) {
            session()->setFlashdata('message', ['icon' => 'error', 'title' => 'Gagal Membuka Berkas', 'text' => $label . ' tidak dapat dibuka karena file tidak ditemukan di server. Silakan hubungi Staf untuk mengunggah ulang.']);

            return redirect()->to($kembali);
        }

        $nama = \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')->select('nama')->where('npm', $npm)->get()->getRowArray()['nama'] ?? null;

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $cara . '; filename="' . BerkasMahasiswa::namaUnduhan($jenis, $npm, $nama) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($isi);
    }

    /** Kembali ke halaman Berkas dengan filter yang sama. */
    private function urlKembali(): string
    {
        $query = array_filter([
            'semester' => trim((string) $this->request->getPost('semester')),
            'cari'     => trim((string) $this->request->getPost('cari')),
        ], static fn ($v): bool => $v !== '');

        return base_url('graduate/berkas') . ($query === [] ? '' : '?' . http_build_query($query));
    }
}
