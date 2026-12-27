
<?php
$daftarPersyaratan = $daftarPersyaratan ?? [];
$detailVerifikasiBerkasFisik = $detailVerifikasiBerkasFisik ?? [];
$verifikasiBerkasFisik = $verifikasiBerkasFisik ?? null;

$persyaratanAktif = array_filter($daftarPersyaratan, function ($item) {
    return (int) ($item['aktif'] ?? 0) === 1;
});

// Membuat daftar status berdasarkan nama berkas
$statusBerkas = [];

foreach ($detailVerifikasiBerkasFisik as $detail) {
    $statusBerkas[$detail['nama_berkas']] = (int) ($detail['is_lengkap'] ?? 0);
}
?>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-file-alt mr-2"></i>
            Dokumen Persyaratan Sidang Akhir
        </h6>
    </div>

    <div class="card-body">

        <div class="alert alert-info">
            <i class="fas fa-info-circle mr-2"></i>
            Sebelum mengajukan Sidang Akhir, mahasiswa wajib
            menyiapkan dan menyerahkan dokumen persyaratan berikut
            kepada Bagian Tata Usaha (TU).
        </div>

        <h6 class="font-weight-bold text-gray-800 mb-3">
            Daftar Dokumen yang Harus Diserahkan
        </h6>

        <?php if (!empty($persyaratanAktif)) : ?>
            <div class="list-group mb-3">
                <?php foreach (array_values($persyaratanAktif) as $index => $item) : ?>
                    <?php
                    $namaBerkas = $item['nama_berkas'];
                    $sudahDiperiksa = array_key_exists($namaBerkas, $statusBerkas);
                    $isLengkap = $sudahDiperiksa && $statusBerkas[$namaBerkas] === 1;
                    ?>

                    <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap">
                        <div class="d-flex align-items-start mr-3">
                            <span class="badge badge-primary mr-3 mt-1">
                                <?= $index + 1 ?>
                            </span>

                            <span class="font-weight-bold text-gray-800">
                                <?= esc($namaBerkas) ?>
                            </span>
                        </div>

                        <div class="mt-2 mt-md-0">
                            <?php if (!$verifikasiBerkasFisik || ($verifikasiBerkasFisik['status_verifikasi'] ?? '') === 'PROSES' && !$sudahDiperiksa) : ?>
                                <span class="badge badge-secondary">
                                    <i class="fas fa-clock mr-1"></i>
                                    Belum diperiksa
                                </span>

                            <?php elseif ($isLengkap) : ?>
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Lengkap
                                </span>

                            <?php else : ?>
                                <span class="badge badge-danger">
                                    <i class="fas fa-times-circle mr-1"></i>
                                    Belum lengkap
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <div class="alert alert-warning">
                Daftar dokumen persyaratan belum tersedia.
                Silakan hubungi Bagian Tata Usaha.
            </div>
        <?php endif; ?>

        <div class="alert alert-warning mb-0">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <strong>Perhatian:</strong>
            Pastikan seluruh dokumen telah disiapkan dan diserahkan
            kepada TU sebelum melakukan pengajuan Sidang Akhir.
        </div>

    </div>
</div>
