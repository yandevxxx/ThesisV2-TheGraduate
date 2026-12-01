<?= $this->extend("layout/template"); ?>



<?= $this->section("content"); ?>

<?php if (session()->getFlashdata("message")): ?>

    <div id="flashdata" data-open="true">

        <p id="icon" hidden>
            <?= session()->getFlashdata("message")["icon"]; ?>
        </p>

        <p id="title" hidden>
            <?= session()->getFlashdata("message")["title"]; ?>
        </p>

        <p id="text" hidden>
            <?= session()->getFlashdata("message")["text"]; ?>
        </p>

    </div>

<?php endif; ?>

<h1 class="h3 mb-2 text-gray-800">
    <?= $title ?>
</h1>

<div class="row">

    <div class="col-lg-12">

        <?php if ($lastSkripsi == null): ?>

            <div class="alert alert-danger" role="alert">

                <small>

                    <strong>Tambahkan Skripsi</strong> terlebih dahulu pada <a
                        href="<?= base_url("mahasiswa/skripsi") ?>">Menu Berikut</a>.

                </small>

            </div>

        <?php elseif (count($pembimbing) < 2): ?>

            <div class="alert alert-warning" role="alert">

                <small>

                    Anda belum diberikan <strong>Pembimbing</strong>. Silahkan tunggu anda diberikan pembimbing.</a>.

                </small>

            </div>

        <?php elseif (($lastSkripsi != null && count($pengajuanPrasidang) == 0) || ($lastSkripsi['id'] != $pengajuanPrasidang[0]['id_skripsi']) || (count($seminarPrasidang) > 0 && $seminarPrasidang[0]['status'] == 'TIDAK LAYAK SIDANG' && count($seminarPrasidang) < 3)): ?>

            <div class="alert alert-info" role="alert">

                <small>

                    Silahkan buat <strong>Pengajuan Seminar Prasidang</strong> pada halaman ini.

                </small>

            </div>

        <?php elseif ($lastSkripsi != null && count($pengajuanPrasidang) > 0 && $lastSkripsi['id'] == $pengajuanPrasidang[0]['id_skripsi'] && $pengajuanPrasidang[0]['status'] == 'TERTUNDA'): ?>

            <div class="alert alert-info" role="alert">

                <small>

                    <strong>Pengajuan Seminar Prasidang</strong> anda telah terkirim.

                </small>

            </div>

        <?php elseif ($lastSkripsi != null && count($pengajuanPrasidang) > 0 && $lastSkripsi['id'] == $pengajuanPrasidang[0]['id_skripsi'] && $pengajuanPrasidang[0]['status'] == 'DISETUJUI'): ?>

            <div class="alert alert-success" role="alert">

                <small>

                    <strong>Pengajuan Seminar Prasidang</strong> anda telah <strong>Disetujui</strong>. Kaprodi akan
                    membagikan <strong>Jadwal Seminar Prasidang</strong> anda.

                </small>

            </div>

        <?php elseif ($lastSkripsi != null && count($pengajuanPrasidang) > 0 && $lastSkripsi['id'] == $pengajuanPrasidang[0]['id_skripsi'] && $pengajuanPrasidang[0]['status'] == 'DITOLAK'): ?>

            <div class="alert alert-danger" role="alert">

                <small>

                    <strong>Pengajuan Seminar Prasidang</strong> anda <strong>Ditolak</strong>. Silahkan <strong>Perbaiki
                        Pengajuan Terakhir</strong> Anda.

                </small>

            </div>

        <?php endif; ?>

    </div>

</div>

<div class="card shadow mb-4">

    <div class="card-header py-3">

        <?= $title ?>

    </div>

    <div class="card-body">

        <?php if (isset($is_open) && $is_open == false) : ?>
            <div class="alert alert-danger mb-4">
                <i class="fas fa-lock"></i> <strong>Pendaftaran Ditutup.</strong>
                <br>Periode pengajuan seminar pra-sidang belum dibuka atau sudah berakhir.
            </div>
        <?php elseif (isset($deadline)) : ?>
            <div class="alert alert-info mb-4">
                <i class="fas fa-clock"></i> Batas waktu pengajuan: <strong><?= date('d F Y H:i', strtotime($deadline)); ?></strong>
            </div>
        <?php endif; ?>

        <div class="row mb-3">

            <div class="col-lg-3 d-flex align-items-center">

                <?php
                    // Syarat Akademik (Skripsi, Pembimbing, Status Sebelumnya)
                    $syaratTerpenuhi = !(
                        $lastSkripsi == null ||
                        count($pembimbing) < 2 ||
                        (count($seminarPrasidang) > 0 && in_array($seminarPrasidang[0]['status'], ['TERTUNDA', 'LAYAK SIDANG'])) ||
                        count($seminarPrasidang) >= 3 ||
                        (count($pengajuanPrasidang) > 0 && count($seminarPrasidang) == 0) ||
                        (count($pengajuanPrasidang) > 0 && count($seminarPrasidang) > 0 && $pengajuanPrasidang[0]['status'] == 'DISETUJUI' && in_array($seminarPrasidang[0]['status'], ['TERTUNDA', 'LAYAK SIDANG'])) ||
                        (count($pengajuanPrasidang) > 0 && count($seminarPrasidang) > 0 && $pengajuanPrasidang[0]['tanggal_pengajuan'] >= $seminarPrasidang[0]['tanggal'])
                    );

                    // Syarat Jadwal
                    $jadwalBuka = (isset($is_open) && $is_open == true);
                ?>

                <?php if ($syaratTerpenuhi && $jadwalBuka): ?>
                    <button class="btn btn-primary" data-toggle="modal" data-target="#pengajuanPraSidang">Tambahkan Pengajuan</button>
                <?php else: ?>
                    <?php
                        $tooltip = "";
                        if (!$jadwalBuka) $tooltip = " (Jadwal Tutup)";
                        else $tooltip = " (Syarat belum terpenuhi / Pengajuan sedang diproses)";
                    ?>
                    <button class="btn btn-secondary" disabled title="Tidak dapat mengajukan<?= $tooltip ?>">Tambahkan Pengajuan</button>
                <?php endif; ?>

            </div>

        </div>



        <div class="table-responsive">

            <table class="table table-bordered" id="tablePengajuan" width="100%" cellspacing="0">

                <thead>

                    <tr>

                        <th>No</th>

                        <th>Judul</th>

                        <th>Bidang</th>

                        <th>Sifat Penelitian</th>

                        <th>Sumber Penelitian</th>

                        <th>Tanggal Pengajuan</th>

                        <th>Status</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    <?php

                    $counter = 1;

                    foreach ($pengajuanPrasidang as $pp):

                        ?>

                        <tr>

                            <td>
                                <?= $counter ?>
                            </td>

                            <td data-id="<?= $pp['id_skripsi'] ?>" class="skripsi"><?= $pp['judul'] ?></td>

                            <td class="bidang">
                                <?= $pp['nama_bidang'] ?>
                            </td>

                            <td class="sifat">
                                <?= $pp['sifat'] ?>
                            </td>

                            <td class="sumber">
                                <?= $pp['sumber'] ?>
                            </td>

                            <td>
                                <?= date_format(date_create(strval($pp['tanggal_pengajuan'])), 'd-m-Y') ?>
                            </td>

                            <td class="status">
                                <?= $pp['status'] ?>
                            </td>

                            <td>

                                <a role="button" class="btn btn-primary"
                                    href="<?= base_url("mahasiswa/detailPengajuanPraSidang/" . $pp['id']) ?>"
                                    data-toggle="tooltip" title="Detail"><i class="fas fa-info-circle"></i></a>

                            </td>

                        </tr>

                        <?php

                        $counter++;

                    endforeach;

                    ?>

                </tbody>

            </table>

        </div>

    </div>

</div>



<!-- modal tambah proposal -->

<div class="modal fade" id="pengajuanPraSidang" tabindex="-1" role="dialog" aria-labelledby="pengajuanPraSidangLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title" id="pengajuanPraSidangLabel">Tambahkan Pengajuan Seminar Pra Sidang</h5>

                <button type="button" class="close" data-dismiss="modal" aria-label="Close">

                    <span aria-hidden="true">&times;</span>

                </button>

            </div>

            <form action="<?= base_url("mahasiswa/insertPengajuanPraSidang") ?>" method="post"
                id="formPengajuanPraSidang" enctype="multipart/form-data">

                <div class="modal-body" style="max-height: calc(100vh - 180px); overflow-y: auto;">

                    <div class="row">

                        <?php if ($lastSkripsi != null): ?>

                            <input type="hidden" id="id_skripsi" name="id_skripsi" value="<?= $lastSkripsi['id'] ?>">

                        <?php endif; ?>

                        <input type="hidden" id="npm" name="npm" value="<?= $mahasiswa['npm'] ?>">

                        <div class="col-lg-12">

                            <div class="form-group">

                                <label for="judul">Judul</label>

                                <?php if ($lastSkripsi != null): ?>

                                    <textarea class="form-control" id="judul" name="judul" rows="2"
                                        disabled><?= $lastSkripsi['judul'] ?></textarea>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="col-lg-12">

                            <div class="form-group">

                                <label for="bidang">Bidang</label>

                                <?php if ($lastSkripsi != null): ?>

                                    <input type="text" class="form-control" id="bidang" name="bidang"
                                        value="<?= $lastSkripsi['nama_bidang'] ?>" disabled>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="col-lg-6">

                            <div class="form-group">

                                <label for="sifat">Sifat</label>

                                <?php if ($lastSkripsi != null): ?>

                                    <input type="text" class="form-control" id="sifat" name="sifat"
                                        value="<?= $lastSkripsi['sifat'] ?>" disabled>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="col-lg-6">

                            <div class="form-group">

                                <label for="sumber">Sumber</label>

                                <?php if ($lastSkripsi != null): ?>

                                    <input type="text" class="form-control" id="sumber" name="sumber"
                                        value="<?= $lastSkripsi['sumber'] ?>" disabled>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="col-lg-12">

                            <label class="mb-0">File Draft Skripsi</label>

                            <small class="text-muted d-block">Unggah Draft Skripsi dalam format PDF dengan ukuran
                                maksimal 10 MB</small>

                            <div class="input-group">

                                <div class="custom-file">

                                    <input type="file" class="custom-file-input" id="file_draft" name="file_draft">

                                    <label class="custom-file-label" for="file_draft">Pilih File Draft Skripsi</label>

                                </div>

                            </div>

                        </div>

                        <div class="col-lg-12">

                            <label class="mb-0">Lembar Persetujuan Seminar Prasidang</label>

                            <small class="text-muted d-block">Unggah Persetujuan Seminar Prasidang dalam format PDF
                                dengan ukuran maksimal 10 MB</small>

                            <div class="input-group">

                                <div class="custom-file">

                                    <input type="file" class="custom-file-input" id="lembar_persetujuan"
                                        name="lembar_persetujuan">

                                    <label class="custom-file-label" for="lembar_persetujuan">Pilih File Lembar
                                        Persetujuan Seminar Prasidang</label>

                                </div>
                            </div>
                        </div> 

                                <!-- DROPDOWN PANDUAN UNGGAH DOKUMEN -->
                                <div class="col-lg-12 my-3">
                                    <div class="card border-left-info shadow-sm">

                                        <div class="card-header py-2" id="headingPanduanDokumen">
                                            <button
                                                class="btn btn-link text-left text-decoration-none p-0"
                                                type="button"
                                                data-toggle="collapse"
                                                data-target="#panduanDokumen"
                                                aria-expanded="false"
                                                aria-controls="panduanDokumen"
                                            >
                                                <i class="fas fa-info-circle mr-2"></i>
                                                <strong>Panduan Unggah Dokumen</strong>
                                                <i class="fas fa-chevron-down ml-2"></i>
                                            </button>
                                        </div>

                                        <div
                                            id="panduanDokumen"
                                            class="collapse"
                                            aria-labelledby="headingPanduanDokumen"
                                        >
                                            <div class="card-body">

                                                <p class="mb-2">
                                                    Sebelum mengunggah dokumen, pastikan file yang
                                                    disiapkan telah memenuhi ketentuan berikut:
                                                </p>

                                                <!-- Contoh Dokumen Seminar Pra-Sidang -->
                                                <div class="row mb-4">

                                                    <!-- Contoh Benar -->
                                                    <div class="col-md-6 mb-3">
                                                        <div class="text-center text-success font-weight-bold mb-2">
                                                            <i class="fas fa-check-circle"></i>
                                                            Contoh Dokumen yang Benar
                                                        </div>

                                                        <div class="border rounded p-2 text-center">
                                                            <img
                                                                src="<?= base_url('assets/img/Contoh_dokumen_seminar_prasidang_yang_benar.jpeg') ?>"
                                                                alt="Contoh dokumen seminar pra-sidang yang benar"
                                                                class="img-fluid"
                                                                style="width: 100%; max-height: 300px; object-fit: contain;"
                                                            >
                                                        </div>
                                                    </div>

                                                    <!-- Contoh Salah -->
                                                    <div class="col-md-6 mb-3">
                                                        <div class="text-center text-danger font-weight-bold mb-2">
                                                            <i class="fas fa-times-circle"></i>
                                                            Contoh Dokumen yang Salah
                                                        </div>

                                                        <div class="border rounded p-2 text-center">
                                                            <img
                                                                src="<?= base_url('assets/img/Contoh_dokumen_seminar_prasidang_yang_salah.jpeg') ?>"
                                                                alt="Contoh dokumen seminar pra-sidang yang salah"
                                                                class="img-fluid"
                                                                style="width: 100%; max-height: 300px; object-fit: contain;"
                                                            >
                                                        </div>
                                                    </div>

                                                </div>

                                                <p class="font-weight-bold mb-1">
                                                    1. File Draft Skripsi
                                                </p>
                                                <ul class="mb-3 pl-4">
                                                    <li>Dokumen harus dalam format PDF.</li>
                                                    <li>
                                                        Draft dapat dibuat langsung dari Microsoft Word
                                                        menggunakan fitur Save as PDF atau Export to PDF.
                                                    </li>
                                                    <li>
                                                        Pastikan seluruh tulisan, tabel, dan gambar
                                                        terlihat jelas serta dapat dibaca.
                                                    </li>
                                                    <li>Ukuran file maksimal 10 MB.</li>
                                                </ul>

                                                <p class="font-weight-bold mb-1">
                                                    2. Lembar Persetujuan Seminar Prasidang
                                                </p>
                                                <ul class="mb-3 pl-4">
                                                    <li>
                                                        Pastikan lembar persetujuan telah disetujui
                                                        oleh dosen pembimbing.
                                                    </li>
                                                    <li>
                                                        Jika dokumen berbentuk fisik, pindai menggunakan
                                                        scanner atau aplikasi pemindai di HP.
                                                    </li>
                                                    <li>
                                                        Simpan hasil pemindaian dalam format PDF.
                                                    </li>
                                                    <li>
                                                        Pastikan isi dokumen dan tanda tangan terlihat
                                                        jelas, tidak terpotong, dan tidak buram.
                                                    </li>
                                                    <li>Ukuran file maksimal 10 MB.</li>
                                                </ul>

                                                <div class="alert alert-info mb-0">
                                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                                    Periksa kembali dokumen sebelum menekan tombol
                                                    <strong>Simpan</strong>. Pastikan file yang diunggah
                                                    sudah benar dan dapat dibuka.
                                                </div>

                                            </div>
                                        </div>

                                    </div>
                                </div>


                            </div>

                        </div>

                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Batal
                    </button>

                    <button type="submit" class="btn btn-primary" form="formPengajuanPraSidang">
                        Simpan
                    </button>
                </div>

            </form>

        </div>

    </div>

</div>



<?= $this->endSection(); ?>



<?= $this->section("scripts"); ?>

<script src="<?= base_url("assets/js/mahasiswa/pengajuanPraSidang.js"); ?>"></script>

<?= $this->endSection(); ?>