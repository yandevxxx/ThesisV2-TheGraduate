<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Database\Migrations\AddJadwalTracerLanjutanToPendaftaranWisuda;
use App\Database\Migrations\AddTanggalWisudaToPendaftaranWisuda;
use App\Database\Migrations\CreatePengaturanGraduateTable;
use App\Libraries\TracerLanjutanNotifier;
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
 * B-39 (Notifikasi otomatis 2 tahun sejak SK Yudisium) & B-40 (Jadwal kustom manual menggantikan 2 tahun).
 *
 * @internal
 */
final class NotifikasiTracerLanjutanJadwalTest extends CIUnitTestCase
{
    private const TABLES = [
        'pendaftaran_wisuda',
        'mahasiswa_terplot_sk_yudisium',
        'pengaturan_graduate',
    ];

    /** @var array<string, int> */
    private $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-150000_AddTanggalWisudaToPendaftaranWisuda.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-160000_CreatePengaturanGraduateTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-170000_AddJadwalTracerLanjutanToPendaftaranWisuda.php';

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
            'kode_semester' => $vc(20), 'tanggal_lulus' => ['type' => 'DATE', 'null' => true],
            'status_biodata' => $vc(20), 'status_berkas' => $vc(20), 'status_verifikasi' => $vc(20),
            'status_wisudawan' => $vc(30), 'tgl_approval_wisudawan' => $dt, 'catatan_wisudawan' => $text,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'tanggal_sk_yudisium' => ['type' => 'DATE', 'null' => true],
            'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);

        \Config\Database::connect()->resetDataCache();
        (new AddTanggalWisudaToPendaftaranWisuda(\Config\Database::forge()))->up();
        (new CreatePengaturanGraduateTable(\Config\Database::forge()))->up();
        (new AddJadwalTracerLanjutanToPendaftaranWisuda(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        (new PengaturanGraduateModel())->setNilai(
            PengaturanGraduateModel::KEY_TAUTAN_TRACER_LANJUTAN,
            'https://forms.gle/TracerLanjutan2026',
            10
        );

        $db = \Config\Database::connect();
        $seed = [
            // Tepat 2 tahun pada 2026-12-03
            'tepat2thn' => ['npm' => '2099000391', 'nama' => 'Alumni 2 Tahun',  'email' => 'alumni2thn@gmail.com',  'tgl_sk' => '2024-12-03'],
            // Baru 1 tahun pada 2026-12-03 (belum jatuh tempo)
            'baru1thn'  => ['npm' => '2099000392', 'nama' => 'Alumni 1 Tahun',  'email' => 'alumni1thn@gmail.com',  'tgl_sk' => '2025-12-03'],
        ];

        $this->ids = [];
        foreach ($seed as $key => $item) {
            $db->table('mahasiswa_terplot_sk_yudisium')->insert([
                'npm'                 => $item['npm'],
                'nama'                => $item['nama'],
                'tanggal_sk_yudisium' => $item['tgl_sk'],
                'kode_semester'       => '2024-1',
            ]);
            $db->table('pendaftaran_wisuda')->insert([
                'npm'                    => $item['npm'],
                'nama'                   => $item['nama'],
                'email'                  => $item['email'],
                'prodi'                  => 'Teknik Informatika',
                'kode_semester'          => '2024-1',
                'tanggal_lulus'          => $item['tgl_sk'],
                'status_biodata'         => 'DISETUJUI',
                'status_berkas'          => 'DISETUJUI',
                'status_verifikasi'      => 'DISETUJUI',
                'status_wisudawan'       => 'DISETUJUI',
                'tanggal_wisuda'         => '2025-01-15',
                'tgl_approval_wisudawan' => '2025-01-15 10:00:00',
            ]);
            $this->ids[$key] = (int) $db->insertID();
        }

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

    public function testB39NotifikasiOtomatisTerkirimTepat2TahunSejakSkYudisiumDanTidakDobel(): void
    {
        $captured = $this->mockEmailService(true);

        // 1. Proses pada 2026-12-03 -> hanya Alumni 2 Tahun (SK 2024-12-03) yang terkirim
        $res1 = TracerLanjutanNotifier::prosesJadwalHariIni('2026-12-03', false);
        $this->assertSame(1, $res1['kandidat']);
        $this->assertSame(1, $res1['terkirim']);
        $this->assertSame(['alumni2thn@gmail.com'], $captured->recipients);
        $this->assertStringContainsString('https://forms.gle/TracerLanjutan2026', $captured->messages[0]);
        $this->assertStringContainsString('2 tahun sejak tanggal SK Yudisium', $captured->messages[0]);

        // Pastikan timestamp tersimpan di DB
        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->ids['tepat2thn'])->get()->getRowArray();
        $this->assertNotEmpty($row['notif_tracer_lanjutan_dikirim_pada']);

        // 2. Jalankan ulang pada hari yang sama -> 0 terkirim (idempoten / anti-duplikat)
        $res2 = TracerLanjutanNotifier::prosesJadwalHariIni('2026-12-03', false);
        $this->assertSame(0, $res2['kandidat']);
        $this->assertSame(0, $res2['terkirim']);
        $this->assertCount(1, $captured->recipients);
    }

    public function testB40JadwalKustomMenggantikanOtomatis2TahunAgarHanyaTerkirimSekali(): void
    {
        $captured = $this->mockEmailService(true);

        // Staf menjadwalkan tanggal kustom 2027-02-01 (di masa depan) untuk Alumni 2 Tahun (SK 2024-12-03)
        $this->controller([
            'bulk_action'    => 'kirim_tracer_lanjutan',
            'mode_kirim'     => 'jadwalkan',
            'tanggal_kirim'  => '2027-02-01',
            'pesan_tambahan' => 'Pengingat kustom dari Prodi.',
            'ids'            => [$this->ids['tepat2thn']],
        ])->bulkActionWisudawan();

        // Belum terkirim saat dijadwalkan
        $this->assertCount(0, $captured->recipients);

        // Pada 2026-12-03 (tanggal 2 tahun SK Yudisium) -> TIDAK terkirim karena sudah digantikan jadwal kustom!
        $resAuto = TracerLanjutanNotifier::prosesJadwalHariIni('2026-12-03', false);
        $this->assertSame(0, $resAuto['kandidat']);
        $this->assertCount(0, $captured->recipients);

        // Pada 2027-02-01 (tanggal kustom yang ditetapkan Staf) -> TERKIRIM dengan pesan kustom & link GForm
        $resKustom = TracerLanjutanNotifier::prosesJadwalHariIni('2027-02-01', false);
        $this->assertSame(1, $resKustom['terkirim']);
        $this->assertSame(['alumni2thn@gmail.com'], $captured->recipients);
        $this->assertStringContainsString('Pengingat kustom dari Prodi.', $captured->messages[0]);
        $this->assertStringContainsString('https://forms.gle/TracerLanjutan2026', $captured->messages[0]);
    }

    public function testKirimLangsungMenandaiTerkirimSehinggaTidakTerkirimLagiSaat2Tahun(): void
    {
        $captured = $this->mockEmailService(true);

        // Staf kirim sekarang untuk Alumni 1 Tahun (yang otomatisnya jatuh tempo 2027-12-03)
        $this->controller([
            'bulk_action' => 'kirim_tracer_lanjutan',
            'mode_kirim'  => 'sekarang',
            'ids'         => [$this->ids['baru1thn']],
        ])->bulkActionWisudawan();

        $this->assertSame(['alumni1thn@gmail.com'], $captured->recipients);

        // Saat 2027-12-03 (tepat 2 tahun SK Yudisium) -> tidak terkirim lagi karena sudah terkirim manual
        $res2Thn = TracerLanjutanNotifier::prosesJadwalHariIni('2027-12-03', false);
        $this->assertSame(0, $res2Thn['kandidat']);
        $this->assertCount(1, $captured->recipients);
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
