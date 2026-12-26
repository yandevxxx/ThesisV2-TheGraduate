<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->
<?php
use App\Libraries\BimbinganDosen;
use App\Models\SemesterGraduateModel;

$dosen            = $dosen ?? null;
$jumlah           = $jumlah ?? [];
$daftar           = $daftar ?? [];
$peranAktif       = (string) ($peranAktif ?? 'pembimbing1');
$selectedSemester = (string) ($selectedSemester ?? 'SEMUA');
$daftarSemester   = $daftarSemester ?? [];
$warna            = ['pembimbing1' => 'primary', 'pembimbing2' => 'info', 'pembimbing_agama' => 'success', 'dosen_penguji' => 'warning'];
$ikon             = ['pembimbing1' => 'fa-chalkboard-teacher', 'pembimbing2' => 'fa-user-friends', 'pembimbing_agama' => 'fa-mosque', 'dosen_penguji' => 'fa-gavel'];
$badgeBiodata     = ['DISETUJUI' => 'success', 'MENUNGGU' => 'warning', 'DITOLAK' => 'danger'];
$tanggal          = static function (?string $t): string {
    $ts = ($t === null || $t === '' || str_starts_with($t, '0000')) ? false : strtotime($t);

    return $ts ? date('d/m/Y', $ts) : '-';
};
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4">
    <div class="mb-2 mb-sm-0">
        <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-chalkboard-teacher text-primary mr-2"></i>Mahasiswa Bimbingan</h1>
        <?php if ($dosen !== null) : ?>
            <div class="text-muted"><?= esc($dosen['nama']) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($dosen !== null) : ?>
    <form class="form-inline flex-wrap mb-0" method="get" action="<?= base_url('graduate/dosen') ?>">
        <input type="hidden" name="peran" value="<?= esc($peranAktif, 'attr') ?>">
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
    <?php endif; ?>
</div>

<?php if ($dosen === null) : ?>
    <div class="alert alert-warning shadow-sm" role="alert">
        <i class="fas fa-exclamation-triangle fa-fw"></i>
        Akun Anda belum terhubung dengan data dosen, sehingga daftar mahasiswa bimbingan tidak dapat ditampilkan. Silakan hubungi admin.
    </div>
<?php else : ?>

<div class="row">
    <?php foreach (BimbinganDosen::PERAN as $peran => $label) : ?>
        <?php $aktif = $peran === $peranAktif; ?>
        <div class="col-xl-3 col-md-6 mb-4">
            <a href="<?= base_url('graduate/dosen?' . http_build_query(['peran' => $peran, 'semester' => $selectedSemester])) ?>" class="text-decoration-none" data-peran="<?= $peran ?>">
                <div class="card border-left-<?= $warna[$peran] ?> shadow h-100 py-2 <?= $aktif ? 'bg-light' : '' ?>" <?= $aktif ? 'aria-current="true"' : '' ?>>
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-<?= $warna[$peran] ?> text-uppercase mb-1"><?= esc($label) ?></div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <span data-jumlah="<?= $peran ?>"><?= (int) ($jumlah[$peran] ?? 0) ?></span>
                                    <span class="h6 font-weight-normal text-muted">Mahasiswa</span>
                                </div>
                            </div>
                            <div class="col-auto"><i class="fas <?= $ikon[$peran] ?> fa-2x text-gray-300"></i></div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            Mahasiswa sebagai <?= esc(BimbinganDosen::PERAN[$peranAktif]) ?> (<?= count($daftar) ?>)
        </h6>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-3">
            Daftar ini berasal dari pilihan dosen pada Biodata Wisuda yang dikirim mahasiswa. Data hanya untuk dilihat.
        </p>
        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                <thead class="thead-light text-center">
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Lengkap</th>
                        <th>Program Studi</th>
                        <th>Judul Tugas Akhir</th>
                        <th>Semester Kelulusan</th>
                        <th>Status Biodata</th>
                        <th>Status Wisuda</th>
                        <th>Tgl. Wisuda</th>
                        <th style="min-width: 200px;">Berkas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar === []) : ?>
                        <tr><td colspan="10" class="text-center text-muted py-5">Belum ada mahasiswa yang memilih Anda sebagai <?= esc(BimbinganDosen::PERAN[$peranAktif]) ?> pada filter ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($daftar as $i => $m) : ?>
                        <?php
                        $stBio             = strtoupper((string) ($m['status_biodata'] ?? ''));
                        [$labelWis, $wWis] = BimbinganDosen::statusWisuda($m);
                        ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= esc($m['npm']) ?></td>
                            <td class="font-weight-bold text-gray-800"><?= esc($m['nama']) ?></td>
                            <td><?= esc(($m['prodi'] ?? '') !== '' ? $m['prodi'] : '-') ?></td>
                            <td>
                                <?= esc(($m['judul_skripsi'] ?? '') !== '' ? $m['judul_skripsi'] : '-') ?>
                                <?php if (! empty($m['jenis_tugas_akhir'])) : ?><div class="small text-muted"><?= esc($m['jenis_tugas_akhir']) ?></div><?php endif; ?>
                            </td>
                            <td class="text-center"><?= esc(SemesterGraduateModel::formatNama(null, ($m['kode_semester'] ?? '') !== '' ? $m['kode_semester'] : '-')) ?></td>
                            <td class="text-center"><span class="badge badge-<?= $badgeBiodata[$stBio] ?? 'secondary' ?>"><?= esc($stBio !== '' ? ucfirst(strtolower($stBio)) : '-') ?></span></td>
                            <td class="text-center"><span class="badge badge-<?= $wWis ?>"><?= esc($labelWis) ?></span></td>
                            <td class="text-center"><?= esc($tanggal($m['tanggal_wisuda'] ?? null)) ?></td>
                            <td>
                                <?php $berkasAda = ($petaBerkas ?? [])[(string) $m['npm']] ?? []; ?>
                                <?php if ($berkasAda === []) : ?>
                                    <span class="small text-muted">Belum tersedia</span>
                                <?php endif; ?>
                                <?php foreach (\App\Libraries\BerkasMahasiswa::DOKUMEN as $jenis => $doc) : ?>
                                    <?php if (isset($berkasAda[$jenis])) : ?>
                                    <div class="d-flex align-items-center justify-content-between small mb-1">
                                        <a href="<?= base_url('graduate/berkas/lihat/' . rawurlencode((string) $m['npm']) . '/' . $jenis) ?>" target="_blank" rel="noopener" class="text-<?= $doc['color'] ?> font-weight-bold mr-2" title="Lihat <?= esc($doc['label'], 'attr') ?>">
                                            <i class="far fa-file-pdf mr-1"></i><?= esc($doc['label']) ?>
                                        </a>
                                        <a href="<?= base_url('graduate/berkas/unduh/' . rawurlencode((string) $m['npm']) . '/' . $jenis) ?>" class="btn btn-sm btn-light border py-0 px-1" title="Unduh <?= esc($doc['label'], 'attr') ?>" aria-label="Unduh <?= esc($doc['label'], 'attr') ?>"><i class="fas fa-download fa-xs"></i></a>
                                    </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php endif; ?>
<!-- End of Content -->

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<?php $flashMessage = session()->getFlashdata('message'); ?>
<?php if (is_array($flashMessage) && ! empty($flashMessage['text'])) : ?>
<script>
$(function () {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: <?= json_encode((string) ($flashMessage['icon'] ?? 'info')) ?>,
            title: <?= json_encode((string) ($flashMessage['title'] ?? 'Informasi')) ?>,
            text: <?= json_encode((string) $flashMessage['text']) ?>,
            confirmButtonColor: '#1C476C'
        });
    }
});
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
