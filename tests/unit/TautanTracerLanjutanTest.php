<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Controllers\TheGraduateWeb\TracerStudiController;
use App\Database\Migrations\AddTanggalWisudaToPendaftaranWisuda;
use App\Database\Migrations\CreatePengaturanGraduateTable;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use App\Models\PengaturanGraduateModel;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

/**
 * B-38 - Input tautan Google Form tracer studi lanjutan & penyertaan otomatis pada email notifikasi.
 *
 * @internal
 */
final class TautanTracerLanjutanTest extends CIUnitTestCase
{
    private const TABLES = [
        'pengaturan_graduate',
        'pendaftaran_wisuda',
    ];

    /** @var int */
    private $wisudawanId;

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-150000_AddTanggalWisudaToPendaftaranWisuda.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-160000_CreatePengaturanGraduateTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id   = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc   = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $text = ['type' => 'TEXT', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(150), 'prodi' => $vc(100),
            'kode_semester' => $vc(20), 'status_biodata' => $vc(20), 'status_berkas' => $vc(20),
            'status_verifikasi' => $vc(20), 'status_wisudawan' => $vc(30),
            'tgl_approval_wisudawan' => $dt, 'catatan_wisudawan' => $text,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        \Config\Database::connect()->resetDataCache();
        (new AddTanggalWisudaToPendaftaranWisuda(\Config\Database::forge()))->up();
        (new CreatePengaturanGraduateTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $db = \Config\Database::connect();
        $db->table('pendaftaran_wisuda')->insert([
            'npm'                    => '2099000381',
            'nama'                   => 'Alumni GForm',
            'email'                  => 'alumni.gform@gmail.com',
            'prodi'                  => 'Teknik Informatika',
            'kode_semester'          => '2026-2',
            'status_biodata'         => 'DISETUJUI',
            'status_berkas'          => 'DISETUJUI',
            'status_verifikasi'      => 'DISETUJUI',
            'status_wisudawan'       => 'DISETUJUI',
            'tanggal_wisuda'         => '2026-12-20',
            'tgl_approval_wisudawan' => '2026-12-03 10:00:00',
        ]);
        $this->wisudawanId = (int) $db->insertID();
    }

    protected function tearDown(): void
    {
        Services::resetSingle('email');
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testValidasiUrlGoogleForm(): void
    {
        $valid1 = GraduateInputValidator::validateGoogleFormUrl('https://forms.gle/AbCdEf123456');
        $this->assertTrue($valid1['valid']);
        $this->assertSame('https://forms.gle/AbCdEf123456', $valid1['value']);

        $valid2 = GraduateInputValidator::validateGoogleFormUrl('docs.google.com/forms/d/e/1FAIpQLScExample/viewform');
        $this->assertTrue($valid2['valid']);
        $this->assertSame('https://docs.google.com/forms/d/e/1FAIpQLScExample/viewform', $valid2['value']);

        foreach ([
            '',
            '   ',
            'https://evil.com/forms/d/e/123',
            'https://docs.google.com/spreadsheets/d/123',
            'javascript:alert(1)',
            'https://forms.gle/ab',
        ] as $bad) {
            $res = GraduateInputValidator::validateGoogleFormUrl($bad);
            $this->assertFalse($res['valid'], 'URL harus ditolak: ' . $bad);
        }
    }

    public function testStafDanProdiDapatSimpanDanPerbaruiTautanSementaraFakultasDitolak(): void
    {
        $this->assertTrue(AccessControl::canAccess('TracerStudiController', 'simpanTautanLanjutan', ['tendik']));
        $this->assertTrue(AccessControl::canAccess('TracerStudiController', 'simpanTautanLanjutan', ['prodi']));
        $this->assertFalse(AccessControl::canAccess('TracerStudiController', 'simpanTautanLanjutan', ['fakultas']));

        // Fakultas -> 403
        $this->setActor(['fakultas']);
        $resFak = $this->tracerController([
            'tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456',
        ])->simpanTautanLanjutan();
        $this->assertSame(403, $resFak->getStatusCode());

        // Staf simpan pertama kali
        $this->setActor(['tendik']);
        $this->tracerController([
            'tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456',
        ])->simpanTautanLanjutan();
        $this->assertSame('https://forms.gle/AbCdEf123456', (new PengaturanGraduateModel())->getTautanTracerLanjutan());

        // Prodi perbarui tautan
        $this->setActor(['prodi']);
        $this->tracerController([
            'tautan_tracer_lanjutan' => 'https://docs.google.com/forms/d/e/1FAIpQLScUpdated/viewform',
        ])->simpanTautanLanjutan();
        $this->assertSame(
            'https://docs.google.com/forms/d/e/1FAIpQLScUpdated/viewform',
            (new PengaturanGraduateModel())->getTautanTracerLanjutan()
        );
    }

    public function testEmailNotifikasiTracerLanjutanOtomatisMenyertakanTautanGoogleForm(): void
    {
        $url = 'https://docs.google.com/forms/d/e/1FAIpQLScTracerLanjutan/viewform';
        (new PengaturanGraduateModel())->setNilai(PengaturanGraduateModel::KEY_TAUTAN_TRACER_LANJUTAN, $url, 10);

        $this->setActor(['tendik']);
        $captured = $this->mockEmailService(true);

        $this->controller('graduate/mahasiswa_wisudawan/bulk_action', [
            'bulk_action' => 'kirim_tracer_lanjutan',
            'ids'         => [$this->wisudawanId],
        ])->bulkActionWisudawan();

        $this->assertSame(['alumni.gform@gmail.com'], $captured->recipients);
        $this->assertCount(1, $captured->messages);
        $this->assertStringContainsString($url, $captured->messages[0]);
        $this->assertStringContainsString('Isi Google Form Tracer Study Lanjutan', $captured->messages[0]);
    }

    private function setActor(array $roles): void
    {
        session()->set('user_session', [
            'id'       => 10,
            'akun_id'  => 10,
            'username' => 'penguji',
            'nama'     => 'Penguji',
            'roles'    => $roles,
        ]);
    }

    private function controller(string $path, array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/' . $path), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new PendaftaranWisudaController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function tracerController(array $post): TracerStudiController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/tracer_studi_lanjutan/tautan'), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new TracerStudiController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function mockEmailService(bool $sendReturn): object
    {
        $captured = (object) [
            'recipients' => [],
            'messages'   => [],
        ];

        $mock = new class($captured, $sendReturn) extends Email {
            private $captured;
            private $sendReturn;
            private $currentTo = null;
            private $currentMessage = null;

            public function __construct($captured, bool $sendReturn)
            {
                parent::__construct(config('Email'));
                $this->captured   = $captured;
                $this->sendReturn = $sendReturn;
            }

            public function clear($clearAttachments = false)
            {
                $this->currentTo = null;
                $this->currentMessage = null;
                return $this;
            }

            public function setFrom($from, $name = '', $returnPath = null)
            {
                return $this;
            }

            public function setTo($to)
            {
                $this->currentTo = $to;
                return $this;
            }

            public function setSubject($subject)
            {
                return $this;
            }

            public function setMessage($body)
            {
                $this->currentMessage = $body;
                return $this;
            }

            public function send($autoClear = true)
            {
                $this->captured->recipients[] = $this->currentTo;
                $this->captured->messages[]   = $this->currentMessage;
                return $this->sendReturn;
            }
        };

        Services::injectMock('email', $mock);

        return $captured;
    }

    private function buatTabel(string $nama, array $fields): void
    {
        $forge = \Config\Database::forge();
        $forge->addField($fields);
        $forge->addKey('id', true);
        $forge->createTable($nama, true);
    }
}
