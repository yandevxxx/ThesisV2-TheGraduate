<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

/**
 * Model Pengelolaan Pendaftaran Wisuda Sisi The Graduate
 */
class PendaftaranWisudaModel extends Model
{
    protected $table            = 'pendaftaran_wisuda';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'npm',
        'nama',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'alamat',
        'no_hp',
        'no_telepon',
        'email',
        'linkedin',
        'prodi',
        'total_sks',
        'ipk',
        'kode_semester',
        'tanggal_lulus',
        'gelombang_wisuda',
        'pembimbing1',
        'pembimbing2',
        'pembimbing_agama',
        'dosen_penguji',
        'judul_skripsi',
        'jenis_tugas_akhir',
        'pas_foto',
        'status_biodata',
        'catatan_biodata',
        'status_berkas',
        'catatan_berkas',
        'status_wisudawan',
        'tgl_approval_wisudawan',
        'tanggal_wisuda',
        'catatan_wisudawan',
        'jadwal_tracer_lanjutan',
        'pesan_tracer_lanjutan',
        'notif_tracer_lanjutan_dikirim_pada',
        'status_verifikasi',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    /**
     * Cari pendaftaran berdasarkan NPM (selalu ambil pendaftaran terbaru jika ada lebih dari satu baris).
     */
    /**
     * Pendaftar yang sudah ditetapkan Wisudawan (B-36) sesuai filter halaman Mahasiswa Wisudawan.
     * Dipakai daftar dan ekspor Excel (B-68/69) agar isinya selalu sama.
     *
     * @param string      $semester    kode semester atau "SEMUA"
     * @param string|null $syaratProdi syarat SQL dari RekapKelulusan::syaratProdi(); null = semua prodi
     */
    public function builderWisudawan(string $semester, string $q = '', ?string $syaratProdi = null): BaseBuilder
    {
        $builder = $this->db->table($this->table);
        if ($syaratProdi !== null) {
            $builder->where($syaratProdi, null, false);
        }
        $builder->groupStart()
            ->groupStart()
                ->where('status_biodata', 'DISETUJUI')
                ->where('status_berkas', 'DISETUJUI')
            ->groupEnd()
            ->orWhere('status_verifikasi', 'DISETUJUI')
        ->groupEnd()
        ->where('status_wisudawan', 'DISETUJUI');

        if ($semester !== 'SEMUA') {
            $builder->where('kode_semester', $semester);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('npm', $q)
                ->orLike('nama', $q)
                ->orLike('prodi', $q)
                ->groupEnd();
        }

        return $builder;
    }

    public function getByNpm(string $npm): ?array
    {
        return $this->where('npm', $npm)->orderBy('id', 'DESC')->first() ?: null;
    }

    /**
     * Dapatkan daftar NPM yang sudah mendaftar wisuda (mengecualikan draft).
     */
    public function getRegisteredNpms(): array
    {
        $rows = $this->select('npm')->where('status_verifikasi !=', 'DRAFT')->findAll();
        return array_map('strval', array_column($rows, 'npm'));
    }

    /**
     * Ambil data pendaftaran wisuda dengan filter semester, status verifikasi, dan pencarian.
     * Default mengecualikan status DRAFT agar pendaftaran mahasiswa yang belum disubmit
     * tidak muncul pada antrean verifikasi Tendik/Admin.
     *
     * @param string|null $kodeSemester
     * @param string|null $statusVerifikasi 'MENUNGGU'|'DISETUJUI'|'DITOLAK'|null
     * @param string|null $q Kata kunci NPM atau Nama
     * @return array
     */
    public function getFiltered(?string $kodeSemester = null, ?string $statusVerifikasi = null, ?string $q = null): array
    {
        $builder = $this->builder();

        if ($kodeSemester !== null && $kodeSemester !== '' && strtolower($kodeSemester) !== 'semua') {
            $builder->where('kode_semester', $kodeSemester);
        }

        if ($statusVerifikasi !== null && $statusVerifikasi !== '' && strtolower($statusVerifikasi) !== 'semua') {
            $builder->where('status_verifikasi', strtoupper($statusVerifikasi));
        } else {
            $builder->where('status_verifikasi !=', 'DRAFT');
        }

        if ($q !== null && trim($q) !== '') {
            $cleanQ = trim($q);
            $builder->groupStart()
                ->like('npm', $cleanQ)
                ->orLike('nama', $cleanQ)
                ->orLike('prodi', $cleanQ)
                ->groupEnd();
        }

        $builder->orderBy('id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Ambil antrean verifikasi Biodata Wisuda oleh Tendik.
     * Default mengecualikan status DRAFT pada biodata.
     */
    public function getFilteredBiodata(?string $kodeSemester = null, ?string $statusBiodata = null, ?string $q = null): array
    {
        $builder = $this->builder();

        if ($kodeSemester !== null && $kodeSemester !== '' && strtolower($kodeSemester) !== 'semua') {
            $builder->where('kode_semester', $kodeSemester);
        }

        if ($statusBiodata !== null && $statusBiodata !== '' && strtolower($statusBiodata) !== 'semua') {
            $builder->where('status_biodata', strtoupper($statusBiodata));
        } else {
            $builder->where('status_biodata !=', 'DRAFT');
        }

        if ($q !== null && trim($q) !== '') {
            $cleanQ = trim($q);
            $builder->groupStart()
                ->like('npm', $cleanQ)
                ->orLike('nama', $cleanQ)
                ->orLike('prodi', $cleanQ)
                ->groupEnd();
        }

        $builder->orderBy('id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Ambil antrean verifikasi Berkas Persyaratan Wisuda oleh Tendik.
     * Default mengecualikan status DRAFT pada berkas.
     */
    public function getFilteredBerkas(?string $kodeSemester = null, ?string $statusBerkas = null, ?string $q = null): array
    {
        $builder = $this->builder();

        if ($kodeSemester !== null && $kodeSemester !== '' && strtolower($kodeSemester) !== 'semua') {
            $builder->where('kode_semester', $kodeSemester);
        }

        if ($statusBerkas !== null && $statusBerkas !== '' && strtolower($statusBerkas) !== 'semua') {
            $builder->where('status_berkas', strtoupper($statusBerkas));
        } else {
            $builder->where('status_berkas !=', 'DRAFT');
        }

        if ($q !== null && trim($q) !== '') {
            $cleanQ = trim($q);
            $builder->groupStart()
                ->like('npm', $cleanQ)
                ->orLike('nama', $cleanQ)
                ->orLike('prodi', $cleanQ)
                ->groupEnd();
        }

        $builder->orderBy('id', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * Ambil detail pendaftaran beserta berkas dokumen pendukungnya.
     */
    public function getPendaftaranWithBerkas(int $id): ?array
    {
        $pendaftaran = $this->find($id);
        if ($pendaftaran === null) {
            return null;
        }

        $berkasModel = new BerkasPendaftaranWisudaModel();
        $pendaftaran['berkas'] = $berkasModel->getByPendaftaranId($id);

        return $pendaftaran;
    }
}
