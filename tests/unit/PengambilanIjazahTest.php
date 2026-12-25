<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PengambilanIjazahController;
use App\Database\Migrations\CreatePengambilanIjazahTable;
use App\Libraries\AccessControl;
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
 * B-42 - Form pengambilan ijazah khusus mahasiswa berstatus wisudawan.
 *
 * @internal
 */
final class PengambilanIjazahTest extends CIUnitTestCase
{
    private const NPM = '2099000420';

    private const TABLES = [
        'pengambilan_ijazah',
        'pendaftaran_wisuda',
        'mahasiswa_terplot_sk_yudisium',
        'jawaban_tracer_studi_awal',
    ];

    /** @var string[] */
    private $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-03-180000_CreatePengambilanIjazahTable.php';

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }

        $id = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
        $vc = static function (int $len = 150): array {
            return ['type' => 'VARCHAR', 'constraint' => $len, 'null' => true];
        };
        $dt = ['type' => 'DATETIME', 'null' => true];

        $this->buatTabel('pendaftaran_wisuda', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'prodi' => $vc(100), 'kode_semester' => $vc(20),
            'status_biodata' => $vc(20), 'status_berkas' => $vc(20), 'status_verifikasi' => $vc(20),
            'status_wisudawan' => $vc(30), 'tanggal_wisuda' => ['type' => 'DATE', 'null' => true],
            'tgl_approval_wisudawan' => $dt, 'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('mahasiswa_terplot_sk_yudisium', [
            'id' => $id, 'npm' => $vc(20), 'nama' => $vc(), 'kode_semester' => $vc(20),
            'created_at' => $dt, 'updated_at' => $dt,
        ]);
        $this->buatTabel('jawaban_tracer_studi_awal', [
            'id' => $id, 'npm' => $vc(20),
        ]);
        \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium')->insert([
            'npm' => self::NPM, 'nama' => 'Fajar Nugroho', 'kode_semester' => '2026-2',
        ]);
        \Config\Database::connect()->table('jawaban_tracer_studi_awal')->insert([
            'npm' => self::NPM,
        ]);
        \Config\Database::connect()->resetDataCache();
        (new CreatePengambilanIjazahTable(\Config\Database::forge()))->up();
        \Config\Database::connect()->resetDataCache();

        $this->tempFiles = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $db = \Config\Database::connect();
        if ($db->tableExists('pengambilan_ijazah')) {
            foreach ($db->table('pengambilan_ijazah')->get()->getResultArray() as $row) {
                if (! empty($row['file_berkas'])) {
                    GraduateInputValidator::deleteGraduateUploadFiles('ijazah', (string) $row['file_berkas']);
                }
            }
        }

        $forge = \Config\Database::forge();
        foreach (self::TABLES as $table) {
            $forge->dropTable($table, true);
        }
        session()->remove('user_session');
        \Config\Services::resetSingle('email');

        parent::tearDown();
    }

    public function testHanyaMahasiswaBerstatusWisudawanYangDapatMembukaForm(): void
    {
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'index', ['mahasiswa']));
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'index', ['alumni']));
        $this->assertFalse(AccessControl::canAccess('PengambilanIjazahController', 'index', ['dosen']));

        // Mahasiswa baru calon wisudawan (status_berkas DISETUJUI, tapi status_wisudawan masih MENUNGGU)
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Fajar Nugroho',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-2',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'MENUNGGU',
        ]);
        $this->setMahasiswaSession(['mahasiswa']);

        $htmlBlocked = $this->controller('get', [])->index();
        $this->assertIsString($htmlBlocked);
        $this->assertStringContainsString('Pengambilan Ijazah Belum Dapat Diakses', $htmlBlocked);
        $this->assertStringNotContainsString('id="formPengambilanIjazah"', $htmlBlocked);

        // Setelah status_wisudawan = DISETUJUI (B-36) -> form terbuka
        \Config\Database::connect()->table('pendaftaran_wisuda')
            ->where('npm', self::NPM)
            ->update(['status_wisudawan' => 'DISETUJUI', 'tanggal_wisuda' => '2026-12-20']);

        $htmlOpen = $this->controller('get', [])->index();
        $this->assertIsString($htmlOpen);
        $this->assertStringContainsString('id="formPengambilanIjazah"', $htmlOpen);
        $this->assertStringContainsString('name="file_berkas"', $htmlOpen);
        $this->assertStringContainsString('Unggah Berkas SKL', $htmlOpen);
        $this->assertStringNotContainsString('Hardcover', $htmlOpen);
        $this->assertStringContainsString('name="tanggal_pengambilan"', $htmlOpen);
        $this->assertStringContainsString('name="nama_penerima"', $htmlOpen);
    }

    public function testDataWajibHarusTerisiSebelumFormDapatDikirim(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['mahasiswa', 'alumni']);

        // 1. Tanggal pengambilan kosong -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'SKL',
            'tanggal_pengambilan' => '',
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ])->submit();
        $this->assertSame('Tanggal Pengambilan Tidak Valid', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());

        // 2. Perwakilan tanpa nama penerima -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'SKL',
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'PERWAKILAN',
            'nama_penerima'       => '   ',
        ])->submit();
        $this->assertSame('Nama Penerima Wajib Diisi', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());

        // 3. Tanpa unggahan berkas -> ditolak
        $this->controller('post', [
            'jenis_berkas'        => 'SKL',
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ])->submit();
        $this->assertSame('Berkas Wajib Diunggah', session()->getFlashdata('message')['title'] ?? null);
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());
    }

    public function testBerkasSklSalahFormatAtauMelebihi5MbDitolak(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['alumni']);

        $pdfValid = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $kasus = [
            'berkas .exe'                      => [$this->buatUpload("MZ\x90\x00\x03\x00\x00\x00" . str_repeat("\x00", 64), 'skl.exe'), 'Format file tidak diizinkan'],
            'berkas .docx'                     => [$this->buatUpload('dokumen biasa', 'skl.docx'), 'Format file tidak diizinkan'],
            'kode PHP disamarkan sebagai .pdf' => [$this->buatUpload("<?php echo 'x'; ?>", 'skl.pdf'), 'Isi berkas tidak sesuai dengan format pdf'],
            'PDF 6 MB'                         => [$this->buatUpload($pdfValid . str_repeat('0', 6 * 1024 * 1024), 'skl_besar.pdf'), 'melebihi batas maksimal (5.0 MB)'],
        ];

        foreach ($kasus as $nama => [$berkas, $pesan]) {
            $this->controller('post', [
                'tanggal_pengambilan' => $this->tanggalDepan(3),
                'jenis_penerima'      => 'DIRI_SENDIRI',
                'nama_penerima'       => 'Fajar Nugroho',
            ], $berkas)->submit();

            $flash = session()->getFlashdata('message');
            $this->assertSame('Berkas Ditolak', $flash['title'] ?? null, $nama);
            $this->assertStringContainsString($pesan, (string) ($flash['text'] ?? ''), $nama);
            $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults(), $nama);
        }

        // Pembanding: PDF valid di bawah 5 MB diterima.
        $this->controller('post', [
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ], $this->buatUpload($pdfValid, 'skl.pdf'))->submit();
        $this->assertSame(1, \Config\Database::connect()->table('pengambilan_ijazah')->countAllResults());
    }

    public function testFormTidakDapatDikirimUlangSaatMenungguAtauDisetujui(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['alumni']);
        $db = \Config\Database::connect();
        $isian = [
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ];

        $this->controller('post', $isian, $this->createDummyPdfUpload())->submit();
        $awal = $db->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $awal['status']);

        foreach (['MENUNGGU', 'DISETUJUI'] as $status) {
            $db->table('pengambilan_ijazah')->where('id', $awal['id'])->update(['status' => $status]);

            $this->controller('post', array_merge($isian, [
                'tanggal_pengambilan' => $this->tanggalDepan(21),
                'jenis_penerima'      => 'PERWAKILAN',
                'nama_penerima'       => 'Ibu Siti Aminah',
            ]), $this->createDummyPdfUpload())->submit();

            $this->assertSame('Form Sudah Dikirim', session()->getFlashdata('message')['title'] ?? null, $status);
            $rows = $db->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getResultArray();
            $this->assertCount(1, $rows, $status);
            $this->assertSame($status, $rows[0]['status']);
            $this->assertSame($this->tanggalDepan(3), $rows[0]['tanggal_pengambilan'], $status);
            $this->assertSame('Fajar Nugroho', $rows[0]['nama_penerima'], $status);
            $this->assertSame($awal['file_berkas'], $rows[0]['file_berkas'], $status);
        }
    }

    public function testSubmitFormValidMenyimpanBerkasDanStatusMenjadiMenungguVerifikasiStaf(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['alumni']);

        $uploadedFile = $this->createDummyPdfUpload();

        $this->controller('post', [
            'jenis_berkas'        => 'SKL',
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'PERWAKILAN',
            'nama_penerima'       => 'Bapak Budi Santoso',
            'hubungan_penerima'   => 'Orang Tua',
        ], $uploadedFile)->submit();

        $row = \Config\Database::connect()->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row);
        $this->assertSame('MENUNGGU', $row['status']);
        $this->assertSame('SKL', $row['jenis_berkas']);
        $this->assertSame($this->tanggalDepan(3), $row['tanggal_pengambilan']);
        $this->assertSame('PERWAKILAN', $row['jenis_penerima']);
        $this->assertSame('Bapak Budi Santoso', $row['nama_penerima']);
        $this->assertSame('Orang Tua', $row['hubungan_penerima']);
        $this->assertNotEmpty($row['file_berkas']);

        $resolvedPath = GraduateInputValidator::resolveGraduateUploadPath('ijazah', (string) $row['file_berkas']);
        $this->assertNotNull($resolvedPath, 'Berkas SKL harus tersimpan aman di WRITEPATH');

        // Saat dibuka ulang, halaman menampilkan status "Menunggu Verifikasi Staf"
        $htmlAfter = $this->controller('get', [])->index();
        $this->assertIsString($htmlAfter);
        $this->assertStringContainsString('Menunggu Verifikasi Staf', $htmlAfter);
        $this->assertStringContainsString('Bapak Budi Santoso', $htmlAfter);
    }

    public function testStafMelihatDanMemverifikasiFormPengambilanIjazah(): void
    {
        // RBAC B-46a
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'indexVerifikasi', ['tendik']));
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'verifikasi', ['tendik']));
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'verifikasi', ['staf']));
        $this->assertTrue(AccessControl::canAccess('PengambilanIjazahController', 'verifikasi', ['admin']));
        $this->assertFalse(AccessControl::canAccess('PengambilanIjazahController', 'verifikasi', ['mahasiswa']));
        $this->assertFalse(AccessControl::canAccess('PengambilanIjazahController', 'verifikasi', ['dosen']));

        // Seed wisudawan & pengajuan masuk (status MENUNGGU)
        $this->seedWisudawan();
        $this->setMahasiswaSession(['mahasiswa']);
        $uploadedFile = $this->createDummyPdfUpload();
        $this->controller('post', [
            'tanggal_pengambilan' => $this->tanggalDepan(3),
            'jenis_penerima'      => 'PERWAKILAN',
            'nama_penerima'       => 'Ibu Siti Aminah',
            'hubungan_penerima'   => 'Ibu Kandung',
        ], $uploadedFile)->submit();

        $row = \Config\Database::connect()->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row);
        $id = (int) $row['id'];
        $this->assertSame('MENUNGGU', $row['status']);

        // Mahasiswa tidak boleh mengakses verifikasi staf
        $respForbidden = $this->controller('post', ['id' => $id, 'aksi' => 'DISETUJUI'])->verifikasi();
        $this->assertSame(403, $respForbidden->getStatusCode());

        // Login sebagai Staf (tendik) -> lihat daftar form masuk beserta detail & berkas
        session()->set('user_session', [
            'id'       => 'TENDIK01',
            'username' => 'ten.dik',
            'nama'     => 'Staf Akademik YARSI',
            'roles'    => ['tendik'],
        ]);

        $htmlList = $this->controller('get', [])->indexVerifikasi();
        $this->assertIsString($htmlList);
        $this->assertStringContainsString('Verifikasi Pengambilan Ijazah', $htmlList);
        $this->assertStringContainsString('Fajar Nugroho', $htmlList);
        $this->assertStringContainsString('Ibu Siti Aminah', $htmlList);
        $this->assertStringContainsString((string) $row['file_berkas'], $htmlList);

        // AC 3: Tolak tanpa alasan penolakan -> harus ditolak validasi, status tetap MENUNGGU
        $this->controller('post', [
            'id'           => $id,
            'aksi'         => 'DITOLAK',
            'catatan_staf' => '   ',
        ])->verifikasi();

        $stillPending = \Config\Database::connect()->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $stillPending['status']);
        $flashWarn = session()->getFlashdata('message');
        $this->assertSame('warning', $flashWarn['icon'] ?? null);

        // AC 2 & 3: Tolak dengan alasan penolakan -> status DITOLAK & catatan tersimpan
        $this->controller('post', [
            'id'           => $id,
            'aksi'         => 'DITOLAK',
            'catatan_staf' => 'Scan berkas SKL kurang jelas, mohon unggah ulang.',
        ])->verifikasi();

        $rejected = \Config\Database::connect()->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('DITOLAK', $rejected['status']);
        $this->assertSame('Scan berkas SKL kurang jelas, mohon unggah ulang.', $rejected['catatan_staf']);
        $this->assertSame('Staf Akademik YARSI', $rejected['diverifikasi_oleh']);
        $this->assertNotEmpty($rejected['diverifikasi_pada']);

        // Di sisi mahasiswa, status Ditolak & catatan staf tampil + form bisa diisi ulang (B-46c)
        $this->setMahasiswaSession(['mahasiswa']);
        $htmlMhsRejected = $this->controller('get', [])->index();
        $this->assertIsString($htmlMhsRejected);
        $this->assertStringContainsString('Scan berkas SKL kurang jelas, mohon unggah ulang.', $htmlMhsRejected);
        $this->assertStringContainsString('id="formPengambilanIjazah"', $htmlMhsRejected);
        $this->assertStringContainsString('Kirim Ulang Form Pengambilan Ijazah', $htmlMhsRejected);

        // AC B-46c: Mahasiswa memperbaiki form & mengirim ulang -> status kembali MENUNGGU & muncul di antrean Staf
        $reuploadFile = $this->createDummyPdfUpload();
        $this->controller('post', [
            'tanggal_pengambilan' => $this->tanggalDepan(5),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ], $reuploadFile)->submit();

        $resubmitted = \Config\Database::connect()->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('MENUNGGU', $resubmitted['status']);
        $this->assertNull($resubmitted['catatan_staf']);
        $this->assertNull($resubmitted['diverifikasi_oleh']);
        $this->assertNull($resubmitted['diverifikasi_pada']);
        $this->assertSame($this->tanggalDepan(5), $resubmitted['tanggal_pengambilan']);
        $this->assertSame('DIRI_SENDIRI', $resubmitted['jenis_penerima']);

        // Di sisi mahasiswa tampil kembali "Menunggu Verifikasi Staf"
        $htmlMhsResubmitted = $this->controller('get', [])->index();
        $this->assertIsString($htmlMhsResubmitted);
        $this->assertStringContainsString('Menunggu Verifikasi Staf', $htmlMhsResubmitted);

        // Muncul kembali di daftar Staf (B-46a) & Staf menyetujui form -> status DISETUJUI
        session()->set('user_session', [
            'id'       => 'TENDIK01',
            'username' => 'ten.dik',
            'nama'     => 'Staf Akademik YARSI',
            'roles'    => ['tendik'],
        ]);
        $htmlStaffAgain = $this->controller('get', [])->indexVerifikasi();
        $this->assertIsString($htmlStaffAgain);
        $this->assertStringContainsString('Fajar Nugroho', $htmlStaffAgain);
        $this->assertStringContainsString(date('d/m/Y', strtotime($this->tanggalDepan(5))), $htmlStaffAgain);

        $this->controller('post', [
            'id'           => $id,
            'aksi'         => 'DISETUJUI',
            'catatan_staf' => '',
        ])->verifikasi();

        $approved = \Config\Database::connect()->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('DISETUJUI', $approved['status']);
        $this->assertNull($approved['catatan_staf']);
        $this->assertSame('Staf Akademik YARSI', $approved['diverifikasi_oleh']);
        $this->assertNotEmpty($approved['diverifikasi_pada']);

        // Di sisi mahasiswa, status tampil Disetujui dan form readonly
        $this->setMahasiswaSession(['mahasiswa']);
        $htmlMhsApproved = $this->controller('get', [])->index();
        $this->assertIsString($htmlMhsApproved);
        $this->assertStringContainsString('Pengambilan Ijazah Disetujui', $htmlMhsApproved);
        $this->assertStringNotContainsString('id="formPengambilanIjazah"', $htmlMhsApproved);
    }

    public function testNotifikasiEmailKeputusanPengambilanIjazah(): void
    {
        $htmlSetuju = view('emails/notifikasi_keputusan_pengambilan_ijazah', [
            'nama'              => 'Fajar Nugroho',
            'npm'               => self::NPM,
            'prodi'             => 'Teknik Informatika',
            'tgl_pengambilan'   => '30/12/2026',
            'jenis_penerima'    => 'DIRI_SENDIRI',
            'nama_penerima'     => 'Fajar Nugroho',
            'hubungan_penerima' => '',
            'status'            => 'DISETUJUI',
            'tgl_keputusan'     => '16 December 2026',
            'catatan'           => '',
        ]);
        $this->assertStringContainsString('Form Pengambilan Ijazah Anda Telah Disetujui', $htmlSetuju);
        $this->assertStringContainsString('30/12/2026', $htmlSetuju);

        $htmlTolak = view('emails/notifikasi_keputusan_pengambilan_ijazah', [
            'nama'              => 'Fajar Nugroho',
            'npm'               => self::NPM,
            'prodi'             => 'Teknik Informatika',
            'tgl_pengambilan'   => '30/12/2026',
            'jenis_penerima'    => 'PERWAKILAN',
            'nama_penerima'     => 'Ibu Siti Aminah',
            'hubungan_penerima' => 'Ibu Kandung',
            'status'            => 'DITOLAK',
            'tgl_keputusan'     => '16 December 2026',
            'catatan'           => 'Berkas SKL buram, mohon unggah ulang.',
        ]);
        $this->assertStringContainsString('Form Pengambilan Ijazah Anda Ditolak', $htmlTolak);
        $this->assertStringContainsString('Berkas SKL buram, mohon unggah ulang.', $htmlTolak);
        $this->assertStringContainsString('Ibu Siti Aminah', $htmlTolak);
    }

    public function testPenolakanMengirimEmailBerisiAlasanDanInstruksi(): void
    {
        $email = $this->pasangEmailUji();
        \Config\Database::forge()->addColumn('pendaftaran_wisuda', ['email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true]]);
        \Config\Database::connect()->resetDataCache();
        $this->seedWisudawan();
        \Config\Database::connect()->table('pendaftaran_wisuda')->where('npm', self::NPM)->update(['email' => 'fajar@example.test']);

        $this->tolakFormBaru('Scan SKL <b>buram</b>.');

        $this->assertCount(1, $email->terkirim);
        $this->assertSame('fajar@example.test', $email->terkirim[0]['ke']);
        $isi = $email->terkirim[0]['isi'];
        $this->assertStringContainsString('Alasan Penolakan', $isi);
        $this->assertStringContainsString('Scan SKL &lt;b&gt;buram&lt;/b&gt;.', $isi);
        $this->assertStringContainsString('Langkah Selanjutnya', $isi);
        $this->assertStringContainsString('telah dikirimkan ke email fajar@example.test', session()->getFlashdata('message')['text']);
    }

    public function testStafDiberiTahuBilaEmailMahasiswaTidakDitemukan(): void
    {
        $email = $this->pasangEmailUji();
        $this->seedWisudawan();

        $id = $this->tolakFormBaru('Scan SKL buram.');

        $this->assertSame([], $email->terkirim);
        $this->assertStringContainsString('Email mahasiswa tidak ditemukan', session()->getFlashdata('message')['text']);
        $this->assertSame('DITOLAK', \Config\Database::connect()->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray()['status']);
    }

    /** BUG-23: tanggal pengambilan yang sudah lewat ditolak server; hari ini tetap diterima. */
    public function testTanggalPengambilanYangSudahLewatDitolak(): void
    {
        $this->seedWisudawan();
        $this->setMahasiswaSession(['mahasiswa']);

        $htmlForm = $this->controller('get', [])->index();
        $this->assertIsString($htmlForm);
        $this->assertStringContainsString('min="' . date('Y-m-d') . '"', $htmlForm);

        $this->controller('post', [
            'tanggal_pengambilan' => date('Y-m-d', strtotime('-1 day')),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ], $this->createDummyPdfUpload())->submit();

        $flash = session()->getFlashdata('message');
        $this->assertSame('Tanggal Pengambilan Tidak Valid', $flash['title'] ?? null);
        $this->assertStringContainsString('tidak boleh sebelum hari ini', $flash['text'] ?? '');
        $this->assertSame(0, \Config\Database::connect()->table('pengambilan_ijazah')->where('npm', self::NPM)->countAllResults());

        $this->controller('post', [
            'tanggal_pengambilan' => date('Y-m-d'),
            'jenis_penerima'      => 'DIRI_SENDIRI',
            'nama_penerima'       => 'Fajar Nugroho',
        ], $this->createDummyPdfUpload())->submit();

        $row = \Config\Database::connect()->table('pengambilan_ijazah')->where('npm', self::NPM)->get()->getRowArray();
        $this->assertIsArray($row);
        $this->assertSame(date('Y-m-d'), $row['tanggal_pengambilan']);
        $this->assertSame('MENUNGGU', $row['status']);
    }

    /** BUG-24: hanya form Menunggu Verifikasi yang dapat disetujui atau ditolak. */
    public function testFormYangSudahDiverifikasiTidakDapatDiputuskanUlang(): void
    {
        $email = $this->pasangEmailUji();
        $this->seedWisudawan();
        $db = \Config\Database::connect();

        $id = $this->tolakFormBaru('Scan SKL buram.');
        $this->assertSame('DITOLAK', $db->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray()['status']);
        $jumlahEmailAwal = count($email->terkirim);

        // Form Ditolak tidak boleh langsung disetujui tanpa dikirim ulang wisudawan.
        $this->controller('post', ['id' => $id, 'aksi' => 'DISETUJUI'])->verifikasi();
        $flash = session()->getFlashdata('message');
        $this->assertSame('Form Sudah Diverifikasi', $flash['title'] ?? null);
        $tetapDitolak = $db->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('DITOLAK', $tetapDitolak['status']);
        $this->assertSame('Scan SKL buram.', $tetapDitolak['catatan_staf']);

        // Form Disetujui tidak boleh ditolak lagi.
        $db->table('pengambilan_ijazah')->where('id', $id)->update(['status' => 'DISETUJUI', 'catatan_staf' => null]);
        $this->controller('post', ['id' => $id, 'aksi' => 'DITOLAK', 'catatan_staf' => 'Coba tolak ulang.'])->verifikasi();
        $flash = session()->getFlashdata('message');
        $this->assertSame('Form Sudah Diverifikasi', $flash['title'] ?? null);
        $this->assertStringContainsString('sudah disetujui', $flash['text'] ?? '');
        $tetapDisetujui = $db->table('pengambilan_ijazah')->where('id', $id)->get()->getRowArray();
        $this->assertSame('DISETUJUI', $tetapDisetujui['status']);
        $this->assertNull($tetapDisetujui['catatan_staf']);

        // Tidak ada email keputusan tambahan yang terkirim.
        $this->assertCount($jumlahEmailAwal, $email->terkirim);

        // Modal verifikasi menyembunyikan tombol keputusan untuk form yang sudah diverifikasi.
        $html = $this->controller('get', [])->indexVerifikasi();
        $this->assertIsString($html);
        $this->assertStringContainsString('id="infoSudahDiverifikasi"', $html);
    }

    /** Tanggal relatif ke hari ini, agar test tidak kedaluwarsa. */
    private function tanggalDepan(int $hari): string
    {
        return date('Y-m-d', strtotime('+' . $hari . ' days'));
    }

    private function tolakFormBaru(string $alasan): int
    {
        $db = \Config\Database::connect();
        $db->table('pengambilan_ijazah')->insert([
            'npm' => self::NPM, 'nama' => 'Fajar Nugroho', 'prodi' => 'Teknik Informatika', 'jenis_berkas' => 'SKL',
            'file_berkas' => '', 'tanggal_pengambilan' => $this->tanggalDepan(3), 'jenis_penerima' => 'DIRI_SENDIRI',
            'nama_penerima' => 'Fajar Nugroho', 'status' => 'MENUNGGU',
        ]);
        $id = (int) $db->insertID();

        session()->set('user_session', ['id' => 77, 'username' => 'ten.dik', 'nama' => 'Staf Akademik YARSI', 'roles' => ['tendik']]);
        $this->controller('post', ['id' => $id, 'aksi' => 'DITOLAK', 'catatan_staf' => $alasan])->verifikasi();

        return $id;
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

    private function seedWisudawan(): void
    {
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm'               => self::NPM,
            'nama'              => 'Fajar Nugroho',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-2',
            'status_biodata'    => 'DISETUJUI',
            'status_berkas'     => 'DISETUJUI',
            'status_verifikasi' => 'DISETUJUI',
            'status_wisudawan'  => 'DISETUJUI',
            'tanggal_wisuda'    => '2026-12-20',
        ]);
    }

    private function setMahasiswaSession(array $roles): void
    {
        session()->set('user_session', [
            'id'    => self::NPM,
            'npm'   => self::NPM,
            'nama'  => 'Fajar Nugroho',
            'roles' => $roles,
        ]);
    }

    private function createDummyPdfUpload(): UploadedFile
    {
        return $this->buatUpload("%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n", 'bukti_skl.pdf');
    }

    /** Berkas unggahan uji dengan isi dan nama asli (nama klien) bebas. */
    private function buatUpload(string $isi, string $namaAsli): UploadedFile
    {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ijazah_test_' . uniqid('', true) . '.tmp';
        file_put_contents($tmp, $isi);
        $this->tempFiles[] = $tmp;

        return new class($tmp, $namaAsli) extends UploadedFile {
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

    private function controller(string $method, array $post, ?UploadedFile $file = null): PengambilanIjazahController
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/pengambilan_ijazah'), null, new UserAgent());
        $request->setMethod($method);
        $request->setGlobal('post', $post);
        // Jangan mewarisi filter $_GET (status/cari) yang mungkin ditinggalkan test lain.
        $request->setGlobal('get', []);

        if ($file !== null) {
            $collection = new FileCollection();
            $prop = new ReflectionProperty(FileCollection::class, 'files');
            $prop->setAccessible(true);
            $prop->setValue($collection, ['file_berkas' => $file]);

            $reqProp = new ReflectionProperty(IncomingRequest::class, 'files');
            $reqProp->setAccessible(true);
            $reqProp->setValue($request, $collection);
        }

        $controller = new PengambilanIjazahController();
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
