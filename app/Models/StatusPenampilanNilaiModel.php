
<?php

namespace App\Models;

use CodeIgniter\Model;

class StatusPenampilanNilaiModel extends Model
{
    protected $table = 'status_penampilan_nilai';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'id_sidang_skripsi',
        'id_penilai',
        'peran_penilai',
        'ditampilkan'
    ];

    protected $useTimestamps = false;
}
