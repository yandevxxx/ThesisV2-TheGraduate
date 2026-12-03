<?php

namespace Tests\Unit;

use App\Controllers\TheGraduateWeb\PendaftaranWisudaController;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * B-30a - Syarat akses form pendaftaran wisuda (opsi C: berkas wisuda).
 *
 * @internal
 */
final class PendaftaranWisudaSyaratTest extends CIUnitTestCase
{
    public function testSklTerbitHanyaBilaDisetujuiDanBerkasResmiSudahDiunggah(): void
    {
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(null));
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(['status' => 'menunggu', 'file_skl' => null]));
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(['status' => 'proses', 'file_skl' => null]));
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(['status' => 'ditolak', 'file_skl' => 'x.pdf']));
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(['status' => 'disetujui', 'file_skl' => null]), 'Disetujui tanpa berkas resmi belum terbit');
        $this->assertFalse(PendaftaranWisudaController::isSklTerbit(['status' => 'disetujui', 'file_skl' => '  ']));
        $this->assertTrue(PendaftaranWisudaController::isSklTerbit(['status' => 'DISETUJUI', 'file_skl' => 'SKL_Resmi_x.pdf']));
    }

    public function testSemuaSyaratDilaporkanBesertaStatusnya(): void
    {
        $syarat = PendaftaranWisudaController::syaratPendaftaranWisuda(false, false, null);

        $this->assertSame(['terplot', 'tracer_awal', 'skl_terbit'], array_column($syarat, 'kunci'));
        $this->assertSame([false, false, false], array_column($syarat, 'terpenuhi'));
        $this->assertSame('graduate/tracer_studi', $syarat[1]['link']);
        $this->assertSame('graduate/skl', $syarat[2]['link']);
    }

    /**
     * @dataProvider keteranganSklProvider
     */
    public function testKeteranganSklSesuaiStatus(?array $pengajuan, bool $terbit, string $potonganKeterangan): void
    {
        $skl = PendaftaranWisudaController::syaratPendaftaranWisuda(true, true, $pengajuan)[2];

        $this->assertSame($terbit, $skl['terpenuhi']);
        $this->assertStringContainsString($potonganKeterangan, $skl['keterangan']);
        $this->assertSame($terbit ? null : 'graduate/skl', $skl['link']);
    }

    public function keteranganSklProvider(): array
    {
        return [
            'belum mengajukan'      => [null, false, 'belum mengajukan SKL'],
            'menunggu'              => [['status' => 'menunggu'], false, 'menunggu verifikasi'],
            'proses'                => [['status' => 'proses'], false, 'sedang diproses'],
            'ditolak'               => [['status' => 'ditolak'], false, 'ditolak'],
            'disetujui tanpa berkas' => [['status' => 'disetujui', 'file_skl' => null], false, 'belum diunggah oleh Staf'],
            'terbit'                => [['status' => 'disetujui', 'file_skl' => 'a.pdf', 'tgl_terbit' => '2026-12-01'], true, 'terbit pada 01/12/2026'],
        ];
    }

    public function testDaftarSyaratDirenderDenganStatusDanTautan(): void
    {
        $html = view('The-Graduate-Web/mahasiswa/_syarat_pendaftaran_wisuda', [
            'syaratPendaftaran' => PendaftaranWisudaController::syaratPendaftaranWisuda(true, false, ['status' => 'proses']),
        ]);

        $this->assertStringContainsString('2 belum terpenuhi', $html);
        $this->assertStringContainsString('data-syarat="terplot" data-terpenuhi="1"', $html);
        $this->assertStringContainsString('data-syarat="tracer_awal" data-terpenuhi="0"', $html);
        $this->assertStringContainsString('data-syarat="skl_terbit" data-terpenuhi="0"', $html);
        $this->assertStringContainsString('graduate/tracer_studi', $html);
        $this->assertStringContainsString('SKL sedang diproses oleh Staf.', $html);

        $htmlLengkap = view('The-Graduate-Web/mahasiswa/_syarat_pendaftaran_wisuda', [
            'syaratPendaftaran' => PendaftaranWisudaController::syaratPendaftaranWisuda(true, true, ['status' => 'disetujui', 'file_skl' => 'a.pdf']),
        ]);
        $this->assertStringContainsString('Semua terpenuhi', $htmlLengkap);
    }

    public function testSubmitBerkasMemakaiDefinisiSklTerbit(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Controllers/TheGraduateWeb/PendaftaranWisudaController.php');

        $this->assertStringContainsString("if (! \$this->isSklApproved(\$npm))", $source, 'submitBerkas wajib memeriksa SKL terbit di server');
        $this->assertStringContainsString("'isSklApproved'        => \$isSklApproved", $source);
        $this->assertStringContainsString('$isSklApproved = self::isSklTerbit($pengajuanSkl);', $source);
    }
}
