<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\Graduate;
use App\Libraries\DasborWisudawan;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * BUG-25 (uji di browser TC-22 jalur 22.1-22.4-22.5): Dasbor Wisudawan harus menampilkan
 * status pendaftaran wisuda, SKL, pengambilan ijazah, dan kelengkapan berkas dari data
 * wisudawan, bukan data contoh yang ditulis di view.
 *
 * @internal
 */
final class DasborWisudawanTest extends CIUnitTestCase
{
    private const NPM = '2099000901';

    private const KOLOM = [
        'pendaftaran_wisuda'        => ['npm', 'nama', 'status_biodata', 'status_berkas', 'status_wisudawan', 'tanggal_wisuda', 'kode_semester'],
        'pengajuan_skl'             => ['npm', 'status', 'file_skl'],
        'pengambilan_ijazah'        => ['npm', 'status'],
        'status_ijazah'             => ['npm', 'status'],
        'info_pengambilan_ijazah'   => ['kode_semester', 'lokasi', 'jadwal_pengambilan', 'dokumen_dibawa'],
        'persyaratan_wisuda'        => ['nama', 'is_wajib', 'status', 'urutan'],
        'berkas_pendaftaran_wisuda' => ['pendaftaran_id', 'persyaratan_id', 'nama_persyaratan', 'nama_file'],
    ];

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

        $db->table('persyaratan_wisuda')->insertBatch([
            ['nama' => 'Ijazah SMA', 'is_wajib' => '1', 'status' => 'AKTIF', 'urutan' => '1'],
            ['nama' => 'Pas Foto', 'is_wajib' => '1', 'status' => 'AKTIF', 'urutan' => '2'],
            ['nama' => 'Sertifikat TOEIC', 'is_wajib' => '0', 'status' => 'AKTIF', 'urutan' => '3'],
            ['nama' => 'Persyaratan Lama', 'is_wajib' => '1', 'status' => 'NON-AKTIF', 'urutan' => '4'],
        ]);

        session()->set('active_side', 'graduate');
        session()->set('user_session', [
            'id' => 90, 'username' => 'wisudawan.uji', 'nama' => 'Wisudawan Uji', 'npm' => self::NPM, 'roles' => ['alumni', 'mahasiswa'],
        ]);
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');
        session()->remove('active_side');

        parent::tearDown();
    }

    public function testDasborMenampilkanDataWisudawanYangSebenarnya(): void
    {
        $db = \Config\Database::connect();
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Wisudawan Uji', 'status_biodata' => 'DISETUJUI', 'status_berkas' => 'DISETUJUI',
            'status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2027-03-20',
        ]);
        $id = (int) $db->insertID();
        $db->table('berkas_pendaftaran_wisuda')->insertBatch([
            ['pendaftaran_id' => $id, 'persyaratan_id' => '1', 'nama_persyaratan' => 'Ijazah SMA', 'nama_file' => 'a.pdf'],
            ['pendaftaran_id' => $id, 'persyaratan_id' => '2', 'nama_persyaratan' => 'Pas Foto', 'nama_file' => 'b.jpg'],
        ]);
        $db->table('pengajuan_skl')->insert(['npm' => self::NPM, 'status' => 'disetujui', 'file_skl' => 'SKL_Resmi.pdf']);
        $db->table('pengambilan_ijazah')->insert(['npm' => self::NPM, 'status' => 'MENUNGGU']);

        $html = $this->dasbor();

        $this->assertStringContainsString('Wisudawan', $html);
        $this->assertStringContainsString('Tanggal wisuda 20/03/2027', $html);
        $this->assertStringContainsString('Sudah Terbit', $html);
        $this->assertStringContainsString('Menunggu Verifikasi', $html);
        $this->assertMatchesRegularExpression('/2\s*\/\s*3 Berkas/', $html);
        $this->assertStringContainsString('Sertifikat TOEIC', $html);
        $this->assertStringNotContainsString('Persyaratan Lama', $html);
        $this->assertStringNotContainsString('Belum Mendaftar', $html);
        $this->assertStringNotContainsString('sedang dalam pengembangan', $html);
    }

    public function testDasborWisudawanTanpaDataMenampilkanStatusBelum(): void
    {
        $html = $this->dasbor();

        $this->assertStringContainsString('Belum Mendaftar', $html);
        $this->assertStringContainsString('Belum Diajukan', $html);
        $this->assertMatchesRegularExpression('/0\s*\/\s*3 Berkas/', $html);
        $this->assertStringNotContainsString('Sudah Terbit', $html);
    }

    public function testDasborMenampilkanStatusIjazahDanInfoPengambilan(): void
    {
        $db = \Config\Database::connect();
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => 'Wisudawan Uji', 'status_biodata' => 'DISETUJUI', 'status_wisudawan' => 'DISETUJUI', 'kode_semester' => '2026-1',
        ]);
        $db->table('info_pengambilan_ijazah')->insertBatch([
            ['kode_semester' => '2026-1', 'lokasi' => 'Gedung <b>Uji</b>', 'jadwal_pengambilan' => 'Senin 08.00', 'dokumen_dibawa' => 'KTP asli'],
            ['kode_semester' => '2026-2', 'lokasi' => 'Lokasi periode lain', 'jadwal_pengambilan' => '-', 'dokumen_dibawa' => '-'],
        ]);

        $html = $this->dasbor();
        $this->assertStringContainsString('Belum Siap', $html);
        $this->assertStringNotContainsString('Senin 08.00', $html, 'Jadwal hanya tampil saat ijazah siap diambil.');

        $db->table('status_ijazah')->insert(['npm' => self::NPM, 'status' => 'SIAP_DIAMBIL']);
        $html = $this->dasbor();
        $this->assertStringContainsString('Siap Diambil', $html);
        $this->assertStringContainsString('Gedung &lt;b&gt;Uji&lt;/b&gt;', $html);
        $this->assertStringContainsString('Senin 08.00', $html);
        $this->assertStringContainsString('KTP asli', $html);
        $this->assertStringNotContainsString('Lokasi periode lain', $html);

        $db->table('status_ijazah')->where('npm', self::NPM)->update(['status' => 'SUDAH_DIAMBIL']);
        $html = $this->dasbor();
        $this->assertStringContainsString('Sudah Diambil', $html);
        $this->assertStringNotContainsString('Senin 08.00', $html);
    }

    public function testStatusIjazahTanpaInfoPengambilan(): void
    {
        $this->assertSame('Belum Siap', DasborWisudawan::statusIjazah(null)['label']);

        $siap = DasborWisudawan::statusIjazah(['status' => 'SIAP_DIAMBIL']);
        $this->assertSame([], $siap['info']);
        $this->assertStringContainsString('Hubungi Staf', $siap['keterangan']);
    }

    public function testViewTidakLagiMemakaiDataContoh(): void
    {
        $view = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/alumni/dashboard.php');

        $this->assertStringNotContainsString("\$statusPendaftaran = 'belum'", $view);
        $this->assertStringNotContainsString("'Kartu Keluarga', 'status' => true", $view);
    }

    public function testLabelStatus(): void
    {
        $this->assertSame('Belum Mendaftar', DasborWisudawan::statusPendaftaran(null)['label']);
        $this->assertSame('Belum Mendaftar', DasborWisudawan::statusPendaftaran(['status_biodata' => 'DRAFT'])['label']);
        $this->assertSame('Sudah Mendaftar', DasborWisudawan::statusPendaftaran(['status_biodata' => 'MENUNGGU', 'status_wisudawan' => 'MENUNGGU'])['label']);
        $this->assertSame('Tanggal wisuda belum ditetapkan', DasborWisudawan::statusPendaftaran(['status_biodata' => 'DISETUJUI', 'status_wisudawan' => 'DISETUJUI'])['keterangan']);

        $this->assertSame('Belum Diajukan', DasborWisudawan::statusSkl(null)['label']);
        $this->assertSame('Belum Terbit', DasborWisudawan::statusSkl(['status' => 'disetujui', 'file_skl' => ''])['label']);
        $this->assertSame('Pengajuan ditolak', DasborWisudawan::statusSkl(['status' => 'ditolak'])['keterangan']);
        $this->assertSame('Sudah Terbit', DasborWisudawan::statusSkl(['status' => 'Disetujui', 'file_skl' => 'x.pdf'])['label']);

        $this->assertSame('Belum Diajukan', DasborWisudawan::statusPengambilan(null)['label']);
        $this->assertSame('Disetujui', DasborWisudawan::statusPengambilan(['status' => 'DISETUJUI'])['label']);
        $this->assertSame('Ditolak', DasborWisudawan::statusPengambilan(['status' => 'DITOLAK'])['label']);
    }

    private function dasbor(): string
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/alumni'), null, new UserAgent());
        $controller = new Graduate();
        $controller->initController($request, new Response(new App()), service('logger'));

        $hasil = $controller->alumni();
        $this->assertIsString($hasil, 'alumni() harus menampilkan halaman, bukan redirect atau 403.');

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
