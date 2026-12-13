<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
    /*
    |--------------------------------------------------------------------------
    | DATA PROGRESS MAHASISWA
    |--------------------------------------------------------------------------
    | Data current_step tetap berasal dari Controller Mahasiswa.
    | Controller dan Model tidak diubah.
    */

    $currentStep = (int) ($current_step ?? 0);
    $daftarTahapan = $tahapan ?? [];
    $progressDetail = $progress_detail ?? [];

    $semuaTahapanSelesai = count($progressDetail) === 9
        && !in_array(false, $progressDetail, true);

    /*
    |--------------------------------------------------------------------------
    | PEMBAGIAN 9 TAHAP MENJADI 3 TAHAP UTAMA
    |--------------------------------------------------------------------------
    */

    $tahapUtama = [
    [
        'nama' => 'Pengajuan Seminar Proposal',
        'deskripsi' => 'Mahasiswa mengisi formulir pengajuan seminar proposal, melengkapi dokumen persyaratan, dan menunggu verifikasi pengajuan oleh pihak terkait.',
        'mulai' => 1,
        'akhir' => 4,
        'icon' => 'fa-file-alt',
    ],
    [
        'nama' => 'Seminar Prasidang',
        'deskripsi' => 'Mahasiswa mengikuti seminar prasidang untuk mempresentasikan hasil penelitian serta memperoleh masukan sebagai bahan perbaikan skripsi.',
        'mulai' => 5,
        'akhir' => 6,
        'icon' => 'fa-comments',
    ],
    [
        'nama' => 'Sidang Skripsi',
        'deskripsi' => 'Mahasiswa melaksanakan sidang skripsi sebagai tahap akhir penyelesaian tugas akhir dan yudisium.',
        'mulai' => 7,
        'akhir' => 9,
        'icon' => 'fa-graduation-cap',
    ],
];

    /*
    |--------------------------------------------------------------------------
    | HITUNG STATUS TAHAP UTAMA
    |--------------------------------------------------------------------------
    */

    $jumlahSelesai = 0;
    $tahapAktif = 'Belum ada tahapan aktif';

    foreach ($tahapUtama as $index => $tahap) {

        // Tahapan utama selesai apabila current_step
        // sudah melewati nomor tahapan terakhir.
        if ($currentStep >= $tahap['akhir']) {
            $tahapUtama[$index]['status'] = 'completed';
            $tahapUtama[$index]['status_text'] = 'Selesai';
            $tahapUtama[$index]['status_icon'] = 'fa-check';

            $jumlahSelesai++;
        }

        // Tahapan utama aktif apabila current_step
        // berada di dalam rentang tahap tersebut.
        elseif (
            $currentStep >= $tahap['mulai'] &&
            $currentStep <= $tahap['akhir']
        ) {
            $tahapUtama[$index]['status'] = 'active';
            $tahapUtama[$index]['status_text'] = 'Tahap Aktif';
            $tahapUtama[$index]['status_icon'] = $tahap['icon'];

            $tahapAktif = $tahap['nama'];
        }

        // Tahapan yang belum dimulai.
        else {
            $tahapUtama[$index]['status'] = 'pending';
            $tahapUtama[$index]['status_text'] = 'Belum dimulai';
            $tahapUtama[$index]['status_icon'] = $tahap['icon'];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONDISI JIKA SEMUA TAHAPAN SELESAI
    |--------------------------------------------------------------------------
    */

    if ($semuaTahapanSelesai) {
        $jumlahSelesai = 3;
        $tahapAktif = 'Seluruh tahapan selesai';

        foreach ($tahapUtama as $index => $tahap) {
            $tahapUtama[$index]['status'] = 'completed';
            $tahapUtama[$index]['status_text'] = 'Selesai';
            $tahapUtama[$index]['status_icon'] = 'fa-check';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PERSENTASE PROGRESS
    |--------------------------------------------------------------------------
    | Perhitungan berdasarkan 3 tahap utama.
    */

    $progressPersen = round(($jumlahSelesai / 3) * 100);

    /*
    |--------------------------------------------------------------------------
    | STATUS DATA SKRIPSI
    |--------------------------------------------------------------------------
    */

    $skripsiAktif = !empty($skripsi) && $currentStep > 0;
    /*
|--------------------------------------------------------------------------
| DATA GRAFIK LINGKARAN US-69
|--------------------------------------------------------------------------
*/

$grafikTersedia = $skripsiAktif && count($progressDetail) === 9;

$jumlahSubTahapanSelesai = 0;
$jumlahSubTahapanBelumSelesai = 0;
$persentaseGrafik = 0;

if ($grafikTersedia) {
    $jumlahSubTahapanSelesai = count(array_filter(
        $progressDetail,
        fn($status) => (bool) $status
    ));

    $jumlahSubTahapanBelumSelesai = 9 - $jumlahSubTahapanSelesai;

    $persentaseGrafik = round(
        ($jumlahSubTahapanSelesai / 9) * 100
    );
}
?>


<style>
    /* =========================================================
       DASHBOARD MAHASISWA - US-68
       ========================================================= */

    .dashboard-progress-page {
        background: #f5f7fc;
        padding-bottom: 25px;
    }

    /* Header halaman */

    .dashboard-progress-page .dashboard-title {
        color: #17466e;
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .dashboard-progress-page .dashboard-description {
        color: #667385;
        font-size: 13px;
        margin-bottom: 0;
    }

    /* Informasi tahun akademik */

    .academic-info-box {
        background: #edf3ff;
        border-radius: 20px;
        padding: 10px 15px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }

    .academic-info-box .academic-icon {
        color: #285c91;
        font-size: 14px;
    }

    .academic-info-box .academic-label {
        color: #687991;
        display: block;
        font-size: 10px;
    }

    .academic-info-box .academic-value {
        color: #285c91;
        font-size: 11px;
        font-weight: 700;
    }

    /* Card utama */

    .dashboard-progress-card {
        background: #ffffff;
        border: none;
        border-radius: 15px;
        box-shadow: none;
    }

    .dashboard-progress-card > .card-body {
        padding: 24px;
    }

    /* Judul card */

    .dashboard-section-title {
        color: #193956;
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 0;
    }

    .dashboard-title-indicator {
        display: inline-block;
        width: 6px;
        height: 20px;
        background: #174d78;
        border-radius: 5px;
        margin-right: 9px;
        vertical-align: middle;
    }

    /* Badge tahap aktif */

    .dashboard-active-badge {
        display: inline-block;
        background: #e7f0ff;
        color: #285d94;
        border-radius: 20px;
        padding: 6px 12px;
        font-size: 10px;
        font-weight: 600;
    }

    .dashboard-active-badge .active-dot {
        font-size: 7px;
        margin-right: 5px;
    }

    /* Progress keseluruhan */

    .dashboard-progress-label {
        color: #193956;
        font-size: 12px;
        font-weight: 600;
    }

    .dashboard-progress-number {
        color: #17466e;
        font-size: 25px;
        font-weight: 700;
    }

    .dashboard-progress-number span {
        font-size: 13px;
        font-weight: 500;
    }

    .dashboard-progress-bar {
        height: 8px;
        background: #dce7fa;
        border-radius: 20px;
        overflow: hidden;
    }

    .dashboard-progress-bar .progress-bar {
        background: #174d78;
        border-radius: 20px;
        transition: width 0.4s ease;
    }

    .dashboard-progress-caption {
        color: #64748b;
        font-size: 10px;
    }

    /* Daftar tahap */

    .dashboard-stage-heading {
        color: #17466e;
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .dashboard-stage-subheading {
        color: #748094;
        font-size: 10px;
        margin-bottom: 15px;
    }

    /* Card setiap tahap */

    .dashboard-stage-card {
        background: #f5f8ff;
        border: 1px solid transparent;
        border-radius: 12px;
        padding: 17px 16px;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 10px;
        transition: 0.2s ease;
    }

    .dashboard-stage-card:last-child {
        margin-bottom: 0;
    }

    .dashboard-stage-card.stage-active {
        background: #f1f6ff;
        border-color: #d4e4fa;
    }

    .dashboard-stage-card.stage-completed {
        background: #f2f7fc;
    }

    .dashboard-stage-card.stage-pending {
        background: #f5f8ff;
    }

    /* Indikator checkbox tahap utama - mengikuti UI referensi */

    .dashboard-stage-icon {
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 12px;
        background: #dce9ff;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .dashboard-stage-icon .stage-checkbox {
        width: 26px;
        height: 26px;
        border: 2px solid #8da6c5;
        border-radius: 5px;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: center;
        color: transparent;
        font-size: 13px;
    }

    .stage-completed .dashboard-stage-icon {
        background: #dce9ff;
    }

    .stage-completed .dashboard-stage-icon .stage-checkbox {
        background: #17466e;
        border-color: #17466e;
        color: #ffffff;
    }

    .stage-active .dashboard-stage-icon .stage-checkbox {
        border-color: #285d94;
    }

    .stage-pending .dashboard-stage-icon .stage-checkbox {
        border-color: #8da6c5;
    }

    /* Teks tahap */

    .dashboard-stage-name {
        color: #17466e;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 4px;
    }

    .dashboard-stage-description {
        color: #667385;
        font-size: 10px;
        line-height: 1.6;
        margin-bottom: 0;
    }

    /* Status tahap */

    .dashboard-stage-status {
        font-size: 10px;
        font-weight: 600;
        white-space: nowrap;
        margin-left: auto;
    }

    .stage-completed .dashboard-stage-status {
        color: #26764d;
    }

    .stage-active .dashboard-stage-status {
        color: #285d94;
    }

    .stage-pending .dashboard-stage-status {
        color: #8592a5;
    }

    /* Peringatan jika belum ada data */

    .dashboard-no-data {
        border-radius: 10px;
        font-size: 12px;
    }

    /* Responsive */

    @media (max-width: 768px) {

        .dashboard-progress-page .dashboard-title {
            font-size: 21px;
        }

        .academic-info-box {
            margin-top: 15px;
        }

        .dashboard-progress-card > .card-body {
            padding: 18px;
        }

        .dashboard-active-badge {
            margin-top: 10px;
        }

        .dashboard-stage-card {
            padding: 14px;
            gap: 10px;
        }

        .dashboard-stage-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
        }

        .dashboard-stage-status {
            display: none;
        }
    }
</style>

<!-- =========================================================
     DASHBOARD MAHASISWA
     ========================================================= -->

<div class="dashboard-progress-page">

    <!-- HEADER -->

    <div class="row align-items-center mb-4">

        <div class="col-md-7">

            <h3 class="dashboard-title">
                Dasbor Mahasiswa
            </h3>

            <p class="dashboard-description">
                Pantau tahapan pengerjaan tugas akhir dan kelayakan sidang sarjana Anda.
            </p>

        </div>

        <div class="col-md-5 text-md-right">

            <div class="academic-info-box">

                <i class="fas fa-calendar-alt academic-icon"></i>

                <div class="text-left">

                    <span class="academic-label">
                        Tahun Akademik
                    </span>

                    <span class="academic-value">
                    <?= !empty($semesterAktif)
                        ? esc($semesterAktif['nama']) . ' (Aktif)'
                        : 'Belum ada semester aktif' ?>
                </span>

                </div>

            </div>

        </div>

    </div>

    <!-- CARD PROGRESS UTAMA -->

    <div class="card dashboard-progress-card mb-4">

        <div class="card-body">

            <!-- TITLE -->

            <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">

                <h5 class="dashboard-section-title">

                    <span class="dashboard-title-indicator"></span>

                    Status pengerjaan tugas akhir

                </h5>

                <span class="dashboard-active-badge">

                    <i class="fas fa-circle active-dot"></i>

                    Tahap Aktif: <?= esc($tahapAktif) ?>

                </span>

            </div>

            <!-- PROGRESS -->

            <div class="d-flex justify-content-between align-items-center mb-1">

                <span class="dashboard-progress-label">
                    Progres keseluruhan
                </span>

                <div class="dashboard-progress-number">

                    <?= (int) $progressPersen ?><span> %</span>

                </div>

            </div>

            <div class="progress dashboard-progress-bar mb-2">

                <div
                    class="progress-bar"
                    role="progressbar"
                    style="width: <?= (int) $progressPersen ?>%;"
                    aria-valuenow="<?= (int) $progressPersen ?>"
                    aria-valuemin="0"
                    aria-valuemax="100">
                </div>

            </div>

            <div class="d-flex justify-content-between flex-wrap dashboard-progress-caption">

                <span>

                    <i class="fas fa-flag mr-1"></i>

                    <?= (int) $jumlahSelesai ?> dari 3 tahapan selesai

                </span>

                <span>
                    Target Sidang: Periode Januari 2026
                </span>

            </div>

            <hr class="my-4">

            <!-- GRAFIK PROGRES US-69 -->

<div class="mb-4">
    <div class="card dashboard-progress-card">
        <div class="card-body">

            <h5 class="dashboard-section-title mb-3">
                <span class="dashboard-title-indicator"></span>
                Grafik Perkembangan Tugas Akhir
            </h5>

            <?php if ($grafikTersedia): ?>

                <div class="row align-items-center">

                    <div class="col-md-6 text-center">
                        <div style="max-width: 280px; margin: auto;">
                            <canvas id="grafikProgressTA"></canvas>
                        </div>
                    </div>

                    <div class="col-md-6 mt-3 mt-md-0">

                        <h6 class="font-weight-bold text-dark">
                            Ringkasan Progres
                        </h6>

                        <p class="text-muted small">
                            Perkembangan penyelesaian 9 sub-tahapan tugas akhir.
                        </p>

                        <div class="mb-3">
                            <span class="text-success font-weight-bold">
                                <?= $jumlahSubTahapanSelesai ?>
                            </span>
                            <span class="text-muted small">
                                Sub-tahapan selesai
                            </span>
                        </div>

                        <div class="mb-3">
                            <span class="text-secondary font-weight-bold">
                                <?= $jumlahSubTahapanBelumSelesai ?>
                            </span>
                            <span class="text-muted small">
                                Sub-tahapan belum selesai
                            </span>
                        </div>

                        <h4 class="font-weight-bold" style="color:#1C476C;">
                            <?= $persentaseGrafik ?>%
                        </h4>

                        <small class="text-muted">
                            Progres keseluruhan tugas akhir
                        </small>

                    </div>

                </div>

            <?php else: ?>

                <div class="text-center py-4">
                    <i class="fas fa-chart-pie fa-3x mb-3"
                       style="color:#aab7c4;"></i>

                    <p class="font-weight-bold text-secondary mb-1">
                        Grafik belum tersedia
                    </p>

                    <small class="text-muted">
                        Data progres tugas akhir belum lengkap untuk ditampilkan.
                    </small>
                </div>

            <?php endif; ?>

        </div>
    </div>
</div>

            <!-- DAFTAR PROGRESS -->

            <div class="mb-3">

                <h6 class="dashboard-stage-heading">
                    Daftar progres
                </h6>

                <p class="dashboard-stage-subheading">
                    Tahapan resmi yang harus diselesaikan untuk memenuhi syarat kelulusan.
                </p>

            </div>

            <!-- CARD TAHAPAN -->

            <?php foreach ($tahapUtama as $index => $tahap): ?>

                <div class="dashboard-stage-card stage-<?= esc($tahap['status']) ?>">

                    <!-- ICON -->

                    <div class="dashboard-stage-icon" aria-label="<?= esc($tahap['status_text']) ?>">

                        <span class="stage-checkbox" role="checkbox" aria-checked="<?= $tahap['status'] === 'completed' ? 'true' : 'false' ?>">
                            <?php if ($tahap['status'] === 'completed'): ?>
                                <i class="fas fa-check"></i>
                            <?php endif; ?>
                        </span>

                    </div>

                    <!-- DETAIL TAHAP -->

                    <div class="flex-grow-1">

                        <h6 class="dashboard-stage-name">

                            <?= ($index + 1) ?>.
                            <?= esc($tahap['nama']) ?>

                        </h6>

                        <p class="dashboard-stage-description">

                            <?= esc($tahap['deskripsi']) ?>

                        </p>

                    </div>

                    <!-- STATUS -->

                    <span class="dashboard-stage-status">

                        <?= esc($tahap['status_text']) ?>

                    </span>

                </div>

            <?php endforeach; ?>

            <!-- PERINGATAN DATA -->

            <?php if (!$skripsiAktif): ?>

                <div class="alert alert-warning dashboard-no-data mt-3 mb-0">

                    <i class="fas fa-exclamation-circle mr-1"></i>

                    Data skripsi aktif belum ditemukan. Silakan hubungi admin prodi.

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<script src="<?= base_url('assets/vendor/chart.js/Chart.min.js') ?>"></script>

<?php if ($grafikTersedia): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('grafikProgressTA');

    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',

        data: {
            labels: [
                'Tahapan Selesai',
                'Belum Selesai'
            ],

            datasets: [{
                data: [
                    <?= (int) $jumlahSubTahapanSelesai ?>,
                    <?= (int) $jumlahSubTahapanBelumSelesai ?>
                ],

                backgroundColor: [
                    '#1C476C',
                    '#E5EAF1'
                ],

                borderWidth: 0
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: true,
            cutoutPercentage: 72,

            legend: {
                display: false
            },

            tooltips: {
                callbacks: {
                    label: function (tooltipItem, data) {
                        const label = data.labels[tooltipItem.index];
                        const value = data.datasets[0].data[tooltipItem.index];

                        return label + ': ' + value + ' sub-tahapan';
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<?= $this->endSection(); ?>