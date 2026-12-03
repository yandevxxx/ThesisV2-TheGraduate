<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * B-42 - Model pencatatan form pengambilan ijazah wisudawan.
 */
class PengambilanIjazahModel extends Model
{
    protected $table            = 'pengambilan_ijazah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'pendaftaran_id',
        'npm',
        'nama',
        'prodi',
        'kode_semester',
        'jenis_berkas',
        'file_berkas',
        'tanggal_pengambilan',
        'jenis_penerima',
        'nama_penerima',
        'hubungan_penerima',
        'status',
        'catatan_staf',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getByNpm(string $npm): ?array
    {
        $npm = trim($npm);
        if ($npm === '' || ! $this->db->tableExists($this->table)) {
            return null;
        }

        return $this->where('npm', $npm)->orderBy('id', 'DESC')->first() ?: null;
    }
}
