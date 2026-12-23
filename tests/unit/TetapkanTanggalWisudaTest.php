<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Database\Migrations\AddTanggalWisudaToPendaftaranWisuda;
use App\Libraries\AccessControl;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-36 - Tetapkan tanggal wisuda dan ubah status calon wisudawan menjadi wisudawan.
 *
 * @internal
 */
final class TetapkanTanggalWisudaTest extends CIUnitTestCase
{
    private const NPM = '2099000360';

    private const TABLES = [
        'pendaftaran_wisuda',
        'role',
        'akses',
        'akun',
        'mahasiswa',
        'program_studi',
        'mahasiswa_terplot_sk_yudisium',
    ];

    /** @var int */
    private $pendaftaranId;

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-150000_AddTanggalWisudaToPendaftaranWisuda.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id   = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc   = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $text = ['type' => 'TEXT', 'null' => true];

        // Buat tabel pendaftaran_wisuda tanpa kolom tanggal_wisuda; ditambahkan oleh migrasi B-36
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'prodi' => $vc(100), 'kode_semester' => $vc(20),
            'status_biodata' => $vc(20), 'status_berkas' => $vc(20), 'status_verifikasi' => $vc(20),
            'status_wisudawan' => $vc(30), 'tgl_approval_wisudawan' => $dt, 'catatan_wisudawan' => $text,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        \Config\Database::connect()->resetDataCache();
        (new AddTanggalWisudaToPendaftaranWisuda(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $this->buatTabel('role', ['id' => $id, 'nama' => $vc(50)]);
        $this->buatTabel('akses', ['id' => $id, 'id_akun' => ['type' => 'INT', 'null' => true], 'id_role' => ['type' => 'INT', 'null' => true]]);
        $this->buatTabel('akun', ['id' => $id, 'username' => $vc(100), 'email' => $vc(150)]);
        $this->buatTabel('mahasiswa', ['npm' => $vc(20), 'nama' => $vc(150), 'email' => $vc(150), 'id_prodi' => ['type' => 'INT', 'null' => true]], 'npm');
        $this->buatTabel('program_studi', ['id' => $id, 'nama' => $vc(), 'inisial' => $vc(20), 'email' => $vc()]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', ['id' => $id, 'npm' => $vc(20), 'id_prodi' => ['type' => 'INT', 'null' => true]]);

        $db = \Config\Database::connect();
        $db->table('program_studi')->insertBatch([
            ['nama' => 'Teknik Informatika', 'inisial' => 'TI', 'email' => 'ti@example.test'],
            ['nama' => 'Perpustakaan dan Sains Informasi', 'inisial' => 'PdSI', 'email' => 'pdsi@example.test'],
        ]);
        $db->table('role')->insert(['id' => 9, 'nama' => 'alumni']);
        $db->table('akun')->insert(['id' => 50, 'username' => self::NPM, 'email' => 'calon@yarsi.ac.id']);
        $db->table('mahasiswa')->insert(['npm' => self::NPM, 'nama' => 'Rina Kartika', 'email' => 'calon@yarsi.ac.id', 'id_prodi' => 1]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Rina Kartika',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-2',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'MENUNGGU',
        ]);
        $this->pendaftaranId = (int) $db->insertID();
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

    public function testMigrasiMenambahkanKolomTanggalWisudaSecaraIdempoten(): void
    {
        $db = \Config\Database::connect();
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('tanggal_wisuda', 'pendaftaran_wisuda'));

        (new AddTanggalWisudaToPendaftaranWisuda(\Config\Database::forge()))->up();
        $db->resetDataCache();
        $this->assertTrue($db->fieldExists('tanggal_wisuda', 'pendaftaran_wisuda'));
    }

    public function testApproveWisudawanDitolakBilaTanggalWisudaKosongAtauTidakValid(): void
    {
        $this->setActor(['tendik']);

        foreach (['', '   ', '2026/12/20', '2026-02-31'] as $invalidDate) {
            $this->controller(['tanggal_wisuda' => $invalidDate])->approveWisudawan($this->pendaftaranId);

            $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
            $this->assertSame('MENUNGGU', $row['status_wisudawan'], 'Status tidak boleh berubah untuk tanggal: ' . $invalidDate);
            $this->assertNull($row['tanggal_wisuda']);
        }
    }

    public function testStafMenetapkanTanggalWisudaDanMengubahStatusMenjadiWisudawan(): void
    {
        $this->setActor(['tendik']);

        $response = $this->controller([
            'tanggal_wisuda' => '2026-12-20',
            'catatan'        => 'Wisuda Periode II 2026',
        ])->approveWisudawan($this->pendaftaranId);

        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('DISETUJUI', $row['status_wisudawan']);
        $this->assertSame('2026-12-20', $row['tanggal_wisuda']);
        $this->assertSame('Wisuda Periode II 2026', $row['catatan_wisudawan']);
        $this->assertNotEmpty($row['tgl_approval_wisudawan']);

        // Role alumni juga disinkronkan
        $aksesCount = \Config\Database::connect()->table('akses')->where('id_akun', 50)->where('id_role', 9)->countAllResults();
        $this->assertSame(1, $aksesCount);

        // Redirect aman ke calon_wisudawan (bukan ke berkas/view)
        $this->assertStringContainsString('graduate/calon_wisudawan', $response->getHeaderLine('Location'));

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('20/12/2026', (string) ($flash['text'] ?? ''));
    }

    public function testProdiDapatMenetapkanTanggalWisudaSementaraFakultasDitolak(): void
    {
        $this->assertTrue(AccessControl::canAccess('Graduate', 'calon_wisudawan', ['prodi']));
        $this->assertTrue(AccessControl::canAccess('Graduate', 'mahasiswa_wisudawan', ['prodi']));
        // Fakultas tidak punya halaman daftar wisudawan.
        $this->assertFalse(AccessControl::canAccess('Graduate', 'calon_wisudawan', ['fakultas']));
        $this->assertFalse(AccessControl::canAccess('Graduate', 'mahasiswa_wisudawan', ['fakultas']));
        $this->assertTrue(AccessControl::canAccess('PendaftaranWisudaController', 'approvewisudawan', ['prodi']));
        $this->assertFalse(AccessControl::canAccess('PendaftaranWisudaController', 'approvewisudawan', ['fakultas']));

        // Fakultas ditolak (403)
        $this->setActor(['fakultas']);
        $resFakultas = $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);
        $this->assertSame(403, $resFakultas->getStatusCode());

        // Prodi lain, atau akun yang prodinya tidak dikenali, tidak dapat menetapkan
        foreach (['pdsi@example.test', 'lain@example.test'] as $email) {
            $this->setActor(['prodi'], $email);
            $this->controller(['tanggal_wisuda' => '2026-12-22'])->approveWisudawan($this->pendaftaranId);
            $this->assertSame('Data Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null);
            $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
            $this->assertSame('MENUNGGU', $row['status_wisudawan']);
        }

        // Prodi berhasil menetapkan tanggal wisuda mahasiswanya sendiri
        $this->setActor(['prodi'], 'ti@example.test');
        $this->controller(['tanggal_wisuda' => '2026-12-22'])->approveWisudawan($this->pendaftaranId);
        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('DISETUJUI', $row['status_wisudawan']);
        $this->assertSame('2026-12-22', $row['tanggal_wisuda']);

        // Prodi lain juga tidak dapat membatalkannya
        $this->setActor(['kaprodi'], 'pdsi@example.test');
        $this->controller([])->batalWisudawan($this->pendaftaranId);
        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('DISETUJUI', $row['status_wisudawan']);
    }

    public function testBatalWisudawanMengembalikanStatusDanMengosongkanTanggalWisuda(): void
    {
        $this->setActor(['tendik']);
        $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);

        $this->controller([])->batalWisudawan($this->pendaftaranId);
        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $row['status_wisudawan']);
        $this->assertNull($row['tanggal_wisuda']);
        $this->assertNull($row['tgl_approval_wisudawan']);
    }

    /** BUG-01: role alumni yang ditambahkan saat penetapan ikut dicabut saat dibatalkan. */
    public function testBatalWisudawanMencabutRoleAlumni(): void
    {
        $this->setActor(['tendik']);
        $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);
        $this->assertSame(1, $this->jumlahAksesAlumni());

        $this->controller([])->batalWisudawan($this->pendaftaranId);
        $this->assertSame(0, $this->jumlahAksesAlumni());

        // Role lain milik akun tidak ikut terhapus.
        $db = \Config\Database::connect();
        $db->table('akses')->insert(['id_akun' => 50, 'id_role' => 1]);
        $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);
        $this->controller([])->batalWisudawan($this->pendaftaranId);
        $this->assertSame(1, $db->table('akses')->where('id_akun', 50)->where('id_role', 1)->countAllResults());
    }

    /** BUG-01: pembatalan massal juga mencabut role alumni. */
    public function testBatalWisudawanMassalMencabutRoleAlumni(): void
    {
        $this->setActor(['tendik']);
        $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);
        $this->assertSame(1, $this->jumlahAksesAlumni());

        $this->controller([
            'ids'         => [(string) $this->pendaftaranId],
            'bulk_action' => 'batal_wisudawan',
        ])->bulkActionWisudawan();

        $row = \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $row['status_wisudawan']);
        $this->assertSame(0, $this->jumlahAksesAlumni());
    }

    /** BUG-01: role alumni dipertahankan bila NPM masih punya pendaftaran lain berstatus wisudawan. */
    public function testRoleAlumniTetapBilaMasihAdaPendaftaranWisudawanLain(): void
    {
        $db = \Config\Database::connect();
        $db->table('pendaftaran_wisuda')->insert([
            'npm'              => self::NPM,
            'nama'             => 'Rina Kartika',
            'prodi'            => 'Teknik Informatika',
            'kode_semester'    => '2026-1',
            'status_biodata'   => 'DISETUJUI',
            'status_berkas'    => 'DISETUJUI',
            'status_wisudawan' => 'DISETUJUI',
        ]);

        $this->setActor(['tendik']);
        $this->controller(['tanggal_wisuda' => '2026-12-20'])->approveWisudawan($this->pendaftaranId);
        $this->controller([])->batalWisudawan($this->pendaftaranId);

        $this->assertSame(1, $this->jumlahAksesAlumni());
    }

    private function jumlahAksesAlumni(): int
    {
        return \Config\Database::connect()->table('akses')->where('id_akun', 50)->where('id_role', 9)->countAllResults();
    }

    private function setActor(array $roles, string $email = ''): void
    {
        session()->set('user_session', [
            'id'       => 10,
            'email'    => $email,
            'akun_id'  => 10,
            'username' => 'penguji',
            'nama'     => 'Penguji',
            'roles'    => $roles,
        ]);
    }

    private function controller(array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/calon_wisudawan/approve/' . $this->pendaftaranId), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);

        $controller = new PendaftaranWisudaController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function buatTabel(string $nama, array $fields, string $pk = 'id'): void
    {
        $forge = \Config\Database::forge();
        $forge->addField($fields);
        $forge->addKey($pk, true);
        $forge->createTable($nama, true);
    }
}
