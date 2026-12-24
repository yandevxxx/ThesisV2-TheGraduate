<?php

namespace App\Libraries;

use App\Models\SemesterGraduateModel;
use CodeIgniter\Database\BaseBuilder;

/**
 * B-60 - Jumlah mahasiswa lulus, calon wisudawan, dan wisudawan satu program studi per semester.
 *
 * Definisinya sama dengan dashboard Staf: lulus = terdaftar di SK Yudisium, calon = biodata dan berkas
 * wisuda disetujui tetapi belum ditetapkan, wisudawan = sudah ditetapkan.
 */
class RekapKelulusan
{
    public const SEMUA = 'SEMUA';

    /** Semester dari URL; kosong atau tak dikenal menjadi semester aktif, lalu semester terbaru. */
    public static function pilihSemester(string $diminta, array $daftarSemester, ?array $semesterAktif = null): string
    {
        $diminta = trim($diminta);
        if ($diminta === self::SEMUA || in_array($diminta, array_column($daftarSemester, 'kode'), true)) {
            return $diminta;
        }

        // BUG-09: pakai semester aktif yang sudah diambil pemanggil agar tidak di-query ulang.
        $aktif = $semesterAktif ?? (new SemesterGraduateModel())->getActiveSemester();

        return (string) ($aktif['kode'] ?? $daftarSemester[0]['kode'] ?? self::SEMUA);
    }

    /** Kunci sesi semester statistik yang terakhir dipilih (B-59). */
    public const SESI_SEMESTER = 'graduate_semester_statistik';

    /**
     * B-59 - Filter semester yang dipakai bersama oleh semua statistik lulusan (dashboard Staf/Prodi, masa studi).
     *
     * Pilihan dari URL disimpan di sesi, jadi saat berpindah halaman statistik tanpa parameter semester
     * (misalnya lewat sidebar) semester yang sama tetap dipakai. Tanpa pilihan: semester aktif.
     */
    public static function semesterStatistik(string $diminta, array $daftarSemester, ?array $semesterAktif = null): string
    {
        $diminta = trim($diminta);
        if ($diminta === '') {
            $diminta = (string) (session()->get(self::SESI_SEMESTER) ?? '');
        }

        $semester = self::pilihSemester($diminta, $daftarSemester, $semesterAktif);
        session()->set(self::SESI_SEMESTER, $semester);

        return $semester;
    }

    /**
     * Program studi pengguna Prodi/Kaprodi, berdasarkan email akun lalu inisial prodi di sesi.
     *
     * @return array|null baris program_studi; null bila tidak dapat dikenali
     */
    public static function prodiPengguna(array $userData): ?array
    {
        $db = \Config\Database::connect();
        foreach (['email' => $userData['email'] ?? '', 'inisial' => $userData['prodi'] ?? ''] as $kolom => $nilai) {
            $nilai = trim((string) $nilai);
            if ($nilai === '' || $nilai === '-') {
                continue;
            }
            $row = $db->table('program_studi')->where($kolom, $nilai)->get()->getRowArray();
            if ($row !== null) {
                return $row;
            }
        }

        return null;
    }

    /** Staf, Tendik, dan Admin melihat semua program studi; pengguna lain hanya program studinya sendiri. */
    public static function semuaProdi(array $userData): bool
    {
        return (bool) array_intersect(PortalRouter::normalizeRoles($userData), ['admin', 'tendik', 'staf']);
    }

    /**
     * Syarat SQL yang membatasi pendaftaran_wisuda ke program studi pengguna.
     *
     * Dipakai daftar wisudawan dan aksinya. Staf, Tendik, dan Admin tidak dibatasi (null); pengguna lain
     * yang program studinya tidak dikenali tidak mendapat data apa pun.
     */
    public static function syaratProdi(array $userData): ?string
    {
        if (self::semuaProdi($userData)) {
            return null;
        }

        $prodi = self::prodiPengguna($userData);
        if ($prodi === null) {
            return '1 = 0';
        }

        $npm = \Config\Database::connect()->table('pendaftaran_wisuda p')
            ->select('p.npm')
            ->join('mahasiswa_terplot_sk_yudisium t', 't.npm = p.npm', 'left')
            ->join('mahasiswa m', 'm.npm = p.npm', 'left')
            ->where(self::kondisiProdi((int) $prodi['id']), null, false)
            ->getCompiledSelect();

        return 'npm IN (' . $npm . ')';
    }

    /** Syarat prodi untuk query SK Yudisium (t) dan mahasiswa (m); id_prodi di SK bisa kosong, jadi dilengkapi dari mahasiswa. */
    public static function kondisiProdi(int $idProdi): string
    {
        return 'COALESCE(NULLIF(t.id_prodi, 0), m.id_prodi) = ' . $idProdi;
    }

    /**
     * @return array{lulus: int, calon: int, wisudawan: int}
     */
    public function hitung(int $idProdi, string $semester): array
    {
        // Tiap query dijalankan sebelum query berikutnya disusun, karena CodeIgniter hanya
        // mengingat alias tabel milik builder yang terakhir dibuat.
        $terplot = \Config\Database::connect()->table('mahasiswa_terplot_sk_yudisium t')
            ->join('mahasiswa m', 'm.npm = t.npm', 'left');
        $lulus = $this->jumlah($terplot, 't', $idProdi, $semester);

        $belumDitetapkan = $this->pendaftaranDisetujui()
            ->groupStart()
                ->where('p.status_wisudawan IS NULL', null, false)
                ->orWhere('p.status_wisudawan !=', 'DISETUJUI')
            ->groupEnd();
        $calon = $this->jumlah($belumDitetapkan, 'p', $idProdi, $semester);

        $ditetapkan = $this->pendaftaranDisetujui()->where('p.status_wisudawan', 'DISETUJUI');
        $wisudawan  = $this->jumlah($ditetapkan, 'p', $idProdi, $semester);

        return compact('lulus', 'calon', 'wisudawan');
    }

    private function pendaftaranDisetujui(): BaseBuilder
    {
        return \Config\Database::connect()->table('pendaftaran_wisuda p')
            ->join('mahasiswa_terplot_sk_yudisium t', 't.npm = p.npm', 'left')
            ->join('mahasiswa m', 'm.npm = p.npm', 'left')
            ->groupStart()
                ->groupStart()
                    ->where('p.status_biodata', 'DISETUJUI')
                    ->where('p.status_berkas', 'DISETUJUI')
                ->groupEnd()
                ->orWhere('p.status_verifikasi', 'DISETUJUI')
            ->groupEnd();
    }

    private function jumlah(BaseBuilder $builder, string $alias, int $idProdi, string $semester): int
    {
        $builder->where(self::kondisiProdi($idProdi), null, false);
        if ($semester !== self::SEMUA) {
            $builder->where($alias . '.kode_semester', $semester);
        }

        return $builder->countAllResults();
    }
}
