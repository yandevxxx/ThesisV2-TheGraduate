<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<div id="dosenDashboardData"
     data-sempro="<?= (int) ($statistik['sempro'] ?? 0) ?>"
     data-prasidang="<?= (int) ($statistik['prasidang'] ?? 0) ?>"
     data-sidang="<?= (int) ($statistik['sidang'] ?? 0) ?>"
     hidden></div>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dashboard Beban Kerja</h1>
</div>

<div class="row">

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Bimbingan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $statistik['total'] ?> Mahasiswa</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Seminar Proposal</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $statistik['sempro'] ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Seminar Prasidang</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $statistik['prasidang'] ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Sidang Skripsi</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $statistik['sidang'] ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">

    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Sebaran Bimbingan (Pie Chart)</h6>
            </div>
            <div class="card-body">
                <div class="chart-pie pt-4 pb-2">
                    <canvas id="myPieChart"></canvas>
                </div>
                <div class="mt-4 text-center small">
                    <?php 
                        // Hitung Persentase di PHP agar aman
                        $total = $statistik['total'];
                        $perSempro = $total > 0 ? round(($statistik['sempro'] / $total) * 100, 1) : 0;
                        $perPrasidang = $total > 0 ? round(($statistik['prasidang'] / $total) * 100, 1) : 0;
                        $perSidang = $total > 0 ? round(($statistik['sidang'] / $total) * 100, 1) : 0;
                    ?>
                    
                    <span class="mr-2">
                        <i class="fas fa-circle text-info"></i> Sempro (<?= $perSempro ?>%)
                    </span>
                    <span class="mr-2">
                        <i class="fas fa-circle text-warning"></i> Prasidang (<?= $perPrasidang ?>%)
                    </span>
                    <span class="mr-2">
                        <i class="fas fa-circle text-success"></i> Sidang (<?= $perSidang ?>%)
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Status Mahasiswa (Column Chart)</h6>
            </div>
            <div class="card-body">
                <div class="chart-bar">
                    <canvas id="myBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>
<script src="<?= base_url('assets/js/dosen/dashboard.js') ?>"></script>
<?= $this->endSection(); ?>