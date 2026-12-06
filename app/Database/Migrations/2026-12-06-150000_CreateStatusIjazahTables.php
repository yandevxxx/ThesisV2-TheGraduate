<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-47 - Status ijazah per lulusan (Belum Siap / Siap Diambil / Sudah Diambil).
 *
 * status_ijazah          : status terkini, satu baris per NPM.
 * riwayat_status_ijazah  : jejak setiap perubahan (tanggal & nama Staf pencatat).
 */
class CreateStatusIjazahTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('status_ijazah')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'npm'               => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'BELUM_SIAP', 'null' => false],
                'dicatat_oleh_id'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'dicatat_oleh_nama' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'dicatat_pada'      => ['type' => 'DATETIME', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('npm');
            $this->forge->createTable('status_ijazah', true);
        }

        if (! $this->db->tableExists('riwayat_status_ijazah')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'npm'               => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false],
                'status_lama'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'status_baru'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false],
                'dicatat_oleh_id'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'dicatat_oleh_nama' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => false],
                'dicatat_pada'      => ['type' => 'DATETIME', 'null' => false],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('npm');
            $this->forge->createTable('riwayat_status_ijazah', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('riwayat_status_ijazah', true);
        $this->forge->dropTable('status_ijazah', true);
    }
}
