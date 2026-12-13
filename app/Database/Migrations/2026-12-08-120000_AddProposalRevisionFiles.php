<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProposalRevisionFiles extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('proposal')) {
            throw new \RuntimeException('Tabel proposal tidak ditemukan.');
        }

        if (!$this->db->fieldExists('file_proposal_revisi', 'proposal')) {
            $this->forge->addColumn('proposal', [
                'file_proposal_revisi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
            ]);
        }

        if (!$this->db->fieldExists('file_keterangan_revisi', 'proposal')) {
            $this->forge->addColumn('proposal', [
                'file_keterangan_revisi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        if (!$this->db->tableExists('proposal')) {
            return;
        }

        foreach (['file_proposal_revisi', 'file_keterangan_revisi'] as $field) {
            if ($this->db->fieldExists($field, 'proposal')) {
                $this->forge->dropColumn('proposal', $field);
            }
        }
    }
}
