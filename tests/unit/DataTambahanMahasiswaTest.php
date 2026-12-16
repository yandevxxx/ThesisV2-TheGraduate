<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\DataTambahanController;
use App\Controllers\TheGraduateWeb\SklController;
use App\Database\Migrations\CreateDataTambahanMahasiswaTable;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use ReflectionMethod;

/**
 * B-32 - Isi dan perbarui data tambahan (HP, LinkedIn, Gmail).
 *
 * @internal
 */
final class DataTambahanMahasiswaTest extends CIUnitTestCase
{
    private const NPM = '2099000501';

    private const TABLES = [
        'data_tambahan_mahasiswa', 'pengajuan_skl', 'pendaftaran_wisuda',
        'mahasiswa_terplot_sk_yudisium', 'jawaban_tracer_studi_awal',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'status' => $vc(20),
            'file_skl' => $vc(255), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'no_hp' => $vc(20),
            'status_biodata' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $id, 'npm' => $vc(20)]);

        $db = \Config\Database::connect();
        $db->resetDataCache();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'nama' => 'Rina Kartika', 'kode_semester' => '2026-1']);
        $db->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Rina Kartika', 'email' => 'rina.biodata@gmail.com', 'no_hp' => '081211112222', 'status_biodata' => 'DISETUJUI',
        ]);
        $db->table('pengajuan_skl')->insert([
            'npm' => self::NPM, 'nama' => 'Rina Kartika', 'email' => 'rina.skl@gmail.com', 'status' => 'disetujui',
        ]);

        $this->login(['mahasiswa']);
    }

    protected function tearDown(): void
    {
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    /**
     * @dataProvider noHpProvider
     */
    public function testValidasiNomorHpIndonesia(string $input, ?string $hasil): void
    {
        $cek = GraduateInputValidator::validateNoHpIndonesia($input, true);

        $this->assertSame($hasil !== null, $cek['valid'], $input);
        if ($hasil !== null) {
            $this->assertSame($hasil, $cek['value']);
        }
    }

    public function noHpProvider(): array
    {
        return [
            '08 biasa'          => ['081234567890', '081234567890'],
            '+62 dengan spasi'  => ['+62 812-3456-7890', '081234567890'],
            '62 tanpa plus'     => ['6281234567890', '081234567890'],
            'minimal 10 digit'  => ['0812345678', '0812345678'],
            'kosong'            => ['', null],
            'terlalu pendek'    => ['081234567', null],
            'terlalu panjang'   => ['0812345678901234', null],
            'telepon rumah'     => ['0215551234', null],
            'huruf'             => ['08123abc890', null],
            'kode negara lain'  => ['+6591234567', null],
        ];
    }

    /**
     * @dataProvider linkedinProvider
     */
    public function testValidasiLinkedin(string $input, ?string $hasil): void
    {
        $cek = GraduateInputValidator::validateLinkedin($input, false);

        $this->assertSame($hasil !== null, $cek['valid'], $input);
        if ($hasil !== null) {
            $this->assertSame($hasil, $cek['value']);
        }
    }

    public function linkedinProvider(): array
    {
        return [
            'kosong (opsional)'   => ['', ''],
            'url lengkap'         => ['https://www.linkedin.com/in/rina-kartika/', 'https://www.linkedin.com/in/rina-kartika'],
            'tanpa skema'         => ['linkedin.com/in/rina-kartika', 'https://www.linkedin.com/in/rina-kartika'],
            'subdomain negara'    => ['https://id.linkedin.com/in/rina_k?trk=x', 'https://www.linkedin.com/in/rina_k'],
            'bukan profil'        => ['https://www.linkedin.com/company/yarsi', null],
            'domain lain'         => ['https://linkedin.com.evil.test/in/rina', null],
            'javascript'          => ['javascript:alert(1)', null],
        ];
    }

    public function testMigrasiIdempoten(): void
    {
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();
        $this->assertTrue(\Config\Database::connect()->tableExists('data_tambahan_mahasiswa'));
    }

    public function testIsianAwalDariDataTambahanLaluPengajuanSklLaluBiodata(): void
    {
        $biodata   = ['email' => 'rina.biodata@gmail.com', 'no_hp' => '081211112222'];
        $pengajuan = ['email' => 'rina.skl@gmail.com'];

        $awal = DataTambahanController::prefill(null, $pengajuan, $biodata);
        $this->assertSame('081211112222', $awal['no_hp']);
        $this->assertSame('rina.skl@gmail.com', $awal['email']);
        $this->assertSame('', $awal['linkedin']);

        $tersimpan = DataTambahanController::prefill(
            ['no_hp' => '081399998888', 'email' => 'rina.baru@gmail.com', 'linkedin' => 'https://www.linkedin.com/in/rina'],
            $pengajuan,
            $biodata
        );
        $this->assertSame('081399998888', $tersimpan['no_hp']);
        $this->assertSame('rina.baru@gmail.com', $tersimpan['email']);
        $this->assertSame('https://www.linkedin.com/in/rina', $tersimpan['linkedin']);
    }

    public function testSimpanMenormalisasiDanMemperbaruiGmailSkl(): void
    {
        $response = $this->controller('post', [
            'no_hp' => '+62 813-9999-8888', 'email_notifikasi' => ' rina.baru@gmail.com ', 'linkedin' => 'linkedin.com/in/rina-kartika',
        ])->simpan();

        $this->assertStringContainsString('graduate/skl', $response->getHeaderLine('Location'), 'Kembali ke halaman SKL');
        $this->assertSame('Data Tambahan Tersimpan', session()->getFlashdata('message')['title'] ?? null);

        $db  = \Config\Database::connect();
        $row = $db->table('data_tambahan_mahasiswa')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('081399998888', $row['no_hp']);
        $this->assertSame('rina.baru@gmail.com', $row['email']);
        $this->assertSame('https://www.linkedin.com/in/rina-kartika', $row['linkedin']);

        $skl = $db->table('pengajuan_skl')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('rina.baru@gmail.com', $skl['email'], 'Gmail pengajuan SKL (B-21b) ikut diperbarui');

        // Perbarui lagi: tidak membuat baris baru, LinkedIn boleh dikosongkan.
        $this->controller('post', ['no_hp' => '081277776666', 'email_notifikasi' => 'rina.lagi@gmail.com', 'linkedin' => ''])->simpan();
        $this->assertSame(1, $db->table('data_tambahan_mahasiswa')->countAllResults());
        $row = $db->table('data_tambahan_mahasiswa')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('081277776666', $row['no_hp']);
        $this->assertNull($row['linkedin']);
    }

    /**
     * @dataProvider inputTidakValidProvider
     */
    public function testSimpanDitolakBilaFormatTidakValid(array $post, string $judul): void
    {
        $response = $this->controller('post', $post + ['no_hp' => '081234567890', 'email_notifikasi' => 'rina@gmail.com', 'linkedin' => ''])->simpan();

        $this->assertStringContainsString('graduate/skl', $response->getHeaderLine('Location'));
        $this->assertSame($judul, session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('data_tambahan_mahasiswa')->countAllResults());
    }

    public function inputTidakValidProvider(): array
    {
        return [
            'hp bukan indonesia' => [['no_hp' => '+6591234567'], 'Nomor HP Tidak Valid'],
            'hp kosong'          => [['no_hp' => ''], 'Nomor HP Tidak Valid'],
            'email rusak'        => [['email_notifikasi' => 'rina@'], 'Email Tidak Valid'],
            'linkedin salah'     => [['linkedin' => 'https://facebook.com/rina'], 'LinkedIn Tidak Valid'],
        ];
    }

    public function testMahasiswaBelumTerplotDiblokir(): void
    {
        \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')->truncate();

        $this->controller('post', ['no_hp' => '081234567890', 'email_notifikasi' => 'rina@gmail.com'])->simpan();
        $this->assertSame(0, \Config\Database::connect()->table('data_tambahan_mahasiswa')->countAllResults());
    }

    public function testAlumniDapatMemperbaruiDataTambahan(): void
    {
        \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')->truncate();
        $this->login(['alumni']);

        $this->controller('post', ['no_hp' => '081234567890', 'email_notifikasi' => 'rina.alumni@gmail.com'])->simpan();
        $row = \Config\Database::connect()->table('data_tambahan_mahasiswa')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('rina.alumni@gmail.com', $row['email'] ?? null);
    }

    public function testRbacHanyaMahasiswaDanAlumniTanpaHalamanTerpisah(): void
    {
        $this->assertTrue(AccessControl::canAccess('DataTambahanController', 'simpan', ['mahasiswa']));
        $this->assertTrue(AccessControl::canAccess('DataTambahanController', 'simpan', ['alumni']));
        $this->assertFalse(AccessControl::canAccess('DataTambahanController', 'simpan', ['dosen']));
        $this->assertFalse(AccessControl::canAccess('DataTambahanController', 'simpan', ['tendik']));

        // Tidak ada menu/halaman terpisah: data tambahan diisi di halaman SKL.
        $this->assertFalse(method_exists(DataTambahanController::class, 'index'));
        $this->assertStringNotContainsString("get('data_tambahan'", (string) file_get_contents(APPPATH . 'Config/Routes.php'));
        $this->assertStringNotContainsString('data_tambahan', (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/mahasiswa/sidebar.php'));

        $this->login(['dosen']);
        $response = $this->controller('post', ['no_hp' => '081234567890', 'email_notifikasi' => 'x@gmail.com'])->simpan();
        $this->assertSame(403, $response->getStatusCode());
    }

    public function testNotifikasiMengutamakanGmailDataTambahan(): void
    {
        $this->controller('post', ['no_hp' => '081234567890', 'email_notifikasi' => 'rina.utama@gmail.com'])->simpan();

        $cari = new ReflectionMethod(SklController::class, 'cariEmailMahasiswa');
        $cari->setAccessible(true);

        $this->assertSame(
            'rina.utama@gmail.com',
            $cari->invoke(new SklController(), self::NPM, ['npm' => self::NPM, 'email' => 'lama@gmail.com'])
        );
    }

    public function testKontakTampilDiHalamanStaf(): void
    {
        $html = view('The-Graduate-Web/admin_tendik/_kontak_data_tambahan', [
            'm'            => ['email' => 'rina.biodata@gmail.com'],
            'dataTambahan' => ['email' => 'rina.baru@gmail.com', 'no_hp' => '081399998888', 'linkedin' => 'https://www.linkedin.com/in/rina'],
        ]);
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('rina.baru@gmail.com', $decoded);
        $this->assertStringNotContainsString('rina.biodata@gmail.com', $decoded);
        $this->assertStringContainsString('081399998888', $decoded);
        $this->assertStringContainsString('https://www.linkedin.com/in/rina', $decoded);

        $kosong = view('The-Graduate-Web/admin_tendik/_kontak_data_tambahan', ['m' => ['email' => 'x@gmail.com'], 'dataTambahan' => null]);
        $this->assertStringContainsString('Data tambahan belum diisi', $kosong);
    }

    private function login(array $roles): void
    {
        session()->set('user_session', ['id' => self::NPM, 'npm' => self::NPM, 'nama' => 'Rina Kartika', 'roles' => $roles]);
    }

    private function controller(string $method, array $post): DataTambahanController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/data_tambahan'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);

        $controller = new DataTambahanController();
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
