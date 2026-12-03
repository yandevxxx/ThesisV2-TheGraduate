<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<div class="container-fluid">

    <!-- Judul Halaman -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-bell mr-2"></i> Semua Notifikasi
        </h1>
        <a href="<?= base_url('Kaprodi/dashboard') ?>"
           class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>

    <!-- Daftar Notifikasi -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                Daftar Notifikasi Kaprodi
            </h6>
        </div>

        <div class="card-body">

            <?php if (empty($notifikasi)) : ?>

                <div class="text-center py-5">
                    <i class="fas fa-bell-slash fa-3x text-gray-300 mb-3"></i>
                    <p class="text-muted mb-0">
                        Belum ada notifikasi.
                    </p>
                </div>

            <?php else : ?>

                <?php foreach ($notifikasi as $item) : ?>

                    <div class="border rounded p-3 mb-3
                        <?= (int) $item['is_read'] === 0 ? 'bg-light' : '' ?>">

                        <div class="d-flex justify-content-between
                                    align-items-start flex-wrap">

                            <div class="pr-3">

                                <span class="badge badge-primary mb-2">
                                    <?= esc($item['kategori']) ?>
                                </span>

                                <p class="mb-1 font-weight-bold">
                                    <?= esc($item['pesan']) ?>
                                </p>

                                <small class="text-muted">
                                    <?= esc($item['jenis_event']) ?>
                                    &bull;
                                    <?= esc($item['created_at']) ?>
                                </small>

                            </div>

                            <div class="mt-2">

                                <?php if ((int) $item['is_read'] === 0) : ?>
                                    <span class="badge badge-warning">
                                        Belum dibaca
                                    </span>
                                <?php else : ?>
                                    <span class="badge badge-success">
                                        Sudah dibaca
                                    </span>
                                <?php endif; ?>

                            </div>

                        </div>

                        <?php if (!empty($item['link'])) : ?>
                            <a href="<?= base_url(ltrim($item['link'], '/')) ?>"
                               class="btn btn-sm btn-outline-primary mt-3">
                                Lihat Detail
                                <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>
    </div>

</div>

<?= $this->endSection(); ?>