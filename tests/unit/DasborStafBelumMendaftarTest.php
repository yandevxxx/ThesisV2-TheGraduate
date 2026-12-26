<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\Graduate;
use App\Libraries\RekapKelulusan;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * BUG-18, BUG-19, BUG-20 (uji di browser TC-15 jalur 15.4):
 * - kartu Pengajuan SKL tidak boleh diganti jumlah semua semester saat semester terpilih bernilai 0;
 * - filter SK Yudisium di Belum Mendaftar tidak boleh membandingkan kolom DATE dengan '' / '0000-00-00'
 *   (MySQL mode strict menolaknya dengan error 1525 sehingga daftar kosong);
 * - kartu Dosen Pembimbing menghitung dosen nyata, bukan angka contoh.
 *
 * @internal
 */
final class DasborStafBelumMendaftarTest extends CIUnitTestCase
{
    private const KOLOM = [
        'semester_graduate'             => ['kode', 'nama', 'status'],
        'mahasiswa_terplot_sk_yudisium' => ['npm', 'nama', 'status', 'tanggal_sk_yudisium', 'id_prodi', 'kode_semester'],
        'pendaftaran_wisuda'            => ['npm', 'nama', 'kode_semester', 'status_biodata', 'status_berkas', 'status_verifikasi', 'status_wisudawan', 'pembimbing1', 'pembimbing2', 'pembimbing_agama'],
        'pengajuan_skl'                 => ['npm', 'kode_semester', 'status'],
    ];

    /** @var string[] */
    private array $queries = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();
        session()->remove(RekapKelulusan::SESI_SEMESTER);

        $forge = \Config\Database::forge();
        foreach (self::KOLOM as $tabel => $daftarKolom) {
            $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
            foreach ($daftarKolom as $kolom) {
                $fields[$kolom] = $kolom === 'tanggal_sk_yudisium'
                    ? ['type' => 'DATE', 'null' => true]
                    : ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->createTable($tabel);
        }
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF'],
            ['kode' => '2026-2', 'nama' => '', 'status' => 'NON-AKTIF'],
        ]);
        $db->table('mahasiswa_terplot_sk_yudisium')->insertBatch([
            ['npm' => '2099000701', 'nama' => 'Ada SK', 'status' => 'baru', 'tanggal_sk_yudisium' => '2026-11-20', 'kode_semester' => '2026-1'],
            ['npm' => '2099000702', 'nama' => 'Belum SK', 'status' => 'baru', 'tanggal_sk_yudisium' => null, 'kode_semester' => '2026-1'],
            ['npm' => '2099000703', 'nama' => 'Sudah Daftar', 'status' => 'baru', 'tanggal_sk_yudisium' => '2026-11-20', 'kode_semester' => '2026-1'],
            ['npm' => '2099000704', 'nama' => 'Semester Lain', 'status' => 'transfer', 'tanggal_sk_yudisium' => '2027-05-15', 'kode_semester' => '2026-2'],
        ]);
        // [npm, semester, status_verifikasi, pembimbing ilmu 1, ilmu 2, agama]
        $this->daftar('2099000703', '2026-1', 'MENUNGGU', 'Dosen A, M.Kom.', 'Dosen B', '-');
        $this->daftar('2099000705', '2026-1', 'DISETUJUI', 'dosen  a, m.kom.', 'Dosen C', '');   // Dosen A ditulis berbeda
        $this->daftar('2099000706', '2026-1', 'DRAFT', 'Dosen Z', 'Dosen Z2', 'Dosen Z3');      // belum dikirim
        $this->daftar('2099000704', '2026-2', 'DISETUJUI', 'Dosen D', null, null);
        // Pengajuan SKL hanya ada di semester 2026-1.
        $db->table('pengajuan_skl')->insertBatch([
            ['npm' => '2099000703', 'kode_semester' => '2026-1', 'status' => 'disetujui'],
            ['npm' => '2099000705', 'kode_semester' => '2026-1', 'status' => 'menunggu'],
        ]);

        session()->set('user_session', ['id' => 1, 'username' => 'ten.dik', 'nama' => 'Tendik', 'roles' => ['tendik']]);
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');
        session()->remove(RekapKelulusan::SESI_SEMESTER);

        parent::tearDown();
    }

    public function testKartuPengajuanSklNolPadaSemesterTanpaPengajuan(): void
    {
        $this->assertSame(0, $this->kartu($this->dasbor('2026-2'), 'Pengajuan SKL'));
        $this->assertSame(2, $this->kartu($this->dasbor('2026-1'), 'Pengajuan SKL'));
        $this->assertSame(2, $this->kartu($this->dasbor('SEMUA'), 'Pengajuan SKL'));
    }

    public function testKartuDosenPembimbingMenghitungDosenUnikSemesterTerpilih(): void
    {
        // 2026-1: Dosen A (dua penulisan), Dosen B, Dosen C; pendaftaran DRAFT dan isian "-" / kosong tidak dihitung.
        $this->assertSame(3, $this->kartu($this->dasbor('2026-1'), 'Dosen Pembimbing'));
        $this->assertSame(1, $this->kartu($this->dasbor('2026-2'), 'Dosen Pembimbing'));
        $this->assertSame(4, $this->kartu($this->dasbor('SEMUA'), 'Dosen Pembimbing'));
    }

    public function testDasborTidakLagiMemakaiAngkaContoh(): void
    {
        $view = file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/dashboard.php');

        $this->assertStringNotContainsString("'dosen' => 25", $view);
        $this->assertStringNotContainsString('PengajuanSklModel())->countAllResults()', $view);
    }

    public function testHitungDosenUnikMengabaikanKapitalSpasiDanIsianKosong(): void
    {
        $this->assertSame(2, Graduate::hitungDosenUnik([
            ['pembimbing1' => 'Dosen A', 'pembimbing2' => ' dosen   a ', 'pembimbing_agama' => '-'],
            ['pembimbing1' => '', 'pembimbing2' => null, 'pembimbing_agama' => 'Dosen B'],
        ]));
        $this->assertSame(0, Graduate::hitungDosenUnik([]));
    }

    public function testFilterSudahDanBelumAdaSkMenyaringTanpaMembandingkanTanggalDenganStringKosong(): void
    {
        $catat = function ($query): void {
            $this->queries[] = (string) $query;
        };
        Events::on('DBQuery', $catat);

        try {
            $semua = $this->belumMendaftar(['semester' => '2026-1']);
            $ada   = $this->belumMendaftar(['semester' => '2026-1', 'sk' => 'ada']);
            $belum = $this->belumMendaftar(['semester' => '2026-1', 'sk' => 'belum']);
        } finally {
            Events::removeListener('DBQuery', $catat);
        }

        // Tanpa filter: dua mahasiswa terplot yang belum mendaftar (2099000703 sudah mendaftar).
        $this->assertStringContainsString('2099000701', $semua);
        $this->assertStringContainsString('2099000702', $semua);
        $this->assertStringNotContainsString('2099000703', $semua);

        $this->assertStringContainsString('2099000701', $ada);
        $this->assertStringNotContainsString('2099000702', $ada);

        $this->assertStringContainsString('2099000702', $belum);
        $this->assertStringNotContainsString('2099000701', $belum);

        $filterSk = array_filter($this->queries, static fn (string $sql): bool => stripos($sql, 'tanggal_sk_yudisium') !== false);
        $this->assertNotEmpty($filterSk, 'Query filter SK harus tercatat.');
        foreach ($filterSk as $sql) {
            $this->assertDoesNotMatchRegularExpression(
                "/tanggal_sk_yudisium\\W*\\s*(=|!=|<>)\\s*'(0000-00-00)?'/i",
                $sql,
                'Kolom DATE tidak boleh dibandingkan dengan string kosong atau tanggal nol (MySQL 1525).'
            );
        }
    }

    private function daftar(string $npm, string $semester, string $status, ?string $p1, ?string $p2, ?string $agama): void
    {
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm' => $npm, 'nama' => 'Uji', 'kode_semester' => $semester,
            'status_biodata' => $status, 'status_berkas' => $status, 'status_verifikasi' => $status, 'status_wisudawan' => null,
            'pembimbing1' => $p1, 'pembimbing2' => $p2, 'pembimbing_agama' => $agama,
        ]);
    }

    private function kartu(string $html, string $judul): int
    {
        $this->assertMatchesRegularExpression('/' . preg_quote($judul, '/') . '<\/div>\s*<div class="h5[^"]*">\s*(\d+)/', $html);
        preg_match('/' . preg_quote($judul, '/') . '<\/div>\s*<div class="h5[^"]*">\s*(\d+)/', $html, $m);

        return (int) $m[1];
    }

    private function dasbor(string $semester): string
    {
        return $this->jalankan('graduate/admin_tendik', ['semester' => $semester], 'admin_tendik');
    }

    private function belumMendaftar(array $get): string
    {
        return $this->jalankan('graduate/belum_mendaftar', $get, 'belum_mendaftar');
    }

    private function jalankan(string $path, array $get, string $method): string
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/' . $path), null, new UserAgent());
        $request->setGlobal('get', $get);
        $controller = new Graduate();
        $controller->initController($request, new Response(new App()), service('logger'));

        $hasil = $controller->{$method}();
        $this->assertIsString($hasil, $method . '() harus menampilkan halaman, bukan redirect atau 403.');

        return $hasil;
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
