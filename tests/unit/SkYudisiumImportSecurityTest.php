<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\NotificationController;
use App\Controllers\TheGraduateWeb\SkYudisiumController;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * B-83 - Keamanan unggahan file Excel SK Yudisium.
 *
 * Mencakup sanitasi notifikasi, validasi karakter nama, pencegahan formula
 * injection, batas 2.000 baris, dan blokir total penyimpanan saat ada error.
 *
 * @internal
 */
final class SkYudisiumImportSecurityTest extends CIUnitTestCase
{
    private const TABLE = 'mahasiswa_terplot_sk_yudisium';

    /** @var string[] */
    private $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();
        $forge->dropTable(self::TABLE, true);
        $forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'npm'                 => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama'                => ['type' => 'VARCHAR', 'constraint' => 150],
            'id_prodi'            => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'baru'],
            'tanggal_sk_yudisium' => ['type' => 'DATE', 'null' => true],
            'kode_semester'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'uploaded_by'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'uploaded_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable(self::TABLE, true);

        session()->set('user_session', [
            'id'      => 99,
            'akun_id' => 99,
            'nama'    => 'Staf Tendik',
            'email'   => 'tendik@yarsi.ac.id',
            'roles'   => ['tendik'],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        session()->remove(['user_session', 'sk_yudisium_plot_preview']);
        \Config\Database::forge()->dropTable(self::TABLE, true);

        parent::tearDown();
    }

    /* ------------------------------------------------------------------
     |  Validasi karakter nama (AC 3)
     | ------------------------------------------------------------------ */

    public function testNamaWajarDiterima(): void
    {
        $namaValid = [
            'Siti Nurhaliza',
            "Siti Nur'aini",
            'Muh. Al-Fatih',
            'Zoë Ángela',
            "Ni Luh Putu D\u{2019}Arcy",
        ];

        foreach ($namaValid as $nama) {
            $hasil = GraduateInputValidator::validateNamaMahasiswa($nama);
            $this->assertTrue($hasil['valid'], "Nama '{$nama}' seharusnya valid: " . ($hasil['error'] ?? ''));
            $this->assertSame($nama, $hasil['value']);
        }
    }

    public function testNamaBerisiTagHtmlAtauKarakterLainDitolak(): void
    {
        $namaTidakValid = [
            "<script>alert('xss')</script>",
            '<img src=x onerror=alert(1)>',
            'Budi > Andi',
            'Budi123',
            'Budi; DROP TABLE',
            'Budi "Jago"',
            'Budi_Santoso',
            '...',
        ];

        foreach ($namaTidakValid as $nama) {
            $hasil = GraduateInputValidator::validateNamaMahasiswa($nama);
            $this->assertFalse($hasil['valid'], "Nama '{$nama}' seharusnya ditolak");
            $this->assertNotEmpty($hasil['error']);
        }
    }

    /* ------------------------------------------------------------------
     |  Formula injection (AC 4)
     | ------------------------------------------------------------------ */

    public function testNilaiBerawalanKarakterRumusTerdeteksi(): void
    {
        foreach (['=1+1', '+62812', '-Budi', '@SUM(A1)', '  =HYPERLINK("http://x")', "\t=CMD"] as $nilai) {
            $this->assertTrue(GraduateInputValidator::isFormulaLike($nilai), "'{$nilai}' harus dianggap rumus");
        }

        foreach (['Budi', 'Al-Fatih', '2021010001', '', null, 2021010001, 3.5] as $nilai) {
            $this->assertFalse(GraduateInputValidator::isFormulaLike($nilai), var_export($nilai, true) . ' bukan rumus');
        }
    }

    public function testNamaBerawalanRumusDitolakDenganPesanRumus(): void
    {
        foreach (['=HYPERLINK("http://evil","klik")', '+Budi', '-Budi', '@Budi'] as $nama) {
            $hasil = GraduateInputValidator::validateNamaMahasiswa($nama);
            $this->assertFalse($hasil['valid'], "'{$nama}' harus ditolak");
            $this->assertStringContainsString('rumus', (string) $hasil['error']);
        }
    }

    public function testSelRumusPadaBerkasExcelTerdeteksiSaatDibacaSepertiController(): void
    {
        $path = $this->buatXlsx(static function ($sheet): void {
            $sheet->setCellValue('A1', 'nama');
            $sheet->setCellValue('B1', 'npm');
            $sheet->setCellValue('C1', 'status');
            $sheet->setCellValue('A2', '=HYPERLINK("http://evil","Klik")');
            $sheet->setCellValueExplicit('B2', '2021010001', DataType::TYPE_STRING);
            $sheet->setCellValue('C2', 'baru');
            $sheet->setCellValueExplicit('A3', '@SUM(1+1)', DataType::TYPE_STRING);
        });

        // Pembacaan identik dengan SkYudisiumController::upload()
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        $selRumus = $sheet->getCell('A2');
        $this->assertTrue(
            $selRumus->getDataType() === DataType::TYPE_FORMULA
            || GraduateInputValidator::isFormulaLike($selRumus->getValue())
        );
        $this->assertTrue(GraduateInputValidator::isFormulaLike($sheet->getCell('A3')->getValue()));
        $this->assertFalse(GraduateInputValidator::isFormulaLike($sheet->getCell('B2')->getValue()));
    }

    /* ------------------------------------------------------------------
     |  Batas 2.000 baris (AC 5)
     | ------------------------------------------------------------------ */

    public function testBatasBarisTepat2000Diterima(): void
    {
        $path = $this->buatXlsxDenganBaris(2000);

        $jumlah = GraduateInputValidator::countSpreadsheetDataRows($path, 'Xlsx');

        $this->assertSame(2000, $jumlah);
        $this->assertLessThanOrEqual(GraduateInputValidator::MAX_IMPORT_ROWS, $jumlah);
    }

    public function testLebihDari2000BarisMelampauiBatas(): void
    {
        $path = $this->buatXlsxDenganBaris(2001);

        $jumlah = GraduateInputValidator::countSpreadsheetDataRows($path, 'Xlsx');

        $this->assertSame(2001, $jumlah);
        $this->assertGreaterThan(GraduateInputValidator::MAX_IMPORT_ROWS, $jumlah);
    }

    public function testBatasBarisDiperiksaSebelumBerkasDimuatPenuh(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/SkYudisiumController.php');

        $posHitung = strpos($source, 'countSpreadsheetDataRows(');
        $posLoad   = strpos($source, '$reader->load($file->getTempName())');

        $this->assertNotFalse($posHitung);
        $this->assertNotFalse($posLoad);
        $this->assertLessThan($posLoad, $posHitung, 'Jumlah baris harus dicek sebelum $reader->load() agar memori aman');
    }

    /* ------------------------------------------------------------------
     |  Blokir total penyimpanan & pesan baris/kolom (AC 3, T-09)
     | ------------------------------------------------------------------ */

    public function testSimpanDiblokirTotalBilaMasihAdaBarisBermasalah(): void
    {
        session()->set('sk_yudisium_plot_preview', [
            'valid' => [
                ['npm' => '2021010001', 'nama' => 'Budi Santoso', 'status' => 'baru', 'tanggal_sk_yudisium' => null],
            ],
            'errors' => [
                [
                    'baris'  => 3,
                    'kolom'  => 'nama (kolom A)',
                    'npm'    => '2021010002',
                    'nama'   => '<script>alert(1)</script>',
                    'status' => 'baru',
                    'pesan'  => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.',
                ],
            ],
            'countValid' => 1,
            'countError' => 1,
        ]);

        $controller = new SkYudisiumController();
        $controller->initController($this->postRequest('graduate/skYudisiumSave'), service('response'), service('logger'));
        $response = $controller->save();

        $this->assertStringContainsString('skYudisiumPreview', (string) $response->getHeaderLine('Location'));
        $this->assertSame(0, \Config\Database::connect()->table(self::TABLE)->countAllResults(), 'Tidak boleh ada baris yang tersimpan');

        $flash = session()->getFlashdata('message');
        $this->assertIsArray($flash);
        $this->assertSame('Penyimpanan Diblokir', $flash['title']);
    }

    public function testPratinjauMenampilkanKolomDanMenyembunyikanTombolSimpan(): void
    {
        $preview = [
            'valid'  => [['npm' => '2021010001', 'nama' => 'Budi Santoso', 'status' => 'baru', 'tanggal_sk_yudisium' => null]],
            'errors' => [[
                'baris'  => 7,
                'kolom'  => 'nama (kolom A)',
                'npm'    => '2021010002',
                'nama'   => '<script>alert(1)</script>',
                'status' => 'baru',
                'pesan'  => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.',
            ]],
            'countValid'    => 1,
            'countError'    => 1,
            'semester_nama' => 'Semester Ganjil 2026/2027',
        ];

        $html = view('The-Graduate-Web/admin_tendik/sk_yudisium_preview', [
            'title'   => 'Pratinjau',
            'user'    => session()->get('user_session'),
            'role'    => ['tendik'],
            'preview' => $preview,
        ]);

        $this->assertStringContainsString('nama (kolom A)', $html);
        $this->assertStringContainsString('Penyimpanan diblokir', $html);
        $this->assertStringNotContainsString('graduate/skYudisiumSave', $html, 'Tombol simpan harus disembunyikan');
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    /* ------------------------------------------------------------------
     |  Sanitasi notifikasi (AC 1 & 2)
     | ------------------------------------------------------------------ */

    public function testFetchNotifTidakMengirimMarkupMentah(): void
    {
        $namaJahat = '<img src=x onerror=alert(1)>';
        \Config\Database::connect()->table(self::TABLE)->insert([
            'npm'         => '2021010009',
            'nama'        => $namaJahat,
            'status'      => 'baru',
            'uploaded_at' => '2026-12-01 10:00:00',
            'created_at'  => '2026-12-01 10:00:00',
        ]);

        $controller = new NotificationController();
        $controller->initController($this->getRequest('graduate/fetchNotif'), service('response'), service('logger'));
        $response = $controller->fetchNotif();

        $body = (string) $response->getBody();
        $this->assertStringNotContainsString('<img', $body, 'Respons JSON tidak boleh memuat tag HTML mentah');
        $this->assertStringContainsString('\u003Cimg', $body, 'Tag harus di-encode sebagai \u003C');

        $payload = json_decode($body, true);
        $this->assertIsArray($payload);
        $this->assertStringContainsString($namaJahat, $payload['list'][0]['pesan'], 'Nilai tetap utuh setelah di-decode');

        $template = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/layout/template.php');
        $this->assertStringContainsString('escapeHtml(item.pesan)', $template, 'Antarmuka harus merender pesan sebagai teks');
    }

    public function testHalamanTendikMengEscapeNama(): void
    {
        $views = [
            'admin_tendik/dashboard.php',
            'admin_tendik/sk_yudisium.php',
            'admin_tendik/belum_mendaftar.php',
            'admin_tendik/sk_yudisium_preview.php',
        ];

        foreach ($views as $view) {
            $source = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/' . $view);
            $this->assertDoesNotMatchRegularExpression(
                '/<\?=\s*\$[A-Za-z_]+\[[\'"]nama[\'"]\]/',
                $source,
                "Nama pada {$view} harus dikeluarkan lewat esc()"
            );
        }
    }

    /* ------------------------------------------------------------------
     |  Helper
     | ------------------------------------------------------------------ */

    private function buatXlsx(callable $isi): string
    {
        $spreadsheet = new Spreadsheet();
        $isi($spreadsheet->getActiveSheet());

        $path = tempnam(sys_get_temp_dir(), 'b83') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $this->tempFiles[] = $path;

        return $path;
    }

    private function buatXlsxDenganBaris(int $jumlahBaris): string
    {
        return $this->buatXlsx(static function ($sheet) use ($jumlahBaris): void {
            $data = [['nama', 'npm', 'status']];
            for ($i = 1; $i <= $jumlahBaris; $i++) {
                $data[] = ['Mahasiswa Uji', (string) (2021000000 + $i), 'baru'];
            }
            $sheet->fromArray($data, null, 'A1');
        });
    }

    private function postRequest(string $path): IncomingRequest
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/' . $path), null, new UserAgent());
        $request->setMethod('post');

        return $request;
    }

    private function getRequest(string $path): IncomingRequest
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/' . $path), null, new UserAgent());
        $request->setMethod('get');

        return $request;
    }
}
