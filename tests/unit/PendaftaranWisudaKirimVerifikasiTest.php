<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-30b - Kirim pendaftaran wisuda dan status menunggu verifikasi Staf.
 *
 * @internal
 */
final class PendaftaranWisudaKirimVerifikasiTest extends CIUnitTestCase
{
    private const NPM = '2099000301';

    private const TABLES = [
        'pendaftaran_wisuda', 'berkas_pendaftaran_wisuda', 'persyaratan_wisuda',
        'mahasiswa_terplot_sk_yudisium', 'jawaban_tracer_studi_awal', 'pengajuan_skl',
    ];

    /** @var int */
    private $pendaftaranId;

    protected function setUp(): void
    {
        parent::setUp();

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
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
            'status_wisudawan' => $vc(20), 'diverifikasi_oleh' => $int, 'diverifikasi_pada' => $dt,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('berkas_pendaftaran_wisuda', [
            'id' => $id, 'pendaftaran_id' => $int, 'persyaratan_id' => $int, 'nama_persyaratan' => $vc(),
            'nama_file' => $vc(255), 'ukuran_kb' => $int, 'status_berkas' => $vc(20), 'catatan' => $text,
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('persyaratan_wisuda', [
            'id' => $id, 'nama' => $vc(), 'keterangan' => $text, 'tipe_file' => $vc(50), 'max_size_kb' => $int,
            'is_wajib' => $int, 'urutan' => $int, 'status' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20), 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', ['id' => $id, 'npm' => $vc(20)]);
        $this->buatTabel('pengajuan_skl', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'status' => $vc(20), 'file_skl' => $vc(255),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);

        $db = \Config\Database::connect();
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => self::NPM, 'nama' => 'Sari Lestari', 'kode_semester' => '2026-1']);
        $db->table('jawaban_tracer_studi_awal')->insert(['npm' => self::NPM]);
        $db->table('pengajuan_skl')->insert(['npm' => self::NPM, 'nama' => 'Sari Lestari', 'status' => 'disetujui', 'file_skl' => 'SKL_Resmi_x.pdf']);
        $db->table('persyaratan_wisuda')->insertBatch([
            ['nama' => 'Ijazah SMA', 'is_wajib' => 1, 'urutan' => 1, 'status' => 'AKTIF'],
            ['nama' => 'Sertifikat TOEFL', 'is_wajib' => 1, 'urutan' => 2, 'status' => 'AKTIF'],
            ['nama' => 'Foto Kegiatan', 'is_wajib' => 0, 'urutan' => 3, 'status' => 'AKTIF'],
        ]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Sari Lestari', 'status_biodata' => 'DISETUJUI',
            'status_berkas' => 'DRAFT', 'status_verifikasi' => 'DRAFT',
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

    public function testKirimDitolakBilaDokumenWajibBelumLengkap(): void
    {
        $this->unggahBerkas('Ijazah SMA', 1);

        $this->sebagaiMahasiswa();
        $this->controller('post', [])->submitBerkas();

        $flash = session()->getFlashdata('message');
        $this->assertSame('Berkas Wajib Belum Lengkap', $flash['title'] ?? null);
        $this->assertStringContainsString('Sertifikat TOEFL', $flash['text'] ?? '');
        $this->assertSame('DRAFT', $this->pendaftaran()['status_berkas']);
    }

    public function testKirimLengkapMenjadiMenungguVerifikasiStaf(): void
    {
        $this->unggahBerkas('Ijazah SMA', 1);
        $this->unggahBerkas('Sertifikat TOEFL', 2);

        $this->sebagaiMahasiswa();
        $this->controller('post', [])->submitBerkas();

        $flash = session()->getFlashdata('message');
        $this->assertSame('Berkas Berhasil Dikirim', $flash['title'] ?? null);
        $this->assertStringContainsString('menunggu verifikasi Staf', $flash['text'] ?? '');

        $row = $this->pendaftaran();
        $this->assertSame('MENUNGGU', $row['status_berkas']);
        $this->assertSame('MENUNGGU', $row['status_verifikasi']);
        $this->assertNotSame('DISETUJUI', $row['status_verifikasi'], 'Belum calon wisudawan sebelum Staf menyetujui');
    }

    public function testStafTidakDapatMenyetujuiBerkasYangMasihDraft(): void
    {
        $this->sebagaiStaf();
        $this->controller('post', ['id' => $this->pendaftaranId, 'status' => 'DISETUJUI'])->verifikasiBerkas();

        $flash = session()->getFlashdata('message');
        $this->assertSame('Berkas Belum Dapat Diverifikasi', $flash['title'] ?? null);

        $row = $this->pendaftaran();
        $this->assertSame('DRAFT', $row['status_berkas']);
        $this->assertNotSame('DISETUJUI', $row['status_verifikasi'], 'Tidak boleh menjadi calon wisudawan');
    }

    public function testStafMenyetujuiBerkasMenungguMenjadikanCalonWisudawan(): void
    {
        \Config\Database::connect()->table('pendaftaran_wisuda')
            ->where('id', $this->pendaftaranId)
            ->update(['status_berkas' => 'MENUNGGU', 'status_verifikasi' => 'MENUNGGU']);

        $this->sebagaiStaf();
        $this->controller('post', ['id' => $this->pendaftaranId, 'status' => 'DISETUJUI'])->verifikasiBerkas();

        $this->assertSame('Verifikasi Berkas Berhasil', session()->getFlashdata('message')['title'] ?? null);
        $row = $this->pendaftaran();
        $this->assertSame('DISETUJUI', $row['status_berkas']);
        $this->assertSame('DISETUJUI', $row['status_verifikasi'], 'Biodata + berkas disetujui = calon wisudawan');
    }

    /**
     * @dataProvider transisiProvider
     */
    public function testAturanTransisiVerifikasiBerkas(string $saatIni, string $baru, bool $diizinkan): void
    {
        $pesan = PendaftaranWisudaController::alasanVerifikasiBerkasDitolak($saatIni, $baru);

        $diizinkan ? $this->assertNull($pesan) : $this->assertIsString($pesan);
    }

    public function transisiProvider(): array
    {
        return [
            'draft disetujui'       => ['DRAFT', 'DISETUJUI', false],
            'draft ditolak'         => ['DRAFT', 'DITOLAK', false],
            'kosong disetujui'      => ['', 'DISETUJUI', false],
            'menunggu disetujui'    => ['MENUNGGU', 'DISETUJUI', true],
            'menunggu ditolak'      => ['MENUNGGU', 'DITOLAK', true],
            'ditolak disetujui'     => ['DITOLAK', 'DISETUJUI', false],
            'disetujui ditolak'     => ['DISETUJUI', 'DITOLAK', true],
            'disetujui ke menunggu' => ['DISETUJUI', 'MENUNGGU', true],
        ];
    }

    public function testEndpointLamaVerifikasiSekaligusSudahDihapus(): void
    {
        $this->assertFalse(method_exists(PendaftaranWisudaController::class, 'verifikasi'));
        $this->assertStringNotContainsString('pendaftaranWisudaVerifikasi', (string) file_get_contents(APPPATH . 'Config/Routes.php'));
        $this->assertStringNotContainsString("'pendaftaranwisudaverifikasi'", (string) file_get_contents(APPPATH . 'Config/Rbac.php'));
    }

    public function testHalamanMahasiswaMenyebutStafBukanTendik(): void
    {
        $files = array_merge(
            glob(APPPATH . 'Views/The-Graduate-Web/mahasiswa/*.php') ?: [],
            [APPPATH . 'Controllers/TheGraduateWeb/PendaftaranWisudaController.php', APPPATH . 'Controllers/TheGraduateWeb/SklController.php']
        );

        foreach ($files as $file) {
            $source = (string) file_get_contents($file);
            // Pesan yang tampil ke mahasiswa ('text' / 'message' / 'keterangan' flash & isi view).
            preg_match_all("/'(?:text|message|keterangan)'\\s*=>[^\\n]*/", $source, $pesan);
            $teks = basename(dirname($file)) === 'mahasiswa' ? $source : implode("\n", $pesan[0]);

            $this->assertDoesNotMatchRegularExpression('/tendik|tenaga kependidikan/i', $teks, basename($file));
        }
    }

    private function unggahBerkas(string $nama, int $persyaratanId): void
    {
        \Config\Database::connect()->table('berkas_pendaftaran_wisuda')->insert([
            'pendaftaran_id' => $this->pendaftaranId, 'persyaratan_id' => $persyaratanId,
            'nama_persyaratan' => $nama, 'nama_file' => 'berkas_' . $persyaratanId . '.pdf', 'status_berkas' => 'DRAFT',
        ]);
    }

    private function pendaftaran(): array
    {
        return \Config\Database::connect()->table('pendaftaran_wisuda')->where('id', $this->pendaftaranId)->get()->getRowArray();
    }

    private function sebagaiMahasiswa(): void
    {
        session()->set('user_session', ['id' => self::NPM, 'npm' => self::NPM, 'nama' => 'Sari Lestari', 'roles' => ['mahasiswa']]);
    }

    private function sebagaiStaf(): void
    {
        session()->set('user_session', ['id' => 7, 'akun_id' => 7, 'username' => 'staf.akademik', 'roles' => ['staf']]);
    }

    private function controller(string $method, array $post): PendaftaranWisudaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/berkas_wisuda'), null, new UserAgent());
        $request->setMethod($method);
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
