<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * B-48 - Tampilan responsif The Graduate.
 *
 * Pengukuran tata letak sebenarnya (360/412/768/1366 px) dilakukan di browser; test ini menjaga
 * agar lapisan responsif tetap terpasang dan tabel tidak memaksa scroll horizontal seluruh halaman.
 *
 * @internal
 */
final class GraduateResponsifTest extends CIUnitTestCase
{
    private const VIEWS = APPPATH . 'Views/The-Graduate-Web/';

    public function testLayoutMemuatCssResponsifDanViewport(): void
    {
        $template = (string) file_get_contents(self::VIEWS . 'layout/template.php');

        $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1', $template);
        $this->assertStringContainsString('assets/css/graduate-responsive.css', $template);
        $this->assertFileExists(FCPATH . 'assets/css/graduate-responsive.css');

        // CSS dimuat setelah sb-admin-2 & style.css agar menimpa aturan bawaan.
        $this->assertGreaterThan(
            strpos($template, 'assets/css/style.css'),
            strpos($template, 'assets/css/graduate-responsive.css')
        );
    }

    public function testSidebarDisembunyikanDiHpDanTabelDibungkusOtomatis(): void
    {
        $template = (string) file_get_contents(self::VIEWS . 'layout/template.php');

        $this->assertMatchesRegularExpression('/window\.innerWidth < 576\)\s*\{\s*\$\(\'body\'\)\.addClass\(\'sidebar-toggled\'\)/', $template);
        $this->assertStringContainsString("\$(this).wrap('<div class=\"table-responsive\"></div>')", $template);
    }

    public function testPetunjukGeserTabelHanyaTampilBilaTabelMelebar(): void
    {
        $template = (string) file_get_contents(self::VIEWS . 'layout/template.php');
        $css      = (string) file_get_contents(FCPATH . 'assets/css/graduate-responsive.css');

        $this->assertStringContainsString('Geser tabel ke samping untuk melihat kolom lainnya', $template);
        $this->assertStringContainsString("toggleClass('is-visible', melebar && ! diUjung)", $template);
        $this->assertStringContainsString("\$(document).on('shown.bs.modal', perbaruiPetunjukGeser)", $template);

        // Tersembunyi secara bawaan; hanya kelas is-visible yang menampilkannya.
        $this->assertMatchesRegularExpression('/\.table-scroll-hint\s*\{[^}]*display:\s*none/', $css);
        $this->assertMatchesRegularExpression('/\.table-scroll-hint\.is-visible\s*\{\s*display:\s*flex/', $css);
    }

    public function testCssMemuatAturanHpDanLayarSentuh(): void
    {
        $css = (string) file_get_contents(FCPATH . 'assets/css/graduate-responsive.css');

        $this->assertStringContainsString('@media (max-width: 575.98px)', $css);
        $this->assertStringContainsString('@media (pointer: coarse)', $css);
        // Input >= 16px di layar sentuh agar iOS tidak memperbesar halaman saat mengetik.
        $this->assertMatchesRegularExpression('/custom-file-label\s*\{\s*font-size:\s*16px/', $css);
    }

    /**
     * Tabel data utama (bukan tabel kecil di modal) dibungkus .table-responsive langsung di view,
     * sehingga tetap dapat digulir walau JavaScript gagal dimuat.
     */
    public function testTabelUtamaDibungkusTableResponsive(): void
    {
        $tanpaPembungkus = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::VIEWS, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if (substr($path, -4) !== '.php' || strpos($path, '/dokumen/') !== false) {
                continue; // template PDF SKL dirender Dompdf, bukan browser
            }

            $html = (string) file_get_contents($path);
            // Buang isi modal: tabel detail kecil di modal ditangani pembungkus otomatis di layout.
            $html = (string) preg_replace('/<div class="modal[\s\S]*?(?=<div class="modal|<\?= \$this->endSection)/', '', $html);

            $offset = 0;
            while (($pos = strpos($html, '<table', $offset)) !== false) {
                $sebelum = substr($html, max(0, $pos - 400), min(400, $pos));
                if (strpos($sebelum, 'table-responsive') === false) {
                    $tanpaPembungkus[] = substr($path, strlen(str_replace('\\', '/', self::VIEWS)));
                }
                $offset = $pos + 6;
            }
        }

        $this->assertSame([], array_values(array_unique($tanpaPembungkus)));
    }
}
