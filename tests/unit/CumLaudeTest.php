<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\CumLaudeController;
use App\Libraries\AccessControl;
use App\Libraries\CumLaude;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-66 - Prediksi Wisudawan Cumlaude:
 * IPK >= 3,51, jenis pendaftaran peserta didik baru, masa studi <= 4 tahun;
 * Staf melihat semua prodi, Prodi hanya melihat prodinya sendiri.
 *
 * @internal
 */
final class CumLaudeTest extends CIUnitTestCase
{
    private const TABLES = [
        'pendaftaran_wisuda',
        'mahasiswa_terplot_sk_yudisium',
        'mahasiswa',
        'program_studi',
        'semester_graduate',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $t) {
            $forge->dropTable($t, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static fn (int $len = 150): array => ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        $in = ['type' => 'INT', 'constraint' => 11, 'null' => true];
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('program_studi', ['id' => $id, 'nama' => $vc(100), 'inisial' => $vc(20), 'email' => $vc(100)]);
        $this->buatTabel('semester_graduate', [
            'id' => $id, 'kode' => $vc(20), 'nama' => $vc(100), 'status' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa', ['id' => $id, 'npm' => $vc(20), 'id_prodi' => $in, 'angkatan' => $in]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(150), 'status' => $vc(30),
            'id_prodi' => $in, 'kode_semester' => $vc(20), 'tanggal_sk_yudisium' => $vc(20),
        ]);
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(150), 'prodi' => $vc(100),
            'ipk' => $vc(10), 'kode_semester' => $vc(20),
            'status_wisudawan' => $vc(30), 'tanggal_wisuda' => $vc(20),
        ]);

        $db = \Config\Database::connect();
        $db->table('program_studi')->insertBatch([
            ['id' => 1, 'nama' => 'Teknik Informatika', 'inisial' => 'TI'],
            ['id' => 2, 'nama' => 'Perpustakaan dan Sains Informasi', 'inisial' => 'PdSI'],
        ]);
        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => 'Ganjil 2026/2027', 'status' => 'NONAKTIF'],
            ['kode' => '2026-2', 'nama' => 'Genap 2026/2027', 'status' => 'AKTIF'],
        ]);

        // Seed 6 kandidat:
        // 1. Andi (TI) - IPK 3.85, baru, 3 thn 11 bln (47 bln) -> CUM LAUDE
        // 2. Citra (PdSI) - IPK 3.51 (pas batas), baru, 4 thn 0 bln (48 bln) -> CUM LAUDE
        // 3. Budi (TI) - IPK 3.50 (< 3.51) -> TIDAK
        // 4. Dodi (TI) - IPK 3.90, transfer -> TIDAK
        // 5. Eka (TI) - IPK 3.92, baru, 4 thn 1 bln (49 bln) -> TIDAK
        // 6. Fani (TI) - IPK 3.95, baru, 3 thn 10 bln, tapi belum wisudawan -> TIDAK
        $data = [
            ['1402022001', 'Andi Pratama', 1, 'Teknik Informatika', 2022, 'baru', '2026-08-15', '3.85', 'DISETUJUI'],
            ['1502022002', 'Citra Kirana', 2, 'Perpustakaan dan Sains Informasi', 2022, 'baru', '2026-09-01', '3.51', 'DISETUJUI'],
            ['1402022003', 'Budi Santoso', 1, 'Teknik Informatika', 2022, 'baru', '2026-08-15', '3.50', 'DISETUJUI'],
            ['1402022004', 'Dodi Transfer', 1, 'Teknik Informatika', 2022, 'transfer', '2026-08-15', '3.90', 'DISETUJUI'],
            ['1402022005', 'Eka Lama', 1, 'Teknik Informatika', 2022, 'baru', '2026-10-05', '3.92', 'DISETUJUI'],
            ['1402022006', 'Fani Calon', 1, 'Teknik Informatika', 2022, 'baru', '2026-07-20', '3.95', 'MENUNGGU'],
        ];

        foreach ($data as [$npm, $nama, $idProdi, $namaProdi, $angkatan, $status, $tglSk, $ipk, $stWis]) {
            $db->table('mahasiswa')->insert(['npm' => $npm, 'id_prodi' => $idProdi, 'angkatan' => $angkatan]);
            $db->table('mahasiswa_terplot_sk_yudisium')->insert([
                'npm'                 => $npm,
                'nama'                => $nama,
                'status'              => $status,
                'id_prodi'            => $idProdi,
                'kode_semester'       => '2026-2',
                'tanggal_sk_yudisium' => $tglSk,
            ]);
            $db->table('pendaftaran_wisuda')->insert([
                'npm'              => $npm,
                'nama'             => $nama,
                'prodi'            => $namaProdi,
                'ipk'              => $ipk,
                'kode_semester'    => '2026-2',
                'status_wisudawan' => $stWis,
                'tanggal_wisuda'   => '2026-12-20',
            ]);
        }
    }

    protected function tearDown(): void
    {
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $t) {
            $forge->dropTable($t, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testKriteriaCumLaudeMenyaringIpkJenisPendaftaranDanMasaStudi(): void
    {
        $daftar = CumLaude::daftar(null, '2026-2');

        $this->assertSame(['Andi Pratama', 'Citra Kirana'], array_column($daftar, 'nama'));
        $this->assertSame(3.85, $daftar[0]['ipk']);
        $this->assertSame(47, $daftar[0]['bulan']);
        $this->assertSame(3.51, $daftar[1]['ipk']);
        $this->assertSame(48, $daftar[1]['bulan']);
    }

    public function testStafMelihatSemuaProdiDanProdiHanyaMelihatProdinyaSendiri(): void
    {
        // RBAC
        foreach (['admin', 'tendik', 'staf', 'prodi', 'kaprodi'] as $role) {
            $this->assertTrue(AccessControl::canAccess('CumLaudeController', 'index', [$role]));
            $this->assertTrue(AccessControl::menuVisible('prediksi_cumlaude', [$role]));
        }
        foreach (['fakultas', 'mahasiswa', 'alumni', 'dosen'] as $role) {
            $this->assertFalse(AccessControl::canAccess('CumLaudeController', 'index', [$role]));
        }

        // Fakultas ditolak 403
        session()->set('user_session', ['id' => 1, 'nama' => 'Fakultas', 'roles' => ['fakultas']]);
        $resFak = $this->controller([])->index();
        $this->assertSame(403, $resFak->getStatusCode());

        // Staf melihat semua prodi (Andi TI & Citra PdSI)
        session()->set('user_session', ['id' => 2, 'nama' => 'Staf', 'roles' => ['tendik']]);
        $htmlStaf = $this->controller(['semester' => '2026-2'])->index();
        $this->assertIsString($htmlStaf);
        $this->assertStringContainsString('Prediksi Wisudawan Cumlaude', $htmlStaf);
        $this->assertStringContainsString('Andi Pratama', $htmlStaf);
        $this->assertStringContainsString('Citra Kirana', $htmlStaf);
        $this->assertStringNotContainsString('Budi Santoso', $htmlStaf);
        $this->assertStringNotContainsString('Dodi Transfer', $htmlStaf);
        $this->assertStringNotContainsString('Eka Lama', $htmlStaf);
        $this->assertStringNotContainsString('Fani Calon', $htmlStaf);

        // Prodi TI hanya melihat Andi meski meminta ?prodi=2 di URL
        session()->set('user_session', [
            'id'       => 3,
            'username' => 'ti.yarsi',
            'nama'     => 'Kaprodi TI',
            'prodi'    => 'TI',
            'roles'    => ['prodi'],
        ]);
        $htmlProdi = $this->controller(['semester' => '2026-2', 'prodi' => '2'])->index();
        $this->assertIsString($htmlProdi);
        $this->assertStringContainsString('Andi Pratama', $htmlProdi);
        $this->assertStringNotContainsString('Citra Kirana', $htmlProdi);
    }

    public function testFilterCumLaudePerSemesterUntukStafDanProdi(): void
    {
        $db = \Config\Database::connect();
        // Tambah 2 wisudawan cum laude pada semester 2026-1 (1 TI, 1 PdSI)
        $extra = [
            ['1402022011', 'Gita TI Ganjil', 1, 'Teknik Informatika', 2022, '2026-02-15', '3.75'],
            ['1502022012', 'Hana PdSI Ganjil', 2, 'Perpustakaan dan Sains Informasi', 2022, '2026-02-15', '3.80'],
        ];
        foreach ($extra as [$npm, $nama, $idProdi, $namaProdi, $angkatan, $tglSk, $ipk]) {
            $db->table('mahasiswa')->insert(['npm' => $npm, 'id_prodi' => $idProdi, 'angkatan' => $angkatan]);
            $db->table('mahasiswa_terplot_sk_yudisium')->insert([
                'npm'                 => $npm,
                'nama'                => $nama,
                'status'              => 'baru',
                'id_prodi'            => $idProdi,
                'kode_semester'       => '2026-1',
                'tanggal_sk_yudisium' => $tglSk,
            ]);
            $db->table('pendaftaran_wisuda')->insert([
                'npm'              => $npm,
                'nama'             => $nama,
                'prodi'            => $namaProdi,
                'ipk'              => $ipk,
                'kode_semester'    => '2026-1',
                'status_wisudawan' => 'DISETUJUI',
                'tanggal_wisuda'   => '2026-05-20',
            ]);
        }

        // AC 1: Staf memfilter semester 2026-1, 2026-2, dan SEMUA
        session()->set('user_session', ['id' => 2, 'nama' => 'Staf', 'roles' => ['tendik']]);

        $htmlStafGanjil = $this->controller(['semester' => '2026-1'])->index();
        $this->assertStringContainsString('Hana PdSI Ganjil', $htmlStafGanjil);
        $this->assertStringContainsString('Gita TI Ganjil', $htmlStafGanjil);
        $this->assertStringNotContainsString('Andi Pratama', $htmlStafGanjil);
        $this->assertStringNotContainsString('Citra Kirana', $htmlStafGanjil);

        $htmlStafGenap = $this->controller(['semester' => '2026-2'])->index();
        $this->assertStringContainsString('Andi Pratama', $htmlStafGenap);
        $this->assertStringContainsString('Citra Kirana', $htmlStafGenap);
        $this->assertStringNotContainsString('Gita TI Ganjil', $htmlStafGenap);
        $this->assertStringNotContainsString('Hana PdSI Ganjil', $htmlStafGenap);

        $semua = CumLaude::daftar(null, 'SEMUA');
        $this->assertSame(['Andi Pratama', 'Hana PdSI Ganjil', 'Gita TI Ganjil', 'Citra Kirana'], array_column($semua, 'nama'));

        // AC 2: Prodi TI memfilter semester 2026-1, 2026-2, dan SEMUA (tetap hanya prodi TI)
        session()->set('user_session', [
            'id'       => 3,
            'username' => 'ti.yarsi',
            'nama'     => 'Kaprodi TI',
            'prodi'    => 'TI',
            'roles'    => ['prodi'],
        ]);

        $htmlProdiGanjil = $this->controller(['semester' => '2026-1'])->index();
        $this->assertStringContainsString('Gita TI Ganjil', $htmlProdiGanjil);
        $this->assertStringNotContainsString('Hana PdSI Ganjil', $htmlProdiGanjil);
        $this->assertStringNotContainsString('Andi Pratama', $htmlProdiGanjil);

        $htmlProdiGenap = $this->controller(['semester' => '2026-2'])->index();
        $this->assertStringContainsString('Andi Pratama', $htmlProdiGenap);
        $this->assertStringNotContainsString('Gita TI Ganjil', $htmlProdiGenap);
        $this->assertStringNotContainsString('Citra Kirana', $htmlProdiGenap);

        $htmlProdiSemua = $this->controller(['semester' => 'SEMUA'])->index();
        $this->assertStringContainsString('Andi Pratama', $htmlProdiSemua);
        $this->assertStringContainsString('Gita TI Ganjil', $htmlProdiSemua);
        $this->assertStringNotContainsString('Hana PdSI Ganjil', $htmlProdiSemua);
        $this->assertStringNotContainsString('Citra Kirana', $htmlProdiSemua);
    }

    private function controller(array $get): CumLaudeController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/prediksi_cumlaude'), null, new UserAgent());
        $request->setMethod('get');
        $request->setGlobal('get', $get);

        $controller = new CumLaudeController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function buatTabel(string $nama, array $fields): void
    {
        $forge = \Config\Database::forge();
        $forge->addField($fields);
        $forge->addKey('id', true);
        $forge->createTable($nama, true);
    }
}
