<?php

namespace Tests\Unit;

use App\Commands\PindahkanBerkasLamaGraduate;
use App\Controllers\TheGraduateWeb\SklController;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-85 - Keamanan unduhan dan penyimpanan berkas SKL.
 *
 * @internal
 */
final class SklBerkasSecurityTest extends CIUnitTestCase
{
    private const NPM_A = '2099000101';
    private const NPM_B = '2099000102';

    /** @var string */
    private $fileA;

    /** @var string[] */
    private $cleanup = [];

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();

        $forge->dropTable('berkas_pengajuan_skl', true);
        $forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pengajuan_id'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'npm'              => ['type' => 'VARCHAR', 'constraint' => 20],
            'persyaratan_id'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'nama_persyaratan' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'nama_file'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'ukuran_kb'        => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('berkas_pengajuan_skl', true);

        $forge->dropTable('jawaban_tracer_studi_awal', true);
        $forge->addField([
            'id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'npm' => ['type' => 'VARCHAR', 'constraint' => 20],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('jawaban_tracer_studi_awal', true);

        $db = \Config\Database::connect();
        $db->table('jawaban_tracer_studi_awal')->insertBatch([['npm' => self::NPM_A], ['npm' => self::NPM_B]]);

        // Berkas milik mahasiswa A dengan nama simpanan acak
        $this->fileA = GraduateInputValidator::randomStoredFileName('skl', 'pdf');
        $this->tulisBerkas('skl', $this->fileA, '%PDF-1.4 berkas milik A');
        $db->table('berkas_pengajuan_skl')->insert([
            'npm'              => self::NPM_A,
            'persyaratan_id'   => 1,
            'nama_persyaratan' => 'Lembar Pengesahan',
            'nama_file'        => $this->fileA,
            'ukuran_kb'        => 1,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanup as $path) {
            if (is_file($path)) {
                @unlink($path);
            } elseif (is_dir($path)) {
                @rmdir($path);
            }
        }

        session()->remove('user_session');
        $forge = \Config\Database::forge();
        $forge->dropTable('berkas_pengajuan_skl', true);
        $forge->dropTable('jawaban_tracer_studi_awal', true);

        parent::tearDown();
    }

    /* ------------------------------------------------------------------
     |  AC 2: mahasiswa lain ditolak, termasuk bila baris tidak ada (tolak bawaan)
     | ------------------------------------------------------------------ */

    public function testMahasiswaLainDitolak403(): void
    {
        $response = $this->preview($this->sesiMahasiswa(self::NPM_B), $this->fileA);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringNotContainsString('berkas milik A', (string) $response->getBody());
    }

    public function testDitolakBilaBerkasTidakTercatatDiDatabase(): void
    {
        $tanpaBaris = GraduateInputValidator::randomStoredFileName('skl', 'pdf');
        $this->tulisBerkas('skl', $tanpaBaris, '%PDF-1.4 berkas tanpa baris');

        $response = $this->preview($this->sesiMahasiswa(self::NPM_A), $tanpaBaris);

        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringNotContainsString('berkas tanpa baris', (string) $response->getBody());
    }

    public function testBerkasTidakAdaTetap403BagiMahasiswaAgarTidakBisaDitebak(): void
    {
        $response = $this->preview($this->sesiMahasiswa(self::NPM_B), 'skl_' . str_repeat('0', 32) . '.pdf');

        $this->assertSame(403, $response->getStatusCode());
    }

    /* ------------------------------------------------------------------
     |  AC 3: regresi akses sah
     | ------------------------------------------------------------------ */

    public function testPemilikDapatMembukaBerkasnyaSendiri(): void
    {
        $response = $this->preview($this->sesiMahasiswa(self::NPM_A), $this->fileA);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('%PDF-1.4 berkas milik A', (string) $response->getBody());
        $this->assertStringContainsString(
            'filename="SKL_' . self::NPM_A . '_lembar_pengesahan.pdf"',
            $response->getHeaderLine('Content-Disposition'),
            'Nama tampilan tetap terbaca walau nama simpanan acak'
        );
    }

    public function testTendikDapatMembukaBerkasMahasiswaManaPun(): void
    {
        $response = $this->preview(['id' => 7, 'akun_id' => 7, 'nama' => 'Staf', 'roles' => ['tendik']], $this->fileA);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('%PDF-1.4 berkas milik A', (string) $response->getBody());
    }

    /* ------------------------------------------------------------------
     |  AC 5: nama simpanan acak
     | ------------------------------------------------------------------ */

    public function testNamaSimpananAcakTidakMemuatNpm(): void
    {
        $a = GraduateInputValidator::randomStoredFileName('skl', 'PDF');
        $b = GraduateInputValidator::randomStoredFileName('skl', 'pdf');

        $this->assertMatchesRegularExpression('/^skl_[0-9a-f]{32}\.pdf$/', $a);
        $this->assertNotSame($a, $b);
        $this->assertDoesNotMatchRegularExpression('/^skl_\d{10}_/', $a);
        $this->assertNotNull(
            preg_match('/^[a-zA-Z0-9_\.-]+$/', $a) ? $a : null,
            'Nama acak harus lolos allowlist resolveGraduateUploadPath()'
        );
    }

    public function testUnggahSklMemakaiNamaAcakDanTetapMemetakanPemilik(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/SklController.php');

        $this->assertStringContainsString("randomStoredFileName('skl', \$ext)", $source);
        $this->assertStringNotContainsString("'skl_' . \$npm", $source, 'Pola skl_<npm>_ tidak boleh dipakai lagi');
        // Pemetaan nama acak -> pemilik tetap disimpan di berkas_pengajuan_skl
        $this->assertMatchesRegularExpression("/'npm'\s*=>\s*\\\$npm,.*'nama_file'\s*=>\s*\\\$newFileName/s", $source);
    }

    public function testNamaSklResmiMengikutiFormatDosen(): void
    {
        $nama = GraduateInputValidator::sklResmiFileName('2021010001', "Siti Nur'aini Zoë", mktime(6, 59, 0, 12, 3, 2026), 'PDF');

        $this->assertSame('SKL_Resmi_2021010001_siti_nur_aini_zoe_20261203065900.pdf', $nama);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9_\.-]+$/', $nama);
    }

    /* ------------------------------------------------------------------
     |  AC 1 & 4: tidak ada berkas SKL tersisa di webroot + aturan blokir
     | ------------------------------------------------------------------ */

    public function testFolderPublikSklMemilikiAturanBlokir(): void
    {
        foreach (['skl', 'skl_resmi', 'berkas', 'foto'] as $sub) {
            $htaccess = FCPATH . 'uploads/graduate/' . $sub . '/.htaccess';
            $this->assertFileExists($htaccess, "{$sub}/ wajib punya .htaccess");
            $this->assertMatchesRegularExpression('/Require all denied|Deny from all/i', (string) file_get_contents($htaccess));
        }
    }

    public function testCommandMemindahkanBerkasLamaKeWritable(): void
    {
        $publicBase = WRITEPATH . 'tmp_b85_public_' . bin2hex(random_bytes(4));
        $nama       = 'skl_2099000101_lama_' . bin2hex(random_bytes(4)) . '.pdf';
        @mkdir($publicBase . '/skl', 0755, true);
        file_put_contents($publicBase . '/skl/' . $nama, '%PDF lama');
        file_put_contents($publicBase . '/skl/.htaccess', 'Require all denied');
        $this->cleanup[] = GraduateInputValidator::graduateUploadDir('skl') . $nama;
        array_push($this->cleanup, $publicBase . '/skl/' . $nama, $publicBase . '/skl/.htaccess', $publicBase . '/skl', $publicBase);

        // Dry-run tidak mengubah apa pun
        $dry = PindahkanBerkasLamaGraduate::pindahkan($publicBase, true);
        $this->assertSame(1, $dry['moved']);
        $this->assertFileExists($publicBase . '/skl/' . $nama);

        $hasil = PindahkanBerkasLamaGraduate::pindahkan($publicBase, false);
        $this->assertSame(1, $hasil['moved']);
        $this->assertFileDoesNotExist($publicBase . '/skl/' . $nama, 'Berkas harus hilang dari folder publik');
        $this->assertFileExists($publicBase . '/skl/.htaccess', '.htaccess tetap di tempat');
        $this->assertSame('%PDF lama', file_get_contents(GraduateInputValidator::graduateUploadDir('skl') . $nama));
    }

    /* ------------------------------------------------------------------
     |  Helper
     | ------------------------------------------------------------------ */

    private function sesiMahasiswa(string $npm): array
    {
        return ['id' => $npm, 'npm' => $npm, 'nama' => 'Mahasiswa ' . $npm, 'roles' => ['mahasiswa']];
    }

    private function preview(array $session, string $fileName)
    {
        session()->set('user_session', $session);

        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/skl/preview/' . $fileName), null, new UserAgent());
        $request->setMethod('get');

        $controller = new SklController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->previewBerkas($fileName);
    }

    private function tulisBerkas(string $sub, string $nama, string $isi): void
    {
        $dir = GraduateInputValidator::graduateUploadDir($sub);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . $nama, $isi);
        $this->cleanup[] = $dir . $nama;
    }
}
