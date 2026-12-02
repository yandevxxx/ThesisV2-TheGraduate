
<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
$detail = $detailSeminarPrasidang ?? [];

$formatTanggal = static function ($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
};

$formatNilai = static function ($nilai) {
    return !empty($nilai) ? esc($nilai) : '-';
};
?>

<div class="container-fluid">

    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Detail Seminar Prasidang</h1>
            <p class="mb-0 text-muted">
                Informasi lengkap pelaksanaan seminar prasidang mahasiswa.
            </p>
        </div>

        <a href="<?= base_url('Kaprodi/seminarPrasidang'); ?>"
           class="btn btn-secondary btn-sm shadow-sm">
            <i class="fas fa-arrow-left fa-sm"></i> Kembali
        </a>
    </div>

    <!-- Informasi Mahasiswa -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-user-graduate mr-2"></i>
                Informasi Mahasiswa
            </h6>
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <strong>Nama Mahasiswa</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['nama_mahasiswa'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>NPM</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['npm'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Judul Skripsi</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['judul'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Jenis Skripsi</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['jenis_skripsi'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Bidang</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['nama_bidang'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Klien</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['klien'] ?? null); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Informasi Seminar -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-calendar-alt mr-2"></i>
                Informasi Seminar Prasidang
            </h6>
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <strong>Tanggal Seminar</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatTanggal($detail['tanggal'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Waktu</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['jam'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Ruangan</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['ruangan'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Status</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['status'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-6 mb-3">
                    <strong>Reviewer</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['nama_reviewer'] ?? null); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Dosen Pembimbing -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chalkboard-teacher mr-2"></i>
                Dosen Pembimbing
            </h6>
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <strong>Pembimbing Ilmu 1</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['pembimbing1'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-4 mb-3">
                    <strong>Pembimbing Ilmu 2</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['pembimbing2'] ?? null); ?>
                    </p>
                </div>

                <div class="col-md-4 mb-3">
                    <strong>Pembimbing Agama</strong>
                    <p class="text-gray-800 mb-0">
                        <?= $formatNilai($detail['pembimbing_agama'] ?? null); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

   
<!-- Berkas Pengajuan -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-file-alt mr-2"></i>
            Berkas Pengajuan Prasidang
        </h6>
    </div>

    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <strong>File Draft</strong>
                <p class="mb-0">
                    <?php if (!empty($detail['file_draft'])) : ?>
                        <span class="text-muted">
                            <i class="fas fa-file-pdf mr-1"></i>
                            <?= esc($detail['file_draft']); ?>
                            <br>Preview belum tersedia.
                        </span>
                    <?php else : ?>
                        <span class="text-muted">Belum tersedia</span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="col-md-6 mb-3">
                <strong>Lembar Persetujuan</strong>
                <p class="mb-0">
                    <?php if (!empty($detail['lembar_persetujuan'])) : ?>
                        <span class="text-muted">
                            <i class="fas fa-file-pdf mr-1"></i>
                            <?= esc($detail['lembar_persetujuan']); ?>
                            <br>Preview belum tersedia.
                        </span>
                    <?php else : ?>
                        <span class="text-muted">Belum tersedia</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>