<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-82 - Mencatat tanggal pengingat ambil ijazah terakhir per lulusan pada tabel status_ijazah.
 */
class AddPengingatTerakhirToStatusIjazah extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('status_ijazah')) {
            return;
        }

        if (! $this->db->fieldExists('pengingat_terakhir_pada', 'status_ijazah')) {
            $this->forge->addColumn('status_ijazah', [
                'pengingat_terakhir_pada' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'dicatat_pada',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('status_ijazah') && $this->db->fieldExists('pengingat_terakhir_pada', 'status_ijazah')) {
            $this->forge->dropColumn('status_ijazah', 'pengingat_terakhir_pada');
        }
    }
}
