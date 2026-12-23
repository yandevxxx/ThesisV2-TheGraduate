<?php // Sidebar role dosen (sisi "The Graduate") ?>

<!-- Sidebar -->

<ul class="navbar-nav sidebar sidebar-dark accordion" id="accordionSidebar" style="background-color: #1C476C;">

    <!-- Sidebar - Brand -->

    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url('graduate/index') ?>">

        <div class="sidebar-brand-icon">

            <img src="<?= base_url("assets/img/skripsi.png") ?>" alt="Logo" style="height: 3.5rem">

        </div>

        <div class="sidebar-brand-text mx-3">THE GRADUATE</div>

    </a>

    <hr class="sidebar-divider">

    <div class="sidebar-heading">
        Dosen
    </div>

    <?php
    $bimbinganOpen = uri_string() === 'graduate/dosen';
    $peranSidebar  = (string) (service('request')->getGet('peran') ?? '');
    if (! array_key_exists($peranSidebar, \App\Libraries\BimbinganDosen::PERAN)) {
        $peranSidebar = 'pembimbing1';
    }
    ?>
    <li class="nav-item <?= $bimbinganOpen ? 'active' : '' ?>">
        <a class="nav-link py-2 <?= $bimbinganOpen ? '' : 'collapsed' ?>" href="#" data-toggle="collapse" data-target="#collapseBimbingan" aria-expanded="<?= $bimbinganOpen ? 'true' : 'false' ?>" aria-controls="collapseBimbingan">
            <i class="fas fa-fw fa-chalkboard-teacher"></i>
            <span>Mahasiswa Bimbingan</span>
        </a>
        <div id="collapseBimbingan" class="collapse <?= $bimbinganOpen ? 'show' : '' ?>" data-parent="#accordionSidebar">
            <div class="bg-white py-2 collapse-inner rounded">
                <?php foreach (\App\Libraries\BimbinganDosen::PERAN as $peran => $label) : ?>
                <a class="collapse-item <?= $bimbinganOpen && $peran === $peranSidebar ? 'active' : '' ?>" href="<?= base_url('graduate/dosen?peran=' . $peran) ?>"><?= esc($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </li>

    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->

    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

</ul>
<!-- End of Sidebar -->