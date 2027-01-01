<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\WisudawanTerbaikController;
use App\Libraries\AccessControl;
use App\Libraries\WisudawanTerbaik;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-64 - Prediksi / Daftar Wisudawan Terbaik per Program Studi:
 * IPK tertinggi, peserta didik baru, masa studi <= 4 tahun, menangani IPK sama,
 * Staf melihat semua prodi, Prodi hanya melihat prodinya sendiri.
 *
 * @internal
 */
final class WisudawanTerbaikTest extends CIUnitTestCase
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

        // Seed kandidat semester 2026-2:
        // Prodi TI (id=1):
        // - Andi: IPK 3.90, baru, 47 bln -> TERBAIK TI (IPK sama, lebih cepat)
        // - Bella: IPK 3.90, baru, 48 bln (pas 4 thn) -> TERBAIK TI (IPK sama)
        // - Candra: IPK 3.80, baru, 46 bln -> kalah IPK
        // - Dodi: IPK 3.98, transfer -> DITOLAK (bukan peserta didik baru)
        // - Eka: IPK 3.99, baru, 49 bln (> 4 thn) -> DITOLAK (masa studi > 4 tahun)
        // Prodi PdSI (id=2):
        // - Farah: IPK 3.48, baru, 47 bln -> TERBAIK PdSI (tunggal)
        // - Gilang: IPK 3.40, baru, 46 bln -> kalah IPK
        $data = [
            ['1402022001', 'Andi Cepat', 1, 'Teknik Informatika', 2022, 'baru', '2026-08-15', '3.90', '2026-2', 'DISETUJUI'],
            ['1402022002', 'Bella PasEmpat', 1, 'Teknik Informatika', 2022, 'baru', '2026-09-01', '3.90', '2026-2', 'DISETUJUI'],
            ['1402022003', 'Candra Kedua', 1, 'Teknik Informatika', 2022, 'baru', '2026-07-15', '3.80', '2026-2', 'DISETUJUI'],
            ['1402022004', 'Dodi Transfer', 1, 'Teknik Informatika', 2022, 'transfer', '2026-08-15', '3.98', '2026-2', 'DISETUJUI'],
            ['1402022005', 'Eka LebihEmpat', 1, 'Teknik Informatika', 2022, 'baru', '2026-10-05', '3.99', '2026-2', 'DISETUJUI'],
            ['1502022006', 'Farah PdSI', 2, 'Perpustakaan dan Sains Informasi', 2022, 'baru', '2026-08-10', '3.48', '2026-2', 'DISETUJUI'],
            ['1502022007', 'Gilang PdSI', 2, 'Perpustakaan dan Sains Informasi', 2022, 'baru', '2026-07-10', '3.40', '2026-2', 'DISETUJUI'],
            // Semester 2026-1 (untuk uji filter semester)
            ['1402022011', 'Hendra Ganjil', 1, 'Teknik Informatika', 2022, 'baru', '2026-02-15', '3.88', '2026-1', 'DISETUJUI'],
        ];

        foreach ($data as [$npm, $nama, $idProdi, $namaProdi, $angkatan, $status, $tglSk, $ipk, $sem, $stWis]) {
            $db->table('mahasiswa')->insert(['npm' => $npm, 'id_prodi' => $idProdi, 'angkatan' => $angkatan]);
            $db->table('mahasiswa_terplot_sk_yudisium')->insert([
                'npm'                 => $npm,
                'nama'                => $nama,
                'status'              => $status,
                'id_prodi'            => $idProdi,
                'kode_semester'       => $sem,
                'tanggal_sk_yudisium' => $tglSk,
            ]);
            $db->table('pendaftaran_wisuda')->insert([
                'npm'              => $npm,
                'nama'             => $nama,
                'prodi'            => $namaProdi,
                'ipk'              => $ipk,
                'kode_semester'    => $sem,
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

    public function testAturanWisudawanTerbaikMenanganiIpkSamaTransferDanMasaStudi(): void
    {
        $daftar = WisudawanTerbaik::daftar(null, '2026-2');

        // Urut prodi A-Z: PdSI (Farah), lalu TI (Andi 47 bln, Bella 48 bln)
        $this->assertSame(['Farah PdSI', 'Andi Cepat', 'Bella PasEmpat'], array_column($daftar, 'nama'));
        $this->assertFalse($daftar[0]['ipk_sama']);
        $this->assertSame(3.48, $daftar[0]['ipk']);

        $this->assertTrue($daftar[1]['ipk_sama']);
        $this->assertSame(3.90, $daftar[1]['ipk']);
        $this->assertSame(47, $daftar[1]['bulan']);

        $this->assertTrue($daftar[2]['ipk_sama']);
        $this->assertSame(3.90, $daftar[2]['ipk']);
        $this->assertSame(48, $daftar[2]['bulan']);
    }

    public function testStafMelihatSemuaProdiDanProdiHanyaMelihatProdinyaSendiri(): void
    {
        foreach (['admin', 'tendik', 'staf', 'prodi', 'kaprodi'] as $role) {
            $this->assertTrue(AccessControl::canAccess('WisudawanTerbaikController', 'index', [$role]));
            $this->assertTrue(AccessControl::menuVisible('wisudawan_terbaik', [$role]));
        }
        foreach (['fakultas', 'mahasiswa', 'alumni', 'dosen'] as $role) {
            $this->assertFalse(AccessControl::canAccess('WisudawanTerbaikController', 'index', [$role]));
        }

        // Fakultas ditolak 403
        session()->set('user_session', ['id' => 1, 'nama' => 'Fakultas', 'roles' => ['fakultas']]);
        $this->assertSame(403, $this->controller([])->index()->getStatusCode());

        // Staf melihat semua prodi pada 2026-2
        session()->set('user_session', ['id' => 2, 'nama' => 'Staf', 'roles' => ['tendik']]);
        $htmlStaf = $this->controller(['semester' => '2026-2'])->index();
        $this->assertIsString($htmlStaf);
        $this->assertStringContainsString('Prediksi Wisudawan Terbaik', $htmlStaf);
        $this->assertStringContainsString('Andi Cepat', $htmlStaf);
        $this->assertStringContainsString('Bella PasEmpat', $htmlStaf);
        $this->assertStringContainsString('Farah PdSI', $htmlStaf);
        $this->assertStringContainsString('IPK Sama', $htmlStaf);
        $this->assertStringNotContainsString('Dodi Transfer', $htmlStaf);
        $this->assertStringNotContainsString('Eka LebihEmpat', $htmlStaf);
        $this->assertStringNotContainsString('Candra Kedua', $htmlStaf);
        $this->assertStringNotContainsString('Hendra Ganjil', $htmlStaf);

        // Staf filter semester 2026-1 -> hanya Hendra Ganjil
        $htmlGanjil = $this->controller(['semester' => '2026-1'])->index();
        $this->assertStringContainsString('Hendra Ganjil', $htmlGanjil);
        $this->assertStringNotContainsString('Andi Cepat', $htmlGanjil);

        // Prodi TI hanya melihat kandidat TI meski meminta ?prodi=2
        session()->set('user_session', [
            'id'       => 3,
            'username' => 'ti.yarsi',
            'nama'     => 'Kaprodi TI',
            'prodi'    => 'TI',
            'roles'    => ['prodi'],
        ]);
        $htmlProdi = $this->controller(['semester' => '2026-2', 'prodi' => '2'])->index();
        $this->assertIsString($htmlProdi);
        $this->assertStringContainsString('Andi Cepat', $htmlProdi);
        $this->assertStringContainsString('Bella PasEmpat', $htmlProdi);
        $this->assertStringNotContainsString('Farah PdSI', $htmlProdi);
    }

    private function controller(array $get): WisudawanTerbaikController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/wisudawan_terbaik'), null, new UserAgent());
        $request->setMethod('get');
        $request->setGlobal('get', $get);

        $controller = new WisudawanTerbaikController();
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
