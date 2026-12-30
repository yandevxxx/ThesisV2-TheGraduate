<?php



namespace App\Controllers;

use App\Libraries\AccessControl;
use Dompdf\Dompdf;
use Dompdf\Options;


class TenagaKependidikan extends BaseController

{

    protected $mahasiswaModel;

    protected $dosenModel;

    protected $prodiModel;

    protected $pembimbingModel;

    protected $skripsiModel;

    protected $catatanBimbinganModel;

    protected $pengajuanPrasidangModel;

    protected $pengajuanSidangModel;

    protected $sidangSkripsiModel;

    protected $penilaianSidangModel;

    protected $semesterModel;

    protected $akunModel;

    protected $tendikModel;

    protected $semproModel;

    protected $seminarPrasidangModel;

    protected $persetujuanTamuModel;

    protected $aksesModel;

    protected $roleModel;

    protected $klienModel;

    protected $penilaianSidangNewModel;

    protected $beritaAcaraRubrikModel;

    protected $penilaianSidangParamModel;

    protected $pengajuanHardcoverModel;

    protected $pembimbingEksternalModel;

    protected $riwayatKomentarModel;

    protected $verifikasiBerkasFisikModel;

    protected $detailVerifikasiFisikModel;

    protected $persyaratanBerkasFisikModel;

    public function __construct()

    {

        $this->mahasiswaModel = new \App\Models\MahasiswaModel();

        $this->dosenModel = new \App\Models\DosenModel();

        $this->prodiModel = new \App\Models\ProgramStudiModel();

        $this->pembimbingModel = new \App\Models\PembimbingModel();

        $this->skripsiModel = new \App\Models\SkripsiModel();

        $this->catatanBimbinganModel = new \App\Models\CatatanBimbinganModel();

        $this->pengajuanPrasidangModel = new \App\Models\PengajuanPrasidangModel();

        $this->pengajuanSidangModel = new \App\Models\PengajuanSidangModel();

        $this->sidangSkripsiModel = new \App\Models\SidangSkripsiModel();

        $this->penilaianSidangModel = new \App\Models\PenilaianSidangModel();

        $this->semesterModel = new \App\Models\SemesterModel();

        $this->akunModel = new \App\Models\AkunModel();

        $this->tendikModel = new \App\Models\TenagaKependidikanModel();

        $this->semproModel = new \App\Models\SeminarProposalModel();

        $this->seminarPrasidangModel = new \App\Models\SeminarPrasidangModel();

        $this->persetujuanTamuModel = new \App\Models\PersetujuanTamuModel();

        $this->aksesModel = new \App\Models\AksesModel();

        $this->roleModel = new \App\Models\RoleModel();

        $this->klienModel = new \App\Models\KlienModel();

        $this->penilaianSidangNewModel = new \App\Models\PenilaianSidangNewModel();

        $this->penilaianSidangParamModel = new \App\Models\PenilaianSidangParamModel();

        $this->pembimbingEksternalModel = new \App\Models\PembimbingEksternalModel();

        $this->pengajuanHardcoverModel = new \App\Models\PengajuanHardcoverModel();

        $this->riwayatKomentarModel = new \App\Models\RiwayatKomentarPengajuanSkripsiModel();

        $this->verifikasiBerkasFisikModel = new \App\Models\VerifikasiBerkasFisikModel();

        $this->detailVerifikasiFisikModel = new \App\Models\DetailVerifikasiBerkasFisikModel();

        $this->persyaratanBerkasFisikModel = new \App\Models\PersyaratanBerkasFisikModel();

        $this->beritaAcaraRubrikModel = new \App\Models\BeritaAcaraRubrikModel();
    }



    public function index()
    {
        //autentikasi

        if (!$this->authenticate(["tendik"])) {

            return redirect()->to(base_url("fakultas/dashboard"));
        }



        return redirect()->to(base_url("home"));
    }




    public function pengajuanSkripsi()
    {
        // Ambil seluruh pengajuan skripsi
        $pengajuanPenulisanSkripsi = $this->mahasiswaModel->getAllPengajuanSkripsi();

        // Filter berdasarkan tanggal jika dipilih
        $dari = $this->request->getGet("dari");
        $hingga = $this->request->getGet("hingga");

        if ($dari != null && $hingga != null) {
            $hingga = date_create($hingga);
            date_add($hingga, date_interval_create_from_date_string("1 days"));
            $hingga = date_format($hingga, 'Y-m-d');

            $pengajuanPenulisanSkripsi =
                $this->mahasiswaModel->getPengajuanSkripsiByDateRange($dari, $hingga);
        }

        $db = \Config\Database::connect();
        $daftarMataKuliahByProdi = [];

        // Mengubah isi kolom database menjadi array kode/nama mata kuliah
        $ubahKeDaftar = static function ($nilai) {
            $nilai = trim((string) ($nilai ?? ''));

            if ($nilai === '' || $nilai === '-') {
                return [];
            }

            return array_values(array_unique(array_filter(
                array_map('trim', explode(',', $nilai)),
                static function ($item) {
                    return $item !== '';
                }
            )));
        };

        foreach ($pengajuanPenulisanSkripsi as &$pps) {
            $mahasiswa = $this->mahasiswaModel->find($pps['npm']);
            $idProdi = $mahasiswa['id_prodi'] ?? null;

            if ($idProdi === null) {
                $pps['mk_sudah_lulus_list'] = [];
                $pps['mk_wajib_belum_lulus_list'] = [];
                $pps['mk_sedang_berjalan_list'] = [];
                continue;
            }

            // Ambil daftar kode dan nama mata kuliah sesuai program studi
            if (!array_key_exists($idProdi, $daftarMataKuliahByProdi)) {
                $daftarMataKuliahByProdi[$idProdi] = $db
                    ->table('mata_kuliah')
                    ->select('kode_matkul, nama_matkul')
                    ->where('id_prodi', $idProdi)
                    ->get()
                    ->getResultArray();
            }

            $mkByKode = [];
            $mkByNama = [];

            foreach ($daftarMataKuliahByProdi[$idProdi] as $mk) {
                $kode = trim((string) $mk['kode_matkul']);
                $nama = trim((string) $mk['nama_matkul']);

                if ($kode !== '' && $nama !== '') {
                    $mkByKode[$kode] = $nama;
                    $mkByNama[mb_strtolower($nama)] = $nama;
                }
            }

            // Setiap daftar dibaca langsung dari kolom database masing-masing.
            // mk_wajib_sudah_lulus = mata kuliah yang sudah lulus
            // mk_akan_diambil = mata kuliah wajib yang belum lulus
            // mk_sedang_diambil = mata kuliah yang sedang berjalan
            $konversiMataKuliah = static function ($nilai) use ($ubahKeDaftar, $mkByKode, $mkByNama) {
                $daftar = $ubahKeDaftar($nilai);
                $hasil = [];

                foreach ($daftar as $item) {
                    if (isset($mkByKode[$item])) {
                        $hasil[$item] = $mkByKode[$item];
                        continue;
                    }

                    // Mendukung data lama yang tersimpan berupa nama mata kuliah
                    $namaKey = mb_strtolower(trim($item));
                    if (isset($mkByNama[$namaKey])) {
                        $hasil[$namaKey] = $mkByNama[$namaKey];
                    }
                }

                return array_values($hasil);
            };

            $pps['mk_sudah_lulus_list'] = $konversiMataKuliah(
                $pps['mk_wajib_sudah_lulus'] ?? ''
            );

            $pps['mk_wajib_belum_lulus_list'] = $konversiMataKuliah(
                $pps['mk_akan_diambil'] ?? ''
            );

            $pps['mk_sedang_berjalan_list'] = $konversiMataKuliah(
                $pps['mk_sedang_diambil'] ?? ''
            );
        }

        unset($pps);

        $data = [
            'title' => "Pengajuan Penulisan Skripsi",
            'pengajuanPenulisanSkripsi' => $pengajuanPenulisanSkripsi,
        ];

        return view("tenagaKependidikan/pengajuan_skripsi", $data);
    }



    public function detailPengajuanSkripsi($npm)
    {
        $mahasiswa = $this->mahasiswaModel->find($npm);

        if ($mahasiswa == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $detailPengajuan = $this->mahasiswaModel->getPengajuanSkripsiByNpm($npm);

        if ($detailPengajuan == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $db = \Config\Database::connect();

        // Ambil daftar kode dan nama mata kuliah sesuai program studi mahasiswa
        $semuaMataKuliah = $db->table('mata_kuliah')
            ->select('kode_matkul, nama_matkul')
            ->where('id_prodi', $mahasiswa['id_prodi'])
            ->get()
            ->getResultArray();

        $mkByKode = [];
        $mkByNama = [];

        foreach ($semuaMataKuliah as $mk) {
            $kode = trim((string) $mk['kode_matkul']);
            $nama = trim((string) $mk['nama_matkul']);

            if ($kode !== '' && $nama !== '') {
                $mkByKode[$kode] = $nama;
                $mkByNama[mb_strtolower($nama)] = $nama;
            }
        }

        // Mengubah isi kolom database menjadi array kode/nama mata kuliah
        $ubahKeDaftar = static function ($nilai) {
            $nilai = trim((string) ($nilai ?? ''));

            if ($nilai === '' || $nilai === '-') {
                return [];
            }

            return array_values(array_unique(array_filter(
                array_map('trim', explode(',', $nilai)),
                static function ($item) {
                    return $item !== '';
                }
            )));
        };

        // Mengubah kode/nama menjadi nama mata kuliah tanpa mengubah sumber kolomnya
        $konversiMataKuliah = static function ($nilai) use ($ubahKeDaftar, $mkByKode, $mkByNama) {
            $hasil = [];

            foreach ($ubahKeDaftar($nilai) as $item) {
                if (isset($mkByKode[$item])) {
                    $hasil[$item] = $mkByKode[$item];
                    continue;
                }

                // Mendukung data lama yang tersimpan berupa nama mata kuliah
                $namaKey = mb_strtolower(trim($item));
                if (isset($mkByNama[$namaKey])) {
                    $hasil[$namaKey] = $mkByNama[$namaKey];
                }
            }

            return array_values($hasil);
        };

        // Ketiga daftar diambil langsung dari kolom database masing-masing.
        $detailPengajuan['mk_sudah_lulus_list'] = $konversiMataKuliah(
            $detailPengajuan['mk_wajib_sudah_lulus'] ?? ''
        );

        $detailPengajuan['mk_wajib_belum_lulus_list'] = $konversiMataKuliah(
            $detailPengajuan['mk_akan_diambil'] ?? ''
        );

        $detailPengajuan['mk_sedang_berjalan_list'] = $konversiMataKuliah(
            $detailPengajuan['mk_sedang_diambil'] ?? ''
        );

        // Ambil seluruh riwayat komentar Tendik untuk mahasiswa ini
        $riwayatKomentar = $this->riwayatKomentarModel
            ->where('npm', $npm)
            ->orderBy('tanggal_pesan', 'ASC')
            ->findAll();

        $data = [
            'title' => 'Detail Pengajuan Penulisan Skripsi',
            'detailPengajuan' => $detailPengajuan,
            'riwayatKomentar' => $riwayatKomentar,
        ];

        return view("tenagaKependidikan/detail_pengajuan_skripsi", $data);
    }

    /**
     * Memperbarui notifikasi Kaprodi setelah Tendik memberi keputusan
     * pada pengajuan Penulisan Skripsi.
     */
    private function perbaruiNotifikasiKaprodiPengajuanSkripsi($npm, $keputusan, $alasanPenolakan = null)
    {
        // Ambil data mahasiswa berdasarkan NPM
        $mahasiswa = $this->mahasiswaModel->find($npm);

        if (!$mahasiswa) {
            log_message('error', 'Notifikasi Kaprodi gagal diperbarui: mahasiswa tidak ditemukan. NPM: ' . $npm);
            return false;
        }

        if (empty($mahasiswa['id_prodi']) || empty($mahasiswa['npm'])) {
            log_message('error', 'Notifikasi Kaprodi gagal diperbarui: id_prodi atau id mahasiswa kosong. NPM: ' . $npm);
            return false;
        }

        // Susun pesan sesuai keputusan Tendik
        if ($keputusan === 'Disetujui') {
            $pesanNotifikasi = 'Pengajuan Penulisan Skripsi mahasiswa '
                . $mahasiswa['nama']
                . ' telah Disetujui Tendik.';
        } else {
            $pesanNotifikasi = 'Pengajuan Penulisan Skripsi mahasiswa '
                . $mahasiswa['nama']
                . ' telah Ditolak Tendik.';

            if (!empty($alasanPenolakan)) {
                $pesanNotifikasi .= ' Alasan penolakan: ' . $alasanPenolakan;
            }
        }

        $db = \Config\Database::connect();
        $builder = $db->table('notifikasi_kaprodi');

        // Cari notifikasi awal berdasarkan mahasiswa dan jenis pengajuannya
        $notifikasiLama = $builder
            ->where('id_prodi', $mahasiswa['id_prodi'])
            ->where('jenis_referensi', 'pengajuan_penulisan_skripsi')
            ->where('referensi_id', $mahasiswa['npm'])
            ->get()
            ->getRowArray();

        $dataNotifikasi = [
            'id_prodi'        => $mahasiswa['id_prodi'],
            'kategori'        => 'Tugas Akhir',
            'jenis_event'     => 'Pengajuan Penulisan Skripsi',
            'jenis_referensi' => 'pengajuan_penulisan_skripsi',
            'referensi_id' => $mahasiswa['npm'],
            'pesan'           => $pesanNotifikasi,
            'link'            => base_url('Kaprodi'),
            'is_read'         => 0,
            'created_at'      => date('Y-m-d H:i:s')
        ];

        if ($notifikasiLama) {
            // Perbarui notifikasi yang sudah ada, bukan membuat notifikasi baru
            return $db->table('notifikasi_kaprodi')
                ->where('id', $notifikasiLama['id'])
                ->update($dataNotifikasi);
        }

        // Buat notifikasi jika notifikasi awal belum ditemukan
        return $db->table('notifikasi_kaprodi')->insert($dataNotifikasi);
    }


    public function terimaPengajuanSkripsi($npm)
    {
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $berhasil = $this->mahasiswaModel->update($npm, [
            'status_persetujuan_skripsi' => 'Disetujui',
        ]);

        if (!$berhasil) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Pengajuan gagal diproses",
                "text" => "Terjadi kesalahan saat menyetujui pengajuan skripsi."
            ]);

            return redirect()->back();
        }

        // Perbarui notifikasi Kaprodi
        $this->perbaruiNotifikasiKaprodiPengajuanSkripsi(
            $npm,
            'Disetujui'
        );

        session()->setFlashdata("message", [
            "icon" => "success",
            "title" => "Pengajuan diterima",
            "text" => "Pengajuan Penyusunan skripsi $npm disetujui"
        ]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuanSkripsi"));
    }


    public function tolakPengajuanSkripsi($npm)
    {
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        // Ambil alasan penolakan dari form
        $pesan = trim($this->request->getPost('alasan_penolakan'));

        if ($pesan === '') {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Alasan penolakan kosong",
                "text" => "Silakan isi alasan penolakan terlebih dahulu."
            ]);

            return redirect()->back()->withInput();
        }

        // Pastikan mahasiswa tersedia
        $mahasiswa = $this->mahasiswaModel->find($npm);

        if ($mahasiswa == null) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Mahasiswa tidak ditemukan",
                "text" => "Data mahasiswa tidak ditemukan."
            ]);

            return redirect()->back();
        }

        $db = \Config\Database::connect();

        // Simpan status dan alasan penolakan
        $db->transStart();

        $this->mahasiswaModel->update($npm, [
            'status_persetujuan_skripsi' => 'Ditolak',
            'alasan_penolakan' => $pesan
        ]);

        // Simpan alasan penolakan ke riwayat komentar
        $this->riwayatKomentarModel->insert([
            'npm' => $npm,
            'id_tendik' => null,
            'pesan' => $pesan
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            session()->setFlashdata("message", [
                "icon" => "error",
                "title" => "Gagal menyimpan komentar",
                "text" => "Terjadi kesalahan saat menyimpan penolakan."
            ]);

            return redirect()->back();
        }

        // Perbarui notifikasi Kaprodi beserta alasan penolakan
        $this->perbaruiNotifikasiKaprodiPengajuanSkripsi(
            $npm,
            'Ditolak',
            $pesan
        );

        session()->setFlashdata("message", [
            "icon" => "success",
            "title" => "Pengajuan ditolak",
            "text" => "Pengajuan Penulisan Skripsi $npm ditolak."
        ]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuanSkripsi"));
    }



    /**
     * API POST: Menyimpan keputusan pengajuan penulisan skripsi.
     * URL: POST /api/tendik/pengajuan-skripsi/{npm}/keputusan
     */
    public function apiSimpanKeputusanPengajuanSkripsi($npm)
    {
        // 1. Validasi kewenangan Tendik
        if (!$this->authenticate(['tendik'])) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses sebagai Tendik.'
                ]);
        }

        // 2. Validasi NPM
        $npm = trim((string) $npm);

        if ($npm === '') {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'NPM mahasiswa tidak valid.'
                ]);
        }

        // 3. Memastikan pengajuan mahasiswa tersedia
        $pengajuan = $this->mahasiswaModel
            ->getPengajuanSkripsiByNpm($npm);

        if (!$pengajuan) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Pengajuan penulisan skripsi tidak ditemukan.'
                ]);
        }

        // 4. Mengambil data JSON
        $data = $this->request->getJSON(true) ?? [];

        $keputusan = trim((string) ($data['keputusan'] ?? ''));
        $alasanPenolakan = trim((string) ($data['alasan_penolakan'] ?? ''));

        // 5. Validasi keputusan
        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Keputusan harus Disetujui atau Ditolak.'
                ]);
        }

        // 6. Validasi alasan penolakan
        if ($keputusan === 'Ditolak' && $alasanPenolakan === '') {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Alasan penolakan wajib diisi.'
                ]);
        }

        // 7. Menyiapkan data keputusan
        $dataUpdate = [
            'status_persetujuan_skripsi' => $keputusan
        ];

        if ($keputusan === 'Ditolak') {
            $dataUpdate['alasan_penolakan'] = $alasanPenolakan;
        }

        // 8. Menyimpan keputusan
        try {
            $berhasil = $this->mahasiswaModel->update($npm, $dataUpdate);

            if (!$berhasil) {
                return $this->response
                    ->setStatusCode(500)
                    ->setJSON([
                        'status' => 'error',
                        'message' => 'Keputusan gagal disimpan.'
                    ]);
            }

            // Perbarui notifikasi Kaprodi setelah keputusan berhasil disimpan
            $this->perbaruiNotifikasiKaprodiPengajuanSkripsi(
                $npm,
                $keputusan,
                $keputusan === 'Ditolak' ? $alasanPenolakan : null
            );

            return $this->response
                ->setStatusCode(200)
                ->setJSON([
                    'status' => 'success',
                    'message' => 'Keputusan pengajuan skripsi berhasil disimpan.',
                    'data' => [
                        'npm' => $npm,
                        'keputusan' => $keputusan,
                        'alasan_penolakan' => $keputusan === 'Ditolak'
                            ? $alasanPenolakan
                            : null
                    ]
                ]);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Gagal menyimpan keputusan pengajuan skripsi: ' . $e->getMessage()
            );

            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan saat menyimpan keputusan.'
                ]);
        }
    }



    public function pembimbing()
    {





        $mahasiswaTanpaPembimbing = $this->mahasiswaModel->getMahasiswaTanpaPembimbing();

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $mahasiswaDenganPembimbing = [];
        if ($currentSemester != null)
            $mahasiswaDenganPembimbing = $this->mahasiswaModel->getMahasiswaDenganPembimbingByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $data = [

            'title' => "Kelola Pembimbing",

            'mahasiswaTanpaPembimbing' => $mahasiswaTanpaPembimbing,

            'dosen' => $dosen,

            'mahasiswaDenganPembimbing' => $mahasiswaDenganPembimbing,

            'semesterList' => $allSemester,

            'currentSemester' => $currentSemester,

        ];



        return view("tenagaKependidikan/pembimbing", $data);
    }



    public function insertPembimbing()
    {





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $npm = $this->request->getPost("mahasiswa");

        $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

        $idPembimbing1 = $this->request->getPost("pembimbing1");

        $idPembimbing2 = $this->request->getPost("pembimbing2");

        $idPembimbingAgama = $this->request->getPost("pembimbingAgama");



        $arrayInsert = array();

        array_push($arrayInsert, [

            'id_skripsi' => $lastSkripsi['id'],

            'id_dosen' => $idPembimbing1,

            'role' => 'Pembimbing Ilmu 1'

        ]);



        array_push($arrayInsert, [

            'id_skripsi' => $lastSkripsi['id'],

            'id_dosen' => $idPembimbing2,

            'role' => 'Pembimbing Ilmu 2'

        ]);



        array_push($arrayInsert, [

            'id_skripsi' => $lastSkripsi['id'],

            'id_dosen' => $idPembimbingAgama,

            'role' => 'Pembimbing Agama'

        ]);



        $this->pembimbingModel->insertBatch($arrayInsert);





        session()->setFlashdata("message", ["icon" => "success", "title" => "Input Pembimbing Berhasil", "text" => "Pembimbing untuk Mahasiswa $npm telah berhasil ditambahkan"]);

        return redirect()->to(base_url("TenagaKependidikan/pembimbing"));
    }



    public function downloadFormatPembimbing()
    {

        //autentikasi




        redirect()->to(base_url("dosen/pembimbing"));

        return $this->response->download("folderResource/Format_Pembimbing_Skripsi_Mahasiswa.xlsx", null);
    }



    public function insertPembimbingBatch()
    {




        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }


        $validationRules = [
            'filePembimbing' => [
                'rules' => 'uploaded[filePembimbing]|mime_in[filePembimbing,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet]|ext_in[filePembimbing,xls,xlsx]|max_size[filePembimbing,10000]',
                'errors' => [
                    'uploaded' => 'Pilih File Pembimbing Skripsi Mahasiswa terlebih dahulu',
                    'mime_in' => 'File Pembimbing Skripsi Mahasiswa harus berupa Excel',
                    'ext_in' => 'File Pembimbing Skripsi Mahasiswa harus berekstensi .xls atau .xlsx',
                    'max_size' => 'Ukuran File Pembimbing Skripsi Mahasiswa tidak boleh lebih dari 10MB'
                ]
            ]
        ];


        if (!$this->validate($validationRules)) {
            $validation = \Config\Services::validation();
            session()->setFlashdata("message", ["icon" => "error", "title" => "Upload File Pembimbing Skripsi Gagal", "text" => $validation->getError("filePembimbing")]);
            return redirect()->to(base_url("TenagaKependidikan/pembimbing"))->withInput();
        }


        $file = $this->request->getFile("filePembimbing");
        $reader = '';
        if ($file->getExtension() == 'xls') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xls');
        } else if ($file->getExtension() == 'xlsx') {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        }

        $reader->setReadDataOnly(TRUE);
        $spreadsheet = $reader->load($file->getTempName());


        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = $worksheet->getHighestRow();

        $isAllSuccess = true;
        $htmlErrorMessage = '<table class="table table-bordered">';
        $htmlErrorMessage .= "<thead><tr><td>NPM</td><td>Pesan Error</td></tr></thead>";
        $htmlErrorMessage .= "<tbody>";
        for ($row = 2; $row <= $highestRow; ++$row) {
            // $arrayPembimbing = [];
            $npm = $worksheet->getCell("A$row")->getValue();
            $inisialPembimbing1 = $worksheet->getCell("B$row")->getValue();
            $inisialPembimbing2 = $worksheet->getCell("C$row")->getValue();
            $inisialPembimbingAgama = $worksheet->getCell("D$row")->getValue();

            if ($npm == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Kolom 'NPM' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($inisialPembimbing1 == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Kolom 'Inisial Dosen Pembimbing Ilmu 1' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($inisialPembimbing2 == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Kolom 'Inisial Dosen Pembimbing Ilmu 2' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($inisialPembimbingAgama == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Kolom 'Inisial Dosen Pembimbing Agama' tidak boleh kosong</td></tr>";
                $isAllSuccess = false;
                continue;
            }


            $mahasiswa = $this->mahasiswaModel->find($npm);
            $dosen_pembimbing1 = $this->dosenModel->getDosenByInisial($inisialPembimbing1);
            $dosen_pembimbing2 = $this->dosenModel->getDosenByInisial($inisialPembimbing2);
            $dosen_pembimbing_agama = $this->dosenModel->getDosenByInisial($inisialPembimbingAgama);


            if ($mahasiswa == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($dosen_pembimbing1 == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Inisial Dosen Pembimbing Ilmu 1 untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($dosen_pembimbing2 == null && $inisialPembimbing2 != "-") {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Inisial Dosen Pembimbing Ilmu 2 untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }

            if ($dosen_pembimbing_agama == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Inisial Dosen Pembimbing Agama untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }


            $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);
            //cek apakah skripsinya ada
            if ($lastSkripsi == null) {
                $htmlErrorMessage .= "<tr><td>$npm</td><td>Skripsi untuk NPM tersebut tidak ditemukan</td></tr>";
                $isAllSuccess = false;
                continue;
            }


            $resultPembimbing1 = $this->pembimbingModel->getWhere(["id_skripsi" => $lastSkripsi['id'], "role" => "Pembimbing Ilmu 1"])->getResultArray();

            $resultPembimbing2 = $this->pembimbingModel->getWhere(["id_skripsi" => $lastSkripsi['id'], "role" => "Pembimbing Ilmu 2"])->getResultArray();

            $resultPembimbingAgama = $this->pembimbingModel->getWhere(["id_skripsi" => $lastSkripsi['id'], "role" => "Pembimbing Agama"])->getResultArray();


            $isPembimbing1Exist = count($resultPembimbing1) != 0;
            $isPembimbing2Exist = count($resultPembimbing2) != 0;
            $isPembimbingAgamaExist = count($resultPembimbingAgama) != 0;

            $idPembimbing1 = null;
            $idPembimbing2 = null;
            $idPembimbingAgama = null;

            if ($isPembimbing1Exist) {
                $idPembimbing1 = $resultPembimbing1[0]['id'];

                $isCatatanBimbingan1Exist = count($this->catatanBimbinganModel->getWhere(['id_pembimbing' => $idPembimbing1])->getResultArray()) != 0;

                if ($isCatatanBimbingan1Exist) {
                    $htmlErrorMessage .= "<tr><td>$npm</td><td>Tidak dapat diperbarui karena Mahasiswa telah melakukan bimbingan dengan Pembimbing Ilmu 1</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            }

            if ($isPembimbing2Exist) {
                $idPembimbing2 = $resultPembimbing2[0]['id'];

                $isCatatanBimbingan2Exist = count($this->catatanBimbinganModel->getWhere(['id_pembimbing' => $idPembimbing2])->getResultArray()) != 0;

                if ($isCatatanBimbingan2Exist) {
                    $htmlErrorMessage .= "<tr><td>$npm</td><td>Tidak dapat diperbarui karena Mahasiswa telah melakukan bimbingan dengan Pembimbing Ilmu 2</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            }

            if ($isPembimbingAgamaExist) {
                $idPembimbingAgama = $resultPembimbingAgama[0]['id'];

                $isCatatanBimbinganAgamaExist = count($this->catatanBimbinganModel->getWhere(['id_pembimbing' => $idPembimbingAgama])->getResultArray()) != 0;

                if ($isCatatanBimbinganAgamaExist) {
                    $htmlErrorMessage .= "<tr><td>$npm</td><td>Tidak dapat diperbarui karena Mahasiswa telah melakukan bimbingan dengan Pembimbing Agama</td></tr>";
                    $isAllSuccess = false;
                    continue;
                }
            }

            $id_skripsi = $lastSkripsi['id'];

            // if ( $this->dosenModel->getDosenByInisial($worksheet->getCell("B$row")->getValue()) == null || $this->dosenModel->getDosenByInisial($worksheet->getCell("B$row")->getValue())['id_prodi'] != $mahasiswa['id_prodi'] ) {

            //     continue;

            // }

            // $dosen_pembimbing1 = $this->dosenModel->getDosenByInisial($worksheet->getCell("B$row")->getValue())['id'];

            // $dosen_pembimbing2 = null;

            // if ($worksheet->getCell("C$row")->getValue() != "-") {

            //     if ( $this->dosenModel->getDosenByInisial($worksheet->getCell("C$row")->getValue()) == null || $this->dosenModel->getDosenByInisial($worksheet->getCell("C$row")->getValue())['id_prodi'] != $mahasiswa['id_prodi'] ) {

            //         continue;

            //     }

            //     $dosen_pembimbing2 = $this->dosenModel->getDosenByInisial($worksheet->getCell("C$row")->getValue())['id'];

            // }

            // if ( $this->dosenModel->getDosenByInisial($worksheet->getCell("D$row")->getValue()) == null ) {

            //     continue;

            // }

            // $dosen_pembimbing_agama = $this->dosenModel->getDosenByInisial($worksheet->getCell("D$row")->getValue())['id'];



            if ($idPembimbing1 == null) {
                $this->pembimbingModel->insert([
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing1['id'],
                    'role' => 'Pembimbing Ilmu 1'
                ]);
            } else {
                $this->pembimbingModel->update($idPembimbing1, [
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing1['id'],
                    'role' => 'Pembimbing Ilmu 1'
                ]);
            }


            if ($idPembimbing2 == null) {
                $this->pembimbingModel->insert([
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing2 == null ? null : $dosen_pembimbing2['id'],
                    'role' => 'Pembimbing Ilmu 2'
                ]);
            } else {
                $this->pembimbingModel->update($idPembimbing2, [
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing2 == null ? null : $dosen_pembimbing2['id'],
                    'role' => 'Pembimbing Ilmu 2'
                ]);
            }


            if ($idPembimbingAgama == null) {
                $this->pembimbingModel->insert([
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing_agama['id'],
                    'role' => 'Pembimbing Agama'
                ]);
            } else {
                $this->pembimbingModel->update($idPembimbingAgama, [
                    'id_skripsi' => $id_skripsi,
                    'id_dosen' => $dosen_pembimbing_agama['id'],
                    'role' => 'Pembimbing Agama'
                ]);
            }
        }

        $htmlErrorMessage .= "</tbody>";
        $htmlErrorMessage .= "</table>";

        $htmlErrorMessage = str_replace("<", "&lt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace(">", "&gt;", $htmlErrorMessage);
        $htmlErrorMessage = str_replace("/", "&#47;", $htmlErrorMessage);

        if ($isAllSuccess) {
            session()->setFlashdata("message", ["icon" => "success", "title" => "Pembimbing Skripsi Berhasil Ditambahkan", "text" => "Pembimbing Skripsi berhasil ditambahkan sepenuhnya"]);
        } else {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Pembimbing Skripsi Gagal Ditambahkan", "html" => $htmlErrorMessage]);
        }

        return redirect()->to(base_url("TenagaKependidikan/pembimbing"));
    }



    public function updatePembimbing()
    {

        //autentikasi




        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $npm = $this->request->getPost("npm");

        $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

        $id_skripsi = $lastSkripsi['id'];

        $id1 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Ilmu 1')->first();

        $id2 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Ilmu 2')->first();

        $id3 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Agama')->first();

        $idPembimbing1 = $this->request->getPost("pembimbing1");

        $idPembimbing2 = $this->request->getPost("pembimbing2");

        $idPembimbingAgama = $this->request->getPost("pembimbingAgama");



        $this->pembimbingModel->update($id1, [

            'id_dosen' => $idPembimbing1,

        ]);



        if ($id2 != null) {

            $this->pembimbingModel->update($id2, [

                'id_dosen' => $idPembimbing2,

            ]);
        } else {

            $this->pembimbingModel->insert([

                'npm' => $npm,

                'id_dosen' => $idPembimbing2,

                'role' => 'Pembimbing Ilmu 2'

            ]);
        }



        $this->pembimbingModel->update($id3, [

            'id_dosen' => $idPembimbingAgama,

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Update Pembimbing Berhasil", "text" => "Pembimbing untuk Mahasiswa $npm telah berhasil diperbarui"]);

        return redirect()->to(base_url("TenagaKependidikan/pembimbing"));
    }



    public function deletePembimbing($npm)
    {

        //autentikasi



        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }

        $lastSkripsi = $this->skripsiModel->getMahasiswaLastSkripsi($npm);

        $id_skripsi = $lastSkripsi['id'];

        $id1 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Ilmu 1')->first();

        $id2 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Ilmu 2')->first();

        $id3 = $this->pembimbingModel->select('id')->where("id_skripsi", $id_skripsi)->where("role", 'Pembimbing Agama')->first();



        $this->pembimbingModel->delete($id1);



        if ($id2 != null) {

            $this->pembimbingModel->delete($id2);
        }



        $this->pembimbingModel->delete($id3);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Update Pembimbing Berhasil", "text" => "Pembimbing untuk Mahasiswa $npm telah berhasil diperbarui"]);

        return redirect()->to(base_url("TenagaKependidikan/pembimbing"));
    }

    public function pembimbingEksternal()
    {
        $data = [
            'title' => 'Kelola Pembimbing Eksternal',
            'pembimbing' => $this->pembimbingEksternalModel->findAll()
        ];
        return view('TenagaKependidikan/pembimbing_eksternal', $data);
    }

    // 2. Logika Upload Dokumen
    public function uploadDokumen()
    {
        $id = $this->request->getPost('id_pembimbing');
        $jenisDokumen = $this->request->getPost('jenis_dokumen'); // ktp, cv, atau npwp
        $file = $this->request->getFile('file_dokumen');

        // Validasi sederhana
        if (!$file->isValid()) {
            return redirect()->back()->with('error', 'File tidak valid atau tidak ada.');
        }

        // Tentukan nama kolom database berdasarkan jenis dokumen
        $kolomDB = 'file_' . $jenisDokumen; // jadi file_ktp, file_cv, dll

        // Generate nama file random
        $namaFileBaru = $file->getRandomName();

        // Pindahkan file ke folder public/uploads/pembimbing
        $file->move('uploads/pembimbing', $namaFileBaru);

        // Update Database
        $this->pembimbingEksternalModel->update($id, [
            $kolomDB => $namaFileBaru
        ]);

        return redirect()->back()->with('success', 'Dokumen ' . strtoupper($jenisDokumen) . ' berhasil diunggah.');
    }

    // 3. Logika Hapus Dokumen
    public function hapusDokumen($id, $jenis)
    {
        // Ambil data user dulu untuk tahu nama filenya
        $user = $this->pembimbingEksternalModel->find($id);
        $kolomDB = 'file_' . $jenis;
        $namaFile = $user[$kolomDB];

        // Hapus file fisik jika ada
        if ($namaFile && file_exists('uploads/pembimbing/' . $namaFile)) {
            unlink('uploads/pembimbing/' . $namaFile);
        }

        // Set database jadi NULL
        $this->pembimbingEksternalModel->update($id, [
            $kolomDB => null
        ]);

        return redirect()->back()->with('success', 'Dokumen ' . strtoupper($jenis) . ' berhasil dihapus.');
    }

    // -----------------------------------------------------------------------
    // LOGIKA PERSETUJUAN AKUN TAMU -> JADI PEMBIMBING EKSTERNAL
    // -----------------------------------------------------------------------

    // public function jadikanPembimbingEksternal($id_user_tamu)
    // {
    //     // 1. Panggil Model User (Tempat data tamu berada)
    //     // Pastikan kamu punya model ini. Biasanya UserModel atau UsersModel
    //     $userModel = new \App\Models\UserModel();

    //     // 2. Ambil data Tamu berdasarkan ID
    //     $tamu = $userModel->find($id_user_tamu);

    //     if (!$tamu) {
    //         return redirect()->back()->with('error', 'Data tamu tidak ditemukan.');
    //     }

    //     // 3. Siapkan data untuk dimasukkan ke tabel 'pembimbing_eksternal'
    //     // PERHATIKAN: Bagian kiri adalah nama kolom di tabel pembimbing_eksternal
    //     // Bagian kanan ($tamu['...']) adalah nama kolom di tabel users (sesuaikan!)
    //     $dataPembimbing = [
    //         'nama_lengkap' => $tamu['fullname'],   // Sesuaikan dg kolom nama di tabel users
    //         'instansi'     => $tamu['instansi'],   // Pastikan tamu punya kolom instansi saat daftar
    //         'email'        => $tamu['email'],
    //         'kontak'       => $tamu['no_hp'],      // Sesuaikan dg kolom no_hp di tabel users
    //         // File dokumen dibiarkan NULL dulu, karena nanti diupload manual
    //     ];

    //     // 4. Masukkan ke tabel Pembimbing Eksternal
    //     $this->pembimbingModel->insert($dataPembimbing);

    //     // 5. Update Role User tersebut jadi 'dospem eksternal' (Agar bisa login sebagai dospem)
    //     $userModel->update($id_user_tamu, [
    //         'role' => 'dospem eksternal',  // Atau id_role sesuai sistem kamu
    //         'status_akun' => 'active'      // Aktifkan akunnya
    //     ]);

    //     return redirect()->to('TenagaKependidikan/pembimbingEksternal')
    //         ->with('success', 'Akun berhasil disetujui dan masuk ke daftar Pembimbing Eksternal.');
    // }

    public function jadikanPembimbingEksternal($id_user_tamu)
    {
        // 1. Ganti UserModel dengan PersetujuanTamuModel
        // Karena data 'Tamu' ada di tabel persetujuan_tamu

        // 2. Ambil data Tamu berdasarkan ID
        $tamu = $this->persetujuanTamuModel->find($id_user_tamu);

        if (!$tamu) {
            return redirect()->back()->with('error', 'Data tamu tidak ditemukan.');
        }

        // 3. Siapkan data untuk dimasukkan ke tabel 'pembimbing_eksternal'
        // Perbaikan: Sesuaikan nama kolom dengan database kamu ($tamu['nama'], bukan 'fullname')
        $dataPembimbing = [
            'nama_lengkap' => $tamu['nama'],      // Di DB kamu kolomnya 'nama'
            'instansi'     => $tamu['instansi'],
            'email'        => $tamu['email'],
            'kontak'       => isset($tamu['no_hp']) ? $tamu['no_hp'] : '-', // Cek jika ada no_hp
            // File dokumen dibiarkan NULL dulu
        ];

        // 4. Masukkan ke tabel Pembimbing Eksternal
        // Gunakan model yang sudah di-load di __construct
        $this->pembimbingEksternalModel->insert($dataPembimbing);

        // 5. Update Akun Tamu (Pindahkan ke tabel Akun & Dosen jika perlu)
        // Logika ini sebenarnya duplikat dengan fungsi 'setujuiAkunTamu' di bawah.
        // Tapi agar error ini hilang, kita redirect saja ke fungsi yang lebih lengkap:

        return $this->setujuiAkunTamu($id_user_tamu, 'dospem');
    }


    public function pengajuanPrasidang()
    {

        //autentikasi



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $daftarPengajuan = [];
        if ($currentSemester != null)
            $daftarPengajuan = $this->pengajuanPrasidangModel->getAllPengajuanPrasidangByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            'title' => 'Pengajuan Seminar Prasidang',

            'daftarPengajuan' => $daftarPengajuan,

            'semesterList' => $allSemester,

        ];

        return view("tenagaKependidikan/pengajuan_pra_sidang", $data);
    }



    public function detailPengajuanPrasidang($idPengajuanPrasidang)
    {

        //autentikasi





        $detailPengajuan = $this->pengajuanPrasidangModel->getDetailPengajuanById($idPengajuanPrasidang);

        if ($detailPengajuan == null) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [

            'title' => 'Detail Pengajuan Prasidang',

            'detailPengajuan' => $detailPengajuan,

        ];



        return view("tenagaKependidikan/detail_pengajuan_pra_sidang", $data);
    }



    public function setujuiPengajuanPrasidang($idPengajuanPrasidang)
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $this->pengajuanPrasidangModel->update($idPengajuanPrasidang, [

            'status' => 'DISETUJUI'

        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Pengajuan Seminar Prasidang Diterima", "text" => "Pengajuan Seminar Prasidang berhasil diterima!"]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuanPrasidang"));
    }



    public function tolakPengajuanPrasidang($idPengajuanPrasidang)
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $npm = $this->request->getPost("npm");

        $this->pengajuanPrasidangModel->update($idPengajuanPrasidang, [

            'status' => 'DITOLAK'

        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Pengajuan Seminar Prasidang Ditolak", "text" => "Pengajuan Seminar Prasidang telah ditolak!"]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuanPrasidang"));
    }



    public function pengajuanSidangSkripsi()
    {

        //autentikasi



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $pengajuanSidangSkripsi = [];
        if ($currentSemester != null)
            $pengajuanSidangSkripsi = $this->pengajuanSidangModel->getAllPengajuanSidangByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            "title" => "Pengajuan Sidang Skripsi",

            "pengajuanSidangSkripsi" => $pengajuanSidangSkripsi,

            "semesterList" => $allSemester,

        ];



        return view("tenagaKependidikan/pengajuan_sidang_skripsi", $data);
    }



    public function detailPengajuanSidangSkripsi($idPengajuanSidangSkripsi)
    {

        //autentikasi




        $detailPengajuan = $this->pengajuanSidangModel->getDetailPengajuanById($idPengajuanSidangSkripsi);



        //dd($detailPengajuan);

        if ($detailPengajuan == null) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [

            'title' => 'Detail Pengajuan Sidang Skripsi',

            'detailPengajuan' => $detailPengajuan,

        ];



        return view("tenagaKependidikan/detail_pengajuan_sidang_skripsi", $data);
    }



    public function tolakPengajuanSidangSkripsi($idPengajuanSidangSkripsi)
    {

        //autentikasi




        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $npm = $this->request->getPost("npm");

        $pengajuanSidang = $this->pengajuanSidangModel->find($idPengajuanSidangSkripsi);

        if ($pengajuanSidang == null) {

            session()->setFlashdata("message", ["icon" => "error", "title" => "Pengajuan Sidang Skripsi Tidak Ditemukan", "text" => "Pengajuan Sidang Skripsi Tidak Ditemukan"]);

            return redirect()->to(base_url("TenagaKependidikan/pengajuansidangskripsi"));
        }



        $this->pengajuanSidangModel->update($idPengajuanSidangSkripsi, [

            'status' => 'DITOLAK',

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Pengajuan Ditolak", "text" => "Pengajuan Sidang Skripsi telah Ditolak"]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuansidangskripsi"));
    }



    public function setujuiPengajuanSidangSkripsi($idPengajuanSidangSkripsi)
    {

        //autentikasi





        //buat mencegah access langsung dari link

        if ($this->request->getMethod() != 'post') {

            return redirect()->back();
        }



        $pengajuanSidang = $this->pengajuanSidangModel->find($idPengajuanSidangSkripsi);

        if ($pengajuanSidang == null) {

            session()->setFlashdata("message", ["icon" => "error", "title" => "Pengajuan Sidang Skripsi Tidak Ditemukan", "text" => "Pengajuan Sidang Skripsi Tidak Ditemukan"]);

            return redirect()->to(base_url("TenagaKependidikan/pengajuansidangskripsi"));
        }



        $this->pengajuanSidangModel->update($idPengajuanSidangSkripsi, [

            'status' => 'DISETUJUI',

        ]);



        session()->setFlashdata("message", ["icon" => "success", "title" => "Pengajuan Disetujui", "text" => "Pengajuan Sidang Skripsi telah Disetujui"]);

        return redirect()->to(base_url("TenagaKependidikan/pengajuansidangskripsi"));
    }











    public function penilaianSidang()
    {

        //autentikasi



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $mahasiswa = [];
        if ($currentSemester != null)
            $mahasiswa = $this->sidangSkripsiModel->getAllSidangSkripsiByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $data = [

            'title' => 'Penilaian Sidang Mahasiswa',

            'mahasiswa' => $mahasiswa,

            'semesterList' => $allSemester,

        ];

        return view("tenagaKependidikan/penilaian_sidang", $data);
    }



    public function hasilSidangSkripsi($idSkripsi)
    {



        $lastSkripsi = $this->skripsiModel->find($idSkripsi);
        if ($lastSkripsi == null || $idSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);

        $sidangSkripsi = $this->sidangSkripsiModel->where(['id_skripsi' => $idSkripsi])->find();
        if ($sidangSkripsi == null || $idSkripsi == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $tahunAkademik = explode("-", $lastSkripsi['kode_semester'])[0];
        $semester = explode("-", $lastSkripsi['kode_semester'])[1];

        if ($tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA && $semester <= BATAS_SEMESTER_LAMA) {
            return $this->hasilSidangSkripsiOld($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }

        if ($lastSkripsi['jenis'] == JENIS_SKRIPSI_REGULER) {
            return $this->hasilSidangSkripsiNonProyek($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }

        if (in_array($lastSkripsi['jenis'], [JENIS_SKRIPSI_PROYEK_MANDIRI, JENIS_SKRIPSI_PROYEK_TIM])) {
            return $this->hasilSidangSkripsiProyek($lastSkripsi, $mahasiswa, $sidangSkripsi);
        }
    }


    private function hasilSidangSkripsiOld($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $idSidangSkripsi = $sidangSkripsi[0]['id'];

        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi[0]['dosen_penguji']])->getResultArray();

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu1' => $pembimbingIlmu1,
            'pembimbingIlmu2' => $pembimbingIlmu2,
            'pembimbingAgama' => $pembimbingAgama,
            'penguji' => $penguji,
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
        ];
        return view("tenagaKependidikan/hasil_sidang_skripsi", $data);
    }

    private function hasilSidangSkripsiNonProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $sidangSkripsi[0]['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi[0]['id']);
        $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu1[0]['id_dosen'], 'Pembimbing Ilmu 1', $sidangSkripsi[0]["id"]);
        $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu2[0]['id_dosen'], 'Pembimbing Ilmu 2', $sidangSkripsi[0]["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi[0]["id"]);

        $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

        $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
            $lastSkripsi['id'],
            $sidangSkripsi[0]['id'],
            $sidangSkripsi[0]['dosen_penguji'],
            $pembimbingIlmu1[0]['id_dosen'],
            $pembimbingIlmu2[0]['id_dosen'],
            $pembimbingAgama[0]['id_dosen']
        );

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu1' => $pembimbingIlmu1,
            'pembimbingIlmu2' => $pembimbingIlmu2,
            'pembimbingAgama' => $pembimbingAgama,
            'penguji' => $penguji,
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'rubrikNilai' => $rubrikNilai,
            'avgNilai' => $rataRataNilai,
        ];
        return view("tenagaKependidikan/hasil_sidang_skripsi_non_proyek", $data);
    }

    private function hasilSidangSkripsiProyek($lastSkripsi, $mahasiswa, $sidangSkripsi)
    {
        $pembimbingIlmu = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $klien = $sidangSkripsi[0]['klien'] == null ? null : $this->klienModel->find($sidangSkripsi[0]['klien']);
        $penguji = $sidangSkripsi[0]['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi[0]['dosen_penguji']);

        $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['dosen_penguji'], 'Penguji', $sidangSkripsi[0]["id"]);
        $nilaiPembimbing = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu[0]['id_dosen'], 'Pembimbing Ilmu', $sidangSkripsi[0]["id"]);
        $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi[0]["id"]);
        $nilaiKlien = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi[0]['klien'], 'Klien', $sidangSkripsi[0]["id"]);

        $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Penguji');
        $rubrikPembimbing = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Ilmu');
        $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Pembimbing Agama');
        $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan('Klien');

        $totalBobot = $this->penilaianSidangParamModel->getAllSumBobot();
        $totalNilai = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($lastSkripsi['id'], $sidangSkripsi[0]["id"], $lastSkripsi['jenis']);

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'mahasiswa' => $mahasiswa,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu' => $pembimbingIlmu,
            'pembimbingAgama' => $pembimbingAgama,
            'klien' => $klien,
            'penguji' => $penguji,
            'nilaiPembimbing' => $nilaiPembimbing,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
            'nilaiKlien' => $nilaiKlien,
            'rubrikPenguji' => $rubrikPenguji,
            'rubrikPembimbing' => $rubrikPembimbing,
            'rubrikPembimbingAgama' => $rubrikPembimbingAgama,
            'rubrikKlien' => $rubrikKlien,
            'totalBobot' => $totalBobot,
            'totalNilai' => $totalNilai,
        ];
        return view("tenagaKependidikan/hasil_sidang_skripsi_proyek", $data);
    }

public function cetakBeritaAcara($id_skripsi)
{
    // 1. Ambil data skripsi.
    $lastSkripsi = $this->skripsiModel->find($id_skripsi);

    if (!$lastSkripsi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // 2. Ambil data mahasiswa.
    $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);

    if (!$mahasiswa) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // 3. Ambil program studi.
    $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

    if (!$prodi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // 4. Ambil data sidang terbaru.
    $sidangSkripsi = $this->sidangSkripsiModel
        ->where('id_skripsi', $id_skripsi)
        ->orderBy('id', 'DESC')
        ->first();

    if (!$sidangSkripsi) {
        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
    }

    // 5. Periksa apakah termasuk data akademik lama.
    $kodeSemester = explode('-', $lastSkripsi['kode_semester']);

    $tahunAkademik = (int) ($kodeSemester[0] ?? 0);
    $semester = (int) ($kodeSemester[1] ?? 0);

    if (
        $tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA
        && $semester <= BATAS_SEMESTER_LAMA
    ) {
        return $this->cetakBeritaAcaraOld(
            $lastSkripsi,
            $sidangSkripsi,
            $mahasiswa,
            $prodi
        );
    }

    $inisialProdi = strtoupper(trim($prodi['inisial'] ?? ''));

    // 6. Ambil rubrik penilaian dinamis untuk Prodi TI.
    $rubrikDinamis = null;

    if ($inisialProdi === 'TI') {
        $db = \Config\Database::connect();

        $jumlahPenilaianDinamis = $db
            ->table('penilaian_sidang_detail')
            ->where('id_sidang_skripsi', $sidangSkripsi['id'])
            ->countAllResults();

        if ($jumlahPenilaianDinamis > 0) {
            $rubrikDinamis = $this->beritaAcaraRubrikModel
                ->getRubrikBeritaAcara($sidangSkripsi['id']);
        }
    }

    // 7. Pisahkan Berita Acara Proyek Akhir berdasarkan program studi.
if (
    in_array(
        $lastSkripsi['jenis'],
        [
            JENIS_SKRIPSI_PROYEK_MANDIRI,
            JENIS_SKRIPSI_PROYEK_TIM
        ],
        true
    )
) {
    if ($inisialProdi === 'TI') {
        return $this->cetakBeritaAcaraProyekTI(
            $lastSkripsi,
            $sidangSkripsi,
            $mahasiswa,
            $prodi
        );
    }

    if ($inisialProdi === 'PDSI') {
        return $this->cetakBeritaAcaraProyekPDSI(
            $lastSkripsi,
            $sidangSkripsi,
            $mahasiswa,
            $prodi
        );
    }

    throw new \RuntimeException(
        'Program studi tidak memiliki konfigurasi Berita Acara Proyek Akhir.'
    );
}

    // 8. Publikasi TI menggunakan endpoint khusus.
    if (
        $inisialProdi === 'TI'
        && $rubrikDinamis !== null
        && (int) ($rubrikDinamis['versi']['id_jenis_tugas_akhir'] ?? 0) === 3
    ) {
        return $this->response
            ->setStatusCode(409)
            ->setJSON([
                'status' => 'error',
                'message' => 'Berita Acara Publikasi TI menggunakan endpoint khusus.'
            ]);
    }

    // 9. Publikasi PdSI menggunakan rubrik versi 6 dan tiga penilai.
    if (
        $inisialProdi === 'PDSI'
        && (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0) === 6
    ) {
        return $this->cetakBeritaAcaraPublikasiPDSI(
            $lastSkripsi,
            $sidangSkripsi,
            $mahasiswa,
            $prodi
        );
    }

    // 10. Skripsi dan jenis tugas akhir lain tetap menggunakan alur sebelumnya.
    return $this->cetakBeritaAcaraNonProyek(
        $lastSkripsi,
        $sidangSkripsi,
        $mahasiswa,
        $prodi,
        $rubrikDinamis
    );
}

    private function cetakBeritaAcaraOld($lastSkripsi, $sidangSkripsi, $mahasiswa, $prodi)
    {
        $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);
        $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);
        $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);
        $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);


        $idSidangSkripsi = $sidangSkripsi['id'];


        $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();
        $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();
        $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();
        $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();


        $arrBeritaAcara = [];

        array_push($arrBeritaAcara, [
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'pembimbingIlmu1' => $pembimbingIlmu1,
            'pembimbingIlmu2' => $pembimbingIlmu2,
            'pembimbingAgama' => $pembimbingAgama,
            'penguji' => $penguji,
            'nilaiPembimbing1' => $nilaiPembimbing1,
            'nilaiPembimbing2' => $nilaiPembimbing2,
            'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
            'nilaiPenguji' => $nilaiPenguji,
        ]);


        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("tenagaKependidikan/berita_acara", $data);
    }

/**
 * Berita Acara Proyek Akhir TI.
 * Pemrosesan rubrik TI tidak digunakan oleh PdSI.
 */
private function cetakBeritaAcaraProyekTI(
    $lastSkripsi,
    $sidangSkripsi,
    $mahasiswa,
    $prodi
) {
    if (
        (int) ($prodi['id'] ?? 0) !== 1
        || (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0) !== 2
    ) {
        throw new \RuntimeException(
            'Fungsi ini hanya untuk Proyek Akhir TI.'
        );
    }

    $db = \Config\Database::connect();
    $idSidangSkripsi = (int) $sidangSkripsi['id'];

    $pembimbingIlmu = $this->pembimbingModel
        ->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);

    $pembimbingAgama = $this->pembimbingModel
        ->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);

    $penguji = !empty($sidangSkripsi['dosen_penguji'])
        ? $this->dosenModel->find($sidangSkripsi['dosen_penguji'])
        : null;

    $klien = !empty($sidangSkripsi['klien'])
        ? $this->klienModel->find($sidangSkripsi['klien'])
        : null;

    $versiPenilaian = $db->table('penilaian_sidang_detail')
        ->select('id_versi')
        ->where('id_sidang_skripsi', $idSidangSkripsi)
        ->groupBy('id_versi')
        ->get()
        ->getResultArray();

    if (
        count($versiPenilaian) !== 1
        || (int) $versiPenilaian[0]['id_versi'] !== 2
    ) {
        throw new \RuntimeException(
            'Penilaian Proyek Akhir TI harus menggunakan rubrik versi 2.'
        );
    }

    $idVersi = 2;

    $rubrikVersi = $db->table('rubrik_versi rv')
        ->select([
            'rv.id_versi',
            'rv.id_rubrik',
            'rv.nomor_versi',
            'rv.nama_versi',
            'rp.nama_rubrik',
            'rp.id_jenis_tugas_akhir',
            'jta.nama_jenis_tugas_akhir',
            'jta.id_prodi AS id_prodi_jenis_ta',
        ])
        ->join(
            'rubrik_penilaian rp',
            'rp.id_rubrik = rv.id_rubrik'
        )
        ->join(
            'jenis_tugas_akhir jta',
            'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir'
        )
        ->where('rv.id_versi', $idVersi)
        ->get()
        ->getRowArray();

    if (
        !$rubrikVersi
        || (int) $rubrikVersi['id_prodi_jenis_ta'] !== 1
        || (int) $rubrikVersi['id_jenis_tugas_akhir'] !== 2
    ) {
        throw new \RuntimeException(
            'Rubrik versi 2 bukan milik Proyek Akhir TI.'
        );
    }

    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    $daftarPenilai = [
        [
            'id' => $penguji['id'] ?? null,
            'peran' => 'Penguji',
            'label' => 'PENILAIAN PENGUJI',
            'nama' => $penguji['nama'] ?? '-',
        ],
        [
            'id' => $pembimbingIlmu[0]['id_dosen'] ?? null,
            'peran' => 'Pembimbing Ilmu 1',
            'label' => 'PENILAIAN PEMBIMBING ILMU',
            'nama' => $pembimbingIlmu[0]['nama_dosen'] ?? '-',
        ],
        [
            'id' => $pembimbingAgama[0]['id_dosen'] ?? null,
            'peran' => 'Pembimbing Agama',
            'label' => 'PENILAIAN PEMBIMBING AGAMA',
            'nama' => $pembimbingAgama[0]['nama_dosen'] ?? '-',
        ],
        [
            'id' => $klien['id'] ?? null,
            'peran' => 'Klien',
            'label' => 'PENILAIAN KLIEN',
            'nama' => $klien['nama'] ?? '-',
        ],
    ];

    $penilaianDinamis = [];

    foreach ($daftarPenilai as $penilai) {
        if (empty($penilai['id'])) {
            throw new \RuntimeException(
                'Data penilai ' . $penilai['label'] . ' belum tersedia.'
            );
        }

        $kelompok = $db->table('rubrik_kelompok rk')
            ->select('rk.*')
            ->join(
                'rubrik_kelompok_peran rkp',
                'rkp.id_kelompok = rk.id_kelompok'
            )
            ->where('rk.id_versi', $idVersi)
            ->where('rkp.peran_penilai', $penilai['peran'])
            ->orderBy('rk.urutan', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($kelompok)) {
            throw new \RuntimeException(
                'Kelompok rubrik ' . $penilai['peran'] . ' tidak ditemukan.'
            );
        }

        foreach ($kelompok as &$group) {
            $group['kriteria'] = $db->table('rubrik_kriteria')
                ->where('id_kelompok', $group['id_kelompok'])
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($group['kriteria'] as &$kriteria) {
                $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getResultArray();

                $kriteria['deskripsi_tingkat'] = [];

                foreach ($deskripsi as $item) {
                    $kriteria['deskripsi_tingkat'][$item['id_tingkat']] =
                        $item['deskripsi'];
                }

                $nilai = $db->table('penilaian_sidang_detail')
                    ->where('id_sidang_skripsi', $idSidangSkripsi)
                    ->where('id_penilai', $penilai['id'])
                    ->where('peran_penilai', $penilai['peran'])
                    ->where('id_versi', $idVersi)
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getRowArray();

                $kriteria['nilai'] = $nilai['nilai'] ?? null;
                $kriteria['id_tingkat_terpilih'] =
                    $nilai['id_tingkat'] ?? null;
            }

            unset($kriteria);
        }

        unset($group);

        $penilaianDinamis[] = [
            'label' => $penilai['label'],
            'namaPenilai' => $penilai['nama'],
            'kelompok' => $kelompok,
            'tingkat' => $tingkat,
        ];
    }

    $nilaiAkhir = $this->penilaianSidangNewModel
        ->getTotalProyekByIdSidang(
            $lastSkripsi['id'],
            $idSidangSkripsi,
            $lastSkripsi['jenis']
        );

    $arrBeritaAcara[] = [
        'mahasiswa' => $mahasiswa,
        'prodi' => $prodi,
        'lastSkripsi' => $lastSkripsi,
        'sidangSkripsi' => $sidangSkripsi,
        'pembimbingIlmu' => $pembimbingIlmu,
        'pembimbingAgama' => $pembimbingAgama,
        'klien' => $klien,
        'penguji' => $penguji,
        'nilaiAkhir' => $nilaiAkhir,
        'penilaianDinamis' => $penilaianDinamis,
    ];

    return view('tenagaKependidikan/berita_acara_new', [
        'title' => 'Berita Acara Ujian Proyek Akhir',
        'arrBeritaAcara' => $arrBeritaAcara,
    ]);
}
    
/**
 * Berita Acara Proyek Akhir khusus PdSI.
 * Seluruh kelompok rubrik dinilai oleh satu dosen penguji.
 */

/**
 * Berita Acara Proyek Akhir khusus PdSI.
 * Terdiri dari penilaian Penguji Murni,
 * Pembimbing Ilmu, dan Pembimbing Agama.
 */

/**
 * Berita Acara Proyek Akhir khusus PdSI.
 * Menampilkan penilaian Penguji Murni, Pembimbing Ilmu,
 * Pembimbing Agama, dan rekap nilai akhir.
 */
private function cetakBeritaAcaraProyekPDSI(
    $lastSkripsi,
    $sidangSkripsi,
    $mahasiswa,
    $prodi
) {
    if (
        (int) ($prodi['id'] ?? 0) !== 2
        || (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0) !== 5
    ) {
        throw new \RuntimeException(
            'Fungsi ini hanya untuk Proyek Akhir PdSI.'
        );
    }

    $db = \Config\Database::connect();
    $idSidangSkripsi = (int) $sidangSkripsi['id'];
    $idSkripsi = (int) $lastSkripsi['id'];
    $idVersi = 5;

    // Pastikan dosen penguji sudah ditentukan.
    if (empty($sidangSkripsi['dosen_penguji'])) {
        throw new \RuntimeException(
            'Dosen penguji Proyek Akhir PdSI belum ditentukan.'
        );
    }

    $penguji = $this->dosenModel->find(
        $sidangSkripsi['dosen_penguji']
    );

    if (!$penguji) {
        throw new \RuntimeException(
            'Data dosen penguji tidak ditemukan.'
        );
    }

    // Ambil data pembimbing.
    $dataPembimbingIlmu =
        $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($idSkripsi);

    $dataPembimbingAgama =
        $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($idSkripsi);

    if (empty($dataPembimbingIlmu) || empty($dataPembimbingAgama)) {
        throw new \RuntimeException(
            'Data Pembimbing Ilmu atau Pembimbing Agama belum lengkap.'
        );
    }

    $dataPembimbingIlmu = is_array($dataPembimbingIlmu)
        ? (isset($dataPembimbingIlmu[0]) ? $dataPembimbingIlmu[0] : $dataPembimbingIlmu)
        : null;

    $dataPembimbingAgama = is_array($dataPembimbingAgama)
        ? (isset($dataPembimbingAgama[0]) ? $dataPembimbingAgama[0] : $dataPembimbingAgama)
        : null;

    $pembimbingIlmu = !empty($dataPembimbingIlmu['id_dosen'])
        ? $this->dosenModel->find($dataPembimbingIlmu['id_dosen'])
        : null;

    $pembimbingAgama = !empty($dataPembimbingAgama['id_dosen'])
        ? $this->dosenModel->find($dataPembimbingAgama['id_dosen'])
        : null;

    if (!$pembimbingIlmu || !$pembimbingAgama) {
        throw new \RuntimeException(
            'Data dosen pembimbing tidak ditemukan.'
        );
    }

    // Pastikan sidang menggunakan rubrik versi 5.
    $versiPenilaian = $db->table('penilaian_sidang_detail')
        ->select('id_versi')
        ->where('id_sidang_skripsi', $idSidangSkripsi)
        ->groupBy('id_versi')
        ->get()
        ->getResultArray();

    if (
        count($versiPenilaian) !== 1
        || (int) $versiPenilaian[0]['id_versi'] !== $idVersi
    ) {
        throw new \RuntimeException(
            'Penilaian Proyek Akhir PdSI harus menggunakan rubrik versi 5.'
        );
    }

    // Validasi bahwa versi 5 memang milik Proyek Akhir PdSI.
    $rubrikVersi = $db->table('rubrik_versi rv')
        ->select([
            'rv.id_versi',
            'rp.id_jenis_tugas_akhir',
            'jta.id_prodi AS id_prodi_jenis_ta',
        ])
        ->join('rubrik_penilaian rp', 'rp.id_rubrik = rv.id_rubrik')
        ->join(
            'jenis_tugas_akhir jta',
            'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir'
        )
        ->where('rv.id_versi', $idVersi)
        ->get()
        ->getRowArray();

    if (
        !$rubrikVersi
        || (int) $rubrikVersi['id_prodi_jenis_ta'] !== 2
        || (int) $rubrikVersi['id_jenis_tugas_akhir'] !== 5
    ) {
        throw new \RuntimeException(
            'Rubrik versi 5 bukan milik Proyek Akhir PdSI.'
        );
    }

    // Ambil tingkat penilaian dan seluruh kelompok rubrik.
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    $kelompokRubrik = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    if (empty($kelompokRubrik)) {
        throw new \RuntimeException(
            'Kelompok rubrik Proyek Akhir PdSI tidak ditemukan.'
        );
    }

    // Tiga penilai untuk Berita Acara PdSI.
    $daftarPenilai = [
        [
            'id' => $penguji['id'],
            'peran' => 'Penguji Murni',
            'label' => 'PENILAIAN PENGUJI MURNI',
            'nama' => $penguji['nama'] ?? '-',
        ],
        [
            'id' => $pembimbingIlmu['id'],
            'peran' => 'Pembimbing Ilmu',
            'label' => 'PENILAIAN PEMBIMBING ILMU',
            'nama' => $pembimbingIlmu['nama'] ?? '-',
        ],
        [
            'id' => $pembimbingAgama['id'],
            'peran' => 'Pembimbing Agama',
            'label' => 'PENILAIAN PEMBIMBING AGAMA',
            'nama' => $pembimbingAgama['nama'] ?? '-',
        ],
    ];

    $penilaianDinamis = [];
    $rekapPenilaian = [];
    $semuaPenilaiLengkap = true;

    foreach ($daftarPenilai as $penilai) {
        $kelompokPenilai = [];
        $totalPenilai = 0;
        $penilaiLengkap = true;

        foreach ($kelompokRubrik as $group) {
            $group['kriteria'] = $db->table('rubrik_kriteria')
                ->where('id_kelompok', $group['id_kelompok'])
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            $nilaiKelompok = 0;

            foreach ($group['kriteria'] as &$kriteria) {
                $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getResultArray();

                $kriteria['deskripsi_tingkat'] = [];

                foreach ($deskripsi as $item) {
                    $kriteria['deskripsi_tingkat'][$item['id_tingkat']] =
                        $item['deskripsi'];
                }

                // Ambil nilai berdasarkan sidang, penilai, versi, dan kriteria.
                $nilai = $db->table('penilaian_sidang_detail')
                    ->where('id_sidang_skripsi', $idSidangSkripsi)
                    ->where('id_penilai', $penilai['id'])
                    ->where('id_versi', $idVersi)
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getRowArray();

                $kriteria['nilai'] = $nilai['nilai'] ?? null;
                $kriteria['id_tingkat_terpilih'] =
                    $nilai['id_tingkat'] ?? null;

                if (!is_numeric($kriteria['nilai'])) {
                    $penilaiLengkap = false;
                    continue;
                }

                $bobotKriteria = (float) ($kriteria['bobot_kriteria'] ?? 0);

                $nilaiKelompok +=
                    (float) $kriteria['nilai'] * ($bobotKriteria / 100);
            }

            unset($kriteria);

            // Nilai kelompok dikalikan bobot kelompok.
            $bobotKelompok = (float) ($group['bobot'] ?? 0);

            $group['nilai_kelompok'] = round($nilaiKelompok, 2);
            $group['nilai_berbobot'] = round(
                $nilaiKelompok * ($bobotKelompok / 100),
                2
            );

            $totalPenilai += $group['nilai_berbobot'];
            $kelompokPenilai[] = $group;
        }

        if (!$penilaiLengkap) {
            $semuaPenilaiLengkap = false;
        }

        $totalPenilai = $penilaiLengkap
            ? round($totalPenilai, 2)
            : null;

        $penilaianDinamis[] = [
            'label' => $penilai['label'],
            'namaPenilai' => $penilai['nama'],
            'kelompok' => $kelompokPenilai,
            'tingkat' => $tingkat,
            'total_nilai' => $totalPenilai,
        ];

        $rekapPenilaian[] = [
            'peran' => $penilai['peran'],
            'nama' => $penilai['nama'],
            'nilai' => $totalPenilai,
        ];
    }

    // Nilai akhir adalah rata-rata dari ketiga penilai.
    $nilaiAkhir = null;

    if ($semuaPenilaiLengkap) {
        $jumlahNilai = array_sum(
            array_column($rekapPenilaian, 'nilai')
        );

        $nilaiAkhir = round($jumlahNilai / 3, 2);
    }

    $arrBeritaAcara = [
        [
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'penguji' => $penguji,
            'pembimbingIlmu' => $pembimbingIlmu,
            'pembimbingAgama' => $pembimbingAgama,
            'penilaianDinamis' => $penilaianDinamis,
            'rekapPenilaian' => $rekapPenilaian,
            'nilaiAkhir' => $nilaiAkhir,
        ],
    ];

    return view('tenagaKependidikan/berita_acara_new', [
        'title' => 'Berita Acara Proyek Akhir PdSI',
        'arrBeritaAcara' => $arrBeritaAcara,
    ]);
}


/**
 * Berita Acara Publikasi khusus PdSI.
 * Rubrik versi 6, dengan tiga penilai.
 */
private function cetakBeritaAcaraPublikasiPDSI(
    $lastSkripsi,
    $sidangSkripsi,
    $mahasiswa,
    $prodi
) {
    if (
        (int) ($prodi['id'] ?? 0) !== 2
        || (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0) !== 6
    ) {
        throw new \RuntimeException(
            'Fungsi ini hanya untuk Publikasi PdSI.'
        );
    }

    $db = \Config\Database::connect();
    $idSidang = (int) $sidangSkripsi['id'];
    $idSkripsi = (int) $lastSkripsi['id'];
    $idVersi = 6;

    // Ambil dosen penguji.
    if (empty($sidangSkripsi['dosen_penguji'])) {
        throw new \RuntimeException('Dosen penguji belum ditentukan.');
    }

    $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);

    // Ambil pembimbing.
    $dataPembimbingIlmu =
        $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($idSkripsi);

    $dataPembimbingAgama =
        $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($idSkripsi);

    if (!$penguji || !$dataPembimbingIlmu || !$dataPembimbingAgama) {
        throw new \RuntimeException(
            'Data dosen penguji atau pembimbing belum lengkap.'
        );
    }

    $pembimbingIlmu = $this->dosenModel->find(
        $dataPembimbingIlmu['id_dosen']
    );

    $pembimbingAgama = $this->dosenModel->find(
        $dataPembimbingAgama['id_dosen']
    );

    if (!$pembimbingIlmu || !$pembimbingAgama) {
        throw new \RuntimeException('Data dosen pembimbing tidak ditemukan.');
    }

    // Validasi kepemilikan rubrik versi 6.
    $rubrikVersi = $db->table('rubrik_versi rv')
        ->select([
            'rv.id_versi',
            'rp.id_jenis_tugas_akhir',
            'jta.id_prodi',
        ])
        ->join('rubrik_penilaian rp', 'rp.id_rubrik = rv.id_rubrik')
        ->join(
            'jenis_tugas_akhir jta',
            'jta.id_jenis_tugas_akhir = rp.id_jenis_tugas_akhir'
        )
        ->where('rv.id_versi', $idVersi)
        ->get()
        ->getRowArray();

    if (
        !$rubrikVersi
        || (int) $rubrikVersi['id_jenis_tugas_akhir'] !== 6
        || (int) $rubrikVersi['id_prodi'] !== 2
    ) {
        throw new \RuntimeException(
            'Rubrik versi 6 bukan milik Publikasi PdSI.'
        );
    }

    // Pastikan detail penilaian sidang menggunakan rubrik versi 6.
    $versiPenilaian = $db->table('penilaian_sidang_detail')
        ->select('id_versi')
        ->where('id_sidang_skripsi', $idSidang)
        ->groupBy('id_versi')
        ->get()
        ->getResultArray();

    if (
        count($versiPenilaian) !== 1
        || (int) $versiPenilaian[0]['id_versi'] !== $idVersi
    ) {
        throw new \RuntimeException(
            'Penilaian Publikasi PdSI harus menggunakan rubrik versi 6.'
        );
    }

    // Ambil tingkat penilaian.
    $tingkat = $db->table('rubrik_tingkat')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    // Ambil kelompok rubrik.
    $kelompokRubrik = $db->table('rubrik_kelompok')
        ->where('id_versi', $idVersi)
        ->orderBy('urutan', 'ASC')
        ->get()
        ->getResultArray();

    if (count($kelompokRubrik) !== 4) {
        throw new \RuntimeException(
            'Rubrik Publikasi PdSI harus memiliki empat kelompok.'
        );
    }

    $daftarPenilai = [
        [
            'id' => $penguji['id'],
            'peran' => 'Penguji Murni',
            'label' => 'PENILAIAN PENGUJI MURNI',
            'nama' => $penguji['nama'] ?? '-',
        ],
        [
            'id' => $pembimbingIlmu['id'],
            'peran' => 'Pembimbing Ilmu',
            'label' => 'PENILAIAN PEMBIMBING ILMU',
            'nama' => $pembimbingIlmu['nama'] ?? '-',
        ],
        [
            'id' => $pembimbingAgama['id'],
            'peran' => 'Pembimbing Agama',
            'label' => 'PENILAIAN PEMBIMBING AGAMA',
            'nama' => $pembimbingAgama['nama'] ?? '-',
        ],
    ];

    $penilaianDinamis = [];
    $rekapPenilaian = [];
    $semuaLengkap = true;

    foreach ($daftarPenilai as $penilai) {
        $kelompokPenilai = [];
        $totalPenilai = 0;
        $penilaiLengkap = true;

        foreach ($kelompokRubrik as $group) {
            $group['kriteria'] = $db->table('rubrik_kriteria')
                ->where('id_kelompok', $group['id_kelompok'])
                ->orderBy('urutan', 'ASC')
                ->get()
                ->getResultArray();

            $jumlahNilai = 0;
            $jumlahKriteriaDinilai = 0;

            foreach ($group['kriteria'] as &$kriteria) {
                $deskripsi = $db->table('rubrik_deskripsi_tingkat')
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getResultArray();

                $kriteria['deskripsi_tingkat'] = [];

                foreach ($deskripsi as $item) {
                    $kriteria['deskripsi_tingkat'][$item['id_tingkat']] =
                        $item['deskripsi'];
                }

                $nilai = $db->table('penilaian_sidang_detail')
                    ->where('id_sidang_skripsi', $idSidang)
                    ->where('id_penilai', $penilai['id'])
                    ->where('id_versi', $idVersi)
                    ->where('id_kriteria', $kriteria['id_kriteria'])
                    ->get()
                    ->getRowArray();

                $kriteria['nilai'] = $nilai['nilai'] ?? null;
                $kriteria['id_tingkat_terpilih'] =
                    $nilai['id_tingkat'] ?? null;

                if (is_numeric($kriteria['nilai'])) {
                    $jumlahNilai += (float) $kriteria['nilai'];
                    $jumlahKriteriaDinilai++;
                } else {
                    $penilaiLengkap = false;
                }
            }

            unset($kriteria);

            // Rata-rata kriteria dalam kelompok.
            $nilaiKelompok = $jumlahKriteriaDinilai > 0
                ? $jumlahNilai / count($group['kriteria'])
                : 0;

            $group['nilai_kelompok'] = round($nilaiKelompok, 2);
            $group['nilai_berbobot'] = round(
                $nilaiKelompok * ((float) $group['bobot'] / 100),
                2
            );

            $totalPenilai += $group['nilai_berbobot'];
            $kelompokPenilai[] = $group;
        }

        if (!$penilaiLengkap) {
            $semuaLengkap = false;
            $totalPenilai = null;
        } else {
            $totalPenilai = round($totalPenilai, 2);
        }

        $penilaianDinamis[] = [
            'label' => $penilai['label'],
            'namaPenilai' => $penilai['nama'],
            'kelompok' => $kelompokPenilai,
            'tingkat' => $tingkat,
            'total_nilai' => $totalPenilai,
        ];

        $rekapPenilaian[] = [
            'peran' => $penilai['peran'],
            'nama' => $penilai['nama'],
            'nilai' => $totalPenilai,
        ];
    }

    // Rata-rata nilai ketiga penilai.
    $nilaiAkhir = null;

    if ($semuaLengkap) {
        $nilaiAkhir = round(
            array_sum(array_column($rekapPenilaian, 'nilai')) / 3,
            2
        );
    }

    return view('tenagaKependidikan/berita_acara_new', [
        'title' => 'Berita Acara Publikasi PdSI',
        'arrBeritaAcara' => [[
            'mahasiswa' => $mahasiswa,
            'prodi' => $prodi,
            'lastSkripsi' => $lastSkripsi,
            'sidangSkripsi' => $sidangSkripsi,
            'penguji' => $penguji,
            'pembimbingIlmu' => $pembimbingIlmu,
            'pembimbingAgama' => $pembimbingAgama,
            'penilaianDinamis' => $penilaianDinamis,
            'rekapPenilaian' => $rekapPenilaian,
            'nilaiAkhir' => $nilaiAkhir,
        ]],
    ]);
}


/**
 * Menyiapkan data Berita Acara khusus Publikasi TI.
 */
/**
 * API GET:
 * Mengambil data Berita Acara khusus Publikasi TI.
 */
public function apiDataBeritaAcaraPublikasiTI($id_skripsi)
{
    // 1. Validasi akses Tendik.
    if (!$this->authenticate(['tendik'])) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses sebagai Tendik.'
            ]);
    }

    // 2. Ambil data skripsi.
    $lastSkripsi = $this->skripsiModel->find($id_skripsi);

    if (!$lastSkripsi) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data tugas akhir tidak ditemukan.'
            ]);
    }

    // 3. Ambil data mahasiswa.
    $mahasiswa = $this->mahasiswaModel->find($lastSkripsi['npm']);

    if (!$mahasiswa) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data mahasiswa tidak ditemukan.'
            ]);
    }

    // 4. Pastikan mahasiswa berasal dari TI.
    $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

    if (
        !$prodi ||
        strtoupper(trim($prodi['inisial'] ?? '')) !== 'TI'
    ) {
        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status' => 'error',
                'message' => 'Berita Acara ini hanya untuk Prodi Teknik Informatika.'
            ]);
    }

    // 5. Ambil data sidang terbaru.
    $sidangSkripsi = $this->sidangSkripsiModel
        ->where('id_skripsi', $id_skripsi)
        ->orderBy('id', 'DESC')
        ->first();

    if (!$sidangSkripsi) {
        return $this->response
            ->setStatusCode(404)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data sidang tidak ditemukan.'
            ]);
    }

    // 6. Ambil rubrik khusus Publikasi TI.
    try {
        $rubrikDinamis = $this->beritaAcaraRubrikModel
            ->getRubrikPublikasiTI($sidangSkripsi['id']);
    } catch (\Throwable $e) {
        log_message(
            'error',
            'Gagal mengambil rubrik Berita Acara Publikasi TI: '
            . $e->getMessage()
        );

        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
    }

    if (!$rubrikDinamis) {
        return $this->response
            ->setStatusCode(422)
            ->setJSON([
                'status' => 'error',
                'message' => 'Data penilaian rubrik belum tersedia.'
            ]);
    }

    // 7. Ambil data pembimbing.
    $pembimbingIlmu1 = $this->pembimbingModel
        ->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);

    $pembimbingIlmu2 = $this->pembimbingModel
        ->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);

    $pembimbingAgama = $this->pembimbingModel
        ->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);

    // 8. Ambil data penguji.
    $penguji = !empty($sidangSkripsi['dosen_penguji'])
        ? $this->dosenModel->find($sidangSkripsi['dosen_penguji'])
        : null;

    // 9. Siapkan data Berita Acara Publikasi TI.
    $dataBeritaAcara = [
        'mahasiswa' => $mahasiswa,
        'prodi' => $prodi,
        'lastSkripsi' => $lastSkripsi,
        'sidangSkripsi' => $sidangSkripsi,

        'pembimbingIlmu1' => $pembimbingIlmu1[0] ?? null,
        'pembimbingIlmu2' => $pembimbingIlmu2[0] ?? null,
        'pembimbingAgama' => $pembimbingAgama[0] ?? null,
        'penguji' => $penguji,

        'rubrikDinamis' => $rubrikDinamis,
        'nilaiAkhir' => $rubrikDinamis['rekap'] ?? null,
    ];

    return $this->response
        ->setStatusCode(200)
        ->setJSON([
            'status' => 'success',
            'jenis_berita_acara' => 'PUBLIKASI_TI',
            'data' => $dataBeritaAcara
        ]);
}

private function cetakBeritaAcaraNonProyek(
    $lastSkripsi,
    $sidangSkripsi,
    $mahasiswa,
    $prodi,
    $rubrikDinamis = null
) {
    // 1. Ambil data pembimbing.
    $pembimbingIlmu1 = $this->pembimbingModel
        ->getPembimbingIlmu1ByIdSkripsi($lastSkripsi['id']);

    $pembimbingIlmu2 = $this->pembimbingModel
        ->getPembimbingIlmu2ByIdSkripsi($lastSkripsi['id']);

    $pembimbingAgama = $this->pembimbingModel
        ->getPembimbingAgamaByIdSkripsi($lastSkripsi['id']);

    $pembimbingIlmu1Data = $pembimbingIlmu1[0] ?? null;
    $pembimbingIlmu2Data = $pembimbingIlmu2[0] ?? null;
    $pembimbingAgamaData = $pembimbingAgama[0] ?? null;

    // 2. Ambil data penguji.
    $penguji = !empty($sidangSkripsi['dosen_penguji'])
        ? $this->dosenModel->find($sidangSkripsi['dosen_penguji'])
        : null;

    // 3. Ambil nilai masing-masing penilai dari sistem lama.
    $nilaiPenguji = !empty($sidangSkripsi['dosen_penguji'])
        ? $this->penilaianSidangNewModel->getPenilaianSidang(
            $sidangSkripsi['dosen_penguji'],
            'Dosen Penguji',
            $sidangSkripsi['id']
        )
        : [];

    $nilaiPembimbing1 = !empty($pembimbingIlmu1Data['id_dosen'])
        ? $this->penilaianSidangNewModel->getPenilaianSidang(
            $pembimbingIlmu1Data['id_dosen'],
            'Pembimbing Ilmu 1',
            $sidangSkripsi['id']
        )
        : [];

    $nilaiPembimbing2 = !empty($pembimbingIlmu2Data['id_dosen'])
        ? $this->penilaianSidangNewModel->getPenilaianSidang(
            $pembimbingIlmu2Data['id_dosen'],
            'Pembimbing Ilmu 2',
            $sidangSkripsi['id']
        )
        : [];

    $nilaiPembimbingAgama = !empty($pembimbingAgamaData['id_dosen'])
        ? $this->penilaianSidangNewModel->getPenilaianSidang(
            $pembimbingAgamaData['id_dosen'],
            'Pembimbing Agama',
            $sidangSkripsi['id']
        )
        : [];

    // 4. Hitung nilai akhir.
    if ($rubrikDinamis !== null) {
        // Menggunakan hasil perhitungan rubrik dinamis.
        $rataRataNilai = $rubrikDinamis['rekap'];
    } else {
        // Mempertahankan perhitungan nilai dari sistem lama.
        $rataRataNilai = $this->penilaianSidangNewModel
            ->getAverageByIdSidang(
                $lastSkripsi['id'],
                $sidangSkripsi['id'],
                $sidangSkripsi['dosen_penguji'],
                $pembimbingIlmu1Data['id_dosen'] ?? null,
                $pembimbingIlmu2Data['id_dosen'] ?? null,
                $pembimbingAgamaData['id_dosen'] ?? null
            );
    }

    // 5. Siapkan data Berita Acara.
    $arrBeritaAcara = [];
        // Rubrik penilaian lama untuk kebutuhan tampilan berita acara.
$rubrikNilai = $this->penilaianSidangParamModel
    ->getRubrikPdsi2023();
    $arrBeritaAcara[] = [
        'title' => 'Hasil Sidang Skripsi',

        'mahasiswa' => $mahasiswa,
        'prodi' => $prodi,
        'lastSkripsi' => $lastSkripsi,
        'sidangSkripsi' => $sidangSkripsi,
        

        'pembimbingIlmu1' => $pembimbingIlmu1Data,

        'pembimbingIlmu2' => (
            !empty($pembimbingIlmu2Data['id_dosen'])
                ? $pembimbingIlmu2Data
                : null
        ),

        'pembimbingAgama' => $pembimbingAgamaData,

        'penguji' => $penguji,

        'nilaiPembimbing1' => $nilaiPembimbing1,
        'nilaiPembimbing2' => $nilaiPembimbing2,
        'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
        'nilaiPenguji' => $nilaiPenguji,
        'rubrikNilai' => $rubrikNilai,

        // Data rubrik dan penilaian dinamis.
        'rubrikDinamis' => $rubrikDinamis,

        // Nilai akhir.
        'avgNilai' => $rataRataNilai,
    ];

    $data = [
        'title' => 'Hasil Sidang Skripsi',
        'arrBeritaAcara' => $arrBeritaAcara,
    ];

    return view(
        'tenagaKependidikan/berita_acara_new',
        $data
    );
}

    public function cetakBeritaAcaraBulk()
    {

        //autentikasi




        $semester = $this->semesterModel->where(['status' => 'AKTIF'])->first();
        $kodeSemester = $semester['kode'];

        $tahunAkademik = explode("-", $kodeSemester)[0];
        $semester = explode("-", $kodeSemester)[1];

        $listSkripsi = $this->skripsiModel->getWhere(['status' => 'LULUS', 'kode_semester' => $kodeSemester])->getResultArray();

        if ($tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA && $semester <= BATAS_SEMESTER_LAMA) {
            return $this->printBeritaAcaraBulkOld($listSkripsi);
        } else {
            return $this->printBeritaAcaraBulkNew($listSkripsi);
        }
    }

    private function printBeritaAcaraBulkOld($listSkripsi)
    {
        $arrBeritaAcara = [];

        foreach ($listSkripsi as $skripsi) {
            $mahasiswa = $this->mahasiswaModel->find($skripsi['npm']);
            $listSidangSkripsi = $this->sidangSkripsiModel->getWhere(["id_skripsi" => $skripsi['id']])->getResultArray();

            if ($listSidangSkripsi == null || count($listSidangSkripsi) == 0) {
                continue;
            }

            $sidangSkripsi = $listSidangSkripsi[0];
            $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);



            $idSidangSkripsi = $sidangSkripsi['id'];



            $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);

            $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($skripsi['id']);

            $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);

            $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);



            $nilaiPembimbing1 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu1[0]['id_dosen']])->getResultArray();

            $nilaiPembimbing2 = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingIlmu2[0]['id_dosen']])->getResultArray();

            $nilaiPembimbingAgama = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $pembimbingAgama[0]['id_dosen']])->getResultArray();

            $nilaiPenguji = $this->penilaianSidangModel->getWhere(['id_sidang_skripsi' => $idSidangSkripsi, 'id_dosen' => $sidangSkripsi['dosen_penguji']])->getResultArray();



            array_push($arrBeritaAcara, [
                'mahasiswa' => $mahasiswa,

                'prodi' => $prodi,

                'lastSkripsi' => $skripsi,

                'sidangSkripsi' => $sidangSkripsi,

                'pembimbingIlmu1' => $pembimbingIlmu1,

                'pembimbingIlmu2' => $pembimbingIlmu2,

                'pembimbingAgama' => $pembimbingAgama,

                'penguji' => $penguji,

                'nilaiPembimbing1' => $nilaiPembimbing1,

                'nilaiPembimbing2' => $nilaiPembimbing2,

                'nilaiPembimbingAgama' => $nilaiPembimbingAgama,

                'nilaiPenguji' => $nilaiPenguji
            ]);
        }

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("tenagaKependidikan/berita_acara", $data);
    }

    private function printBeritaAcaraBulkNew($listSkripsi)
    {
        $arrBeritaAcara = [];

        foreach ($listSkripsi as $skripsi) {
            $mahasiswa = $this->mahasiswaModel->find($skripsi['npm']);
            $listSidangSkripsi = $this->sidangSkripsiModel->getWhere(["id_skripsi" => $skripsi['id']])->getResultArray();

            if ($listSidangSkripsi == null || count($listSidangSkripsi) == 0) {
                continue;
            }

            $sidangSkripsi = $listSidangSkripsi[0];
            $idSidangSkripsi = $sidangSkripsi['id'];

            $prodi = $this->prodiModel->find($mahasiswa['id_prodi']);

            if ($skripsi['jenis'] == JENIS_SKRIPSI_PROYEK_MANDIRI || $skripsi['jenis'] == JENIS_SKRIPSI_PROYEK_TIM) {
                $pembimbingIlmu = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);
                $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);
                $penguji = $this->dosenModel->find($sidangSkripsi['dosen_penguji']);
                $klien = $this->klienModel->find($sidangSkripsi['klien']);

                $rubrikPenguji = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PENGUJI");
                $rubrikKlien = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("KLIEN");
                $rubrikPembimbingIlmu = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING ILMU");
                $rubrikPembimbingAgama = $this->penilaianSidangParamModel->getRubrikByPemangkuKepentingan("PEMBIMBING AGAMA");

                $nilaiPenguji = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $penguji['id'], "PENGUJI");
                $nilaiKlien = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $klien['id'], "KLIEN");
                $nilaiPembimbingIlmu = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingIlmu[0]['id_dosen'], "PEMBIMBING ILMU");
                $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPreviousNilaiSidang($idSidangSkripsi, $pembimbingAgama[0]['id_dosen'], "PEMBIMBING AGAMA");

                $nilaiAkhir = $this->penilaianSidangNewModel->getTotalProyekByIdSidang($skripsi['id'], $idSidangSkripsi, $skripsi['jenis']);

                array_push($arrBeritaAcara, [
                    'mahasiswa' => $mahasiswa,
                    'prodi' => $prodi,
                    'lastSkripsi' => $skripsi,
                    'sidangSkripsi' => $sidangSkripsi,
                    'pembimbingIlmu' => $pembimbingIlmu,
                    'pembimbingAgama' => $pembimbingAgama,
                    'klien' => $klien,
                    'penguji' => $penguji,
                    'nilaiPembimbingIlmu' => $nilaiPembimbingIlmu,
                    'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
                    'nilaiPenguji' => $nilaiPenguji,
                    'nilaiKlien' => $nilaiKlien,
                    'rubrikPenguji' => $rubrikPenguji,
                    'rubrikKlien' => $rubrikKlien,
                    'rubrikPembimbingIlmu' => $rubrikPembimbingIlmu,
                    'rubrikPembimbingAgama' => $rubrikPembimbingAgama,
                    'nilaiAkhir' => $nilaiAkhir,
                ]);
            } else if ($skripsi['jenis'] == JENIS_SKRIPSI_REGULER) {
                $pembimbingIlmu1 = $this->pembimbingModel->getPembimbingIlmu1ByIdSkripsi($skripsi['id']);
                $pembimbingIlmu2 = $this->pembimbingModel->getPembimbingIlmu2ByIdSkripsi($skripsi['id']);
                $pembimbingAgama = $this->pembimbingModel->getPembimbingAgamaByIdSkripsi($skripsi['id']);
                $penguji = $sidangSkripsi['dosen_penguji'] == null ? null : $this->dosenModel->find($sidangSkripsi['dosen_penguji']);

                $nilaiPenguji = $this->penilaianSidangNewModel->getPenilaianSidang($sidangSkripsi['dosen_penguji'], 'Dosen Penguji', $sidangSkripsi['id']);
                $nilaiPembimbing1 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu1[0]['id_dosen'], 'Pembimbing Ilmu 1', $sidangSkripsi["id"]);
                $nilaiPembimbing2 = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingIlmu2[0]['id_dosen'], 'Pembimbing Ilmu 2', $sidangSkripsi["id"]);
                $nilaiPembimbingAgama = $this->penilaianSidangNewModel->getPenilaianSidang($pembimbingAgama[0]['id_dosen'], 'Pembimbing Agama', $sidangSkripsi["id"]);

                $rubrikNilai = $this->penilaianSidangParamModel->getRubrikPdsi2023();

                $rataRataNilai = $this->penilaianSidangNewModel->getAverageByIdSidang(
                    $skripsi['id'],
                    $sidangSkripsi['id'],
                    $sidangSkripsi['dosen_penguji'],
                    $pembimbingIlmu1[0]['id_dosen'],
                    $pembimbingIlmu2[0]['id_dosen'],
                    $pembimbingAgama[0]['id_dosen']
                );

                array_push($arrBeritaAcara, [
                    'title' => 'Hasil Sidang Skripsi',
                    'mahasiswa' => $mahasiswa,
                    'prodi' => $prodi,
                    'lastSkripsi' => $skripsi,
                    'sidangSkripsi' => $sidangSkripsi,
                    'pembimbingIlmu1' => $pembimbingIlmu1[0],
                    'pembimbingIlmu2' => $pembimbingIlmu2[0]['id_dosen'] == null ? null : $pembimbingIlmu2[0],
                    'pembimbingAgama' => $pembimbingAgama[0],
                    'penguji' => $penguji,
                    'nilaiPembimbing1' => $nilaiPembimbing1,
                    'nilaiPembimbing2' => $nilaiPembimbing2,
                    'nilaiPembimbingAgama' => $nilaiPembimbingAgama,
                    'nilaiPenguji' => $nilaiPenguji,
                    'rubrikNilai' => $rubrikNilai,
                    'avgNilai' => $rataRataNilai,
                ]);
            }
        }

        $data = [
            'title' => 'Hasil Sidang Skripsi',
            'arrBeritaAcara' => $arrBeritaAcara,
        ];

        return view("tenagaKependidikan/berita_acara_new", $data);
    }

    public function dosen()
    {
        //autentikasi

        $listDosen = $this->dosenModel->getAllDosenInfo();
        $listDosenEksternal = $this->dosenModel->getAllDosenEksternalInfo();
        $listProdi = $this->prodiModel->findAll();

        $data = [
            "title" => "Kelola Dosen FTI",
            "listDosen" => $listDosen,
            "listDosenEksternal" => $listDosenEksternal,
            "listProdi" => $listProdi,
        ];

        return view("tenagaKependidikan/dosen", $data);
    }

    public function updateDosen()
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dosenId = $this->request->getPost("idDosen");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);
        $prodiId = $this->request->getPost("prodi", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->dosenModel->isInitialAlreadyUsed($dosenId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Dosen Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("TenagaKependidikan/dosen"));
        }

        $dataDosen = $this->dosenModel->getDosenInfo($dosenId);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "email" => $email,
        ]);

        $this->dosenModel->update($dosenId, [
            "nama" => $nama,
            "email" => $email,
            "inisial" => $inisial,
            "id_prodi" => $prodiId,
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Dosen Berhasil", "text" => "Data dosen berhasil diubah!"]);
        return redirect()->to(base_url("TenagaKependidikan/dosen"));
    }

    public function updateDosenEksternal()
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dosenId = $this->request->getPost("idDosen");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);
        $instansi = $this->request->getPost("instansi", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->dosenModel->isInitialAlreadyUsed($dosenId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Dosen Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("TenagaKependidikan/dosen"));
        }

        $dataDosen = $this->dosenModel->getDosenInfo($dosenId);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "email" => $email,
        ]);

        $this->dosenModel->update($dosenId, [
            "nama" => $nama,
            "email" => $email,
            "inisial" => $inisial,
            "instansi" => $instansi,
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Dosen Berhasil", "text" => "Data dosen berhasil diubah!"]);
        return redirect()->to(base_url("TenagaKependidikan/dosen"));
    }

    public function inactivatedDosenEksternal($idDosen)
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dataDosen = $this->dosenModel->getDosenInfo($idDosen);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "status" => "INACTIVE",
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Nonaktifkan Akun Dosen Berhasil", "text" => "Akun dosen berhasil dinonaktifkan!"]);
        return redirect()->to(base_url("TenagaKependidikan/dosen"));
    }

    public function reactivatedDosenEksternal($idDosen)
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dataDosen = $this->dosenModel->getDosenInfo($idDosen);
        if ($dataDosen == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataDosen['id_akun'], [
            "status" => "ACTIVE",
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Aktifkan Akun Dosen Berhasil", "text" => "Akun dosen berhasil diaktifkan!"]);
        return redirect()->to(base_url("TenagaKependidikan/dosen"));
    }


    public function klien()
    {


        $listKlien = $this->klienModel->getAllKlienInfo();

        $data = [
            "title" => "Kelola Klien",
            "listKlien" => $listKlien,
        ];

        return view("tenagaKependidikan/klien", $data);
    }

    public function updateKlien()
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $klienId = $this->request->getPost("idKlien");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);
        $inisial = $this->request->getPost("inisial", FILTER_SANITIZE_SPECIAL_CHARS);
        $instansi = $this->request->getPost("instansi", FILTER_SANITIZE_SPECIAL_CHARS);

        if ($this->klienModel->isInitialAlreadyUsed($klienId, $inisial)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Klien Gagal", "text" => "Inisial telah digunakan!"]);
            return redirect()->to(base_url("TenagaKependidikan/klien"));
        }

        $dataKlien = $this->klienModel->getKlienInfo($klienId);
        if ($dataKlien == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataKlien['id_akun'], [
            "email" => $email,
        ]);

        $this->klienModel->update($klienId, [
            "nama" => $nama,
            "email" => $email,
            "inisial" => $inisial,
            "instansi" => $instansi,
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah data Klien Berhasil", "text" => "Data klien berhasil diubah!"]);
        return redirect()->to(base_url("TenagaKependidikan/klien"));
    }

    public function inactivatedKlien($idKlien)
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dataKlien = $this->klienModel->getKlienInfo($idKlien);
        if ($dataKlien == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataKlien['id_akun'], [
            "status" => "INACTIVE",
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Nonaktifkan Akun Klien Berhasil", "text" => "Akun klien berhasil dinonaktifkan!"]);
        return redirect()->to(base_url("TenagaKependidikan/klien"));
    }

    public function reactivatedKlien($idKlien)
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $dataKlien = $this->klienModel->getKlienInfo($idKlien);
        if ($dataKlien == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $this->akunModel->update($dataKlien['id_akun'], [
            "status" => "ACTIVE",
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Aktifkan Akun Klien Berhasil", "text" => "Akun klien berhasil diaktifkan!"]);
        return redirect()->to(base_url("TenagaKependidikan/klien"));
    }

    public function profile()
    {


        $dataAkun = $this->tendikModel->getTendikInfo(session()->get("user_session")['id']);
        if ($dataAkun == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'title' => 'Ubah Data Diri',
            'dataDiri' => $dataAkun,
        ];

        return view("tenagaKependidikan/profile", $data);
    }


    public function saveProfile()
    {

        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $idTendik = $this->request->getPost("id");
        $nama = $this->request->getPost("nama", FILTER_SANITIZE_SPECIAL_CHARS);
        $email = $this->request->getPost("email", FILTER_SANITIZE_SPECIAL_CHARS);

        $dataTendik = $this->tendikModel->getTendikInfo($idTendik);
        if ($dataTendik == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($this->akunModel->isEmailAlreadyUsed($dataTendik['id_akun'], $email)) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Ubah Data Diri Gagal", "text" => "Email telah digunakan!"]);
            return redirect()->to(base_url("TenagaKependidikan/profile"));
        }

        $this->akunModel->update($dataTendik['id_akun'], [
            "email" => $email,
        ]);

        $this->tendikModel->update($idTendik, [
            "nama" => $nama,
            "email" => $email,
        ]);


        session()->set("user_session", [
            'id' => $dataTendik['id'],
            'nama' => $nama,
            'email' => $email,
            'prodi' => "-",
            'roles' => ['tendik'],
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Ubah Data Diri Berhasil", "text" => "Data diri berhasil diubah!"]);
        return redirect()->to(base_url("TenagaKependidikan/profile"));
    }



    public function seminarProposal()
    {



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $seminarProposal = [];
        if ($currentSemester != null)
            $seminarProposal = $this->semproModel->getSemproByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $data = [

            "title" => "Seminar Proposal Mahasiswa FTI",
            "seminarProposal" => $seminarProposal,
            "dosen" => $dosen,
            "semesterList" => $allSemester,
            "currentSemester" => $currentSemester,
        ];

        return view("tenagaKependidikan/seminar_proposal", $data);
    }

    // --- FUNCTION BARU UNTUK CETAK BERITA ACARA SEMPRO ---
    public function cetakBeritaAcaraSempro()
    {


        // 2. Pastikan akses via POST (dari Form Modal)
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        // 3. Ambil Data dari Input Modal
        $idSeminar = $this->request->getPost('id_seminar');
        $nomorBA   = $this->request->getPost('nomor_berita_acara');

        // 4. Update Nomor Berita Acara ke Database
        // Menggunakan semproModel yang sudah didefinisikan di __construct
        $this->semproModel->update($idSeminar, [
            'nomor_berita_acara' => $nomorBA
        ]);

        // 5. Ambil Data Lengkap Seminar (Join Mahasiswa, Dosen, dll)
        // Fungsi getDetailSeminar sudah kita buat di SeminarProposalModel sebelumnya
        $dataSeminar = $this->semproModel->getDetailSeminar($idSeminar);

        if ($dataSeminar == null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // 6. Siapkan data untuk dikirim ke View Cetak
        $data = [
            'title'       => 'Berita Acara Seminar Proposal',
            'seminar'     => $dataSeminar,
            'nomor_surat' => $nomorBA,
            // Helper tanggal indo jika diperlukan
            'tanggal_indo' => date('d-m-Y', strtotime($dataSeminar['tanggal']))
        ];

        // 7. Tampilkan View Cetak (PDF Preview)
        // Kita akan membuat view baru bernama 'berita_acara_sempro'
        return view("tenagaKependidikan/berita_acara_sempro", $data);
    }


    public function sidangSkripsi()
    {



        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $sidangSkripsi = [];
        if ($currentSemester != null)
            $sidangSkripsi = $this->sidangSkripsiModel->getSidangSkripsiByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $data = [

            "title" => "Sidang Skripsi FTI",

            "sidangSkripsi" => $sidangSkripsi,

            "dosen" => $dosen,

            "semesterList" => $allSemester,

            "currentSemester" => $currentSemester,

        ];



        return view("tenagaKependidikan/sidang_skripsi", $data);
    }

    public function updateAndCetakBASidang()
    {
        // Pastikan hanya menerima POST
        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->back();
        }

        // Ambil data dari form
        $idSkripsi = trim((string) $this->request->getPost('id_skripsi'));
        $nomorBA = trim((string) $this->request->getPost('nomor_berita_acara'));

        // Validasi ID skripsi
        if ($idSkripsi === '') {
            log_message(
                'error',
                'Cetak BA gagal: id_skripsi tidak diterima dari form.'
            );

            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'ID Skripsi Tidak Ditemukan',
                'text'  => 'ID skripsi tidak diterima. Silakan ulangi proses cetak.'
            ]);

            return redirect()->to(
                base_url('TenagaKependidikan/penilaianSidang')
            );
        }

        // Validasi nomor berita acara
        if ($nomorBA === '') {
            session()->setFlashdata('message', [
                'icon'  => 'error',
                'title' => 'Nomor Berita Acara Kosong',
                'text'  => 'Nomor berita acara wajib diisi.'
            ]);

            return redirect()->to(
                base_url('TenagaKependidikan/penilaianSidang')
            );
        }

        // Pastikan skripsi tersedia
        $dataSkripsi = $this->skripsiModel->find($idSkripsi);

        if (!$dataSkripsi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Data skripsi tidak ditemukan.'
            );
        }

        // Pastikan data sidang tersedia
        $sidangSkripsi = $this->sidangSkripsiModel
            ->where('id_skripsi', $idSkripsi)
            ->orderBy('id', 'DESC')
            ->first();

        if (!$sidangSkripsi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Data sidang skripsi tidak ditemukan.'
            );
        }

        // Simpan nomor berita acara pada data sidang
        $berhasil = $this->sidangSkripsiModel
            ->update($sidangSkripsi['id'], [
                'nomor_berita_acara' => $nomorBA
            ]);

        if (!$berhasil) {
            log_message(
                'error',
                'Gagal menyimpan nomor BA untuk skripsi ID: ' . $idSkripsi
            );

            throw new \RuntimeException(
                'Nomor berita acara gagal disimpan.'
            );
        }

        // Ambil data mahasiswa untuk menentukan jenis tugas akhir
        $mahasiswa = $this->mahasiswaModel->find($dataSkripsi['npm']);

        $prodi = $mahasiswa
            ? $this->prodiModel->find($mahasiswa['id_prodi'])
            : null;

        // Publikasi TI menggunakan endpoint khusus
        if (
            $mahasiswa
            && $prodi
            && strtoupper(trim($prodi['inisial'] ?? '')) === 'TI'
            && (int) ($mahasiswa['id_jenis_tugas_akhir'] ?? 0) === 3
        ) {
            return $this->apiDataBeritaAcaraPublikasiTI($idSkripsi);
        }

        // Skripsi dan Proyek Akhir tetap menggunakan alur sebelumnya
        return $this->cetakBeritaAcara($idSkripsi);
    }
    public function seminarPrasidang()
    {

        //a

        $kodeSemester = $this->request->getGet("semester");

        $currentSemester = $this->semesterModel->getActiveSemester();
        if ($kodeSemester != null)
            $currentSemester = $this->semesterModel->find($kodeSemester);

        $seminarPrasidang = [];
        if ($currentSemester != null)
            $seminarPrasidang = $this->seminarPrasidangModel->getPrasidangByKodeSemester($currentSemester['kode']);

        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->get()->getResultArray();

        $dosen = $this->dosenModel->findAll();

        $data = [

            "title" => "Seminar Prasidang Mahasiswa FTI",

            "seminarPrasidang" => $seminarPrasidang,

            "dosen" => $dosen,

            "semesterList" => $allSemester,

            "currentSemester" => $currentSemester,

        ];



        return view("tenagaKependidikan/seminar_prasidang", $data);
    }


    public function cetakSuratTugas()
    {
        $npm        = $this->request->getPost('npm_mhs');
        $no_surat   = $this->request->getPost('no_surat');
        $tgl_input  = $this->request->getPost('tanggal_surat');

        $db = \Config\Database::connect();
        $builder = $db->table('skripsi');

        $builder->select('
            mahasiswa.nama as nama_mhs,
            mahasiswa.npm,
            program_studi.inisial as inisial_prodi,
            skripsi.judul as judul,
            d1.nama as pembimbing_ilmu1,
            d2.nama as pembimbing_ilmu2,
            da.nama as pembimbing_agama
        ');

        $builder->join('mahasiswa', 'mahasiswa.npm = skripsi.npm');
        $builder->join('program_studi', 'program_studi.id = mahasiswa.id_prodi', 'left');

        $builder->join('pembimbing as pb1', "pb1.id_skripsi = skripsi.id AND pb1.role = 'Pembimbing Ilmu 1'", 'left');
        $builder->join('dosen as d1', 'd1.id = pb1.id_dosen', 'left');

        $builder->join('pembimbing as pb2', "pb2.id_skripsi = skripsi.id AND pb2.role = 'Pembimbing Ilmu 2'", 'left');
        $builder->join('dosen as d2', 'd2.id = pb2.id_dosen', 'left');

        $builder->join('pembimbing as pba', "pba.id_skripsi = skripsi.id AND pba.role = 'Pembimbing Agama'", 'left');
        $builder->join('dosen as da', 'da.id = pba.id_dosen', 'left');

        $builder->where('mahasiswa.npm', $npm);
        $builder->orderBy('skripsi.id', 'DESC');

        $hasil = $builder->get()->getRowArray();

        if (!$hasil) {
            return redirect()->back()->with('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Data tidak ditemukan.']);
        }

        // --- LOGIKA DINAMIS KAPRODI & JABATAN ---
        // Default (TI)
        $namaKaprodi = 'Elan Suherlan, M.Si.';
        $jabatanKaprodi = 'Kepala Program Studi Teknik Informatika';

        // Cek jika prodi adalah PdSI
        if (isset($hasil['inisial_prodi']) && $hasil['inisial_prodi'] == 'PdSI') {
            $namaKaprodi = 'Danang Dwijo Kangko, S.Hum., M.P.';
            $jabatanKaprodi = 'Kepala Program Studi Perpustakaan dan Sains Informasi';
        }
        // ----------------------------------------

        if (empty($hasil['pembimbing_ilmu2'])) $hasil['pembimbing_ilmu2'] = '-';
        if (empty($hasil['pembimbing_agama'])) $hasil['pembimbing_agama'] = '-';

        $bulanIndo = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];
        $pecahTgl = explode('-', $tgl_input);
        $tanggal_fix = $pecahTgl[2] . ' ' . $bulanIndo[$pecahTgl[1]] . ' ' . $pecahTgl[0];

        $pathLogo = FCPATH . 'assets/img/fti.jpg';
        $logoBase64 = '';
        if (file_exists($pathLogo)) {
            $type = pathinfo($pathLogo, PATHINFO_EXTENSION);
            $dataImg = file_get_contents($pathLogo);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
        }

        $dataPDF = [
            'no_surat'      => $no_surat,
            'tanggal_surat' => $tanggal_fix,
            'kaprodi'       => $namaKaprodi,
            'jabatan_kaprodi' => $jabatanKaprodi, // Kirim Jabatan ke View
            'logo_src'      => $logoBase64,
            'data'          => $hasil
        ];

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $html = view('tenagakependidikan/surat_tugas_pdf', $dataPDF);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream("Surat_Tugas_" . $npm . ".pdf", ["Attachment" => 0]);
    }


    public function cetakUndanganSidang()
    {
        $id_jadwal  = $this->request->getPost('id_jadwal');
        $no_surat   = $this->request->getPost('no_surat');
        $tgl_input  = $this->request->getPost('tanggal_surat');
        $namaKaprodi = trim($this->request->getPost('nama_kaprodi'));

        if ($namaKaprodi === '') {
            return redirect()->back()->with('message', [
                'icon'  => 'error',
                'title' => 'Gagal',
                'text'  => 'Nama Kaprodi wajib diisi.'
            ]);
        }

        $db = \Config\Database::connect();

        $builder = $db->table('sidang_skripsi');

        $builder->select('
            mahasiswa.nama as nama_mhs,
            mahasiswa.npm,
            program_studi.nama as nama_prodi,
            program_studi.inisial as inisial_prodi,
            skripsi.id as id_skripsi,
            skripsi.judul as judul,
            sidang_skripsi.tanggal as tanggal_sidang,
            sidang_skripsi.ruangan as ruang,
            p1.nama as ketua_penguji,
            p2.nama as anggota_penguji,
            klien.nama as nama_klien  // Kita ambil nama klien saja
        ');

        $builder->join('skripsi', 'skripsi.id = sidang_skripsi.id_skripsi');
        $builder->join('mahasiswa', 'mahasiswa.npm = skripsi.npm');
        $builder->join('program_studi', 'program_studi.id = mahasiswa.id_prodi', 'left');
        $builder->join('dosen as p1', 'p1.id = sidang_skripsi.ketua_sidang', 'left');
        $builder->join('dosen as p2', 'p2.id = sidang_skripsi.dosen_penguji', 'left');
        $builder->join('klien', 'klien.id = sidang_skripsi.klien', 'left'); // Join Klien

        $builder->where('sidang_skripsi.id', $id_jadwal);

        $hasil = $builder->get()->getRowArray();

        if (!$hasil) {
            return redirect()->back()->with('message', ['icon' => 'error', 'title' => 'Gagal', 'text' => 'Data sidang tidak ditemukan.']);
        }

        // --- AMBIL PEMBIMBING ---
        $pembimbingModel = $db->table('pembimbing');

        $pb1 = $pembimbingModel->select('dosen.nama')
            ->join('dosen', 'dosen.id = pembimbing.id_dosen')
            ->where('pembimbing.id_skripsi', $hasil['id_skripsi'])
            ->where('pembimbing.role', 'Pembimbing Ilmu 1')
            ->get()->getRowArray();

        $pb2 = $pembimbingModel->select('dosen.nama')
            ->join('dosen', 'dosen.id = pembimbing.id_dosen')
            ->where('pembimbing.id_skripsi', $hasil['id_skripsi'])
            ->where('pembimbing.role', 'Pembimbing Ilmu 2')
            ->get()->getRowArray();

        $pba = $pembimbingModel->select('dosen.nama')
            ->join('dosen', 'dosen.id = pembimbing.id_dosen')
            ->where('pembimbing.id_skripsi', $hasil['id_skripsi'])
            ->where('pembimbing.role', 'Pembimbing Agama')
            ->get()->getRowArray();

        $hasil['pembimbing1'] = $pb1 ? $pb1['nama'] : '-';
        $hasil['pembimbing2'] = $pb2 ? $pb2['nama'] : '-';
        $hasil['pembimbing_agama'] = $pba ? $pba['nama'] : '-';

        // --- KAPRODI ---
        // --- JABATAN KAPRODI ---
        $jabatanKaprodi = 'Kepala Program Studi Teknik Informatika';

        if (isset($hasil['inisial_prodi']) && $hasil['inisial_prodi'] == 'PdSI') {
            $jabatanKaprodi = 'Kepala Program Studi Perpustakaan dan Sains Informasi';
        }

        // --- FORMAT TANGGAL ---
        $bulanIndo = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];

        $pecahTglSurat = explode('-', $tgl_input);
        $tgl_surat_indo = $pecahTglSurat[2] . ' ' . $bulanIndo[$pecahTglSurat[1]] . ' ' . $pecahTglSurat[0];

        $timestamp = strtotime($hasil['tanggal_sidang']);
        $tgl_sidang_indo = date('d', $timestamp) . '-' . date('m', $timestamp) . '-' . date('Y', $timestamp); // Format 22-07-2025 sesuai contoh
        $jam_mulai = date('H:i', $timestamp);

        $daftarHari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
        $hari_sidang = $daftarHari[date('l', $timestamp)];

        // --- LOGO ---
        $pathLogo = FCPATH . 'assets/img/fti.jpg';
        $logoBase64 = '';
        if (file_exists($pathLogo)) {
            $type = pathinfo($pathLogo, PATHINFO_EXTENSION);
            $dataImg = file_get_contents($pathLogo);
            $logoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($dataImg);
        }

        $dataPDF = [
            'no_surat'      => $no_surat,
            'tanggal_surat' => $tgl_surat_indo,
            'kaprodi'       => $namaKaprodi,
            'jabatan_kaprodi' => $jabatanKaprodi,
            'logo_src'      => $logoBase64,
            'data'          => $hasil,
            'hari_sidang'   => $hari_sidang,
            'tgl_sidang'    => $tgl_sidang_indo,
            'jam_mulai'     => $jam_mulai
        ];

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);
        $html = view('tenagakependidikan/surat_undangan_sidang_pdf', $dataPDF);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $dompdf->stream("Undangan_Sidang_" . $hasil['npm'] . ".pdf", ["Attachment" => 0]);
    }


    public function generateSuratTugasPenguji()
    {
        // Pastikan hanya Tendik yang dapat membuat surat
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        if (strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->back();
        }

        $idJadwal = $this->request->getPost('id_jadwal');
        $noSurat = trim((string) $this->request->getPost('no_surat'));
        $tglInput = $this->request->getPost('tanggal_surat');
        $namaKaprodi = trim((string) $this->request->getPost('nama_kaprodi'));

        // Validasi input
        if (
            empty($idJadwal) ||
            $noSurat === '' ||
            empty($tglInput) ||
            $namaKaprodi === ''
        ) {
            return redirect()->back()->with('message', [
                'icon'  => 'error',
                'title' => 'Data belum lengkap',
                'text'  => 'Nomor surat, tanggal surat, dan nama Kaprodi wajib diisi.'
            ]);
        }

        $db = \Config\Database::connect();

        $db = \Config\Database::connect();

        // Ambil data sidang, mahasiswa, jenis TA, prodi, dan klien
        $hasil = $db->table('sidang_skripsi ss')
            ->select("
            ss.id,
            ss.id_skripsi,
            ss.tanggal AS tanggal_sidang,
            ss.ruangan AS ruang,
            ss.klien,
            m.nama AS nama_mhs,
            m.npm,
            m.id_jenis_tugas_akhir,
            jta.nama_jenis_tugas_akhir,
            ps.nama AS nama_prodi,
            ps.inisial AS inisial_prodi,
            s.judul,
            kl.nama AS nama_klien,
            ketua.nama AS nama_ketua,
            penguji.nama AS nama_penguji
        ")
            ->join('skripsi s', 's.id = ss.id_skripsi')
            ->join('mahasiswa m', 'm.npm = s.npm')
            ->join(
                'jenis_tugas_akhir jta',
                'jta.id_jenis_tugas_akhir = m.id_jenis_tugas_akhir',
                'left'
            )
            ->join('program_studi ps', 'ps.id = m.id_prodi', 'left')
            ->join('klien kl', 'kl.id = ss.klien', 'left')
            ->join('dosen ketua', 'ketua.id = ss.ketua_sidang', 'left')
            ->join('dosen penguji', 'penguji.id = ss.dosen_penguji', 'left')
            ->where('ss.id', $idJadwal)
            ->get()
            ->getRowArray();

        if (!$hasil) {
            return redirect()->back()->with('message', [
                'icon'  => 'error',
                'title' => 'Data sidang tidak ditemukan',
                'text'  => 'Silakan periksa kembali jadwal sidang.'
            ]);
        }

        // Siapkan daftar dosen penguji secara dinamis
        $daftarPenguji = [];

        if (!empty($hasil['nama_ketua'])) {
            $daftarPenguji[] = [
                'nama' => $hasil['nama_ketua'],
                'jabatan' => 'Ketua Sidang'
            ];
        }

        if (!empty($hasil['nama_penguji'])) {
            $daftarPenguji[] = [
                'nama' => $hasil['nama_penguji'],
                'jabatan' => 'Dosen Penguji'
            ];
        }

        if (empty($daftarPenguji)) {
            return redirect()->back()->with('message', [
                'icon'  => 'error',
                'title' => 'Data penguji kosong',
                'text'  => 'Ketua sidang dan dosen penguji belum tersedia.'
            ]);
        }

        // Format tanggal Indonesia
        $bulanIndo = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];

        $timestampSurat = strtotime($tglInput);

        $tanggalSurat = date('d', $timestampSurat)
            . ' ' . $bulanIndo[date('m', $timestampSurat)]
            . ' ' . date('Y', $timestampSurat);

        $timestampSidang = strtotime($hasil['tanggal_sidang']);

        $daftarHari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu'
        ];

        $hariSidang = $daftarHari[date('l', $timestampSidang)];

        $tanggalSidang = date('d-m-Y', $timestampSidang);
        $jamSidang = date('H:i', $timestampSidang);

        // Tentukan jabatan Kaprodi berdasarkan program studi
        $jabatanKaprodi = 'Kepala Program Studi Teknik Informatika';
        if (($hasil['inisial_prodi'] ?? '') === 'PdSI') {
            $jabatanKaprodi =
                'Kepala Program Studi Perpustakaan dan Sains Informasi';
        }

        // Logo fakultas
        $pathLogo = FCPATH . 'assets/img/fti.jpg';
        $logoBase64 = '';

        if (file_exists($pathLogo)) {
            $type = pathinfo($pathLogo, PATHINFO_EXTENSION);
            $logoBase64 = 'data:image/' . $type . ';base64,'
                . base64_encode(file_get_contents($pathLogo));
        }

        // Data untuk template PDF
        $dataPDF = [
            'no_surat' => $noSurat,
            'tanggal_surat' => $tanggalSurat,
            'kaprodi' => $namaKaprodi,
            'jabatan_kaprodi' => $jabatanKaprodi,
            'logo_src' => $logoBase64,
            'hari_sidang' => $hariSidang,
            'tgl_sidang' => $tanggalSidang,
            'jam_mulai' => $jamSidang,
            'daftar_penguji' => $daftarPenguji,
            'data' => $hasil
        ];

        // Generate PDF
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new \Dompdf\Dompdf($options);

        $html = view(
            'tenagakependidikan/surat_tugas_penguji_pdf',
            $dataPDF
        );

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Buat nama file PDF otomatis
        $namaFile = preg_replace(
            '/[^A-Za-z0-9_-]/',
            '_',
            trim($hasil['nama_mhs'])
        );

        $namaFile = preg_replace('/_+/', '_', $namaFile);

        $filename = $namaFile
            . '_' . $hasil['npm']
            . '_Surat_Tugas_Penguji.pdf';

        // Kirim PDF dengan nama file otomatis
        return $dompdf->stream($filename, [
            'Attachment' => false
        ]);
    }



    // ---------------------------------------------------------
    // 1. FITUR HAPUS JADWAL SIDANG
    // ---------------------------------------------------------
    public function deleteJadwalSidang($id)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('sidang_skripsi');

        $builder->where('id', $id);
        $builder->delete();

        return redirect()->back()->with('message', [
            'icon' => 'success',
            'title' => 'Berhasil',
            'text' => 'Jadwal sidang berhasil dihapus.'
        ]);
    }

    // ---------------------------------------------------------
    // 2. FITUR AMBIL DATA UNTUK MODAL EDIT (AJAX)
    // ---------------------------------------------------------
    public function getJsonJadwalSidang($id)
    {
        $db = \Config\Database::connect();
        $builder = $db->table('sidang_skripsi');
        $data = $builder->where('id', $id)->get()->getRowArray();

        // Pecah Datetime (YYYY-MM-DD HH:MM:SS) menjadi Tanggal & Jam terpisah
        // Supaya mudah masuk ke input type="date" dan type="time"
        if ($data) {
            $timestamp = strtotime($data['tanggal']);
            $data['tanggal_saja'] = date('Y-m-d', $timestamp);
            $data['jam_saja']     = date('H:i', $timestamp);
        }

        return $this->response->setJSON($data);
    }

    // ---------------------------------------------------------
    // 3. FITUR SIMPAN PERUBAHAN (UPDATE)
    // ---------------------------------------------------------
    public function updateJadwalSidang()
    {
        $id = $this->request->getPost('id_jadwal');

        // Ambil inputan
        $tanggal = $this->request->getPost('tanggal'); // YYYY-MM-DD
        $jam     = $this->request->getPost('jam');     // HH:MM
        $ruangan = $this->request->getPost('ruangan');

        // Gabungkan Tanggal & Jam jadi format DATETIME (YYYY-MM-DD HH:MM:SS)
        $datetime_lengkap = $tanggal . ' ' . $jam . ':00';

        $dataUpdate = [
            'tanggal' => $datetime_lengkap,
            'ruangan' => $ruangan
            // Kalau mau bisa edit penguji juga, tambahkan di sini
            // 'ketua_sidang' => ..., 
            // 'dosen_penguji' => ...
        ];

        $db = \Config\Database::connect();
        $builder = $db->table('sidang_skripsi');
        $builder->where('id', $id);
        $builder->update($dataUpdate);

        return redirect()->back()->with('message', [
            'icon' => 'success',
            'title' => 'Berhasil',
            'text' => 'Jadwal sidang berhasil diperbarui.'
        ]);
    }



    // --- [FIX] FITUR PERSETUJUAN AKUN TAMU (YANG HILANG) ---
    public function persetujuanAkunTamu()
    {


        // 2. Ambil semua data pengajuan akun tamu
        // Menggunakan model yang sudah ada di constructor
        $dataPersetujuan = $this->persetujuanTamuModel->findAll();

        $data = [
            'title' => 'Persetujuan Akun Tamu',
            // [FIX] Ganti nama key array jadi 'listAkunTamu' (sesuai error di View)
            'listAkunTamu' => $dataPersetujuan
        ];

        // 3. Tampilkan View
        // Pastikan file view ini ada: app/Views/tenagaKependidikan/persetujuan_akun_tamu.php
        return view('tenagaKependidikan/persetujuan_akun_tamu', $data);
    }



    public function setujuiAkunTamu($idAkunTamu, $tipeAkun)
    {
        //autentikasi


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $infoAkunTamu = $this->persetujuanTamuModel->find($idAkunTamu);

        if ($infoAkunTamu == null) {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Gagal!", "text" => "Akun gagal disetujui karena terjadi kesalahan!"]);
            return redirect()->to(base_url("TenagaKependidikan/persetujuanAkunTamu"));
        }

        switch ($tipeAkun) {
            case 'dospem':
                // 1. Masukkan ke tabel AKUN (Login)
                $idAkunDisetujui = $this->akunModel->insert([
                    "username" => $infoAkunTamu['username'],
                    "email" => $infoAkunTamu['email'],
                    "password" => $infoAkunTamu['password'],
                    "status" => "ACTIVE"
                ], true);

                // 2. Set ROLE
                $infoRole = $this->roleModel->where("nama", "dospem eksternal")->first();
                $this->aksesModel->insert([
                    "id_akun" => $idAkunDisetujui,
                    "id_role" => $infoRole['id'],
                ]);

                // 3. Masukkan ke tabel DOSEN (Profile)
                $this->dosenModel->insert([
                    "nama" => $infoAkunTamu['nama'],
                    "email" => $infoAkunTamu['email'],
                    "inisial" => $infoAkunTamu['inisial'],
                    "instansi" => $infoAkunTamu['instansi'],
                ]);

                // ============================================================
                // [BARU] 4. Masukkan ke tabel PEMBIMBING EKSTERNAL (Kelola Dokumen)
                // ============================================================

                // Panggil model baru
                $pembimbingEksternalModel = new \App\Models\PembimbingEksternalModel();

                // Cek kolom kontak/hp di tabel persetujuan_tamu kamu namanya apa?
                // Di sini saya asumsikan namanya 'no_hp'. Kalau beda, ganti ya.
                $kontak = isset($infoAkunTamu['no_hp']) ? $infoAkunTamu['no_hp'] : '-';

                $pembimbingEksternalModel->insert([
                    "nama_lengkap" => $infoAkunTamu['nama'],
                    "instansi"     => $infoAkunTamu['instansi'],
                    "email"        => $infoAkunTamu['email'],
                    "kontak"       => $kontak,
                    "file_ktp"     => null,
                    "file_cv"      => null,
                    "file_npwp"    => null
                ]);
                // ============================================================


                // 5. Hapus dari tabel Persetujuan Tamu
                $this->persetujuanTamuModel->delete(['id', $idAkunTamu]);

                session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil!", "text" => "Akun berhasil disetujui sebagai Dosen Pembimbing!"]);
                break;

            case 'klien':
                $idAkunDisetujui = $this->akunModel->insert([
                    "username" => $infoAkunTamu['username'],
                    "email" => $infoAkunTamu['email'],
                    "password" => $infoAkunTamu['password'],
                    "status" => "ACTIVE"
                ], true);

                $infoRole = $this->roleModel->where("nama", "klien")->first();
                $this->aksesModel->insert([
                    "id_akun" => $idAkunDisetujui,
                    "id_role" => $infoRole['id'],
                ]);

                $this->klienModel->insert([
                    "nama" => $infoAkunTamu['nama'],
                    "email" => $infoAkunTamu['email'],
                    "inisial" => $infoAkunTamu['inisial'],
                    "instansi" => $infoAkunTamu['instansi'],
                ]);

                $this->persetujuanTamuModel->delete(['id', $idAkunTamu]);

                session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil!", "text" => "Akun berhasil disetujui sebagai Klien!"]);
                break;

            default:
                session()->setFlashdata("message", ["icon" => "error", "title" => "Gagal!", "text" => "Akun gagal disetujui karena terjadi kesalahan!"]);
                break;
        }


        return redirect()->to(base_url("TenagaKependidikan/persetujuanAkunTamu"));
    }

    public function tolakAkunTamu($idAkunTamu)
    {


        //buat mencegah access langsung dari link
        if ($this->request->getMethod() != 'post') {
            return redirect()->back();
        }

        $this->persetujuanTamuModel->delete(['id', $idAkunTamu]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil!", "text" => "Akun berhasil ditolak"]);
        return redirect()->to(base_url("TenagaKependidikan/persetujuanAkunTamu"));
    }


    private function authenticate($roles)
    {
        $userSession = session("user_session");

        if ($userSession == null) {
            return false;
        }

        $userRoles = isset($userSession['roles']) ? array_map('strtolower', $userSession['roles']) : [];

        // Allow Admin to access TenagaKependidikan features as well
        if (in_array('admin', $userRoles)) {
            return true;
        }

        // Normalize roles passed in and check
        foreach ($roles as $r) {
            if (in_array(strtolower($r), $userRoles)) {
                return true;
            }
        }

        return false;
    }


    // --- USER STORY 13: Pengajuan Penulisan Skripsi ---


    // --- FUNGSI AJAX FETCH NOTIFIKASI ---
    public function fetchNotif()
    {
        if (ob_get_length()) ob_clean();
        $db = \Config\Database::connect();
        $notifList = [];
        $unreadCount = 0;

        // 1. Notif Skripsi (US 13) - Update Status ke "Dalam Pengerjaan"
        $q13 = $db->table('skripsi')->select('mahasiswa.nama, skripsi.is_read_admin')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('skripsi.status', 'Dalam Pengerjaan')->get()->getResultArray();
        foreach ($q13 as $row) {
            if ($row['is_read_admin'] == 0) $unreadCount++;
            $notifList[] = [
                'pesan' => 'Penulisan Skripsi: ' . $row['nama'],
                'is_read_admin' => $row['is_read_admin'],
                'link'  => base_url('TenagaKependidikan/pengajuanSkripsi')
            ];
        }

        // 2. Notif Prasidang (US 14) - Status "TERTUNDA"
        $q14 = $db->table('pengajuan_prasidang')->select('mahasiswa.nama, pengajuan_prasidang.is_read_admin')
            ->join('skripsi', 'skripsi.id = pengajuan_prasidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('pengajuan_prasidang.status', 'TERTUNDA')->get()->getResultArray();
        foreach ($q14 as $row) {
            if ($row['is_read_admin'] == 0) $unreadCount++;
            $notifList[] = [
                'pesan' => 'Prasidang: ' . $row['nama'],
                'is_read_admin' => $row['is_read_admin'],
                'link'  => base_url('TenagaKependidikan/pengajuanPrasidang')
            ];
        }

        // 3. Notif Sidang (US 15) - Status "TERTUNDA"
        $q15 = $db->table('pengajuan_sidang')->select('mahasiswa.nama, pengajuan_sidang.is_read_admin')
            ->join('skripsi', 'skripsi.id = pengajuan_sidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('pengajuan_sidang.status', 'TERTUNDA')->get()->getResultArray();
        foreach ($q15 as $row) {
            if ($row['is_read_admin'] == 0) $unreadCount++;
            $notifList[] = [
                'pesan' => 'Sidang: ' . $row['nama'],
                'is_read_admin' => $row['is_read_admin'],
                'link'  => base_url('TenagaKependidikan/pengajuanSidangSkripsi')
            ];
        }

        return $this->response->setJSON(['unread' => $unreadCount, 'list' => $notifList]);
    }

    // --- FUNGSI MARK AS READ ---
    public function markAsRead()
    {
        $db = \Config\Database::connect();
        $db->table('skripsi')->update(['is_read_admin' => 1]);
        $db->table('pengajuan_prasidang')->update(['is_read_admin' => 1]);
        $db->table('pengajuan_sidang')->update(['is_read_admin' => 1]);

        return $this->response->setJSON(['status' => 'success']);
    }

    // --- FUNGSI HALAMAN HISTORY ---
    public function semua_notifikasi()
    {
        $db = \Config\Database::connect();

        $skripsi = $db->table('skripsi')->select('mahasiswa.nama, skripsi.status, skripsi.is_read_admin')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->whereIn('skripsi.status', ['Dalam Peninjauan', 'Dilihat'])->get()->getResultArray();

        $prasidang = $db->table('pengajuan_prasidang')->select('mahasiswa.nama, pengajuan_prasidang.status, pengajuan_prasidang.is_read_admin')
            ->join('skripsi', 'skripsi.id = pengajuan_prasidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->whereIn('pengajuan_prasidang.status', ['TERTUNDA', 'DILIHAT'])->get()->getResultArray();

        $sidang = $db->table('pengajuan_sidang')->select('mahasiswa.nama, pengajuan_sidang.status, pengajuan_sidang.is_read_admin')
            ->join('skripsi', 'skripsi.id = pengajuan_sidang.id_skripsi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->whereIn('pengajuan_sidang.status', ['TERTUNDA', 'DILIHAT'])->get()->getResultArray();

        return view('tenagaKependidikan/semua_notifikasi', [
            'title'     => 'History Notifikasi',
            'skripsi'   => $skripsi,
            'prasidang' => $prasidang,
            'sidang'    => $sidang
        ]);
    }



    // --- FITUR VERIFIKASI HARD COVER ---

    public function verifikasiHardcover()
    {


        // 1. Logika Semester (Mirip Sidang Skripsi)
        $kodeSemester = $this->request->getGet("semester");
        $currentSemester = $this->semesterModel->getActiveSemester();

        // Jika ada input semester dari dropdown, gunakan itu
        if ($kodeSemester != null) {
            $currentSemester = $this->semesterModel->find($kodeSemester);
        }

        // 2. Ambil Data Berdasarkan Semester
        $pengajuan = [];
        if ($currentSemester != null) {
            $pengajuan = $this->pengajuanHardcoverModel->getAllPengajuanByKodeSemester($currentSemester['kode']);
        }

        // 3. Ambil List Semua Semester (Untuk Dropdown)
        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->findAll();

        $data = [
            'title' => "Verifikasi Hard Cover Skripsi",
            'pengajuan' => $pengajuan,
            'semesterList' => $allSemester,    // Kirim list semester
            'currentSemester' => $currentSemester // Kirim semester terpilih
        ];

        return view("tenagaKependidikan/verifikasi_hardcover", $data);
    }

    public function detailVerifikasiHardcover($id)
    {


        $detail = $this->pengajuanHardcoverModel->getDetailPengajuan($id);

        if (!$detail) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = [
            'title' => 'Detail Verifikasi Hard Cover',
            'detail' => $detail
        ];

        return view("tenagaKependidikan/detail_verifikasi_hardcover", $data);
    }



    // ==========================================
    // KELOLA PERSYARATAN BERKAS FISIK
    // ==========================================

    public function kelolaPersyaratanBerkasFisik()
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        $daftarPersyaratan = $this->persyaratanBerkasFisikModel
            ->orderBy('id', 'ASC')
            ->findAll();

        return view('tenagaKependidikan/kelola_persyaratan_berkas_fisik', [
            'title' => 'Kelola Persyaratan Berkas Fisik',
            'daftarPersyaratan' => $daftarPersyaratan
        ]);
    }

    public function tambahPersyaratanBerkasFisik()
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->back();
        }

        $namaBerkas = trim((string) $this->request->getPost('nama_berkas'));

        if ($namaBerkas === '' || mb_strlen($namaBerkas) > 150) {
            return redirect()->back()->withInput()->with(
                'error',
                'Nama persyaratan wajib diisi dan maksimal 150 karakter.'
            );
        }

        $sudahAda = $this->persyaratanBerkasFisikModel
            ->where('nama_berkas', $namaBerkas)
            ->first();

        if ($sudahAda) {
            return redirect()->back()->withInput()->with(
                'error',
                'Nama persyaratan tersebut sudah tersedia.'
            );
        }

        $this->persyaratanBerkasFisikModel->insert([
            'nama_berkas' => $namaBerkas,
            'aktif' => 1
        ]);

        return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
            ->with('success', 'Persyaratan berhasil ditambahkan.');
    }

    public function ubahPersyaratanBerkasFisik($id)
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->back();
        }

        $persyaratan = $this->persyaratanBerkasFisikModel->find($id);

        if (!$persyaratan) {
            return redirect()->back()->with('error', 'Persyaratan tidak ditemukan.');
        }

        $namaBerkas = trim((string) $this->request->getPost('nama_berkas'));

        if ($namaBerkas === '' || mb_strlen($namaBerkas) > 150) {
            return redirect()->back()->withInput()->with(
                'error',
                'Nama persyaratan wajib diisi dan maksimal 150 karakter.'
            );
        }

        $duplikat = $this->persyaratanBerkasFisikModel
            ->where('nama_berkas', $namaBerkas)
            ->where('id !=', $id)
            ->first();

        if ($duplikat) {
            return redirect()->back()->withInput()->with(
                'error',
                'Nama persyaratan tersebut sudah digunakan.'
            );
        }

        $this->persyaratanBerkasFisikModel->update($id, [
            'nama_berkas' => $namaBerkas
        ]);

        return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
            ->with('success', 'Persyaratan berhasil diperbarui.');
    }

    public function nonaktifkanPersyaratanBerkasFisik($id)
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->back();
        }

        $persyaratan = $this->persyaratanBerkasFisikModel->find($id);

        if (!$persyaratan) {
            return redirect()->back()->with('error', 'Persyaratan tidak ditemukan.');
        }

        $this->persyaratanBerkasFisikModel->update($id, [
            'aktif' => 0
        ]);

        return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
            ->with('success', 'Persyaratan berhasil dinonaktifkan.');
    }

    public function aktifkanPersyaratanBerkasFisik($id)
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return redirect()->back();
        }

        $persyaratan = $this->persyaratanBerkasFisikModel->find($id);

        if (!$persyaratan) {
            return redirect()->back()->with(
                'error',
                'Persyaratan tidak ditemukan.'
            );
        }

        $this->persyaratanBerkasFisikModel->update($id, [
            'aktif' => 1
        ]);

        return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
            ->with('success', 'Persyaratan berhasil diaktifkan kembali.');
    }


    public function verifikasiBerkasFisik()
    {
        if (!$this->authenticate(['tendik'])) {
            return redirect()->to(base_url('fakultas/dashboard'));
        }

        $db = \Config\Database::connect();

        $daftarVerifikasi = $db->table('mahasiswa m')
            ->select("
        m.npm,
        m.nama,
        m.id_jenis_tugas_akhir,
        jta.nama_jenis_tugas_akhir AS jenis_tugas_akhir,
        m.tanggal_pengajuan_skripsi,
        COALESCE(v.status_verifikasi, 'BELUM_DIPERIKSA') AS status_verifikasi
    ")
            ->join(
                'jenis_tugas_akhir jta',
                'jta.id_jenis_tugas_akhir = m.id_jenis_tugas_akhir',
                'left'
            )
            ->join('verifikasi_berkas_fisik v', 'v.npm = m.npm', 'left')
            ->where('m.tanggal_pengajuan_skripsi IS NOT NULL', null, false)
            ->orderBy('m.tanggal_pengajuan_skripsi', 'DESC')
            ->get()
            ->getResultArray();

        $daftarPersyaratan = $this->persyaratanBerkasFisikModel
            ->orderBy('id', 'ASC')
            ->findAll();

        $data = [
            'title' => 'Verifikasi Berkas Fisik',
            'daftarVerifikasi' => $daftarVerifikasi,
            'daftarPersyaratan' => $daftarPersyaratan
        ];

        return view('tenagaKependidikan/verifikasi_berkas_fisik', $data);
    }


    public function detailVerifikasiBerkasFisik($npm)
    {
        // Pastikan hanya Tendik yang dapat mengakses halaman ini
        if (!$this->authenticate(["tendik"])) {
            return redirect()->to(base_url("fakultas/dashboard"));
        }

        $db = \Config\Database::connect();

        // Ambil data mahasiswa dari database
        $mahasiswa = $db->table('mahasiswa m')
            ->select('m.npm, m.nama, m.angkatan, ps.nama AS prodi')
            ->join('program_studi ps', 'ps.id = m.id_prodi')
            ->where('m.npm', $npm)
            ->get()
            ->getRowArray();

        if (!$mahasiswa) {
            return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
                ->with('error', 'Data mahasiswa tidak ditemukan.');
        }

        $verifikasi = $this->verifikasiBerkasFisikModel
            ->where('npm', $npm)
            ->first();

        // Jika belum pernah diperiksa, tandai sebagai sedang diperiksa
        if (!$verifikasi) {
            $idTendik = session()->get('user_session')['id'] ?? null;

            if (!$idTendik) {
                return redirect()->to(base_url('TenagaKependidikan/verifikasiBerkasFisik'))
                    ->with('error', 'Identitas Tendik tidak ditemukan.');
            }

            $this->verifikasiBerkasFisikModel->insert([
                'npm' => $npm,
                'id_akun_tendik' => $idTendik,
                'status_verifikasi' => 'PROSES'
            ]);

            $verifikasi = $this->verifikasiBerkasFisikModel
                ->where('npm', $npm)
                ->first();
        }

        $detailVerifikasi = [];

        if ($verifikasi) {
            $detailVerifikasi = $this->detailVerifikasiFisikModel
                ->where('id_verifikasi', $verifikasi['id'])
                ->findAll();
        }

        $persyaratanAktif = $this->persyaratanBerkasFisikModel
            ->where('aktif', 1)
            ->orderBy('id', 'ASC')
            ->findAll();

        $data = [
            'title' => 'Pemeriksaan Berkas Fisik Sidang',
            'mahasiswa' => $mahasiswa,
            'verifikasi' => $verifikasi,
            'detailVerifikasi' => $detailVerifikasi,
            'persyaratanAktif' => $persyaratanAktif
        ];

        return view('tenagaKependidikan/detail_verifikasi_berkas_fisik', $data);
    }



    public function apiSimpanVerifikasiBerkasFisik($npm)
    {
        if (!$this->authenticate(['tendik'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses sebagai Tendik.'
            ]);
        }

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->response->setStatusCode(405)->setJSON([
                'status' => 'error',
                'message' => 'Metode request tidak diizinkan.'
            ]);
        }

        $mahasiswa = $this->mahasiswaModel->find($npm);

        if (!$mahasiswa) {
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => 'Mahasiswa tidak ditemukan.'
            ]);
        }

        $data = $this->request->getJSON(true) ?? [];
        $checklist = $data['berkas'] ?? [];


        $persyaratanAktif = $this->persyaratanBerkasFisikModel
            ->where('aktif', 1)
            ->orderBy('id', 'ASC')
            ->findAll();

        $daftarBerkas = array_column($persyaratanAktif, 'nama_berkas');

        if (empty($daftarBerkas)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Belum ada persyaratan berkas yang aktif.'
            ]);
        }

        if (!is_array($checklist) || count($checklist) !== count($daftarBerkas)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Data checklist berkas tidak lengkap.'
            ]);
        }

        foreach ($daftarBerkas as $nama) {
            if (
                !array_key_exists($nama, $checklist) ||
                !in_array($checklist[$nama], [0, 1, '0', '1'], true)
            ) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => 'Data checklist tidak valid.'
                ]);
            }
        }


        if (!is_array($checklist) || count($checklist) !== count($daftarBerkas)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Data checklist berkas tidak lengkap.'
            ]);
        }

        foreach ($daftarBerkas as $nama) {
            if (
                !array_key_exists($nama, $checklist) ||
                !in_array($checklist[$nama], [0, 1, '0', '1'], true)
            ) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'message' => 'Data checklist tidak valid.'
                ]);
            }
        }

        $userSession = session()->get('user_session');
        $idAkunTendik = $userSession['id'] ?? null;

        if (!$idAkunTendik) {
            return $this->response->setStatusCode(401)->setJSON([
                'status' => 'error',
                'message' => 'Identitas akun Tendik tidak ditemukan.'
            ]);
        }

        $jumlahLengkap = 0;
        foreach ($daftarBerkas as $nama) {
            $jumlahLengkap += (int) $checklist[$nama];
        }

        $status = $jumlahLengkap === count($daftarBerkas)
            ? 'LENGKAP'
            : 'TIDAK_LENGKAP';

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $verifikasi = $this->verifikasiBerkasFisikModel
                ->where('npm', $npm)
                ->first();

            $dataVerifikasi = [
                'npm' => $npm,
                'id_akun_tendik' => $idAkunTendik,
                'status_verifikasi' => $status,
                'tanggal_verifikasi' => date('Y-m-d H:i:s')
            ];

            if ($verifikasi) {
                $idVerifikasi = $verifikasi['id'];

                $this->verifikasiBerkasFisikModel->update(
                    $idVerifikasi,
                    $dataVerifikasi
                );

                $this->detailVerifikasiFisikModel
                    ->where('id_verifikasi', $idVerifikasi)
                    ->delete();
            } else {
                $this->verifikasiBerkasFisikModel->insert($dataVerifikasi);
                $idVerifikasi = $this->verifikasiBerkasFisikModel->getInsertID();
            }

            $detail = [];

            foreach ($daftarBerkas as $nama) {
                $detail[] = [
                    'id_verifikasi' => $idVerifikasi,
                    'nama_berkas' => $nama,
                    'is_lengkap' => (int) $checklist[$nama]
                ];
            }

            $this->detailVerifikasiFisikModel->insertBatch($detail);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan verifikasi.');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Verifikasi berkas fisik berhasil disimpan.',
                'status_verifikasi' => $status
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();

            log_message('error', 'Gagal menyimpan verifikasi berkas fisik: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan verifikasi.'
            ]);
        }
    }



    public function setujuiHardcover($id)
    {

        if ($this->request->getMethod() != 'post') return redirect()->back();

        // Update status jadi DISETUJUI dan simpan ID Verifikator (Tendik yang login)
        $this->pengajuanHardcoverModel->update($id, [
            'status' => 'DISETUJUI',
            'verifikator' => session()->get('user_session')['id'],
            'komentar_penolakan' => null // Reset komentar jika ada
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Pengajuan Hard Cover Disetujui"]);
        return redirect()->to(base_url("TenagaKependidikan/verifikasiHardcover"));
    }

    public function tolakHardcover($id)
    {

        if ($this->request->getMethod() != 'post') return redirect()->back();

        $alasan = $this->request->getPost('komentar_penolakan');

        // Update status jadi DITOLAK beserta alasannya
        $this->pengajuanHardcoverModel->update($id, [
            'status' => 'DITOLAK',
            'verifikator' => session()->get('user_session')['id'],
            'komentar_penolakan' => $alasan
        ]);

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Pengajuan Hard Cover Ditolak"]);
        return redirect()->to(base_url("TenagaKependidikan/verifikasiHardcover"));
    }



    // --- FITUR UNGGAH HARD COVER MANUAL (TENDIK) ---

    public function unggahHardcover()
    {


        // 1. Logika Filter Semester
        $kodeSemester = $this->request->getGet("semester");
        $currentSemester = $this->semesterModel->getActiveSemester();

        // Jika user memilih semester dari dropdown
        if ($kodeSemester != null) {
            $currentSemester = $this->semesterModel->find($kodeSemester);
        }

        // 2. Ambil Data Pengajuan Berdasarkan Semester Terpilih
        $pengajuan = [];
        if ($currentSemester != null) {
            $pengajuan = $this->pengajuanHardcoverModel->getAllPengajuanByKodeSemester($currentSemester['kode']);
        }

        // 3. Ambil List Semua Semester (Untuk isi Dropdown)
        $allSemester = $this->semesterModel->orderBy("status", "ASC")->orderBy("kode", "DESC")->findAll();

        // 4. Ambil Data Mahasiswa (Untuk Modal Upload)
        // [UPDATE] Sekarang difilter berdasarkan semester yang dipilih ($currentSemester)
        $listMahasiswaBuilder = $this->skripsiModel
            ->select('skripsi.id as id_skripsi, skripsi.judul, skripsi.npm, mahasiswa.nama, mahasiswa.id_prodi')
            ->join('mahasiswa', 'mahasiswa.npm = skripsi.npm')
            ->where('skripsi.status', 'Lulus');

        // Jika ada semester yang dipilih, filter juga mahasiswanya
        if ($currentSemester != null) {
            $listMahasiswaBuilder->where('skripsi.kode_semester', $currentSemester['kode']);
        }

        $listMahasiswa = $listMahasiswaBuilder->orderBy('mahasiswa.nama', 'ASC')->findAll();

        $data = [
            'title' => "Unggah Hard Cover Mahasiswa",
            'pengajuan' => $pengajuan,
            'listMahasiswa' => $listMahasiswa,
            'semesterList' => $allSemester,
            'currentSemester' => $currentSemester
        ];

        return view("tenagaKependidikan/unggah_hardcover", $data);
    }



    public function simpanHardcoverManual()
    {
        if ($this->request->getMethod() != 'post') return redirect()->back();

        // 1. Ambil Inputan
        $idSkripsi = $this->request->getPost('id_skripsi');

        // 2. LOGIC BARU: Status Otomatis DISETUJUI & Tanpa Komentar
        $statusInput = 'DISETUJUI';
        $komentar = null;

        // 3. Validasi File
        $file = $this->request->getFile('file_hardcover');
        $namaFile = "";

        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Generate nama file unik
            $namaFile = 'Hardcover_Manual_' . $idSkripsi . '_' . date('YmdHis') . '.pdf';
            // Pindahkan ke folderHardcover
            $file->move('folderHardcover', $namaFile);
        } else {
            session()->setFlashdata("message", ["icon" => "error", "title" => "Gagal", "text" => "File Hard Cover wajib diunggah!"]);
            return redirect()->back()->withInput();
        }

        // 4. Cek apakah data sudah ada sebelumnya?
        $cekAda = $this->pengajuanHardcoverModel->where('id_skripsi', $idSkripsi)->first();

        $dataSimpan = [
            'id_skripsi' => $idSkripsi,
            'file_hardcover' => $namaFile,
            'tanggal_pengajuan' => date('Y-m-d H:i:s'),
            'status' => $statusInput, // Pasti DISETUJUI
            'komentar_penolakan' => $komentar, // Pasti NULL
            'verifikator' => session()->get('user_session')['id']
        ];

        if ($cekAda) {
            $this->pengajuanHardcoverModel->update($cekAda['id'], $dataSimpan);
        } else {
            $this->pengajuanHardcoverModel->insert($dataSimpan);
        }

        session()->setFlashdata("message", ["icon" => "success", "title" => "Berhasil", "text" => "Hard Cover berhasil diunggah dan otomatis disetujui!"]);
        return redirect()->to(base_url("TenagaKependidikan/unggahHardcover"));
    }

    public function testRubrikBeritaAcara()
    {
        try {
            $data = $this->beritaAcaraRubrikModel
                ->getRubrikBeritaAcara(353);

            echo '<pre>';
            print_r($data['rekap']);
            print_r($data['kelompok']);
            echo '</pre>';
        } catch (\Throwable $e) {
            echo $e->getMessage();
        }
    }
}