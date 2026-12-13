
<?= $this->extend("layout/template"); ?>
<?= $this->section("content"); ?>

<?php
    $sidang = $detailSidangSkripsi ?? [];

    // Tanggal dan waktu sidang
    $tanggal = $sidang['tanggal_sidang'] ?? $sidang['tanggal'] ?? null;
    $tanggalFormatted = '-';

    if (!empty($tanggal)) {
        $timestamp = strtotime($tanggal);

        if ($timestamp !== false) {
            $tanggalFormatted = date('d-m-Y', $timestamp) . ' ' . date('H:i', $timestamp) . ' WIB';
        }
    }

    // Data ruangan
    $ruangan = $sidang['ruangan'] ?? '-';

    // Status sidang
    $status = $sidang['status'] ?? 'TERTUNDA';

    // Data dosen
    $ketua = $sidang['nama_ketua'] ?? $sidang['ketua_sidang_nama'] ?? '-';
    $penguji = $sidang['nama_penguji'] ?? $sidang['penguji'] ?? '-';
    $pembimbing1 = $sidang['nama_pembimbing1'] ?? $sidang['pembimbing1'] ?? '-';
    $pembimbing2 = $sidang['nama_pembimbing2'] ?? $sidang['pembimbing2'] ?? '-';
    $pembimbingAgama = $sidang['nama_pembimbing_agama'] ?? $sidang['pembimbing_agama'] ?? '-';

    // Data klien
    $klien = $sidang['nama_klien'] ?? $sidang['inisial_klien'] ?? '-';
    $instansi = $sidang['instansi_klien'] ?? '-';
?>

<style>
    .sidang-detail-card {
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }

    .sidang-detail-header {
        background: #fff;
        border-bottom: 1px solid #e5e7eb;
        padding: 18px 22px;
        font-weight: 600;
        color: #495057;
    }

    .sidang-detail-body {
        padding: 22px;
    }

    .sidang-info-item {
        margin-bottom: 20px;
    }

    .sidang-info-label {
        font-size: 13px;
        color: #858796;
        margin-bottom: 5px;
    }

    .sidang-info-value {
        font-size: 15px;
        font-weight: 500;
        color: #343a40;
        word-break: break-word;
    }

    .sidang-person-card {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 15px;
        background: #fff;
    }

    .sidang-person-title {
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .sidang-person-name {
        color: #5a5c69;
        font-size: 14px;
    }

    .sidang-status {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        background: #f8f9fc;
        color: #495057;
    }

    @media (max-width: 768px) {
        .sidang-detail-body {
            padding: 16px;
        }
    }
</style>

<div class="container-fluid">

    <h1 class="h3 mb-4 text-gray-800">
        Detail Sidang Skripsi
    </h1>

    <div class="row">

        <!-- INFORMASI MAHASISWA -->
        <div class="col-lg-7 mb-4">

            <div class="card shadow sidang-detail-card mb-4">

                <div class="sidang-detail-header">
                    <i class="fas fa-user-graduate mr-2"></i>
                    Informasi Mahasiswa
                </div>

                <div class="sidang-detail-body">

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Nama Mahasiswa</div>
                        <div class="sidang-info-value">
                            <?= esc($sidang['nama_mahasiswa'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">NPM</div>
                        <div class="sidang-info-value">
                            <?= esc($sidang['npm'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Judul Skripsi</div>
                        <div class="sidang-info-value">
                            <?= esc($sidang['judul'] ?? '-') ?>
                        </div>
                    </div>

                    
                        <div class="sidang-info-item">
                            <div class="sidang-info-label">Bidang</div>
                            <div class="sidang-info-value">
                                <?= esc($sidang['bidang'] ?? '-') ?>
                            </div>
                        </div>

                        <div class="sidang-info-item">
                            <div class="sidang-info-label">Jenis Tugas Akhir</div>
                            <div class="sidang-info-value">
                                <?= esc($sidang['jenis_skripsi'] ?? '-') ?>
                            </div>
                    </div>

                </div>
            </div>

            <!-- INFORMASI PELAKSANAAN SIDANG -->
            <div class="card shadow sidang-detail-card mb-4">

                <div class="sidang-detail-header">
                    <i class="fas fa-calendar-alt mr-2"></i>
                    Informasi Pelaksanaan Sidang
                </div>

                <div class="sidang-detail-body">

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Tanggal dan Waktu Sidang</div>
                        <div class="sidang-info-value">
                            <i class="far fa-calendar-alt mr-1"></i>
                            <?= esc($tanggalFormatted) ?>
                        </div>
                    </div>

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Ruangan</div>
                        <div class="sidang-info-value">
                            <?php if (preg_match('#^https?://#i', $ruangan) === 1): ?>
                                <a href="<?= esc($ruangan) ?>" target="_blank" rel="noopener noreferrer">
                                    Klik untuk membuka ruang sidang
                                </a>
                            <?php else: ?>
                                <?= esc($ruangan) ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="sidang-info-item mb-0">
                        <div class="sidang-info-label">Status Sidang</div>
                        <div class="sidang-info-value">
                            <span class="sidang-status">
                                <?= esc($status) ?>
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- HASIL PENILAIAN -->
            <div class="card shadow sidang-detail-card">

                <div class="sidang-detail-header">
                    <i class="fas fa-award mr-2"></i>
                    Hasil Penilaian
                </div>

                <div class="sidang-detail-body">

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Total Nilai</div>
                        <div class="sidang-info-value">
                            <?= esc($sidang['total_nilai'] ?? '-') ?>
                        </div>
                    </div>

                    <div class="sidang-info-item mb-0">
                        <div class="sidang-info-label">Grade</div>
                        <div class="sidang-info-value">
                            <?= esc($sidang['grade'] ?? '-') ?>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- INFORMASI DOSEN DAN KLIEN -->
        <div class="col-lg-5 mb-4">

            <!-- DOSEN YANG TERLIBAT -->
            <div class="card shadow sidang-detail-card mb-4">

                <div class="sidang-detail-header">
                    <i class="fas fa-users mr-2"></i>
                    Dosen yang Terlibat
                </div>

                <div class="sidang-detail-body">

                    <div class="sidang-person-card">
                        <div class="sidang-person-title">
                            Ketua Komisi Sidang
                        </div>
                        <div class="sidang-person-name">
                            <?= esc($ketua) ?>
                        </div>
                    </div>

                    <div class="sidang-person-card">
                        <div class="sidang-person-title">
                            Dosen Penguji
                        </div>
                        <div class="sidang-person-name">
                            <?= esc($penguji) ?>
                        </div>
                    </div>

                    <div class="sidang-person-card">
                        <div class="sidang-person-title">
                            Pembimbing Ilmu 1
                        </div>
                        <div class="sidang-person-name">
                            <?= esc($pembimbing1) ?>
                        </div>
                    </div>

                    <div class="sidang-person-card">
                        <div class="sidang-person-title">
                            Pembimbing Ilmu 2
                        </div>
                        <div class="sidang-person-name">
                            <?= esc($pembimbing2) ?>
                        </div>
                    </div>

                    <div class="sidang-person-card mb-0">
                        <div class="sidang-person-title">
                            Pembimbing Agama
                        </div>
                        <div class="sidang-person-name">
                            <?= esc($pembimbingAgama) ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- INFORMASI KLIEN -->
            <div class="card shadow sidang-detail-card">

                <div class="sidang-detail-header">
                    <i class="fas fa-building mr-2"></i>
                    Informasi Klien
                </div>

                <div class="sidang-detail-body">

                    <div class="sidang-info-item">
                        <div class="sidang-info-label">Nama / Inisial Klien</div>
                        <div class="sidang-info-value">
                            <?= esc($klien) ?>
                        </div>
                    </div>

                    <div class="sidang-info-item mb-0">
                        <div class="sidang-info-label">Instansi Klien</div>
                        <div class="sidang-info-value">
                            <?= esc($instansi) ?>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>

    <!-- BUTTON KEMBALI -->
    <div class="mb-4">
        <a href="<?= base_url('Kaprodi/sidangSkripsi') ?>"
           class="btn btn-secondary">
            <i class="fas fa-arrow-left mr-1"></i>
            Kembali
        </a>
    </div>

</div>

<?= $this->endSection(); ?>
