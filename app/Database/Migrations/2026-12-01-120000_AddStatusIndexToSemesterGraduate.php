<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambah index pada semester_graduate.status.
 *
 * Hasil pemantauan resource (J.620100.045.01) menunjukkan query
 * "SELECT * FROM semester_graduate WHERE status = ? LIMIT ?" dari
 * SemesterGraduateModel::getActiveSemester() dijalankan di hampir setiap
 * halaman The Graduate tanpa memakai index.
 */
class AddStatusIndexToSemesterGraduate extends Migration
{
    private const INDEX = 'idx_semester_graduate_status';

    public function up()
    {
        if (! $this->db->tableExists('semester_graduate') || $this->hasIndex()) {
            return;
        }

        $this->db->query('CREATE INDEX ' . self::INDEX . ' ON ' . $this->db->prefixTable('semester_graduate') . ' (status)');
    }

    public function down()
    {
        if (! $this->db->tableExists('semester_graduate') || ! $this->hasIndex()) {
            return;
        }

        // SQLite (dipakai unit test) tidak mengenal klausa "ON <tabel>" pada DROP INDEX.
        $this->db->query($this->db->DBDriver === 'SQLite3'
            ? 'DROP INDEX ' . self::INDEX
            : 'DROP INDEX ' . self::INDEX . ' ON ' . $this->db->prefixTable('semester_graduate'));
    }

    private function hasIndex(): bool
    {
        foreach ($this->db->getIndexData('semester_graduate') as $index) {
            if ($index->name === self::INDEX) {
                return true;
            }
        }

        return false;
    }
}
