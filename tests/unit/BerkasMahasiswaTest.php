<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\BerkasMahasiswaController;
use App\Database\Migrations\CreateBerkasMahasiswaStafTable;
use App\Libraries\AccessControl;
use App\Libraries\BerkasMahasiswa;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\Files\FileCollection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use ReflectionProperty;

/**
 * B-70 s.d. B-76 - Staf mengunggah berkas mahasiswa terplot; Staf dan Dosen pembimbing/penguji
 * melihat dan mengunduhnya; Mahasiswa dan Wisudawan ditolak.
 *
 * @internal
 */
final class BerkasMahasiswaTest extends CIUnitTestCase
{
    private const NPM  = '2099930001';
    private const NAMA = 'Mahasiswa Berkas';
    private const KOLOM = [
        'program_studi'                 => ['nama'],
        'semester_graduate'             => ['kode', 'nama', 'status'],
        'mahasiswa_terplot_sk_yudisium' => ['npm', 'nama', 'id_prodi', 'kode_semester'],
        'pengajuan_skl'                 => ['npm', 'file_skl', 'dikirim_pada'],
        'dosen'                         => ['nama', 'email'],
        'pendaftaran_wisuda'            => ['npm', 'nama', 'kode_semester', 'status_biodata', 'pembimbing1', 'pembimbing2', 'pembimbing_agama', 'dosen_penguji'],
    ];

    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();
        require_once APPPATH . 'Database/Migrations/2026-12-23-120000_CreateBerkasMahasiswaStafTable.php';

        $forge = \Config\Database::forge();
        foreach (self::KOLOM as $tabel => $daftarKolom) {
            $fields = ['id' => ['type' => 'INTEGER', 'auto_increment' => true]];
            foreach ($daftarKolom as $kolom) {
                $fields[$kolom] = ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true];
            }
            $forge->addField($fields);
            $forge->addKey('id', true);
            $forge->createTable($tabel);
        }
        (new CreateBerkasMahasiswaStafTable($forge))->up();
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('program_studi')->insert(['nama' => 'Teknik Informatika']);
        $db->table('semester_graduate')->insert(['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF']);
        $db->table('mahasiswa_terplot_sk_yudisium')->insertBatch([
            ['npm' => self::NPM, 'nama' => self::NAMA, 'id_prodi' => '1', 'kode_semester' => '2026-1'],
            ['npm' => '2099930002', 'nama' => 'Mahasiswa Lain', 'id_prodi' => '1', 'kode_semester' => '2026-1'],
        ]);
        $db->table('dosen')->insertBatch([
            ['nama' => 'Dosen Penguji', 'email' => 'penguji@example.test'],
            ['nama' => 'Dosen Lain', 'email' => 'lain@example.test'],
        ]);
        $db->table('pendaftaran_wisuda')->insert([
            'npm' => self::NPM, 'nama' => self::NAMA, 'kode_semester' => '2026-1', 'status_biodata' => 'MENUNGGU',
            'pembimbing1' => 'Dosen Satu', 'pembimbing_agama' => 'Dosen Agama', 'dosen_penguji' => 'dosen penguji ',
        ]);
    }

    protected function tearDown(): void
    {
        foreach (\Config\Database::connect()->table(BerkasMahasiswa::TABEL)->get()->getResultArray() as $row) {
            GraduateInputValidator::deleteGraduateUploadFiles(BerkasMahasiswa::SUBDIR, (string) $row['file']);
        }
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        $this->hapusTabel();
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testStafMengunggahPdfDanUnggahUlangMenggantikanBerkasLama(): void
    {
        $this->masuk(['tendik']);
        $hasil = $this->controller(['npm' => self::NPM, 'jenis' => 'surat_tugas_penguji', 'semester' => '2026-1'], $this->pdf('isi pertama'))->unggah();

        $this->assertStringContainsString('graduate/berkas?semester=2026-1', $hasil->getHeaderLine('Location'));
        $this->assertSame('success', session()->getFlashdata('message')['icon']);
        $pertama = BerkasMahasiswa::namaFile(self::NPM, 'surat_tugas_penguji');
        $this->assertNotNull($pertama);
        $this->assertFileExists(GraduateInputValidator::graduateUploadDir(BerkasMahasiswa::SUBDIR) . $pertama);

        $this->controller(['npm' => self::NPM, 'jenis' => 'surat_tugas_penguji'], $this->pdf('isi kedua'))->unggah();
        $kedua = BerkasMahasiswa::namaFile(self::NPM, 'surat_tugas_penguji');
        $this->assertNotSame($pertama, $kedua);
        $this->assertFileDoesNotExist(GraduateInputValidator::graduateUploadDir(BerkasMahasiswa::SUBDIR) . $pertama);
        $this->assertSame(1, \Config\Database::connect()->table(BerkasMahasiswa::TABEL)->countAllResults());
    }

    public function testBerkasTidakSahDitolakDenganPesanError(): void
    {
        $this->masuk(['staf']);
        $kasus = [
            'bukan pdf'        => [['npm' => self::NPM, 'jenis' => 'undangan'], $this->upload('catatan.txt', 'teks biasa'), 'Format file tidak diizinkan'],
            'isi bukan pdf'    => [['npm' => self::NPM, 'jenis' => 'undangan'], $this->upload('palsu.pdf', 'bukan pdf sama sekali'), 'Isi berkas tidak sesuai'],
            'terlalu besar'    => [['npm' => self::NPM, 'jenis' => 'undangan'], $this->pdf(str_repeat('A', (BerkasMahasiswa::MAKS_KB + 10) * 1024)), 'melebihi batas maksimal (5.0 MB)'],
            'bukan terplot'    => [['npm' => '1111111111', 'jenis' => 'undangan'], $this->pdf('x'), 'tidak ditemukan'],
            'jenis tak dikenal' => [['npm' => self::NPM, 'jenis' => 'skl'], $this->pdf('x'), 'Jenis berkas tidak dikenal'],
        ];
        foreach ($kasus as $nama => [$post, $file, $pesan]) {
            $this->controller($post, $file)->unggah();
            $flash = session()->getFlashdata('message');
            $this->assertSame('error', $flash['icon'], $nama);
            $this->assertStringContainsString($pesan, $flash['text'], $nama);
        }
        $this->assertSame(0, \Config\Database::connect()->table(BerkasMahasiswa::TABEL)->countAllResults());
    }

    public function testStafDanDosenPengujiMelihatSertaMengunduhIsiYangSama(): void
    {
        $this->masuk(['staf']);
        $isi = "%PDF-1.4\nisi surat tugas penguji\n%%EOF\n";
        $this->controller(['npm' => self::NPM, 'jenis' => 'surat_tugas_penguji'], $this->upload('surat.pdf', $isi))->unggah();

        foreach ([['staf'], ['dosen']] as $roles) {
            $this->masuk($roles, 'penguji@example.test');
            $lihat = $this->controller()->lihat(self::NPM, 'surat_tugas_penguji');
            $this->assertSame($isi, $lihat->getBody());
            $this->assertSame('application/pdf', $lihat->getHeaderLine('Content-Type'));
            $this->assertStringStartsWith('inline;', $lihat->getHeaderLine('Content-Disposition'));

            $unduh = $this->controller()->unduh(self::NPM, 'surat_tugas_penguji');
            $this->assertSame($isi, $unduh->getBody());
            $this->assertSame('attachment; filename="Surat Tugas Penguji - ' . self::NPM . ' - ' . self::NAMA . '.pdf"', $unduh->getHeaderLine('Content-Disposition'));
        }
    }

    public function testDosenLainMahasiswaDanWisudawanDitolak(): void
    {
        $this->masuk(['staf']);
        $this->controller(['npm' => self::NPM, 'jenis' => 'undangan'], $this->pdf('x'))->unggah();

        $this->masuk(['dosen'], 'lain@example.test');
        $this->assertSame(403, $this->controller()->lihat(self::NPM, 'undangan')->getStatusCode());
        $this->masuk(['dosen'], 'tidak.terdaftar@example.test');
        $this->assertSame(403, $this->controller()->unduh(self::NPM, 'undangan')->getStatusCode());

        foreach (['mahasiswa', 'alumni', 'prodi', 'fakultas'] as $role) {
            $this->assertFalse(AccessControl::canAccess('BerkasMahasiswaController', 'lihat', [$role]), $role);
            $this->assertFalse(AccessControl::canAccess('BerkasMahasiswaController', 'unduh', [$role]), $role);
            $this->masuk([$role]);
            $this->assertSame(403, $this->controller()->lihat(self::NPM, 'undangan')->getStatusCode(), $role);
            $this->assertSame(403, $this->controller()->unduh(self::NPM, 'undangan')->getStatusCode(), $role);
            $this->assertSame(403, $this->controller(['npm' => self::NPM, 'jenis' => 'undangan'], $this->pdf('x'))->unggah()->getStatusCode(), $role);
        }
        $this->assertFalse(AccessControl::canAccess('BerkasMahasiswaController', 'unggah', ['dosen']));
        $this->assertTrue(AccessControl::canAccess('BerkasMahasiswaController', 'lihat', ['dospem eksternal']));
    }

    public function testBelumDiunggahDanFileHilangMenampilkanPesan(): void
    {
        $this->masuk(['dosen'], 'penguji@example.test');
        $hasil = $this->controller()->lihat(self::NPM, 'surat_tugas');
        $this->assertStringContainsString('graduate/dosen', $hasil->getHeaderLine('Location'));
        $this->assertSame('Belum Tersedia', session()->getFlashdata('message')['title']);

        $this->masuk(['staf']);
        $this->controller(['npm' => self::NPM, 'jenis' => 'berita_acara'], $this->pdf('x'))->unggah();
        @unlink(GraduateInputValidator::graduateUploadDir(BerkasMahasiswa::SUBDIR) . BerkasMahasiswa::namaFile(self::NPM, 'berita_acara'));
        $hasil = $this->controller()->unduh(self::NPM, 'berita_acara');
        $this->assertStringContainsString('graduate/berkas', $hasil->getHeaderLine('Location'));
        $this->assertSame('error', session()->getFlashdata('message')['icon']);
    }

    public function testSklResmiIkutTampilDanDapatDibuka(): void
    {
        $dir = GraduateInputValidator::graduateUploadDir('skl_resmi');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nama = 'SKL_Resmi_' . self::NPM . '_uji_berkas.pdf';
        file_put_contents($dir . $nama, "%PDF-1.4\nskl\n%%EOF\n");
        $this->tempFiles[] = $dir . $nama;
        \Config\Database::connect()->table('pengajuan_skl')->insert(['npm' => self::NPM, 'file_skl' => $nama, 'dikirim_pada' => '2026-12-20 10:00:00']);

        $this->assertSame(['skl'], array_keys(BerkasMahasiswa::peta([self::NPM, '2099930002'])[self::NPM]));
        $this->masuk(['dosen'], 'penguji@example.test');
        $this->assertSame("%PDF-1.4\nskl\n%%EOF\n", $this->controller()->lihat(self::NPM, 'skl')->getBody());
    }

    private function masuk(array $roles, string $email = 'staf@example.test'): void
    {
        session()->set('user_session', ['id' => 7, 'akun_id' => 7, 'username' => 'uji', 'nama' => 'Uji', 'email' => $email, 'roles' => $roles]);
    }

    private function pdf(string $isi): UploadedFile
    {
        return $this->upload('berkas.pdf', "%PDF-1.4\n" . $isi . "\n%%EOF\n");
    }

    private function upload(string $nama, string $isi): UploadedFile
    {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'berkas_uji_' . uniqid('', true);
        file_put_contents($tmp, $isi);
        $this->tempFiles[] = $tmp;

        return new class($tmp, $nama, null, strlen($isi)) extends UploadedFile {
            public function isValid(): bool
            {
                return true;
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false)
            {
                $dest = rtrim($targetPath, "\\/") . DIRECTORY_SEPARATOR . ($name ?? $this->getName());
                copy($this->getTempName(), $dest);
                $this->hasMoved = true;

                return new \CodeIgniter\Files\File($dest);
            }
        };
    }

    private function controller(array $post = [], ?UploadedFile $file = null): BerkasMahasiswaController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/berkas'), null, new UserAgent());
        $request->setMethod($post === [] ? 'get' : 'post');
        $request->setGlobal('post', $post);
        if ($file !== null) {
            $collection = new FileCollection();
            $prop       = new ReflectionProperty(FileCollection::class, 'files');
            $prop->setAccessible(true);
            $prop->setValue($collection, ['berkas' => $file]);
            $reqProp = new ReflectionProperty(IncomingRequest::class, 'files');
            $reqProp->setAccessible(true);
            $reqProp->setValue($request, $collection);
        }
        $controller = new BerkasMahasiswaController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function hapusTabel(): void
    {
        $forge = \Config\Database::forge();
        foreach ([...array_keys(self::KOLOM), BerkasMahasiswa::TABEL] as $tabel) {
            $forge->dropTable($tabel, true);
        }
        \Config\Database::connect()->resetDataCache();
    }
}
