<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-42 - Tabel pengambilan_ijazah untuk mencatat pengajuan pengambilan ijazah
 * oleh mahasiswa yang sudah berstatus wisudawan.
 */
class CreatePengambilanIjazahTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('pengambilan_ijazah')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'pendaftaran_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'npm' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'nama' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'prodi' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'kode_semester' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'jenis_berkas' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'HARDCOVER',
                'null'       => false,
            ],
            'file_berkas' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'tanggal_pengambilan' => [
                'type' => 'DATE',
                'null' => false,
            ],
            'jenis_penerima' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'DIRI_SENDIRI',
                'null'       => false,
            ],
            'nama_penerima' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'hubungan_penerima' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'default'    => 'MENUNGGU',
                'null'       => false,
            ],
            'catatan_staf' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'diverifikasi_oleh' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'diverifikasi_pada' => [
                'type' => 'DATETIME',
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

        $this->forge->addKey('id', true);
        $this->forge->addKey('npm');
        $this->forge->createTable('pengambilan_ijazah', true);
    }

    public function down()
    {
        if ($this->db->tableExists('pengambilan_ijazah')) {
            $this->forge->dropTable('pengambilan_ijazah', true);
        }
    }
}
