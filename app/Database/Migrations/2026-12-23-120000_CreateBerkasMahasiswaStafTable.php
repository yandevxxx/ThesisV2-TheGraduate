<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-70 s.d. B-76 - Berkas mahasiswa terplot yang diunggah manual oleh Staf
 * (berita acara, surat undangan, surat tugas pembimbing, surat tugas penguji).
 * Satu berkas per jenis per mahasiswa; unggah ulang menggantikan berkas lama.
 */
class CreateBerkasMahasiswaStafTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('berkas_mahasiswa_staf')) {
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
            'jenis' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'nama_asli' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'ukuran_kb' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'diunggah_oleh' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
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
        $this->forge->addUniqueKey(['npm', 'jenis']);
        $this->forge->createTable('berkas_mahasiswa_staf', true);
    }

    public function down()
    {
        $this->forge->dropTable('berkas_mahasiswa_staf', true);
    }
}
