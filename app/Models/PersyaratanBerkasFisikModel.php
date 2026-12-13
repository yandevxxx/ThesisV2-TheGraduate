<?php

namespace App\Models;

use CodeIgniter\Model;

class PersyaratanBerkasFisikModel extends Model
{
    protected $table            = 'persyaratan_berkas_fisik';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'nama_berkas',
        'aktif',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
