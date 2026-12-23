<?php

namespace App\Libraries;

use App\Models\SemesterGraduateModel;

/**
 * B-63: data lengkap satu wisudawan untuk dilihat (tanpa mengubah) di daftar Mahasiswa Wisudawan.
 * Baris yang diberikan sudah tersaring per prodi oleh query daftar, jadi tidak ada akses lewat ID.
 */
class DetailWisudawan
{
    /**
     * @param array      $m            baris pendaftaran_wisuda
     * @param array|null $dataTambahan baris data_tambahan_mahasiswa (kontak terbaru)
     * @param mixed      $tanggalSk    tanggal SK Yudisium
     * @param mixed      $angkatan     tahun angkatan dari tabel mahasiswa
     *
     * @return array{nama: string, npm: string, bagian: array<string, list<array{0: string, 1: string}>>}
     */
    public static function susun(array $m, ?array $dataTambahan, $tanggalSk, $angkatan): array
    {
        $npm   = (string) ($m['npm'] ?? '');
        $email = trim((string) ($dataTambahan['email'] ?? '')) !== '' ? (string) $dataTambahan['email'] : (string) ($m['email'] ?? '');
        $hp    = trim((string) ($dataTambahan['no_hp'] ?? '')) !== '' ? (string) $dataTambahan['no_hp'] : (string) ($m['no_hp'] ?? '');

        $tglSk    = self::tanggal($tanggalSk) ?? self::tanggal($m['tanggal_lulus'] ?? null);
        $bulan    = MasaStudi::hitungBulan(MasaStudi::tanggalMasuk($angkatan, $npm), $tglSk);
        $jk       = ['L' => 'Laki-laki', 'P' => 'Perempuan'][strtoupper((string) ($m['jenis_kelamin'] ?? ''))] ?? (string) ($m['jenis_kelamin'] ?? '');
        $ttl      = trim(implode(', ', array_filter([(string) ($m['tempat_lahir'] ?? ''), self::format($m['tanggal_lahir'] ?? null, '')])));
        $semester = (string) ($m['kode_semester'] ?? '');

        return [
            'nama'   => (string) ($m['nama'] ?? ''),
            'npm'    => $npm,
            'bagian' => [
                'Data Diri' => [
                    ['NIK', self::isi($m['nik'] ?? null)],
                    ['Tempat, Tanggal Lahir', self::isi($ttl)],
                    ['Jenis Kelamin', self::isi($jk)],
                    ['No. HP', self::isi($hp)],
                    ['E-mail', self::isi($email)],
                    ['Alamat', self::isi($m['alamat'] ?? null)],
                ],
                'Data Akademik' => [
                    ['Program Studi', self::isi($m['prodi'] ?? null)],
                    ['Semester Kelulusan', $semester !== '' ? SemesterGraduateModel::formatNama(null, $semester) : '-'],
                    ['Tanggal SK Yudisium', self::format($tglSk)],
                    ['Tanggal Wisuda', self::format($m['tanggal_wisuda'] ?? null)],
                    ['Total SKS', self::isi($m['total_sks'] ?? null)],
                    ['IPK', self::isi($m['ipk'] ?? null)],
                    ['Masa Studi', MasaStudi::label($bulan)],
                ],
                'Tugas Akhir' => [
                    ['Jenis', self::isi($m['jenis_tugas_akhir'] ?? null)],
                    ['Judul', self::isi($m['judul_skripsi'] ?? null)],
                    ['Pembimbing Ilmu 1', self::isi($m['pembimbing1'] ?? null)],
                    ['Pembimbing Ilmu 2', self::isi($m['pembimbing2'] ?? null)],
                    ['Pembimbing Agama', self::isi($m['pembimbing_agama'] ?? null)],
                    ['Dosen Penguji Sidang', self::isi($m['dosen_penguji'] ?? null)],
                ],
            ],
        ];
    }

    private static function isi($nilai): string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks === '' ? '-' : $teks;
    }

    private static function tanggal($nilai): ?string
    {
        $teks = substr(trim((string) ($nilai ?? '')), 0, 10);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks) || $teks === '0000-00-00') {
            return null;
        }

        return $teks;
    }

    private static function format($nilai, string $kosong = '-'): string
    {
        $tgl = self::tanggal($nilai);

        return $tgl === null ? $kosong : date('d/m/Y', strtotime($tgl));
    }
}
