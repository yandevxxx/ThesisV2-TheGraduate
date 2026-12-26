<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Database\Migrations\AddTanggalWisudaToPendaftaranWisuda;
use App\Database\Migrations\CreateDataTambahanMahasiswaTable;
use App\Libraries\AccessControl;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

/**
 * B-37 - Pilih banyak wisudawan sekaligus (bulk select & batch action).
 *
 * @internal
 */
final class BulkSelectWisudawanTest extends CIUnitTestCase
{
    private const TABLES = [
        'mahasiswa',
        'program_studi',
        'mahasiswa_terplot_sk_yudisium',
        'pendaftaran_wisuda',
        'data_tambahan_mahasiswa',
        'pengajuan_skl',
    ];

    /** @var int[] */
    private $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-150000_AddTanggalWisudaToPendaftaranWisuda.php';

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
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();
        $this->buatTabel('program_studi', ['id' => $id, 'nama' => $vc(), 'inisial' => $vc(20), 'email' => $vc()]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', ['id' => $id, 'npm' => $vc(20), 'id_prodi' => ['type' => 'INT', 'null' => true]]);
        $this->buatTabel('mahasiswa', ['id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'id_prodi' => ['type' => 'INT', 'null' => true]]);
        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'email' => $vc(150),
        ]);
        \Config\Database::connect()->resetDataCache();

        $db = \Config\Database::connect();
        $this->ids = [];

        $db->table('program_studi')->insertBatch([
            ['nama' => 'Teknik Informatika', 'inisial' => 'TI', 'email' => 'ti@example.test'],
            ['nama' => 'Perpustakaan dan Sains Informasi', 'inisial' => 'PdSI', 'email' => 'pdsi@example.test'],
        ]);

        $seed = [
            ['npm' => '2099000371', 'nama' => 'Alumni Satu', 'email' => 'satu.biodata@gmail.com'],
            ['npm' => '2099000372', 'nama' => 'Alumni Dua',  'email' => 'dua.biodata@gmail.com'],
            ['npm' => '2099000373', 'nama' => 'Alumni Tiga', 'email' => ''],
        ];
        foreach ($seed as $item) {
            $db->table('pendaftaran_wisuda')->insert([
                'npm'                    => $item['npm'],
                'nama'                   => $item['nama'],
                'email'                  => $item['email'],
                'prodi'                  => 'Teknik Informatika',
                'kode_semester'          => '2026-2',
                'status_biodata'         => 'DISETUJUI',
                'status_berkas'          => 'DISETUJUI',
                'status_verifikasi'      => 'DISETUJUI',
                'status_wisudawan'       => 'DISETUJUI',
                'tanggal_wisuda'         => '2026-12-20',
                'tgl_approval_wisudawan' => '2026-12-03 10:00:00',
            ]);
            $this->ids[] = (int) $db->insertID();
            $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => $item['npm'], 'id_prodi' => 1]);
        }

        // Data tambahan B-32 untuk Alumni Satu (harus diprioritaskan atas email biodata)
        $db->table('data_tambahan_mahasiswa')->insert([
            'npm'   => '2099000371',
            'no_hp' => '081234567890',
            'email' => 'satu.terbaru@gmail.com',
        ]);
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

    public function testRbacBulkActionHanyaUntukStafAdminDanProdi(): void
    {
        foreach (['admin', 'tendik', 'staf', 'prodi', 'kaprodi'] as $allowed) {
            $this->assertTrue(
                AccessControl::canAccess('PendaftaranWisudaController', 'bulkActionWisudawan', [$allowed]),
                "Role {$allowed} harus boleh menjalankan bulkActionWisudawan"
            );
        }
        foreach (['fakultas', 'mahasiswa', 'alumni', 'dosen'] as $denied) {
            $this->assertFalse(
                AccessControl::canAccess('PendaftaranWisudaController', 'bulkActionWisudawan', [$denied]),
                "Role {$denied} harus ditolak menjalankan bulkActionWisudawan"
            );
        }
    }

    public function testBulkKirimTracerLanjutanMengirimEmailKeSemuaWisudawanTerpilih(): void
    {
        $this->setActor(['tendik']);
        $captured = $this->mockEmailService(true);

        $this->controller([
            'bulk_action'    => 'kirim_tracer_lanjutan',
            'ids'            => $this->ids,
            'pesan_tambahan' => 'Mohon isi paling lambat 30 Desember 2026.',
        ])->bulkActionWisudawan();

        // Alumni 1 (satu.terbaru@gmail.com) & Alumni 2 (dua.biodata@gmail.com) terkirim, Alumni 3 tanpa email dilewati
        $this->assertSame(['satu.terbaru@gmail.com', 'dua.biodata@gmail.com'], $captured->recipients);
        $this->assertCount(2, $captured->messages);
        $this->assertStringContainsString('Tracer Study Lanjutan', $captured->messages[0]);
        $this->assertStringContainsString('Mohon isi paling lambat 30 Desember 2026.', $captured->messages[0]);
        $this->assertStringContainsString('20 December 2026', $captured->messages[0]);

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('2 wisudawan', (string) ($flash['text'] ?? ''));
        $this->assertStringContainsString('1 dilewati', (string) ($flash['text'] ?? ''));
    }

    public function testBulkBatalWisudawanHanyaMengubahBarisYangDipilih(): void
    {
        $this->setActor(['prodi'], 'ti@example.test');

        $this->controller([
            'bulk_action' => 'batal_wisudawan',
            'ids'         => [$this->ids[0], $this->ids[1]],
        ])->bulkActionWisudawan();

        $db   = \Config\Database::connect();
        $row1 = $db->table('pendaftaran_wisuda')->where('id', $this->ids[0])->get()->getRowArray();
        $row2 = $db->table('pendaftaran_wisuda')->where('id', $this->ids[1])->get()->getRowArray();
        $row3 = $db->table('pendaftaran_wisuda')->where('id', $this->ids[2])->get()->getRowArray();

        $this->assertSame('MENUNGGU', $row1['status_wisudawan']);
        $this->assertNull($row1['tanggal_wisuda']);
        $this->assertSame('MENUNGGU', $row2['status_wisudawan']);
        $this->assertNull($row2['tanggal_wisuda']);

        // Baris ke-3 tidak dipilih sehingga tetap DISETUJUI
        $this->assertSame('DISETUJUI', $row3['status_wisudawan']);
        $this->assertSame('2026-12-20', $row3['tanggal_wisuda']);
    }

    public function testBulkActionProdiMengabaikanMahasiswaProdiLain(): void
    {
        $db = \Config\Database::connect();
        $db->table('mahasiswa_terplot_sk_yudisium')->where('npm', '2099000372')->update(['id_prodi' => 2]);
        $captured = $this->mockEmailService(true);

        $this->setActor(['kaprodi'], 'pdsi@example.test');
        $this->controller(['bulk_action' => 'kirim_tracer_lanjutan', 'ids' => $this->ids])->bulkActionWisudawan();
        $this->assertSame(['dua.biodata@gmail.com'], $captured->recipients);

        $this->controller(['bulk_action' => 'batal_wisudawan', 'ids' => $this->ids])->bulkActionWisudawan();
        $status = array_column($db->table('pendaftaran_wisuda')->orderBy('id')->get()->getResultArray(), 'status_wisudawan');
        $this->assertSame(['DISETUJUI', 'MENUNGGU', 'DISETUJUI'], $status);
    }

    public function testJadwalTracerLanjutanTanggalLewatDitolakTanpaMengirimEmail(): void
    {
        // BUG-17: mode jadwalkan dengan tanggal sebelum hari ini harus ditolak, bukan dikirim langsung.
        $this->setActor(['tendik']);
        $captured = $this->mockEmailService(true);

        $this->controller([
            'bulk_action'   => 'kirim_tracer_lanjutan',
            'ids'           => $this->ids,
            'mode_kirim'    => 'jadwalkan',
            'tanggal_kirim' => date('Y-m-d', strtotime('-1 day')),
        ])->bulkActionWisudawan();

        $flash = session()->getFlashdata('message');
        $this->assertSame('Tanggal Jadwal Tidak Valid', $flash['title'] ?? null);
        $this->assertStringContainsString('tidak boleh sebelum hari ini', (string) ($flash['text'] ?? ''));
        $this->assertSame([], $captured->recipients, 'Tidak boleh ada email terkirim untuk tanggal jadwal yang sudah lewat');

        $rows = \Config\Database::connect()->table('pendaftaran_wisuda')->get()->getResultArray();
        foreach ($rows as $row) {
            $this->assertNull($row['notif_tracer_lanjutan_dikirim_pada'] ?? null);
        }
    }

    public function testJadwalTracerLanjutanTanggalHariIniTetapDikirimSaatItu(): void
    {
        // Batas bawah: tanggal hari ini sama dengan batas min di form, dan dikirim saat itu juga.
        $this->setActor(['tendik']);
        $captured = $this->mockEmailService(true);

        $this->controller([
            'bulk_action'   => 'kirim_tracer_lanjutan',
            'ids'           => $this->ids,
            'mode_kirim'    => 'jadwalkan',
            'tanggal_kirim' => date('Y-m-d'),
        ])->bulkActionWisudawan();

        $this->assertSame(['satu.terbaru@gmail.com', 'dua.biodata@gmail.com'], $captured->recipients);
        $this->assertSame('success', session()->getFlashdata('message')['icon'] ?? null);
    }

    public function testBulkActionMenolakPilihanKosongAtauAksiTidakValid(): void
    {
        $this->setActor(['tendik']);

        $this->controller(['bulk_action' => 'kirim_tracer_lanjutan', 'ids' => []])->bulkActionWisudawan();
        $this->assertSame('Belum Ada Wisudawan Dipilih', session()->getFlashdata('message')['title'] ?? null);

        $this->controller(['bulk_action' => 'aksi_ngawur', 'ids' => [$this->ids[0]]])->bulkActionWisudawan();
        $this->assertSame('Aksi Tidak Valid', session()->getFlashdata('message')['title'] ?? null);
    }

    public function testViewMahasiswaWisudawanMemilikiCheckboxDanSelectAll(): void
    {
        $viewSrc = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/mahasiswa_wisudawan.php');
        $this->assertStringContainsString('id="checkAllWisudawan"', $viewSrc);
        $this->assertStringContainsString('class="check-wisudawan-item"', $viewSrc);
        $this->assertStringContainsString('id="bulkActionToolbar"', $viewSrc);
        $this->assertStringContainsString('graduate/mahasiswa_wisudawan/bulk_action', $viewSrc);
    }

    private function setActor(array $roles, string $email = ''): void
    {
        session()->set('user_session', [
            'id'       => 10,
            'email'    => $email,
            'akun_id'  => 10,
            'username' => 'penguji',
            'nama'     => 'Penguji',
            'roles'    => $roles,
        ]);
    }

    private function controller(array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/mahasiswa_wisudawan/bulk_action'), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new PendaftaranWisudaController();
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
