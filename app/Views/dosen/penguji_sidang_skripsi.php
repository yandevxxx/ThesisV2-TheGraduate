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
                                <?php if ($semesterItem['status'] == 'AKTIF'): ?>
                                    <option value="<?= esc($semesterItem['kode']) ?>" selected>
                                        <?= esc($semesterItem['nama']) ?> (Aktif)
                                    </option>
                                <?php else: ?>
                                    <option value="<?= esc($semesterItem['kode']) ?>">
                                        <?= esc($semesterItem['nama']) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered" id="jadwalPengujiSidang" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama</th>
                        <th>Judul</th>
                        <th>Bidang</th>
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
                            <td class="tanggal" style="min-width: 6vw">
                                <?= date_format(date_create($ss['tanggal']), 'd-m-Y H:i') ?> WIB
                            </td>

                            <?php if (preg_match('#^https?://#i', $ss['ruangan']) === 1): ?>
                                <td class="ruangan">
                                    <a href="<?= esc($ss['ruangan']) ?>" target="_blank" rel="noopener noreferrer">Klik disini!</a>
                                </td>
                            <?php else: ?>
                                <td class="ruangan"><?= esc($ss['ruangan']) ?></td>
                            <?php endif; ?>

                            <td><?= esc($peranDosen) ?></td>
                            <td>
                                <?= $ss['status_nilai'] == null ? 'Belum dinilai' : 'Sudah dinilai' ?>
                            </td>

                            <td>
                                <?php if ($isSemesterLama): ?>
                                    <a class="btn btn-primary"
                                       href="<?= base_url("dosen/penilaianSidangSkripsi/" . $ss['id']) ?>"
                                       data-toggle="tooltip"
                                       title="Penilaian">
                                        <i class="fas fa-clipboard-list"></i>
                                    </a>

                                <?php elseif (($inisialProdi ?? '') === 'pdsi' && ($role ?? '') === 'dosen'): ?>
                                    <button type="button"
                                            class="btn btn-primary"
                                            data-toggle="modal"
                                            data-target="#modalPilihRubrik<?= esc($ss['id']) ?>"
                                            title="Penilaian">
                                        <i class="fas fa-clipboard-list"></i>
                                    </button>

                                    <!-- Modal Pilih Jenis Rubrik Penilaian PDSI -->
                                    <div class="modal fade"
                                         id="modalPilihRubrik<?= esc($ss['id']) ?>"
                                         tabindex="-1"
                                         role="dialog"
                                         aria-labelledby="judulModalRubrik<?= esc($ss['id']) ?>"
                                         aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered"
                                             role="document"
                                             style="max-width: 470px;">
                                            <div class="modal-content"
                                                 style="border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden;">

                                                <div class="modal-header px-3 py-3">
                                                    <div>
                                                        <h5 class="modal-title font-weight-bold mb-1"
                                                            id="judulModalRubrik<?= esc($ss['id']) ?>"
                                                            style="font-size: 17px; color: #202124;">
                                                            Pilih Jenis Rubrik Penilaian
                                                        </h5>
                                                        <small class="text-muted">
                                                            Pilih rubrik yang sesuai dengan jalur tugas akhir mahasiswa sebelum mengisi nilai.
                                                        </small>
                                                    </div>
                                                    <button type="button"
                                                            class="close"
                                                            data-dismiss="modal"
                                                            aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>

                                                <div class="px-3 py-2"
                                                     style="background: #f0faff; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef;">
                                                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                        <div class="mb-1 mb-sm-0">
                                                            <strong style="font-size: 12px; color: #202124;">
                                                                <?= esc($ss['nama_mahasiswa']) ?>
                                                            </strong>
                                                            <span class="badge badge-light ml-1"
                                                                  style="border: 1px solid #dee2e6; font-weight: 500;">
                                                                <?= esc($ss['npm']) ?>
                                                            </span>
                                                        </div>
                                                        <span class="badge badge-info">
                                                            <?= esc($peranDosen) ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="modal-body px-3 py-3">
                                                    <?php
                                                        $pilihanRubrik = [
                                                            [
                                                                'nama' => 'Rubrik Penilaian Skripsi',
                                                                'jenis' => 'skripsi',
                                                                'ikon' => 'fas fa-book-open',
                                                                'background' => '#e5f2ff',
                                                                'warna' => '#2878c7'
                                                            ],
                                                            [
                                                                'nama' => 'Rubrik Penilaian Proyek',
                                                                'jenis' => 'proyek',
                                                                'ikon' => 'fas fa-tools',
                                                                'background' => '#e2f8e9',
                                                                'warna' => '#218653'
                                                            ],
                                                            [
                                                                'nama' => 'Rubrik Penilaian Publikasi Ilmiah',
                                                                'jenis' => 'publikasi-ilmiah',
                                                                'ikon' => 'fas fa-file-alt',
                                                                'background' => '#fff3cd',
                                                                'warna' => '#b7791f'
                                                            ]
                                                        ];
                                                    ?>

                                                    <?php foreach ($pilihanRubrik as $index => $rubrik): ?>
                                                        <a href="<?= base_url('dosen/pilihRubrikPenilaian/' . $ss['id'] . '/' . $rubrik['jenis']) ?>"
                                                           class="pilihan-rubrik d-flex align-items-center justify-content-between mb-2 p-3"
                                                           style="border: 1px solid #dee2e6; border-radius: 11px; color: #212529; text-decoration: none; min-height: 54px;">
                                                            <div class="d-flex align-items-center">
                                                                <div class="d-flex align-items-center justify-content-center mr-3"
                                                                     style="width: 42px; height: 42px; flex-shrink: 0; border-radius: 9px; background: <?= $rubrik['background'] ?>; color: <?= $rubrik['warna'] ?>;">
                                                                    <i class="<?= esc($rubrik['ikon']) ?>"></i>
                                                                </div>
                                                                <strong style="font-size: 13px;">
                                                                    <?= $index + 1 ?>. <?= esc($rubrik['nama']) ?>
                                                                </strong>
                                                            </div>
                                                            <i class="fas fa-arrow-right text-secondary ml-2"></i>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>

                                                <div class="modal-footer d-flex justify-content-between align-items-center px-3 py-2"
                                                     style="background: #fafafa; border-top: 1px solid #e9ecef;">
                                                    <small class="text-muted mr-2">
                                                        Klik salah satu jenis rubrik di atas untuk membuka formulir penilaian.
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                <?php else: ?>
                                    <a class="btn btn-primary"
                                       href="<?= base_url("dosen/penilaianSidangSkripsiN/" . $ss['id']) ?>"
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
    .pilihan-rubrik {
        transition: background-color .15s ease, border-color .15s ease;
    }

    .pilihan-rubrik:hover,
    .pilihan-rubrik:focus {
        background-color: #f8fafc;
        border-color: #aeb8c2 !important;
        color: #212529;
        text-decoration: none;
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
