<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-32: data tambahan kontak mahasiswa/alumni (nomor HP baru, LinkedIn, Gmail).
 * Dipisah dari biodata wisuda agar tetap dapat diperbarui setelah biodata dikunci.
 */
class CreateDataTambahanMahasiswaTable extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if ($this->db->tableExists('data_tambahan_mahasiswa')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'npm' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'no_hp' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'linkedin' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('npm');
        $this->forge->createTable('data_tambahan_mahasiswa', true);
    }

    public function down()
    {
        $this->forge->dropTable('data_tambahan_mahasiswa', true);
    }
}
