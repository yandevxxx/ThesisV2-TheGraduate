
<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<?php
// Menentukan tab yang akan dibuka berdasarkan parameter URL.
$tabAktif = service('request')->getGet('tab') ?? 'berkas';

$daftarTab = [
    'berkas' => 'pane-berkas',
    'pengajuan-prasidang' => 'pane-pengajuan-prasidang',
    'jadwal-prasidang' => 'pane-jadwal-prasidang',
    'dokumen-persyaratan' => 'dokumenPersyaratanSidangAkhir',
    'pengajuan-sidang' => 'pane-pengajuan-sidang',
    'jadwal-sidang' => 'pane-jadwal-sidang',
];

if (!array_key_exists($tabAktif, $daftarTab)) {
    $tabAktif = 'berkas';
}
?>

<?php if (session()->getFlashdata("message")) : ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>
        <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>
        <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>
    </div>
<?php endif; ?>

<h1 class="h3 mb-3 text-gray-800">
    <?= esc($title ?? 'Kelola Tugas Akhir'); ?>
</h1>

<ul class="nav nav-tabs mb-3" id="skripsiTabs" role="tablist">

    <!-- TAB 1: BERKAS TUGAS AKHIR -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'berkas' ? 'active' : ''; ?>"
           id="tab-berkas"
           data-toggle="tab"
           href="#pane-berkas"
           role="tab"
           aria-controls="pane-berkas"
           aria-selected="<?= $tabAktif === 'berkas' ? 'true' : 'false'; ?>">
            Berkas Tugas Akhir
        </a>
    </li>

    <!-- TAB 2: PENGAJUAN SEMINAR PRASIDANG -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'pengajuan-prasidang' ? 'active' : ''; ?>"
           id="tab-pengajuan-prasidang"
           data-toggle="tab"
           href="#pane-pengajuan-prasidang"
           role="tab"
           aria-controls="pane-pengajuan-prasidang"
           aria-selected="<?= $tabAktif === 'pengajuan-prasidang' ? 'true' : 'false'; ?>">
            Pengajuan Seminar Prasidang
        </a>
    </li>

    <!-- TAB 3: JADWAL SEMINAR PRASIDANG -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'jadwal-prasidang' ? 'active' : ''; ?>"
           id="tab-jadwal-prasidang"
           data-toggle="tab"
           href="#pane-jadwal-prasidang"
           role="tab"
           aria-controls="pane-jadwal-prasidang"
           aria-selected="<?= $tabAktif === 'jadwal-prasidang' ? 'true' : 'false'; ?>">
            Jadwal Seminar Prasidang
        </a>
    </li>

    <!-- TAB 4: DOKUMEN PERSYARATAN SIDANG AKHIR -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'dokumen-persyaratan' ? 'active' : ''; ?>"
           id="tab-dokumen-persyaratan"
           data-toggle="tab"
           href="#dokumenPersyaratanSidangAkhir"
           role="tab"
           aria-controls="dokumenPersyaratanSidangAkhir"
           aria-selected="<?= $tabAktif === 'dokumen-persyaratan' ? 'true' : 'false'; ?>">
            Dokumen Persyaratan Sidang Akhir
        </a>
    </li>

    <!-- TAB 5: PENGAJUAN SIDANG AKHIR -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'pengajuan-sidang' ? 'active' : ''; ?>"
           id="tab-pengajuan-sidang"
           data-toggle="tab"
           href="#pane-pengajuan-sidang"
           role="tab"
           aria-controls="pane-pengajuan-sidang"
           aria-selected="<?= $tabAktif === 'pengajuan-sidang' ? 'true' : 'false'; ?>">
            Pengajuan Sidang Akhir
        </a>
    </li>

    <!-- TAB 6: JADWAL SIDANG AKHIR -->
    <li class="nav-item">
        <a class="nav-link <?= $tabAktif === 'jadwal-sidang' ? 'active' : ''; ?>"
           id="tab-jadwal-sidang"
           data-toggle="tab"
           href="#pane-jadwal-sidang"
           role="tab"
           aria-controls="pane-jadwal-sidang"
           aria-selected="<?= $tabAktif === 'jadwal-sidang' ? 'true' : 'false'; ?>">
            Jadwal Sidang Akhir
        </a>
    </li>

</ul>

<div class="tab-content" id="skripsiTabContent">

    <!-- TAB 1: BERKAS TUGAS AKHIR -->
    <div class="tab-pane fade <?= $tabAktif === 'berkas' ? 'show active' : ''; ?>"
         id="pane-berkas"
         role="tabpanel"
         aria-labelledby="tab-berkas">

        <?= view(
            'mahasiswa/Partials/berkas_skripsi',
            $dataBerkasSkripsi
        ); ?>

    </div>

    <!-- TAB 2: PENGAJUAN SEMINAR PRASIDANG -->
    <div class="tab-pane fade <?= $tabAktif === 'pengajuan-prasidang' ? 'show active' : ''; ?>"
         id="pane-pengajuan-prasidang"
         role="tabpanel"
         aria-labelledby="tab-pengajuan-prasidang">

        <?= view(
            'mahasiswa/Partials/pengajuan_pra_sidang',
            $dataPengajuanPraSidang
        ); ?>

    </div>

    <!-- TAB 3: JADWAL SEMINAR PRASIDANG -->
    <div class="tab-pane fade <?= $tabAktif === 'jadwal-prasidang' ? 'show active' : ''; ?>"
         id="pane-jadwal-prasidang"
         role="tabpanel"
         aria-labelledby="tab-jadwal-prasidang">

        <?= view(
            'mahasiswa/Partials/jadwal_seminar_prasidang',
            $dataJadwalSeminar
        ); ?>

    </div>

    <!-- TAB 4: DOKUMEN PERSYARATAN SIDANG AKHIR -->
    <div class="tab-pane fade <?= $tabAktif === 'dokumen-persyaratan' ? 'show active' : ''; ?>"
         id="dokumenPersyaratanSidangAkhir"
         role="tabpanel"
         aria-labelledby="tab-dokumen-persyaratan">

        <?= view('mahasiswa/Partials/dokumen_persyaratan_sidang_akhir', [
            'daftarPersyaratan' => $daftarPersyaratan ?? [],
            'verifikasiBerkasFisik' => $verifikasiBerkasFisik ?? null,
            'detailVerifikasiBerkasFisik' => $detailVerifikasiBerkasFisik ?? [],
        ]); ?>

    </div>

    <!-- TAB 5: PENGAJUAN SIDANG AKHIR -->
    <div class="tab-pane fade <?= $tabAktif === 'pengajuan-sidang' ? 'show active' : ''; ?>"
         id="pane-pengajuan-sidang"
         role="tabpanel"
         aria-labelledby="tab-pengajuan-sidang">

        <?= view(
            'mahasiswa/Partials/pengajuan_sidang_skripsi',
            $dataPengajuanSidang
        ); ?>

    </div>

    <!-- TAB 6: JADWAL SIDANG AKHIR -->
    <div class="tab-pane fade <?= $tabAktif === 'jadwal-sidang' ? 'show active' : ''; ?>"
         id="pane-jadwal-sidang"
         role="tabpanel"
         aria-labelledby="tab-jadwal-sidang">

        <?= view(
            'mahasiswa/Partials/jadwal_sidang_skripsi',
            $dataJadwalSidang
        ); ?>

    </div>

</div>

<?= $this->endSection(); ?>


<?= $this->section("scripts"); ?>

<!-- JavaScript Berkas Skripsi -->
<script src="<?= base_url("assets/js/mahasiswa/skripsi.js"); ?>"></script>
<script src="<?= base_url("assets/js/mahasiswa/judul-uppercase.js"); ?>"></script>

<!-- JavaScript Pengajuan Seminar Prasidang -->
<script src="<?= base_url("assets/js/mahasiswa/pengajuanPraSidang.js"); ?>"></script>

<!-- JavaScript Jadwal Seminar Prasidang -->
<script src="<?= base_url("assets/js/mahasiswa/seminarPrasidang.js"); ?>"></script>

<!-- JavaScript Pengajuan Sidang Skripsi -->
<script src="<?= base_url("assets/js/mahasiswa/pengajuanSidangSkripsi.js"); ?>"></script>

<!-- JavaScript Jadwal Sidang Skripsi -->
<script src="<?= base_url("assets/js/mahasiswa/sidangSkripsi.js"); ?>"></script>

<script>
    // Tutup panduan ketika modal pengajuan sidang dibuka.
    $('#modalPengajuanSidang').on('show.bs.modal', function () {
        $('#panduanSidang').collapse('hide');
    });
</script>

<?= $this->endSection(); ?>
