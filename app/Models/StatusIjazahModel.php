<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * B-47 - Status ijazah terkini per lulusan. Setiap perubahan juga dicatat di riwayat_status_ijazah.
 */
class StatusIjazahModel extends Model
{
    public const BELUM_SIAP    = 'BELUM_SIAP';
    public const SIAP_DIAMBIL  = 'SIAP_DIAMBIL';
    public const SUDAH_DIAMBIL = 'SUDAH_DIAMBIL';

    /** Label tampilan; lulusan tanpa catatan dianggap "Belum Siap". */
    public const LABEL = [
        self::BELUM_SIAP    => 'Belum Siap',
        self::SIAP_DIAMBIL  => 'Siap Diambil',
        self::SUDAH_DIAMBIL => 'Sudah Diambil',
    ];

    public const TABEL_RIWAYAT = 'riwayat_status_ijazah';

    protected $table            = 'status_ijazah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['npm', 'status', 'dicatat_oleh_id', 'dicatat_oleh_nama', 'dicatat_pada', 'pengingat_terakhir_pada'];
    protected $useTimestamps    = true;

    public static function label(?string $status): string
    {
        return self::LABEL[strtoupper((string) $status)] ?? self::LABEL[self::BELUM_SIAP];
    }

    public function tabelTersedia(): bool
    {
        return $this->db->tableExists($this->table) && $this->db->tableExists(self::TABEL_RIWAYAT);
    }

    public function getByNpm(string $npm): ?array
    {
        return $this->where('npm', trim($npm))->first() ?: null;
    }

    /**
     * Status terkini untuk sekumpulan NPM.
     *
     * @param string[] $npms
     *
     * @return array<string, array> dikunci NPM
     */
    public function mapByNpm(array $npms): array
    {
        if ($npms === []) {
            return [];
        }

        $map = [];
        foreach ($this->whereIn('npm', $npms)->findAll() as $row) {
            $map[(string) $row['npm']] = $row;
        }

        return $map;
    }

    /**
     * Riwayat perubahan (terbaru lebih dulu) untuk sekumpulan NPM.
     *
     * @param string[] $npms
     *
     * @return array<string, array[]> dikunci NPM
     */
    public function riwayatByNpm(array $npms): array
    {
        if ($npms === []) {
            return [];
        }

        $rows = $this->db->table(self::TABEL_RIWAYAT)
            ->whereIn('npm', $npms)
            ->orderBy('dicatat_pada', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['npm']][] = $row;
        }

        return $map;
    }

    /**
     * Simpan status baru dan catat riwayatnya dalam satu transaksi.
     *
     * @throws \RuntimeException bila transaksi gagal
     */
    public function ubahStatus(string $npm, string $statusBaru, ?int $stafId, string $stafNama): void
    {
        $sekarang = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            // Status lama dibaca di dalam transaksi agar dua Staf tidak saling menimpa.
            $lama = $this->ambilUntukDiubah($npm);

            $data = [
                'npm'               => $npm,
                'status'            => $statusBaru,
                'dicatat_oleh_id'   => $stafId,
                'dicatat_oleh_nama' => $stafNama,
                'dicatat_pada'      => $sekarang,
            ];
            $hasil = ($lama === null)
                ? $this->insert($data)
                : $this->update((int) $lama['id'], $data);

            $hasilRiwayat = $this->db->table(self::TABEL_RIWAYAT)->insert([
                'npm'               => $npm,
                'status_lama'       => $lama['status'] ?? null,
                'status_baru'       => $statusBaru,
                'dicatat_oleh_id'   => $stafId,
                'dicatat_oleh_nama' => $stafNama,
                'dicatat_pada'      => $sekarang,
            ]);

            // Bila DBDebug = false, query gagal mengembalikan false alih-alih melempar exception.
            if ($hasil === false || $hasilRiwayat === false || ! $this->db->transStatus()) {
                throw new \RuntimeException('Query status ijazah gagal.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback(); // aman walau CI sudah rollback otomatis (DBDebug = true)

            throw new \RuntimeException('Transaksi status ijazah gagal untuk NPM ' . $npm, 0, $e);
        }
    }

    /**
     * B-82 - Catat tanggal pengingat ambil ijazah terakhir per lulusan.
     * Bila lulusan belum memiliki baris di status_ijazah (status implisit Belum Siap),
     * buat baris baru agar tanggal pengingat tetap tersimpan.
     */
    public function catatPengingat(string $npm, ?string $waktu = null): void
    {
        $npm = trim($npm);
        if ($npm === '' || ! $this->db->tableExists($this->table) || ! $this->db->fieldExists('pengingat_terakhir_pada', $this->table)) {
            return;
        }

        $sekarang = $waktu ?? date('Y-m-d H:i:s');
        $lama     = $this->getByNpm($npm);

        if ($lama === null) {
            $this->insert([
                'npm'                     => $npm,
                'status'                  => self::BELUM_SIAP,
                'pengingat_terakhir_pada' => $sekarang,
            ]);
        } else {
            $this->update((int) $lama['id'], [
                'pengingat_terakhir_pada' => $sekarang,
            ]);
        }
    }

    /**
     * MySQLi: kunci baris dengan FOR UPDATE agar Staf kedua menunggu Staf pertama selesai.
     * Driver lain (SQLite untuk unit test): baca biasa lewat getByNpm().
     */
    private function ambilUntukDiubah(string $npm): ?array
    {
        if ($this->db->DBDriver !== 'MySQLi') {
            return $this->getByNpm($npm);
        }

        $row = $this->db->query(
            'SELECT * FROM ' . $this->db->prefixTable($this->table) . ' WHERE npm = ? FOR UPDATE',
            [trim($npm)]
        )->getRowArray();

        return $row ?: null;
    }
}
