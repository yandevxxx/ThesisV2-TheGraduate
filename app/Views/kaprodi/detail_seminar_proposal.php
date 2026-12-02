<?= $this->extend("layout/template"); ?>
<?= $this->section("content"); ?>

<?php
    $seminar = $detailSeminar ?? [];

    $tanggal = $seminar['tanggal'] ?? null;

    $tanggalFormatted = '-';
    if (!empty($tanggal)) {
        $timestamp = strtotime($tanggal);
        if ($timestamp !== false) {
            $tanggalFormatted = date('d F Y', $timestamp);
        }
    }

    $komentar1 = trim($seminar['komentar'] ?? '');
    $komentar2 = trim($seminar['komentar_2'] ?? '');

    $namaPenguji1 = $seminar['nama_penguji1'] ?? '-';
    $namaPenguji2 = $seminar['nama_penguji2'] ?? '-';

    $statusKomentar1 = !empty($komentar1);
    $statusKomentar2 = !empty($komentar2);
?>

<style>
    .sempro-detail-card {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }

    .sempro-detail-header {
        background: #fff;
        border-bottom: 1px solid #e5e7eb;
        padding: 18px 22px;
        font-weight: 600;
        color: #495057;
    }

    .sempro-detail-body {
        padding: 22px;
    }

    .sempro-info-item {
        margin-bottom: 20px;
    }

    .sempro-info-label {
        font-size: 13px;
        color: #858796;
        margin-bottom: 5px;
    }

    .sempro-info-value {
        font-size: 15px;
        font-weight: 500;
        color: #343a40;
        word-break: break-word;
    }

    .reviewer-card {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 18px;
        background: #fff;
    }

    .reviewer-title {
        font-weight: 600;
        color: #495057;
        margin-bottom: 12px;
    }

    .reviewer-comment {
        background: #f8f9fc;
        border-radius: 8px;
        padding: 14px;
        color: #5a5c69;
        min-height: 90px;
        white-space: pre-line;
        word-break: break-word;
    }

    .status-review {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-menunggu {
        background: #fff3cd;
        color: #856404;
    }

    .status-selesai {
        background: #d4edda;
        color: #155724;
    }

    .sempro-link {
        color: #4e73df;
        text-decoration: none;
    }

    .sempro-link:hover {
        text-decoration: underline;
    }

    @media (max-width: 768px) {
        .sempro-detail-body {
            padding: 16px;
        }
    }

    .komentar-preview {
    background: #f8f9fc;
    border-radius: 8px;
    padding: 14px;
    color: #5a5c69;
    white-space: normal;
    word-break: break-word;
    line-height: 1.7;
}

.btn-lihat-komentar {
    display: inline;
    margin: 0 0 0 4px;
    padding: 0;
    border: none;
    background: none;
    color: #4e73df;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}

.btn-lihat-komentar:hover {
    color: #224abe;
    text-decoration: underline;
}

.modal-komentar {
    white-space: pre-line;
    word-break: break-word;
    max-height: 65vh;
    overflow-y: auto;
    line-height: 1.7;
}
</style>

<div class="container-fluid">

    <h1 class="h3 mb-4 text-gray-800">
        Detail Seminar Proposal
    </h1>

    <div class="row">

        <!-- INFORMASI SEMINAR -->
        <div class="col-lg-7 mb-4">

            <div class="card shadow sempro-detail-card">

                <div class="sempro-detail-header">
                    <i class="fas fa-info-circle mr-2"></i>
                    Informasi Seminar
                </div>

                <div class="sempro-detail-body">

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Nama Mahasiswa</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['nama_mahasiswa'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">NPM</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['npm'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Judul Proposal</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['judul'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Bidang</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['nama_bidang'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Tanggal Seminar</div>
                        <div class="sempro-info-value">
                            <?= esc($tanggalFormatted) ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Mode Seminar</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['mode_sempro'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Ruangan</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['ruangan'] ?? '-') ?>
                        </div>
                    </div>

                    <?php if (!empty($seminar['link_konferensi'])) : ?>
                        <div class="sempro-info-item">
                            <div class="sempro-info-label">Link Konferensi</div>
                            <div class="sempro-info-value">
                                <a href="<?= esc($seminar['link_konferensi']) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="sempro-link">
                                    <i class="fas fa-video mr-1"></i>
                                    Buka Link Konferensi
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($seminar['link_video'])) : ?>
                        <div class="sempro-info-item">
                            <div class="sempro-info-label">Link Video Seminar</div>
                            <div class="sempro-info-value">
                                <a href="<?= esc($seminar['link_video']) ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="sempro-link">
                                    <i class="fas fa-play-circle mr-1"></i>
                                    Buka Video Seminar
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <hr>

                    <!-- DOSEN PENGUJI -->
                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Penguji 1</div>

                        <div class="sempro-info-value mb-2">
                            <?= esc($namaPenguji1) ?>
                        </div>

                        <?php if ($statusKomentar1) : ?>
                            <span class="status-review status-selesai">
                                <i class="fas fa-check-circle mr-1"></i>
                                Komentar telah diberikan
                            </span>
                        <?php else : ?>
                            <span class="status-review status-menunggu">
                                <i class="fas fa-clock mr-1"></i>
                                Menunggu komentar
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Penguji 2</div>

                        <div class="sempro-info-value mb-2">
                            <?= esc($namaPenguji2) ?>
                        </div>

                        <?php if ($statusKomentar2) : ?>
                            <span class="status-review status-selesai">
                                <i class="fas fa-check-circle mr-1"></i>
                                Komentar telah diberikan
                            </span>
                        <?php else : ?>
                            <span class="status-review status-menunggu">
                                <i class="fas fa-clock mr-1"></i>
                                Menunggu komentar
                            </span>
                        <?php endif; ?>
                    </div>

                    <hr>

                    <!-- DOSEN PEMBIMBING -->
                    <div class="sempro-info-item">
                        <div class="sempro-info-label">Dosen Pembimbing 1</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['nama_pembimbing1'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sempro-info-item mb-0">
                        <div class="sempro-info-label">Dosen Pembimbing 2</div>
                        <div class="sempro-info-value">
                            <?= esc($seminar['nama_pembimbing2'] ?? '-') ?>
                        </div>
                    </div>

                </div>

            </div>

        </div>

        <!-- KOMENTAR REVIEWER -->
        <div class="col-lg-5 mb-4">

            <div class="card shadow sempro-detail-card">

                <div class="sempro-detail-header">
                    <i class="fas fa-comments mr-2"></i>
                    Komentar Reviewer
                </div>

                <div class="sempro-detail-body">

                    <!-- REVIEWER 1 -->
                    <div class="reviewer-card">

                        <div class="reviewer-title">
                            Penguji 1
                        </div>

                        <div class="sempro-info-label mb-2">
                            <?= esc($namaPenguji1) ?>
                        </div>

                        <?php if ($statusKomentar1) : ?>
                            <div class="komentar-preview">
                                <?php if (mb_strlen($komentar1) > 120) : ?>
                                        <?= esc(mb_substr($komentar1, 0, 120)) ?>...

                                    <button
                                        type="button"
                                        class="btn-lihat-komentar"
                                        data-penguji="Penguji 1"
                                        data-komentar="<?= esc($komentar1, 'attr') ?>">
                                        Lihat selengkapnya
                                    </button>
                                <?php else : ?>
                                    <?= esc($komentar1) ?>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="reviewer-comment">
                                <span class="text-muted">
                                    Belum ada komentar dari Penguji 1.
                                </span>
                            </div>
                        <?php endif; ?>

                    </div>

                    <!-- REVIEWER 2 -->
                    <div class="reviewer-card mb-0">

                        <div class="reviewer-title">
                            Penguji 2
                        </div>

                        <div class="sempro-info-label mb-2">
                            <?= esc($namaPenguji2) ?>
                        </div>

                        <?php if ($statusKomentar2) : ?>
                            <div class="komentar-preview">
                                <?php if (mb_strlen($komentar2) > 120) : ?>
                                        <?= esc(mb_substr($komentar2, 0, 120)) ?>...

                                    <button
                                        type="button"
                                        class="btn-lihat-komentar"
                                        data-penguji="Penguji 2"
                                        data-komentar="<?= esc($komentar2, 'attr') ?>">
                                        Lihat selengkapnya
                                    </button>
                                <?php else : ?>
                                    <?= esc($komentar2) ?>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="reviewer-comment">
                                <span class="text-muted">
                                    Belum ada komentar dari Penguji 2.
                                </span>
                            </div>
                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- MODAL KOMENTAR LENGKAP -->
    <div class="modal fade" id="modalKomentar" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="judulModalKomentar">
                    Komentar Reviewer
                </h5>

                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="modal-komentar" id="isiModalKomentar"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    data-dismiss="modal">
                    Tutup
                </button>
            </div>

        </div>
    </div>
</div>

<?= $this->section('scripts'); ?>
<script>
$(document).ready(function () {
    $(document).on('click', '.btn-lihat-komentar', function (e) {
        e.preventDefault();

        const penguji = $(this).attr('data-penguji') || 'Reviewer';
        const komentar = $(this).attr('data-komentar') || '';

        $('#judulModalKomentar').text('Komentar ' + penguji);
        $('#isiModalKomentar').text(komentar);

        $('#modalKomentar').modal('show');
    });
});
</script>
<?= $this->endSection(); ?>

    <!-- BUTTON KEMBALI -->
    <div class="mb-4">

        <a href="<?= base_url('Kaprodi/seminarProposal') ?>"
           class="btn btn-secondary">

            <i class="fas fa-arrow-left mr-1"></i>
            Kembali

        </a>

    </div>

</div>

<?= $this->endSection(); ?>