<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\Graduate;
use App\Database\Migrations\AddStatusIndexToSemesterGraduate;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use ReflectionMethod;

/**
 * Regresi untuk perubahan hasil pemantauan resource (J.620100.045.01) yang
 * dianalisis dampaknya pada unit J.620100.043.01:
 * - dashboard tendik dan halaman "belum mendaftar" tidak lagi menjalankan
 *   pengecekan struktur database (SHOW TABLES / SHOW FIELDS) setiap request;
 * - semester_graduate.status diberi index.
 *
 * @internal
 */
final class DashboardSchemaCheckRemovalTest extends CIUnitTestCase
{
    private const SCHEMA_CHECKS = ['tableExists(', 'getFieldNames(', 'fieldExists('];

    /**
     * @return iterable<string, array{string}>
     */
    public static function methodTanpaPengecekanStruktur(): iterable
    {
        yield 'dashboard admin tendik' => ['admin_tendik'];
        yield 'mahasiswa belum mendaftar' => ['belum_mendaftar'];
    }

    /**
     * @dataProvider methodTanpaPengecekanStruktur
     */
    public function testMethodTidakLagiMengecekStrukturDatabase(string $method): void
    {
        $body = $this->methodSource(Graduate::class, $method);

        foreach (self::SCHEMA_CHECKS as $call) {
            $this->assertStringNotContainsString($call, $body, "{$method}() masih memanggil {$call}");
        }
    }

    public function testFilterSemesterTetapDiterapkanPadaSemuaHitunganDashboard(): void
    {
        $body = $this->methodSource(Graduate::class, 'admin_tendik');

        // Empat query hitungan terplot + tiga hitungan pendaftaran + satu hitungan SKL tetap difilter semester.
        $this->assertSame(1, substr_count($body, "\$filterSemester = \$selectedSemester !== 'SEMUA'"));
        $this->assertGreaterThanOrEqual(5, substr_count($body, 'if ($filterSemester)'));
        $this->assertGreaterThanOrEqual(8, substr_count($body, "where('kode_semester', \$selectedSemester)"));
    }

    public function testRegisteredWisudaNpmsTanpaPengecekanStrukturPerRequest(): void
    {
        // BUG-09: SHOW TABLES / SHOW COLUMNS di fungsi ini adalah query paling lambat di dasbor Staf.
        // Tanpa tabel pendaftaran_wisuda hasilnya tetap kosong lewat try/catch (BUG-07, diuji di
        // MahasiswaTerplotAccessTest::testGraduateRegisteredWisudaNpmsKosongTanpaTabelPendaftaran).
        $body = $this->methodSource(Graduate::class, 'getRegisteredWisudaNpms');

        foreach (self::SCHEMA_CHECKS as $check) {
            $this->assertStringNotContainsString($check, $body, "getRegisteredWisudaNpms() masih memanggil {$check}");
        }
        $this->assertStringContainsString('catch (\Throwable', $body);
    }

    public function testDasborStafTidakMengambilSemesterAktifDuaKali(): void
    {
        // BUG-09: semester aktif yang sudah diambil diteruskan ke RekapKelulusan, bukan di-query ulang.
        $body = $this->methodSource(Graduate::class, 'admin_tendik');

        $this->assertSame(1, substr_count($body, 'getActiveSemester()'));
        $this->assertStringContainsString('$daftarSemester, $semesterAktif)', $body);
    }

    public function testMigrasiMenambahDanMenghapusIndexStatus(): void
    {
        $db    = Database::connect('tests');
        $forge = Database::forge('tests');

        $forge->dropTable('semester_graduate', true);
        $forge->addField([
            'kode'   => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'NON-AKTIF'],
        ]);
        $forge->addKey('kode', true);
        $forge->createTable('semester_graduate');

        // File migrasi berawalan tanggal sehingga tidak bisa di-autoload berdasarkan nama class.
        require_once APPPATH . 'Database/Migrations/2026-12-01-120000_AddStatusIndexToSemesterGraduate.php';
        $migration = new AddStatusIndexToSemesterGraduate($forge);

        $migration->up();
        $this->assertTrue($this->hasStatusIndex($db), 'Index status harus terbentuk setelah up().');

        // Idempoten: menjalankan up() lagi tidak boleh gagal karena index sudah ada.
        $migration->up();
        $this->assertTrue($this->hasStatusIndex($db));

        $migration->down();
        $this->assertFalse($this->hasStatusIndex($db), 'Index status harus hilang setelah down().');

        $forge->dropTable('semester_graduate', true);
    }

    private function hasStatusIndex($db): bool
    {
        foreach ($db->getIndexData('semester_graduate') as $index) {
            if ($index->name === 'idx_semester_graduate_status') {
                return true;
            }
        }

        return false;
    }

    private function methodSource(string $class, string $method): string
    {
        $ref   = new ReflectionMethod($class, $method);
        $lines = file($ref->getFileName());

        return implode('', array_slice($lines, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));
    }
}
