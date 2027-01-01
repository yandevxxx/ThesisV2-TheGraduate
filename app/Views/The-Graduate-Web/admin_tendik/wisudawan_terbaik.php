<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<?php
use App\Libraries\MasaStudi;
use App\Models\SemesterGraduateModel;

$daftar           = $daftar ?? [];
$daftarSemester   = $daftarSemester ?? [];
$selectedSemester = (string) ($selectedSemester ?? 'SEMUA');
$daftarProdi      = $daftarProdi ?? [];
$selectedProdi    = $selectedProdi ?? null;
$semuaProdi       = ! empty($semuaProdi);
$prodiDikenali    = ! empty($prodiDikenali);
$kataCari         = (string) ($kataCari ?? '');

$tanggal         = static fn (?string $t): string => ($t === null || $t === '') ? '-' : date('d/m/Y', strtotime($t));
$hasActiveFilter = ($kataCari !== '') || ($semuaProdi && $selectedProdi !== null);
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <div>
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-trophy text-warning mr-2"></i>Prediksi Wisudawan Terbaik
        </h1>
        <?php if (! $semuaProdi && $prodiDikenali && ! empty($daftarProdi[0]['nama'])) : ?>
            <div class="text-muted"><?= esc($daftarProdi[0]['nama']) ?></div>
        <?php endif; ?>
    </div>
</div>

<?php if (! $prodiDikenali) : ?>
    <div class="alert alert-warning shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle fa-fw"></i>
        Program studi akun Anda belum dikenali, sehingga daftar prediksi wisudawan terbaik tidak dapat ditampilkan. Silakan hubungi admin.
    </div>
<?php else : ?>

<div class="alert alert-info border-left-info shadow-sm mb-4 small" role="alert">
    <i class="fas fa-info-circle text-info mr-1"></i>
    <strong>Kriteria Prediksi Wisudawan Terbaik:</strong>
    Dipilih dari <strong>IPK tertinggi</strong> pada masing-masing program studi, berstatus <strong>Wisudawan</strong>, berjenis pendaftaran <strong>Peserta Didik Baru</strong>, dan <strong>Masa Studi &le; 4 tahun</strong>.
    Bila terdapat lebih dari satu kandidat dengan IPK tertinggi yang sama dalam satu prodi, seluruhnya ditampilkan dan diurutkan berdasarkan masa studi tercepat.
</div>

<div class="card shadow mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('graduate/wisudawan_terbaik') ?>" class="form-row align-items-end">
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
                <label class="font-weight-bold text-gray-700 small mb-1" for="cariTerbaik">Cari Wisudawan</label>
                <input type="text" class="form-control form-control-sm" id="cariTerbaik" name="q" value="<?= esc($kataCari, 'attr') ?>" placeholder="NPM atau nama">
            </div>
            <div class="col-md-2 col-sm-6 mb-2 mb-md-0 d-flex align-items-center">
                <button type="submit" class="btn btn-sm btn-primary shadow-sm mr-2"><i class="fas fa-filter fa-sm mr-1"></i> Terapkan</button>
                <?php if ($hasActiveFilter) : ?>
                    <a href="<?= base_url('graduate/wisudawan_terbaik') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-medal text-warning mr-1"></i> Daftar Prediksi Wisudawan Terbaik
        </h6>
        <span class="badge badge-warning text-dark px-3 py-1 font-weight-bold">
            Total: <?= count($daftar) ?> Kandidat Terbaik
        </span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0" width="100%" cellspacing="0">
                <thead class="thead-light text-center">
                    <tr>
                        <th style="width: 50px;">No</th>
                        <th style="width: 120px;">NPM</th>
                        <th>Nama Lengkap</th>
                        <?php if ($semuaProdi) : ?><th>Program Studi</th><?php endif; ?>
                        <th class="text-nowrap">Semester</th>
                        <th class="text-nowrap" style="width: 110px;">IPK Tertinggi</th>
                        <th class="text-nowrap">Jenis Pendaftaran</th>
                        <th class="text-nowrap">Masa Studi</th>
                        <th class="text-nowrap">Tgl. Wisuda</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar === []) : ?>
                        <tr>
                            <td colspan="<?= $semuaProdi ? 9 : 8 ?>" class="text-center text-muted py-5">
                                <i class="fas fa-trophy fa-2x d-block mb-2 text-gray-300"></i>
                                Belum ada wisudawan yang memenuhi kriteria wisudawan terbaik pada filter ini.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($daftar as $i => $m) : ?>
                            <tr>
                                <td class="text-center align-middle font-weight-bold"><?= $i + 1 ?></td>
                                <td class="align-middle text-nowrap font-weight-bold text-gray-900"><?= esc($m['npm']) ?></td>
                                <td class="align-middle font-weight-bold text-gray-900">
                                    <?= esc($m['nama']) ?>
                                    <?php if (! empty($m['ipk_sama'])) : ?>
                                        <span class="badge badge-info ml-1" title="Lebih dari satu kandidat memiliki IPK tertinggi yang sama pada prodi ini">IPK Sama</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($semuaProdi) : ?>
                                    <td class="align-middle"><?= esc($m['prodi'] !== '' ? $m['prodi'] : '-') ?></td>
                                <?php endif; ?>
                                <td class="text-center align-middle text-nowrap"><?= esc(SemesterGraduateModel::formatNama(null, $m['kode_semester'] !== '' ? $m['kode_semester'] : '-')) ?></td>
                                <td class="text-center align-middle text-nowrap">
                                    <span class="badge badge-success px-2 py-1"><?= esc(number_format((float) $m['ipk'], 2, ',', '.')) ?></span>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <span class="badge badge-light border text-dark px-2 py-1"><?= esc($m['jenis_pendaftaran']) ?></span>
                                </td>
                                <td class="text-center align-middle text-nowrap font-weight-bold"><?= esc(MasaStudi::label($m['bulan'])) ?></td>
                                <td class="text-center align-middle text-nowrap"><?= esc($tanggal($m['tanggal_wisuda'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>

<?= $this->endSection(); ?>
