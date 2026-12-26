<?php

namespace Tests\Unit;

use App\Database\Migrations\LengkapiSkemaThesis;
use App\Models\DetailVerifikasiBerkasFisikModel;
use App\Models\PersyaratanBerkasFisikModel;
use App\Models\RiwayatKomentarPengajuanSkripsiModel;
use App\Models\VerifikasiBerkasFisikModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Migration pelengkap skema TheSIS.
 *
 * @internal
 */
final class LengkapiSkemaThesisTest extends CIUnitTestCase
{
    private const TABEL_BARU = [
        'notifikasi_kaprodi',
        'riwayat_komentar_pengajuan_skripsi',
        'persyaratan_berkas_fisik',
        'verifikasi_berkas_fisik',
        'detail_verifikasi_berkas_fisik',
    ];

    private const TABEL_LAMA = [
        'mahasiswa'   => ['mk_wajib_sudah_lulus', 'alasan_penolakan'],
        'mata_kuliah' => ['sks'],
        'proposal'    => ['nama_dosen_sumber', 'nama_institusi', 'rekomendasi_jenis_skripsi'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        require_once APPPATH . 'Database/Migrations/2026-12-16-120000_LengkapiSkemaThesis.php';

        $this->hapusTabel();

        $forge = \Config\Database::forge();
        foreach (array_keys(self::TABEL_LAMA) as $tabel) {
            $forge->addField(['kunci' => ['type' => 'VARCHAR', 'constraint' => 20]]);
            $forge->createTable($tabel);
        }

        $this->migration()->up();
    }

    protected function tearDown(): void
    {
        $this->hapusTabel();

        parent::tearDown();
    }

    private function migration(): LengkapiSkemaThesis
    {
        return new LengkapiSkemaThesis(\Config\Database::forge());
    }

    private function hapusTabel(): void
    {
        $forge = \Config\Database::forge();
        foreach (array_merge(self::TABEL_BARU, array_keys(self::TABEL_LAMA)) as $tabel) {
            $forge->dropTable($tabel, true);
        }
        \Config\Database::connect()->resetDataCache();
    }

    public function testMenambahSemuaTabelDanKolom(): void
    {
        $db = \Config\Database::connect();

        foreach (self::TABEL_BARU as $tabel) {
            $this->assertTrue($db->tableExists($tabel), $tabel);
        }
        foreach (self::TABEL_LAMA as $tabel => $daftarKolom) {
            foreach ($daftarKolom as $kolom) {
                $this->assertTrue($db->fieldExists($kolom, $tabel), "{$tabel}.{$kolom}");
            }
        }
    }

    public function testDijalankanUlangTidakMenghapusData(): void
    {
        (new PersyaratanBerkasFisikModel())->insert(['nama_berkas' => 'Lembar Pengesahan', 'aktif' => 1]);

        $this->migration()->up();

        $this->assertSame(1, (new PersyaratanBerkasFisikModel())->countAllResults());
    }

    public function testModelDapatMenyimpanData(): void
    {
        // Sama seperti penolakan oleh Tendik: tanggal_pesan tidak dikirim.
        $riwayat = new RiwayatKomentarPengajuanSkripsiModel();
        $riwayat->insert(['npm' => '2099000161', 'id_tendik' => null, 'pesan' => 'Lengkapi KHS']);
        $this->assertNotEmpty($riwayat->first()['tanggal_pesan']);

        $verifikasi = new VerifikasiBerkasFisikModel();
        $idVerifikasi = $verifikasi->insert([
            'npm' => '2099000161', 'id_akun_tendik' => 1, 'status_verifikasi' => 'TIDAK_LENGKAP',
        ]);
        (new DetailVerifikasiBerkasFisikModel())->insertBatch([
            ['id_verifikasi' => $idVerifikasi, 'nama_berkas' => 'Lembar Pengesahan', 'is_lengkap' => 0],
        ]);
        $this->assertSame(1, (new DetailVerifikasiBerkasFisikModel())->where('id_verifikasi', $idVerifikasi)->countAllResults());
    }

    public function testDownMengembalikanSkema(): void
    {
        $this->migration()->down();
        $db = \Config\Database::connect();

        foreach (self::TABEL_BARU as $tabel) {
            $this->assertFalse($db->tableExists($tabel), $tabel);
        }
        foreach (self::TABEL_LAMA as $tabel => $daftarKolom) {
            foreach ($daftarKolom as $kolom) {
                $this->assertFalse($db->fieldExists($kolom, $tabel), "{$tabel}.{$kolom}");
            }
        }
    }
}
