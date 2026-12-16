<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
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
 * B-53 - Notifikasi email keputusan pendaftaran wisuda (disetujui / ditolak beserta alasan).
 *
 * @internal
 */
final class WisudaKeputusanEmailTest extends CIUnitTestCase
{
    private const TABLES = [
        'pendaftaran_wisuda',
        'berkas_pendaftaran_wisuda',
        'data_tambahan_mahasiswa',
    ];

    /** @var int[] */
    private $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id   = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc   = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $int  = ['type' => 'INT', 'null' => true];
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $text = ['type' => 'TEXT', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(150), 'prodi' => $vc(100),
            'kode_semester' => $vc(20), 'status_biodata' => $vc(20), 'catatan_biodata' => $text,
            'status_berkas' => $vc(20), 'catatan_berkas' => $text, 'status_verifikasi' => $vc(20),
            'catatan_verifikasi' => $text, 'diverifikasi_oleh' => $int, 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('berkas_pendaftaran_wisuda', [
            'id' => $id, 'pendaftaran_id' => $int, 'nama_persyaratan' => $vc(),
            'nama_file' => $vc(255), 'status_berkas' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        \Config\Database::connect()->resetDataCache();
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $db = \Config\Database::connect();
        $this->ids = [];
        $seed = [
            ['npm' => '2099000531', 'nama' => 'Nadia Putri',   'email' => 'nadia.lama@gmail.com'],
            ['npm' => '2099000532', 'nama' => 'Raka Pratama',  'email' => 'raka.biodata@gmail.com'],
        ];
        foreach ($seed as $item) {
            $db->table('pendaftaran_wisuda')->insert([
                'npm'               => $item['npm'],
                'nama'              => $item['nama'],
                'email'             => $item['email'],
                'prodi'             => 'Teknik Informatika',
                'kode_semester'     => '2026-2',
                'status_biodata'    => 'DISETUJUI',
                'status_berkas'     => 'MENUNGGU',
                'status_verifikasi' => 'MENUNGGU',
            ]);
            $pId = (int) $db->insertID();
            $this->ids[] = $pId;

            $db->table('berkas_pendaftaran_wisuda')->insert([
                'pendaftaran_id'   => $pId,
                'nama_persyaratan' => 'KTP',
                'nama_file'        => 'ktp_' . $item['npm'] . '.pdf',
                'status_berkas'    => 'MENUNGGU',
            ]);
        }

        // B-32: Gmail terbaru Nadia di data_tambahan_mahasiswa harus diprioritaskan
        $db->table('data_tambahan_mahasiswa')->insert([
            'npm'   => '2099000531',
            'no_hp' => '081234567890',
            'email' => 'nadia.terbaru@gmail.com',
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

    public function testVerifikasiDisetujuiMengirimEmailSelamatKeGmailDataTambahan(): void
    {
        $captured = $this->mockEmailService(true);

        $this->controller('graduate/berkasWisudaVerifikasi', [
            'id'             => $this->ids[0],
            'status'         => 'DISETUJUI',
            'catatan_berkas' => '',
        ])->verifikasiBerkas();

        $this->assertSame(['nadia.terbaru@gmail.com'], $captured->recipients);
        $this->assertStringContainsString('Selamat', $captured->subjects[0]);
        $this->assertStringContainsString('Selamat!', $captured->messages[0]);
        $this->assertStringContainsString('Disetujui (Calon Wisudawan)', $captured->messages[0]);
        $this->assertSame(0, $captured->attachCount);

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('nadia.terbaru@gmail.com', (string) ($flash['text'] ?? ''));
    }

    public function testVerifikasiDitolakMengirimEmailStatusDanAlasanRinci(): void
    {
        $captured = $this->mockEmailService(true);
        $alasan   = 'Scan Ijazah SMA terpotong & <script>alert(1)</script>';

        $this->controller('graduate/berkasWisudaVerifikasi', [
            'id'             => $this->ids[0],
            'status'         => 'DITOLAK',
            'catatan_berkas' => $alasan,
        ])->verifikasiBerkas();

        $this->assertSame(['nadia.terbaru@gmail.com'], $captured->recipients);
        $this->assertStringContainsString('Ditolak', $captured->subjects[0]);
        $this->assertStringContainsString('Ditolak', $captured->messages[0]);
        $this->assertStringContainsString('Alasan / Kekurangan', $captured->messages[0]);
        $this->assertStringContainsString('Scan Ijazah SMA terpotong', $captured->messages[0]);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $captured->messages[0]);
    }

    public function testVerifikasiMassalJugaMengirimNotifikasiEmailKeSemuaTerpilih(): void
    {
        $captured = $this->mockEmailService(true);

        $this->controller('graduate/berkasWisudaVerifikasiMassal', [
            'status'         => 'DITOLAK',
            'catatan_berkas' => 'Mohon perbaiki ukuran pas foto.',
            'ids'            => $this->ids,
        ])->verifikasiBerkasMassal();

        $this->assertSame(['nadia.terbaru@gmail.com', 'raka.biodata@gmail.com'], $captured->recipients);
        $this->assertCount(2, $captured->messages);
        $this->assertStringContainsString('Mohon perbaiki ukuran pas foto.', $captured->messages[1]);

        $flash = session()->getFlashdata('message');
        $this->assertStringContainsString('Notifikasi email terkirim ke 2 mahasiswa', (string) ($flash['text'] ?? ''));
    }

    public function testStatusTetapTersimpanBilaSmtpGagal(): void
    {
        $captured = $this->mockEmailService(false);

        $this->controller('graduate/berkasWisudaVerifikasi', [
            'id'             => $this->ids[1],
            'status'         => 'DISETUJUI',
            'catatan_berkas' => '',
        ])->verifikasiBerkas();

        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->ids[1])->get()->getRowArray();
        $this->assertSame('DISETUJUI', $row['status_berkas']);
        $this->assertSame('DISETUJUI', $row['status_verifikasi']);
        $this->assertCount(1, $captured->recipients);

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('mengalami kendala', (string) ($flash['text'] ?? ''));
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

    private function mockEmailService(bool $sendReturn): object
    {
        $captured = (object) [
            'recipients'  => [],
            'subjects'    => [],
            'messages'    => [],
            'attachCount' => 0,
        ];

        $mock = new class($captured, $sendReturn) extends Email {
            private $captured;
            private $sendReturn;
            private $currentTo = null;
            private $currentSubject = null;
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
                $this->currentSubject = null;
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
                $this->currentSubject = $subject;
                return $this;
            }

            public function setMessage($body)
            {
                $this->currentMessage = $body;
                return $this;
            }

            public function attach($file, $disposition = '', $newname = null, $mime = '')
            {
                $this->captured->attachCount++;
                return $this;
            }

            public function send($autoClear = true)
            {
                $this->captured->recipients[] = $this->currentTo;
                $this->captured->subjects[]   = $this->currentSubject;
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
