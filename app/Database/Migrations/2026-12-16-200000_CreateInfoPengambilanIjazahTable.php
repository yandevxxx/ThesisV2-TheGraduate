<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-57 - Pengaturan lokasi, jadwal pengambilan, dan dokumen yang harus dibawa
 * per periode (semester) untuk notifikasi email "Ijazah Siap Diambil".
 */
class CreateInfoPengambilanIjazahTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('info_pengambilan_ijazah')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_semester' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'lokasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'jadwal_pengambilan' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'dokumen_dibawa' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'diperbarui_oleh_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'diperbarui_oleh_nama' => [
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
        $this->forge->addUniqueKey('kode_semester');
        $this->forge->createTable('info_pengambilan_ijazah', true);
    }

    public function down()
    {
        if ($this->db->tableExists('info_pengambilan_ijazah')) {
            $this->forge->dropTable('info_pengambilan_ijazah', true);
        }
    }
}
