<?php

use App\Database\Migrations\AddEmailToPengajuanSkl;
use App\Database\Migrations\AddTanggalWisudaToPendaftaranWisuda;
use App\Database\Migrations\CreateDataTambahanMahasiswaTable;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use CodeIgniter\Email\Email;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * Uji ulang perbaikan bug lewat lapisan HTTP aplikasi (rute, filter, RBAC, controller, view).
 * Memakai database uji SQLite dan layanan email tiruan: tidak ada data asli yang disentuh
 * dan tidak ada email yang terkirim.
 *
 * @internal
 */
final class UjiUlangPerbaikanFeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const NPM = '2099000777';

    private const TABLES = [
        'pengajuan_skl', 'data_tambahan_mahasiswa', 'pendaftaran_wisuda', 'program_studi',
        'role', 'akses', 'akun', 'mahasiswa', 'mahasiswa_terplot_sk_yudisium',
        'jawaban_tracer_studi_awal', 'pengambilan_ijazah',
    ];

    /** @var object */
    private $email;

    /** @var int */
    private $prevReporting;

    protected function setUp(): void
    {
        parent::setUp();
        // CodeIgniter 4.1.9 memicu deprecation di PHP 8.2+ saat menyiapkan respons uji (lihat BUG-06).
        $this->prevReporting = error_reporting(E_ALL & ~E_DEPRECATED);

        require_once APPPATH . 'Database/Migrations/2026-12-03-090000_AddEmailToPengajuanSkl.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-120000_CreateDataTambahanMahasiswaTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-150000_AddTanggalWisudaToPendaftaranWisuda.php';
        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';

        $this->hapusTabel();
        $this->email = $this->pasangEmailTiruan();
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        Services::resetSingle('email');
        error_reporting($this->prevReporting);

        parent::tearDown();
    }

    /** BUG-02 (jalur 8.6a): Tendik menolak SKL yang SKL resminya sudah terbit. */
    public function testBug02TendikTidakDapatMenolakSklYangSudahTerbit(): void
    {
        $id = $this->siapkanSkl('disetujui', 'SKL_Resmi_' . self::NPM . '_uji.pdf');

        $result = $this->postCsrf('graduate/sklVerifikasi', ['id' => $id, 'status' => 'ditolak', 'catatan' => 'Uji ulang BUG-02'], ['tendik']);

        $result->assertRedirect();
        $this->assertSame('SKL Sudah Terbit', $_SESSION['message']['title'] ?? null);
        $row = $this->db()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray();
        $this->assertSame('disetujui', $row['status']);
        $this->assertNull($row['catatan']);
        $this->assertSame(0, $this->email->dikirim);
    }

    /** BUG-10 (uji hak akses 3b no. 2): Fakultas mengirim penolakan SKL. */
    public function testBug10FakultasDitolak403SaatMengubahSkl(): void
    {
        $id = $this->siapkanSkl('disetujui', null);

        $result = $this->postCsrf('graduate/sklVerifikasi', ['id' => $id, 'status' => 'ditolak', 'catatan' => 'Uji ulang BUG-10'], ['fakultas']);

        $result->assertStatus(403);
        $this->assertSame('disetujui', $this->db()->table('pengajuan_skl')->where('id', $id)->get()->getRowArray()['status']);
        $this->assertSame(0, $this->email->dikirim);
    }

    /** BUG-01 (jalur 9.5a): Tendik menetapkan lalu membatalkan wisudawan. */
    public function testBug01PembatalanWisudawanMencabutRoleAlumni(): void
    {
        $id = $this->siapkanCalonWisudawan();

        $this->postCsrf('graduate/calon_wisudawan/approve/' . $id, ['tanggal_wisuda' => '2026-12-20'], ['tendik'])->assertRedirect();
        $this->assertSame('DISETUJUI', $this->statusWisudawan($id));
        $this->assertSame(1, $this->jumlahAksesAlumni(), 'Role alumni ditambahkan saat penetapan');

        $this->postCsrf('graduate/calon_wisudawan/batal/' . $id, [], ['tendik'])->assertRedirect();
        $this->assertSame('MENUNGGU', $this->statusWisudawan($id));
        $this->assertSame(0, $this->jumlahAksesAlumni(), 'Role alumni harus dicabut saat pembatalan');
    }

    /** TC-10 jalur 10.2a: mahasiswa yang belum berstatus wisudawan membuka Pengambilan Ijazah. */
    public function testTc10MahasiswaBelumWisudawanTidakDapatMembukaForm(): void
    {
        $this->siapkanCalonWisudawan(); // status_wisudawan masih MENUNGGU
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $this->pk(), 'npm' => $this->vc(20)]);
        $this->db()->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'id_prodi' => 1]);
        $this->db()->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);
        (new CreatePengambilanIjazahTable($this->forge()))->up();
        $this->db()->resetDataCache();

        $result = $this->withSession(['user_session' => $this->sesi(['mahasiswa'], self::NPM)])
            ->get('graduate/pengambilan_ijazah');

        $result->assertOK();
        $result->assertSee('Pengambilan Ijazah Belum Dapat Diakses');
        $result->assertDontSee('formPengambilanIjazah');
    }

    // ------------------------------------------------------------------ helper

    private function postCsrf(string $uri, array $data, array $roles)
    {
        $security = config('Security');
        $hash     = csrf_hash();
        $_COOKIE[$security->cookieName ?? 'csrf_cookie_name'] = $hash;
        Services::resetSingle('security');
        $data[csrf_token()] = $hash;

        return $this->withSession(['user_session' => $this->sesi($roles)])
            ->withHeaders([$security->headerName ?? 'X-CSRF-TOKEN' => $hash])
            ->call('post', $uri, $data);
    }

    private function sesi(array $roles, string $npm = ''): array
    {
        $sesi = ['id' => 10, 'akun_id' => 10, 'username' => 'penguji', 'nama' => 'Penguji', 'email' => '', 'roles' => $roles];
        if ($npm !== '') {
            $sesi = array_merge($sesi, ['id' => $npm, 'npm' => $npm, 'username' => $npm, 'nama' => 'Mahasiswa Uji']);
        }

        return $sesi;
    }

    private function siapkanSkl(string $status, ?string $fileSkl): int
    {
        $dt = ['type' => 'DATETIME', 'null' => true];
        $this->buatTabel('pengajuan_skl', [
            'id' => $this->pk(), 'npm' => $this->vc(20), 'nama' => $this->vc(), 'id_prodi' => ['type' => 'INT', 'null' => true],
            'kode_semester' => $this->vc(20), 'status' => $this->vc(20), 'catatan' => ['type' => 'TEXT', 'null' => true],
            'no_surat' => $this->vc(100), 'file_skl' => $this->vc(255), 'tgl_terbit' => ['type' => 'DATE', 'null' => true],
            'dikirim_oleh' => ['type' => 'INT', 'null' => true], 'dikirim_pada' => $dt, 'diajukan_pada' => $dt,
            'diverifikasi_oleh' => ['type' => 'INT', 'null' => true], 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        (new AddEmailToPengajuanSkl($this->forge()))->up();
        (new CreateDataTambahanMahasiswaTable($this->forge()))->up();
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $this->pk(), 'npm' => $this->vc(20), 'email' => $this->vc(), 'status_biodata' => $this->vc(20),
            'status_verifikasi' => $this->vc(20), 'kode_semester' => $this->vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('program_studi', ['id' => $this->pk(), 'nama' => $this->vc()]);
        $this->db()->table('program_studi')->insert(['id' => 1, 'nama' => 'Teknik Informatika']);
        $this->db()->table('pengajuan_skl')->insert([
            'npm' => self::NPM, 'nama' => 'Mahasiswa Uji', 'id_prodi' => 1, 'kode_semester' => '2026-1',
            'email' => 'mahasiswa.uji@example.test', 'status' => $status, 'file_skl' => $fileSkl,
            'tgl_terbit' => $fileSkl ? '2026-12-03' : null,
        ]);
        $this->db()->resetDataCache();

        return (int) $this->db()->insertID();
    }

    private function siapkanCalonWisudawan(): int
    {
        $dt = ['type' => 'DATETIME', 'null' => true];
        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $this->pk(), 'npm' => $this->vc(20), 'nama' => $this->vc(), 'prodi' => $this->vc(100), 'kode_semester' => $this->vc(20),
            'status_biodata' => $this->vc(20), 'status_berkas' => $this->vc(20), 'status_verifikasi' => $this->vc(20),
            'status_wisudawan' => $this->vc(30), 'tgl_approval_wisudawan' => $dt, 'catatan_wisudawan' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->db()->resetDataCache();
        (new AddTanggalWisudaToPendaftaranWisuda($this->forge()))->up();
        $this->buatTabel('role', ['id' => $this->pk(), 'nama' => $this->vc(50)]);
        $this->buatTabel('akses', ['id' => $this->pk(), 'id_akun' => ['type' => 'INT', 'null' => true], 'id_role' => ['type' => 'INT', 'null' => true]]);
        $this->buatTabel('akun', ['id' => $this->pk(), 'username' => $this->vc(100), 'email' => $this->vc(150)]);
        $this->buatTabel('mahasiswa', ['npm' => $this->vc(20), 'nama' => $this->vc(150), 'email' => $this->vc(150), 'id_prodi' => ['type' => 'INT', 'null' => true]], 'npm');
        $this->buatTabel('program_studi', ['id' => $this->pk(), 'nama' => $this->vc(), 'inisial' => $this->vc(20), 'email' => $this->vc()]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', ['id' => $this->pk(), 'npm' => $this->vc(20), 'id_prodi' => ['type' => 'INT', 'null' => true], 'kode_semester' => $this->vc(20)]);

        $db = $this->db();
        $db->table('program_studi')->insert(['nama' => 'Teknik Informatika', 'inisial' => 'TI', 'email' => 'ti@example.test']);
        $db->table('role')->insert(['id' => 9, 'nama' => 'alumni']);
        $db->table('akun')->insert(['id' => 50, 'username' => self::NPM, 'email' => 'mahasiswa.uji@example.test']);
        $db->table('mahasiswa')->insert(['npm' => self::NPM, 'nama' => 'Mahasiswa Uji', 'email' => 'mahasiswa.uji@example.test', 'id_prodi' => 1]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Mahasiswa Uji', 'prodi' => 'Teknik Informatika', 'kode_semester' => '2026-2',
            'status_biodata' => 'DISETUJUI', 'status_berkas' => 'DISETUJUI', 'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan' => 'MENUNGGU',
        ]);
        $id = (int) $db->insertID();
        $db->resetDataCache();

        return $id;
    }

    private function statusWisudawan(int $id): string
    {
        return (string) $this->db()->table('pendaftaran_wisuda')->where('id', $id)->get()->getRowArray()['status_wisudawan'];
    }

    private function jumlahAksesAlumni(): int
    {
        return $this->db()->table('akses')->where('id_akun', 50)->where('id_role', 9)->countAllResults();
    }

    private function pasangEmailTiruan(): object
    {
        $mock = new class () extends Email {
            public $dikirim = 0;

            public function __construct()
            {
                parent::__construct(['protocol' => 'smtp', 'mailType' => 'html']);
            }

            public function send($autoClear = true)
            {
                $this->dikirim++;

                return true;
            }
        };
        Services::injectMock('email', $mock);

        return $mock;
    }

    private function hapusTabel(): void
    {
        foreach (self::TABLES as $table) {
            $this->forge()->dropTable($table, true);
        }
        $this->db()->resetDataCache();
    }

    private function buatTabel(string $nama, array $fields, string $pk = 'id'): void
    {
        $forge = $this->forge();
        $forge->dropTable($nama, true);
        $forge->addField($fields);
        $forge->addKey($pk, true);
        $forge->createTable($nama, true);
    }

    private function pk(): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
    }

    private function vc(int $len = 150): array
    {
        return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
    }

    private function db()
    {
        return \Config\Database::connect();
    }

    private function forge()
    {
        return \Config\Database::forge();
    }
}
