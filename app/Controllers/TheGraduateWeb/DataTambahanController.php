<?php

namespace App\Controllers\TheGraduateWeb;

use App\Controllers\BaseController;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Libraries\PortalRouter;
use App\Libraries\TracerStudyGate;
use App\Models\DataTambahanMahasiswaModel;
use App\Models\PengajuanSklModel;

/**
 * B-32 - Data tambahan kontak (nomor HP baru, LinkedIn, Gmail).
 *
 * Diisi pertama kali bersama pengajuan SKL (menggantikan isian Gmail SKL B-21b) dan dapat
 * diperbarui kapan saja dari halaman SKL lewat endpoint simpan() ini, termasuk setelah
 * pengajuan SKL terkunci. Gmail di sini menjadi tujuan utama notifikasi email sistem.
 */
class DataTambahanController extends BaseController
{
    private const ROUTE_KEMBALI = 'graduate/skl';

    public function simpan()
    {
        $userData = session()->get('user_session');
        if (! $userData) {
            return redirect()->to(base_url('auth/login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = PortalRouter::normalizeRoles($userData);
        if (! AccessControl::hasAnyRole($roles, ['mahasiswa', 'alumni'])) {
            return AccessControl::forbiddenResponse($this->request, 'Hanya mahasiswa atau alumni yang dapat memperbarui data tambahan.', $roles);
        }

        $npm = TracerStudyGate::resolveNpm($userData);
        if ($npm === '') {
            return AccessControl::forbiddenResponse($this->request, 'NPM akun Anda tidak ditemukan.', $roles);
        }

        // Mahasiswa mengikuti syarat B-30a (terplot SK Yudisium + Tracer Study Awal); alumni sudah melewatinya.
        if (! in_array('alumni', $roles, true)
            && TracerStudyGate::guardMahasiswaView($userData, $roles, 'Data Tambahan', 'Data Tambahan') !== null) {
            return redirect()->to(base_url(self::ROUTE_KEMBALI));
        }

        $cek = self::validasi(
            $this->request->getPost('no_hp'),
            $this->request->getPost('email_notifikasi'),
            $this->request->getPost('linkedin')
        );
        if (! $cek['valid']) {
            session()->setFlashdata('message', ['icon' => 'warning', 'title' => $cek['judul'], 'text' => $cek['pesan']]);

            return redirect()->to(base_url(self::ROUTE_KEMBALI))->withInput();
        }

        try {
            self::simpanData($npm, $cek['data']);
        } catch (\Throwable $e) {
            log_message('error', '[DataTambahan] Gagal menyimpan data tambahan NPM ' . $npm . ': ' . $e->getMessage());
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Gagal Menyimpan',
                'text'  => 'Terjadi kesalahan sistem saat menyimpan data tambahan. Silakan coba lagi.',
            ]);

            return redirect()->to(base_url(self::ROUTE_KEMBALI))->withInput();
        }

        session()->setFlashdata('message', [
            'icon'  => 'success',
            'title' => 'Data Tambahan Tersimpan',
            'text'  => 'Nomor HP, LinkedIn, dan Gmail Anda berhasil diperbarui dan akan dipakai untuk notifikasi sistem.',
        ]);

        return redirect()->to(base_url(self::ROUTE_KEMBALI));
    }

    /**
     * Validasi isian data tambahan. HP & Gmail wajib, LinkedIn opsional.
     *
     * @return array{valid: bool, judul: string, pesan: string, data: array{no_hp: string, email: string, linkedin: string|null}}
     */
    public static function validasi($noHp, $email, $linkedin): array
    {
        $gagal = static function (string $judul, string $pesan): array {
            return ['valid' => false, 'judul' => $judul, 'pesan' => $pesan, 'data' => []];
        };

        $hpCheck = GraduateInputValidator::validateNoHpIndonesia((string) $noHp, true, 'Nomor HP baru');
        if (! $hpCheck['valid']) {
            return $gagal('Nomor HP Tidak Valid', (string) $hpCheck['error']);
        }

        $emailCheck = GraduateInputValidator::validateEmail((string) $email, true);
        if (! $emailCheck['valid']) {
            return $gagal('Email Tidak Valid', 'Gmail: ' . $emailCheck['error']);
        }

        $linkedinCheck = GraduateInputValidator::validateLinkedin((string) $linkedin, false);
        if (! $linkedinCheck['valid']) {
            return $gagal('LinkedIn Tidak Valid', (string) $linkedinCheck['error']);
        }

        return [
            'valid' => true,
            'judul' => '',
            'pesan' => '',
            'data'  => [
                'no_hp'    => $hpCheck['value'],
                'email'    => $emailCheck['value'],
                'linkedin' => $linkedinCheck['value'] !== '' ? $linkedinCheck['value'] : null,
            ],
        ];
    }

    /**
     * Simpan data tambahan dan samakan Gmail pengajuan SKL (B-21b) agar notifikasi memakai alamat terbaru.
     */
    public static function simpanData(string $npm, array $data): void
    {
        (new DataTambahanMahasiswaModel())->simpanByNpm($npm, $data);

        $db = \Config\Database::connect();
        if ($db->tableExists('pengajuan_skl') && $db->fieldExists('email', 'pengajuan_skl')) {
            $pengajuan = (new PengajuanSklModel())->getByNpm($npm);
            if ($pengajuan !== null) {
                (new PengajuanSklModel())->update((int) $pengajuan['id'], ['email' => $data['email']]);
            }
        }
    }

    /**
     * Nilai awal isian: data tambahan tersimpan, lalu Gmail pengajuan SKL / biodata, lalu HP & LinkedIn biodata.
     *
     * @return array{no_hp: string, email: string, linkedin: string}
     */
    public static function prefill(?array $dataTambahan, ?array $pengajuanSkl, ?array $biodata, array $userData = []): array
    {
        $pilih = static function (array $kandidat): string {
            foreach ($kandidat as $nilai) {
                $nilai = trim((string) $nilai);
                if ($nilai !== '') {
                    return $nilai;
                }
            }

            return '';
        };

        return [
            'no_hp'    => $pilih([$dataTambahan['no_hp'] ?? null, $biodata['no_hp'] ?? null]),
            'email'    => $pilih([$dataTambahan['email'] ?? null, $pengajuanSkl['email'] ?? null, $biodata['email'] ?? null, $userData['email'] ?? null]),
            'linkedin' => $pilih([$dataTambahan['linkedin'] ?? null, $biodata['linkedin'] ?? null]),
        ];
    }
}
