<?php

namespace Tests\Unit;

use App\Libraries\DetailWisudawan;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * B-63 - Prodi melihat data lengkap wisudawan prodinya (hanya lihat).
 *
 * @internal
 */
final class DetailWisudawanTest extends CIUnitTestCase
{
    private function baris(array $ubah = []): array
    {
        return array_merge([
            'npm'               => '1402024054',
            'nama'              => 'Wisudawan Uji',
            'nik'               => '3201000000000001',
            'tempat_lahir'      => 'Bogor',
            'tanggal_lahir'     => '2002-05-17',
            'jenis_kelamin'     => 'L',
            'no_hp'             => '081200000001',
            'email'             => 'biodata@example.test',
            'alamat'            => 'Jl. Contoh 1',
            'prodi'             => 'Teknik Informatika',
            'kode_semester'     => '2026-1',
            'tanggal_lulus'     => '2026-10-01',
            'tanggal_wisuda'    => '2026-12-19',
            'total_sks'         => '144',
            'ipk'               => '3.75',
            'jenis_tugas_akhir' => 'Skripsi',
            'judul_skripsi'     => 'Rancang Bangun Sistem',
            'pembimbing1'       => 'Dosen Satu',
            'pembimbing2'       => '',
            'pembimbing_agama'  => 'Dosen Agama',
            'dosen_penguji'     => 'Dosen Penguji',
        ], $ubah);
    }

    private function nilai(array $detail): array
    {
        $hasil = [];
        foreach ($detail['bagian'] as $baris) {
            foreach ($baris as [$label, $isi]) {
                $hasil[$label] = $isi;
            }
        }

        return $hasil;
    }

    public function testDataLengkapDisusunDariBiodataDanSkYudisium(): void
    {
        $detail = DetailWisudawan::susun($this->baris(), null, '2026-11-11', '2024');
        $n      = $this->nilai($detail);

        $this->assertSame(['Data Diri', 'Data Akademik', 'Tugas Akhir'], array_keys($detail['bagian']));
        $this->assertSame('Wisudawan Uji', $detail['nama']);
        $this->assertSame('3201000000000001', $n['NIK']);
        $this->assertSame('Bogor, 17/05/2002', $n['Tempat, Tanggal Lahir']);
        $this->assertSame('Laki-laki', $n['Jenis Kelamin']);
        $this->assertSame('Semester Ganjil 2026/2027', $n['Semester Kelulusan']);
        $this->assertSame('11/11/2026', $n['Tanggal SK Yudisium']);
        $this->assertSame('19/12/2026', $n['Tanggal Wisuda']);
        $this->assertSame('3.75', $n['IPK']);
        $this->assertSame('2 tahun 2 bulan', $n['Masa Studi']);
        $this->assertSame('-', $n['Pembimbing Ilmu 2']);
        $this->assertSame('Dosen Penguji', $n['Dosen Penguji Sidang']);
    }

    public function testKontakTerbaruDanTanggalKosongDitanganiAman(): void
    {
        $n = $this->nilai(DetailWisudawan::susun(
            $this->baris(['tanggal_lulus' => '0000-00-00', 'tanggal_wisuda' => null, 'jenis_kelamin' => 'Perempuan']),
            ['email' => 'baru@example.test', 'no_hp' => '089900000002'],
            null,
            null
        ));

        $this->assertSame('baru@example.test', $n['E-mail']);
        $this->assertSame('089900000002', $n['No. HP']);
        $this->assertSame('Perempuan', $n['Jenis Kelamin']);
        $this->assertSame('-', $n['Tanggal SK Yudisium']);
        $this->assertSame('-', $n['Tanggal Wisuda']);
        $this->assertSame('-', $n['Masa Studi']);
    }
}
