<?php

namespace Tests\Support;

use PHPUnit\Runner\BeforeTestHook;

/**
 * BUG-15: database test adalah SQLite :memory: dengan satu koneksi untuk seluruh suite,
 * sehingga tabel buatan satu kelas test terbawa ke kelas berikutnya. Banyak test memakai
 * pola "buat tabel bila belum ada", jadi hasilnya bergantung pada urutan eksekusi.
 *
 * Extension ini menghapus semua tabel dan mengosongkan superglobal request ($_GET, $_POST,
 * $_REQUEST, $_FILES) setiap kali runner berpindah ke kelas test lain, sehingga setiap kelas
 * selalu mulai dari keadaan bersih apa pun urutannya.
 * Test di dalam satu kelas tetap berbagi database seperti sebelumnya.
 */
final class IsolasiDatabasePerKelas implements BeforeTestHook
{
    /** @var string|null */
    private $kelasTerakhir;

    public function executeBeforeTest(string $test): void
    {
        $kelas = strstr($test, '::', true) ?: $test;
        if ($kelas === $this->kelasTerakhir) {
            return;
        }
        $this->kelasTerakhir = $kelas;

        self::kosongkanDatabase();

        // Superglobal request juga terbawa antar kelas (backupGlobals="false"); mis. filter $_GET
        // yang ditinggalkan satu test ikut menyaring daftar di test lain.
        $_GET     = [];
        $_POST    = [];
        $_REQUEST = [];
        $_FILES   = [];
    }

    public static function kosongkanDatabase(): void
    {
        if (! class_exists(\Config\Database::class)) {
            return;
        }

        $db = \Config\Database::connect();
        if ($db->DBDriver !== 'SQLite3' || $db->database !== ':memory:') {
            // Hanya untuk database test in-memory; jangan pernah menyentuh database lain.
            return;
        }

        $db->query('PRAGMA foreign_keys = OFF');
        $tabel = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")->getResultArray();
        foreach ($tabel as $baris) {
            $db->query('DROP TABLE IF EXISTS "' . str_replace('"', '""', $baris['name']) . '"');
        }
        $db->resetDataCache();
    }
}
