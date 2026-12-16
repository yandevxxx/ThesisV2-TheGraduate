<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-52 / B-21b: menyimpan alamat Gmail yang diisi mahasiswa pada pengajuan SKL.
 * Alamat ini menjadi tujuan utama notifikasi email "SKL siap diunduh".
 */
class AddEmailToPengajuanSkl extends Migration
{
    public function up()
    {
        // Hindari cache nama kolom yang usang bila tabel diubah dalam proses yang sama.
        $this->db->resetDataCache();

        if (! $this->db->tableExists('pengajuan_skl') || $this->db->fieldExists('email', 'pengajuan_skl')) {
            return;
        }

        $this->forge->addColumn('pengajuan_skl', [
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'nama',
            ],
        ]);
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('pengajuan_skl') && $this->db->fieldExists('email', 'pengajuan_skl')) {
            $this->forge->dropColumn('pengajuan_skl', 'email');
        }
    }
}
