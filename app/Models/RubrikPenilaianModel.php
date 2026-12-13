<?php

namespace App\Models;

use CodeIgniter\Model;

class RubrikPenilaianModel extends Model
{
    protected $table = 'rubrik_penilaian';
    protected $primaryKey = 'id_rubrik';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_jenis_tugas_akhir',
        'nama_rubrik',
        'deskripsi'
    ];

    protected $useTimestamps = false;
}
