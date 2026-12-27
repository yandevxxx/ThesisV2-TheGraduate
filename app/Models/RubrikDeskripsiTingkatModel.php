<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikDeskripsiTingkatModel extends Model
{
    protected $table = 'rubrik_deskripsi_tingkat';
    protected $primaryKey = 'id_deskripsi';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_kriteria',
        'id_tingkat',
        'deskripsi'
    ];

    protected $useTimestamps = false;
}
