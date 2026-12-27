<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikKelompokModel extends Model
{
    protected $table = 'rubrik_kelompok';
    protected $primaryKey = 'id_kelompok';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_versi',
        'nama_kelompok',
        'bobot',
        'urutan'
    ];

    protected $useTimestamps = false;
}
