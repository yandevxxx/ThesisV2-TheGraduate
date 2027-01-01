<?php // Sidebar role admin & tendik (sisi "The Graduate") ?>

<?php
$sidebarUser  = session()->get('user_session') ?: [];
$sidebarRoles = isset($sidebarUser['roles']) && is_array($sidebarUser['roles']) ? $sidebarUser['roles'] : [];
$showSkYudisium = \App\Libraries\AccessControl::hasAnyRole($sidebarRoles, ['tendik', 'staf', 'admin']);
?>

<!-- Sidebar -->

<ul class="navbar-nav sidebar sidebar-dark accordion" id="accordionSidebar" style="background-color: #1C476C;">

    <!-- Sidebar - Brand -->

    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url('graduate/index') ?>">

        <div class="sidebar-brand-icon">

            <img src="<?= base_url("assets/img/skripsi.png") ?>" alt="Logo" style="height: 3.5rem">

        </div>

        <div class="sidebar-brand-text mx-3">THE GRADUATE</div>

    </a>

    <!-- Divider -->

    <hr class="sidebar-divider">

    <div class="sidebar-heading">
        Beranda
    </div>

    <li class="nav-item <?= (uri_string() === 'graduate/index' || uri_string() === 'graduate') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url("graduate/index") ?>">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dasbor</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <div class="sidebar-heading">
        The Graduate
    </div>

    <li class="nav-item <?= (uri_string() === 'graduate/semester') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/semester') ?>">
            <i class="fas fa-fw fa-calendar-alt"></i>
            <span>Semester</span>
        </a>
    </li>

    <?php
    $tracerUri   = uri_string();
    $tracerItems = [
        [
            'menu'  => 'pertanyaan_tracer_studi',
            'path'  => 'graduate/pertanyaan_tracer_studi',
            'label' => 'Pertanyaan Tracer Study',
        ],
        [
            'menu'  => 'bank_pertanyaan_tracer_studi',
            'path'  => 'graduate/bank_pertanyaan_tracer_studi',
            'label' => 'Bank Pertanyaan',
        ],
        [
            'menu'  => 'kategori_tracer_studi',
            'path'  => 'graduate/kategori_tracer_studi',
            'label' => 'Kategori Pertanyaan',
        ],
        [
            'menu'  => 'tracer_studi_pantau',
            'path'  => 'graduate/tracer_studi_pantau',
            'label' => 'Pantau Tracer Study',
        ],
        [
            'menu'  => 'tracer_studi_lanjutan',
            'path'  => 'graduate/tracer_studi_lanjutan',
            'label' => 'Tracer Study Lanjutan',
        ],
    ];
    $visibleTracerItems = array_values(array_filter(
        $tracerItems,
        static fn (array $item): bool => \App\Libraries\AccessControl::menuVisible($item['menu'], $sidebarRoles)
    ));
    $tracerOpen = false;
    foreach ($visibleTracerItems as $item) {
        if (str_starts_with($tracerUri, $item['path'])) {
            $tracerOpen = true;
            break;
        }
    }
    ?>
    <?php if ($visibleTracerItems !== []) : ?>
    <li class="nav-item <?= $tracerOpen ? 'active' : '' ?>">
        <a class="nav-link py-2 <?= $tracerOpen ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseTracerStudy" aria-expanded="<?= $tracerOpen ? 'true' : 'false' ?>" aria-controls="collapseTracerStudy">
            <i class="fas fa-fw fa-clipboard-list"></i>
            <span>Tracer Study</span>
        </a>
        <div id="collapseTracerStudy" class="collapse <?= $tracerOpen ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <?php foreach ($visibleTracerItems as $item) : ?>
                <a class="collapse-item <?= str_starts_with($tracerUri, $item['path']) ? 'active' : '' ?>" href="<?= base_url($item['path']) ?>"><?= esc($item['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </li>
    <?php endif; ?>

    <?php
    $uri = uri_string();
    $sklOpen = ($uri === 'graduate/skl' || $uri === 'graduate/skl_kelola' || $uri === 'graduate/skl_mahasiswa' || $uri === 'graduate/sklKelola' || $uri === 'graduate/sklMahasiswa');
    $isSklKelola = ($uri === 'graduate/skl_kelola' || $uri === 'graduate/sklKelola' || ($uri === 'graduate/skl' && ($tabParam ?? '') === 'kelola'));
    $isSklMahasiswa = ($uri === 'graduate/skl_mahasiswa' || $uri === 'graduate/sklMahasiswa' || ($uri === 'graduate/skl' && ($tabParam ?? '') !== 'kelola'));
    ?>
    <li class="nav-item <?= $sklOpen ? 'active' : '' ?>">
        <a class="nav-link py-2 <?= $sklOpen ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseSkl" aria-expanded="<?= $sklOpen ? 'true' : 'false' ?>" aria-controls="collapseSkl">
            <i class="fas fa-fw fa-certificate"></i>
            <span>SKL</span>
        </a>
        <div id="collapseSkl" class="collapse <?= $sklOpen ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <a class="collapse-item <?= $isSklKelola ? 'active' : '' ?>" href="<?= base_url('graduate/skl_kelola') ?>">SKL Kelola</a>
                <a class="collapse-item <?= $isSklMahasiswa ? 'active' : '' ?>" href="<?= base_url('graduate/skl_mahasiswa') ?>">SKL Mahasiswa</a>
            </div>
        </div>
    </li>

    <?php $pendaftaranOpen = ($uri === 'graduate/pendaftaran_wisuda' || $uri === 'graduate/sk_yudisium' || $uri === 'graduate/persyaratan' || $uri === 'graduate/belum_mendaftar' || $uri === 'graduate/biodata_wisuda_verifikasi' || $uri === 'graduate/berkas_wisuda_verifikasi'); ?>
    <li class="nav-item <?= $pendaftaranOpen ? 'active' : '' ?>">
        <a class="nav-link py-2 <?= $pendaftaranOpen ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapsePendaftaran" aria-expanded="<?= $pendaftaranOpen ? 'true' : 'false' ?>" aria-controls="collapsePendaftaran">
            <i class="fas fa-fw fa-user-plus"></i>
            <span>Pendataan Alumni</span>
        </a>
        <div id="collapsePendaftaran" class="collapse <?= $pendaftaranOpen ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <?php if ($showSkYudisium) : ?>
                <a class="collapse-item <?= ($uri === 'graduate/sk_yudisium') ? 'active' : '' ?>" href="<?= base_url('graduate/sk_yudisium') ?>">SK Yudisium</a>
                <?php endif; ?>
                <a class="collapse-item <?= ($uri === 'graduate/persyaratan') ? 'active' : '' ?>" href="<?= base_url('graduate/persyaratan') ?>">Persyaratan Wisuda</a>
                <a class="collapse-item <?= ($uri === 'graduate/biodata_wisuda_verifikasi') ? 'active' : '' ?>" href="<?= base_url('graduate/biodata_wisuda_verifikasi') ?>">Biodata Alumni</a>
                <a class="collapse-item <?= ($uri === 'graduate/berkas_wisuda_verifikasi') ? 'active' : '' ?>" href="<?= base_url('graduate/berkas_wisuda_verifikasi') ?>">Berkas Wisuda</a>
                <a class="collapse-item <?= ($uri === 'graduate/belum_mendaftar') ? 'active' : '' ?>" href="<?= base_url('graduate/belum_mendaftar') ?>" title="Daftar Mahasiswa Belum Mendaftar">Belum Mendaftar</a>
            </div>
        </div>
    </li>

    <li class="nav-item <?= (uri_string() === 'graduate/berkas') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url("graduate/berkas") ?>">
            <i class="fas fa-fw fa-folder"></i>
            <span>Berkas</span>
        </a>
    </li>

    <li class="nav-item <?= (uri_string() === 'graduate/calon_wisudawan') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url("graduate/calon_wisudawan") ?>">
            <i class="fas fa-fw fa-user-graduate"></i>
            <span>Calon Wisudawan</span>
        </a>
    </li>

    <!-- Divider -->

    <li class="nav-item <?= (uri_string() === 'graduate/mahasiswa_wisudawan') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/mahasiswa_wisudawan') ?>">
            <i class="fas fa-fw fa-graduation-cap"></i>
            <span>Mahasiswa Wisudawan</span>
        </a>
    </li>

    <?php if (\App\Libraries\AccessControl::menuVisible('masa_studi', $sidebarRoles)) : ?>
    <li class="nav-item <?= (uri_string() === 'graduate/masa_studi') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/masa_studi') ?>">
            <i class="fas fa-fw fa-hourglass-half"></i>
            <span>Masa Studi</span>
        </a>
    </li>
    <?php endif; ?>

    <?php
    $prediksiOpen = (uri_string() === 'graduate/wisudawan_terbaik' || uri_string() === 'graduate/prediksi_cumlaude');
    $showPrediksi = \App\Libraries\AccessControl::menuVisible('wisudawan_terbaik', $sidebarRoles)
        || \App\Libraries\AccessControl::menuVisible('prediksi_cumlaude', $sidebarRoles);
    ?>
    <?php if ($showPrediksi) : ?>
    <li class="nav-item <?= $prediksiOpen ? 'active' : '' ?>">
        <a class="nav-link py-2 <?= $prediksiOpen ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapsePrediksiWisudawan" aria-expanded="<?= $prediksiOpen ? 'true' : 'false' ?>" aria-controls="collapsePrediksiWisudawan">
            <i class="fas fa-fw fa-award"></i>
            <span>Prediksi Terbaik &amp; Cumlaude</span>
        </a>
        <div id="collapsePrediksiWisudawan" class="collapse <?= $prediksiOpen ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <a class="collapse-item <?= (uri_string() === 'graduate/wisudawan_terbaik') ? 'active' : '' ?>" href="<?= base_url('graduate/wisudawan_terbaik') ?>">Wisudawan Terbaik</a>
                <a class="collapse-item <?= (uri_string() === 'graduate/prediksi_cumlaude') ? 'active' : '' ?>" href="<?= base_url('graduate/prediksi_cumlaude') ?>">Wisudawan Cumlaude</a>
            </div>
        </div>
    </li>
    <?php endif; ?>

    <li class="nav-item <?= (uri_string() === 'graduate/pengambilan_ijazah_verifikasi') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/pengambilan_ijazah_verifikasi') ?>">
            <i class="fas fa-fw fa-book-open"></i>
            <span>Pengambilan Ijazah</span>
        </a>
    </li>

    <?php if (\App\Libraries\AccessControl::menuVisible('status_ijazah', $sidebarRoles)) : ?>
    <li class="nav-item <?= (uri_string() === 'graduate/status_ijazah') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/status_ijazah') ?>">
            <i class="fas fa-fw fa-certificate"></i>
            <span>Status Ijazah</span>
        </a>
    </li>
    <?php endif; ?>

    <li class="nav-item <?= (uri_string() === 'graduate/dosen_pembimbing') ? 'active' : '' ?>">
        <a class="nav-link py-2" href="<?= base_url('graduate/dosen_pembimbing') ?>">
            <i class="fas fa-fw fa-chalkboard-teacher"></i>
            <span>Dosen Pembimbing</span>
        </a>
    </li>

    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->

    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

</ul>
<!-- End of Sidebar -->
