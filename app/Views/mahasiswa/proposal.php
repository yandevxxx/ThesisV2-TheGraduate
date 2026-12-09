<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<?php
$tabProposalAktif = service('request')->getGet('tab') === 'proposal';
$tabSeminarAktif = service('request')->getGet('tab') === 'seminar';
?>

<h1 class="h3 mb-3 text-gray-800">
    <?= esc($title ?? 'Manajemen Tugas Akhir - Proposal'); ?>
</h1>

<ul class="nav nav-tabs mb-3" id="proposalTabs" role="tablist">
    <li class="nav-item">
        <a class="nav-link <?= (!$tabProposalAktif && !$tabSeminarAktif) ? 'active' : ''; ?>"
           id="tab-penulisan"
           data-toggle="tab"
           href="#pane-penulisan"
           role="tab"
           aria-selected="<?= (!$tabProposalAktif && !$tabSeminarAktif) ? 'true' : 'false'; ?>">
            Penulisan Skripsi
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link <?= $tabProposalAktif ? 'active' : ''; ?>"
           id="tab-proposal"
           data-toggle="tab"
           href="#pane-proposal"
           role="tab"
           aria-selected="<?= $tabProposalAktif ? 'true' : 'false'; ?>">
            Proposal
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link <?= $tabSeminarAktif ? 'active' : ''; ?>"
           id="tab-seminar"
           data-toggle="tab"
           href="#pane-seminar"
           role="tab"
           aria-selected="<?= $tabSeminarAktif ? 'true' : 'false'; ?>">
            Jadwal Seminar Proposal
        </a>
    </li>
</ul>

<div class="tab-content" id="proposalTabContent">

    <!-- Tab Penulisan Skripsi -->
    <div class="tab-pane fade <?= (!$tabProposalAktif && !$tabSeminarAktif) ? 'show active' : ''; ?>"
         id="pane-penulisan" role="tabpanel">

        <?= view('mahasiswa/Partials/penulisan_skripsi', $dataPenulisan ?? []); ?>

    </div>

    <!-- Tab Proposal -->
    <div class="tab-pane fade <?= $tabProposalAktif ? 'show active' : ''; ?>"
         id="pane-proposal" role="tabpanel">

        <?= view('mahasiswa/Partials/proposal_content', $dataBerkas ?? []); ?>

    </div>

    <!-- Tab Jadwal Seminar Proposal -->
    <div class="tab-pane fade <?= $tabSeminarAktif ? 'show active' : ''; ?>"
         id="pane-seminar" role="tabpanel">

        <?php
        $mode = $dataSeminar['modeSempro']['mode'] ?? null;

        if ($mode === 'Asinkronus') {
            echo view('mahasiswa/Partials/seminar_proposal_asinkronus', $dataSeminar ?? []);
        } elseif (in_array($mode, ['Sinkronus Daring', 'Sinkronus Luring'], true)) {
            echo view('mahasiswa/Partials/seminar_proposal_sinkronus', $dataSeminar ?? []);
        } else {
            echo view('mahasiswa/Partials/seminar_proposal_default', $dataSeminar ?? []);
        }
        ?>

    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script src="<?= base_url("assets/vendor/daterangepicker/daterangepicker.js"); ?>"></script>
<script src="<?= base_url("assets/js/mahasiswa/pengajuanPenulisanSkripsi.js"); ?>"></script>
<script src="<?= base_url("assets/js/mahasiswa/proposal.js"); ?>"></script>
<script src="<?= base_url("assets/js/mahasiswa/judul-uppercase.js"); ?>"></script>
<script src="<?= base_url("assets/js/mahasiswa/seminarProposal.js"); ?>"></script>
<?= $this->endSection(); ?>
