
<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<?php if (session()->getFlashdata("message")): ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>
        <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>
        <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>
    </div>
<?php endif; ?>

<h1 class="h3 mb-2 text-gray-800">
    <?= esc($title) ?>
</h1>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <?= esc($title) ?>
    </div>

    <div class="card-body">
        <div class="row">
            <div class="col-lg-5"></div>
            <div class="col-lg-7 d-flex justify-content-end align-items-center">
                <form class="form-inline"
                      action="<?= base_url("dosen/pengujiSidangSkripsi") ?>"
                      method="get"
                      id="semesterForm">
                    <div class="form-group">
                        <select class="form-control" id="semesterOption" name="semester">
                            <?php foreach ($semesterList as $semesterItem): ?>
                                <option value="<?= esc($semesterItem['kode']) ?>"
                                    <?= $semesterItem['status'] == 'AKTIF' ? 'selected' : '' ?>>
                                    <?= esc($semesterItem['nama']) ?>
                                    <?= $semesterItem['status'] == 'AKTIF' ? '(Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered" id="jadwalPengujiSidang"
                   width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama</th>
                        <th>Judul</th>
                        <th>Bidang</th>
                        <th>Jenis Tugas Akhir</th>
                        <th>Tanggal Sidang</th>
                        <th>Ruangan</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $counter = 1; ?>

                    <?php foreach ($sidangSkripsi as $ss): ?>
                        <?php
                            $tahunAkademik = (int) explode("-", $ss['kode_semester'])[0];
                            $semesterKode = (int) explode("-", $ss['kode_semester'])[1];

                            $isSemesterLama = (
                                $tahunAkademik <= BATAS_TAHUN_AKADEMIK_LAMA &&
                                $semesterKode <= BATAS_SEMESTER_LAMA
                            );

                            $peranDosen = '-';

                            if (isset($dataAkun['id']) && (int) $dataAkun['id'] === (int) $ss['id_pembimbing_1']) {
                                $peranDosen = 'Pembimbing Ilmu 1';
                            } elseif (isset($dataAkun['id']) && (int) $dataAkun['id'] === (int) $ss['id_pembimbing_2']) {
                                $peranDosen = 'Pembimbing Ilmu 2';
                            } elseif (isset($dataAkun['id']) && (int) $dataAkun['id'] === (int) $ss['id_pembimbing_agama']) {
                                $peranDosen = 'Pembimbing Agama';
                            } elseif (isset($dataAkun['id']) && (int) $dataAkun['id'] === (int) $ss['dosen_penguji']) {
                                $peranDosen = 'Penguji Murni';
                            } elseif (isset($dataAkun['id']) && (int) $dataAkun['id'] === (int) ($ss['id_klien'] ?? 0)) {
                                $peranDosen = 'Klien';
                            }
                        ?>

                        <tr>
                            <td><?= $counter; ?></td>
                            <td class="npm"><?= esc($ss['npm']) ?></td>
                            <td><?= esc($ss['nama_mahasiswa']) ?></td>
                            <td><?= esc($ss['judul']) ?></td>

                            <td data-toggle="tooltip"
                                data-placement="top"
                                title="<?= esc($ss['nama_bidang']) ?>">
                                <?= esc($ss['inisial_bidang']) ?>
                            </td>

                            <td>
                                <span class="badge badge-info">
                                    <?= esc($ss['jenis_tugas_akhir'] ?? '-') ?>
                                </span>
                            </td>

                            <td class="tanggal" style="min-width: 6vw">
                                <?= date_format(date_create($ss['tanggal']), 'd-m-Y H:i') ?> WIB
                            </td>

                            <?php if (preg_match('#^https?://#i', $ss['ruangan']) === 1): ?>
                                <td class="ruangan">
                                    <a href="<?= esc($ss['ruangan']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">
                                        Klik disini!
                                    </a>
                                </td>
                            <?php else: ?>
                                <td class="ruangan"><?= esc($ss['ruangan']) ?></td>
                            <?php endif; ?>

                            <td><?= esc($peranDosen) ?></td>

                            <td>
                                <?php
                                    // status_nilai bernilai NULL jika belum ada nilai,
                                    // dan bernilai 0/non-NULL jika penilaian sudah tersimpan.
                                    $sudahDinilai = array_key_exists('status_nilai', $ss)
                                        && $ss['status_nilai'] !== null;
                                ?>
                                <?php if ($sudahDinilai): ?>
                                    <span class="badge badge-success">Sudah dinilai</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum dinilai</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                
<?php
    $prodiPenilai = strtolower(trim((string) ($inisialProdi ?? '')));
    $rolePenilai = strtolower(trim((string) ($role ?? '')));

    // Menentukan rubrik berdasarkan jenis tugas akhir mahasiswa.
    $normalisasiJenis = static function ($nama) {
        $nama = strtolower(trim((string) $nama));
        if (strpos($nama, 'skripsi') !== false) return 'skripsi';
        if (strpos($nama, 'proyek') !== false) return 'proyek';
        if (strpos($nama, 'publikasi') !== false) return 'publikasi';
        return '';
    };

    $kategoriJenisMahasiswa = $normalisasiJenis($ss['jenis_tugas_akhir'] ?? '');
    $idJenisRubrikMahasiswa = 0;
    $jenisRubrikMahasiswaCocok = false;
    $daftarRubrikUntukMahasiswa = $daftarRubrikAktif ?? [];

    // Utamakan nama jenis tugas akhir yang sama persis.
    foreach ($daftarRubrikUntukMahasiswa as $rubrikAktif) {
        $namaJenisRubrik = trim((string) ($rubrikAktif['nama_jenis_tugas_akhir'] ?? ''));
        $namaJenisMahasiswa = trim((string) ($ss['jenis_tugas_akhir'] ?? ''));

        if ($namaJenisRubrik !== '' && $namaJenisMahasiswa !== ''
            && strcasecmp($namaJenisRubrik, $namaJenisMahasiswa) === 0) {
            $idJenisRubrikMahasiswa = (int) ($rubrikAktif['id_jenis_tugas_akhir'] ?? 0);
            $jenisRubrikMahasiswaCocok = $idJenisRubrikMahasiswa > 0;
            break;
        }
    }

    // Jika nama berbeda, cocokkan kategori Skripsi/Proyek/Publikasi.
    if (!$jenisRubrikMahasiswaCocok && $kategoriJenisMahasiswa !== '') {
        foreach ($daftarRubrikUntukMahasiswa as $rubrikAktif) {
            if ($normalisasiJenis($rubrikAktif['nama_jenis_tugas_akhir'] ?? '')
                === $kategoriJenisMahasiswa) {
                $idJenisRubrikMahasiswa = (int) ($rubrikAktif['id_jenis_tugas_akhir'] ?? 0);
                $jenisRubrikMahasiswaCocok = $idJenisRubrikMahasiswa > 0;
                break;
            }
        }
    }
?>

<?php if ($isSemesterLama): ?>

    <!-- Penilaian semester lama -->
    <a class="btn btn-primary"
       href="<?= base_url('dosen/penilaianSidangSkripsi/' . $ss['id']) ?>"
       data-toggle="tooltip"
       title="Penilaian">
        <i class="fas fa-clipboard-list"></i>
    </a>

<?php elseif ($prodiPenilai === 'pdsi' && $rolePenilai === 'dosen'): ?>

    <!-- PDSI: langsung membuka rubrik sesuai jenis tugas akhir mahasiswa -->
    <?php if ($jenisRubrikMahasiswaCocok): ?>
        <a class="btn btn-primary"
           href="<?= base_url('dosen/pilihRubrikPenilaian/' . $ss['id'] . '/' . $idJenisRubrikMahasiswa) ?>"
           data-toggle="tooltip"
           title="Penilaian">
            <i class="fas fa-clipboard-list"></i>
        </a>
    <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled
                data-toggle="tooltip"
                title="Rubrik aktif untuk jenis tugas akhir mahasiswa belum ditemukan">
            <i class="fas fa-clipboard-list"></i>
        </button>
    <?php endif; ?>

<?php elseif ($prodiPenilai === 'ti' && $rolePenilai === 'dosen'): ?>

    <!-- TI: langsung membuka rubrik sesuai jenis tugas akhir mahasiswa -->
    <?php if ($jenisRubrikMahasiswaCocok): ?>
        <a class="btn btn-primary"
           href="<?= base_url('dosen/penilaianSidangSkripsiN/' . $ss['id'] . '?rubrik=' . $idJenisRubrikMahasiswa) ?>"
           data-toggle="tooltip"
           title="Penilaian">
            <i class="fas fa-clipboard-list"></i>
        </a>
    <?php else: ?>
        <button type="button" class="btn btn-secondary" disabled
                data-toggle="tooltip"
                title="Rubrik aktif untuk jenis tugas akhir mahasiswa belum ditemukan">
            <i class="fas fa-clipboard-list"></i>
        </button>
    <?php endif; ?>

<?php else: ?>

    <!-- Prodi atau role lainnya: alur penilaian lama -->
    <a class="btn btn-primary"
       href="<?= base_url('dosen/penilaianSidangSkripsiN/' . $ss['id']) ?>"
       data-toggle="tooltip"
       title="Penilaian">
        <i class="fas fa-clipboard-list"></i>
    </a>

<?php endif; ?>

                            </td>
                        </tr>

                        <?php $counter++; ?>
                    <?php endforeach; ?>

                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .modal-rubrik {
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        overflow: hidden;
    }

    .identitas-mahasiswa {
        background: #f0faff;
        border-top: 1px solid #e9ecef;
        border-bottom: 1px solid #e9ecef;
    }

    .modal-rubrik .modal-body {
        width: 100%;
        box-sizing: border-box;
    }

    .pilihan-rubrik {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        min-height: 74px;
        box-sizing: border-box;
        padding: 12px 14px;
        margin: 0 0 10px 0;
        border: 1px solid #dee2e6;
        border-radius: 11px;
        color: #212529;
        text-decoration: none !important;
        transition: background-color .15s ease, border-color .15s ease;
    }

    .pilihan-rubrik:last-child {
        margin-bottom: 0;
    }

    .pilihan-rubrik:hover,
    .pilihan-rubrik:focus {
        background-color: #f8fafc;
        border-color: #aeb8c2;
        color: #212529;
    }

    .ikon-rubrik {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        margin-right: 14px;
        border-radius: 9px;
    }

    .nama-rubrik {
        font-size: 13px;
    }

    .jenis-rubrik {
        font-size: 11px;
    }

    .modal-rubrik .modal-footer {
        background: #fafafa;
        border-top: 1px solid #e9ecef;
    }

    @media (max-width: 575.98px) {
        .modal-dialog {
            margin: .5rem;
        }
    }
</style>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>

<script src="<?= base_url("assets/js/dosen/pengujiSidangSkripsi.js"); ?>" defer></script>

<?= $this->endSection(); ?>
