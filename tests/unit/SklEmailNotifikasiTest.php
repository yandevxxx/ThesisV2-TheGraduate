<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\SklController;
use App\Database\Migrations\AddEmailToPengajuanSkl;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use ReflectionMethod;

/**
 * B-52 - Notifikasi email SKL siap diunduh, dikirim ke Gmail yang diisi pada pengajuan SKL.
 *
 * @internal
 */
final class SklEmailNotifikasiTest extends CIUnitTestCase
{
    private const NPM = '2099000201';

    private const TABLES = [
        'pengajuan_skl', 'mahasiswa_terplot_sk_yudisium', 'jawaban_tracer_studi_awal',
        'pendaftaran_wisuda', 'persyaratan_skl', 'berkas_pengajuan_skl', 'data_tambahan_mahasiswa',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-090000_AddEmailToPengajuanSkl.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        // pengajuan_skl sengaja dibuat TANPA kolom email; kolom ditambahkan oleh migrasi B-52.
        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'id_prodi' => ['type' => 'INT', 'null' => true],
            'kode_semester' => $vc(20), 'status' => $vc(20), 'catatan' => ['type' => 'TEXT', 'null' => true],
            'no_surat' => $vc(100), 'file_skl' => $vc(255), 'tgl_terbit' => ['type' => 'DATE', 'null' => true],
            'dikirim_oleh' => ['type' => 'INT', 'null' => true], 'dikirim_pada' => $dt, 'diajukan_pada' => $dt,
            'diverifikasi_oleh' => ['type' => 'INT', 'null' => true], 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        (new AddEmailToPengajuanSkl(\Config\Database::forge()))->up();
        (new \App\Database\Migrations\CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();

        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'id_prodi' => ['type' => 'INT', 'null' => true],
            'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $id, 'npm' => $vc(20)]);
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'email' => $vc(), 'status_biodata' => $vc(20),
            'status_verifikasi' => $vc(20), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('persyaratan_skl', [
            'id' => $id, 'nama' => $vc(), 'status' => $vc(20), 'is_wajib' => ['type' => 'INT', 'null' => true],
            'urutan' => ['type' => 'INT', 'null' => true], 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('berkas_pengajuan_skl', [
            'id' => $id, 'pengajuan_id' => ['type' => 'INT', 'null' => true], 'npm' => $vc(20),
            'persyaratan_id' => ['type' => 'INT', 'null' => true], 'nama_persyaratan' => $vc(),
            'nama_file' => $vc(255), 'created_at' => $dt, 'updated_at' => $dt,
        ]);

        $db = \Config\Database::connect();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'nama' => 'Budi Santoso', 'kode_semester' => '2026-1']);
        $db->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'email' => 'budi.biodata@gmail.com', 'status_biodata' => 'DISETUJUI', 'status_verifikasi' => 'MENUNGGU',
        ]);

        session()->set('user_session', ['id' => self::NPM, 'npm' => self::NPM, 'nama' => 'Budi Santoso', 'roles' => ['mahasiswa']]);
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

    public function testMigrasiMenambahkanKolomEmailSecaraIdempoten(): void
    {
        $db = \Config\Database::connect();
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('email', 'pengajuan_skl'));

        $migrasi = new AddEmailToPengajuanSkl(\Config\Database::forge());
        $migrasi->up(); // dijalankan ulang tidak error
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('email', 'pengajuan_skl'));
    }

    public function testFormPengajuanMenampilkanIsianGmailYangTerisiDariBiodata(): void
    {
        $html = $this->controller('get', [])->index();

        $this->assertIsString($html);
        $this->assertStringContainsString('name="email_notifikasi"', $html);
        $this->assertStringContainsString('value="budi.biodata@gmail.com"', html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
    }

    /**
     * @dataProvider emailTidakValidProvider
     */
    public function testPengajuanDitolakBilaEmailKosongAtauTidakValid(string $email): void
    {
        $response = $this->controller('post', ['email_notifikasi' => $email, 'no_hp' => '081234567890'])->submit();

        $this->assertStringContainsString('graduate/skl', $response->getHeaderLine('Location'));
        $flash = session()->getFlashdata('message');
        $this->assertSame('Email Tidak Valid', $flash['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengajuan_skl')->countAllResults(), 'Pengajuan tidak boleh tersimpan');
    }

    public function emailTidakValidProvider(): array
    {
        return [
            'kosong'          => [''],
            'tanpa domain'    => ['budi@'],
            'bukan email'     => ['budi gmail com'],
            'terlalu panjang' => [str_repeat('a', 145) . '@gmail.com'],
        ];
    }

    public function testEmailPengajuanTersimpan(): void
    {
        $this->controller('post', ['email_notifikasi' => '  budi.notif@gmail.com ', 'no_hp' => '081234567890'])->submit();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row, 'Pengajuan harus tersimpan');
        $this->assertSame('budi.notif@gmail.com', $row['email']);
        $this->assertSame('menunggu', $row['status']);
    }

    /**
     * B-32: isian Gmail SKL diganti bagian Data Tambahan (HP baru, Gmail, LinkedIn).
     */
    public function testFormSklMenampilkanBagianDataTambahan(): void
    {
        $html = $this->controller('get', [])->index();

        $this->assertIsString($html);
        $this->assertStringContainsString('id="sectionDataTambahan"', $html);
        $this->assertStringContainsString('name="no_hp"', $html);
        $this->assertStringContainsString('name="linkedin"', $html);
        $this->assertStringNotContainsString('id="cardDataTambahan"', $html, 'Form pembaruan terpisah hanya muncul setelah SKL terkunci');
    }

    public function testPengajuanSklDitolakBilaNomorHpTidakValid(): void
    {
        $this->controller('post', ['email_notifikasi' => 'budi@gmail.com', 'no_hp' => '021555123'])->submit();

        $this->assertSame('Nomor HP Tidak Valid', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengajuan_skl')->countAllResults());
    }

    public function testPengajuanSklMenyimpanDataTambahan(): void
    {
        $this->controller('post', [
            'email_notifikasi' => 'budi.notif@gmail.com', 'no_hp' => '+62 812 3456 7890', 'linkedin' => 'linkedin.com/in/budi-santoso',
        ])->submit();

        $row = \Config\Database::connect()->table('data_tambahan_mahasiswa')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row);
        $this->assertSame('081234567890', $row['no_hp']);
        $this->assertSame('budi.notif@gmail.com', $row['email']);
        $this->assertSame('https://www.linkedin.com/in/budi-santoso', $row['linkedin']);
    }

    public function testSetelahSklTerkunciDataTambahanTetapBisaDiperbarui(): void
    {
        \Config\Database::connect()->table('pengajuan_skl')->insert([
            'npm' => self::NPM, 'nama' => 'Budi Santoso', 'email' => 'budi.lama@gmail.com', 'status' => 'proses',
        ]);

        $html = $this->controller('get', [])->index();

        $this->assertIsString($html);
        $this->assertStringContainsString('id="cardDataTambahan"', $html);
        $this->assertStringContainsString('graduate/data_tambahan', $html);
        $this->assertStringContainsString('value="budi.lama@gmail.com"', html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
    }

    public function testNotifikasiMemprioritaskanEmailPengajuanLaluBiodata(): void
    {
        $cari = new ReflectionMethod(SklController::class, 'cariEmailMahasiswa');
        $cari->setAccessible(true);
        $controller = new SklController();

        $this->assertSame(
            'budi.notif@gmail.com',
            $cari->invoke($controller, self::NPM, ['npm' => self::NPM, 'email' => 'budi.notif@gmail.com']),
            'Gmail pada pengajuan SKL menjadi tujuan utama'
        );
        $this->assertSame(
            'budi.biodata@gmail.com',
            $cari->invoke($controller, self::NPM, ['npm' => self::NPM, 'email' => null]),
            'Pengajuan lama tanpa email jatuh ke email biodata'
        );
        $this->assertSame(
            'budi.biodata@gmail.com',
            $cari->invoke($controller, self::NPM, ['npm' => self::NPM, 'email' => 'bukan-email']),
            'Email pengajuan yang rusak tidak dipakai'
        );
    }

    public function testKirimSklMeneruskanPengajuanKePencarianEmail(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/SklController.php');

        $this->assertStringContainsString('$this->cariEmailMahasiswa($npm, $pengajuan)', $source);
        $this->assertStringNotContainsString('->attach(', $source, 'Email hanya notifikasi, tanpa lampiran SKL');
    }

    private function controller(string $method, array $post): SklController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/skl'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);

        $controller = new SklController();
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
