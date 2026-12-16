<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\DataTambahanController;
use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Database\Migrations\AddLinkedinToPendaftaranWisuda;
use App\Models\PendaftaranWisudaModel;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-32 - LinkedIn (opsional) sebagai isian Biodata Wisuda.
 *
 * @internal
 */
final class BiodataLinkedinTest extends CIUnitTestCase
{
    private const NPM = '2099000601';

    private const TABLES = ['pendaftaran_wisuda', 'mahasiswa_terplot_sk_yudisium', 'jawaban_tracer_studi_awal'];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-130000_AddLinkedinToPendaftaranWisuda.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        // pendaftaran_wisuda sengaja TANPA kolom linkedin; kolom ditambahkan oleh migrasi.
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'no_hp' => $vc(20),
            'status_biodata' => $vc(20), 'status_verifikasi' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        (new AddLinkedinToPendaftaranWisuda(\Config\Database::forge()))->up();

        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $id, 'npm' => $vc(20)]);

        $db = \Config\Database::connect();

        // Skema sama dengan PendaftaranWisudaTest; tanpa semester aktif -> tahun berjalan dipakai.
        if (! $db->tableExists('semester_graduate')) {
            $forge->addField([
                'kode'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'nama'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'SELESAI'],
                'created_at' => $dt,
                'updated_at' => $dt,
            ]);
            $forge->addKey('kode', true);
            $forge->createTable('semester_graduate', true);
        }

        $db->resetDataCache();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'nama' => 'Andi Pratama', 'kode_semester' => '2026-1']);
        $db->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);

        session()->set('user_session', ['id' => self::NPM, 'npm' => self::NPM, 'nama' => 'Andi Pratama', 'roles' => ['mahasiswa']]);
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

    public function testMigrasiMenambahkanKolomLinkedinSecaraIdempoten(): void
    {
        $db = \Config\Database::connect();
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('linkedin', 'pendaftaran_wisuda'));

        (new AddLinkedinToPendaftaranWisuda(\Config\Database::forge()))->up();
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('linkedin', 'pendaftaran_wisuda'));

        $this->assertContains('linkedin', (new PendaftaranWisudaModel())->allowedFields);
    }

    public function testBiodataDitolakBilaLinkedinTidakValid(): void
    {
        $this->controller([
            'from_biodata' => '1',
            'nama'         => 'Andi Pratama',
            'nik'          => '3171234567890001',
            'tempatLahir'  => 'Jakarta',
            'tanggalLahir' => '2002-05-10',
            'jenisKelamin' => 'Laki-laki',
            'alamat'       => 'Jl. Letjen Suprapto No. 1, Jakarta Pusat',
            'noHp'         => '081234567890',
            'email'        => 'andi@gmail.com',
            'linkedin'     => 'https://facebook.com/andi',
        ])->submit();

        $flash = session()->getFlashdata('message');
        $this->assertSame('LinkedIn Tidak Valid', $flash['title'] ?? null, (string) ($flash['text'] ?? ''));
        $this->assertSame(0, \Config\Database::connect()->table('pendaftaran_wisuda')->countAllResults());
    }

    public function testSubmitMenyimpanLinkedinYangSudahDinormalisasi(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/PendaftaranWisudaController.php');

        $this->assertStringContainsString("validateLinkedin((string) \$this->request->getPost('linkedin'), false)", $source);
        $this->assertStringContainsString("fieldExists('linkedin', 'pendaftaran_wisuda')", $source);
        $this->assertStringContainsString("\$dataSimpan['linkedin']", $source);
    }

    public function testLinkedinTampilDiFormRingkasanDanDetailStaf(): void
    {
        $formMahasiswa = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/mahasiswa/biodata_wisuda.php');
        $this->assertStringContainsString('name="linkedin"', $formMahasiswa);
        $this->assertStringContainsString("\$pendaftaran['linkedin']", $formMahasiswa);

        $detailStaf = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/biodata_wisuda.php');
        $this->assertStringContainsString('id="detailLinkedin"', $detailStaf);
        $this->assertStringContainsString("'linkedin'         => \$p['linkedin']", $detailStaf);
    }

    public function testLinkedinTersediaSebagaiKolomEksporBiodata(): void
    {
        $kolom = PendaftaranWisudaController::biodataExportColumns();

        $this->assertArrayHasKey('linkedin', $kolom);
        $this->assertSame('LinkedIn', $kolom['linkedin']['label']);
        $this->assertFalse($kolom['linkedin']['default']);
    }

    public function testDataTambahanMengambilLinkedinDariBiodataBilaBelumDiisi(): void
    {
        $biodata = ['linkedin' => 'https://www.linkedin.com/in/andi-pratama'];

        $this->assertSame(
            'https://www.linkedin.com/in/andi-pratama',
            DataTambahanController::prefill(null, null, $biodata)['linkedin']
        );
        $this->assertSame(
            'https://www.linkedin.com/in/andi-baru',
            DataTambahanController::prefill(['linkedin' => 'https://www.linkedin.com/in/andi-baru'], null, $biodata)['linkedin'],
            'Data tambahan yang sudah diisi tetap diutamakan'
        );
    }

    private function controller(array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/biodata_wisuda'), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new PendaftaranWisudaController();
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
