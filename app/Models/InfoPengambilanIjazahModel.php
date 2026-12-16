<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * B-57 - Pengaturan lokasi, jadwal pengambilan, dan dokumen yang harus dibawa
 * per periode (semester) untuk notifikasi email "Ijazah Siap Diambil".
 */
class InfoPengambilanIjazahModel extends Model
{
    protected $table            = 'info_pengambilan_ijazah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'kode_semester',
        'lokasi',
        'jadwal_pengambilan',
        'dokumen_dibawa',
        'diperbarui_oleh_id',
        'diperbarui_oleh_nama',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function tabelTersedia(): bool
    {
        return $this->db->tableExists($this->table);
    }

    public function getByKodeSemester(string $kodeSemester): ?array
    {
        $kodeSemester = trim($kodeSemester);
        if ($kodeSemester === '' || ! $this->tabelTersedia()) {
            return null;
        }

        return $this->where('kode_semester', $kodeSemester)->first() ?: null;
    }

    /**
     * Semua pengaturan info pengambilan ijazah dikunci berdasarkan kode_semester.
     *
     * @return array<string, array>
     */
    public function mapAll(): array
    {
        if (! $this->tabelTersedia()) {
            return [];
        }

        $map = [];
        foreach ($this->orderBy('kode_semester', 'DESC')->findAll() as $row) {
            $kode = trim((string) ($row['kode_semester'] ?? ''));
            if ($kode !== '') {
                $map[$kode] = $row;
            }
        }

        return $map;
    }

    /**
     * Simpan atau perbarui info pengambilan ijazah untuk satu periode (semester).
     */
    public function simpanPeriode(
        string $kodeSemester,
        string $lokasi,
        string $jadwalPengambilan,
        string $dokumenDibawa,
        ?int $stafId,
        string $stafNama
    ): void {
        $kodeSemester = trim($kodeSemester);
        $data         = [
            'kode_semester'        => $kodeSemester,
            'lokasi'               => trim($lokasi),
            'jadwal_pengambilan'   => trim($jadwalPengambilan),
            'dokumen_dibawa'       => trim($dokumenDibawa),
            'diperbarui_oleh_id'   => $stafId,
            'diperbarui_oleh_nama' => mb_substr(trim($stafNama), 0, 150, 'UTF-8'),
        ];

        $existing = $this->getByKodeSemester($kodeSemester);
        if ($existing !== null) {
            $this->update((int) $existing['id'], $data);
        } else {
            $this->insert($data);
        }
    }

    /**
     * Ambil info pengambilan ijazah sesuai periode lulusan.
     * Urutan fallback: periode lulusan -> semester aktif -> pengaturan terbaru.
     */
    public function resolveUntukPeriode(?string $kodeSemester): ?array
    {
        if (! $this->tabelTersedia()) {
            return null;
        }

        $kode = trim((string) $kodeSemester);
        if ($kode !== '') {
            $exact = $this->getByKodeSemester($kode);
            if ($exact !== null) {
                return $exact;
            }
        }

        try {
            if ($this->db->tableExists('semester_graduate')) {
                $aktif = (new SemesterGraduateModel())->getActiveSemester();
                $kodeAktif = trim((string) ($aktif['kode'] ?? ''));
                if ($kodeAktif !== '' && $kodeAktif !== $kode) {
                    $infoAktif = $this->getByKodeSemester($kodeAktif);
                    if ($infoAktif !== null) {
                        return $infoAktif;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $terbaru = $this->orderBy('updated_at', 'DESC')->orderBy('id', 'DESC')->first();

        return is_array($terbaru) ? $terbaru : null;
    }
}
