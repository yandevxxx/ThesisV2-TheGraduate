<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->

<?php
/*
 * BUG-25: seluruh nilai berasal dari Graduate::alumni() (DasborWisudawan::ringkasan),
 * yaitu pendaftaran wisuda, pengajuan SKL, berkas persyaratan, dan form pengambilan ijazah.
 */
$ringkasan = is_array($ringkasan ?? null) ? $ringkasan : \App\Libraries\DasborWisudawan::ringkasan('');
$kartu = [
    ['judul' => 'Pendaftaran Wisuda', 'data' => $ringkasan['pendaftaran'], 'warna' => 'primary', 'ikon' => 'fa-user-graduate'],
    ['judul' => 'Surat Keterangan Lulus (SKL)', 'data' => $ringkasan['skl'], 'warna' => 'success', 'ikon' => 'fa-certificate'],
    ['judul' => 'Pengambilan Ijazah', 'data' => $ringkasan['pengambilan'], 'warna' => 'info', 'ikon' => 'fa-scroll'],
];
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dasbor Alumni</h1>
    <a href="<?= base_url('graduate/pengambilan_ijazah') ?>" class="btn btn-sm btn-primary shadow-sm mt-2 mt-sm-0">
        <i class="fas fa-scroll fa-sm text-white-50"></i> Pengambilan Ijazah
    </a>
</div>

<div class="row">
    <?php foreach ($kartu as $k) : ?>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-<?= $k['warna'] ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-<?= $k['warna'] ?> text-uppercase mb-1"><?= esc($k['judul']) ?></div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= esc($k['data']['label']) ?></div>
                            <?php if ($k['data']['keterangan'] !== '') : ?>
                                <div class="small text-muted mt-1"><?= esc($k['data']['keterangan']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-auto"><i class="fas <?= $k['ikon'] ?> fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Kelengkapan Berkas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= (int) $ringkasan['terpenuhi'] ?> / <?= (int) $ringkasan['total'] ?> Berkas</div>
                        <div class="progress progress-sm mt-2">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= (int) $ringkasan['persen'] ?>%" aria-valuenow="<?= (int) $ringkasan['persen'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                    <div class="col-auto"><i class="fas fa-folder-open fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4" id="kartuStatusIjazah">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Status Ijazah</h6>
        <span class="badge badge-<?= esc($ringkasan['ijazah']['warna'], 'attr') ?>"><?= esc($ringkasan['ijazah']['label']) ?></span>
    </div>
    <div class="card-body">
        <p class="mb-0"><?= esc($ringkasan['ijazah']['keterangan']) ?></p>
        <?php if ($ringkasan['ijazah']['info'] !== []) : ?>
            <dl class="row mb-0 mt-3">
                <?php foreach ($ringkasan['ijazah']['info'] as $judul => $isi) : ?>
                    <dt class="col-sm-3"><?= esc($judul) ?></dt>
                    <dd class="col-sm-9"><?= nl2br(esc($isi)) ?></dd>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Berkas Persyaratan Wisuda</h6>
    </div>
    <div class="card-body">
        <?php if ($ringkasan['berkas'] === []) : ?>
            <p class="text-muted mb-0">Belum ada persyaratan wisuda yang aktif.</p>
        <?php else : ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($ringkasan['berkas'] as $item) : ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>
                            <?= esc($item['nama']) ?>
                            <span class="small text-muted">(<?= $item['is_wajib'] ? 'Wajib' : 'Opsional' ?>)</span>
                        </span>
                        <?php if ($item['status']) : ?>
                            <span class="badge badge-success">Sudah Diunggah</span>
                        <?php else : ?>
                            <span class="badge badge-secondary">Belum Diunggah</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<!-- End of Content -->

<?= $this->endSection(); ?>
