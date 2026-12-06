<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-46a/B-47 - Kolom pengambilan_ijazah.diverifikasi_oleh dibuat INT, padahal yang disimpan adalah
 * nama Staf verifikator. Tanpa strict mode MySQL memotong nama menjadi 0, sehingga nama hilang.
 * Ubah ke VARCHAR dan kosongkan nilai 0 yang tidak bermakna.
 */
class UbahDiverifikasiOlehPengambilanIjazah extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pengambilan_ijazah') || ! $this->db->fieldExists('diverifikasi_oleh', 'pengambilan_ijazah')) {
            return;
        }

        $this->forge->modifyColumn('pengambilan_ijazah', [
            'diverifikasi_oleh' => ['name' => 'diverifikasi_oleh', 'type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);

        $this->db->table('pengambilan_ijazah')->where('diverifikasi_oleh', '0')->update(['diverifikasi_oleh' => null]);
    }

    public function down()
    {
        // Tidak dikembalikan ke INT: nama verifikator akan hilang lagi.
    }
}
