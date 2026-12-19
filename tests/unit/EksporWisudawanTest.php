<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Libraries\AccessControl;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * B-68/69 - Staf mengekspor data wisudawan ke Excel sesuai filter, termasuk semester lalu.
 *
 * @internal
 */
final class EksporWisudawanTest extends CIUnitTestCase
{
    private const KOLOM = [
        'pendaftaran_wisuda' => ['npm', 'nama', 'nik', 'prodi', 'kode_semester', 'status_biodata', 'status_berkas', 'status_verifikasi',
            'status_wisudawan', 'tanggal_wisuda', 'tanggal_lulus', 'ipk', 'email'],
        'semester_graduate' => ['kode', 'nama', 'status'],
    ];

    /** @var array<string, int> */
    private array $id = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();

        $forge = \Config\Database::forge();
        foreach (self::KOLOM as $tabel => $daftarKolom) {
            $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
            foreach ($daftarKolom as $kolom) {
                $fields[$kolom] = ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->createTable($tabel);
        }
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF'],
            ['kode' => '2025-2', 'nama' => '', 'status' => 'NON-AKTIF'],
        ]);
        // [nama, semester, status_wisudawan]
        foreach ([
            ['Citra', '2026-1', 'DISETUJUI'],
            ['Andi', '2026-1', 'DISETUJUI'],
            ['Budi', '2025-2', 'DISETUJUI'],   // semester lalu
            ['Dodi', '2026-1', 'MENUNGGU'],    // masih calon, tidak boleh ikut
        ] as $i => [$nama, $sem, $status]) {
            $db->table('pendaftaran_wisuda')->insert([
                'npm' => '209900068' . $i, 'nama' => $nama, 'nik' => '320100000000000' . $i, 'prodi' => 'Teknik Informatika',
                'kode_semester' => $sem, 'status_biodata' => 'DISETUJUI', 'status_berkas' => 'DISETUJUI', 'status_verifikasi' => 'DISETUJUI',
                'status_wisudawan' => $status, 'tanggal_wisuda' => '2026-12-20', 'tanggal_lulus' => '2026-11-11', 'ipk' => '3.75',
            ]);
            $this->id[$nama] = (int) $db->insertID();
        }
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testDataSesuaiPeriodePencarianDanPilihan(): void
    {
        $nama = static fn (array $rows): array => array_column($rows, 'nama');

        $this->assertSame(['Andi', 'Citra'], $nama(PendaftaranWisudaController::dataEksporWisudawan('2026-1', '', [], null)));
        $this->assertSame(['Budi'], $nama(PendaftaranWisudaController::dataEksporWisudawan('2025-2', '', [], null)), 'Semester lalu');
        $this->assertSame(['Andi', 'Budi', 'Citra'], $nama(PendaftaranWisudaController::dataEksporWisudawan('SEMUA', '', [], null)));
        $this->assertSame(['Citra'], $nama(PendaftaranWisudaController::dataEksporWisudawan('SEMUA', 'citr', [], null)));
        $this->assertSame(['Citra'], $nama(PendaftaranWisudaController::dataEksporWisudawan('2026-1', '', [$this->id['Citra'], $this->id['Dodi']], null)), 'Hanya yang dicentang dan berstatus wisudawan');
    }

    public function testSpreadsheetMemuatKolomWisudawan(): void
    {
        $rows  = PendaftaranWisudaController::dataEksporWisudawan('SEMUA', '', [], null);
        $sheet = (new PendaftaranWisudaController())->buildBiodataSpreadsheet($rows, PendaftaranWisudaController::KOLOM_EKSPOR_WISUDAWAN)->getActiveSheet();
        $data  = $sheet->toArray();

        $this->assertSame(['No', 'NPM', 'Nama Lengkap', 'NIK (KTP)'], array_slice($data[0], 0, 4));
        $this->assertSame(['Semester Kelulusan', 'Tanggal Yudisium', 'Tanggal Wisuda'], array_slice($data[0], 13, 3));
        $this->assertCount(4, $data, 'Header + 3 wisudawan');
        $kolomWisuda = array_search('Tanggal Wisuda', $data[0], true);
        $this->assertSame('20/12/2026', $data[1][$kolomWisuda]);
        $this->assertSame('3201000000000001', $data[1][3], 'NIK tetap teks, tidak berubah jadi angka');
    }

    public function testHanyaStafYangDapatMengekspor(): void
    {
        foreach (['admin', 'tendik', 'staf'] as $role) {
            $this->assertTrue(AccessControl::canAccess('PendaftaranWisudaController', 'eksporWisudawan', [$role]), $role);
        }
        foreach (['prodi', 'kaprodi', 'fakultas', 'mahasiswa', 'alumni'] as $role) {
            $this->assertFalse(AccessControl::canAccess('PendaftaranWisudaController', 'eksporWisudawan', [$role]), $role);
            $this->masuk([$role]);
            $this->assertSame(403, $this->ekspor([])->getStatusCode(), $role);
        }
    }

    public function testFilterTanpaHasilKembaliKeDaftarDenganPesan(): void
    {
        $this->masuk(['tendik']);
        $res = $this->ekspor(['semester' => '2025-2', 'q' => 'tidak-ada']);

        $this->assertStringContainsString('graduate/mahasiswa_wisudawan?semester=2025-2&q=tidak-ada', $res->getHeaderLine('Location'));
        $this->assertSame('Tidak Ada Data', session()->getFlashdata('message')['title'] ?? null);
    }

    public function testUnduhanBerupaXlsx(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('Ekstensi zip PHP belum aktif.');
        }
        $this->masuk(['staf']);
        $res = $this->ekspor(['semester' => '2025-2']);

        $this->assertStringContainsString('Data_Wisudawan_2025-2_', $res->getHeaderLine('Content-Disposition'));
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $res->getBody());
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);
        $this->assertSame('Data Wisudawan', $sheet->getTitle());
        $this->assertSame('Budi', $sheet->getCell('C2')->getValue());
        $this->assertNull($sheet->getCell('C3')->getValue());
    }

    private function masuk(array $roles): void
    {
        session()->set('user_session', ['id' => 1, 'username' => 'uji', 'nama' => 'Uji', 'roles' => $roles]);
    }

    private function ekspor(array $get)
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/mahasiswa_wisudawan/ekspor'), null, new UserAgent());
        $request->setGlobal('get', $get);
        $controller = new PendaftaranWisudaController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->eksporWisudawan();
    }

    private function hapusTabel(): void
    {
        $forge = \Config\Database::forge();
        foreach (array_keys(self::KOLOM) as $tabel) {
            $forge->dropTable($tabel, true);
        }
        \Config\Database::connect()->resetDataCache();
    }
}
