<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Melengkapi id_prodi yang kosong pada mahasiswa_terplot_sk_yudisium dan pengajuan_skl
 * dari tabel mahasiswa.
 *
 * id_prodi terplot hanya disalin saat SK Yudisium diimpor; bila data mahasiswa baru lengkap
 * setelahnya, nilainya tertinggal NULL dan terbawa ke pengajuan SKL, sehingga Program Studi
 * tampil "-" pada email SKL. Hanya baris yang masih kosong yang diisi; aman dijalankan ulang.
 */
class BackfillIdProdiTerplotDanPengajuanSkl extends Migration
{
    private const TABLES = ['mahasiswa_terplot_sk_yudisium', 'pengajuan_skl'];

    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('mahasiswa') || ! $this->db->fieldExists('id_prodi', 'mahasiswa')) {
            return;
        }

        foreach (self::TABLES as $table) {
            if (! $this->db->tableExists($table) || ! $this->db->fieldExists('id_prodi', $table)) {
                continue;
            }

            $t = $this->db->prefixTable($table);
            $m = $this->db->prefixTable('mahasiswa');

            // Subquery berkorelasi (bukan UPDATE ... JOIN) agar jalan di MySQL maupun SQLite (DB uji).
            $this->db->query(
                "UPDATE {$t}
                 SET id_prodi = (
                     SELECT {$m}.id_prodi FROM {$m}
                     WHERE {$m}.npm = {$t}.npm AND {$m}.id_prodi > 0
                     LIMIT 1
                 )
                 WHERE (id_prodi IS NULL OR id_prodi = 0)
                   AND EXISTS (
                     SELECT 1 FROM {$m}
                     WHERE {$m}.npm = {$t}.npm AND {$m}.id_prodi > 0
                 )"
            );
        }
    }

    public function down()
    {
        // Pengisian data tidak dibatalkan: tidak bisa dibedakan dari id_prodi yang memang benar.
    }
}
