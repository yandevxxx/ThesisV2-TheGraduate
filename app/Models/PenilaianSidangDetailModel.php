<?php

namespace App\Models;

use CodeIgniter\Model;

class PenilaianSidangDetailModel extends Model
{
    protected $table = 'penilaian_sidang_detail';
    protected $primaryKey = 'id_detail';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'id_sidang_skripsi',
        'id_penilai',
        'peran_penilai',
        'id_versi',
        'id_kriteria',
        'id_tingkat',
        'nilai',
        'created_at',
        'updated_at',
    ];

    public function getNilaiByVersi($idSidang, $idPenilai, $peran, $idVersi)
    {
        return $this->where([
            'id_sidang_skripsi' => $idSidang,
            'id_penilai'        => $idPenilai,
            'peran_penilai'     => $peran,
            'id_versi'          => $idVersi,
        ])->findAll();
    }

    public function simpanNilaiKriteria(array $data)
    {
        $kondisi = [
            'id_sidang_skripsi' => $data['id_sidang_skripsi'],
            'id_penilai'        => $data['id_penilai'],
            'peran_penilai'     => $data['peran_penilai'],
            'id_versi'          => $data['id_versi'],
            'id_kriteria'       => $data['id_kriteria'],
        ];

        $existing = $this->where($kondisi)->first();

        $dataSimpan = [
            'id_tingkat' => $data['id_tingkat'],
            'nilai'      => $data['nilai'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            return $this->update(
                $existing['id_detail'],
                $dataSimpan
            );
        }

        return $this->insert(array_merge(
            $kondisi,
            $dataSimpan,
            ['created_at' => date('Y-m-d H:i:s')]
        ));
    }

    public function hapusNilaiBySidang($idSidang, $idPenilai, $peran, $idVersi)
    {
        return $this->where([
            'id_sidang_skripsi' => $idSidang,
            'id_penilai'        => $idPenilai,
            'peran_penilai'     => $peran,
            'id_versi'          => $idVersi,
        ])->delete();
    }
}
