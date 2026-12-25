<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * BUG-21: kotak "Sertakan kolom No. Urut" pada form ekspor biodata harus benar-benar
 * menghilangkan kolom No. saat tidak dicentang.
 *
 * Browser tidak mengirim checkbox yang tidak dicentang, sedangkan exportBiodataExcel()
 * menganggap include_no yang tidak ada sebagai '1'. Test ini menirukan cara browser
 * menyusun query string dari isian include_no di form, lalu membaca hasilnya seperti PHP.
 *
 * @internal
 */
final class EksporBiodataKolomNoTest extends CIUnitTestCase
{
    /**
     * @return list<array{type: string, value: string}> isian bernama include_no di form ekspor, sesuai urutan
     */
    private function isianIncludeNo(): array
    {
        $view = (string) file_get_contents(APPPATH . 'Views/The-Graduate-Web/admin_tendik/biodata_wisuda.php');
        $this->assertSame(1, preg_match('~<form id="formExportBiodataExcel".*?</form>~s', $view, $form), 'form ekspor biodata ditemukan');

        preg_match_all('~<input\b[^>]*\bname="include_no"[^>]*>~', $form[0], $m);
        $isian = [];
        foreach ($m[0] as $tag) {
            preg_match('~\btype="([^"]+)"~', $tag, $type);
            preg_match('~\bvalue="([^"]*)"~', $tag, $value);
            $isian[] = ['type' => $type[1] ?? 'text', 'value' => $value[1] ?? ''];
        }

        return $isian;
    }

    /** Nilai include_no yang diterima server bila form dikirim dengan kotak dicentang atau tidak. */
    private function nilaiDiterimaServer(bool $dicentang): ?string
    {
        $pasangan = [];
        foreach ($this->isianIncludeNo() as $isian) {
            if ($isian['type'] === 'checkbox' && ! $dicentang) {
                continue; // browser tidak mengirim checkbox yang tidak dicentang
            }
            $pasangan[] = 'include_no=' . rawurlencode($isian['value']);
        }
        parse_str(implode('&', $pasangan), $get);

        return isset($get['include_no']) ? (string) $get['include_no'] : null;
    }

    public function testKotakTidakDicentangMengirimNolSehinggaKolomNoTidakIkut(): void
    {
        $nilai = $this->nilaiDiterimaServer(false);

        $this->assertSame('0', $nilai);
        // Aturan yang sama dengan exportBiodataExcel(): hanya '1' yang menyertakan kolom No.
        $this->assertFalse((string) ($nilai ?? '1') === '1');
    }

    public function testKotakDicentangTetapMengirimSatuSehinggaKolomNoIkut(): void
    {
        $nilai = $this->nilaiDiterimaServer(true);

        $this->assertSame('1', $nilai);
        $this->assertTrue((string) ($nilai ?? '1') === '1');
    }

    public function testIsianTersembunyiBeradaSebelumKotakCentang(): void
    {
        $this->assertSame(
            [['type' => 'hidden', 'value' => '0'], ['type' => 'checkbox', 'value' => '1']],
            $this->isianIncludeNo()
        );
    }
}
