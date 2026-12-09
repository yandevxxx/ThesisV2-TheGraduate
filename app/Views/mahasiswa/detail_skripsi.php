
<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<?php
    $statusSkripsi = $detailSkripsi['status'] ?? '';
    $bisaEdit = in_array($statusSkripsi, [
        STATUS_SKRIPSI_DALAMPENGERJAAN,
        STATUS_SKRIPSI_LULUS
    ]);

    $sumber = $detailSkripsi['sumber'] ?? '';
    $detailSumber = $detailSkripsi['detail_sumber'] ?? '-';
    $jenisSkripsi = $detailSkripsi['jenis'] ?? '-';
?>

<?php if (session()->getFlashdata("message")) : ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>
        <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>
        <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>
    </div>
<?php endif; ?>

<h1 class="h3 mb-2 text-gray-800"><?= esc($title) ?></h1>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <?= esc($title) ?>
        </h6>
    </div>

    <div class="card-body">

        <?php if ($bisaEdit): ?>
            <form
                action="<?= base_url("mahasiswa/updateSkripsi/" . $detailSkripsi['id']) ?>"
                id="editSkripsi"
                method="post"
                enctype="multipart/form-data"
            >
        <?php endif; ?>

        <div class="row">

            <input
                type="hidden"
                id="id_skripsi"
                name="id_skripsi"
                value="<?= esc($detailSkripsi['id']) ?>"
            >

            <input
                type="hidden"
                id="npm"
                name="npm"
                value="<?= esc($detailSkripsi['npm']) ?>"
            >

            <!-- JUDUL -->
            <div class="col-lg-12">
                <div class="form-group">
                    <label for="judul">Judul</label>
                    <textarea
                        name="judul"
                        id="judul"
                        rows="3"
                        class="form-control"
                        <?= $bisaEdit ? '' : 'readonly' ?>
                    ><?= esc($detailSkripsi['judul'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- BIDANG ILMU -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="bidang">Bidang Ilmu</label>
                    <select
                        name="bidang"
                        id="bidang"
                        class="form-control"
                        <?= $statusSkripsi != STATUS_SKRIPSI_DALAMPENGERJAAN ? 'disabled' : '' ?>
                    >
                        <?php foreach ($bidang as $b): ?>
                            <option
                                value="<?= esc($b['id']) ?>"
                                <?= $b['id'] == $detailSkripsi['id_bidang'] ? 'selected' : '' ?>
                            >
                                <?= esc($b['inisial'] . ' | ' . $b['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- STATUS -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="status">Status Skripsi</label>
                    <input
                        type="text"
                        class="form-control"
                        id="status"
                        value="<?= esc($statusSkripsi) ?>"
                        disabled
                    >
                </div>
            </div>

            <!-- SIFAT PENELITIAN -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="sifat">Sifat Penelitian</label>
                    <select
                        class="form-control"
                        id="sifat"
                        name="sifat"
                        <?= $statusSkripsi != STATUS_SKRIPSI_DALAMPENGERJAAN ? 'disabled' : '' ?>
                    >
                        <option
                            value="Baru"
                            <?= ($detailSkripsi['sifat'] ?? '') == 'Baru' ? 'selected' : '' ?>
                        >
                            Baru
                        </option>

                        <option
                            value="Lanjutan"
                            <?= ($detailSkripsi['sifat'] ?? '') == 'Lanjutan' ? 'selected' : '' ?>
                        >
                            Lanjutan
                        </option>
                    </select>
                </div>
            </div>

            <!-- SUMBER PENELITIAN -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="sumber">Sumber Penelitian</label>
                    <select
                        class="form-control"
                        id="sumber"
                        name="sumber"
                        <?= $statusSkripsi != STATUS_SKRIPSI_DALAMPENGERJAAN ? 'disabled' : '' ?>
                    >
                        <?php
                            $daftarSumber = [
                                'Sendiri',
                                'Dosen',
                                'Eksternal',
                                'Teman',
                                'Keluarga'
                            ];
                        ?>

                        <?php foreach ($daftarSumber as $itemSumber): ?>
                            <option
                                value="<?= esc($itemSumber) ?>"
                                <?= $sumber == $itemSumber ? 'selected' : '' ?>
                            >
                                <?= esc($itemSumber) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- DETAIL SUMBER -->
            <?php if (in_array($sumber, ['Dosen', 'Eksternal'])): ?>
                <div class="col-lg-6">
                    <div class="form-group">
                        <label for="detail_sumber">Detail Sumber</label>
                        <input
                            type="text"
                            class="form-control"
                            id="detail_sumber"
                            value="<?= esc($detailSumber) ?>"
                            disabled
                        >
                    </div>
                </div>
            <?php endif; ?>

            <!-- JENIS SKRIPSI -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="jenis">Jenis Skripsi</label>

                    <!-- Mengikuti jenis yang dipilih pada Proposal -->
                    <input
                        type="text"
                        class="form-control"
                        id="jenis"
                        name="jenis"
                        value="<?= esc($jenisSkripsi) ?>"
                        readonly
                    >
                </div>
            </div>


            <!-- NAMA KLIEN -->
            <?php if (!empty($detailSkripsi['klien'])): ?>
                <div class="col-lg-6">
                    <div class="form-group">
                        <label for="klien">Nama Klien</label>
                        <input
                            type="text"
                            class="form-control"
                            id="klien"
                            value="<?= esc($detailSkripsi['klien']) ?>"
                            disabled
                        >
                    </div>
                </div>
            <?php endif; ?>

            <!-- PEMBIMBING ILMU 1 -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="pembimbing1">Pembimbing Ilmu 1</label>
                    <input
                        type="text"
                        class="form-control"
                        id="pembimbing1"
                        value="<?= esc(($detailSkripsi['inisial_pembimbing1'] ?? '') . ' ' . (($detailSkripsi['inisial_pembimbing1'] ?? null) == null ? '-' : '|') . ' ' . ($detailSkripsi['nama_pembimbing1'] ?? '')) ?>"
                        disabled
                    >
                </div>
            </div>

            <div class="col-lg-6">
                <div class="form-group">
                    <label>Total Bimbingan dengan Pembimbing Ilmu 1 yang Disetujui</label>
                    <input
                        type="text"
                        class="form-control"
                        value="<?= esc($detailSkripsi['total_bimbingan1'] ?? 0) ?>"
                        disabled
                    >
                </div>
            </div>

            <!-- PEMBIMBING ILMU 2 -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="pembimbing2">Pembimbing Ilmu 2</label>
                    <input
                        type="text"
                        class="form-control"
                        id="pembimbing2"
                        value="<?= esc(($detailSkripsi['inisial_pembimbing2'] ?? '') . ' ' . (($detailSkripsi['inisial_pembimbing2'] ?? null) == null ? '-' : '|') . ' ' . ($detailSkripsi['nama_pembimbing2'] ?? '')) ?>"
                        disabled
                    >
                </div>
            </div>

            <div class="col-lg-6">
                <div class="form-group">
                    <label>Total Bimbingan dengan Pembimbing Ilmu 2 yang Disetujui</label>
                    <input
                        type="text"
                        class="form-control"
                        value="<?= esc($detailSkripsi['total_bimbingan2'] ?? 0) ?>"
                        disabled
                    >
                </div>
            </div>

            <!-- PEMBIMBING AGAMA -->
            <div class="col-lg-6">
                <div class="form-group">
                    <label for="pembimbing3">Pembimbing Agama</label>
                    <input
                        type="text"
                        class="form-control"
                        id="pembimbing3"
                        value="<?= esc(($detailSkripsi['inisial_pembimbing3'] ?? '') . ' ' . (($detailSkripsi['inisial_pembimbing3'] ?? null) == null ? '-' : '|') . ' ' . ($detailSkripsi['nama_pembimbing3'] ?? '')) ?>"
                        disabled
                    >
                </div>
            </div>

            <div class="col-lg-6">
                <div class="form-group">
                    <label>Total Bimbingan dengan Pembimbing Agama yang Disetujui</label>
                    <input
                        type="text"
                        class="form-control"
                        value="<?= esc($detailSkripsi['total_bimbingan3'] ?? 0) ?>"
                        disabled
                    >
                </div>
            </div>

            <!-- FILE FINAL SKRIPSI -->
            <div class="col-lg-12 my-1">
                <label>File Final Skripsi</label>

                <?php if (
                    empty($detailSkripsi['file_skripsi'])
                    && $statusSkripsi == STATUS_SKRIPSI_LULUS
                ): ?>

                    <small class="text-muted d-block">
                        Unggah Final Skripsi dalam format PDF dengan ukuran maksimal 10 MB.
                    </small>

                    <div class="input-group">
                        <div class="custom-file">
                            <input
                                type="file"
                                class="custom-file-input"
                                id="file_skripsi"
                                name="file_skripsi"
                                accept=".pdf"
                            >
                            <label
                                class="custom-file-label"
                                for="file_skripsi"
                            >
                                Pilih File Final Skripsi
                            </label>
                        </div>
                    </div>

                <?php elseif (
                    !empty($detailSkripsi['file_skripsi'])
                    && $statusSkripsi == STATUS_SKRIPSI_LULUS
                ): ?>

                    <div class="input-group">
                        <input
                            type="text"
                            class="form-control"
                            value="<?= esc($detailSkripsi['file_skripsi']) ?>"
                            readonly
                        >

                        <div class="input-group-append">
                            <a
                                role="button"
                                class="btn btn-outline-primary"
                                id="tinjauSkripsi"
                                data-id="<?= esc($detailSkripsi['id']) ?>"
                            >
                                Tinjau
                            </a>
                        </div>
                    </div>

                <?php elseif (
                    in_array($statusSkripsi, [
                        STATUS_SKRIPSI_DALAMPENGERJAAN,
                        STATUS_SKRIPSI_TIDAKLULUS
                    ])
                ): ?>

                    <div class="input-group">
                        <div class="custom-file">
                            <input
                                type="file"
                                class="custom-file-input"
                                id="file_skripsi"
                                name="file_skripsi"
                                disabled
                            >
                            <label
                                class="custom-file-label"
                                for="file_skripsi"
                            >
                                Pilih File Final Skripsi
                            </label>
                        </div>
                    </div>

                <?php endif; ?>
            </div>

            <!-- TOMBOL -->
            <div class="col-lg-12 my-2 d-flex justify-content-end">
                <a
                    class="btn btn-secondary mr-2"
                    role="button"
                    href="<?= base_url("mahasiswa/skripsi") ?>"
                >
                    Kembali
                </a>

                <?php if ($bisaEdit): ?>
                    <button class="btn btn-primary" type="submit">
                        Simpan
                    </button>
                <?php endif; ?>
            </div>

        </div>

        <?php if ($bisaEdit): ?>
            </form>
        <?php endif; ?>

    </div>
</div>

<!-- MODAL PREVIEW FILE -->
<div
    class="modal fade"
    id="filePreview"
    tabindex="-1"
    role="dialog"
    aria-labelledby="filePreviewLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="filePreviewLabel"></h5>

                <button
                    type="button"
                    class="close"
                    data-dismiss="modal"
                    aria-label="Close"
                >
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="form-group">
                            <div
                                class="embed-responsive embed-responsive-16by9"
                                id="previewContainer"
                            >
                                <iframe
                                    class="embed-responsive-item"
                                    src=""
                                ></iframe>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-dismiss="modal"
                    >
                        Kembali
                    </button>

                    <form action="" id="formUnduh" method="post">
                        <button class="btn btn-primary" type="submit">
                            Unduh
                        </button>
                    </form>

                    <?php if ($statusSkripsi == STATUS_SKRIPSI_LULUS): ?>
                        <form action="" id="formHapus" method="post">
                            <button class="btn btn-danger" type="submit">
                                Hapus
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?= $this->endSection(); ?>


<?= $this->section("scripts"); ?>
<script src="<?= base_url("assets/js/mahasiswa/detailSkripsi.js"); ?>"></script>
<?= $this->endSection(); ?>
