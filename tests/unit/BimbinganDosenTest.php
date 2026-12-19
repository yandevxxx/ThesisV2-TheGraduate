<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\Graduate;
use App\Libraries\AccessControl;
use App\Libraries\BimbinganDosen;
use App\Libraries\RekapKelulusan;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * Dosen melihat mahasiswa yang memilihnya di Biodata Wisuda, per peran (hanya baca).
 *
 * @internal
 */
final class BimbinganDosenTest extends CIUnitTestCase
{
    private const KOLOM = [
        'dosen'              => ['nama', 'email'],
        'semester_graduate'  => ['kode', 'nama', 'status'],
        'pendaftaran_wisuda' => ['npm', 'nama', 'nik', 'alamat', 'no_hp', 'prodi', 'judul_skripsi', 'jenis_tugas_akhir', 'kode_semester',
            'status_biodata', 'status_berkas', 'status_verifikasi', 'status_wisudawan', 'tanggal_wisuda',
            'pembimbing1', 'pembimbing2', 'pembimbing_agama', 'dosen_penguji'],
    ];

    private const RINA = 'Dr. Rina Ayu, M.Kom.';
    private const BAYU = 'Bayu Santoso, M.T.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->hapusTabel();
        session()->remove(RekapKelulusan::SESI_SEMESTER);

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
        $db = \Config\Database::connect();
        $db->resetDataCache();

        $db->table('dosen')->insertBatch([
            ['nama' => self::RINA, 'email' => 'rina@example.test'],
            ['nama' => self::BAYU, 'email' => 'bayu@example.test'],
        ]);
        $db->table('semester_graduate')->insertBatch([
            ['kode' => '2026-1', 'nama' => '', 'status' => 'AKTIF'],
            ['kode' => '2025-2', 'nama' => '', 'status' => 'NON-AKTIF'],
        ]);

        // [nama, semester, status biodata, pembimbing1, pembimbing2, agama, penguji]
        $this->tambah('Andi', '2026-1', 'DISETUJUI', self::RINA, null, self::BAYU, 'Penguji Lain');
        $this->tambah('Budi', '2026-1', 'MENUNGGU', '  dr. rina ayu, m.kom. ', null, 'Agama Lain', self::BAYU); // beda huruf/spasi
        $this->tambah('Citra', '2025-2', 'DISETUJUI', self::BAYU, self::RINA, 'Agama Lain', 'Penguji Lain');
        $this->tambah('Dodi', '2026-1', 'DRAFT', self::RINA, null, 'Agama Lain', 'Penguji Lain');                // belum dikirim
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();
        session()->remove('user_session');

        parent::tearDown();
    }

    public function testJumlahDanDaftarPerPeranSesuaiSemester(): void
    {
        $this->assertSame(['pembimbing1' => 2, 'pembimbing2' => 0, 'pembimbing_agama' => 0, 'dosen_penguji' => 0], BimbinganDosen::hitung(self::RINA, '2026-1'));
        $this->assertSame(['pembimbing1' => 2, 'pembimbing2' => 1, 'pembimbing_agama' => 0, 'dosen_penguji' => 0], BimbinganDosen::hitung(self::RINA, 'SEMUA'));
        $this->assertSame(['pembimbing1' => 1, 'pembimbing2' => 0, 'pembimbing_agama' => 1, 'dosen_penguji' => 1], BimbinganDosen::hitung(self::BAYU, 'SEMUA'));

        $this->assertSame(['Andi', 'Budi'], array_column(BimbinganDosen::daftar(self::RINA, 'pembimbing1', '2026-1'), 'nama'));
        $baris = BimbinganDosen::daftar(self::RINA, 'pembimbing1', '2026-1')[0];
        foreach (['nik', 'alamat', 'no_hp'] as $rahasia) {
            $this->assertArrayNotHasKey($rahasia, $baris, 'Data pribadi tidak diambil');
        }
    }

    public function testDosenHanyaMelihatMahasiswanyaSendiri(): void
    {
        $this->masuk('rina@example.test');
        $html = $this->buka();
        $this->assertStringContainsString(self::RINA, $html);
        $this->assertStringContainsString('data-jumlah="pembimbing1">2<', $html);
        $this->assertStringContainsString('Andi', $html);
        $this->assertStringContainsString('Budi', $html);
        $this->assertStringNotContainsString('Citra', $html);
        $this->assertStringNotContainsString('Dodi', $html, 'Biodata draf tidak tampil');
        $this->assertStringNotContainsString('3201', $html);

        $html = $this->buka(['peran' => 'pembimbing2', 'semester' => 'SEMUA']);
        $this->assertStringContainsString('Citra', $html);
        $this->assertStringNotContainsString('Andi', $html);

        // Peran tidak dikenal kembali ke Pembimbing Ilmu 1.
        $this->assertStringContainsString('Mahasiswa sebagai Pembimbing Ilmu 1', $this->buka(['peran' => 'nik']));

        $this->masuk('bayu@example.test');
        $html = $this->buka(['peran' => 'dosen_penguji', 'semester' => '2026-1']);
        $this->assertStringContainsString('Budi', $html);
        $this->assertStringNotContainsString('Andi', $html);
    }

    public function testAkunTanpaDataDosenDanRoleLainDitolak(): void
    {
        $this->masuk('bukan-dosen@example.test');
        $html = $this->buka();
        $this->assertStringContainsString('belum terhubung dengan data dosen', $html);
        $this->assertStringNotContainsString('Andi', $html);

        foreach (['dosen', 'dospem eksternal'] as $role) {
            $this->assertTrue(AccessControl::canAccess('Graduate', 'dosen', [$role]), $role);
        }
        foreach (['tendik', 'prodi', 'mahasiswa', 'alumni', 'fakultas'] as $role) {
            $this->assertFalse(AccessControl::canAccess('Graduate', 'dosen', [$role]), $role);
            $this->masuk('rina@example.test', [$role]);
            $this->assertSame(403, $this->buka()->getStatusCode(), $role);
        }
    }

    private function masuk(string $email, array $roles = ['dosen']): void
    {
        session()->set('user_session', ['id' => 1, 'username' => 'uji', 'nama' => 'Uji', 'email' => $email, 'roles' => $roles]);
    }

    /** @return string|Response */
    private function buka(array $get = [])
    {
        $request = new IncomingRequest(new App(), new URI('http://localhost/graduate/dosen'), null, new UserAgent());
        $request->setGlobal('get', $get);
        $controller = new Graduate();
        $controller->initController($request, new Response(new App()), service('logger'));

        return $controller->dosen();
    }

    private function tambah(string $nama, string $semester, string $status, ?string $p1, ?string $p2, ?string $agama, ?string $penguji): void
    {
        \Config\Database::connect()->table('pendaftaran_wisuda')->insert([
            'npm' => '20990007' . strlen($nama) . ord($nama[0]), 'nama' => $nama, 'nik' => '3201000000000001', 'alamat' => 'Jl. Rahasia', 'no_hp' => '0812',
            'prodi' => 'Teknik Informatika', 'judul_skripsi' => 'Judul ' . $nama, 'kode_semester' => $semester,
            'status_biodata' => $status, 'status_berkas' => $status, 'status_verifikasi' => $status,
            'pembimbing1' => $p1, 'pembimbing2' => $p2, 'pembimbing_agama' => $agama, 'dosen_penguji' => $penguji,
        ]);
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
