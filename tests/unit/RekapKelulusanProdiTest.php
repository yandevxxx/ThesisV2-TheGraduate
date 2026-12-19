<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\Graduate;
use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use App\Libraries\GraduateInputValidator;
use App\Libraries\RekapKelulusan;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-60 - Prodi melihat jumlah lulus dan calon wisuda sesuai filter semester.
 *
 * @internal
 */
final class RekapKelulusanProdiTest extends CIUnitTestCase
{
    private const KOLOM = [
        'program_studi'                 => ['nama', 'inisial', 'email'],
        'semester_graduate'             => ['kode', 'nama', 'status'],
        'mahasiswa'                     => ['npm', 'nama', 'id_prodi'],
        'mahasiswa_terplot_sk_yudisium' => ['npm', 'nama', 'id_prodi', 'kode_semester'],
        'pendaftaran_wisuda'            => ['npm', 'nama', 'prodi', 'kode_semester', 'status_biodata', 'status_berkas', 'status_verifikasi', 'status_wisudawan', 'pas_foto'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();
        session()->remove(RekapKelulusan::SESI_SEMESTER);

        $forge = \Config\Database::forge();
        foreach (self::KOLOM as $tabel => $daftarKolom) {
            $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
            foreach ($daftarKolom as $kolom) {
                $fields[$kolom] = $kolom === 'id_prodi'
                    ? ['type' => 'INT', 'null' => true]
                    : ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true];
            }
            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->createTable($tabel);
        }
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('program_studi')->insertBatch([
            ['nama' => 'Teknik Informatika', 'inisial' => 'TI', 'email' => 'ti@example.test'],
            ['nama' => 'Perpustakaan dan Sains Informasi', 'inisial' => 'PdSI', 'email' => 'pdsi@example.test'],
        ]);
        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF'],
            ['kode' => '2025-2', 'nama' => '', 'status' => 'NON-AKTIF'],
        ]);

        // [npm, prodi di SK, prodi di data mahasiswa, semester, status biodata/berkas, status wisudawan]
        $this->tambah('2099000601', 1, 1, '2026-1', 'DISETUJUI', 'MENUNGGU');    // calon
        $this->tambah('2099000602', null, 1, '2026-1', 'DISETUJUI', null);       // calon, prodi SK kosong
        $this->tambah('2099000603', 1, 1, '2026-1', 'DISETUJUI', 'DISETUJUI');   // wisudawan
        $this->tambah('2099000604', 1, 1, '2026-1', 'MENUNGGU', 'MENUNGGU');     // lulus saja
        $this->tambah('2099000605', 1, 1, '2026-1', null, null);                 // lulus, belum mendaftar
        $this->tambah('2099000606', 1, 1, '2025-2', 'DISETUJUI', 'DISETUJUI');   // semester lain
        $this->tambah('2099000607', 2, 2, '2026-1', 'DISETUJUI', 'MENUNGGU');    // prodi lain
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testJumlahSesuaiSemesterDanHanyaProdiSendiri(): void
    {
        $rekap = new RekapKelulusan();

        $this->assertSame(['lulus' => 5, 'calon' => 2, 'wisudawan' => 1], $rekap->hitung(1, '2026-1'));
        $this->assertSame(['lulus' => 1, 'calon' => 0, 'wisudawan' => 1], $rekap->hitung(1, '2025-2'));
        $this->assertSame(['lulus' => 6, 'calon' => 2, 'wisudawan' => 2], $rekap->hitung(1, RekapKelulusan::SEMUA));
        $this->assertSame(['lulus' => 1, 'calon' => 1, 'wisudawan' => 0], $rekap->hitung(2, '2026-1'));
    }

    public function testDashboardProdiMemakaiSemesterAktifLaluMengikutiFilter(): void
    {
        $this->masuk(['email' => 'ti@example.test', 'prodi' => 'TI']);

        // Tanpa filter dan filter tak dikenal sama-sama memakai semester aktif.
        foreach ([[], ['semester' => "x' OR 1=1"]] as $get) {
            $this->assertJumlah(5, 2, 1, $this->buka($get));
        }

        $html = $this->buka(['semester' => '2025-2']);
        $this->assertJumlah(1, 0, 1, $html);
        $this->assertStringContainsString('Teknik Informatika', $html);
        $this->assertMatchesRegularExpression('/value="2025-2"\s+selected/', $html);
        $this->assertStringContainsString('calon_wisudawan?semester=2025-2"', $html);
        $this->assertStringNotContainsString('data contoh', $html);

        $this->assertJumlah(6, 2, 2, $this->buka(['semester' => 'SEMUA']));
    }

    public function testProdiDikenaliDariInisialDanDitolakBilaTidakDikenali(): void
    {
        $this->masuk(['email' => 'lain@example.test', 'prodi' => 'PdSI']);
        $this->assertJumlah(1, 1, 0, $this->buka());

        // Tidak boleh jatuh ke data semua prodi.
        $this->masuk(['email' => 'lain@example.test', 'prodi' => '-']);
        $html = $this->buka();
        $this->assertStringContainsString('belum dikenali', $html);
        $this->assertStringNotContainsString('data-jumlah', $html);
    }

    public function testDaftarWisudawanDibatasiKeProdiSendiriKecualiUntukStaf(): void
    {
        $npm = static function (array $user): array {
            session()->set('user_session', $user);
            $syarat  = RekapKelulusan::syaratProdi($user);
            $builder = \Config\Database::connect()->table('pendaftaran_wisuda')->orderBy('npm');
            if ($syarat !== null) {
                $builder->where($syarat, null, false);
            }

            return array_map(static fn ($r) => (int) substr($r['npm'], -1), $builder->get()->getResultArray());
        };

        $this->assertSame([1, 2, 3, 4, 6], $npm(['roles' => ['Kaprodi'], 'email' => 'ti@example.test']));
        $this->assertSame([7], $npm(['roles' => ['prodi'], 'prodi' => 'PdSI']));
        $this->assertSame([], $npm(['roles' => ['prodi'], 'email' => 'lain@example.test']));
        $this->assertSame([], $npm(['roles' => ['fakultas', 'prodi'], 'prodi' => '-']));
        foreach (['admin', 'tendik', 'staf'] as $role) {
            $this->assertSame([1, 2, 3, 4, 6, 7], $npm(['roles' => [$role, 'prodi'], 'email' => 'ti@example.test']));
        }
    }

    public function testProdiHanyaDapatMembukaPasFotoMahasiswanyaSendiri(): void
    {
        $foto   = 'berkas_2099000601_uji_foto.jpg';
        $berkas = 'berkas_2099000601_uji_ktp.pdf';
        $dir    = GraduateInputValidator::graduateUploadDir('berkas');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($dir . $foto, 'isi-foto');
        file_put_contents($dir . $berkas, 'isi-ktp');
        \Config\Database::connect()->table('pendaftaran_wisuda')->where('npm', '2099000601')
            ->update(['pas_foto' => 'uploads/graduate/berkas/' . $foto]);

        try {
            $this->assertTrue(\App\Libraries\AccessControl::canAccess('PendaftaranWisudaController', 'previewBerkas', ['kaprodi']));
            $this->masuk(['email' => 'ti@example.test']);
            $res = $this->bukaBerkas($foto);
            $this->assertSame(200, $res->getStatusCode());
            $this->assertSame('isi-foto', $res->getBody());
            $this->assertSame(403, $this->bukaBerkas($berkas)->getStatusCode(), 'Berkas selain pas foto tetap tertutup');

            foreach (['pdsi@example.test', 'lain@example.test'] as $email) {
                $this->masuk(['email' => $email]);
                $this->assertSame(403, $this->bukaBerkas($foto)->getStatusCode(), $email);
            }
            $this->masuk(['email' => 'ti@example.test', 'roles' => ['dosen']]);
            $this->assertSame(403, $this->bukaBerkas($foto)->getStatusCode());
        } finally {
            unlink($dir . $foto);
            unlink($dir . $berkas);
        }
    }

    private function bukaBerkas(string $nama): Response
    {
        $request    = new IncomingRequest(new App(), new URI('http://localhost/graduate/berkas/view/' . $nama), null, new UserAgent());
        $controller = new PendaftaranWisudaController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->previewBerkas($nama);
    }

    private function assertJumlah(int $lulus, int $calon, int $wisudawan, string $html): void
    {
        foreach (compact('lulus', 'calon', 'wisudawan') as $kunci => $jumlah) {
            $this->assertStringContainsString('data-jumlah="' . $kunci . '">' . $jumlah . '<', $html);
        }
    }

    private function masuk(array $data): void
    {
        session()->set('user_session', $data + ['id' => 1, 'username' => 'prodi.uji', 'nama' => 'Prodi Uji', 'roles' => ['kaprodi']]);
    }

    private function buka(array $get = []): string
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/prodi'), null, new UserAgent());
        $request->setGlobal('get', $get);
        $controller = new Graduate();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->prodi();
    }

    private function tambah(string $npm, ?int $prodiSk, int $prodiMhs, string $semester, ?string $statusBerkas, ?string $statusWisudawan): void
    {
        $db = \Config\Database::connect();
        $db->table('mahasiswa')->insert(['npm' => $npm, 'nama' => 'Uji', 'id_prodi' => $prodiMhs]);
        $db->table('mahasiswa_terplot_sk_yudisium')->insert(['npm' => $npm, 'nama' => 'Uji', 'id_prodi' => $prodiSk, 'kode_semester' => $semester]);
        if ($statusBerkas !== null) {
            $db->table('pendaftaran_wisuda')->insert([
                'npm' => $npm, 'nama' => 'Uji', 'kode_semester' => $semester, 'status_biodata' => $statusBerkas,
                'status_berkas' => $statusBerkas, 'status_verifikasi' => $statusBerkas, 'status_wisudawan' => $statusWisudawan,
            ]);
        }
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
