<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * B-32: data tambahan kontak mahasiswa/alumni (nomor HP baru, LinkedIn, Gmail).
 */
class DataTambahanMahasiswaModel extends Model
{
    protected $table            = 'data_tambahan_mahasiswa';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'npm',
        'no_hp',
        'linkedin',
        'email',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getByNpm(string $npm): ?array
    {
        if ($npm === '' || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('npm', $npm)->first() ?: null;
    }

    /**
     * Ambil data tambahan banyak NPM sekaligus: [npm => row].
     *
     * @param string[] $npms
     */
    public function mapByNpm(array $npms): array
    {
        $npms = array_values(array_unique(array_filter(array_map('strval', $npms))));
        if ($npms === [] || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $map = [];
        foreach ($this->whereIn('npm', $npms)->findAll() as $row) {
            $map[(string) $row['npm']] = $row;
        }

        return $map;
    }

    /**
     * Simpan (insert/update) data tambahan berdasarkan NPM.
     */
    public function simpanByNpm(string $npm, array $data): bool
    {
        $existing = $this->getByNpm($npm);
        if ($existing !== null) {
            return (bool) $this->update((int) $existing['id'], $data);
        }

        return (bool) $this->insert($data + ['npm' => $npm]);
    }
}
