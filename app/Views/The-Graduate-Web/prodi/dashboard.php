<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->

<?php
use App\Models\SemesterGraduateModel;

$namaProdi        = (string) ($namaProdi ?? '');
$selectedSemester = (string) ($selectedSemester ?? 'SEMUA');
$daftarSemester   = $daftarSemester ?? [];
$rekap            = $rekap ?? null;

$filterDaftar = '?semester=' . urlencode($selectedSemester);
$kartu        = [
    ['lulus', 'Mahasiswa Lulus', 'Terdaftar di SK Yudisium', 'fa-file-signature', 'primary', null],
    ['calon', 'Calon Wisudawan', 'Biodata dan berkas wisuda disetujui', 'fa-user-graduate', 'info', 'graduate/calon_wisudawan'],
    ['wisudawan', 'Wisudawan', 'Sudah ditetapkan sebagai wisudawan', 'fa-graduation-cap', 'success', 'graduate/mahasiswa_wisudawan'],
];
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4">
    <div class="mb-2 mb-sm-0">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-tachometer-alt text-primary mr-2"></i>Dasbor Program Studi</h1>
        <?php if ($namaProdi !== '') : ?>
            <div class="text-muted"><?= esc($namaProdi) ?></div>
        <?php endif; ?>
    </div>
    <form class="form-inline flex-wrap mb-0" method="get" action="<?= base_url('graduate/prodi') ?>">
        <label class="my-1 mr-2 font-weight-bold text-gray-700" for="semester">Pilih Semester</label>
        <select class="custom-select custom-select-sm my-1 mr-2" id="semester" name="semester">
            <option value="SEMUA" <?= $selectedSemester === 'SEMUA' ? 'selected' : '' ?>>Semua Semester</option>
            <?php foreach ($daftarSemester as $sem) : ?>
                <option value="<?= esc($sem['kode'], 'attr') ?>" <?= $selectedSemester === (string) $sem['kode'] ? 'selected' : '' ?>>
                    <?= esc(SemesterGraduateModel::formatNama($sem['nama'] ?? null, $sem['kode'])) ?><?= ($sem['status'] ?? '') === 'AKTIF' ? ' (Aktif)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary my-1"><i class="fas fa-filter fa-sm mr-1"></i> Filter</button>
    </form>
</div>

<?php if ($rekap === null) : ?>
    <div class="alert alert-warning shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle fa-fw"></i>
        Program studi akun Anda belum dikenali, sehingga jumlah kelulusan tidak dapat ditampilkan. Silakan hubungi admin.
    </div>
<?php else : ?>
    <div class="row">
        <?php foreach ($kartu as [$kunci, $label, $keterangan, $ikon, $warna, $tautan]) : ?>
            <div class="col-xl-4 col-md-6 mb-4">
                <div class="card border-left-<?= $warna ?> shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-<?= $warna ?> text-uppercase mb-1"><?= $label ?></div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <span data-jumlah="<?= $kunci ?>"><?= (int) $rekap[$kunci] ?></span>
                                    <span class="h6 font-weight-normal text-muted">Mahasiswa</span>
                                </div>
                                <div class="text-xs text-muted mt-1"><?= $keterangan ?></div>
                                <?php if ($tautan !== null) : ?>
                                    <a class="small font-weight-bold" href="<?= base_url($tautan) . esc($filterDaftar) ?>">Lihat daftar</a>
                                <?php endif; ?>
                            </div>
                            <div class="col-auto"><i class="fas <?= $ikon ?> fa-2x text-gray-300"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- End of Content -->

<?= $this->endSection(); ?>
