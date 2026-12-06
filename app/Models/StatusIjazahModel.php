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
    protected $allowedFields    = ['npm', 'status', 'dicatat_oleh_id', 'dicatat_oleh_nama', 'dicatat_pada'];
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
        $lama     = $this->getByNpm($npm);

        $this->db->transStart();

        $data = [
            'npm'               => $npm,
            'status'            => $statusBaru,
            'dicatat_oleh_id'   => $stafId,
            'dicatat_oleh_nama' => $stafNama,
            'dicatat_pada'      => $sekarang,
        ];
        if ($lama === null) {
            $this->insert($data);
        } else {
            $this->update((int) $lama['id'], $data);
        }

        $this->db->table(self::TABEL_RIWAYAT)->insert([
            'npm'               => $npm,
            'status_lama'       => $lama['status'] ?? null,
            'status_baru'       => $statusBaru,
            'dicatat_oleh_id'   => $stafId,
            'dicatat_oleh_nama' => $stafNama,
            'dicatat_pada'      => $sekarang,
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Transaksi status ijazah gagal untuk NPM ' . $npm);
        }
    }
}
