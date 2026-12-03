<?= $this->extend("layout/template"); ?>



<?= $this->section("content"); ?>

<?php if (session()->getFlashdata("message")) : ?>

    <div id="flashdata" data-open="true">

        <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>

        <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>

        <?php if (isset(session()->getFlashdata("message")["text"])) : ?>
            <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>
        <?php else: ?>
            <p id="html" hidden><?= session()->getFlashdata("message")["html"]; ?></p>
        <?php endif; ?>
    </div>

<?php endif; ?>

    <h1 class="h3 mb-2 text-gray-800"><?= $title ?></h1>



    <div class="row">

        <div class="col-lg-12">

            <?php if ($modeSempro == null): ?>

                <div class="alert alert-danger" role="alert">

                    <small><strong>Atur Mode Seminar Proposal</strong> terlebih dahulu agar bisa menambahkan jadwal proposal.</small>

                </div>

            <?php elseif ($modeSempro['mode'] == ASINKRONUS): ?>

                <div class="alert alert-info" role="alert">

                    <small>Program Studi <strong><?= $prodi['inisial'] ?></strong> melakukan Seminar Proposal secara <strong><?= $modeSempro['mode'] ?></strong>.</small>

                </div>

            <?php else: ?>

                <div class="alert alert-info" role="alert">

                    <small>Program Studi <strong><?= $prodi['inisial'] ?></strong> melakukan Seminar Proposal secara <strong><?= $modeSempro['mode'] ?></strong>.</small>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <div class="card shadow mb-4">

        <div class="card-header py-3">

            <?php if ($modeSempro == null): ?>

                <?= $title ?>

            <?php elseif ($modeSempro['mode'] == SINKRONUS_DARING || $modeSempro['mode'] == SINKRONUS_LURING): ?>

                Kelola Jadwal Seminar Proposal

            <?php elseif ($modeSempro['mode'] == ASINKRONUS): ?>

                Kantong Pengumpulan Video Proposal

            <?php endif; ?>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-lg-5">

                    

                    <?php if ($currentSemester != null && $currentSemester['status'] == 'AKTIF' && $modeSempro != null && ($modeSempro['mode'] == SINKRONUS_DARING || $modeSempro['mode'] == SINKRONUS_LURING)): ?>

                        <button class="btn btn-primary mr-2" data-toggle="modal" data-target="#tambahJadwal">Tambahkan Jadwal</button>

                    <?php elseif ($currentSemester == null || $currentSemester['status'] == 'NON-AKTIF' || $modeSempro == null || $modeSempro['mode'] == ASINKRONUS): ?>

                        <button class="btn btn-primary mr-2" disabled>Tambahkan Jadwal</button>

                    <?php endif; ?>

                    <?php if ($currentSemester != null && $currentSemester['status'] == 'AKTIF') : ?>
                        <button class="btn btn-primary mr-2" data-toggle="modal" data-target="#aturMode">Atur Mode SemPro</button>
                    <?php else : ?>
                        <button class="btn btn-primary mr-2" disabled>Atur Mode SemPro</button>
                    <?php endif; ?>



                </div>

                <div class="col-lg-7 d-flex justify-content-end align-items-center">

                    <form class="form-inline" action="<?= base_url("Kaprodi/seminarProposal") ?>" method="get" id="semesterForm">

                        <div class="form-group">
                            <select class="form-control" id="semesterOption" name="semester">
                                <?php foreach($semesterList as $semester) : ?>
                                    <?php if($semester['status'] == 'AKTIF'): ?>
                                        <option value="<?= $semester['kode'] ?>" selected><?= $semester['nama'] ?> (Aktif)</option>
                                    <?php else: ?>
                                        <option value="<?= $semester['kode'] ?>"><?= $semester['nama'] ?></option>
                                    <?php endif; ?>
                                <?php endforeach;?>
                            </select>
                        </div>

                    </form>

                </div>

            </div>
            <style>
                #jadwalSempro th,
                #jadwalSempro td {
                    vertical-align: middle !important;
                }

                #jadwalSempro thead th:first-child,
                #jadwalSempro tbody td:first-child {
                    text-align: center !important;
                    width: 50px;
                    min-width: 50px;
                }

                #jadwalSempro tbody td {
                    padding: 12px 10px;
                }
            </style>



            
<!-- table sempro -->
<div class="table-responsive">
    <table class="table table-bordered" id="jadwalSempro" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th class="text-center align-middle" style="width: 50px;">No</th>
                <th>NPM</th>
                <th>Nama Mahasiswa</th>
                <th>Judul</th>
                <th>Bidang</th>
                <th>
                    <?= ($modeSempro != null && $modeSempro['mode'] == ASINKRONUS)
                        ? 'Tanggal Pengumpulan'
                        : 'Tanggal Seminar' ?>
                </th>

                <?php if ($modeSempro != null && $modeSempro['mode'] == SINKRONUS_DARING): ?>
                    <th>Link Konferensi</th>
                <?php elseif ($modeSempro != null && $modeSempro['mode'] == SINKRONUS_LURING): ?>
                    <th>Ruangan</th>
                <?php elseif ($modeSempro != null && $modeSempro['mode'] == ASINKRONUS): ?>
                    <th>Link Video</th>
                <?php endif; ?>

                <?php if ($modeSempro != null && $modeSempro['mode'] != ASINKRONUS): ?>
                    <th>Reviewer 1</th>
                    <th>Reviewer 2</th>
                <?php endif; ?>

                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php $counter = 1; ?>

            <?php foreach ($seminarProposal as $sm): ?>
                <tr>
                    <td class="text-center align-middle"><?= $counter++; ?></td>
                    <td class="npm"><?= esc($sm['npm']); ?></td>

                    <td class="nama"><?= esc($sm['nama_mahasiswa']); ?></td>

                    <td><?= esc($sm['judul']); ?></td>

                    <td data-toggle="tooltip"
                        data-placement="top"
                        title="<?= esc($sm['nama_bidang']); ?>">
                        <?= esc($sm['inisial_bidang']); ?>
                    </td>

                    <td class="tanggal" style="min-width: 130px;">
                        <?= date_format(date_create($sm['tanggal']), 'd-m-Y H:i'); ?> WIB
                    </td>
                    <?php if ($modeSempro != null && $modeSempro['mode'] == SINKRONUS_DARING): ?>
                        <td>
                            <?php if ($sm['link_konferensi'] != null): ?>
                                <a href="<?= esc($sm['link_konferensi']); ?>" target="_blank">
                                    Lihat Link
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                    <?php elseif ($modeSempro != null && $modeSempro['mode'] == SINKRONUS_LURING): ?>
                        <td class="ruangan">
                        <?= $sm['ruangan'] != null ? esc($sm['ruangan']) : '-'; ?>
                    </td>
                    <?php elseif ($modeSempro != null && $modeSempro['mode'] == ASINKRONUS): ?>
                        <td>
                            <?php if ($sm['link_video'] != null): ?>
                                <a href="<?= esc($sm['link_video']); ?>" target="_blank">
                                    Lihat Video
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>

                    <?php if ($modeSempro != null && $modeSempro['mode'] != ASINKRONUS): ?>

                        <?php
                        $reviewer1 = '-';
                        $reviewer2 = '-';

                        foreach ($dosen as $d) {
                            if ($d['id'] == $sm['dosen_penguji1']) {
                                $reviewer1 = $d['inisial'];
                            }

                            if ($d['id'] == $sm['dosen_penguji2']) {
                                $reviewer2 = $d['inisial'];
                            }
                        }
                        ?>

                       <td class="dosen_penguji1"
                        data-id="<?= esc($sm['dosen_penguji1']); ?>">
                        <?= esc($reviewer1); ?>
                    </td>

                    <td class="dosen_penguji2"
                        data-id="<?= esc($sm['dosen_penguji2']); ?>">
                        <?= esc($reviewer2); ?>
                    </td>
                    <?php endif; ?>

                    <td>
                        <?php if ($sm['status'] == 'TERTUNDA'): ?>
                            <span class="badge badge-warning">Tertunda</span>
                        <?php else: ?>
                            <span class="badge badge-success">
                                <?= esc($sm['status']); ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td style="min-width: 115px; white-space: nowrap;">

                        <!-- Tombol Detail -->
                        <a href="<?= base_url('Kaprodi/detailSeminarProposal/' . $sm['id']); ?>"
                           class="btn btn-info btn-sm"
                           data-toggle="tooltip"
                           data-placement="top"
                           title="Detail Seminar">
                            <i class="fas fa-eye"></i>
                        </a>

                        <?php if ($modeSempro != null && $modeSempro['mode'] != ASINKRONUS): ?>

                            <?php if ($sm['status'] != 'TERTUNDA'): ?>

                                <button class="btn btn-primary btn-sm"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Ubah"
                                        disabled>
                                    <i class="fas fa-pencil-alt"></i>
                                </button>

                                <button type="button"
                                        class="btn btn-danger btn-sm"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Hapus"
                                        disabled>
                                    <i class="fa fa-trash"></i>
                                </button>

                            <?php else: ?>

                                <!-- Tombol Edit -->
                                <button class="btn btn-primary btn-sm ubah-jadwal"
                                        data-toggle="tooltip"
                                        data-placement="top"
                                        title="Ubah"
                                        data-id="<?= $sm['id']; ?>">
                                    <i class="fas fa-pencil-alt"></i>
                                </button>

                                <!-- Tombol Hapus -->
                                <form action="<?= base_url('Kaprodi/deleteJadwalSempro/' . $sm['id']); ?>"
                                      method="post"
                                      class="d-inline"
                                      id="formHapusJadwal">

                                    <button type="submit"
                                            class="btn btn-danger btn-sm"
                                            data-toggle="tooltip"
                                            data-placement="top"
                                            title="Hapus">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>

                            <?php endif; ?>
                        <?php endif; ?>

                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>




    <!-- modal tambah jadwal proposal -->

    <?php if ($modeSempro != null): ?>

    <div class="modal fade" id="tambahJadwal" tabindex="-1" role="dialog" aria-labelledby="tambahJadwalLabel" aria-hidden="true">

        <div class="modal-dialog" role="document">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="tambahJadwalLabel">Tambahkan Jadwal Seminar Proposal</h5>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                    <span aria-hidden="true">&times;</span>

                    </button>

                </div>

                <nav>

                    <div class="nav nav-tabs" id="nav-tab" role="tablist">

                        <a class="nav-item nav-link active" id="nav-single-tab" data-toggle="tab" href="#nav-single" role="tab" aria-controls="nav-single" aria-selected="true">Single</a>

                        <a class="nav-item nav-link" id="nav-batch-tab" data-toggle="tab" href="#nav-batch" role="tab" aria-controls="nav-batch" aria-selected="false">Batch</a>

                    </div>

                </nav>

                <div class="tab-content" id="nav-tabContent">

                    <div class="tab-pane fade show active" id="nav-single" role="tabpanel" aria-labelledby="nav-single-tab">

                        <form action="<?= base_url("Kaprodi/insertJadwalSempro") ?>" method="post" id="formTambahJadwal">

                            <input type="hidden" name="mode_sempro" id="mode_sempro" value="<?= $modeSempro['mode'] ?>">

                            <div class="modal-body">

                                <div class="row">

                                    <div class="col-lg-12">

                                        <div class="form-group">

                                            <label for="mahasiswa">Mahasiswa</label>

                                            <select class="form-control" id="mahasiswa" name="mahasiswa">

                                                <option value="none" selected disabled> - Pilih Mahasiswa - </option>

                                                <?php foreach($mahasiswa as $m) : ?>

                                                    <option value="<?= $m['npm'] ?>"><?= $m['npm'] ." | " . $m['nama'] ?></option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                    </div>



                                    <div class="col-lg-12">

                                        <div class="form-group judul">

                                            <label for="judul">Judul</label>

                                            <textarea rows="2" class="form-control" id="judul" name="judul" disabled></textarea>

                                            <?php foreach($mahasiswa as $m) : ?>

                                                <textarea class="form-control" id="judul" name="judul" row="2" data-npm="<?= $m['npm'] ?>" hidden disabled><?= $m['judul_proposal'] ?></textarea>

                                            <?php endforeach; ?>

                                        </div>

                                    </div>



                                    <div class="col-lg-12">

                                        <div class="form-group bidang">

                                            <label for="bidang">Bidang</label>

                                            <input type="text" class="form-control" id="bidang" name="bidang" disabled>

                                            <?php foreach($mahasiswa as $m) : ?>

                                                <input type="text" class="form-control" id="bidang" name="bidang" value="<?= $m['nama_bidang'] ?>" data-npm="<?= $m['npm'] ?>" hidden disabled>

                                            <?php endforeach; ?>

                                        </div>

                                    </div>

                                    

                                <?php if ($modeSempro['mode'] == SINKRONUS_DARING) : ?>

                                    <div class="col-lg-12">

                                        <div class="form-group">

                                            <label for="link_konferensi">Link Konferensi</label>

                                            <input type="text" class="form-control" id="link_konferensi" name="link_konferensi">

                                        </div>

                                    </div>

                                <?php elseif ($modeSempro['mode'] == SINKRONUS_LURING) : ?>

                                    <div class="col-lg-12">

                                        <div class="form-group">

                                            <label for="ruangan">Ruangan</label>

                                            <input type="text" class="form-control" id="ruangan" name="ruangan" placeholder="contoh: Ruangan MDI">

                                        </div>

                                    </div>

                                <?php endif; ?>

                                    <div class="col-lg-6">

                                        <div class="form-group">

                                            <label for="tanggal">Tanggal Seminar</label>

                                            <input type="text" class="form-control" id="tanggal" name="tanggal">

                                        </div>

                                    </div>

                                    <div class="col-lg-6">

                                        <div class="form-group">

                                            <label for="jam">Waktu Seminar</label>

                                            <input type="text" class="form-control" id="jam" name="jam" placeholder="format: (hh:mm)">

                                        </div>

                                    </div>

                                    <div class="col-lg-6">

                                        <div class="form-group">

                                            <label for="dosen_penguji1">Dosen Reviewer 1</label>

                                            <select name="dosen_penguji1" id="dosen_penguji1" class="form-control">

                                                <option value="none" selected disabled> - Pilih Dosen Reviewer - </option>

                                                <?php foreach($dosen as $d) : ?>

                                                    <option value="<?= $d['id'] ?>"><?= $d['inisial'] . " | " . $d['nama'] ?></option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                    </div>

                                    <div class="col-lg-6">

                                        <div class="form-group">

                                            <label for="dosen_penguji2">Dosen Reviewer 2</label>

                                            <select name="dosen_penguji2" id="dosen_penguji2" class="form-control">

                                                <option value="none" selected disabled> - Pilih Dosen Reviewer - </option>

                                                <?php foreach($dosen as $d) : ?>

                                                    <option value="<?= $d['id'] ?>"><?= $d['inisial'] . " | " . $d['nama'] ?></option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                    </div>

                                </div>

                            </div>

                            <div class="modal-footer">

                                <button type="submit" class="btn btn-primary">Simpan</button>

                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>

                            </div>

                        </form>

                    </div>

                    <div class="tab-pane fade" id="nav-batch" role="tabpanel" aria-labelledby="nav-batch-tab">

                        <form action="<?= base_url("Kaprodi/insertJadwalSemproBatch") ?>" method="post" id="formJadwalBatch" enctype="multipart/form-data">

                            <input type="hidden" name="mode_sempro" id="mode_sempro" value="<?= $modeSempro['mode'] ?>">

                            <div class="modal-body">

                                <label>File Jadwal Seminar Proposal</label>

                                <div class="input-group">

                                    <div class="custom-file">

                                        <input type="file" class="custom-file-input" id="fileJadwal" name="fileJadwal">

                                        <label class="custom-file-label" for="fileJadwal">Pilih Jadwal Seminar Proposal</label>

                                    </div>

                                </div>



                                <a href="<?= base_url("Kaprodi/downloadFormatJadwalSempro/". $modeSempro['mode']) ?>"><small>Download Format Jadwal SemPro <?= $modeSempro['mode'] ?></small></a>

                            </div>

                            <div class="modal-footer">

                                <button type="submit" class="btn btn-primary">Simpan</button>

                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>



    <div class="modal fade" id="ubahJadwal" tabindex="-1" role="dialog" aria-labelledby="ubahJadwalLabel" aria-hidden="true">

        <div class="modal-dialog" role="document">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="ubahJadwalLabel">Ubah Jadwal Seminar Proposal</h5>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                    <span aria-hidden="true">&times;</span>

                    </button>

                </div>

                <form action="" method="post" id="formUbahJadwal">

                    <input type="hidden" name="mode_sempro" id="mode_sempro" value="<?= $modeSempro['mode'] ?>">

                    <div class="modal-body">

                        <div class="row">

                            <div class="col-lg-12">

                                <div class="form-group">

                                    <label for="mahasiswa">Mahasiswa</label>

                                    <input class="form-control"
                                        id="mahasiswa"
                                        name="mahasiswa"
                                        type="text"
                                        readonly>

                                </div>

                            </div>

                            

                        <?php if ($modeSempro['mode'] == SINKRONUS_DARING) : ?>

                            <div class="col-lg-12">

                                <div class="form-group">

                                    <label for="link_konferensi">Link Konferensi</label>

                                    <input type="text" class="form-control" id="link_konferensi" name="link_konferensi">

                                </div>

                            </div>

                        <?php elseif ($modeSempro['mode'] == SINKRONUS_LURING) : ?>

                            <div class="col-lg-12">

                                <div class="form-group">

                                    <label for="ruangan">Ruangan</label>

                                    <input type="text" class="form-control" id="ruangan" name="ruangan" placeholder="contoh: Ruangan MDI">

                                </div>

                            </div>

                        <?php endif; ?>

                            <div class="col-lg-6">

                                <div class="form-group">

                                    <label for="tanggal">Tanggal Seminar</label>

                                    <input type="text" class="form-control" id="tanggal" name="tanggal">

                                </div>

                            </div>

                            <div class="col-lg-6">

                                <div class="form-group">

                                    <label for="jam">Waktu Seminar</label>

                                    <input type="text" class="form-control" id="jam" name="jam" placeholder="format: (hh:mm)">

                                </div>

                            </div>

                            <div class="col-lg-6">

                                <div class="form-group">

                                    <label for="dosen_penguji1">Dosen Reviewer 1</label>

                                    <select name="dosen_penguji1" id="dosen_penguji1" class="form-control">

                                        <option value="none" selected disabled> - Pilih Dosen Reviewer - </option>

                                        <?php foreach($dosen as $d) : ?>

                                            <option value="<?= $d['id'] ?>"><?= $d['inisial'] . " | " . $d['nama'] ?></option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                            </div>

                            <div class="col-lg-6">

                                <div class="form-group">

                                    <label for="dosen_penguji2">Dosen Reviewer 2</label>

                                    <select name="dosen_penguji2" id="dosen_penguji2" class="form-control">

                                        <option value="none" selected disabled> - Pilih Dosen Reviewer - </option>

                                        <?php foreach($dosen as $d) : ?>

                                            <option value="<?= $d['id'] ?>"><?= $d['inisial'] . " | " . $d['nama'] ?></option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                            </div>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="submit" class="btn btn-primary">Simpan</button>

                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    <?php endif; ?>

    <!-- modal tambah atur mode sempro -->

    <div class="modal fade" id="aturMode" tabindex="-1" role="dialog" aria-labelledby="aturModeLabel" aria-hidden="true">

        <div class="modal-dialog" role="document">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="aturModeLabel">Atur Mode Seminar Proposal</h5>

                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                    <span aria-hidden="true">&times;</span>

                    </button>

                </div>

                <form action="<?= base_url("Kaprodi/updateModeSempro/".$prodi['id']."/".$currentSemester['kode']) ?>" method="post" id="formAturMode">

                    <div class="modal-body">

                        <div class="form-group">

                            <label for="mode_sempro">Model Seminar Proposal</label>

                            <select class="form-control" id="mode_sempro" name="mode_sempro">

                                <option value="none" <?= $modeSempro == null ? 'selected' : '' ?> disabled> - Pilih Mode Seminar Proposal - </option>

                                <option value="Asinkronus" <?= $modeSempro['mode'] == ASINKRONUS ? 'selected' : '' ?>> Asinkronus </option>

                                <option value="Sinkronus Daring" <?= $modeSempro['mode'] == SINKRONUS_DARING ? 'selected' : '' ?>> Sinkronus (Daring) </option>

                                <option value="Sinkronus Luring" <?= $modeSempro['mode'] == SINKRONUS_LURING ? 'selected' : '' ?>> Sinkronus (Luring) </option>

                            </select>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="submit" class="btn btn-primary">Simpan</button>

                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>

                    </div>

                </form> 

            </div>

        </div>

    </div>

<?= $this->endSection(); ?>



<?= $this->section("scripts"); ?>

    <script src="<?= base_url("assets/vendor/daterangepicker/daterangepicker.js") ?>"></script>

    <script src="<?= base_url("assets/js/kaprodi/seminarProposal.js");?>" defer></script>

<?= $this->endSection(); ?>