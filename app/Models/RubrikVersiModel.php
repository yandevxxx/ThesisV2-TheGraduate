<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikVersiModel extends Model
{
    protected $table = 'rubrik_versi';
    protected $primaryKey = 'id_versi';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_rubrik',
        'nomor_versi',
        'nama_versi',
        'status',
        'berlaku_mulai'
    ];

    protected $useTimestamps = false;
}
