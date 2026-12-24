<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\MasaStudiController;
use App\Libraries\AccessControl;
use App\Libraries\MasaStudi;
use App\Libraries\RekapKelulusan;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-62 - Masa studi lulusan untuk Prodi (mahasiswanya sendiri) dan Staf (semua prodi).
 *
 * @internal
 */
final class MasaStudiTest extends CIUnitTestCase
{
    private const KOLOM = [
        'program_studi'                 => ['nama', 'inisial', 'email'],
        'semester_graduate'             => ['kode', 'nama', 'status'],
        'mahasiswa'                     => ['npm', 'nama', 'id_prodi', 'angkatan'],
        'mahasiswa_terplot_sk_yudisium' => ['npm', 'nama', 'status', 'id_prodi', 'kode_semester', 'tanggal_sk_yudisium'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();
        session()->remove(RekapKelulusan::SESI_SEMESTER);

        $forge = \Config\Database::forge();
        foreach (self::KOLOM as $tabel => $daftarKolom) {
            $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
            foreach ($daftarKolom as $kolom) {
                $fields[$kolom] = in_array($kolom, ['id_prodi', 'angkatan'], true)
                    ? ['type' => 'INT', 'null' => true]
                    : ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->createTable($tabel);
        }
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('program_studi')->insertBatch([
            ['nama' => 'Teknik Informatika', 'inisial' => 'TI', 'email' => 'ti@example.test'],
            ['nama' => 'Perpustakaan dan Sains Informasi', 'inisial' => 'PdSI', 'email' => 'pdsi@example.test'],
        ]);
        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF'],
            ['kode' => '2025-2', 'nama' => '', 'status' => 'NON-AKTIF'],
        ]);

        // [npm, nama, prodi SK, prodi mahasiswa, angkatan, semester, tanggal SK]
        $this->tambah('1402022001', 'Andi', 1, 1, 2022, '2026-1', '2026-09-01');   // 4 tahun
        $this->tambah('1402021002', 'Budi', null, 1, 2021, '2026-1', '2026-11-30'); // 5 tahun 2 bulan
        $this->tambah('1402022003', 'Citra', 1, 1, 2022, '2026-1', null);           // SK belum bertanggal
        $this->tambah('1402021004', 'Dewi', 1, 1, 2021, '2025-2', '2026-03-01');   // semester lain
        $this->tambah('1502020005', 'Eka', 2, 2, 2020, '2026-1', '2026-09-15');    // prodi lain, 6 tahun
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testPerhitunganMasaStudi(): void
    {
        $this->assertSame(48, MasaStudi::hitungBulan('2022-09-01', '2026-09-01'));
        $this->assertSame(47, MasaStudi::hitungBulan('2022-09-01', '2026-08-31'));
        $this->assertNull(MasaStudi::hitungBulan('2022-09-01', null));
        $this->assertNull(MasaStudi::hitungBulan('2027-09-01', '2026-09-01'), 'Yudisium sebelum masuk = data salah');

        $this->assertSame('4 tahun', MasaStudi::label(48));
        $this->assertSame('3 tahun 11 bulan', MasaStudi::label(47));
        $this->assertSame('0 bulan', MasaStudi::label(0));
        $this->assertSame('-', MasaStudi::label(null));

        // Tanpa data mahasiswa, tahun angkatan diambil dari NPM.
        $this->assertSame('2021-09-01', MasaStudi::tanggalMasuk(2021, '1402022001'));
        $this->assertSame('2022-09-01', MasaStudi::tanggalMasuk(null, '1402022001'));
        $this->assertNull(MasaStudi::tanggalMasuk(0, '12'));
    }

    public function testProdiHanyaMelihatMahasiswanyaSendiriSesuaiSemester(): void
    {
        $this->masuk(['kaprodi'], 'ti@example.test');

        // Parameter prodi dari URL tidak boleh membuka prodi lain.
        foreach ([[], ['prodi' => '2'], ['prodi' => '']] as $get) {
            $html = $this->buka($get);
            $this->assertStringContainsString('Andi', $html);
            $this->assertStringContainsString('Budi', $html);
            $this->assertStringContainsString('Tanggal SK belum diisi', $html);
            $this->assertStringNotContainsString('Dewi', $html);
            $this->assertStringNotContainsString('Eka', $html);
            $this->assertStringNotContainsString('id="filterProdi"', $html);
        }
        // (48 + 62) / 2 = 55 bulan; Citra tidak ikut dihitung.
        $this->assertRingkasan('4 tahun 7 bulan', '4 tahun', '5 tahun 2 bulan', $html);
        $this->assertStringContainsString('1 lulusan belum dapat dihitung', $html);

        $html = $this->buka(['semester' => 'SEMUA', 'q' => 'dew']);
        $this->assertStringContainsString('Dewi', $html);
        $this->assertStringNotContainsString('Andi', $html);
    }

    public function testStafMelihatSemuaProdiDanDapatMenyaring(): void
    {
        $this->masuk(['tendik']);

        $html = $this->buka();
        foreach (['Andi', 'Budi', 'Citra', 'Eka'] as $nama) {
            $this->assertStringContainsString($nama, $html);
        }
        $this->assertRingkasan('5 tahun 1 bulan', '4 tahun', '6 tahun', $html);

        $html = $this->buka(['prodi' => '2']);
        $this->assertStringContainsString('Eka', $html);
        $this->assertStringNotContainsString('Andi', $html);
    }

    public function testProdiTidakDikenaliDanRoleLainTidakMendapatData(): void
    {
        $this->masuk(['prodi'], 'lain@example.test');
        $html = $this->buka();
        $this->assertStringContainsString('belum dikenali', $html);
        $this->assertStringNotContainsString('Andi', $html);

        foreach (MasaStudiController::ROLE_LIHAT as $role) {
            $this->assertTrue(AccessControl::canAccess('MasaStudiController', 'index', [$role]), $role);
            $this->assertTrue(AccessControl::menuVisible('masa_studi', [$role]), $role);
        }
        foreach (['fakultas', 'dosen', 'mahasiswa', 'alumni'] as $role) {
            $this->assertFalse(AccessControl::canAccess('MasaStudiController', 'index', [$role]), $role);
            $this->masuk([$role]);
            $this->assertSame(403, $this->buka()->getStatusCode(), $role);
        }
    }

    /** BUG-09: semester aktif yang diteruskan pemanggil dipakai tanpa query ulang ke database. */
    public function testPilihSemesterMemakaiSemesterAktifDariPemanggil(): void
    {
        $daftar = [['kode' => '2026-1'], ['kode' => '2025-2']];
        $aktif  = ['kode' => '2025-2'];

        $jumlahQuery = 0;
        $hitung      = static function () use (&$jumlahQuery) {
            $jumlahQuery++;
        };
        \CodeIgniter\Events\Events::on('DBQuery', $hitung);

        try {
            $this->assertSame('2025-2', RekapKelulusan::pilihSemester('', $daftar, $aktif));
            $this->assertSame('2025-2', RekapKelulusan::pilihSemester('tidak-dikenal', $daftar, $aktif));
            $this->assertSame(0, $jumlahQuery, 'Semester aktif dari pemanggil tidak boleh di-query ulang.');
        } finally {
            \CodeIgniter\Events\Events::removeListener('DBQuery', $hitung);
        }
    }

    public function testSemesterYangDipilihDipakaiBersamaAntarStatistik(): void
    {
        $daftar = [['kode' => '2026-1'], ['kode' => '2025-2']];

        // Tanpa pilihan: semester aktif. Pilihan dari URL diingat untuk halaman statistik berikutnya.
        $this->assertSame('2026-1', RekapKelulusan::semesterStatistik('', $daftar));
        $this->assertSame('2025-2', RekapKelulusan::semesterStatistik('2025-2', $daftar));
        $this->assertSame('2025-2', RekapKelulusan::semesterStatistik('', $daftar));
        $this->assertSame('SEMUA', RekapKelulusan::semesterStatistik('SEMUA', $daftar));
        $this->assertSame('SEMUA', RekapKelulusan::semesterStatistik('', $daftar));
        // Nilai tak dikenal kembali ke semester aktif, bukan menghasilkan statistik kosong.
        $this->assertSame('2026-1', RekapKelulusan::semesterStatistik("2099-9' OR 1=1", $daftar));

        // Semester dari dashboard ikut dipakai Masa Studi yang dibuka tanpa parameter.
        RekapKelulusan::semesterStatistik('2025-2', $daftar);
        $this->masuk(['kaprodi'], 'ti@example.test');
        $html = $this->buka();
        $this->assertStringContainsString('Dewi', $html);
        $this->assertStringNotContainsString('Andi', $html);
        $this->assertMatchesRegularExpression('/value="2025-2"\s+selected/', $html);
    }

    public function testDashboardStafMemakaiFilterBersama(): void
    {
        $src  = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/Graduate.php');
        $view = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/dashboard.php');

        $this->assertGreaterThanOrEqual(3, substr_count($src . file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/MasaStudiController.php'), 'RekapKelulusan::semesterStatistik('));
        $this->assertStringNotContainsString("\$_GET['semester']", $view);
        $this->assertStringNotContainsString('Ganjil 2025/2026', $view, 'Pilihan semester contoh sudah dihapus');
    }

    private function assertRingkasan(string $rata, string $tercepat, string $terlama, string $html): void
    {
        foreach (compact('rata', 'tercepat', 'terlama') as $kunci => $nilai) {
            $this->assertStringContainsString('data-ringkasan="' . $kunci . '">' . $nilai . '<', $html);
        }
    }

    private function masuk(array $roles, string $email = ''): void
    {
        session()->set('user_session', ['id' => 1, 'username' => 'uji', 'nama' => 'Uji', 'email' => $email, 'roles' => $roles]);
    }

    /** @return string|Response */
    private function buka(array $get = [])
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/masa_studi'), null, new UserAgent());
        $request->setGlobal('get', $get);
        $controller = new MasaStudiController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->index();
    }

    private function tambah(string $npm, string $nama, ?int $prodiSk, int $prodiMhs, int $angkatan, string $semester, ?string $tanggal): void
    {
        $db = \Config\Database::connect();
        $db->table('mahasiswa')->insert(['npm' => $npm, 'nama' => $nama, 'id_prodi' => $prodiMhs, 'angkatan' => $angkatan]);
        $db->table('mahasiswa_terplot_sk_yudisium')->insert([
            'npm' => $npm, 'nama' => $nama, 'status' => 'baru', 'id_prodi' => $prodiSk, 'kode_semester' => $semester, 'tanggal_sk_yudisium' => $tanggal,
        ]);
    }

    private function hapusTabel(): void
    {
        $forge = \Config\Database::forge();
        foreach (array_keys(self::KOLOM) as $tabel) {
            $forge->dropTable($tabel, true);
        }
        \Config\Database::connect()->resetDataCache();
    }
}
