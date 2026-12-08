<?= $this->extend("layout/template"); ?>



<?= $this->section("content"); ?>

<?php if (session()->getFlashdata("message")) : ?>

    <div id="flashdata" data-open="true">

        <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>

        <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>

        <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>

    </div>

<?php endif; ?>

    <h1 class="h3 mb-2 text-gray-800"><?= $title ?></h1>

    <div class="card shadow mb-4">

        <div class="card-header py-3">

            <?= $title ?>

        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-lg-5"></div>

                <div class="col-lg-7 d-flex justify-content-end align-items-center">

                    <form class="form-inline" action="<?= base_url("Kaprodi/proposal") ?>" method="get" id="semesterForm">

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

            <div class="table-responsive">

                <table class="table table-bordered" id="kaprodiProposal" width="100%" cellspacing="0">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>NPM</th>

                            <th>Nama</th>

                            <th>Judul</th>

                            <th>Bidang</th>

                            <th>Sifat Penelitian</th>

                            <th>Sumber Penelitian</th>

                            <th>Dosen Usulan 1</th>

                            <th>Dosen Usulan 2</th>

                            <th>Tanggal Pengumpulan</th>

                            <th>Status</th>

                            <th>Komentar</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php

                        $counter = 1;

                        foreach($proposal as $p) :

                        ?>

                            <tr>

                                <td><?= $counter; ?></td>

                                <td><?= $p['npm'] ?></td>

                                <td><?= $p['nama_mahasiswa'] ?></td>

                                <td style="min-width: 10vw"><?= $p['judul'] ?></td>

                                <?php foreach($bidang as $b) : ?>

                                    <?php if ($b['id'] == $p['id_bidang']) : ?>

                                        <td data-toggle="tooltip" data-placement="top" title="<?= $b['nama'] ?>"><?= $b['inisial'] ?></td>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                                <td><?= $p['sifat'] ?></td>

                                <td><?= $p['sumber'] ?></td>

                                <?php foreach($dosen as $d) : ?>

                                    <?php if ($d['id'] == $p['dosen_usulan1']) : ?>

                                        <td data-toggle="tooltip" data-placement="top" title="<?= $d['nama'] ?>"><?= $d['inisial'] ?></td>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                                <?php foreach($dosen as $d) : ?>

                                    <?php if ($d['id'] == $p['dosen_usulan2']) : ?>

                                        <td data-toggle="tooltip" data-placement="top" title="<?= $d['nama'] ?>"><?= $d['inisial'] ?></td>

                                    <?php endif; ?>

                                <?php endforeach; ?>

                                <td style="min-width: 8vw"><?= date_format(date_create($p['tanggal_upload']), "d-m-Y") ?></td>

                                <td><?= $p['status'] ?></td>

                                <td style="min-width: 180px; max-width: 250px;">
                                <?php if (empty($p['komentar'])) : ?>
        
                                <?php else : ?>
                                <div class="komentar-expandable"
                                onclick="toggleKomentar(this)"
                                title="Klik untuk melihat komentar lengkap"
                                style="cursor: pointer;">

            <div class="komentar-text text-truncate-multiline">
                <?= esc($p['komentar']) ?>
            </div>

            <small class="text-primary font-weight-bold komentar-toggle">
                Lihat selengkapnya
            </small>
        </div>
    <?php endif; ?>
</td>

                                <td>

                                    <?php if($p['file_proposal'] == "" || $p['file_proposal'] == null): ?>
                                        <button class="btn btn-primary disabled" data-toggle="tooltip" title="Unduh" data-placement="top" disabled><i class="fas fa-download"></i></button>
                                    <?php else: ?>
                                        <form action="<?= base_url("mahasiswa/downloadProposal/".$p['id']) ?>" method="post">
                                            <button class="btn btn-primary" type="submit" data-toggle="tooltip" title="Unduh" data-placement="top"><i class="fas fa-download"></i></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (!empty($p['file_proposal_revisi'])): ?>
                                        <a class="btn btn-outline-primary btn-sm mt-1"
                                            href="<?= base_url('Mahasiswa/tinjauDokumenRevisi/' . $p['id'] . '/proposal') ?>"
                                            target="_blank" rel="noopener">Tinjau Revisi</a>
                                    <?php endif; ?>
                                    <?php if (!empty($p['file_keterangan_revisi'])): ?>
                                        <a class="btn btn-outline-info btn-sm mt-1"
                                            href="<?= base_url('Mahasiswa/tinjauDokumenRevisi/' . $p['id'] . '/keterangan') ?>"
                                            target="_blank" rel="noopener">Tinjau Keterangan</a>
                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php 

                        $counter++;

                        endforeach ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

<?= $this->endSection(); ?>



<?= $this->section("scripts"); ?>
    
    <style>
    .komentar-text {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .komentar-expandable.expanded .komentar-text {
        display: block;
        -webkit-line-clamp: unset;
        overflow: visible;
    }

    .komentar-toggle {
        display: inline-block;
        margin-top: 4px;
    }
</style>

<script>
    function toggleKomentar(element) {
        element.classList.toggle('expanded');

        const label = element.querySelector('.komentar-toggle');

        label.textContent = element.classList.contains('expanded')
            ? 'Tutup komentar'
            : 'Lihat selengkapnya';
    }
</script>

    <script src="<?= base_url("assets/js/kaprodi/proposal.js");?>"></script>

<?= $this->endSection(); ?>