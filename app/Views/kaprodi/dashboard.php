
<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<style>
    /* ===== DASHBOARD KAPRODI ===== */
    .dashboard-title {
        color: #1e4e79;
        font-weight: 600;
    }

    .stat-card {
        background: #fff;
        border-radius: 8px;
        border: none;
        box-shadow: 0 2px 5px rgba(0,0,0,.10);
        height: 100%;
        transition: transform .2s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
    }

    .stat-card-primary {
        border-left: 4px solid #4e73df;
    }

    .stat-card-success {
        border-left: 4px solid #1cc88a;
    }

    .stat-card-warning {
        border-left: 4px solid #f6c23e;
    }

    .stat-card-info {
        border-left: 4px solid #36b9cc;
    }

    .stat-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 8px;
    }

    .stat-number {
        font-size: 27px;
        font-weight: 600;
        color: #5a5c69;
        line-height: 1.2;
    }

    .stat-description {
        font-size: 12px;
        font-weight: 600;
        margin-top: 8px;
    }

    .stat-icon {
        width: 62px;
        height: 62px;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .stat-icon i {
        font-size: 21px;
    }

    .stat-icon-primary {
        background: #eef2ff;
        color: #4e73df;
    }

    .stat-icon-success {
        background: #e5fff5;
        color: #1cc88a;
    }

    .stat-icon-warning {
        background: #fff8e5;
        color: #f6c23e;
    }

    .stat-icon-info {
        background: #e6faff;
        color: #36b9cc;
    }

    /* ===== CARD STATUS TA ===== */
    .section-card {
        border: none;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        overflow: hidden;
    }

    .section-card-header {
        background: #fff;
        border-bottom: 1px solid #e3e6f0;
        padding: 16px 22px;
    }

    .section-card-title {
        font-weight: 700;
        color: #1e4e79;
        margin: 0;
        font-size: 16px;
    }

    .section-title-accent {
        border-left: 4px solid #1e4e79;
        padding-left: 12px;
    }

    .status-tab {
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        padding: 8px 12px;
        margin-right: 6px;
        margin-bottom: 8px;
        transition: .2s;
    }

    .status-tab.active {
        background: #4e73df;
        color: #fff;
        border-color: #4e73df;
    }

    .status-tab:not(.active) {
        background: #f8f9fc;
        color: #858796;
        border: 1px solid #e3e6f0;
    }

    .status-tab:not(.active):hover {
        background: #eaecf4;
    }

    .status-table thead th {
        background: #f8f9fc;
        color: #5a5c69;
        font-size: 13px;
        font-weight: 700;
        vertical-align: middle;
        padding: 12px;
    }

    .status-table tbody td {
        font-size: 13px;
        vertical-align: middle;
        padding: 10px 12px;
    }

    .status-empty {
        color: #858796;
        text-align: center;
        padding: 35px 15px !important;
    }

    /* ===== CHART ===== */
    .chart-container-pie {
        position: relative;
        height: 360px;
        width: 100%;
        max-width: 420px;
        margin: 0 auto;
    }

    .chart-container-bar {
        position: relative;
        height: 260px;
        width: 100%;
    }

    .chart-card {
        border: none;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        height: 100%;
    }

    .chart-card-header {
        background: #fff;
        border-bottom: 1px solid #e3e6f0;
        padding: 14px 18px;
    }

    .chart-card-title {
        font-size: 14px;
        font-weight: 700;
        color: #1e4e79;
        margin: 0;
    }

    @media (max-width: 767px) {
        .stat-number {
            font-size: 24px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
        }

        .chart-container-pie {
            height: 280px;
        }

        .chart-container-bar {
            height: 230px;
        }
    }
    /* Scroll daftar mahasiswa */
    .status-table-wrapper {
        max-height: 450px;
        overflow-y: auto;
        overflow-x: auto;
    }

    /* Header tabel tetap terlihat saat scroll */
    .status-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
    }

    .summary-status-table {
    font-size: 12px;
    margin-top: 15px;
}

.summary-status-table th {
    background: #f8f9fc;
    color: #495057;
    font-weight: 700;
    padding: 9px;
}

.summary-status-table td {
    padding: 9px;
    vertical-align: middle;
}

.summary-status-table .color-indicator {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    margin-right: 7px;
}

.summary-status-table tfoot {
    background: #f8f9fc;
    font-weight: 700;
}
</style>

<div class="container-fluid">

    <!-- ===== HEADER ===== -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 dashboard-title"><?= $title; ?></h1>

        <form action="" method="get" class="form-inline">
            <label class="mr-2 text-gray-800">
                Pilih Tahun Akademik:
            </label>

            <select name="filter_semester"
                    class="form-control custom-select shadow-sm"
                    onchange="this.form.submit()">

                <?php if (!empty($list_semester)) : ?>
                    <?php foreach ($list_semester as $sem) : ?>
                        <option value="<?= $sem['kode'] ?>"
                            <?= ($selected_semester == $sem['kode']) ? 'selected' : '' ?>>
                            <?= $sem['nama'] ?>
                        </option>
                    <?php endforeach; ?>
                <?php else : ?>
                    <option value="">Data Semester Tidak Ditemukan</option>
                <?php endif; ?>

            </select>
        </form>
    </div>


    <!-- ===== 4 KARTU STATISTIK ===== -->
    <div class="row mb-4">

        <!-- TOTAL MAHASISWA TA -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stat-card stat-card-primary">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center justify-content-between">

                        <div>
                            <div class="stat-label text-primary">
                                Total Mahasiswa TA
                            </div>

                            <div class="stat-number">
                                <?= $total_mahasiswa_ta ?>
                            </div>
                        </div>

                        <div class="stat-icon stat-icon-primary">
                            <i class="fas fa-graduation-cap"></i>
                        </div>

                    </div>
                </div>
            </div>
        </div>


        <!-- MAHASISWA LULUS -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stat-card stat-card-success">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center justify-content-between">

                        <div>
                            <div class="stat-label text-success">
                                Mahasiswa Lulus
                            </div>

                            <div class="stat-number">
                                <?= $total_lulus ?>
                            </div>

                            <div class="stat-description text-success">
                                <?= $persentase_lulus ?>% dari total mahasiswa
                            </div>
                        </div>

                        <div class="stat-icon stat-icon-success">
                            <i class="fas fa-check-circle"></i>
                        </div>

                    </div>
                </div>
            </div>
        </div>


        <!-- MAHASISWA BELUM LULUS -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stat-card stat-card-warning">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center justify-content-between">

                        <div>
                            <div class="stat-label text-warning">
                                Mahasiswa Belum Lulus
                            </div>

                            <div class="stat-number">
                                <?= $total_belum_lulus ?>
                            </div>

                            <div class="stat-description text-warning">
                                <?= $persentase_belum_lulus ?>% dari total mahasiswa
                            </div>
                        </div>

                        <div class="stat-icon stat-icon-warning">
                            <i class="fas fa-clock"></i>
                        </div>

                    </div>
                </div>
            </div>
        </div>


        <!-- TOTAL DOSEN -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="stat-card stat-card-info">
                <div class="card-body py-3">
                    <div class="d-flex align-items-center justify-content-between">

                        <div>
                            <div class="stat-label text-info">
                                Total Dosen
                            </div>

                            <div class="stat-number">
                                <?= $total_dosen ?>
                            </div>
                        </div>

                        <div class="stat-icon stat-icon-info">
                            <i class="fas fa-users"></i>
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>


    <!-- ===== STATUS TUGAS AKHIR MAHASISWA ===== -->
    <?php
        $total_data = $pie_sempro + $pie_prasidang + $pie_sidang;

        $p_sempro = $total_data > 0
            ? round(($pie_sempro / $total_data) * 100, 1)
            : 0;

        $p_prasidang = $total_data > 0
            ? round(($pie_prasidang / $total_data) * 100, 1)
            : 0;

        $p_sidang = $total_data > 0
            ? round(($pie_sidang / $total_data) * 100, 1)
            : 0;
    ?>

    <div class="row mb-4">
        <div class="col-12">

            <div class="card section-card">

                <!-- HEADER STATUS -->
                <div class="section-card-header">
                    <h6 class="section-card-title">
                        <span class="section-title-accent">
                            Status Tugas Akhir Mahasiswa
                        </span>
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row align-items-center">

                        <!-- DONUT CHART -->
                        <div class="col-lg-5 col-md-5 mb-4 mb-md-0">

                            <div class="chart-container-pie">
                                <canvas id="myPieChart"></canvas>
                            </div>

                            <div class="table-responsive mt-3">
    <table class="table table-bordered summary-status-table mb-0">
        <thead>
            <tr>
                <th>Status</th>
                <th class="text-center">Jumlah</th>
                <th class="text-center">Persentase</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>
                    <span class="color-indicator"
                          style="background:#4e73df;"></span>
                    Seminar Proposal
                </td>
                <td class="text-center">
                    <?= $pie_sempro ?>
                </td>
                <td class="text-center">
                    <?= number_format($p_sempro, 1) ?>%
                </td>
            </tr>

            <tr>
                <td>
                    <span class="color-indicator"
                          style="background:#f6c23e;"></span>
                    Seminar Pra-Sidang
                </td>
                <td class="text-center">
                    <?= $pie_prasidang ?>
                </td>
                <td class="text-center">
                    <?= number_format($p_prasidang, 1) ?>%
                </td>
            </tr>

            <tr>
                <td>
                    <span class="color-indicator"
                          style="background:#1cc88a;"></span>
                    Sidang Skripsi
                </td>
                <td class="text-center">
                    <?= $pie_sidang ?>
                </td>
                <td class="text-center">
                    <?= number_format($p_sidang, 1) ?>%
                </td>
            </tr>
        </tbody>

        <tfoot>
            <tr>
                <td>Total</td>
                <td class="text-center">
                    <?= $total_data ?>
                </td>
                <td class="text-center">
                    <?= $total_data > 0 ? '100,0%' : '0,0%' ?>
                </td>
            </tr>
        </tfoot>
    </table>
                            </div>

                        </div>

                        <!-- TAB & TABEL -->
                        <div class="col-lg-7 col-md-7">

                            <!-- TABS -->
                            <div class="mb-3">

                                <button type="button"
                                    class="btn status-tab active"
                                    data-status="sempro"
                                    data-count="<?= $pie_sempro ?>">
                                    <i class="fas fa-file-alt mr-1"></i>
                                    Seminar Proposal (<?= $pie_sempro ?>)
                                </button>

                                <button type="button"
                                    class="btn status-tab"
                                    data-status="prasidang"
                                    data-count="<?= $pie_prasidang ?>">
                                    <i class="fas fa-comments mr-1"></i>
                                    Seminar Pra-Sidang (<?= $pie_prasidang ?>)
                                </button>

                                <button type="button"
                                    class="btn status-tab"
                                    data-status="sidang"
                                    data-count="<?= $pie_sidang ?>">
                                    <i class="fas fa-graduation-cap mr-1"></i>
                                    Sidang Skripsi (<?= $pie_sidang ?>)
                                </button>

                            </div>


                            <!-- TABEL MAHASISWA -->
                            <div class="table-responsive status-table-wrapper">
                                <table class="table table-bordered status-table mb-0">

                                    <thead>
                                        <tr>
                                            <th width="8%" class="text-center">No.</th>
                                            <th width="25%">NPM</th>
                                            <th>Nama Mahasiswa</th>
                                        </tr>
                                    </thead>

                                    <tbody id="statusTableBody">

                                        <tr>
                                            <td colspan="3" class="status-empty">
                                                <i class="fas fa-info-circle fa-2x mb-2 d-block"></i>
                                                <span id="statusEmptyText">
                                                    Data mahasiswa Seminar Proposal belum tersedia.
                                                </span>
                                            </td>
                                        </tr>

                                    </tbody>

                                </table>
                            </div>

                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- ===== GRAFIK BEBAN DOSEN BARIS 1 ===== -->
    <div class="row mb-2">

        <!-- BEBAN PEMBIMBING -->
        <div class="col-xl-6 col-lg-6 mb-4">
            <div class="card chart-card">

                <div class="chart-card-header">
                    <h6 class="chart-card-title">
                        Beban Pembimbing
                    </h6>
                </div>

                <div class="card-body">
                    <div class="chart-container-bar">
                        <canvas id="barPembimbing"></canvas>
                    </div>
                </div>

            </div>
        </div>


        <!-- BEBAN REVIEWER SEMPRO -->
        <div class="col-xl-6 col-lg-6 mb-4">
            <div class="card chart-card">

                <div class="chart-card-header">
                    <h6 class="chart-card-title">
                        Beban Reviewer Sempro
                    </h6>
                </div>

                <div class="card-body">
                    <div class="chart-container-bar">
                        <canvas id="barSempro"></canvas>
                    </div>
                </div>

            </div>
        </div>

    </div>


    <!-- ===== GRAFIK BEBAN DOSEN BARIS 2 ===== -->
    <div class="row mb-2">

        <!-- BEBAN REVIEWER PRASIDANG -->
        <div class="col-xl-6 col-lg-6 mb-4">
            <div class="card chart-card">

                <div class="chart-card-header">
                    <h6 class="chart-card-title">
                        Beban Reviewer Pra-Sidang
                    </h6>
                </div>

                <div class="card-body">
                    <div class="chart-container-bar">
                        <canvas id="barPra"></canvas>
                    </div>
                </div>

            </div>
        </div>


        <!-- BEBAN PENGUJI SIDANG AKHIR -->
        <div class="col-xl-6 col-lg-6 mb-4">
            <div class="card chart-card">

                <div class="chart-card-header">
                    <h6 class="chart-card-title">
                        Beban Penguji Sidang Akhir
                    </h6>
                </div>

                <div class="card-body">
                    <div class="chart-container-bar">
                        <canvas id="barSidang"></canvas>
                    </div>
                </div>

            </div>
        </div>

    </div>

</div>


<!-- ===== CHART JS ===== -->
<script src="<?= base_url('assets/vendor/chart.js/Chart.min.js'); ?>"></script>

<script>
   
// ==========================================
// 1. DONUT CHART STATUS TUGAS AKHIR
// ==========================================

// Plugin untuk menampilkan persentase di dalam diagram

Chart.plugins.register({
    afterDatasetsDraw: function(chart) {
        const ctx = chart.chart.ctx;
        const data = chart.data.datasets[0].data.map(Number);
        const total = data.reduce((sum, value) => sum + value, 0);

        if (total <= 0) return;

        const meta = chart.getDatasetMeta(0);

        meta.data.forEach(function(arc, index) {
            const jumlah = data[index];
            if (jumlah <= 0) return;

            const persentase = (jumlah / total) * 100;
            const model = arc._model;
            const sudutTengah = (model.startAngle + model.endAngle) / 2;
            const teks = persentase.toFixed(1) + '%';

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#ffffff';
            ctx.strokeStyle = 'rgba(0, 0, 0, 0.30)';
            ctx.lineJoin = 'round';

            if (persentase >= 6) {
                // Kategori besar: label berada di tengah ketebalan irisan.
                const radiusLabel = (model.innerRadius + model.outerRadius) / 2;
                const x = model.x + Math.cos(sudutTengah) * radiusLabel;
                const y = model.y + Math.sin(sudutTengah) * radiusLabel;

                ctx.font = 'bold 14px Arial';
                ctx.lineWidth = 2;
                ctx.strokeText(teks, x, y);
                ctx.fillText(teks, x, y);
            } else {
                // Kategori kecil: label tetap di dalam irisan, dekat tepi luar.
                // Ukuran kecil dan arah tangensial membantu label muat pada irisan tipis.
                const radiusLabel = model.outerRadius - 9;
                const x = model.x + Math.cos(sudutTengah) * radiusLabel;
                const y = model.y + Math.sin(sudutTengah) * radiusLabel;

                ctx.translate(x, y);
                ctx.rotate(sudutTengah + Math.PI / 2);
                ctx.font = 'bold 9px Arial';
                ctx.lineWidth = 1.5;
                ctx.strokeText(teks, 0, 0);
                ctx.fillText(teks, 0, 0);
            }

            ctx.restore();
        });
    }
});


var ctxPie = document.getElementById("myPieChart");

var myPieChart = new Chart(ctxPie, {
    type: 'doughnut',

    data: {
        labels: [
            "Seminar Proposal",
            "Seminar Pra-Sidang",
            "Sidang Skripsi"
        ],

        datasets: [{
            data: [
                <?= (int) $pie_sempro ?>,
                <?= (int) $pie_prasidang ?>,
                <?= (int) $pie_sidang ?>
            ],

            backgroundColor: [
                '#4e73df',
                '#f6c23e',
                '#1cc88a'
            ],

            hoverBackgroundColor: [
                '#2e59d9',
                '#dda20a',
                '#17a673'
            ],

            hoverBorderColor: "rgba(234, 236, 244, 1)"
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        tooltips: {
            backgroundColor: "rgb(255,255,255)",
            bodyFontColor: "#858796",
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: true,
            caretPadding: 10
        },

        legend: {
            display: false
        },

        cutoutPercentage: 45
    }
});



    // ==========================================
    // 2. TAB STATUS MAHASISWA
    // ==========================================
    const daftarMahasiswa = {
            sempro: <?= json_encode($mahasiswa_sempro ?? []) ?>,
            prasidang: <?= json_encode($mahasiswa_prasidang ?? []) ?>,
            sidang: <?= json_encode($mahasiswa_sidang ?? []) ?>
        };
    const statusTabs = document.querySelectorAll('.status-tab');
const statusTableBody = document.getElementById('statusTableBody');

const namaStatus = {
    sempro: 'Seminar Proposal',
    prasidang: 'Seminar Pra-Sidang',
    sidang: 'Sidang Skripsi'
};

function tampilkanMahasiswa(status) {
    const data = daftarMahasiswa[status] || [];

    statusTableBody.innerHTML = '';

    if (data.length === 0) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');

        cell.colSpan = 3;
        cell.className = 'status-empty';
        cell.innerHTML = `
            <i class="fas fa-info-circle fa-2x mb-2 d-block"></i>
        `;

        const pesan = document.createElement('span');
        pesan.textContent =
            'Data mahasiswa ' + namaStatus[status] + ' belum tersedia.';

        cell.appendChild(pesan);
        row.appendChild(cell);
        statusTableBody.appendChild(row);

        return;
    }

    data.forEach(function(mahasiswa, index) {
        const row = document.createElement('tr');

        const no = document.createElement('td');
        no.className = 'text-center';
        no.textContent = index + 1;

        const npm = document.createElement('td');
        npm.textContent = mahasiswa.npm;

        const nama = document.createElement('td');
        nama.textContent = mahasiswa.nama;

        row.appendChild(no);
        row.appendChild(npm);
        row.appendChild(nama);

        statusTableBody.appendChild(row);
    });
}

statusTabs.forEach(function(tab) {
    tab.addEventListener('click', function() {
        statusTabs.forEach(function(item) {
            item.classList.remove('active');
        });

        this.classList.add('active');

        tampilkanMahasiswa(this.dataset.status);
    });
});

// Tampilkan data Seminar Proposal saat dashboard pertama kali dibuka
tampilkanMahasiswa('sempro');


    // ==========================================
    // 3. PALET WARNA BAR CHART
    // ==========================================

    const palette = [
        '#4e73df',
        '#1cc88a',
        '#36b9cc',
        '#f6c23e',
        '#e74a3b',
        '#858796',
        '#5a5c69',
        '#6610f2',
        '#e83e8c',
        '#fd7e14',
        '#20c9a6',
        '#d63384',
        '#6f42c1',
        '#0d6efd',
        '#198754'
    ];


    function getColors(dataCount) {
        let colors = [];

        for (let i = 0; i < dataCount; i++) {
            colors.push(palette[i % palette.length]);
        }

        return colors;
    }


    // ==========================================
    // 4. FUNGSI MEMBUAT BAR CHART
    // ==========================================

    function buatBarChart(idCanvas, labels, data, judulTooltip) {

        const canvas = document.getElementById(idCanvas);

        if (!canvas) {
            return;
        }

        if (labels.length === 0) {

            canvas.parentElement.innerHTML = `
                <div class="d-flex align-items-center justify-content-center h-100">
                    <div class="text-center text-muted">
                        <i class="fas fa-chart-bar fa-2x mb-2"></i>
                        <p class="mb-0">Belum ada data.</p>
                    </div>
                </div>
            `;

            return;
        }

        let dynamicColors = getColors(labels.length);

        new Chart(canvas, {
            type: 'bar',

            data: {
                labels: labels,

                datasets: [{
                    label: judulTooltip,
                    backgroundColor: dynamicColors,
                    hoverBackgroundColor: dynamicColors,
                    borderColor: dynamicColors,
                    data: data,
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        left: 10,
                        right: 15,
                        top: 15,
                        bottom: 0
                    }
                },

                scales: {
                    xAxes: [{
                        gridLines: {
                            display: false,
                            drawBorder: false
                        },

                        maxBarThickness: 35
                    }],

                    yAxes: [{
                        ticks: {
                            min: 0,
                            padding: 10,
                            stepSize: 1,
                            beginAtZero: true
                        },

                        gridLines: {
                            color: "rgb(234, 236, 244)",
                            drawBorder: false,
                            borderDash: [2]
                        }
                    }]
                },

                legend: {
                    display: false
                },

                tooltips: {
                    callbacks: {
                        label: function(tooltipItem, chart) {
                            return judulTooltip + ': ' + tooltipItem.yLabel;
                        }
                    }
                }
            }
        });
    }


    // ==========================================
    // 5. EKSEKUSI BAR CHART
    // ==========================================

    buatBarChart(
        "barPembimbing",
        <?= $lbl_pembimbing ?>,
        <?= $val_pembimbing ?>.map(Number),
        "Jml Bimbingan"
    );

    buatBarChart(
        "barSempro",
        <?= $lbl_sempro ?>,
        <?= $val_sempro ?>.map(Number),
        "Jml Menguji"
    );

    buatBarChart(
        "barPra",
        <?= $lbl_pra ?>,
        <?= $val_pra ?>.map(Number),
        "Jml Menguji"
    );

    buatBarChart(
        "barSidang",
        <?= $lbl_sidang ?>,
        <?= $val_sidang ?>.map(Number),
        "Jml Menguji"
    );

</script>

<?= $this->endSection(); ?>