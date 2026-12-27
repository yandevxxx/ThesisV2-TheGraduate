<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikKriteriaModel extends Model
{
    protected $table = 'rubrik_kriteria';
    protected $primaryKey = 'id_kriteria';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_kelompok',
        'kode_kriteria',
        'nama_kriteria',
        'urutan'
    ];

    protected $useTimestamps = false;
}
