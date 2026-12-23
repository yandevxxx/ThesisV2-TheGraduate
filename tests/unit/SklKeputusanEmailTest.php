<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\SklController;
use App\Database\Migrations\AddEmailToPengajuanSkl;
use App\Database\Migrations\CreateDataTambahanMahasiswaTable;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

/**
 * B-51 - Notifikasi email keputusan pengajuan SKL (disetujui / ditolak beserta komentar perbaikan).
 *
 * @internal
 */
final class SklKeputusanEmailTest extends CIUnitTestCase
{
    private const NPM = '2099000251';

    private const TABLES = [
        'pengajuan_skl',
        'data_tambahan_mahasiswa',
        'pendaftaran_wisuda',
        'program_studi',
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

        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'id_prodi' => ['type' => 'INT', 'null' => true],
            'kode_semester' => $vc(20), 'status' => $vc(20), 'catatan' => ['type' => 'TEXT', 'null' => true],
            'no_surat' => $vc(100), 'file_skl' => $vc(255), 'tgl_terbit' => ['type' => 'DATE', 'null' => true],
            'dikirim_oleh' => ['type' => 'INT', 'null' => true], 'dikirim_pada' => $dt, 'diajukan_pada' => $dt,
            'diverifikasi_oleh' => ['type' => 'INT', 'null' => true], 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        (new AddEmailToPengajuanSkl(\Config\Database::forge()))->up();
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'email' => $vc(), 'status_biodata' => $vc(20),
            'status_verifikasi' => $vc(20), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('program_studi', [
            'id' => $id, 'nama' => $vc(),
        ]);

        $db = \Config\Database::connect();
        $db->table('program_studi')->insert(['id' => 1, 'nama' => 'Teknik Informatika']);
        $db->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'email'             => 'biodata.fallback@gmail.com',
            'status_biodata'    => 'DISETUJUI',
            'status_verifikasi' => 'MENUNGGU',
        ]);

        session()->set('user_session', [
            'id'      => 10,
            'akun_id' => 10,
            'nama'    => 'Staf Akademik',
            'roles'   => ['tendik'],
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

    public function testVerifikasiDitolakMengirimEmailKeGmailPengajuanDenganKomentarPerbaikan(): void
    {
        $id = $this->insertPengajuan('mhs.skl@gmail.com');
        $captured = $this->mockEmailService(true);

        $komentar = 'Transkrip nilai belum distempel prodi & <script>alert(1)</script>';
        $this->controller([
            'id'      => $id,
            'status'  => 'ditolak',
            'catatan' => $komentar,
        ])->verifikasi();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('ditolak', $row['status']);
        $this->assertSame($komentar, $row['catatan']);

        $this->assertSame(1, $captured->sendCount, 'Email notifikasi penolakan harus terkirim otomatis');
        $this->assertSame('mhs.skl@gmail.com', $captured->to);
        $this->assertStringContainsString('Ditolak', $captured->subject);
        $this->assertStringContainsString('Ditolak', $captured->message);
        $this->assertStringContainsString('Komentar Perbaikan', $captured->message);
        $this->assertStringContainsString('Transkrip nilai belum distempel prodi', $captured->message);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $captured->message, 'Komentar harus ter-escape');
        $this->assertSame(0, $captured->attachCount, 'Email keputusan tidak boleh melampirkan berkas');

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('mhs.skl@gmail.com', (string) ($flash['text'] ?? ''));
    }

    public function testVerifikasiDisetujuiMengirimEmailKeGmailPengajuan(): void
    {
        $id = $this->insertPengajuan('mhs.setuju@gmail.com');
        $captured = $this->mockEmailService(true);

        $this->controller([
            'id'      => $id,
            'status'  => 'disetujui',
            'catatan' => 'Berkas sudah lengkap.',
        ])->verifikasi();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('disetujui', $row['status']);

        $this->assertSame(1, $captured->sendCount, 'Email notifikasi persetujuan harus terkirim otomatis');
        $this->assertSame('mhs.setuju@gmail.com', $captured->to);
        $this->assertStringContainsString('Disetujui', $captured->subject);
        $this->assertStringContainsString('Disetujui', $captured->message);
        $this->assertStringContainsString('Berkas sudah lengkap.', $captured->message);
        $this->assertSame(0, $captured->attachCount);
    }

    public function testVerifikasiMenungguTidakMengirimEmail(): void
    {
        $id = $this->insertPengajuan('mhs.tunggu@gmail.com');
        $captured = $this->mockEmailService(true);

        $this->controller([
            'id'      => $id,
            'status'  => 'menunggu',
            'catatan' => '',
        ])->verifikasi();

        $this->assertSame(0, $captured->sendCount, 'Status menunggu tidak boleh mengirim email keputusan');
    }

    public function testVerifikasiDitolakTanpaCatatanGagalDanTidakMengirimEmail(): void
    {
        $id = $this->insertPengajuan('mhs.tanpacatatan@gmail.com');
        $captured = $this->mockEmailService(true);

        $this->controller([
            'id'      => $id,
            'status'  => 'ditolak',
            'catatan' => '   ',
        ])->verifikasi();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('menunggu', $row['status'], 'Status tidak boleh berubah bila catatan penolakan kosong');
        $this->assertSame(0, $captured->sendCount);
    }

    public function testVerifikasiTetapTersimpanBilaSmtpGagal(): void
    {
        $id = $this->insertPengajuan('mhs.gagal@gmail.com');
        $captured = $this->mockEmailService(false);

        $this->controller([
            'id'      => $id,
            'status'  => 'ditolak',
            'catatan' => 'Pas foto buram, mohon unggah ulang.',
        ])->verifikasi();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('ditolak', $row['status']);
        $this->assertSame(1, $captured->sendCount);

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('mengalami kendala', (string) ($flash['text'] ?? ''));
    }

    /** BUG-02: SKL resmi yang sudah terbit tidak dapat ditolak, dikembalikan ke menunggu, atau diproses ulang. */
    public function testSklYangSudahTerbitTidakDapatDiubahStatusnya(): void
    {
        $id = $this->insertPengajuan('mhs.terbit@gmail.com');
        $db = \Config\Database::connect();
        $db->table('pengajuan_skl')->where('id', $id)->update([
            'status'     => 'disetujui',
            'file_skl'   => 'SKL_Resmi_' . self::NPM . '_budi_santoso_20261203091242.pdf',
            'tgl_terbit' => '2026-12-03',
        ]);
        $captured = $this->mockEmailService(true);

        foreach (['ditolak', 'menunggu'] as $status) {
            $this->controller(['id' => $id, 'status' => $status, 'catatan' => 'Uji: berkas transkrip buram'])->verifikasi();
            $this->assertSame('SKL Sudah Terbit', session()->getFlashdata('message')['title'] ?? null);
        }
        $this->controller(['id' => $id])->ubahKeProses();
        $this->assertSame('SKL Sudah Terbit', session()->getFlashdata('message')['title'] ?? null);

        $row = $db->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('disetujui', $row['status']);
        $this->assertNull($row['catatan']);
        $this->assertSame(0, $captured->sendCount, 'Tidak boleh ada email keputusan untuk SKL yang terkunci');
    }

    /** BUG-02: pengajuan disetujui yang belum punya file SKL resmi masih dapat ditolak. */
    public function testPengajuanDisetujuiTanpaFileSklMasihDapatDitolak(): void
    {
        $id = $this->insertPengajuan('mhs.belum@gmail.com');
        \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->update(['status' => 'disetujui']);
        $this->mockEmailService(true);

        $this->controller(['id' => $id, 'status' => 'ditolak', 'catatan' => 'Perlu revisi.'])->verifikasi();

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('ditolak', $row['status']);
    }

    /** BUG-10: Fakultas hanya melihat; aksi yang mengubah SKL ditolak 403 dan data tidak berubah. */
    public function testFakultasTidakDapatMengubahPengajuanMaupunPersyaratanSkl(): void
    {
        $id = $this->insertPengajuan('mhs.fakultas@gmail.com');
        $captured = $this->mockEmailService(true);
        session()->set('user_session', ['id' => 11, 'akun_id' => 11, 'nama' => 'Fakultas', 'roles' => ['fakultas']]);

        $aksi = [
            'verifikasi'              => ['id' => $id, 'status' => 'ditolak', 'catatan' => 'Uji Fakultas'],
            'ubahKeProses'            => ['id' => $id],
            'kirimSkl'                => ['id' => $id],
            'storePersyaratan'        => ['nama' => 'Syarat Uji'],
            'updatePersyaratan'       => ['id' => 1, 'nama' => 'Syarat Uji'],
            'deletePersyaratan'       => ['id' => 1],
            'toggleStatusPersyaratan' => ['id' => 1],
        ];
        foreach ($aksi as $method => $post) {
            $this->assertSame(403, $this->controller($post)->{$method}()->getStatusCode(), $method . ' harus ditolak untuk Fakultas');
        }

        $row = \Config\Database::connect()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('menunggu', $row['status']);
        $this->assertSame(0, $captured->sendCount);

        // Aturan RBAC selaras: Fakultas tetap boleh melihat, tetapi tidak mengubah.
        foreach (['sklverifikasi', 'sklproses', 'sklkirim', 'persyaratansklstore', 'persyaratanskldelete'] as $method) {
            $this->assertFalse(\App\Libraries\AccessControl::canAccess('Graduate', $method, ['fakultas']), $method);
            $this->assertTrue(\App\Libraries\AccessControl::canAccess('Graduate', $method, ['tendik']), $method);
        }
        $this->assertTrue(\App\Libraries\AccessControl::canAccess('Graduate', 'skl_mahasiswa', ['fakultas']));
        $this->assertTrue(\App\Libraries\AccessControl::canAccess('Graduate', 'skldownloadtemplate', ['fakultas']));
    }

    private function insertPengajuan(string $email): int
    {
        $db = \Config\Database::connect();
        $db->table('pengajuan_skl')->insert([
            'npm'           => self::NPM,
            'nama'          => 'Budi Santoso',
            'id_prodi'      => 1,
            'kode_semester' => '2026-1',
            'email'         => $email,
            'status'        => 'menunggu',
        ]);

        return (int) $db->insertID();
    }

    private function mockEmailService(bool $sendReturn): object
    {
        $captured = (object) [
            'to'          => null,
            'subject'     => null,
            'message'     => null,
            'sendCount'   => 0,
            'attachCount' => 0,
        ];

        $mock = new class($captured, $sendReturn) extends Email {
            private $captured;
            private $sendReturn;

            public function __construct($captured, bool $sendReturn)
            {
                parent::__construct(config('Email'));
                $this->captured   = $captured;
                $this->sendReturn = $sendReturn;
            }

            public function clear($clearAttachments = false)
            {
                return $this;
            }

            public function setFrom($from, $name = '', $returnPath = null)
            {
                return $this;
            }

            public function setTo($to)
            {
                $this->captured->to = $to;
                return $this;
            }

            public function setSubject($subject)
            {
                $this->captured->subject = $subject;
                return $this;
            }

            public function setMessage($body)
            {
                $this->captured->message = $body;
                return $this;
            }

            public function attach($file, $disposition = '', $newname = null, $mime = '')
            {
                $this->captured->attachCount++;
                return $this;
            }

            public function send($autoClear = true)
            {
                $this->captured->sendCount++;
                return $this->sendReturn;
            }

            public function printDebugger($include = ['headers', 'subject', 'body'])
            {
                return 'mocked smtp failure';
            }
        };

        Services::injectMock('email', $mock);

        return $captured;
    }

    private function controller(array $post): SklController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/sklVerifikasi'), null, new UserAgent());
        $request->setMethod('post');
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
