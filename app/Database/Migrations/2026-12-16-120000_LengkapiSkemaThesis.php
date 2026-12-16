<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Melengkapi tabel dan kolom TheSIS yang sudah dipakai kode tetapi belum
 * punya migration (notifikasi kaprodi, riwayat komentar pengajuan skripsi,
 * verifikasi berkas fisik, detail sumber proposal, dan SKS mata kuliah).
 *
 * Setiap tabel/kolom dicek dulu, jadi aman untuk database yang sudah
 * memilikinya. Perhatian: down() menghapus tabel dan kolom ini beserta
 * isinya, termasuk yang sudah ada sebelum migration dijalankan.
 *
 * Kolom proposal.file_proposal_revisi dan file_keterangan_revisi ditangani
 * oleh migration 2026-12-08-120000_AddProposalRevisionFiles.
 */
class LengkapiSkemaThesis extends Migration
{
    private const OPSI_TABEL = [
        'ENGINE'        => 'InnoDB',
        'CHARACTER SET' => 'utf8mb4',
        'COLLATE'       => 'utf8mb4_general_ci',
    ];

    private const SUMBER_LAMA = "'Sendiri','Dosen','Teman','Keluarga'";
    private const SUMBER_BARU = "'Sendiri','Dosen','Teman','Keluarga','Eksternal'";

    public function up()
    {
        $this->db->resetDataCache();

        $this->buatNotifikasiKaprodi();
        $this->buatRiwayatKomentar();
        $this->buatPersyaratanBerkasFisik();
        $this->buatVerifikasiBerkasFisik();
        $this->buatDetailVerifikasiBerkasFisik();

        foreach ($this->kolomBaru() as $tabel => $daftarKolom) {
            foreach ($daftarKolom as $nama => $definisi) {
                if (! $this->db->fieldExists($nama, $tabel)) {
                    $this->forge->addColumn($tabel, [$nama => $definisi]);
                }
            }
        }

        // SQLite (unit test) tidak mengenal ENUM dan MODIFY COLUMN.
        if ($this->db->DBDriver === 'MySQLi') {
            // Controller menerima daftar kode mata kuliah sampai 65.535 karakter.
            $this->db->query('ALTER TABLE mahasiswa
                MODIFY mk_sedang_diambil TEXT NULL,
                MODIFY mk_akan_diambil TEXT NULL');

            $this->ubahEnumSumber(self::SUMBER_BARU);
        }

        $this->db->resetDataCache();
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->DBDriver === 'MySQLi') {
            foreach (['proposal', 'skripsi'] as $tabel) {
                if ($this->db->table($tabel)->where('sumber', 'Eksternal')->countAllResults() > 0) {
                    throw new RuntimeException("Rollback dibatalkan: tabel {$tabel} masih memiliki data dengan sumber Eksternal.");
                }
            }

            $this->ubahEnumSumber(self::SUMBER_LAMA);
            // mk_sedang_diambil dan mk_akan_diambil tetap TEXT agar isinya tidak terpotong.
        }

        foreach ($this->kolomBaru() as $tabel => $daftarKolom) {
            foreach (array_keys($daftarKolom) as $nama) {
                if ($this->db->fieldExists($nama, $tabel)) {
                    $this->forge->dropColumn($tabel, $nama);
                }
            }
        }

        foreach ([
            'detail_verifikasi_berkas_fisik',
            'verifikasi_berkas_fisik',
            'persyaratan_berkas_fisik',
            'riwayat_komentar_pengajuan_skripsi',
            'notifikasi_kaprodi',
        ] as $tabel) {
            $this->forge->dropTable($tabel, true);
        }

        $this->db->resetDataCache();
    }

    private function kolomBaru(): array
    {
        $teks    = ['type' => 'TEXT', 'null' => true];
        $varchar = static fn (int $panjang): array => ['type' => 'VARCHAR', 'constraint' => $panjang, 'null' => true];

        return [
            'mahasiswa' => [
                'mk_wajib_sudah_lulus' => $teks,
                'alasan_penolakan'     => $teks,
            ],
            'mata_kuliah' => [
                // NULL = SKS belum diisi kaprodi.
                'sks' => ['type' => 'INT', 'null' => true],
            ],
            'proposal' => [
                'nama_dosen_sumber'         => $varchar(255),
                'nama_institusi'            => $varchar(255),
                'rekomendasi_jenis_skripsi' => $varchar(50),
            ],
        ];
    }

    private function ubahEnumSumber(string $pilihan): void
    {
        foreach (['proposal', 'skripsi'] as $tabel) {
            $this->db->query("ALTER TABLE {$tabel} MODIFY sumber ENUM({$pilihan})
                CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL");
        }
    }

    private function opsiTabel(): array
    {
        return $this->db->DBDriver === 'MySQLi' ? self::OPSI_TABEL : [];
    }

    private function kolomId(): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true];
    }

    private function buatNotifikasiKaprodi(): void
    {
        if ($this->db->tableExists('notifikasi_kaprodi')) {
            return;
        }

        $this->forge->addField([
            'id'              => $this->kolomId(),
            'id_prodi'        => ['type' => 'INT', 'constraint' => 11],
            'kategori'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'jenis_event'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'jenis_referensi' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            // Berisi id baris atau NPM, tergantung jenis_referensi.
            'referensi_id'    => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'pesan'           => ['type' => 'TEXT'],
            'link'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_read'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['id_prodi', 'is_read']);
        $this->forge->addKey(['jenis_referensi', 'referensi_id']);
        $this->forge->createTable('notifikasi_kaprodi', true, $this->opsiTabel());
    }

    private function buatRiwayatKomentar(): void
    {
        if ($this->db->tableExists('riwayat_komentar_pengajuan_skripsi')) {
            return;
        }

        $this->forge->addField([
            'id'        => $this->kolomId(),
            'npm'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'id_tendik' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'pesan'     => ['type' => 'TEXT'],
        ]);
        // Penolakan oleh Tendik tidak mengirim tanggal, jadi diisi database.
        $this->forge->addField('tanggal_pesan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP');
        $this->forge->addKey('id', true);
        $this->forge->addKey('npm');
        $this->forge->createTable('riwayat_komentar_pengajuan_skripsi', true, $this->opsiTabel());
    }

    private function buatPersyaratanBerkasFisik(): void
    {
        if ($this->db->tableExists('persyaratan_berkas_fisik')) {
            return;
        }

        $this->forge->addField([
            'id'          => $this->kolomId(),
            'nama_berkas' => ['type' => 'VARCHAR', 'constraint' => 150],
            'aktif'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama_berkas');
        $this->forge->createTable('persyaratan_berkas_fisik', true, $this->opsiTabel());
    }

    private function buatVerifikasiBerkasFisik(): void
    {
        if ($this->db->tableExists('verifikasi_berkas_fisik')) {
            return;
        }

        $this->forge->addField([
            'id'                 => $this->kolomId(),
            'npm'                => ['type' => 'VARCHAR', 'constraint' => 10],
            'id_akun_tendik'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            // PROSES, LENGKAP, atau TIDAK_LENGKAP.
            'status_verifikasi'  => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PROSES'],
            'catatan'            => ['type' => 'TEXT', 'null' => true],
            'tanggal_verifikasi' => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('npm');
        $this->forge->createTable('verifikasi_berkas_fisik', true, $this->opsiTabel());
    }

    private function buatDetailVerifikasiBerkasFisik(): void
    {
        if ($this->db->tableExists('detail_verifikasi_berkas_fisik')) {
            return;
        }

        // Tanpa foreign key: tabel induk yang dibuat manual bisa memakai tipe id berbeda.
        $this->forge->addField([
            'id'            => $this->kolomId(),
            'id_verifikasi' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_berkas'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_lengkap'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('id_verifikasi');
        $this->forge->createTable('detail_verifikasi_berkas_fisik', true, $this->opsiTabel());
    }
}
