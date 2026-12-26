<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\StatusIjazahController;
use App\Database\Migrations\CreateInfoPengambilanIjazahTable;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use App\Database\Migrations\CreateStatusIjazahTables;
use App\Libraries\AccessControl;
use App\Models\InfoPengambilanIjazahModel;
use App\Models\StatusIjazahModel;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * B-47 - Staf mencatat status ijazah (Belum Siap / Siap Diambil / Sudah Diambil).
 *
 * @internal
 */
final class StatusIjazahTest extends CIUnitTestCase
{
    private const NPM_LULUSAN       = '2099000471';
    private const NPM_LULUSAN_FORM  = '2099000472';
    private const NPM_BELUM_LULUSAN = '2099000473';

    private const PERIODE = '2025-2';

    private const TABLES = ['data_tambahan_mahasiswa', 'info_pengambilan_ijazah', 'riwayat_status_ijazah', 'status_ijazah', 'pengambilan_ijazah', 'pendaftaran_wisuda'];

    private $email;

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-06-150000_CreateStatusIjazahTables.php';
        require_once APPPATH . 'Database/Migrations/2026-12-16-200000_CreateInfoPengambilanIjazahTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $vc = static fn (int $len = 150): array => ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        $forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'npm'              => $vc(20),
            'nama'             => $vc(),
            'prodi'            => $vc(100),
            'kode_semester'    => $vc(20),
            'status_wisudawan' => $vc(30),
            'tanggal_wisuda'   => ['type' => 'DATE', 'null' => true],
            'email'            => $vc(),
        ]);
        $forge->addKey('id', true);
        $forge->createTable('pendaftaran_wisuda', true);

        $db = \Config\Database::connect();
        $db->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        (new CreateStatusIjazahTables(\Config\Database::forge()))->up();
        (new CreateInfoPengambilanIjazahTable(\Config\Database::forge()))->up();
        $db->resetDataCache();

        $db->table('pendaftaran_wisuda')->insertBatch([
            ['npm' => self::NPM_LULUSAN, 'nama' => 'Lulusan Tanpa Form', 'prodi' => 'Teknik Informatika', 'kode_semester' => self::PERIODE, 'status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20'],
            ['npm' => self::NPM_LULUSAN_FORM, 'nama' => 'Lulusan Form Disetujui', 'prodi' => 'Teknik Informatika', 'kode_semester' => self::PERIODE, 'status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20'],
            ['npm' => self::NPM_BELUM_LULUSAN, 'nama' => 'Belum Wisudawan', 'prodi' => 'Teknik Informatika', 'kode_semester' => self::PERIODE, 'status_wisudawan' => 'MENUNGGU', 'tanggal_wisuda' => null],
        ]);
        $this->buatForm(self::NPM_LULUSAN_FORM, 'DISETUJUI');
        $this->isiInfo(self::PERIODE, 'Loket Periode Lulusan');
        $this->email = $this->pasangEmailUji();
    }

    protected function tearDown(): void
    {
        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');
        \Config\Services::resetSingle('email');

        parent::tearDown();
    }

    public function testHalamanMenampilkanLulusanSajaDenganStatusAwalBelumSiap(): void
    {
        $this->setActor(['tendik']);

        $html = $this->controller('get')->index();

        $this->assertIsString($html);
        $this->assertStringContainsString(self::NPM_LULUSAN, $html);
        $this->assertStringContainsString(self::NPM_LULUSAN_FORM, $html);
        $this->assertStringNotContainsString(self::NPM_BELUM_LULUSAN, $html);
        $this->assertSame(2, substr_count($html, 'data-status-ijazah="BELUM_SIAP"'));
        $this->assertStringContainsString('action="' . base_url('graduate/status_ijazah') . '"', $html);
    }

    public function testStafMencatatStatusBesertaTanggalDanNamaPencatat(): void
    {
        $this->setActor(['tendik'], 'Staf Akademik');

        $res = $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame(base_url('graduate/status_ijazah'), $res->getHeaderLine('Location'));
        $this->assertSame('Status Ijazah Dicatat', session()->getFlashdata('message')['title'] ?? null);

        $status = $this->db()->table('status_ijazah')->where('npm', self::NPM_LULUSAN)->get()->getRowArray();
        $this->assertSame('SIAP_DIAMBIL', $status['status']);
        $this->assertSame('Staf Akademik', $status['dicatat_oleh_nama']);
        $this->assertSame(77, (int) $status['dicatat_oleh_id']);
        $this->assertNotEmpty($status['dicatat_pada']);

        $riwayat = $this->riwayat(self::NPM_LULUSAN);
        $this->assertCount(1, $riwayat);
        $this->assertNull($riwayat[0]['status_lama']);
        $this->assertSame('SIAP_DIAMBIL', $riwayat[0]['status_baru']);
        $this->assertSame('Staf Akademik', $riwayat[0]['dicatat_oleh_nama']);
        $this->assertEqualsWithDelta(time(), strtotime($riwayat[0]['dicatat_pada']), 60);
    }

    public function testSetiapPerubahanTercatatDiRiwayatDanTampilDiHalaman(): void
    {
        $this->setActor(['staf'], 'Staf Pertama');
        $this->simpan(self::NPM_LULUSAN_FORM, 'SIAP_DIAMBIL');
        $this->setActor(['admin'], 'Staf Kedua');
        $this->simpan(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL');

        $riwayat = $this->riwayat(self::NPM_LULUSAN_FORM);
        $this->assertCount(2, $riwayat);
        $this->assertSame(['SIAP_DIAMBIL', 'SUDAH_DIAMBIL'], array_column($riwayat, 'status_baru'));
        $this->assertSame([null, 'SIAP_DIAMBIL'], array_column($riwayat, 'status_lama'));
        $this->assertSame(['Staf Pertama', 'Staf Kedua'], array_column($riwayat, 'dicatat_oleh_nama'));

        $html = $this->controller('get')->index();
        $this->assertStringContainsString('data-status-ijazah="SUDAH_DIAMBIL"', $html);
        $this->assertStringContainsString('Staf Kedua', $html);
        $this->assertStringContainsString(esc('"oleh":"Staf Pertama"', 'attr'), $html);
    }

    public function testSudahDiambilDitolakBilaFormBelumDisetujui(): void
    {
        $this->setActor(['tendik']);

        foreach ([null, 'MENUNGGU', 'DITOLAK'] as $statusForm) {
            $this->db()->table('pengambilan_ijazah')->where('npm', self::NPM_LULUSAN)->delete();
            if ($statusForm !== null) {
                $this->buatForm(self::NPM_LULUSAN, $statusForm);
            }

            $this->simpan(self::NPM_LULUSAN, 'SUDAH_DIAMBIL');

            $this->assertSame('Form Pengambilan Belum Disetujui', session()->getFlashdata('message')['title'] ?? null, 'form: ' . var_export($statusForm, true));
        }

        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());
        $this->assertSame(0, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testSudahDiambilMemakaiFormTerbaru(): void
    {
        $this->setActor(['tendik']);
        // Form lama disetujui, lalu diajukan ulang dan kini ditolak: yang berlaku form terbaru.
        $this->buatForm(self::NPM_LULUSAN_FORM, 'DITOLAK');

        $this->simpan(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL');

        $this->assertSame('Form Pengambilan Belum Disetujui', session()->getFlashdata('message')['title'] ?? null);
    }

    public function testHanyaStafYangDapatMengubahStatus(): void
    {
        foreach ([['fakultas'], ['prodi'], ['kaprodi'], ['mahasiswa'], ['alumni', 'mahasiswa'], ['dosen']] as $roles) {
            $this->setActor($roles);

            $res = $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

            $this->assertNotInstanceOf(RedirectResponse::class, $res, implode(',', $roles));
            $this->assertSame(403, $res->getStatusCode(), implode(',', $roles));
            $this->assertFalse(AccessControl::canAccess('App\Controllers\TheGraduateWeb\StatusIjazahController', 'simpan', $roles), implode(',', $roles));
        }

        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());

        foreach ([['admin'], ['tendik'], ['staf']] as $roles) {
            $this->assertTrue(AccessControl::canAccess('App\Controllers\TheGraduateWeb\StatusIjazahController', 'simpan', $roles), implode(',', $roles));
        }
    }

    public function testFakultasHanyaMelihatTanpaFormUbah(): void
    {
        $this->setActor(['fakultas']);

        $html = $this->controller('get')->index();

        $this->assertStringContainsString(self::NPM_LULUSAN, $html);
        $this->assertStringNotContainsString('id="formStatusIjazah"', $html);
        $this->assertTrue(AccessControl::menuVisible('status_ijazah', ['fakultas']));
        $this->assertFalse(AccessControl::menuVisible('status_ijazah', ['prodi']));
        $this->assertFalse(AccessControl::alumniBolehAksesGraduate('App\Controllers\TheGraduateWeb\StatusIjazahController', 'index'));
    }

    public function testInputTidakValidDitolak(): void
    {
        $this->setActor(['tendik']);

        $this->simpan(self::NPM_LULUSAN, 'HILANG');
        $this->assertSame('Status Tidak Valid', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan(self::NPM_BELUM_LULUSAN, 'SIAP_DIAMBIL');
        $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan('', 'SIAP_DIAMBIL');
        $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null);

        // Lulusan tanpa catatan dianggap Belum Siap: memilih Belum Siap tidak menambah riwayat.
        $this->simpan(self::NPM_LULUSAN, 'BELUM_SIAP');
        $this->assertSame('Status Tidak Berubah', session()->getFlashdata('message')['title'] ?? null);

        $this->assertSame(0, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testInputAnehDitolakTanpaErrorDatabase(): void
    {
        $this->setActor(['tendik']);

        // Tanda kutip (percobaan SQL injection), NPM terlalu panjang, dan spasi saja.
        foreach (["' OR '1'='1", str_repeat('9', 25), '   '] as $npm) {
            $this->simpan($npm, 'SIAP_DIAMBIL');
            $this->assertSame('Lulusan Tidak Ditemukan', session()->getFlashdata('message')['title'] ?? null, 'npm: ' . $npm);
        }

        // Status kosong dan huruf kecil dengan spasi.
        $this->simpan(self::NPM_LULUSAN, '');
        $this->assertSame('Status Tidak Valid', session()->getFlashdata('message')['title'] ?? null);

        $this->simpan(self::NPM_LULUSAN, '  siap_diambil ');
        $this->assertSame('Status Ijazah Dicatat', session()->getFlashdata('message')['title'] ?? null);

        $this->assertSame(1, $this->db()->table('status_ijazah')->countAllResults());
        $this->assertSame(1, $this->db()->table('riwayat_status_ijazah')->countAllResults());
    }

    public function testStatusTidakBerubahBilaRiwayatGagalDisimpan(): void
    {
        $this->setActor(['tendik']);
        $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        // Tabel riwayat hilang: penyimpanan riwayat gagal, status utama harus ikut dibatalkan.
        \Config\Database::forge()->dropTable('riwayat_status_ijazah', true);

        try {
            (new StatusIjazahModel())->ubahStatus(self::NPM_LULUSAN, 'BELUM_SIAP', 77, 'Petugas Uji');
            $this->fail('ubahStatus seharusnya melempar RuntimeException.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Transaksi status ijazah gagal untuk NPM ' . self::NPM_LULUSAN, $e->getMessage());
        }

        $status = $this->db()->table('status_ijazah')->where('npm', self::NPM_LULUSAN)->get()->getRowArray();
        $this->assertSame('SIAP_DIAMBIL', $status['status']);
    }

    public function testStafDapatMenginputDanMemperbaruiInfoPengambilanPerPeriode(): void
    {
        $this->assertTrue(AccessControl::canAccess('StatusIjazahController', 'simpanInfoPengambilan', ['tendik']));
        $this->assertTrue(AccessControl::canAccess('StatusIjazahController', 'simpanInfoPengambilan', ['staf']));
        $this->assertFalse(AccessControl::canAccess('StatusIjazahController', 'simpanInfoPengambilan', ['fakultas']));
        $this->assertFalse(AccessControl::canAccess('StatusIjazahController', 'simpanInfoPengambilan', ['mahasiswa']));

        $this->setActor(['tendik'], 'Staf Akademik');

        // Input awal periode 2026-1
        $res = $this->controller('post', [
            'kode_semester'      => '2026-1',
            'lokasi'             => 'Ruang Akademik Lantai 2',
            'jadwal_pengambilan' => 'Senin - Jumat, 09.00 - 15.00 WIB',
            'dokumen_dibawa'     => "1. KTP Asli\n2. SKL Asli",
        ])->simpanInfoPengambilan();

        $this->assertInstanceOf(RedirectResponse::class, $res);
        $row = (new InfoPengambilanIjazahModel())->getByKodeSemester('2026-1');
        $this->assertIsArray($row);
        $this->assertSame('Ruang Akademik Lantai 2', $row['lokasi']);
        $this->assertSame('Senin - Jumat, 09.00 - 15.00 WIB', $row['jadwal_pengambilan']);
        $this->assertStringContainsString('SKL Asli', $row['dokumen_dibawa']);

        // Perbarui periode yang sama
        $this->controller('post', [
            'kode_semester'      => '2026-1',
            'lokasi'             => 'Loket Akademik Lantai 3',
            'jadwal_pengambilan' => 'Senin - Kamis, 10.00 - 14.00 WIB',
            'dokumen_dibawa'     => 'KTP Asli dan Berkas SKL',
        ])->simpanInfoPengambilan();

        $updated = (new InfoPengambilanIjazahModel())->getByKodeSemester('2026-1');
        $this->assertSame('Loket Akademik Lantai 3', $updated['lokasi']);
        $this->assertSame('Senin - Kamis, 10.00 - 14.00 WIB', $updated['jadwal_pengambilan']);
        $this->assertSame('KTP Asli dan Berkas SKL', $updated['dokumen_dibawa']);
    }

    public function testEmailNotifikasiIjazahSiapDiambilMemuatLokasiJadwalDanDokumen(): void
    {
        $html = view('emails/notifikasi_ijazah_siap_diambil', [
            'nama'               => 'Fajar Nugroho',
            'npm'                => self::NPM_LULUSAN,
            'prodi'              => 'Teknik Informatika',
            'periode_label'      => 'Semester Ganjil 2026/2027',
            'tgl_notifikasi'     => '16 December 2026',
            'lokasi'             => 'Loket Akademik Lantai 3',
            'jadwal_pengambilan' => 'Senin - Jumat, 09.00 - 15.00 WIB',
            'dokumen_dibawa'     => "1. KTP Asli\n2. Berkas SKL Asli",
        ]);

        $this->assertStringContainsString('Ijazah Anda Sudah Siap Diambil', $html);
        $this->assertStringContainsString('Loket Akademik Lantai 3', $html);
        $this->assertStringContainsString('Senin - Jumat, 09.00 - 15.00 WIB', $html);
        $this->assertStringContainsString('Berkas SKL Asli', $html);
        $this->assertStringContainsString('Semester Ganjil 2026/2027', $html);

        // T-42: Kasus info periode belum diisi -> template tetap tampil dengan teks fallback tanpa error
        $htmlKosong = view('emails/notifikasi_ijazah_siap_diambil', [
            'nama'               => 'Fajar Nugroho',
            'npm'                => self::NPM_LULUSAN,
            'prodi'              => 'Teknik Informatika',
            'periode_label'      => '-',
            'tgl_notifikasi'     => '16 December 2026',
            'lokasi'             => '',
            'jadwal_pengambilan' => '',
            'dokumen_dibawa'     => '',
        ]);
        $this->assertStringContainsString('Ijazah Anda Sudah Siap Diambil', $htmlKosong);
        $this->assertStringContainsString('Silakan konfirmasi ke Bagian Akademik', $htmlKosong);
        $this->assertStringContainsString('Sesuai jam layanan Bagian Akademik', $htmlKosong);
    }

    public function testSiapDiambilMengirimEmailSesuaiPeriodeLulusanKeGmailDataTambahan(): void
    {
        $this->isiInfo('2026-1', 'Loket Periode Lain');
        $this->isiEmail('wisuda@example.test');
        $forge = \Config\Database::forge();
        $forge->addField(['npm' => ['type' => 'VARCHAR', 'constraint' => 20], 'email' => ['type' => 'VARCHAR', 'constraint' => 150]]);
        $forge->createTable('data_tambahan_mahasiswa');
        $this->db()->resetDataCache();
        $this->db()->table('data_tambahan_mahasiswa')->insert(['npm' => self::NPM_LULUSAN, 'email' => 'tambahan@example.test']);

        $this->setActor(['tendik']);
        $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        $this->assertCount(1, $this->email->terkirim);
        $this->assertSame('tambahan@example.test', $this->email->terkirim[0]['ke']);
        $isi = $this->email->terkirim[0]['isi'];
        $this->assertStringContainsString('Loket Periode Lulusan', $isi);
        $this->assertStringContainsString('Jadwal ' . self::PERIODE, $isi);
        $this->assertStringContainsString('Dokumen ' . self::PERIODE, $isi);
        $this->assertStringNotContainsString('Loket Periode Lain', $isi);
        $this->assertStringContainsString('telah dikirim ke tambahan@example.test', session()->getFlashdata('message')['text']);
    }

    public function testSiapDiambilDitolakBilaInfoPeriodeLulusanBelumDiisi(): void
    {
        // Info periode lain tersedia, tetapi tidak boleh dipakai untuk lulusan periode ini.
        $this->db()->table('info_pengambilan_ijazah')->where('kode_semester', self::PERIODE)->delete();
        $this->isiInfo('2026-1', 'Loket Periode Lain');
        $this->isiEmail('wisuda@example.test');

        $this->setActor(['tendik']);
        $res = $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        $this->assertSame('Info Pengambilan Belum Diisi', session()->getFlashdata('message')['title']);
        $this->assertStringContainsString('periode=' . self::PERIODE, $res->getHeaderLine('Location'));
        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());
        $this->assertSame([], $this->riwayat(self::NPM_LULUSAN));
        $this->assertSame([], $this->email->terkirim);
    }

    public function testSiapDiambilDitolakBilaPeriodeLulusanKosong(): void
    {
        $this->db()->table('pendaftaran_wisuda')->where('npm', self::NPM_LULUSAN)->update(['kode_semester' => null]);

        $this->setActor(['tendik']);
        $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');

        $this->assertSame('Periode Lulusan Belum Tercatat', session()->getFlashdata('message')['title']);
        $this->assertSame(0, $this->db()->table('status_ijazah')->countAllResults());
    }

    public function testStafDiberiTahuBilaEmailTidakDitemukanAtauGagalDikirim(): void
    {
        $this->setActor(['tendik']);

        $this->simpan(self::NPM_LULUSAN, 'SIAP_DIAMBIL');
        $this->assertStringContainsString('Email mahasiswa tidak ditemukan', session()->getFlashdata('message')['text']);
        $this->assertSame([], $this->email->terkirim);

        $this->isiEmail('wisuda@example.test');
        $this->pasangEmailUji(false);
        $this->simpan(self::NPM_LULUSAN_FORM, 'SIAP_DIAMBIL');
        $this->assertStringContainsString('gagal dikirim', session()->getFlashdata('message')['text']);

        // Status tetap tersimpan walau email tidak sampai.
        $this->assertSame(2, $this->db()->table('status_ijazah')->where('status', 'SIAP_DIAMBIL')->countAllResults());
    }

    public function testStatusSelainSiapDiambilTidakMengirimEmail(): void
    {
        $this->isiEmail('wisuda@example.test');
        $this->setActor(['tendik']);
        $this->simpan(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL');

        $this->assertSame('SUDAH_DIAMBIL', $this->db()->table('status_ijazah')->get()->getRowArray()['status']);
        $this->assertSame([], $this->email->terkirim);
    }

    public function testRekapDapatDifilterPerPeriodeDanStatus(): void
    {
        $this->siapkanRekap();
        $this->setActor(['tendik']);

        $data = $this->dataRekap(['semester' => self::PERIODE]);
        $this->assertSame(['total' => 3, 'BELUM_SIAP' => 1, 'SIAP_DIAMBIL' => 1, 'SUDAH_DIAMBIL' => 1], $data['stats']);
        $this->assertCount(3, $data['lulusanList']);
        $this->assertSame([self::PERIODE], array_keys($data['rekapPeriode']));

        // Filter status menyaring daftar, tetapi jumlah per status tetap untuk seluruh periode.
        $data = $this->dataRekap(['semester' => self::PERIODE, 'status' => 'SUDAH_DIAMBIL']);
        $this->assertSame([self::NPM_LULUSAN_FORM], array_column($data['lulusanList'], 'npm'));
        $this->assertSame(3, $data['stats']['total']);

        // "Belum Diambil" = Belum Siap + Siap Diambil.
        $this->assertCount(2, $this->dataRekap(['semester' => self::PERIODE, 'status' => 'BELUM_DIAMBIL'])['lulusanList']);

        // Periode tak dikenal dianggap tanpa filter: semua periode, terbaru lebih dulu.
        $data = $this->dataRekap(['semester' => "x' OR 1=1"]);
        $this->assertSame('ALL', $data['filterSemester']);
        $this->assertSame(['2026-1', self::PERIODE], array_keys($data['rekapPeriode']));
        $this->assertSame(4, $data['stats']['total']);
    }

    public function testHalamanMenampilkanRekapDanTombolEksporSesuaiFilter(): void
    {
        $this->siapkanRekap();
        $this->setActor(['tendik']);

        $html = $this->controller('get', [], ['semester' => self::PERIODE, 'status' => 'BELUM_DIAMBIL'])->index();

        $this->assertStringContainsString('id="tabelRekapPeriode"', $html);
        $this->assertStringContainsString('Semester Genap 2025/2026', $html);
        $this->assertStringContainsString('status_ijazah/ekspor?semester=' . self::PERIODE . '&amp;status=BELUM_DIAMBIL', $html);
    }

    public function testEksporRekapMenghasilkanBerkasXlsx(): void
    {
        $this->siapkanRekap();
        $this->setActor(['tendik']);

        $res = $this->controller('get', [], ['semester' => self::PERIODE])->eksporRekap();

        $this->assertStringContainsString('spreadsheetml.sheet', $res->getHeaderLine('Content-Type'));
        $this->assertMatchesRegularExpression('/Rekap_Ijazah_2025-2_\d{8}_\d{6}\.xlsx/', $res->getHeaderLine('Content-Disposition'));
        $this->assertStringStartsWith('PK', $res->getBody());
    }

    public function testIsiExcelRekapDanDaftarLulusan(): void
    {
        $excel = (new \App\Libraries\RekapIjazahExcel())->buat(
            [self::PERIODE => ['label' => 'Semester Genap 2025/2026', 'BELUM_SIAP' => 1, 'SIAP_DIAMBIL' => 2, 'SUDAH_DIAMBIL' => 3, 'total' => 6]],
            [[
                'npm' => '0123010099', 'nama' => '=1+1', 'prodi' => 'Teknik Informatika', 'kode_semester' => self::PERIODE,
                'tanggal_wisuda' => '2026-12-20', 'status_form' => '', 'status_ijazah' => 'SIAP_DIAMBIL',
                'dicatat_oleh_nama' => 'Staf', 'dicatat_pada' => '2026-12-17 10:00:00',
            ]],
            ['Periode' => 'Semester Genap 2025/2026']
        );

        $rekap = $excel->getSheetByName('Rekap per Periode')->toArray();
        $this->assertSame(['Periode', 'Belum Siap', 'Siap Diambil', 'Sudah Diambil', 'Total'], $rekap[3]);
        $this->assertEquals(['Semester Genap 2025/2026', 1, 2, 3, 6], $rekap[4]);
        $this->assertEquals(['Total', 1, 2, 3, 6], $rekap[5]);

        // Nol di depan NPM tetap utuh dan teks "=1+1" tidak menjadi rumus.
        $daftar = $excel->getSheetByName('Daftar Lulusan');
        $this->assertSame('0123010099', $daftar->getCell('B5')->getValue());
        $this->assertSame('=1+1', $daftar->getCell('C5')->getValue());
        $this->assertSame('s', $daftar->getCell('C5')->getDataType());
        $this->assertSame('Siap Diambil', $daftar->getCell('H5')->getValue());
    }

    public function testEksporRekapDitolakBilaKosongAtauBukanStaf(): void
    {
        $this->assertTrue(AccessControl::canAccess('StatusIjazahController', 'eksporRekap', ['tendik']));
        $this->assertFalse(AccessControl::canAccess('StatusIjazahController', 'eksporRekap', ['mahasiswa']));

        $this->setActor(['mahasiswa']);
        $this->assertSame(403, $this->controller('get')->eksporRekap()->getStatusCode());

        $this->setActor(['tendik']);
        $res = $this->controller('get', [], ['cari' => 'tidak ada'])->eksporRekap();
        $this->assertInstanceOf(RedirectResponse::class, $res);
        $this->assertSame('Tidak Ada Data', session()->getFlashdata('message')['title']);
    }

    /** Periode 2025-2: satu lulusan untuk tiap status. Periode 2026-1: satu Belum Siap. */
    private function siapkanRekap(): void
    {
        $this->db()->table('pendaftaran_wisuda')->insertBatch([
            ['npm' => '2099000474', 'nama' => 'Lulusan Siap', 'prodi' => 'Teknik Informatika', 'kode_semester' => self::PERIODE, 'status_wisudawan' => 'DISETUJUI'],
            ['npm' => '2099000475', 'nama' => 'Lulusan Periode Lain', 'prodi' => 'Teknik Informatika', 'kode_semester' => '2026-1', 'status_wisudawan' => 'DISETUJUI'],
        ]);
        $model = new StatusIjazahModel();
        $model->ubahStatus('2099000474', 'SIAP_DIAMBIL', 77, 'Petugas Uji');
        $model->ubahStatus(self::NPM_LULUSAN_FORM, 'SUDAH_DIAMBIL', 77, 'Petugas Uji');
    }

    /** Jalankan index() lalu ambil data yang dikirim ke view. */
    private function dataRekap(array $get): array
    {
        $this->controller('get', [], $get)->index();

        return service('renderer')->getData();
    }

    private function isiInfo(string $periode, string $lokasi): void
    {
        (new InfoPengambilanIjazahModel())->simpanPeriode($periode, $lokasi, 'Jadwal ' . $periode, 'Dokumen ' . $periode, 77, 'Petugas Uji');
    }

    private function isiEmail(string $email): void
    {
        $this->db()->table('pendaftaran_wisuda')->where('status_wisudawan', 'DISETUJUI')->update(['email' => $email]);
    }

    /** Ganti layanan email dengan pencatat, agar tidak ada email sungguhan yang terkirim. */
    private function pasangEmailUji(bool $berhasil = true): object
    {
        $mock = new class ($berhasil) extends \CodeIgniter\Email\Email {
            public $terkirim = [];
            private $berhasil;

            public function __construct(bool $berhasil)
            {
                parent::__construct(['protocol' => 'smtp', 'mailType' => 'html']);
                $this->berhasil = $berhasil;
            }

            public function send($autoClear = true)
            {
                $this->terkirim[] = ['ke' => implode(',', (array) $this->recipients), 'isi' => $this->body];

                return $this->berhasil;
            }
        };
        \Config\Services::injectMock('email', $mock);

        return $mock;
    }

    private function simpan(string $npm, string $status)
    {
        return $this->controller('post', ['npm' => $npm, 'status' => $status])->simpan();
    }

    private function controller(string $method, array $post = [], array $get = []): StatusIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/status_ijazah'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);
        $request->setGlobal('get', $get);

        $controller = new StatusIjazahController();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller;
    }

    private function setActor(array $roles, string $nama = 'Petugas Uji'): void
    {
        session()->set('user_session', [
            'id'       => 77,
            'akun_id'  => 77,
            'username' => 'petugas.uji',
            'nama'     => $nama,
            'npm'      => in_array('mahasiswa', $roles, true) ? self::NPM_LULUSAN : null,
            'roles'    => $roles,
        ]);
    }

    private function buatForm(string $npm, string $status): void
    {
        $this->db()->table('pengambilan_ijazah')->insert([
            'npm'                 => $npm,
            'nama'                => 'Lulusan',
            'jenis_berkas'        => 'SKL',
            'file_berkas'         => 'ijazah_' . $npm . '.pdf',
            'tanggal_pengambilan' => '2026-12-22',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Lulusan',
            'status'              => $status,
        ]);
    }

    private function riwayat(string $npm): array
    {
        return $this->db()->table('riwayat_status_ijazah')->where('npm', $npm)->orderBy('id', 'ASC')->get()->getResultArray();
    }

    private function db()
    {
        return \Config\Database::connect();
    }
}
