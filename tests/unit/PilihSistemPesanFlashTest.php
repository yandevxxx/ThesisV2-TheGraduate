<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * BUG-22: halaman Pilih Sistem harus menampilkan pesan flash 'error',
 * misalnya "The Graduate belum tersedia untuk peran Anda." dari Graduate::enter().
 *
 * @internal
 */
final class PilihSistemPesanFlashTest extends CIUnitTestCase
{
    private function renderChooser(): string
    {
        return view('The-Graduate-Web/choose', [
            'title'           => 'Pilih Sisi Portal',
            'user'            => ['nama' => 'Klien Uji', 'username' => 'uji.klien'],
            'role'            => ['client'],
            'canUseGraduate'  => false,
            'graduateLanding' => 'graduate/dashboard',
            'thesisLanding'   => 'home',
        ]);
    }

    public function testPesanFlashErrorDitampilkanDanDiamankan(): void
    {
        session()->setFlashdata('error', 'The Graduate belum tersedia untuk peran Anda. <script>x</script>');

        $html = $this->renderChooser();

        $this->assertStringContainsString('id="pesanFlashPilihSistem"', $html);
        $this->assertStringContainsString('The Graduate belum tersedia untuk peran Anda.', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);
    }

    public function testTanpaPesanFlashTidakAdaKotakPeringatan(): void
    {
        session()->remove('error');

        $html = $this->renderChooser();

        $this->assertStringNotContainsString('id="pesanFlashPilihSistem"', $html);
        $this->assertStringContainsString('Akun Anda saat ini hanya memiliki akses ke TheSIS.', $html);
    }
}
