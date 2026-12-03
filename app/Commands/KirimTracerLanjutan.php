<?php

namespace App\Commands;

use App\Libraries\TracerLanjutanNotifier;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * B-39 & B-40 - Command terjadwal untuk mengirim notifikasi Tracer Study Lanjutan
 * yang jatuh tempo hari ini (otomatis 2 tahun sejak SK Yudisium atau jadwal kustom Staf/Prodi).
 *
 * Contoh cron harian (08:00):
 *   0 8 * * * cd /path/to/project && php spark graduate:kirim-tracer-lanjutan
 *
 * Contoh simulasi/uji:
 *   php spark graduate:kirim-tracer-lanjutan --tanggal=2026-12-03 --dry-run
 */
class KirimTracerLanjutan extends BaseCommand
{
    protected $group       = 'Graduate';
    protected $name        = 'graduate:kirim-tracer-lanjutan';
    protected $description = 'Mengirim notifikasi email Tracer Study Lanjutan otomatis (2 tahun sejak SK Yudisium atau jadwal kustom Staf/Prodi).';
    protected $usage       = 'graduate:kirim-tracer-lanjutan [--tanggal YYYY-MM-DD] [--dry-run]';
    protected $options     = [
        '--tanggal' => 'Tanggal acuan pengecekan (format YYYY-MM-DD, default hari ini).',
        '--dry-run' => 'Simulasi tanpa mengirim email dan tanpa mengubah database.',
    ];

    public function run(array $params)
    {
        $tanggal = CLI::getOption('tanggal');
        $dryRun  = CLI::getOption('dry-run') !== null;

        if ($tanggal !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            CLI::error('Format --tanggal harus YYYY-MM-DD (contoh: 2026-12-03).');
            return;
        }

        $res = TracerLanjutanNotifier::prosesJadwalHariIni($tanggal ?: null, $dryRun);

        CLI::write(
            sprintf(
                '[%s] Mode: %s | Kandidat jatuh tempo: %d | Terkirim: %d | Gagal: %d | Tanpa email: %d',
                $res['tanggal'],
                $dryRun ? 'DRY-RUN' : 'LIVE',
                $res['kandidat'],
                $res['terkirim'],
                $res['gagal'],
                $res['tanpa_email']
            ),
            $res['gagal'] > 0 ? 'yellow' : 'green'
        );

        foreach ($res['detail'] as $item) {
            CLI::write(sprintf(
                '  - %s (%s) [%s] -> %s : %s',
                $item['nama'],
                $item['npm'],
                $item['sumber'],
                $item['email'] ?? '(tanpa email)',
                $item['status']
            ));
        }
    }
}
