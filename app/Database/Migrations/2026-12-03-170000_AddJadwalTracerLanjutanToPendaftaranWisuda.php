<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * B-39 & B-40 - Kolom jadwal dan status pengiriman notifikasi Tracer Study Lanjutan
 * pada tabel pendaftaran_wisuda.
 *
 * - jadwal_tracer_lanjutan: tanggal kirim kustom oleh Staf/Prodi (B-40); jika NULL,
 *   sistem otomatis menggunakan tanggal_sk_yudisium + 2 tahun (B-39).
 * - pesan_tracer_lanjutan: pesan tambahan opsional untuk jadwal kustom.
 * - notif_tracer_lanjutan_dikirim_pada: timestamp terkirim agar tiap wisudawan hanya
 *   menerima notifikasi sekali (tidak duplikat antara jadwal kustom dan otomatis 2 tahun).
 */
class AddJadwalTracerLanjutanToPendaftaranWisuda extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pendaftaran_wisuda')) {
            return;
        }

        $fields = [];
        if (! $this->db->fieldExists('jadwal_tracer_lanjutan', 'pendaftaran_wisuda')) {
            $fields['jadwal_tracer_lanjutan'] = [
                'type' => 'DATE',
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('pesan_tracer_lanjutan', 'pendaftaran_wisuda')) {
            $fields['pesan_tracer_lanjutan'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! $this->db->fieldExists('notif_tracer_lanjutan_dikirim_pada', 'pendaftaran_wisuda')) {
            $fields['notif_tracer_lanjutan_dikirim_pada'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('pendaftaran_wisuda', $fields);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('pendaftaran_wisuda')) {
            return;
        }

        foreach (['jadwal_tracer_lanjutan', 'pesan_tracer_lanjutan', 'notif_tracer_lanjutan_dikirim_pada'] as $col) {
            if ($this->db->fieldExists($col, 'pendaftaran_wisuda')) {
                $this->forge->dropColumn('pendaftaran_wisuda', $col);
            }
        }
    }
}
