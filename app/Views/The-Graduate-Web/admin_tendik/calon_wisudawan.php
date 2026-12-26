<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->
<?php
use App\Models\SemesterGraduateModel;

$daftarCalon      = $daftarCalon ?? [];
$daftarSemester   = $daftarSemester ?? [];
$selectedSemester   = $selectedSemester ?? 'SEMUA';
$kataCari           = $kataCari ?? ($_GET['cari'] ?? '');
$urlDasbor = \App\Libraries\PortalRouter::graduateFolder($role ?? []) === 'prodi' ? 'graduate/prodi' : 'graduate/admin_tendik';
$canManageWisudawan = \App\Libraries\AccessControl::hasAnyRole($role ?? [], ['tendik', 'staf', 'admin', 'prodi', 'kaprodi']);

$formatDate = static function (?string $date): string {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $time = strtotime($date);
    return ($time !== false && $time > 0) ? date('d/m/Y', $time) : '-';
};
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-user-graduate text-primary mr-2"></i>Daftar Calon Wisudawan</h1>
    <a href="<?= base_url($urlDasbor) ?>" class="btn btn-sm btn-outline-secondary shadow-sm">
        <i class="fas fa-arrow-left fa-sm mr-1"></i> Kembali ke Dasbor
    </a>
</div>

<!-- Card Filter: Semester dan Pencarian -->
<div class="card shadow mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('graduate/calon_wisudawan') ?>" class="form-row align-items-end justify-content-between">
            <div class="col-md-4 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold text-gray-700 small mb-1" for="filterSemester">Pilih Semester</label>
                <select class="custom-select custom-select-sm" id="filterSemester" name="semester">
                    <option value="SEMUA" <?= ($selectedSemester === 'SEMUA') ? 'selected' : '' ?>>Semua Semester</option>
                    <?php foreach ($daftarSemester as $sem): 
                        $labelSem = SemesterGraduateModel::formatNama($sem['nama'] ?? '', $sem['kode'] ?? '');
                    ?>
                        <option value="<?= esc($sem['kode']) ?>" <?= ($selectedSemester === $sem['kode']) ? 'selected' : '' ?>>
                            <?= esc($labelSem) ?><?= ($sem['status'] ?? '') === 'AKTIF' ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-5 col-sm-6 mb-2 mb-md-0">
                <label class="font-weight-bold text-gray-700 small mb-1" for="cariCalon">Cari Mahasiswa</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control" id="cariCalon" name="cari" value="<?= esc($kataCari) ?>" placeholder="Cari NPM, NIK, nama, atau prodi...">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="submit"><i class="fas fa-search fa-sm"></i></button>
                    </div>
                </div>
            </div>

            <div class="col-md-3 col-sm-12 text-md-right mb-2 mb-md-0">
                <button type="submit" class="btn btn-sm btn-primary shadow-sm mr-1">
                    <i class="fas fa-filter fa-sm mr-1"></i> Terapkan
                </button>
                <?php if ($selectedSemester !== 'SEMUA' || $kataCari !== ''): ?>
                    <a href="<?= base_url('graduate/calon_wisudawan') ?>" class="btn btn-sm btn-outline-secondary shadow-sm">
                        <i class="fas fa-undo fa-sm mr-1"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Card Tabel Calon Wisudawan -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-sm-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-user-check mr-1"></i> Mahasiswa Berstatus Calon Wisudawan (Biodata &amp; Berkas Disetujui)
        </h6>
        <span class="badge badge-success px-3 py-2 font-weight-bold">
            Total: <?= count($daftarCalon) ?> Calon Wisudawan
        </span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle" width="100%" cellspacing="0">
                <thead class="thead-light text-center">
                    <tr>
                        <th style="width: 4%;">No</th>
                        <th style="width: 6%;">Foto</th>
                        <th style="width: 12%;">NPM</th>
                        <th style="width: 18%;">Nama Mahasiswa</th>
                        <th style="width: 15%;">Program Studi</th>
                        <th style="width: 9%;">Semester</th>
                        <th style="width: 11%;">Biodata &amp; Berkas</th>
                        <th style="width: 11%;">Status Wisudawan</th>
                        <th style="width: 14%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarCalon)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fas fa-info-circle fa-2x d-block mb-2 text-gray-400"></i>
                                Belum ada mahasiswa yang memenuhi syarat <strong>Calon Wisudawan</strong> pada filter ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($daftarCalon as $m): ?>
                            <tr>
                                <td class="text-center align-middle font-weight-bold"><?= $no++ ?></td>
                                <td class="text-center align-middle">
                                    <?php if (! empty($m['pas_foto'])): ?>
                                        <img src="<?= esc(base_url('graduate/berkas/view/' . basename($m['pas_foto'])), 'attr') ?>" alt="Foto" class="img-profile rounded-circle" style="width: 38px; height: 38px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center text-secondary border" style="width: 38px; height: 38px;">
                                            <i class="fas fa-user"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle font-weight-bold text-gray-900"><?= esc($m['npm']) ?></td>
                                <td class="align-middle font-weight-bold text-gray-800">
                                    <?= esc($m['nama']) ?>
                                    <?= view('The-Graduate-Web/admin_tendik/_kontak_data_tambahan', ['m' => $m, 'dataTambahan' => ($dataTambahanMap ?? [])[(string) $m['npm']] ?? null]) ?>
                                </td>
                                <td class="align-middle"><?= esc($m['prodi'] ?? '-') ?></td>
                                <td class="text-center align-middle">
                                    <span class="badge badge-light border text-dark px-2 py-1 text-wrap"><?= esc(SemesterGraduateModel::formatNama(null, ($m['kode_semester'] ?? '') ?: '-')) ?></span>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge badge-success px-2 py-1 shadow-sm" data-toggle="tooltip" title="Biodata & Berkas Disetujui">
                                        <i class="fas fa-check-circle mr-1"></i> Disetujui
                                    </span>
                                </td>
                                <td class="text-center align-middle">
                                    <?php if (($m['status_wisudawan'] ?? 'MENUNGGU') === 'DISETUJUI'): ?>
                                        <span class="badge badge-success px-2 py-1 shadow-sm">
                                            <i class="fas fa-graduation-cap mr-1"></i> Wisudawan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning px-2 py-1 shadow-sm text-dark">
                                            <i class="fas fa-clock mr-1"></i> Menunggu
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle">
                                    <?php if (! $canManageWisudawan): ?>
                                        <span class="badge badge-light border text-muted px-2 py-1">Hanya Lihat</span>
                                    <?php elseif (($m['status_wisudawan'] ?? 'MENUNGGU') === 'DISETUJUI'): ?>
                                        <form method="post" action="<?= base_url('graduate/calon_wisudawan/batal/' . (int) $m['id']) ?>" class="d-inline form-confirm-wisudawan" data-confirm-action="batal" data-confirm-nama="<?= esc($m['nama'], 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm py-1 px-2" title="Batalkan status wisudawan">
                                                <i class="fas fa-undo fa-xs mr-1"></i> Batalkan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button"
                                                class="btn btn-sm btn-success shadow-sm py-1 px-2 btn-open-approve-wisudawan"
                                                data-id="<?= (int) $m['id'] ?>"
                                                data-nama="<?= esc($m['nama'], 'attr') ?>"
                                                data-npm="<?= esc($m['npm'], 'attr') ?>"
                                                data-prodi="<?= esc($m['prodi'] ?? '-', 'attr') ?>"
                                                data-action="<?= esc(base_url('graduate/calon_wisudawan/approve/' . (int) $m['id']), 'attr') ?>">
                                            <i class="fas fa-user-graduate mr-1"></i> Approve Wisudawan
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal B-36: Tetapkan Tanggal Wisuda & Approve Wisudawan -->
<div class="modal fade" id="modalApproveWisudawan" tabindex="-1" role="dialog" aria-labelledby="modalApproveWisudawanLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="post" id="formApproveWisudawan" action="">
                <?= csrf_field() ?>
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold" id="modalApproveWisudawanLabel">
                        <i class="fas fa-user-graduate mr-2"></i> Tetapkan Tanggal Wisuda
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="card bg-light border-0 p-2 mb-3">
                        <div class="small text-muted">Calon Wisudawan:</div>
                        <div class="font-weight-bold text-gray-900" id="approveModalNama">-</div>
                        <div class="small text-gray-700" id="approveModalInfo">-</div>
                    </div>

                    <div class="form-group">
                        <label for="approveTanggalWisuda" class="font-weight-bold text-dark small mb-1">
                            Tanggal Wisuda <span class="text-danger">*</span>
                        </label>
                        <input type="date" class="form-control" id="approveTanggalWisuda" name="tanggal_wisuda" value="<?= date('Y-m-d') ?>" required>
                        <small class="form-text text-muted">Tanggal wisuda ini akan tersimpan pada data Mahasiswa Wisudawan.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="approveCatatanWisudawan" class="font-weight-bold text-dark small mb-1">
                            Catatan (Opsional)
                        </label>
                        <textarea class="form-control form-control-sm" id="approveCatatanWisudawan" name="catatan" rows="2" placeholder="Catatan tambahan wisuda (opsional)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold">
                        <i class="fas fa-check-circle mr-1"></i> Tetapkan &amp; Approve Wisudawan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- End of Content -->

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<?php $flashMessage = session()->getFlashdata('message'); ?>
<script>
$(function () {
    <?php if (is_array($flashMessage) && ! empty($flashMessage['text'])): ?>
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: <?= json_encode((string) ($flashMessage['icon'] ?? 'info')) ?>,
            title: <?= json_encode((string) ($flashMessage['title'] ?? 'Informasi')) ?>,
            text: <?= json_encode((string) ($flashMessage['text'] ?? '')) ?>,
            confirmButtonColor: '#1C476C'
        });
    }
    <?php endif; ?>
});

// Buka modal input tanggal wisuda
$(document).on('click', '.btn-open-approve-wisudawan', function () {
    var $btn   = $(this);
    var nama   = String($btn.data('nama') || '-');
    var npm    = String($btn.data('npm') || '-');
    var prodi  = String($btn.data('prodi') || '-');
    var action = String($btn.data('action') || '');

    $('#formApproveWisudawan').attr('action', action).data('confirmed', false);
    $('#approveModalNama').text(nama);
    $('#approveModalInfo').text('NPM: ' + npm + ' • ' + prodi);
    $('#approveTanggalWisuda').val('<?= date('Y-m-d') ?>');
    $('#approveCatatanWisudawan').val('');
    $('#modalApproveWisudawan').modal('show');
});

// Konfirmasi SweetAlert saat submit form Approve Wisudawan
$(document).on('submit', '#formApproveWisudawan', function (e) {
    var $form = $(this);
    if ($form.data('confirmed')) {
        return true;
    }

    e.preventDefault();

    var tgl  = $.trim($('#approveTanggalWisuda').val() || '');
    var nama = $('#approveModalNama').text();

    if (!tgl) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Tanggal Wisuda Wajib Diisi',
                text: 'Silakan pilih tanggal wisuda terlebih dahulu sebelum menyetujui calon wisudawan.',
                confirmButtonColor: '#1C476C'
            });
        }
        return false;
    }

    var parts = tgl.split('-');
    var tglFmt = parts.length === 3 ? (parts[2] + '/' + parts[1] + '/' + parts[0]) : tgl;
    var text = 'Tetapkan ' + nama + ' menjadi Mahasiswa Wisudawan dengan tanggal wisuda ' + tglFmt + '?';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'question',
            title: 'Konfirmasi Penetapan Wisudawan',
            text: text,
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Tetapkan',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function (result) {
            if (result.isConfirmed) {
                $form.data('confirmed', true);
                $form[0].submit();
            }
        });
    } else if (window.confirm(text)) {
        $form.data('confirmed', true);
        $form[0].submit();
    }
});

$(document).on('submit', '.form-confirm-wisudawan', function (e) {
    var $form = $(this);
    if ($form.data('confirmed')) {
        return true;
    }

    e.preventDefault();

    var action = $form.data('confirm-action');
    var nama   = String($form.data('confirm-nama') || '');
    var npm    = String($form.data('confirm-npm') || '');
    var isBatal = (action === 'batal');

    var title = isBatal ? 'Batalkan Status Wisudawan?' : 'Approve Wisudawan?';
    var text  = isBatal
        ? 'Apakah Anda yakin ingin membatalkan status wisudawan untuk ' + nama + '? Status akan dikembalikan menjadi Calon Wisudawan.'
        : 'Apakah Anda yakin ingin menyetujui ' + nama + (npm ? ' (' + npm + ')' : '') + ' menjadi Mahasiswa Wisudawan?';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: isBatal ? 'warning' : 'question',
            title: title,
            text: text,
            showCancelButton: true,
            confirmButtonColor: isBatal ? '#dc3545' : '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: isBatal ? 'Ya, Batalkan' : 'Ya, Setujui',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function (result) {
            if (result.isConfirmed) {
                $form.data('confirmed', true);
                $form[0].submit();
            }
        });
    } else if (window.confirm(text)) {
        $form.data('confirmed', true);
        $form[0].submit();
    }
});
</script>
<?= $this->endSection(); ?>
