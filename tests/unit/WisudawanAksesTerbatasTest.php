<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PengambilanIjazahController;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use App\Filters\RbacFilter;
use App\Libraries\AccessControl;
use App\Libraries\GraduateInputValidator;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Router\Router;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;

/**
 * B-05c - Pembatasan akses Wisudawan (role alumni) di The Graduate.
 *
 * @internal
 */
final class WisudawanAksesTerbatasTest extends CIUnitTestCase
{
    private const NPM_SAYA = '2099000501';

    private const NPM_LAIN = '2099000502';

    /** Wisudawan: role alumni ditambahkan tanpa mencabut role mahasiswa. */
    private const ROLES_WISUDAWAN = ['alumni', 'mahasiswa'];

    /** @var string[] */
    private $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        \Config\Database::forge()->dropTable('pengambilan_ijazah', true);
        Services::resetSingle('router');
        Services::resetSingle('routes');
        session()->remove('user_session');
        session()->remove('active_side');

        parent::tearDown();
    }

    /**
     * @dataProvider halamanWisudawanProvider
     */
    public function testWisudawanDapatMembukaMenuMiliknya(string $method, string $uri): void
    {
        $this->setActor(self::ROLES_WISUDAWAN);

        $this->assertNull($this->jalankanFilter($method, $uri), "Wisudawan harus dapat membuka {$method} {$uri}");
    }

    public static function halamanWisudawanProvider(): array
    {
        return [
            'dasbor alumni'             => ['get', 'graduate/alumni'],
            'form pengambilan ijazah'   => ['get', 'graduate/pengambilan_ijazah'],
            'kirim pengambilan ijazah'  => ['post', 'graduate/pengambilan_ijazah'],
            'kirim (alias)'             => ['post', 'graduate/pengambilanIjazahSubmit'],
            'pratinjau berkas ijazah'   => ['get', 'graduate/pengambilan_ijazah/berkas/ijazah_x.pdf'],
            'data tambahan kontak'      => ['post', 'graduate/data_tambahan'],
            'profil'                    => ['get', 'graduate/profile'],
            'simpan profil'             => ['post', 'graduate/saveProfile'],
            'pilih portal'              => ['get', 'graduate/choose'],
            'pindah sisi'               => ['get', 'graduate/enter/thesis'],
            'pintu masuk graduate'      => ['get', 'graduate/index'],
        ];
    }

    /**
     * @dataProvider halamanTerlarangProvider
     */
    public function testHalamanLainDitolakDenganHalamanAksesDitolak(string $method, string $uri): void
    {
        $this->setActor(self::ROLES_WISUDAWAN);

        $res = $this->jalankanFilter($method, $uri);

        $this->assertInstanceOf(ResponseInterface::class, $res, "{$method} {$uri} harus ditolak");
        $this->assertSame(403, $res->getStatusCode());
        $this->assertStringContainsString('tidak tersedia untuk Wisudawan', (string) $res->getBody());
    }

    public static function halamanTerlarangProvider(): array
    {
        return [
            'dasbor mahasiswa'          => ['get', 'graduate/mahasiswa'],
            'tracer study awal'         => ['get', 'graduate/tracer_studi'],
            'kirim tracer study awal'   => ['post', 'graduate/tracer_studi'],
            'biodata wisuda'            => ['get', 'graduate/biodata_wisuda'],
            'kirim biodata'             => ['post', 'graduate/biodataWisudaSubmit'],
            'berkas wisuda'             => ['get', 'graduate/berkas_wisuda'],
            'unggah berkas wisuda'      => ['post', 'graduate/pendaftaranWisudaUploadBerkas'],
            'pratinjau berkas wisuda'   => ['get', 'graduate/berkas/view/berkas_x.pdf'],
            'skl (controller tanpa rbac)' => ['get', 'graduate/skl'],
            'kirim skl'                 => ['post', 'graduate/sklSubmit'],
            'unduh skl resmi'           => ['get', 'graduate/skl_download_resmi/1'],
            'pratinjau berkas skl'      => ['get', 'graduate/skl/preview/skl_x.pdf'],
            'dasbor staf'               => ['get', 'graduate/admin_tendik'],
            'calon wisudawan'           => ['get', 'graduate/calon_wisudawan'],
            'mahasiswa wisudawan'       => ['get', 'graduate/mahasiswa_wisudawan'],
            'verifikasi ijazah staf'    => ['get', 'graduate/pengambilan_ijazah_verifikasi'],
            'tracer study lanjutan staf' => ['get', 'graduate/tracer_studi_lanjutan'],
            'sk yudisium'               => ['get', 'graduate/sk_yudisium'],
            'route fallback graduate'   => ['get', 'graduate/berkas'],
            'notifikasi (khusus staf)'  => ['get', 'graduate/semua_notifikasi'],
        ];
    }

    public function testPenolakanUntukPermintaanJsonBerupa403Json(): void
    {
        $this->setActor(self::ROLES_WISUDAWAN);

        $res = $this->jalankanFilter('post', 'graduate/sklUploadBerkas', true);

        $this->assertSame(403, $res->getStatusCode());
        $this->assertSame(403, json_decode((string) $res->getBody(), true)['status'] ?? null);
    }

    public function testMahasiswaBiasaTidakTerkenaPembatasanWisudawan(): void
    {
        $this->setActor(['mahasiswa']);

        // SklController tidak terdaftar di RBAC; aksesnya diperiksa di controller sendiri.
        $this->assertNull($this->jalankanFilter('get', 'graduate/skl'));
        $this->assertNull($this->jalankanFilter('get', 'graduate/biodata_wisuda'));
        $this->assertNull($this->jalankanFilter('get', 'graduate/tracer_studi'));
    }

    public function testAlumniYangJugaStafTetapMemakaiAturanStaf(): void
    {
        $this->setActor(['tendik', 'alumni']);

        $this->assertFalse(AccessControl::isAlumniTerbatas(['tendik', 'alumni']));
        $this->assertNull($this->jalankanFilter('get', 'graduate/sk_yudisium'));
        $this->assertNull($this->jalankanFilter('get', 'graduate/calon_wisudawan'));
    }

    public function testDeteksiAlumniTerbatas(): void
    {
        $this->assertTrue(AccessControl::isAlumniTerbatas(['alumni']));
        $this->assertTrue(AccessControl::isAlumniTerbatas(['Alumni', 'Mahasiswa']));
        $this->assertFalse(AccessControl::isAlumniTerbatas(['mahasiswa']));
        $this->assertFalse(AccessControl::isAlumniTerbatas(['prodi', 'alumni']));
        $this->assertFalse(AccessControl::isAlumniTerbatas(['admin', 'alumni']));
    }

    public function testControllerLuarGraduateTidakTerpengaruh(): void
    {
        $this->assertFalse(AccessControl::isGraduateController('App\\Controllers\\Mahasiswa'));
        $this->assertTrue(AccessControl::isGraduateController('\\App\\Controllers\\TheGraduateWeb\\SklController'));
        $this->assertTrue(AccessControl::isGraduateController('graduate'));
    }

    public function testWisudawanTidakDapatMelihatBerkasIjazahWisudawanLain(): void
    {
        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';
        \Config\Database::forge()->dropTable('pengambilan_ijazah', true);
        \Config\Database::connect()->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $milikSaya = $this->buatBerkasIjazah(self::NPM_SAYA);
        $milikLain = $this->buatBerkasIjazah(self::NPM_LAIN);

        $this->setActor(self::ROLES_WISUDAWAN, self::NPM_SAYA);

        $resLain = $this->ijazahController()->previewBerkas($milikLain);
        $this->assertSame(403, $resLain->getStatusCode());
        $this->assertStringNotContainsString('%PDF-uji', (string) $resLain->getBody());

        $resSaya = $this->ijazahController()->previewBerkas($milikSaya);
        $this->assertSame(200, $resSaya->getStatusCode());
        $this->assertStringContainsString('%PDF-uji', (string) $resSaya->getBody());
    }

    /**
     * BUG-26 (uji di browser TC-25 jalur 25.2b): Prodi/Kaprodi tidak memiliki halaman verifikasi
     * pengambilan ijazah, sehingga tidak boleh membuka berkas pengambilan ijazah mahasiswa.
     */
    public function testProdiDanKaprodiTidakDapatMembukaBerkasPengambilanIjazah(): void
    {
        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';
        \Config\Database::forge()->dropTable('pengambilan_ijazah', true);
        \Config\Database::connect()->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $berkas = $this->buatBerkasIjazah(self::NPM_LAIN);

        foreach ([['kaprodi'], ['prodi']] as $roles) {
            $this->setActor($roles, '');
            $res = $this->ijazahController()->previewBerkas($berkas);
            $this->assertSame(403, $res->getStatusCode(), implode(',', $roles));
            $this->assertStringNotContainsString('%PDF-uji', (string) $res->getBody());
        }

        foreach ([['tendik'], ['staf'], ['admin'], ['fakultas']] as $roles) {
            $this->setActor($roles, '');
            $res = $this->ijazahController()->previewBerkas($berkas);
            $this->assertSame(200, $res->getStatusCode(), implode(',', $roles));
            $this->assertStringContainsString('%PDF-uji', (string) $res->getBody());
        }
    }

    public function testSidebarAlumniHanyaMenampilkanMenuMiliknya(): void
    {
        $sidebar = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/alumni/sidebar.php');

        $this->assertStringContainsString("graduate/pengambilan_ijazah", $sidebar);
        foreach (['graduate/skl', 'graduate/biodata_wisuda', 'graduate/berkas_wisuda', 'graduate/tracer_studi'] as $menu) {
            $this->assertStringNotContainsString("'{$menu}'", $sidebar, $menu);
        }
    }

    private function jalankanFilter(string $method, string $uri, bool $json = false)
    {
        $request = new class (new App(), new URI('http://localhost/' . $uri), 'php://input', new UserAgent()) extends IncomingRequest {
            public function isCLI(): bool
            {
                return false;
            }
        };
        $request->setMethod($method);
        if ($json) {
            $request->setHeader('Accept', 'application/json');
            $request->setHeader('X-Requested-With', 'XMLHttpRequest');
        }

        // CI 4.1: Config/Routes.php mendaftarkan rute ke koleksi shared Services::routes().
        Services::resetSingle('routes');
        require APPPATH . 'Config/Routes.php';
        $routes = Services::routes();
        $routes->setHTTPVerb(strtolower($method));

        $router = new Router($routes, $request);
        $router->handle($uri);
        Services::injectMock('router', $router);

        return (new RbacFilter())->before($request);
    }

    private function setActor(array $roles, string $npm = self::NPM_SAYA): void
    {
        session()->set('active_side', 'graduate');
        session()->set('user_session', [
            'id'       => 50,
            'akun_id'  => 50,
            'username' => 'wisudawan.uji',
            'nama'     => 'Wisudawan Uji',
            'npm'      => $npm,
            'roles'    => $roles,
        ]);
    }

    private function buatBerkasIjazah(string $npm): string
    {
        $dir = GraduateInputValidator::graduateUploadDir('ijazah');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $nama = 'ijazah_' . $npm . '_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($dir . $nama, '%PDF-uji ' . $npm);
        $this->tempFiles[] = $dir . $nama;

        \Config\Database::connect()->table('pengambilan_ijazah')->insert([
            'npm'                 => $npm,
            'nama'                => 'Wisudawan ' . $npm,
            'jenis_berkas'        => 'HARDCOVER_SKL',
            'file_berkas'         => $nama,
            'tanggal_pengambilan' => '2026-12-20',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Wisudawan ' . $npm,
            'status'              => 'MENUNGGU',
        ]);

        return $nama;
    }

    private function ijazahController(): PengambilanIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/pengambilan_ijazah/berkas'), null, new UserAgent());
        $request->setMethod('get');

        $controller = new PengambilanIjazahController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }
}
