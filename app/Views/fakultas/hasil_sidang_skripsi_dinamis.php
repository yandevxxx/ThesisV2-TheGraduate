<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
// TI menampilkan kolom Klien/Mitra jika rubrik dinamis memiliki versi.
// PDSI mengirim versiRubrik kosong sehingga kolom tersebut disembunyikan.
$tampilkanKlien = !empty($tampilkanKlien);
$returnUrl = $returnUrl ?? base_url('fakultas/hasil-sidang-skripsi');
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="h3 mb-1 text-gray-800">Hasil Penilaian Sidang</h1>
            <p class="mb-0 text-muted">Hasil berdasarkan rubrik dinamis yang digunakan saat penilaian.</p>
        </div>
        <a href="<?= esc($returnUrl); ?>" class="btn btn-secondary btn-sm">
            Kembali
        </a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Informasi Mahasiswa</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-2">
                    <strong>Nama:</strong> <?= esc($mahasiswa['nama'] ?? '-'); ?>
                </div>
                <div class="col-md-6 mb-2">
                    <strong>NPM:</strong> <?= esc($mahasiswa['npm'] ?? '-'); ?>
                </div>
                <div class="col-md-6 mb-2">
                    <strong>Judul:</strong> <?= esc($lastSkripsi['judul'] ?? '-'); ?>
                </div>
                <div class="col-md-6 mb-2">
                    <strong>Tanggal Sidang:</strong>
                    <?= !empty($sidangSkripsi[0]['tanggal'])
                        ? esc(date('d-m-Y', strtotime($sidangSkripsi[0]['tanggal'])))
                        : '-'; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Hasil Akhir</h6>
        </div>
        <div class="card-body">
            <?php if (($hasilAkhir['nilai'] ?? null) !== null): ?>
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Nilai Akhir</div>
                            <div class="h3 mb-0">
                                <?= esc(number_format((float) $hasilAkhir['nilai'], 2)); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Nilai Angka / Huruf</div>
                            <div class="h3 mb-0">
                                <?= esc($hasilAkhir['nilai_angka'] ?? '-'); ?>
                                / <?= esc($hasilAkhir['predikat'] ?? '-'); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small">Status Kelulusan</div>
                            <div class="h3 mb-0">
                                <?= esc($hasilAkhir['status'] ?? 'Belum dikonversi'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-0">
                    Nilai akhir belum dapat dihitung karena masih ada penilaian yang belum lengkap.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Rincian Penilai</h6>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Penilai</th>
                        <th>Peran</th>
                        <th>Nilai</th>
                        <th>Bobot</th>
                        <th>Kontribusi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($daftarPenilai)): ?>
                        <?php foreach ($daftarPenilai as $penilai): ?>
                            <tr>
                                <td><?= esc($penilai['nama'] ?: '-'); ?></td>
                                <td><?= esc($penilai['kategori'] ?? '-'); ?></td>
                                <td>
                                    <?= ($penilai['nilai'] ?? null) !== null
                                        ? esc(number_format((float) $penilai['nilai'], 2))
                                        : 'Belum lengkap'; ?>
                                </td>
                                <td><?= esc(number_format((float) ($penilai['bobot'] ?? 0), 2)); ?>%</td>
                                <td>
                                    <?= ($penilai['kontribusi'] ?? null) !== null
                                        ? esc(number_format((float) $penilai['kontribusi'], 2))
                                        : '-'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">Belum ada data penilaian.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Rincian Kriteria Penilaian</h6>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Kriteria / Kelompok</th>
                        <th>Bobot</th>
                        <th>Pembimbing</th>
                        <th>Penguji</th>
                        <?php if ($tampilkanKlien): ?>
                            <th>Klien / Mitra</th>
                        <?php endif; ?>
                        <th>Penilaian Agama</th>
                        <th>Rata-rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($daftarAspek)): ?>
                        <?php foreach ($daftarAspek as $aspek): ?>
                            <tr>
                                <td><?= esc($aspek['nama'] ?? '-'); ?></td>
                                <td><?= esc($aspek['bobot'] ?? '-'); ?></td>
                                <td>
                                    <?= ($aspek['pembimbing'] ?? null) !== null
                                        ? esc(number_format((float) $aspek['pembimbing'], 2))
                                        : '-'; ?>
                                </td>
                                <td>
                                    <?= ($aspek['penguji'] ?? null) !== null
                                        ? esc(number_format((float) $aspek['penguji'], 2))
                                        : '-'; ?>
                                </td>
                                <?php if ($tampilkanKlien): ?>
                                    <td>
                                        <?= ($aspek['klien'] ?? null) !== null
                                            ? esc(number_format((float) $aspek['klien'], 2))
                                            : '-'; ?>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <?= ($aspek['agama'] ?? null) !== null
                                        ? esc(number_format((float) $aspek['agama'], 2))
                                        : '-'; ?>
                                </td>
                                <td>
                                    <?= ($aspek['rata'] ?? null) !== null
                                        ? esc(number_format((float) $aspek['rata'], 2))
                                        : '-'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $tampilkanKlien ? 7 : 6; ?>" class="text-center">
                                Belum ada rincian kriteria.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
