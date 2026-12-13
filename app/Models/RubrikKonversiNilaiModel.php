<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikKonversiNilaiModel extends Model
{
    protected $table = 'rubrik_konversi_nilai';
    protected $primaryKey = 'id_konversi';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_versi',
        'skor_min',
        'skor_max',
        'nilai_angka',
        'nilai_huruf',
        'status_kelulusan',
        'urutan'
    ];

    protected $useTimestamps = false;
}
