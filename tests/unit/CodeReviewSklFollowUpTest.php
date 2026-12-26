<?php

namespace Tests\Unit;

use App\Libraries\GraduateInputValidator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tindak lanjut code review commit d99b5be (unduh template SKL).
 *
 * Temuan yang diuji:
 * - CR-1: regex sanitasi nama file tidak menghapus karakter berbahaya.
 * - CR-2: return ganda yang tidak pernah tercapai di downloadTemplateSkl().
 * - CR-3: Dompdf mengizinkan pengambilan sumber daya remote padahal tidak diperlukan.
 *
 * @internal
 */
final class CodeReviewSklFollowUpTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{string|null, string}>
     */
    public static function namaFile(): iterable
    {
        yield 'nama biasa tidak berubah' => ['Agus Widayat', 'Agus Widayat'];
        yield 'garis miring dihapus' => ['Budi/Santoso', 'BudiSantoso'];
        yield 'backslash dihapus' => ['Joko\\Widodo', 'JokoWidodo'];
        yield 'tanda kutip dihapus' => ['Ani "Nur" Aini', 'Ani Nur Aini'];
        yield 'karakter terlarang windows dihapus' => ['Rudi:Hartono*?', 'RudiHartono'];
        yield 'kurung sudut dan pipa dihapus' => ['Siti<x>|y', 'Sitixy'];
        yield 'karakter kontrol dihapus' => ["Dewi\r\nLestari", 'DewiLestari'];
        yield 'spasi berlebih dirapikan' => ['  Siti    Nurhaliza  ', 'Siti Nurhaliza'];
        yield 'huruf non-ascii dipertahankan' => ['Zoë Ñúñez', 'Zoë Ñúñez'];
        yield 'kosong memakai fallback' => ['', 'Mahasiswa'];
        yield 'null memakai fallback' => [null, 'Mahasiswa'];
        yield 'hanya karakter terlarang memakai fallback' => ['/\\:*?"<>|', 'Mahasiswa'];
    }

    /**
     * @dataProvider namaFile
     */
    public function testSanitasiNamaFileUnduhan(?string $input, string $expected): void
    {
        $this->assertSame($expected, GraduateInputValidator::sanitizeDownloadName($input));
    }

    public function testNamaFileDibatasiPanjangnya(): void
    {
        $hasil = GraduateInputValidator::sanitizeDownloadName(str_repeat('A', 250));

        $this->assertSame(100, mb_strlen($hasil));
    }

    public function testControllerMemakaiFungsiSanitasi(): void
    {
        $src = $this->downloadTemplateSklSource();

        $this->assertStringContainsString('GraduateInputValidator::sanitizeDownloadName(', $src);
        $this->assertStringNotContainsString("preg_replace('[/", $src, 'Regex sanitasi lama yang salah tidak boleh dipakai lagi.');
    }

    public function testTidakAdaReturnGandaYangTidakTercapai(): void
    {
        $src = (string) preg_replace('/\s+/', ' ', $this->downloadTemplateSklSource());
        $stream = 'return $this->response->download($fileName, (string) $dompdf->output(), true);';

        // Lewat response CI agar Content-Type menjadi application/pdf, bukan text/html.
        $this->assertSame(2, substr_count($src, $stream));
        $this->assertStringNotContainsString('->stream(', $src);

        $this->assertStringNotContainsString($stream . ' ' . $stream, $src);
    }

    public function testDompdfTidakMengambilSumberDayaRemote(): void
    {
        $src = $this->downloadTemplateSklSource();

        $this->assertStringNotContainsString("set('isRemoteEnabled', true)", $src);
        $this->assertSame(2, substr_count($src, "set('isRemoteEnabled', false)"));
    }

    private function downloadTemplateSklSource(): string
    {
        $ref   = new \ReflectionMethod(\App\Controllers\TheGraduateWeb\SklController::class, 'downloadTemplateSkl');
        $lines = file($ref->getFileName());

        return implode('', array_slice($lines, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));
    }
}
