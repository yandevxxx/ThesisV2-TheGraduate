<?php

namespace App\Commands;

use App\Libraries\GraduateInputValidator;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Memindahkan berkas unggahan The Graduate versi lama dari webroot
 * (public/uploads/graduate/...) ke penyimpanan privat writable/uploads/graduate/...
 *
 * Nama berkas tidak diubah, sehingga data di database tetap valid dan
 * GraduateInputValidator::resolveGraduateUploadPath() langsung menemukannya.
 *
 *   php spark graduate:pindahkan-berkas-lama --dry-run
 *   php spark graduate:pindahkan-berkas-lama
 */
class PindahkanBerkasLamaGraduate extends BaseCommand
{
    /** Folder yang dipindahkan. */
    public const SUBFOLDERS = ['skl', 'skl_resmi', 'berkas', 'foto'];

    /** Berkas penjaga folder yang tetap di tempat. */
    private const KEEP = ['.htaccess', 'index.html'];

    protected $group       = 'Graduate';
    protected $name        = 'graduate:pindahkan-berkas-lama';
    protected $description = 'Memindahkan berkas unggahan lama The Graduate dari public/ ke writable/ (di luar webroot).';
    protected $usage       = 'graduate:pindahkan-berkas-lama [--dry-run]';
    protected $options     = [
        '--dry-run' => 'Tampilkan berkas yang akan dipindahkan tanpa mengubah apa pun.',
    ];

    public function run(array $params)
    {
        $dryRun = CLI::getOption('dry-run') !== null || in_array('--dry-run', $params, true);
        $hasil  = self::pindahkan(rtrim(FCPATH, '\\/') . '/uploads/graduate', $dryRun);

        foreach ($hasil['log'] as $baris) {
            CLI::write($baris);
        }

        CLI::newLine();
        CLI::write(sprintf(
            '%s: %d dipindahkan, %d duplikat identik dibersihkan, %d konflik dilewati.',
            $dryRun ? 'DRY-RUN' : 'Selesai',
            $hasil['moved'],
            $hasil['deduped'],
            $hasil['conflicts']
        ), $hasil['conflicts'] > 0 ? 'yellow' : 'green');
    }

    /**
     * @return array{moved: int, deduped: int, conflicts: int, log: string[]}
     */
    public static function pindahkan(string $publicBase, bool $dryRun): array
    {
        $hasil = ['moved' => 0, 'deduped' => 0, 'conflicts' => 0, 'log' => []];

        foreach (self::SUBFOLDERS as $sub) {
            $srcDir = rtrim($publicBase, '\\/') . DIRECTORY_SEPARATOR . $sub;
            if (! is_dir($srcDir)) {
                continue;
            }

            $dstDir = GraduateInputValidator::graduateUploadDir($sub);

            foreach (scandir($srcDir) ?: [] as $nama) {
                $src = $srcDir . DIRECTORY_SEPARATOR . $nama;
                if ($nama === '.' || $nama === '..' || in_array($nama, self::KEEP, true) || ! is_file($src)) {
                    continue;
                }

                $dst = $dstDir . $nama;

                if (is_file($dst)) {
                    if (hash_file('sha256', $src) === hash_file('sha256', $dst)) {
                        $hasil['deduped']++;
                        $hasil['log'][] = "[duplikat] {$sub}/{$nama} sudah ada di writable/, salinan publik dihapus";
                        if (! $dryRun) {
                            @unlink($src);
                        }
                    } else {
                        $hasil['conflicts']++;
                        $hasil['log'][] = "[KONFLIK]  {$sub}/{$nama} berbeda dengan versi di writable/, dilewati (periksa manual)";
                    }

                    continue;
                }

                $hasil['moved']++;
                $hasil['log'][] = "[pindah]   {$sub}/{$nama}";

                if (! $dryRun) {
                    if (! is_dir($dstDir)) {
                        @mkdir($dstDir, 0755, true);
                    }
                    if (! @rename($src, $dst)) {
                        // rename lintas drive/partisi bisa gagal: salin lalu hapus.
                        if (@copy($src, $dst) && hash_file('sha256', $src) === hash_file('sha256', $dst)) {
                            @unlink($src);
                        } else {
                            $hasil['moved']--;
                            $hasil['conflicts']++;
                            $hasil['log'][] = "[GAGAL]    {$sub}/{$nama} tidak dapat dipindahkan";
                        }
                    }
                }
            }
        }

        return $hasil;
    }
}
