<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PengambilanIjazahController;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\Files\FileCollection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use ReflectionProperty;

/**
 * B-42 - Form pengambilan ijazah khusus mahasiswa berstatus wisudawan.
 *
 * @internal
 */
final class PengambilanIjazahTest extends CIUnitTestCase
{
    private const NPM = '2099000420';

    private const TABLES = [
        'pengambilan_ijazah',
        'pendaftaran_wisuda',
        'mahasiswa_terplot_sk_yudisium',
        'jawaban_tracer_studi_awal',
    ];

    /** @var string[] */
    private $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'prodi' => $vc(100), 'kode_semester' => $vc(20),
            'status_biodata' => $vc(20), 'status_berkas' => $vc(20), 'status_verifikasi' => $vc(20),
            'status_wisudawan' => $vc(30), 'tanggal_wisuda' => ['type' => 'DATE', 'null' => true],
            'tgl_approval_wisudawan' => $dt, 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', [
            'id' => $id, 'npm' => $vc(20),
        ]);
        \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')->insert([
            'npm' => self::NPM, 'nama' => 'Fajar Nugroho', 'kode_semester' => '2026-2',
        ]);
        \Config\Database::connect()->table('jawaban_tracer_studi_awal')->insert([
            'npm' => self::NPM,
        ]);
        \Config\Database::connect()->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $this->tempFiles = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $db = \Config\Database::connect();
        if ($db->tableExists('pengambilan_ijazah')) {
            foreach ($db->table('pengambilan_ijazah')->get()->getResultArray() as $row) {
                if (! empty($row['file_berkas'])) {
                    GraduateInputValidator::deleteGraduateUploadFiles('ijazah', (string) $row['file_berkas']);
                }
            }
        }

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testHanyaMahasiswaBerstatusWisudawanYangDapatMembukaForm(): void
    {
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'index', ['mahasiswa']));
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'index', ['alumni']));
        $this->assertFalse(AccessControl::canAccess('PengambilanIjazahController', 'index', ['dosen']));

        // Mahasiswa baru calon wisudawan (status_berkas DISETUJUI, tapi status_wisudawan masih MENUNGGU)
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Fajar Nugroho',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-2',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'MENUNGGU',
        ]);
        $this->setMahasiswaSession(['mahasiswa']);

        $htmlBlocked = $this->controller('get', [])->index();
        $this->assertIsString($htmlBlocked);
        $this->assertStringContainsString('Pengambilan Ijazah Belum Dapat Diakses', $htmlBlocked);
        $this->assertStringNotContainsString('id="formPengambilanIjazah"', $htmlBlocked);

        // Setelah status_wisudawan = DISETUJUI (B-36) -> form terbuka
        \Config\Database::connect()->table('pendaftaran_wisuda')
            ->where('npm', self::NPM)
            ->update(['status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20']);

        $htmlOpen = $this->controller('get', [])->index();
        $this->assertIsString($htmlOpen);
        $this->assertStringContainsString('id="formPengambilanIjazah"', $htmlOpen);
        $this->assertStringContainsString('name="file_berkas"', $htmlOpen);
        $this->assertStringContainsString('name="tanggal_pengambilan"', $htmlOpen);
        $this->assertStringContainsString('name="nama_penerima"', $htmlOpen);
    }

    public function testDataWajibHarusTerisiSebelumFormDapatDikirim(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['mahasiswa', 'alumni']);

        // 1. Tanggal pengambilan kosong -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'HARDCOVER',
            'tanggal_pengambilan' => '',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ])->submit();
        $this->assertSame('Tanggal Pengambilan Tidak Valid', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());

        // 2. Perwakilan tanpa nama penerima -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'HARDCOVER',
            'tanggal_pengambilan' => '2026-12-28',
            'jenis_penerima'      => 'PERWAKILAN',
            'nama_penerima'       => '   ',
        ])->submit();
        $this->assertSame('Nama Penerima Wajib Diisi', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());

        // 3. Tanpa unggahan berkas -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'HARDCOVER',
            'tanggal_pengambilan' => '2026-12-28',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ])->submit();
        $this->assertSame('Berkas Wajib Diunggah', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());
    }

    public function testSubmitFormValidMenyimpanBerkasDanStatusMenjadiMenungguVerifikasiStaf(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['alumni']);

        $uploadedFile = $this->createDummyPdfUpload();

        $this->controller('post', [
            'jenis_berkas'        => 'HARDCOVER_DAN_SKL',
            'tanggal_pengambilan' => '2026-12-28',
            'jenis_penerima'      => 'PERWAKILAN',
            'nama_penerima'       => 'Bapak Budi Santoso',
            'hubungan_penerima'   => 'Orang Tua',
        ], $uploadedFile)->submit();

        $row = \Config\Database::connect()->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row);
        $this->assertSame('MENUNGGU', $row['status']);
        $this->assertSame('HARDCOVER_SKL', $row['jenis_berkas']);
        $this->assertSame('2026-12-28', $row['tanggal_pengambilan']);
        $this->assertSame('PERWAKILAN', $row['jenis_penerima']);
        $this->assertSame('Bapak Budi Santoso', $row['nama_penerima']);
        $this->assertSame('Orang Tua', $row['hubungan_penerima']);
        $this->assertNotEmpty($row['file_berkas']);

        $resolvedPath = GraduateInputValidator::resolveGraduateUploadPath('ijazah', (string) $row['file_berkas']);
        $this->assertNotNull($resolvedPath, 'Berkas Hardcover/SKL harus tersimpan aman di WRITEPATH');

        // Saat dibuka ulang, halaman menampilkan status "Menunggu Verifikasi Staf"
        $htmlAfter = $this->controller('get', [])->index();
        $this->assertIsString($htmlAfter);
        $this->assertStringContainsString('Menunggu Verifikasi Staf', $htmlAfter);
        $this->assertStringContainsString('Bapak Budi Santoso', $htmlAfter);
    }

    private function seedWisudawan(): void
    {
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Fajar Nugroho',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-2',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'DISETUJUI',
            'tanggal_wisuda'    => '2026-12-20',
        ]);
    }

    private function setMahasiswaSession(array $roles): void
    {
        session()->set('user_session', [
            'id'    => self::NPM,
            'npm'   => self::NPM,
            'nama'  => 'Fajar Nugroho',
            'roles' => $roles,
        ]);
    }

    private function createDummyPdfUpload(): UploadedFile
    {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ijazah_test_' . uniqid('', true) . '.pdf';
        file_put_contents($tmp, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
        $this->tempFiles[] = $tmp;

        return new class($tmp, 'bukti_hardcover.pdf') extends UploadedFile {
            public function isValid(): bool
            {
                return true;
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false)
            {
                $dest = rtrim($targetPath, "\\/") . DIRECTORY_SEPARATOR . ($name ?? $this->getName());
                copy($this->getTempName(), $dest);
                $this->hasMoved = true;
                return new \CodeIgniter\Files\File($dest);
            }
        };
    }

    private function controller(string $method, array $post, ?UploadedFile $file = null): PengambilanIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/pengambilan_ijazah'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);

        if ($file !== null) {
            $collection = new FileCollection();
            $prop = new ReflectionProperty(FileCollection::class, 'files');
            $prop->setAccessible(true);
            $prop->setValue($collection, ['file_berkas' => $file]);

            $reqProp = new ReflectionProperty(IncomingRequest::class, 'files');
            $reqProp->setAccessible(true);
            $reqProp->setValue($request, $collection);
        }

        $controller = new PengambilanIjazahController();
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
