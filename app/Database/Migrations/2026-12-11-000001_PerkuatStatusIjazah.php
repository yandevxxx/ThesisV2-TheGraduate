<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Perkuat integritas data status ijazah (tugas Prompt Bijak, Pertemuan 12).
 *
 * - CHECK constraint untuk nilai status dan format NPM 10 digit
 * - indeks komposit untuk daftar per status dan riwayat per NPM
 * - foreign key riwayat_status_ijazah.npm -> status_ijazah.npm
 *
 * Hanya dijalankan di MySQL. Unit test memakai SQLite yang tidak mendukung
 * ADD CONSTRAINT/REGEXP lewat ALTER TABLE, jadi dilewati tanpa error.
 */
class PerkuatStatusIjazah extends Migration
{
    private const STATUS   = "'BELUM_SIAP','SIAP_DIAMBIL','SUDAH_DIAMBIL'";
    private const POLA_NPM = "'^[0-9]{10}$'";

    public function up()
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            return;
        }

        $this->pastikanDataBersih();

        $this->db->query('ALTER TABLE status_ijazah
            ADD CONSTRAINT chk_si_status CHECK (status IN (' . self::STATUS . ')),
            ADD CONSTRAINT chk_si_npm    CHECK (npm REGEXP ' . self::POLA_NPM . ')');

        $this->db->query('ALTER TABLE riwayat_status_ijazah
            ADD CONSTRAINT chk_rsi_status_baru CHECK (status_baru IN (' . self::STATUS . ')),
            ADD CONSTRAINT chk_rsi_status_lama CHECK (status_lama IS NULL OR status_lama IN (' . self::STATUS . '))');

        $this->db->query('ALTER TABLE status_ijazah ADD INDEX idx_si_status_waktu (status, dicatat_pada)');
        $this->db->query('ALTER TABLE riwayat_status_ijazah ADD INDEX idx_rsi_npm_waktu (npm, dicatat_pada)');

        $this->db->query('ALTER TABLE riwayat_status_ijazah
            ADD CONSTRAINT fk_rsi_npm FOREIGN KEY (npm) REFERENCES status_ijazah (npm)
            ON UPDATE RESTRICT ON DELETE RESTRICT');
    }

    public function down()
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            return;
        }

        $this->db->query('ALTER TABLE riwayat_status_ijazah DROP FOREIGN KEY fk_rsi_npm');
        $this->db->query('ALTER TABLE riwayat_status_ijazah DROP INDEX idx_rsi_npm_waktu');
        $this->db->query('ALTER TABLE status_ijazah DROP INDEX idx_si_status_waktu');
        $this->db->query('ALTER TABLE riwayat_status_ijazah DROP CHECK chk_rsi_status_baru, DROP CHECK chk_rsi_status_lama');
        $this->db->query('ALTER TABLE status_ijazah DROP CHECK chk_si_status, DROP CHECK chk_si_npm');
    }

    // Constraint gagal dipasang jika data lama sudah kotor, jadi cek dulu dengan pesan yang jelas.
    private function pastikanDataBersih(): void
    {
        $cek = [
            'status tidak sah (status_ijazah)' =>
                'SELECT COUNT(*) n FROM status_ijazah WHERE status NOT IN (' . self::STATUS . ')',
            'NPM bukan 10 digit (status_ijazah)' =>
                'SELECT COUNT(*) n FROM status_ijazah WHERE npm NOT REGEXP ' . self::POLA_NPM,
            'status tidak sah (riwayat)' =>
                'SELECT COUNT(*) n FROM riwayat_status_ijazah WHERE status_baru NOT IN (' . self::STATUS . ')
                 OR (status_lama IS NOT NULL AND status_lama NOT IN (' . self::STATUS . '))',
            'riwayat tanpa induk' =>
                'SELECT COUNT(*) n FROM riwayat_status_ijazah r
                 LEFT JOIN status_ijazah s ON s.npm = r.npm WHERE s.id IS NULL',
        ];

        foreach ($cek as $label => $sql) {
            $n = (int) $this->db->query($sql)->getRow()->n;
            if ($n > 0) {
                throw new RuntimeException("Bersihkan data dulu: {$n} baris {$label}.");
            }
        }
    }
}
