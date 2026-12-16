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

/**
 * B-34b - Setujui atau tolak pendaftaran wisuda secara massal oleh Staf.
 *
 * @internal
 */
final class VerifikasiBerkasMassalTest extends CIUnitTestCase
{
    private const TABLES = [
        'pendaftaran_wisuda',
        'berkas_pendaftaran_wisuda',
    ];

    /** @var array<string, int> */
    private $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id   = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc   = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $int  = ['type' => 'INT', 'null' => true];
        $dt   = ['type' => 'DATETIME', 'null' => true];
        $text = ['type' => 'TEXT', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20),
            'status_biodata' => $vc(20), 'catatan_biodata' => $text,
            'status_berkas' => $vc(20), 'catatan_berkas' => $text,
            'status_verifikasi' => $vc(20), 'catatan_verifikasi' => $text,
            'diverifikasi_oleh' => $int, 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('berkas_pendaftaran_wisuda', [
            'id' => $id, 'pendaftaran_id' => $int, 'nama_persyaratan' => $vc(),
            'nama_file' => $vc(255), 'status_berkas' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);

        $db = \Config\Database::connect();
        $seed = [
            'menunggu1' => ['npm' => '2099000341', 'nama' => 'Mhs Menunggu 1', 'status_berkas' => 'MENUNGGU'],
            'menunggu2' => ['npm' => '2099000342', 'nama' => 'Mhs Menunggu 2', 'status_berkas' => 'MENUNGGU'],
            'menunggu3' => ['npm' => '2099000343', 'nama' => 'Mhs Menunggu 3', 'status_berkas' => 'MENUNGGU'],
            'draft'     => ['npm' => '2099000344', 'nama' => 'Mhs Draft',      'status_berkas' => 'DRAFT'],
        ];

        $this->ids = [];
        foreach ($seed as $key => $item) {
            $db->table('pendaftaran_wisuda')->insert([
                'npm'               => $item['npm'],
                'nama'              => $item['nama'],
                'kode_semester'     => '2026-2',
                'status_biodata'    => 'DISETUJUI',
                'status_berkas'     => $item['status_berkas'],
                'status_verifikasi' => $item['status_berkas'] === 'MENUNGGU' ? 'MENUNGGU' : 'DRAFT',
            ]);
            $pId = (int) $db->insertID();
            $this->ids[$key] = $pId;

            $db->table('berkas_pendaftaran_wisuda')->insert([
                'pendaftaran_id'   => $pId,
                'nama_persyaratan' => 'KTP',
                'nama_file'        => 'berkas_' . $item['npm'] . '.pdf',
                'status_berkas'    => $item['status_berkas'],
            ]);
        }

        session()->set('user_session', [
            'id'      => 10,
            'akun_id' => 10,
            'nama'    => 'Staf Akademik',
            'roles'   => ['tendik'],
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

    public function testRbacVerifikasiBerkasMassalHanyaUntukStafTendikAdmin(): void
    {
        foreach (['admin', 'tendik', 'staf'] as $allowed) {
            $this->assertTrue(AccessControl::canAccess('PendaftaranWisudaController', 'verifikasiBerkasMassal', [$allowed]));
        }
        foreach (['fakultas', 'mahasiswa', 'alumni', 'dosen'] as $denied) {
            $this->assertFalse(AccessControl::canAccess('PendaftaranWisudaController', 'verifikasiBerkasMassal', [$denied]));
        }
    }

    public function testSetujuiMassalMengubahSemuaTerpilihMenungguDanMelewatiDraft(): void
    {
        $this->controller([
            'status' => 'DISETUJUI',
            'ids'    => [$this->ids['menunggu1'], $this->ids['menunggu2'], $this->ids['draft']],
        ])->verifikasiBerkasMassal();

        $db = \Config\Database::connect();
        $r1 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu1'])->get()->getRowArray();
        $r2 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu2'])->get()->getRowArray();
        $r3 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu3'])->get()->getRowArray();
        $rd = $db->table('pendaftaran_wisuda')->where('id', $this->ids['draft'])->get()->getRowArray();

        $this->assertSame('DISETUJUI', $r1['status_berkas']);
        $this->assertSame('DISETUJUI', $r1['status_verifikasi'], 'Biodata + berkas disetujui -> calon wisudawan');
        $this->assertSame('DISETUJUI', $r2['status_berkas']);
        $this->assertSame('DISETUJUI', $r2['status_verifikasi']);

        // Tidak dipilih -> tetap MENUNGGU
        $this->assertSame('MENUNGGU', $r3['status_berkas']);
        // DRAFT -> dilewati
        $this->assertSame('DRAFT', $rd['status_berkas']);

        $flash = session()->getFlashdata('message');
        $this->assertSame('success', $flash['icon'] ?? null);
        $this->assertStringContainsString('2 pendaftaran wisuda berhasil disetujui', (string) ($flash['text'] ?? ''));
    }

    public function testTolakMassalWajibAlasanDanMenyimpanCatatanKeSemuaTerpilih(): void
    {
        // 1. Tanpa alasan -> ditolak
        $this->controller([
            'status'         => 'DITOLAK',
            'catatan_berkas' => '   ',
            'ids'            => [$this->ids['menunggu1'], $this->ids['menunggu2']],
        ])->verifikasiBerkasMassal();

        $this->assertSame('Catatan Wajib Diisi', session()->getFlashdata('message')['title'] ?? null);
        $db = \Config\Database::connect();
        $this->assertSame('MENUNGGU', $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu1'])->get()->getRowArray()['status_berkas']);

        // 2. Dengan alasan -> semua terpilih berubah menjadi DITOLAK beserta catatan
        $alasan = 'Scan KTP dan Ijazah SMA kurang jelas, harap unggah ulang.';
        $this->controller([
            'status'         => 'DITOLAK',
            'catatan_berkas' => $alasan,
            'ids'            => [$this->ids['menunggu1'], $this->ids['menunggu2']],
        ])->verifikasiBerkasMassal();

        $r1 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu1'])->get()->getRowArray();
        $r2 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu2'])->get()->getRowArray();
        $r3 = $db->table('pendaftaran_wisuda')->where('id', $this->ids['menunggu3'])->get()->getRowArray();

        $this->assertSame('DITOLAK', $r1['status_berkas']);
        $this->assertSame('DITOLAK', $r1['status_verifikasi']);
        $this->assertSame($alasan, $r1['catatan_berkas']);
        $this->assertSame('DITOLAK', $r2['status_berkas']);
        $this->assertSame($alasan, $r2['catatan_berkas']);
        $this->assertSame('MENUNGGU', $r3['status_berkas']);
    }

    public function testViewBerkasWisudaMemilikiCheckboxSelectAllDanModalTolakMassal(): void
    {
        $viewSrc = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/berkas_wisuda.php');
        $this->assertStringContainsString('id="checkAllBerkasMenunggu"', $viewSrc);
        $this->assertStringContainsString('class="check-berkas-item"', $viewSrc);
        $this->assertStringContainsString('id="bulkBerkasToolbar"', $viewSrc);
        $this->assertStringContainsString('id="modalBulkTolakBerkas"', $viewSrc);
        $this->assertStringContainsString('graduate/berkasWisudaVerifikasiMassal', $viewSrc);
    }

    private function controller(array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/berkasWisudaVerifikasiMassal'), null, new UserAgent());
        $request->setMethod('post');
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
