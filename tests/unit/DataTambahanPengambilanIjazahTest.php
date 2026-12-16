<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\DataTambahanController;
use App\Controllers\TheGraduateWeb\PengambilanIjazahController;
use App\Database\Migrations\CreateDataTambahanMahasiswaTable;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-32 - Data Tambahan (HP, Gmail, LinkedIn) juga dapat diperbarui dari halaman Pengambilan Ijazah.
 *
 * @internal
 */
final class DataTambahanPengambilanIjazahTest extends CIUnitTestCase
{
    private const NPM = '2099000521';

    private const TABLES = [
        'pengambilan_ijazah',
        'pendaftaran_wisuda',
        'data_tambahan_mahasiswa',
        'pengajuan_skl',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';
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
            'no_hp' => $vc(20), 'email' => $vc(), 'linkedin' => $vc(255),
            'status_biodata' => $vc(20), 'status_berkas' => $vc(20), 'status_verifikasi' => $vc(20),
            'status_wisudawan' => $vc(30), 'tanggal_wisuda' => ['type' => 'DATE', 'null' => true],
            'tgl_approval_wisudawan' => $dt, 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('pengajuan_skl', ['id' => $id, 'npm' => $vc(20), 'email' => $vc(), 'status' => $vc(20)]);
        \Config\Database::connect()->resetDataCache();
        (new CreateDataTambahanMahasiswaTable(\Config\Database::forge()))->up();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Wisudawan Kontak',
            'prodi'             => 'Teknik Informatika',
            'no_hp'             => '081200000001',
            'email'             => 'biodata.lama@gmail.com',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'DISETUJUI',
            'tanggal_wisuda'    => '2026-12-20',
        ]);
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

    public function testHalamanPengambilanIjazahMenampilkanFormDataTambahanTerisiDariBiodata(): void
    {
        $this->setActor(['alumni', 'mahasiswa']);

        $html = $this->ijazahController()->index();

        $this->assertIsString($html);
        $this->assertStringContainsString('id="cardDataTambahan"', $html);
        $this->assertStringContainsString('action="' . base_url('graduate/data_tambahan') . '"', $html);
        $this->assertStringContainsString('name="kembali" value="pengambilan_ijazah"', $html);
        $this->assertStringContainsString('name="no_hp"', $html);
        $this->assertStringContainsString('name="email_notifikasi"', $html);
        $this->assertStringContainsString('name="linkedin"', $html);
        $this->assertStringContainsString(esc('081200000001', 'attr'), $html);
        $this->assertStringContainsString(esc('biodata.lama@gmail.com', 'attr'), $html);
    }

    public function testDataTambahanTersimpanDiutamakanDanWaktuPembaruanTampil(): void
    {
        \Config\Database::connect()->table('data_tambahan_mahasiswa')->insert([
            'npm'        => self::NPM,
            'no_hp'      => '089522700000',
            'email'      => 'kontak.baru@gmail.com',
            'linkedin'   => 'https://www.linkedin.com/in/wisudawan-kontak',
            'created_at' => '2026-12-06 18:25:00',
            'updated_at' => '2026-12-06 18:25:00',
        ]);
        $this->setActor(['alumni', 'mahasiswa']);

        $html = $this->ijazahController()->index();

        $this->assertStringContainsString(esc('089522700000', 'attr'), $html);
        $this->assertStringContainsString(esc('kontak.baru@gmail.com', 'attr'), $html);
        $this->assertStringContainsString('Terakhir diperbarui: 06/12/2026 18:25', $html);
    }

    public function testSimpanDariPengambilanIjazahMenyimpanDanKembaliKeHalamanIjazah(): void
    {
        $this->setActor(['alumni', 'mahasiswa']);

        $res = $this->dataTambahanController([
            'kembali'          => 'pengambilan_ijazah',
            'no_hp'            => '089522703131',
            'email_notifikasi' => 'wisudawan.baru@gmail.com',
            'linkedin'         => '',
        ])->simpan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame(base_url('graduate/pengambilan_ijazah'), $res->getHeaderLine('Location'));
        $this->assertSame('Data Tambahan Tersimpan', session()->getFlashdata('message')['title'] ?? null);

        $row = \Config\Database::connect()->table('data_tambahan_mahasiswa')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('089522703131', $row['no_hp']);
        $this->assertSame('wisudawan.baru@gmail.com', $row['email']);
    }

    public function testIsianTidakValidKembaliKeHalamanIjazahTanpaMenyimpan(): void
    {
        $this->setActor(['alumni', 'mahasiswa']);

        $res = $this->dataTambahanController([
            'kembali'          => 'pengambilan_ijazah',
            'no_hp'            => '12345',
            'email_notifikasi' => 'wisudawan.baru@gmail.com',
        ])->simpan();

        $this->assertSame(base_url('graduate/pengambilan_ijazah'), $res->getHeaderLine('Location'));
        $this->assertSame('Nomor HP Tidak Valid', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('data_tambahan_mahasiswa')->countAllResults());
    }

    public function testTujuanKembali(): void
    {
        // Mahasiswa: sesuai halaman asal, bawaan SKL.
        $this->assertSame('graduate/skl', DataTambahanController::routeKembali('', ['mahasiswa']));
        $this->assertSame('graduate/skl', DataTambahanController::routeKembali('skl', ['mahasiswa']));
        $this->assertSame('graduate/pengambilan_ijazah', DataTambahanController::routeKembali('pengambilan_ijazah', ['mahasiswa']));

        // Nilai di luar daftar diabaikan (tidak bisa dipakai untuk open redirect).
        $this->assertSame('graduate/skl', DataTambahanController::routeKembali('https://evil.com', ['mahasiswa']));
        $this->assertSame('graduate/skl', DataTambahanController::routeKembali('../admin_tendik', ['mahasiswa']));

        // Wisudawan/alumni (B-05c) tidak pernah dikembalikan ke SKL.
        $this->assertSame('graduate/pengambilan_ijazah', DataTambahanController::routeKembali('', ['alumni', 'mahasiswa']));
        $this->assertSame('graduate/pengambilan_ijazah', DataTambahanController::routeKembali('skl', ['alumni', 'mahasiswa']));
    }

    private function setActor(array $roles): void
    {
        session()->set('user_session', [
            'id'       => 60,
            'akun_id'  => 60,
            'username' => 'wisudawan.kontak',
            'nama'     => 'Wisudawan Kontak',
            'email'    => 'akun@yarsi.ac.id',
            'npm'      => self::NPM,
            'roles'    => $roles,
        ]);
    }

    private function ijazahController(): PengambilanIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/pengambilan_ijazah'), null, new UserAgent());
        $request->setMethod('get');

        $controller = new PengambilanIjazahController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function dataTambahanController(array $post): DataTambahanController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/data_tambahan'), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new DataTambahanController();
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
