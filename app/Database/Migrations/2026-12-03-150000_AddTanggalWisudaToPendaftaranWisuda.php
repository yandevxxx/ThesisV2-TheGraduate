<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-36 - Penambahan kolom tanggal_wisuda pada tabel pendaftaran_wisuda
 * untuk menyimpan tanggal wisuda saat Staf/Prodi menetapkan calon wisudawan menjadi wisudawan.
 */
class AddTanggalWisudaToPendaftaranWisuda extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pendaftaran_wisuda')) {
            return;
        }

        if (! $this->db->fieldExists('tanggal_wisuda', 'pendaftaran_wisuda')) {
            $this->forge->addColumn('pendaftaran_wisuda', [
                'tanggal_wisuda' => [
                    'type'  => 'DATE',
                    'null'  => true,
                    'after' => 'tgl_approval_wisudawan',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pendaftaran_wisuda') && $this->db->fieldExists('tanggal_wisuda', 'pendaftaran_wisuda')) {
            $this->forge->dropColumn('pendaftaran_wisuda', 'tanggal_wisuda');
        }
    }
}
