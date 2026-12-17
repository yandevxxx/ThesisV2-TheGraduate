<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<?php
use App\Libraries\MasaStudi;
use App\Models\SemesterGraduateModel;

$tanggal = static fn (?string $t): string => $t === null ? '-' : date('d/m/Y', strtotime($t));
$kartu   = [
    ['rata', 'Rata-rata Masa Studi', 'fa-hourglass-half', 'primary'],
    ['tercepat', 'Tercepat', 'fa-arrow-down', 'success'],
    ['terlama', 'Terlama', 'fa-arrow-up', 'warning'],
];
$belumDihitung = $ringkasan['jumlah'] - $ringkasan['dihitung'];
?>

<div class="mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-hourglass-half text-primary mr-2"></i>Masa Studi Lulusan</h1>
    <?php if (! $semuaProdi && $prodiDikenali) : ?>
        <div class="text-muted"><?= esc($daftarProdi[0]['nama']) ?></div>
    <?php endif; ?>
</div>

<?php if (! $prodiDikenali) : ?>
    <div class="alert alert-warning shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle fa-fw"></i>
        Program studi akun Anda belum dikenali, sehingga masa studi lulusan tidak dapat ditampilkan. Silakan hubungi admin.
    </div>
<?php else : ?>

<div class="card shadow mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('graduate/masa_studi') ?>" class="form-row align-items-end">
            <div class="col-md-4 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold text-gray-700 small mb-1" for="filterSemester">Semester Kelulusan</label>
                <select class="custom-select custom-select-sm" id="filterSemester" name="semester">
                    <option value="SEMUA" <?= $selectedSemester === 'SEMUA' ? 'selected' : '' ?>>Semua Semester</option>
                    <?php foreach ($daftarSemester as $sem) : ?>
                        <option value="<?= esc($sem['kode'], 'attr') ?>" <?= $selectedSemester === (string) $sem['kode'] ? 'selected' : '' ?>>
                            <?= esc(SemesterGraduateModel::formatNama($sem['nama'] ?? null, $sem['kode'])) ?><?= ($sem['status'] ?? '') === 'AKTIF' ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($semuaProdi) : ?>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold text-gray-700 small mb-1" for="filterProdi">Program Studi</label>
                <select class="custom-select custom-select-sm" id="filterProdi" name="prodi">
                    <option value="">Semua Program Studi</option>
                    <?php foreach ($daftarProdi as $p) : ?>
                        <option value="<?= (int) $p['id'] ?>" <?= $selectedProdi === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold text-gray-700 small mb-1" for="cariLulusan">Cari Lulusan</label>
                <input type="text" class="form-control form-control-sm" id="cariLulusan" name="q" value="<?= esc($kataCari, 'attr') ?>" placeholder="NPM atau nama">
            </div>
            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <button type="submit" class="btn btn-sm btn-primary shadow-sm"><i class="fas fa-filter fa-sm mr-1"></i> Terapkan</button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <?php foreach ($kartu as [$kunci, $label, $ikon, $warna]) : ?>
        <div class="col-md-4 mb-4">
            <div class="card border-left-<?= $warna ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-<?= $warna ?> text-uppercase mb-1"><?= $label ?></div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" data-ringkasan="<?= $kunci ?>"><?= esc(MasaStudi::label($ringkasan[$kunci])) ?></div>
                        </div>
                        <div class="col-auto"><i class="fas <?= $ikon ?> fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Daftar Lulusan (<?= (int) $ringkasan['jumlah'] ?>)</h6>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-3">
            Masa studi dihitung dari tanggal masuk sampai tanggal SK Yudisium, dalam bulan penuh.
            Tanggal masuk memakai <?= esc(date('d/m', strtotime('2000-' . MasaStudi::AWAL_KULIAH))) ?> pada tahun angkatan.
            <?php if ($belumDihitung > 0) : ?>
                <br><strong><?= (int) $belumDihitung ?> lulusan belum dapat dihitung</strong> dan tidak masuk rata-rata.
            <?php endif; ?>
        </p>
        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                <thead class="thead-light text-center">
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <?php if ($semuaProdi) : ?><th>Program Studi</th><?php endif; ?>
                        <th>Semester Kelulusan</th>
                        <th>Tgl. Masuk</th>
                        <th>Tgl. SK Yudisium</th>
                        <th>Masa Studi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar === []) : ?>
                        <tr><td colspan="<?= $semuaProdi ? 8 : 7 ?>" class="text-center text-muted py-5">Tidak ada lulusan pada filter ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($daftar as $i => $m) : ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= esc($m['npm']) ?></td>
                            <td>
                                <?= esc($m['nama']) ?>
                                <?php if ($m['status'] === 'transfer') : ?><span class="badge badge-info ml-1">Transfer</span><?php endif; ?>
                            </td>
                            <?php if ($semuaProdi) : ?><td><?= esc($m['prodi'] !== '' ? $m['prodi'] : '-') ?></td><?php endif; ?>
                            <td class="text-center"><?= esc(SemesterGraduateModel::formatNama(null, $m['kode_semester'] !== '' ? $m['kode_semester'] : '-')) ?></td>
                            <td class="text-center"><?= esc($tanggal($m['tanggal_masuk'])) ?></td>
                            <td class="text-center"><?= esc($tanggal($m['tanggal_yudisium'])) ?></td>
                            <td class="text-center font-weight-bold">
                                <?php if ($m['bulan'] !== null) : ?>
                                    <?= esc(MasaStudi::label($m['bulan'])) ?>
                                <?php elseif ($m['tanggal_yudisium'] === null) : ?>
                                    <span class="small text-muted">Tanggal SK belum diisi</span>
                                <?php elseif ($m['tanggal_masuk'] === null) : ?>
                                    <span class="small text-muted">Angkatan tidak diketahui</span>
                                <?php else : ?>
                                    <span class="small text-danger">Tanggal SK mendahului tanggal masuk</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?= $this->endSection(); ?>
