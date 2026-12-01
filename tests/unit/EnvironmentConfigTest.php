<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Konfigurasi perangkat lunak per environment (development, staging, production).
 *
 * Memastikan setiap environment punya file boot, staging berperilaku sama
 * dengan production, dan template .env per environment berbeda pada nilai
 * yang memang harus berbeda tanpa memuat rahasia.
 *
 * @internal
 */
final class EnvironmentConfigTest extends CIUnitTestCase
{
    private const ENVIRONMENTS = ['development', 'staging', 'production'];

    public function testSetiapEnvironmentPunyaFileBoot(): void
    {
        foreach (array_merge(self::ENVIRONMENTS, ['testing']) as $env) {
            $this->assertFileExists(
                APPPATH . 'Config/Boot/' . $env . '.php',
                "CI_ENVIRONMENT = {$env} akan gagal (HTTP 503) tanpa file boot ini."
            );
        }
    }

    public function testStagingBerperilakuSamaDenganProduction(): void
    {
        $staging     = $this->bootBehaviour('staging');
        $production  = $this->bootBehaviour('production');
        $development = $this->bootBehaviour('development');

        $this->assertSame($production, $staging, 'Staging harus meniru perilaku production.');
        $this->assertFalse($staging['ci_debug'], 'Debug Toolbar harus mati di staging.');
        $this->assertSame('0', $staging['display_errors'], 'Detail error tidak boleh tampil di staging.');

        $this->assertTrue($development['ci_debug'], 'Debug Toolbar aktif di development.');
        $this->assertSame('1', $development['display_errors'], 'Error tampil lengkap di development.');
    }

    public function testDbDebugMatiDiStagingDanProduction(): void
    {
        $source = (string) file_get_contents(APPPATH . 'Config/Database.php');

        $this->assertStringContainsString(
            "'DBDebug'  => (ENVIRONMENT !== 'production' && ENVIRONMENT !== 'staging')",
            $source
        );
    }

    public function testTemplateEnvSesuaiEnvironmentDanTanpaRahasia(): void
    {
        $secretKeys = [
            'database.default.password',
            'database.tests.password',
            'encryption.key',
            'authldap.bindPassword',
            'email.SMTPPass',
        ];

        foreach (self::ENVIRONMENTS as $env) {
            $values = $this->readEnvTemplate($env);

            $this->assertSame($env, $values['CI_ENVIRONMENT'] ?? null, "Template {$env} harus memakai CI_ENVIRONMENT = {$env}.");

            foreach ($secretKeys as $key) {
                $this->assertArrayHasKey($key, $values, "Template {$env} harus tetap memuat kunci {$key}.");
                $this->assertSame('', $values[$key], "Template {$env} tidak boleh berisi nilai rahasia untuk {$key}.");
            }
        }
    }

    public function testNilaiYangHarusBerbedaAntarEnvironment(): void
    {
        $dev  = $this->readEnvTemplate('development');
        $stg  = $this->readEnvTemplate('staging');
        $prod = $this->readEnvTemplate('production');

        // Staging berjalan sebagai instance terpisah: URL dan database sendiri.
        $this->assertNotSame($dev['app.baseURL'], $stg['app.baseURL']);
        $this->assertNotSame($prod['database.default.database'], $stg['database.default.database']);

        // Production wajib HTTPS dan cookie aman.
        $this->assertStringStartsWith('https://', $prod['app.baseURL']);
        $this->assertSame('true', $prod['app.forceGlobalSecureRequests']);
        $this->assertSame('true', $prod['cookie.secure']);
        $this->assertSame('false', $dev['cookie.secure']);

        // CSP mati hanya di development (nonce Debug Toolbar menonaktifkan 'unsafe-inline'),
        // tetap aktif di staging dan production.
        $this->assertSame('false', $dev['app.CSPEnabled']);
        $this->assertSame('true', $stg['app.CSPEnabled']);
        $this->assertSame('true', $prod['app.CSPEnabled']);

        // Log paling rinci di development, paling ringkas di production.
        $this->assertGreaterThan((int) $stg['logger.threshold'], (int) $dev['logger.threshold']);
        $this->assertGreaterThan((int) $prod['logger.threshold'], (int) $stg['logger.threshold']);
    }

    /**
     * Menjalankan file boot di proses PHP terpisah agar konstanta CI_DEBUG
     * milik proses test tidak bentrok.
     *
     * @return array{ci_debug: bool, display_errors: string}
     */
    private function bootBehaviour(string $env): array
    {
        $file = APPPATH . 'Config/Boot/' . $env . '.php';
        $code = 'require ' . var_export($file, true) . ';'
            // Hanya kutip tunggal: escapeshellarg di Windows membuang tanda kutip ganda.
            . "echo json_encode(['ci_debug' => CI_DEBUG, 'display_errors' => (string) ini_get('display_errors')]);";

        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));
        $result = json_decode((string) $output, true);

        $this->assertIsArray($result, "Gagal menjalankan file boot {$env}: " . (string) $output);

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function readEnvTemplate(string $env): array
    {
        $path = ROOTPATH . 'docs/environment/' . $env . '.env.example';
        $this->assertFileExists($path);

        $values = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            if (preg_match('/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*)$/', $line, $m)) {
                $values[$m[1]] = trim($m[2], " \t'\"");
            }
        }

        return $values;
    }
}
