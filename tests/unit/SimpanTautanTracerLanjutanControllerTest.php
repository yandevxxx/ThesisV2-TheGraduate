<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\TracerStudiController;
use App\Libraries\AccessControl;
use App\Database\Migrations\CreatePengaturanGraduateTable;
use App\Models\PengaturanGraduateModel;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-38 - Uji halaman Tracer Study Lanjutan (TracerStudiController::tracerLanjutan,
 * graduate/tracer_studi_lanjutan) dan aksi simpan tautan Google Form
 * (TracerStudiController::simpanTautanLanjutan, graduate/tracer_studi_lanjutan/tautan).
 *
 * @internal
 */
final class SimpanTautanTracerLanjutanControllerTest extends CIUnitTestCase
{
    private const TABLE = 'pengaturan_graduate';

    private const URL_LAMA = 'https://forms.gle/TautanLama123';

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-160000_CreatePengaturanGraduateTable.php';

        \Config\Database::forge()->dropTable(self::TABLE, true);
        \Config\Database::connect()->resetDataCache();
        (new CreatePengaturanGraduateTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        session()->remove('user_session');
        session()->remove('message');
    }

    protected function tearDown(): void
    {
        \Config\Database::forge()->dropTable(self::TABLE, true);
        \Config\Database::connect()->resetDataCache();
        session()->remove('user_session');
        session()->remove('message');

        parent::tearDown();
    }

    public function testBelumLoginDiarahkanKeLoginTanpaMenyimpan(): void
    {
        $res = $this->controller(['tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456'])
            ->simpanTautanLanjutan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertStringContainsString('auth/login', $res->getHeaderLine('Location'));
        $this->assertNull($this->tautanTersimpan());
    }

    /**
     * @dataProvider peranDitolakProvider
     */
    public function testPeranSelainStafDanProdiDitolak403(array $roles): void
    {
        $this->setActor($roles);

        $res = $this->controller(['tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456'])
            ->simpanTautanLanjutan();

        $this->assertSame(403, $res->getStatusCode());
        $this->assertNull($this->tautanTersimpan());
    }

    public static function peranDitolakProvider(): array
    {
        return [
            'mahasiswa' => [['mahasiswa']],
            'alumni'    => [['alumni']],
            'dosen'     => [['dosen']],
            'fakultas'  => [['fakultas']],
            'tanpa role' => [[]],
        ];
    }

    /**
     * @dataProvider peranDiizinkanProvider
     */
    public function testPeranStafDanProdiDapatMenyimpan(array $roles): void
    {
        $this->setActor($roles, 77);

        $res = $this->controller(['tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456'])
            ->simpanTautanLanjutan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame('https://forms.gle/AbCdEf123456', $this->tautanTersimpan());
        $this->assertSame('Tautan Form Tersimpan', $this->flash()['title'] ?? null);
        $this->assertSame('success', $this->flash()['icon'] ?? null);

        $row = $this->barisPengaturan();
        $this->assertSame(77, (int) $row['diperbarui_oleh']);
    }

    public static function peranDiizinkanProvider(): array
    {
        return [
            'admin'   => [['admin']],
            'tendik'  => [['tendik']],
            'staf'    => [['staf']],
            'prodi'   => [['prodi']],
            'kaprodi' => [['kaprodi']],
        ];
    }

    /**
     * @dataProvider urlTidakValidProvider
     */
    public function testUrlTidakValidDitolakDanTautanLamaTetapUtuh(string $url): void
    {
        (new PengaturanGraduateModel())->setNilai(PengaturanGraduateModel::KEY_TAUTAN_TRACER_LANJUTAN, self::URL_LAMA, 1);
        $this->setActor(['tendik']);

        $res = $this->controller(['tautan_tracer_lanjutan' => $url])->simpanTautanLanjutan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame(base_url('graduate/tracer_studi_lanjutan'), $res->getHeaderLine('Location'));
        $this->assertSame('Tautan Form Tidak Valid', $this->flash()['title'] ?? null);
        $this->assertSame('warning', $this->flash()['icon'] ?? null);
        $this->assertSame(self::URL_LAMA, $this->tautanTersimpan(), 'Tautan lama tidak boleh tertimpa: ' . $url);
    }

    public static function urlTidakValidProvider(): array
    {
        return [
            'kosong'             => [''],
            'spasi saja'         => ['   '],
            'javascript scheme'  => ['javascript:alert(1)'],
            'data scheme'        => ['data:text/html,abc'],
            'ftp scheme'         => ['ftp://tracer.yarsi.ac.id/form'],
            'tanpa domain valid' => ['bukan-url'],
            'mengandung spasi'   => ['https://tracer.yarsi.ac.id/form lanjutan'],
            'terlalu panjang'    => ['https://tracer.yarsi.ac.id/form/' . str_repeat('a', 500)],
        ];
    }

    public function testFieldTidakDikirimDiperlakukanSebagaiKosong(): void
    {
        $this->setActor(['tendik']);

        $this->controller([])->simpanTautanLanjutan();

        $this->assertSame('Tautan Form Tidak Valid', $this->flash()['title'] ?? null);
        $this->assertNull($this->tautanTersimpan());
    }

    public function testUrlBerbagaiDomainDanSkemaDapatDisimpan(): void
    {
        $this->setActor(['tendik']);

        $this->controller(['tautan_tracer_lanjutan' => '  https://tracer.yarsi.ac.id/kuesioner  '])->simpanTautanLanjutan();
        $this->assertSame('https://tracer.yarsi.ac.id/kuesioner', $this->tautanTersimpan());

        $this->controller(['tautan_tracer_lanjutan' => 'http://yarsi.ac.id/tracer'])->simpanTautanLanjutan();
        $this->assertSame('http://yarsi.ac.id/tracer', $this->tautanTersimpan());

        $this->controller(['tautan_tracer_lanjutan' => 'tracer.yarsi.ac.id/alumni/form'])->simpanTautanLanjutan();
        $this->assertSame('https://tracer.yarsi.ac.id/alumni/form', $this->tautanTersimpan());
    }

    public function testPembaruanMenimpaSatuBarisDanMencatatPengubahTerakhir(): void
    {
        $this->setActor(['tendik'], 10);
        $this->controller(['tautan_tracer_lanjutan' => self::URL_LAMA])->simpanTautanLanjutan();

        $this->setActor(['prodi'], 20);
        $this->controller(['tautan_tracer_lanjutan' => 'https://forms.gle/TautanBaru456'])->simpanTautanLanjutan();

        $db = \Config\Database::connect();
        $this->assertSame(1, $db->table(self::TABLE)->countAllResults());
        $this->assertSame('https://forms.gle/TautanBaru456', $this->tautanTersimpan());
        $this->assertSame(20, (int) $this->barisPengaturan()['diperbarui_oleh']);
    }

    public function testTabelPengaturanBelumAdaMenampilkanPesanGagalTanpaException(): void
    {
        \Config\Database::forge()->dropTable(self::TABLE, true);
        \Config\Database::connect()->resetDataCache();
        $this->setActor(['tendik']);

        $res = $this->controller(['tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456'])
            ->simpanTautanLanjutan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame('Gagal Menyimpan Tautan', $this->flash()['title'] ?? null);
        $this->assertSame('error', $this->flash()['icon'] ?? null);
    }

    public function testSetelahSimpanKembaliKeHalamanTracerLanjutanMeskiRefererLain(): void
    {
        $this->setActor(['tendik']);

        $res = $this->controller(
            ['tautan_tracer_lanjutan' => 'https://forms.gle/AbCdEf123456'],
            'https://evil.com/graduate/tracer_studi_lanjutan'
        )->simpanTautanLanjutan();

        $this->assertSame(base_url('graduate/tracer_studi_lanjutan'), $res->getHeaderLine('Location'));
    }

    public function testHalamanTracerLanjutanBelumLoginDiarahkanKeLogin(): void
    {
        $res = $this->pageController()->tracerLanjutan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertStringContainsString('auth/login', $res->getHeaderLine('Location'));
    }

    /**
     * @dataProvider peranDitolakProvider
     */
    public function testHalamanTracerLanjutanDitolakUntukPeranLain(array $roles): void
    {
        $this->setActor($roles);

        $res = $this->pageController()->tracerLanjutan();

        $this->assertIsNotString($res);
        $this->assertSame(403, $res->getStatusCode());
    }

    /**
     * @dataProvider peranDiizinkanProvider
     */
    public function testHalamanTracerLanjutanMenampilkanFormDanTautanAktif(array $roles): void
    {
        (new PengaturanGraduateModel())->setNilai(PengaturanGraduateModel::KEY_TAUTAN_TRACER_LANJUTAN, self::URL_LAMA, 1);
        $this->setActor($roles);

        $html = $this->pageController()->tracerLanjutan();

        $this->assertIsString($html);
        $this->assertStringContainsString('id="formTautanTracerLanjutan"', $html);
        $this->assertStringContainsString('action="' . base_url('graduate/tracer_studi_lanjutan/tautan') . '"', $html);
        $this->assertStringContainsString('name="tautan_tracer_lanjutan"', $html);
        $this->assertStringContainsString('value="' . esc(self::URL_LAMA, 'attr') . '"', $html);
        $this->assertStringContainsString('Tautan Aktif Tersimpan', $html);
    }

    public function testHalamanTracerLanjutanTetapTerbukaBilaTabelPengaturanBelumAda(): void
    {
        \Config\Database::forge()->dropTable(self::TABLE, true);
        \Config\Database::connect()->resetDataCache();
        $this->setActor(['tendik']);

        $html = $this->pageController()->tracerLanjutan();

        $this->assertIsString($html);
        $this->assertStringContainsString('Belum Diatur', $html);
    }

    public function testRbacDanMenuTracerLanjutanHanyaUntukStafDanProdi(): void
    {
        foreach (['tracerLanjutan', 'simpanTautanLanjutan'] as $method) {
            foreach (['tendik', 'staf', 'prodi', 'kaprodi'] as $role) {
                $this->assertTrue(AccessControl::canAccess('TracerStudiController', $method, [$role]), "{$method} untuk {$role}");
            }
            foreach (['fakultas', 'mahasiswa', 'alumni', 'dosen'] as $role) {
                $this->assertFalse(AccessControl::canAccess('TracerStudiController', $method, [$role]), "{$method} untuk {$role}");
            }
        }

        $this->assertTrue(AccessControl::menuVisible('tracer_studi_lanjutan', ['tendik']));
        $this->assertTrue(AccessControl::menuVisible('tracer_studi_lanjutan', ['prodi']));
        $this->assertFalse(AccessControl::menuVisible('tracer_studi_lanjutan', ['fakultas']));
    }

    public function testFormTautanTidakLagiAdaDiHalamanMahasiswaWisudawan(): void
    {
        $view = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/mahasiswa_wisudawan.php');

        $this->assertStringNotContainsString('formTautanTracerLanjutan', $view);
        $this->assertStringNotContainsString('name="tautan_tracer_lanjutan"', $view);
        $this->assertStringNotContainsString('btnAturTautanTracer', $view);
    }

    public function testSidebarStafDanProdiMemuatMenuTracerLanjutan(): void
    {
        foreach (['admin_tendik', 'prodi'] as $folder) {
            $sidebar = (string) file_get_contents(APPPATH . "Views/The-Graduate-Web/{$folder}/sidebar.php");
            $this->assertStringContainsString("'path'  => 'graduate/tracer_studi_lanjutan'", $sidebar, $folder);
        }
    }

    private function setActor(array $roles, int $akunId = 10): void
    {
        session()->set('user_session', [
            'id'       => $akunId,
            'akun_id'  => $akunId,
            'username' => 'penguji',
            'nama'     => 'Penguji',
            'roles'    => $roles,
        ]);
    }

    private function controller(array $post, ?string $referer = null): TracerStudiController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/tracer_studi_lanjutan/tautan'), null, new UserAgent());
        $request->setMethod('post');
        $request->setGlobal('post', $post);
        if ($referer !== null) {
            $request->setGlobal('server', ['HTTP_REFERER' => $referer]);
        }

        $controller = new TracerStudiController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function pageController(): TracerStudiController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/tracer_studi_lanjutan'), null, new UserAgent());
        $request->setMethod('get');

        $controller = new TracerStudiController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function tautanTersimpan(): ?string
    {
        return (new PengaturanGraduateModel())->getTautanTracerLanjutan();
    }

    private function barisPengaturan(): array
    {
        return (array) \Config\Database::connect()->table(self::TABLE)
            ->where('kunci', PengaturanGraduateModel::KEY_TAUTAN_TRACER_LANJUTAN)
            ->get()
            ->getRowArray();
    }

    private function flash(): array
    {
        return (array) (session()->getFlashdata('message') ?? []);
    }
}
