<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-left-warning shadow">
                <div class="card-body p-4 text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-graduate fa-4x text-warning"></i>
                    </div>
                    <h4 class="font-weight-bold text-gray-800 mb-2">Pengambilan Ijazah Belum Dapat Diakses</h4>
                    <p class="text-gray-600 mb-4">
                        Formulir <strong>Pengambilan Ijazah</strong> hanya dapat diakses oleh mahasiswa yang telah ditetapkan berstatus <strong>Wisudawan</strong> oleh Staf / Program Studi setelah wisuda.
                    </p>
                    <div class="alert alert-light border small text-left mb-4">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        <strong>Status Anda saat ini:</strong>
                        <?php
                        $st = strtoupper((string) ($statusWisudawan ?? ''));
                        if ($st === 'MENUNGGU' && ! empty($pendaftaran) && strtoupper((string) ($pendaftaran['status_berkas'] ?? '')) === 'DISETUJUI') {
                            echo '<span class="badge badge-info px-2 py-1 ml-1">Calon Wisudawan (Menunggu Penetapan Wisudawan)</span>';
                        } else {
                            echo '<span class="badge badge-secondary px-2 py-1 ml-1">Belum Berstatus Wisudawan</span>';
                        }
                        ?>
                    </div>
                    <a href="<?= base_url('graduate/index') ?>" class="btn btn-primary btn-sm px-4">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali ke Dasbor
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
