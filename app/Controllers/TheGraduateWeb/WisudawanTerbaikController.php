<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\PortalRouter;
use App\Libraries\RekapKelulusan;
use App\Libraries\WisudawanTerbaik;
use App\Models\SemesterGraduateModel;

/**
 * B-64 - Prediksi / Daftar Wisudawan Terbaik per Program Studi.
 * Staf melihat semua program studi; Prodi hanya melihat mahasiswa prodinya sendiri.
 */
class WisudawanTerbaikController extends BaseController
{
    public const ROLE_LIHAT = ['admin', 'tendik', 'staf', 'prodi', 'kaprodi'];

    public function index()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, self::ROLE_LIHAT)) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya Staf dan Prodi yang dapat melihat daftar wisudawan terbaik.', $roles);
        }

        session()->set('active_side', 'graduate');

        $daftarSemester = (new SemesterGraduateModel())->orderBy('kode', 'DESC')->findAll();
        $semester       = RekapKelulusan::semesterStatistik((string) $this->request->getGet('semester'), $daftarSemester);
        $cari           = trim((string) $this->request->getGet('q'));
        $semuaProdi     = RekapKelulusan::semuaProdi($userData);

        // Pilihan prodi dari URL hanya berlaku untuk Staf; Prodi selalu memakai program studi akunnya.
        $daftarProdi = $semuaProdi
            ? \Config\Database::connect()->table('program_studi')->select('id, nama')->orderBy('nama')->get()->getResultArray()
            : array_filter([RekapKelulusan::prodiPengguna($userData)]);
        $diminta = $semuaProdi ? (int) $this->request->getGet('prodi') : (int) ($daftarProdi[0]['id'] ?? 0);
        $idProdi = in_array($diminta, array_map('intval', array_column($daftarProdi, 'id')), true) ? $diminta : null;

        $prodiDikenali = $semuaProdi || $idProdi !== null;
        $daftar        = $prodiDikenali ? WisudawanTerbaik::daftar($idProdi, $semester, $cari) : [];

        return view('The-Graduate-Web/admin_tendik/wisudawan_terbaik', [
            'title'            => 'Prediksi Wisudawan Terbaik',
            'user'             => $userData,
            'role'             => $roles,
            'daftar'           => $daftar,
            'daftarSemester'   => $daftarSemester,
            'selectedSemester' => $semester,
            'daftarProdi'      => $daftarProdi,
            'selectedProdi'    => $idProdi,
            'semuaProdi'       => $semuaProdi,
            'prodiDikenali'    => $prodiDikenali,
            'kataCari'         => $cari,
        ]);
    }
}
