<?php

namespace App\Models;

use CodeIgniter\Model;

class VerifikasiBerkasFisikModel extends Model
{
    protected $table            = 'verifikasi_berkas_fisik';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'npm',
        'id_akun_tendik',
        'status_verifikasi',
        'catatan',
        'tanggal_verifikasi',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
