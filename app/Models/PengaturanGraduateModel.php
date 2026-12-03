<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * B-38 - Model penyimpanan pengaturan dinamis sisi The Graduate
 * (termasuk tautan Google Form Tracer Study Lanjutan).
 */
class PengaturanGraduateModel extends Model
{
    public const KEY_TAUTAN_TRACER_LANJUTAN = 'tautan_tracer_lanjutan';

    protected $table            = 'pengaturan_graduate';
    protected $primaryKey       = 'kunci';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = ['kunci', 'nilai', 'diperbarui_oleh', 'created_at', 'updated_at'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getNilai(string $kunci): ?string
    {
        try {
            if (! $this->db->tableExists($this->table)) {
                return null;
            }

            $row = $this->find($kunci);
            if (! $row || ! isset($row['nilai'])) {
                return null;
            }

            $val = trim((string) $row['nilai']);

            return $val !== '' ? $val : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function setNilai(string $kunci, ?string $nilai, ?int $oleh = null): bool
    {
        if (! $this->db->tableExists($this->table)) {
            return false;
        }

        $clean = $nilai !== null ? trim($nilai) : null;
        if ($clean === '') {
            $clean = null;
        }

        $existing = $this->find($kunci);
        if ($existing !== null) {
            return (bool) $this->update($kunci, [
                'nilai'           => $clean,
                'diperbarui_oleh' => $oleh,
            ]);
        }

        return (bool) $this->insert([
            'kunci'           => $kunci,
            'nilai'           => $clean,
            'diperbarui_oleh' => $oleh,
        ]);
    }

    public function getTautanTracerLanjutan(): ?string
    {
        return $this->getNilai(self::KEY_TAUTAN_TRACER_LANJUTAN);
    }
}
