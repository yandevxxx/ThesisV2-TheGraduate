<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\StatusIjazahController;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use App\Database\Migrations\CreateStatusIjazahTables;
use App\Libraries\AccessControl;
use App\Models\StatusIjazahModel;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-47 - Staf mencatat status ijazah (Belum Siap / Siap Diambil / Sudah Diambil).
 *
 * @internal
 */
final class StatusIjazahTest extends CIUnitTestCase
{
    private const NPM_LULUSAN       = '2099000471';
    private const NPM_LULUSAN_FORM  = '2099000472';
    private const NPM_BELUM_LULUSAN = '2099000473';

    private const TABLES = ['riwayat_status_ijazah', 'status_ijazah', 'pengambilan_ijazah', 'pendaftaran_wisuda'];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-06-150000_CreateStatusIjazahTables.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $vc = static fn (int $len = 150): array => ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        $forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'npm'              => $vc(20),
            'nama'             => $vc(),
            'prodi'            => $vc(100),
            'kode_semester'    => $vc(20),
            'status_wisudawan' => $vc(30),
            'tanggal_wisuda'   => ['type' => 'DATE', 'null' => true],
        ]);
        $forge->addKey('id', true);
        $forge->createTable('pendaftaran_wisuda', true);

        $db = \Config\Database::connect();
        $db->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        (new CreateStatusIjazahTables(\Config\Database::forge()))->up();
        $db->resetDataCache();

        $db->table('pendaftaran_wisuda')->insertBatch([
            ['npm' => self::NPM_LULUSAN, 'nama' => 'Lulusan Tanpa Form', 'prodi' => 'Teknik Informatika', 'status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20'],
            ['npm' => self::NPM_LULUSAN_FORM, 'nama' => 'Lulusan Form Disetujui', 'prodi' => 'Teknik Informatika', 'status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20'],
            ['npm' => self::NPM_BELUM_LULUSAN, 'nama' => 'Belum Wisudawan', 'prodi' => 'Teknik Informatika', 'status_wisudawan' => 'MENUNGGU', 'tanggal_wisuda' => null],
        ]);
        $this->buatForm(self::NPM_LULUSAN_FORM, 'DISETUJUI');
    }

    protected function tearDown(): void
    {
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testHalamanMenampilkanLulusanSajaDenganStatusAwalBelumSiap(): void
    {
        $this->setActor(['tendik']);

        $html = $this->controller('get')->index();

        $this->assertIsString($html);
        $this->assertStringContainsString(self::NPM_LULUSAN, $html);
        $this->assertStringContainsString(self::NPM_LULUSAN_FORM, $html);
        $this->assertStringNotContainsString(self::NPM_BELUM_LULUSAN, $html);
        $this->assertSame(2, substr_count($html, 'data-status-ijazah="BELUM_SIAP"'));
        $this->assertStringContainsString('action="' . base_url('graduate/status_ijazah') . '"', $html);
    }

    public function testStafMencatatStatusBesertaTanggalDanNamaPencatat(): void
    {
        $this->setActor(['tendik'], 'Staf Akademik');

        $res = $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame(base_url('graduate/status_ijazah'), $res->getHeaderLine('Location'));
        $this->assertSame('Status Ijazah Dicatat', session()->getFlashdata('message')['title'] ?? null);

        $status = $this->db()->table('status_ijazah')->where('npm', self::NPM_LULUSAN)->get()->getRowArray();
        $this->assertSame('SIAP_DIAMBIL', $status['status']);
        $this->assertSame('Staf Akademik', $status['dicatat_oleh_nama']);
        $this->assertSame(77, (int) $status['dicatat_oleh_id']);
        $this->assertNotEmpty($status['dicatat_pada']);

        $riwayat = $this->riwayat(self::NPM_LULUSAN);
        $this->assertCount(1, $riwayat);
        $this->assertNull($riwayat[0]['status_lama']);
        $this->assertSame('SIAP_DIAMBIL', $riwayat[0]['status_baru']);
        $this->assertSame('Staf Akademik', $riwayat[0]['dicatat_oleh_nama']);
        $this->assertEqualsWithDelta(time(), strtotime($riwayat[0]['dicatat_pada']), 60);
    }

    public function testSetiapPerubahanTercatatDiRiwayatDanTampilDiHalaman(): void
    {
        $this->setActor(['staf'], 'Staf Pertama');
        $this->simpan(self::NPM_LULUSAN_FORM, 'SIAP_DIAMBIL');
        $this->setActor(['admin'], 'Staf Kedua');
        $this->simpan(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL');

        $riwayat = $this->riwayat(self::NPM_LULUSAN_FORM);
        $this->assertCount(2, $riwayat);
        $this->assertSame(['SIAP_DIAMBIL', 'SUDAH_DIAMBIL'], array_column($riwayat, 'status_baru'));
        $this->assertSame([null, 'SIAP_DIAMBIL'], array_column($riwayat, 'status_lama'));
        $this->assertSame(['Staf Pertama', 'Staf Kedua'], array_column($riwayat, 'dicatat_oleh_nama'));

        $html = $this->controller('get')->index();
        $this->assertStringContainsString('data-status-ijazah="SUDAH_DIAMBIL"', $html);
        $this->assertStringContainsString('Staf Kedua', $html);
        $this->assertStringContainsString(esc('"oleh":"Staf Pertama"', 'attr'), $html);
    }

    public function testSudahDiambilDitolakBilaFormBelumDisetujui(): void
    {
        $this->setActor(['tendik']);

        foreach ([null, 'MENUNGGU', 'DITOLAK'] as $statusForm) {
            $this->db()->table('pengambilan_ijazah')->where('npm', self::NPM_LULUSAN)->delete();
            if ($statusForm !== null) {
                $this->buatForm(self::NPM_LULUSAN, $statusForm);
            }

            $this->simpan(self::NPM_LULUSAN, 'SUDAH_DIAMBIL');

            $this->assertSame('Form Pengambilan Belum Disetujui', session()->getFlashdata('message')['title'] ?? null, 'form: ' . var_export($statusForm, true));
        }

        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());
        $this->assertSame(0, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testSudahDiambilMemakaiFormTerbaru(): void
    {
        $this->setActor(['tendik']);
        // Form lama disetujui, lalu diajukan ulang dan kini ditolak: yang berlaku form terbaru.
        $this->buatForm(self::NPM_LULUSAN_FORM, 'DITOLAK');

        $this->simpan(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL');

        $this->assertSame('Form Pengambilan Belum Disetujui', session()->getFlashdata('message')['title'] ?? null);
    }

    public function testHanyaStafYangDapatMengubahStatus(): void
    {
        foreach ([['fakultas'], ['prodi'], ['kaprodi'], ['mahasiswa'], ['alumni', 'mahasiswa'], ['dosen']] as $roles) {
            $this->setActor($roles);

            $res = $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

            $this->assertNotInstanceOf(RedirectResponse::class, $res, implode(',', $roles));
            $this->assertSame(403, $res->getStatusCode(), implode(',', $roles));
            $this->assertFalse(AccessControl::canAccess('App\Controllers\TheGraduateWeb\StatusIjazahController', 'simpan', $roles), implode(',', $roles));
        }

        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());

        foreach ([['admin'], ['tendik'], ['staf']] as $roles) {
            $this->assertTrue(AccessControl::canAccess('App\Controllers\TheGraduateWeb\StatusIjazahController', 'simpan', $roles), implode(',', $roles));
        }
    }

    public function testFakultasHanyaMelihatTanpaFormUbah(): void
    {
        $this->setActor(['fakultas']);

        $html = $this->controller('get')->index();

        $this->assertStringContainsString(self::NPM_LULUSAN, $html);
        $this->assertStringNotContainsString('id="formStatusIjazah"', $html);
        $this->assertTrue(AccessControl::menuVisible('status_ijazah', ['fakultas']));
        $this->assertFalse(AccessControl::menuVisible('status_ijazah', ['prodi']));
        $this->assertFalse(AccessControl::alumniBolehAksesGraduate('App\Controllers\TheGraduateWeb\StatusIjazahController', 'index'));
    }

    public function testInputTidakValidDitolak(): void
    {
        $this->setActor(['tendik']);

        $this->simpan(self::NPM_LULUSAN, 'HILANG');
        $this->assertSame('Status Tidak Valid', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan(self::NPM_BELUM_LULUSAN, 'SIAP_DIAMBIL');
        $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan('', 'SIAP_DIAMBIL');
        $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null);

        // Lulusan tanpa catatan dianggap Belum Siap: memilih Belum Siap tidak menambah riwayat.
        $this->simpan(self::NPM_LULUSAN, 'BELUM_SIAP');
        $this->assertSame('Status Tidak Berubah', session()->getFlashdata('message')['title'] ?? null);

        $this->assertSame(0, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testInputAnehDitolakTanpaErrorDatabase(): void
    {
        $this->setActor(['tendik']);

        // Tanda kutip (percobaan SQL injection), NPM terlalu panjang, dan spasi saja.
        foreach (["' OR '1'='1", str_repeat('9', 25), '   '] as $npm) {
            $this->simpan($npm, 'SIAP_DIAMBIL');
            $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null, 'npm: ' . $npm);
        }

        // Status kosong dan huruf kecil dengan spasi.
        $this->simpan(self::NPM_LULUSAN, '');
        $this->assertSame('Status Tidak Valid', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan(self::NPM_LULUSAN, '  siap_diambil ');
        $this->assertSame('Status Ijazah Dicatat', session()->getFlashdata('message')['title'] ?? null);

        $this->assertSame(1, $this->db()->table('status_ijazah')->countAllResults());
        $this->assertSame(1, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testStatusTidakBerubahBilaRiwayatGagalDisimpan(): void
    {
        $this->setActor(['tendik']);
        $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        // Tabel riwayat hilang: penyimpanan riwayat gagal, status utama harus ikut dibatalkan.
        \Config\Database::forge()->dropTable('riwayat_status_ijazah', true);

        try {
            (new StatusIjazahModel())->ubahStatus(self::NPM_LULUSAN, 'BELUM_SIAP', 77, 'Petugas Uji');
            $this->fail('ubahStatus seharusnya melempar RuntimeException.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Transaksi status ijazah gagal untuk NPM ' . self::NPM_LULUSAN, $e->getMessage());
        }

        $status = $this->db()->table('status_ijazah')->where('npm', self::NPM_LULUSAN)->get()->getRowArray();
        $this->assertSame('SIAP_DIAMBIL', $status['status']);
    }

    private function simpan(string $npm, string $status)
    {
        return $this->controller('post', ['npm' => $npm, 'status' => $status])->simpan();
    }

    private function controller(string $method, array $post = []): StatusIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/status_ijazah'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);

        $controller = new StatusIjazahController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function setActor(array $roles, string $nama = 'Petugas Uji'): void
    {
        session()->set('user_session', [
            'id'       => 77,
            'akun_id'  => 77,
            'username' => 'petugas.uji',
            'nama'     => $nama,
            'npm'      => in_array('mahasiswa', $roles, true) ? self::NPM_LULUSAN : null,
            'roles'    => $roles,
        ]);
    }

    private function buatForm(string $npm, string $status): void
    {
        $this->db()->table('pengambilan_ijazah')->insert([
            'npm'                 => $npm,
            'nama'                => 'Lulusan',
            'jenis_berkas'        => 'HARDCOVER_SKL',
            'file_berkas'         => 'ijazah_' . $npm . '.pdf',
            'tanggal_pengambilan' => '2026-12-22',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Lulusan',
            'status'              => $status,
        ]);
    }

    private function riwayat(string $npm): array
    {
        return $this->db()->table('riwayat_status_ijazah')->where('npm', $npm)->orderBy('id', 'ASC')->get()->getResultArray();
    }

    private function db()
    {
        return \Config\Database::connect();
    }
}
