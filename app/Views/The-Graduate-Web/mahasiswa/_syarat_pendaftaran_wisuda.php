<?php
/**
 * Daftar syarat pengiriman berkas pendaftaran wisuda (B-30a).
 *
 * @var array<int, array{kunci: string, label: string, terpenuhi: bool, keterangan: string, link: string|null}> $syaratPendaftaran
 */
$syaratPendaftaran = $syaratPendaftaran ?? [];
if ($syaratPendaftaran === []) {
    return;
}
$jumlahBelum = count(array_filter($syaratPendaftaran, static function (array $s): bool {
    return ! $s['terpenuhi'];
}));
?>
<div class="card shadow-sm mb-4 text-left <?= $jumlahBelum > 0 ? 'border-left-warning' : 'border-left-success' ?>" id="syaratPendaftaranWisuda">
    <div class="card-body py-3">
        <h6 class="font-weight-bold mb-3 <?= $jumlahBelum > 0 ? 'text-warning' : 'text-success' ?>">
            <i class="fas fa-clipboard-check mr-1"></i>
            Syarat Pendaftaran Wisuda
            <?php if ($jumlahBelum > 0) : ?>
                <span class="badge badge-warning text-dark ml-1"><?= (int) $jumlahBelum ?> belum terpenuhi</span>
            <?php else : ?>
                <span class="badge badge-success ml-1">Semua terpenuhi</span>
            <?php endif; ?>
        </h6>
        <ul class="list-unstyled mb-0">
            <?php foreach ($syaratPendaftaran as $syarat) : ?>
                <li class="d-flex align-items-start mb-2" data-syarat="<?= esc($syarat['kunci'], 'attr') ?>" data-terpenuhi="<?= $syarat['terpenuhi'] ? '1' : '0' ?>">
                    <i class="fas <?= $syarat['terpenuhi'] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?> mt-1 mr-2"></i>
                    <div>
                        <span class="font-weight-bold text-gray-800"><?= esc($syarat['label']) ?></span>
                        <small class="d-block text-muted"><?= esc($syarat['keterangan']) ?></small>
                        <?php if (! $syarat['terpenuhi'] && ! empty($syarat['link'])) : ?>
                            <a href="<?= base_url($syarat['link']) ?>" class="small font-weight-bold">Selesaikan syarat ini <i class="fas fa-arrow-right fa-xs"></i></a>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
