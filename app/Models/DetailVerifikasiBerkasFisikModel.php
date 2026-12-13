<?php

namespace App\Models;

use CodeIgniter\Model;

class DetailVerifikasiBerkasFisikModel extends Model
{
    protected $table = 'detail_verifikasi_berkas_fisik';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'id_verifikasi',
        'nama_berkas',
        'is_lengkap'
    ];
}