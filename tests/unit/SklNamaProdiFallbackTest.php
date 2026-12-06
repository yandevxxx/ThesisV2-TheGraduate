<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\SklController;
use App\Database\Migrations\AddEmailToPengajuanSkl;
use App\Database\Migrations\BackfillIdProdiTerplotDanPengajuanSkl;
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
 * Program Studi pada email & dokumen SKL tidak boleh kosong ("-") hanya karena id_prodi
 * terplot SK Yudisium belum terisi saat impor.
 *
 * @internal
 */
final class SklNamaProdiFallbackTest extends CIUnitTestCase
{
    private const NPM = '2099000611';

    private const PRODI = 'Prodi Uji Fallback';

    private const TABLES = [
        'pengajuan_skl',
        'data_tambahan_mahasiswa',
        'pendaftaran_wisuda',
        'program_studi',
        'mahasiswa',
        'mahasiswa_terplot_sk_yudisium',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-090000_AddEmailToPengajuanSkl.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-06-120000_BackfillIdProdiTerplotDanPengajuanSkl.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id  = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $int = ['type' => 'INT', 'null' => true];
        $vc  = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'id_prodi' => $int,
            'kode_semester' => $vc(20), 'status' => $vc(20), 'catatan' => ['type' => 'TEXT', 'null' => true],
            'no_surat' => $vc(100), 'file_skl' => $vc(255), 'tgl_terbit' => ['type' => 'DATE', 'null' => true],
            'dikirim_oleh' => $int, 'dikirim_pada' => $dt, 'diajukan_pada' => $dt,
            'diverifikasi_oleh' => $int, 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        (new AddEmailToPengajuanSkl(\Config\Database::forge()))->up();
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'email' => $vc(), 'prodi' => $vc(100), 'status_biodata' => $vc(20),
            'status_verifikasi' => $vc(20), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('program_studi', ['id' => $id, 'nama' => $vc()]);
        $this->buatTabel('mahasiswa', ['npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'id_prodi' => $int], 'npm');
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'status' => $vc(20),
            'tanggal_sk_yudisium' => ['type' => 'DATE', 'null' => true], 'kode_semester' => $vc(50),
            'id_prodi' => $int, 'uploaded_by' => $int, 'uploaded_at' => $dt, 'created_at' => $dt, 'updated_at' => $dt,
        ]);

        $db = \Config\Database::connect();
        $db->resetDataCache();
        $db->table('program_studi')->insert(['id' => 1, 'nama' => 'Teknik Informatika']);
        $db->table('program_studi')->insert(['id' => 7, 'nama' => self::PRODI]);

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

    public function testNamaProdiDariIdProdiPengajuan(): void
    {
        $this->assertSame(self::PRODI, $this->resolver()->namaProdi(['npm' => self::NPM, 'id_prodi' => 7]));
    }

    public function testNamaProdiDariTabelMahasiswaBilaTerplotKosongDanTerplotDilengkapi(): void
    {
        $this->insertMahasiswa(7);
        $terplotId = $this->insertTerplot(null);

        $nama = $this->resolver()->namaProdi(['npm' => self::NPM, 'id_prodi' => null]);

        $this->assertSame(self::PRODI, $nama);
        $this->assertSame(7, (int) $this->row('mahasiswa_terplot_sk_yudisium', $terplotId)['id_prodi']);
    }

    public function testNamaProdiDariBiodataWisudaBilaIdProdiTidakDitemukan(): void
    {
        $this->insertMahasiswa(null);
        $this->insertTerplot(null);
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'prodi' => 'Prodi Dari Biodata', 'status_biodata' => 'DISETUJUI',
        ]);

        $this->assertSame('Prodi Dari Biodata', $this->resolver()->namaProdi(['npm' => self::NPM]));
    }

    public function testNamaProdiStripBilaTidakAdaSumber(): void
    {
        $this->assertSame('-', $this->resolver()->namaProdi(['npm' => self::NPM]));
        $this->assertSame('-', $this->resolver()->namaProdi([]));
    }

    public function testResolveIdProdiMengutamakanTerplot(): void
    {
        $this->insertMahasiswa(1);

        $this->assertSame(7, $this->resolver()->idProdi(self::NPM, ['id' => 1, 'npm' => self::NPM, 'id_prodi' => 7]));
        $this->assertSame(1, $this->resolver()->idProdi(self::NPM, null));
        $this->assertNull($this->resolver()->idProdi('', null));
    }

    public function testEmailKeputusanSklMenampilkanProdiWalauPengajuanTanpaIdProdi(): void
    {
        $this->insertMahasiswa(7);
        $this->insertTerplot(null);
        $db = \Config\Database::connect();
        $db->table('pengajuan_skl')->insert([
            'npm'      => self::NPM,
            'nama'     => 'Mahasiswa Prodi Kosong',
            'id_prodi' => null,
            'email'    => 'prodi.kosong@gmail.com',
            'status'   => 'menunggu',
        ]);
        $id = (int) $db->insertID();

        $captured = $this->mockEmailService();
        $this->controller(['id' => $id, 'status' => 'disetujui', 'catatan' => ''])->verifikasi();

        $this->assertSame(1, $captured->sendCount);
        $this->assertStringContainsString(self::PRODI, (string) $captured->message);
    }

    public function testMigrasiBackfillMengisiIdProdiKosongSajaDanIdempoten(): void
    {
        $db = \Config\Database::connect();
        $this->insertMahasiswa(7);
        $db->table('mahasiswa')->insert(['npm' => '2099000612', 'nama' => 'Lain', 'id_prodi' => 7]);

        $kosong = $this->insertTerplot(null);
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => '2099000612', 'nama' => 'Lain', 'id_prodi' => 1]);
        $sudahAda = (int) $db->insertID();
        $db->table('pengajuan_skl')->insert(['npm' => self::NPM, 'nama' => 'X', 'id_prodi' => null, 'status' => 'disetujui']);
        $pengajuanId = (int) $db->insertID();

        $migrasi = new BackfillIdProdiTerplotDanPengajuanSkl(\Config\Database::forge());
        $migrasi->up();
        $migrasi->up();

        $this->assertSame(7, (int) $this->row('mahasiswa_terplot_sk_yudisium', $kosong)['id_prodi']);
        $this->assertSame(1, (int) $this->row('mahasiswa_terplot_sk_yudisium', $sudahAda)['id_prodi'], 'id_prodi yang sudah terisi tidak boleh ditimpa');
        $this->assertSame(7, (int) $this->row('pengajuan_skl', $pengajuanId)['id_prodi']);
    }

    private function resolver(): object
    {
        $resolver = new class () extends SklController {
            public function namaProdi(array $pengajuan): string
            {
                return $this->resolveNamaProdi($pengajuan);
            }

            public function idProdi(string $npm, ?array $terplot): ?int
            {
                return $this->resolveIdProdi($npm, $terplot);
            }
        };

        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/skl'), null, new UserAgent());
        $resolver->initController($request, new Response(new App()), service('logger'));

        return $resolver;
    }

    private function insertMahasiswa(?int $idProdi): void
    {
        \Config\Database::connect()->table('mahasiswa')->insert([
            'npm' => self::NPM, 'nama' => 'Mahasiswa Prodi Kosong', 'id_prodi' => $idProdi,
        ]);
    }

    private function insertTerplot(?int $idProdi): int
    {
        $db = \Config\Database::connect();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert([
            'npm' => self::NPM, 'nama' => 'Mahasiswa Prodi Kosong', 'status' => 'baru',
            'kode_semester' => '2026-1', 'id_prodi' => $idProdi,
        ]);

        return (int) $db->insertID();
    }

    private function row(string $table, int $id): array
    {
        return (array) \Config\Database::connect()->table($table)->where('id', $id)->get()->getRowArray();
    }

    private function mockEmailService(): object
    {
        $captured = (object) ['message' => null, 'sendCount' => 0];

        $mock = new class($captured) extends Email {
            private $captured;

            public function __construct($captured)
            {
                parent::__construct(config('Email'));
                $this->captured = $captured;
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
                return $this;
            }

            public function setSubject($subject)
            {
                return $this;
            }

            public function setMessage($body)
            {
                $this->captured->message = $body;
                return $this;
            }

            public function send($autoClear = true)
            {
                $this->captured->sendCount++;
                return true;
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

    private function buatTabel(string $nama, array $fields, string $primaryKey = 'id'): void
    {
        $forge = \Config\Database::forge();
        $forge->addField($fields);
        $forge->addKey($primaryKey, true);
        $forge->createTable($nama, true);
    }
}
