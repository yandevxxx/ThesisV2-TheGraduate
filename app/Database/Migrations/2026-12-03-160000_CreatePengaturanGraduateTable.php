<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-38 - Tabel pengaturan_graduate untuk menyimpan konfigurasi dinamis The Graduate,
 * termasuk tautan Google Form Tracer Study Lanjutan.
 */
class CreatePengaturanGraduateTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('pengaturan_graduate')) {
            return;
        }

        $this->forge->addField([
            'kunci' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'nilai' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'diperbarui_oleh' => [
                'type' => 'INT',
                'null' => true,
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

        $this->forge->addKey('kunci', true);
        $this->forge->createTable('pengaturan_graduate', true);
    }

    public function down()
    {
        if ($this->db->tableExists('pengaturan_graduate')) {
            $this->forge->dropTable('pengaturan_graduate', true);
        }
    }
}
