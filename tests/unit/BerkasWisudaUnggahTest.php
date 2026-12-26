<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-31 - Unggah dokumen persyaratan pendaftaran wisuda.
 *
 * @internal
 */
final class BerkasWisudaUnggahTest extends CIUnitTestCase
{
    private const NPM = '2099000401';

    private const TABLES = [
        'pendaftaran_wisuda', 'berkas_pendaftaran_wisuda', 'persyaratan_wisuda',
        'mahasiswa_terplot_sk_yudisium', 'jawaban_tracer_studi_awal', 'pengajuan_skl',
    ];

    /** @var int */
    private $pendaftaranId;
    /** @var int */
    private $idIjazah;
    /** @var int */
    private $idSkl;
    /** @var int */
    private $idNonaktif;
    /** @var string */
    private $fileSklResmi;

    /** @var string[] */
    private $berkasDibuat = [];

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $int  = ['type' => 'INT', 'null' => true];
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $text = ['type' => 'TEXT', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'email' => $vc(), 'prodi' => $vc(), 'kode_semester' => $vc(20),
            'tanggal_lulus' => ['type' => 'DATE', 'null' => true], 'pas_foto' => $vc(255),
            'status_biodata' => $vc(20), 'catatan_biodata' => $text,
            'status_berkas' => $vc(20), 'catatan_berkas' => $text,
            'status_verifikasi' => $vc(20), 'catatan_verifikasi' => $text,
            'status_wisudawan' => $vc(20), 'diverifikasi_oleh' => $int, 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('berkas_pendaftaran_wisuda', [
            'id' => $id, 'pendaftaran_id' => $int, 'persyaratan_id' => $int, 'nama_persyaratan' => $vc(),
            'nama_file' => $vc(255), 'ukuran_kb' => $int, 'status_berkas' => $vc(20), 'catatan' => $text,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('persyaratan_wisuda', [
            'id' => $id, 'nama' => $vc(), 'keterangan' => $text, 'tipe_file' => $vc(50), 'max_size_kb' => $int,
            'is_wajib' => $int, 'urutan' => $int, 'status' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'id_prodi' => $int, 'kode_semester' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $id, 'npm' => $vc(20)]);
        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'status' => $vc(20), 'file_skl' => $vc(255),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);

        $db = \Config\Database::connect();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'nama' => 'Dewi Anggraini', 'kode_semester' => '2026-1']);
        $db->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);

        $db->table('persyaratan_wisuda')->insert(['nama' => 'Fotocopy Berwarna Ijazah SMA', 'tipe_file' => 'pdf,jpg', 'max_size_kb' => 2048, 'is_wajib' => 1, 'urutan' => 1, 'status' => 'AKTIF']);
        $this->idIjazah = (int) $db->insertID();
        $db->table('persyaratan_wisuda')->insert(['nama' => 'Surat Keterangan Kelulusan (SKL)', 'tipe_file' => 'pdf', 'max_size_kb' => 2048, 'is_wajib' => 1, 'urutan' => 2, 'status' => 'AKTIF']);
        $this->idSkl = (int) $db->insertID();
        $db->table('persyaratan_wisuda')->insert(['nama' => 'Dokumen Lama', 'tipe_file' => 'pdf', 'max_size_kb' => 2048, 'is_wajib' => 0, 'urutan' => 3, 'status' => 'NON-AKTIF']);
        $this->idNonaktif = (int) $db->insertID();

        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Dewi Anggraini', 'status_biodata' => 'DISETUJUI',
            'status_berkas' => 'DRAFT', 'status_verifikasi' => 'DRAFT',
        ]);
        $this->pendaftaranId = (int) $db->insertID();

        $this->fileSklResmi = 'SKL_Resmi_' . self::NPM . '_uji_' . bin2hex(random_bytes(4)) . '.pdf';

        session()->set('user_session', ['id' => self::NPM, 'npm' => self::NPM, 'nama' => 'Dewi Anggraini', 'roles' => ['mahasiswa']]);
    }

    protected function tearDown(): void
    {
        @unlink(GraduateInputValidator::graduateUploadDir('skl_resmi') . $this->fileSklResmi);
        @unlink(GraduateInputValidator::graduateUploadDir('berkas') . PendaftaranWisudaController::namaBerkasSklOtomatis(self::NPM, $this->fileSklResmi));
        foreach ($this->berkasDibuat as $file) {
            @unlink($file);
        }

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    /**
     * @dataProvider persyaratanTidakValidProvider
     */
    public function testUnggahDitolakBilaPersyaratanTidakValid(string $kunci, string $pesan): void
    {
        $ids = ['nol' => 0, 'tidak_ada' => 99999, 'nonaktif' => $this->idNonaktif, 'skl' => $this->idSkl];

        $json = $this->json($this->controller('post', [
            'persyaratan_id'   => $ids[$kunci],
            'nama_persyaratan' => 'Fotocopy Berwarna Ijazah SMA',
        ])->uploadBerkas());

        $this->assertFalse($json['success']);
        $this->assertStringContainsString($pesan, $json['message']);
        $this->assertSame(0, \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->countAllResults());
    }

    public function persyaratanTidakValidProvider(): array
    {
        return [
            'id nol (bypass aturan bawaan)' => ['nol', 'tidak valid atau sudah tidak aktif'],
            'id tidak ada'                  => ['tidak_ada', 'tidak valid atau sudah tidak aktif'],
            'persyaratan non-aktif'         => ['nonaktif', 'tidak valid atau sudah tidak aktif'],
            'persyaratan SKL'               => ['skl', 'diisi otomatis dari SKL resmi'],
        ];
    }

    public function testPersyaratanValidLanjutKeValidasiFile(): void
    {
        $json = $this->json($this->controller('post', ['persyaratan_id' => $this->idIjazah])->uploadBerkas());

        $this->assertFalse($json['success']);
        $this->assertStringContainsString('tidak valid atau tidak dipilih', $json['message']);
    }

    /**
     * BUG-08: draft pendaftaran yang dibuat saat unggah berkas pertama mengikuti
     * semester terplot mahasiswa, bukan semester aktif.
     */
    public function testDraftDariUnggahBerkasMengikutiSemesterTerplot(): void
    {
        $db = \Config\Database::connect();
        $db->table('pendaftaran_wisuda')->where('npm', self::NPM)->delete();

        $buatTabelSemester = ! $db->tableExists('semester_graduate');
        if ($buatTabelSemester) {
            $this->buatTabel('semester_graduate', [
                'id'     => ['type' => 'INTEGER', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'kode'   => ['type' => 'VARCHAR', 'constraint' => 20],
                'nama'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            ]);
        }
        // Hanya pakai kolom yang dibaca getActiveSemester() (kode, status): tabel buatan test lain bisa berbeda skema.
        $db->table('semester_graduate')->insert(['kode' => '2099-2', 'status' => 'AKTIF']);

        try {
            $this->controller('post', ['persyaratan_id' => 0])->uploadBerkas();

            $draft = $db->table('pendaftaran_wisuda')->where('npm', self::NPM)->get()->getRowArray();
            $this->assertIsArray($draft, 'Draft pendaftaran harus dibuat saat unggah berkas pertama.');
            $this->assertSame('2026-1', $draft['kode_semester'], 'Draft harus memakai semester terplot, bukan semester aktif.');
        } finally {
            if ($buatTabelSemester) {
                \Config\Database::forge()->dropTable('semester_graduate', true);
            } else {
                $db->table('semester_graduate')->where('kode', '2099-2')->delete();
            }
        }
    }

    public function testNamaDokumenTidakLagiDiambilDariBrowser(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/PendaftaranWisudaController.php');

        $this->assertStringNotContainsString("getPost('nama_persyaratan')", $source);
    }

    public function testAturanUnggahPerDokumen(): void
    {
        $aturan = PendaftaranWisudaController::aturanUnggahPersyaratan(['tipe_file' => '.PDF, jpg ,', 'max_size_kb' => 1024]);
        $this->assertSame(['pdf', 'jpg'], $aturan['exts']);
        $this->assertSame(1024, $aturan['maxKb']);

        $bawaan = PendaftaranWisudaController::aturanUnggahPersyaratan(['tipe_file' => '', 'max_size_kb' => 0]);
        $this->assertSame(['pdf', 'jpg', 'jpeg', 'png'], $bawaan['exts']);
        $this->assertSame(5120, $bawaan['maxKb']);
    }

    /**
     * @dataProvider namaSklProvider
     */
    public function testDeteksiPersyaratanSkl(string $nama, bool $skl): void
    {
        $this->assertSame($skl, PendaftaranWisudaController::isPersyaratanSkl(['nama' => $nama]));
    }

    public function namaSklProvider(): array
    {
        return [
            ['Surat Keterangan Kelulusan (SKL)', true],
            ['SKL Resmi', true],
            ['Surat Keterangan Lulus', true],
            ['Fotocopy Berwarna Ijazah SMA', false],
            ['Sertifikat TOEIC', false],
            ['Pas Foto Berwarna', false],
        ];
    }

    public function testDokumenSklMenungguSaatSklBelumTerbit(): void
    {
        $html = $this->controller('get', [])->berkasWisuda();

        $this->assertIsString($html);
        $this->assertStringContainsString('Menunggu SKL', $html);
        $this->assertStringContainsString('Diisi otomatis dari SKL resmi', $html);
        $this->assertSame(0, \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->countAllResults());
    }

    public function testSklResmiTerbitMengisiDokumenSklOtomatisDanIdempoten(): void
    {
        $this->terbitkanSkl();

        $html = $this->controller('get', [])->berkasWisuda();
        $this->assertIsString($html);
        $this->assertStringContainsString('Otomatis', $html);

        $namaOtomatis = PendaftaranWisudaController::namaBerkasSklOtomatis(self::NPM, $this->fileSklResmi);
        $rows = \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->get()->getResultArray();
        $this->assertCount(1, $rows);
        $this->assertSame($this->idSkl, (int) $rows[0]['persyaratan_id']);
        $this->assertSame('Surat Keterangan Kelulusan (SKL)', $rows[0]['nama_persyaratan']);
        $this->assertSame($namaOtomatis, $rows[0]['nama_file']);
        $this->assertTrue(PendaftaranWisudaController::isBerkasSklOtomatis($namaOtomatis));
        $this->assertFileExists(GraduateInputValidator::graduateUploadDir('berkas') . $namaOtomatis);

        $this->controller('get', [])->berkasWisuda();
        $this->assertSame(1, \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->countAllResults(), 'Tidak dobel');
    }

    public function testKirimBerhasilTanpaUnggahSklManual(): void
    {
        $this->terbitkanSkl();
        \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->insert([
            'pendaftaran_id' => $this->pendaftaranId, 'persyaratan_id' => $this->idIjazah,
            'nama_persyaratan' => 'Fotocopy Berwarna Ijazah SMA', 'nama_file' => 'berkas_' . self::NPM . '_ijazah.pdf', 'status_berkas' => 'DRAFT',
        ]);

        $this->controller('post', [])->submitBerkas();

        $this->assertSame('Berkas Berhasil Dikirim', session()->getFlashdata('message')['title'] ?? null);
        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $row['status_berkas']);
    }

    public function testBerkasSklOtomatisTidakDapatDihapus(): void
    {
        $this->terbitkanSkl();
        $this->controller('get', [])->berkasWisuda();
        $berkas = \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->get()->getRowArray();

        $json = $this->json($this->controller('post', [])->hapusBerkas((int) $berkas['id']));

        $this->assertFalse($json['success']);
        $this->assertStringContainsString('tidak dapat dihapus', $json['message']);
        $this->assertSame(1, \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->countAllResults());
    }

    public function testViewMemvalidasiFormatDanUkuranDiBrowser(): void
    {
        $view = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/mahasiswa/berkas_wisuda.php');

        $this->assertStringContainsString('Format File Tidak Sesuai', $view);
        $this->assertStringContainsString('Ukuran File Terlalu Besar', $view);
        $this->assertStringContainsString("attr('data-max-kb')", $view);
    }

    private function terbitkanSkl(): void
    {
        $dir = GraduateInputValidator::graduateUploadDir('skl_resmi');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . $this->fileSklResmi, "%PDF-1.4\n% SKL uji\n");

        \Config\Database::connect()->table('pengajuan_skl')->insert([
            'npm' => self::NPM, 'nama' => 'Dewi Anggraini', 'status' => 'disetujui', 'file_skl' => $this->fileSklResmi,
        ]);
    }

    private function json($response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($data);

        return $data;
    }

    private function controller(string $method, array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/berkas_wisuda'), null, new UserAgent());
        $request->setMethod($method);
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
