<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\StatusIjazahController;
use App\Database\Migrations\AddPengingatTerakhirToStatusIjazah;
use App\Database\Migrations\CreateInfoPengambilanIjazahTable;
use App\Database\Migrations\CreateStatusIjazahTables;
use App\Libraries\AccessControl;
use App\Models\StatusIjazahModel;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

/**
 * B-82 - Staf mengirim pengingat ambil ijazah (satuan maupun massal) ke Gmail lulusan
 * yang belum mengambil ijazah, dan sistem mencatat tanggal pengingat terakhir per lulusan.
 *
 * @internal
 */
final class PengingatAmbilIjazahTest extends CIUnitTestCase
{
    private const TABLES = [
        'riwayat_status_ijazah',
        'status_ijazah',
        'info_pengambilan_ijazah',
        'pengambilan_ijazah',
        'pendaftaran_wisuda',
        'semester_graduate',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-06-150000_CreateStatusIjazahTables.php';
        require_once APPPATH . 'Database/Migrations/2026-12-16-200000_CreateInfoPengambilanIjazahTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-27-120000_AddPengingatTerakhirToStatusIjazah.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $t) {
            $forge->dropTable($t, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static fn (int $len = 150): array => ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('semester_graduate', [
            'id' => $id, 'kode' => $vc(20), 'nama' => $vc(100), 'status' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(150), 'email' => $vc(150), 'prodi' => $vc(100),
            'kode_semester' => $vc(20), 'status_wisudawan' => $vc(30), 'tanggal_wisuda' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('pengambilan_ijazah', [
            'id' => $id, 'npm' => $vc(20), 'status' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);

        \Config\Database::connect()->resetDataCache();
        (new CreateStatusIjazahTables(\Config\Database::forge()))->up();
        (new CreateInfoPengambilanIjazahTable(\Config\Database::forge()))->up();
        (new AddPengingatTerakhirToStatusIjazah(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $db = \Config\Database::connect();
        $db->table('semester_graduate')->insert([
            'kode'   => '2026-2',
            'nama'   => 'Genap 2026/2027',
            'status' => 'AKTIF',
        ]);
        $db->table('info_pengambilan_ijazah')->insert([
            'kode_semester'        => '2026-2',
            'lokasi'               => 'Loket Akademik Lt. 2',
            'jadwal_pengambilan'   => 'Senin - Jumat, 09.00 - 15.00 WIB',
            'dokumen_dibawa'       => 'KTP asli dan SKL asli',
            'diperbarui_oleh_nama' => 'Staf Akademik',
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        // 3 lulusan wisudawan: 1 Siap Diambil, 1 Belum Siap (belum ada baris status_ijazah), 1 Sudah Diambil
        $db->table('pendaftaran_wisuda')->insertBatch([
            [
                'npm'              => '2099008201',
                'nama'             => 'Rina Kusuma',
                'email'            => 'rina.kusuma@gmail.com',
                'prodi'            => 'Teknik Informatika',
                'kode_semester'    => '2026-2',
                'status_wisudawan' => 'DISETUJUI',
                'tanggal_wisuda'   => '2026-12-20',
            ],
            [
                'npm'              => '2099008202',
                'nama'             => 'Budi Prasetyo',
                'email'            => 'budi.prasetyo@gmail.com',
                'prodi'            => 'Teknik Informatika',
                'kode_semester'    => '2026-2',
                'status_wisudawan' => 'DISETUJUI',
                'tanggal_wisuda'   => '2026-12-20',
            ],
            [
                'npm'              => '2099008203',
                'nama'             => 'Dewi Lestari',
                'email'            => 'dewi.lestari@gmail.com',
                'prodi'            => 'Perpustakaan dan Sains Informasi',
                'kode_semester'    => '2026-2',
                'status_wisudawan' => 'DISETUJUI',
                'tanggal_wisuda'   => '2026-12-20',
            ],
        ]);

        $db->table('status_ijazah')->insertBatch([
            [
                'npm'               => '2099008201',
                'status'            => StatusIjazahModel::SIAP_DIAMBIL,
                'dicatat_oleh_id'   => 10,
                'dicatat_oleh_nama' => 'Staf Uji',
                'dicatat_pada'      => '2026-12-21 09:00:00',
            ],
            [
                'npm'               => '2099008203',
                'status'            => StatusIjazahModel::SUDAH_DIAMBIL,
                'dicatat_oleh_id'   => 10,
                'dicatat_oleh_nama' => 'Staf Uji',
                'dicatat_pada'      => '2026-12-22 10:00:00',
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('email');
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $t) {
            $forge->dropTable($t, true);
        }
        session()->remove('user_session');
        session()->remove('message');

        parent::tearDown();
    }

    public function testRbacHanyaStafYangDapatMengirimPengingat(): void
    {
        foreach (['admin', 'tendik', 'staf'] as $role) {
            $this->assertTrue(AccessControl::canAccess('StatusIjazahController', 'kirimPengingat', [$role]));
        }
        foreach (['fakultas', 'prodi', 'mahasiswa', 'alumni', 'dosen'] as $role) {
            $this->assertFalse(AccessControl::canAccess('StatusIjazahController', 'kirimPengingat', [$role]));
        }

        $this->setActor(['fakultas']);
        $res = $this->controller('post', ['npms' => ['2099008201']])->kirimPengingat();
        $this->assertSame(403, $res->getStatusCode());
    }

    public function testKirimPengingatSatuanMencatatTanggalDanMengirimEmail(): void
    {
        $this->setActor(['tendik']);
        $captured = $this->mockEmailService(true);

        $res = $this->controller('post', [
            'npms'    => ['2099008201'],
            'catatan' => 'Mohon ambil sebelum Jumat.',
        ])->kirimPengingat();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame(['rina.kusuma@gmail.com'], $captured->recipients);
        $this->assertCount(1, $captured->messages);
        $this->assertStringContainsString('Loket Akademik Lt. 2', $captured->messages[0]);
        $this->assertStringContainsString('Mohon ambil sebelum Jumat.', $captured->messages[0]);

        $row = (new StatusIjazahModel())->getByNpm('2099008201');
        $this->assertNotEmpty($row['pengingat_terakhir_pada'] ?? null);

        // Tanggal pengingat terakhir tampil di halaman rekap Status Ijazah
        $html = $this->controller('get', [])->index();
        $this->assertIsString($html);
        $this->assertStringContainsString('Pengingat Terakhir', $html);
        $this->assertStringContainsString(date('d/m/Y', strtotime((string) $row['pengingat_terakhir_pada'])), $html);
    }

    public function testKirimPengingatMassalMelewatiYangSudahDiambilDanMencatatSemuaYangTerkirim(): void
    {
        $this->setActor(['staf']);
        $captured = $this->mockEmailService(true);

        $res = $this->controller('post', [
            'npms' => ['2099008201', '2099008202', '2099008203'],
        ])->kirimPengingat();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        // Hanya 2099008201 (Siap Diambil) & 2099008202 (Belum Siap) yang dikirim; 2099008203 (Sudah Diambil) dilewati
        $this->assertSame(['rina.kusuma@gmail.com', 'budi.prasetyo@gmail.com'], $captured->recipients);

        $model = new StatusIjazahModel();
        $this->assertNotEmpty($model->getByNpm('2099008201')['pengingat_terakhir_pada'] ?? null);
        $this->assertNotEmpty($model->getByNpm('2099008202')['pengingat_terakhir_pada'] ?? null);
        $this->assertEmpty($model->getByNpm('2099008203')['pengingat_terakhir_pada'] ?? null);
    }

    public function testGagalKirimEmailTidakMencatatTanggalPengingat(): void
    {
        $this->setActor(['tendik']);
        $this->mockEmailService(false);

        $this->controller('post', ['npms' => ['2099008201']])->kirimPengingat();

        $row = (new StatusIjazahModel())->getByNpm('2099008201');
        $this->assertEmpty($row['pengingat_terakhir_pada'] ?? null);
        $flash = session()->getFlashdata('message');
        $this->assertSame('warning', $flash['icon'] ?? null);
    }

    private function setActor(array $roles): void
    {
        session()->set('user_session', [
            'id'       => 10,
            'akun_id'  => 10,
            'username' => 'ten.dik',
            'nama'     => 'Staf Akademik',
            'roles'    => $roles,
        ]);
    }

    private function controller(string $method, array $post): StatusIjazahController
    {
        $uri = $method === 'post' ? 'http://localhost/graduate/status_ijazah/pengingat' : 'http://localhost/graduate/status_ijazah';
        $request = new IncomingRequest(new App(), new URI($uri), null, new UserAgent());
        $request->setMethod($method);
        if ($method === 'post') {
            $request->setGlobal('post', $post);
        }

        $controller = new StatusIjazahController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function mockEmailService(bool $sendReturn): object
    {
        $captured = (object) ['recipients' => [], 'messages' => []];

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
                $this->currentTo      = null;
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
