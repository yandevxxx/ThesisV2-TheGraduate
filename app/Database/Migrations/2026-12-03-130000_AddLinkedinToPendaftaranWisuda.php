<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-32: URL profil LinkedIn (opsional) pada Biodata Wisuda.
 */
class AddLinkedinToPendaftaranWisuda extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('pendaftaran_wisuda') || $this->db->fieldExists('linkedin', 'pendaftaran_wisuda')) {
            return;
        }

        $this->forge->addColumn('pendaftaran_wisuda', [
            'linkedin' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'email',
            ],
        ]);
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('pendaftaran_wisuda') && $this->db->fieldExists('linkedin', 'pendaftaran_wisuda')) {
            $this->forge->dropColumn('pendaftaran_wisuda', 'linkedin');
        }
    }
}
