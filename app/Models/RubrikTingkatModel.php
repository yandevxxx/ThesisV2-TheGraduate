<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikTingkatModel extends Model
{
    protected $table = 'rubrik_tingkat';
    protected $primaryKey = 'id_tingkat';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_versi',
        'nama_tingkat',
        'skor_min',
        'skor_max',
        'nilai_huruf',
        'urutan'
    ];

    protected $useTimestamps = false;
}
