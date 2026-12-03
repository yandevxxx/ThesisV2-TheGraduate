<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->

<?php
$flashMessage = session()->getFlashdata('message');
$flashIcon    = 'info';
$flashTitle   = '';
$flashText    = '';

if (is_array($flashMessage)) {
    $flashIcon  = (string) ($flashMessage['icon'] ?? 'info');
    $flashTitle = (string) ($flashMessage['title'] ?? '');
    $flashText  = (string) ($flashMessage['text'] ?? '');
} elseif (is_string($flashMessage) && trim($flashMessage) !== '') {
    $flashIcon  = 'info';
    $flashTitle = 'Informasi';
    $flashText  = $flashMessage;
} elseif (session()->getFlashdata('error')) {
    $flashIcon  = 'error';
    $flashTitle = 'Terjadi Kesalahan';
    $flashText  = (string) session()->getFlashdata('error');
} elseif (session()->getFlashdata('success')) {
    $flashIcon  = 'success';
    $flashTitle = 'Berhasil';
    $flashText  = (string) session()->getFlashdata('success');
}
?>
<?php if ($flashText !== '') : ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= esc($flashIcon); ?></p>
        <p id="title" hidden><?= esc($flashTitle); ?></p>
        <p id="text" hidden><?= esc($flashText); ?></p>
    </div>
<?php endif; ?>

<?php
use App\Models\SemesterGraduateModel;

$daftarBerkasPendaftaran = $daftarBerkasPendaftaran ?? [];
$berkasPerPendaftaran    = $berkasPerPendaftaran ?? [];
$daftarSemester          = is_array($daftarSemester ?? null) ? $daftarSemester : [];
$semesterAktif           = (string) ($semesterAktif ?? '');
$statusFilter            = (string) ($statusFilter ?? '');
$kataCari                = (string) ($kataCari ?? '');

$defaultSemester = 'semua';
foreach ($daftarSemester as $sem) {
    if (($sem['status'] ?? '') === 'AKTIF' && ! empty($sem['kode'])) {
        $defaultSemester = (string) $sem['kode'];
        break;
    }
}
$hasActiveFilter = $kataCari !== ''
    || ($statusFilter !== '' && $statusFilter !== 'semua')
    || ($semesterAktif !== '' && $semesterAktif !== $defaultSemester);

$formatDate = static function (?string $date): string {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $time = strtotime($date);
    return ($time !== false && $time > 0) ? date('d/m/Y', $time) : '-';
};

// Siapkan data detail JSON untuk modal preview berkas
$dataDetail = [];
foreach ($daftarBerkasPendaftaran as $p) {
    $dataDetail[$p['id']] = [
        'id'       => $p['id'],
        'npm'      => $p['npm'] ?? '-',
        'nama'     => $p['nama'] ?? '-',
        'prodi'    => $p['prodi'] ?? '-',
        'status'   => $p['status_berkas'] ?? 'MENUNGGU',
        'catatan'  => $p['catatan_berkas'] ?? '',
        'berkas'   => $berkasPerPendaftaran[$p['id']] ?? [],
    ];
}
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-folder-open text-primary mr-2"></i>Verifikasi Berkas Persyaratan Wisuda</h1>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-sm-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Antrean Verifikasi Berkas Mahasiswa</h6>
        <span class="small text-muted">Menampilkan mahasiswa yang telah mengirimkan berkas persyaratan</span>
    </div>
    <div class="card-body">

        <!-- Filter: Pencarian, Status, dan Semester -->
        <div class="bg-light border rounded p-3 mb-3">
            <form method="get" action="<?= base_url('graduate/berkas_wisuda_verifikasi') ?>" class="form-row align-items-end mb-0">
                <div class="form-group col-12 col-md-6 col-lg mb-2 mb-lg-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterCari">Cari Mahasiswa</label>
                    <div class="input-group input-group-sm">
                        <input type="search" class="form-control" id="filterCari" name="cari" placeholder="Cari NPM atau nama..." value="<?= esc($kataCari, 'attr') ?>">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-3 mb-2 mb-lg-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterStatus">Status Berkas</label>
                    <select class="custom-select custom-select-sm" id="filterStatus" name="status">
                        <option value="" <?= ($statusFilter === '' || $statusFilter === 'semua') ? 'selected' : '' ?>>Semua Status</option>
                        <option value="MENUNGGU" <?= ($statusFilter === 'MENUNGGU') ? 'selected' : '' ?>>Menunggu</option>
                        <option value="DISETUJUI" <?= ($statusFilter === 'DISETUJUI') ? 'selected' : '' ?>>Disetujui</option>
                        <option value="DITOLAK" <?= ($statusFilter === 'DITOLAK') ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-3 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterSemester">Pilih Semester</label>
                    <select class="custom-select custom-select-sm" id="filterSemester" name="semester">
                        <option value="semua" <?= ($semesterAktif === 'semua' || $semesterAktif === '') ? 'selected' : '' ?>>Semua Semester</option>
                        <?php foreach ($daftarSemester as $sem) :
                            $labelSem = SemesterGraduateModel::formatNama($sem['nama'] ?? '', $sem['kode'] ?? '');
                        ?>
                            <option value="<?= esc($sem['kode'], 'attr') ?>" <?= ($semesterAktif === (string) ($sem['kode'] ?? '')) ? 'selected' : '' ?>>
                                <?= esc($labelSem) ?><?= (($sem['status'] ?? '') === 'AKTIF') ? ' (Aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-auto mb-0 d-flex align-items-center">
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold mr-2">
                        <i class="fas fa-filter fa-xs mr-1"></i> Filter
                    </button>
                    <?php if ($hasActiveFilter) : ?>
                        <a href="<?= base_url('graduate/berkas_wisuda_verifikasi') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php
        $canVerifyBerkas = \App\Libraries\AccessControl::hasAnyRole($role ?? [], ['tendik', 'staf', 'admin']);
        $hasMenungguRow  = false;
        foreach ($daftarBerkasPendaftaran as $pRow) {
            if (strtoupper((string) ($pRow['status_berkas'] ?? 'MENUNGGU')) === 'MENUNGGU') {
                $hasMenungguRow = true;
                break;
            }
        }
        ?>

        <?php if ($canVerifyBerkas && $hasMenungguRow): ?>
        <!-- B-34b: Toolbar Verifikasi Massal -->
        <div id="bulkBerkasToolbar" class="alert alert-primary border-left-primary d-none align-items-center justify-content-between flex-wrap py-2 px-3 mb-3 shadow-sm">
            <div class="font-weight-bold text-primary mb-2 mb-md-0">
                <i class="fas fa-check-square mr-1"></i>
                <span id="bulkBerkasCount">0</span> pendaftaran dipilih
            </div>
            <div class="d-flex flex-wrap align-items-center">
                <button type="button" class="btn btn-sm btn-success shadow-sm mr-2" id="btnBulkSetujuiBerkas">
                    <i class="fas fa-check-circle mr-1"></i> Setujui Massal
                </button>
                <button type="button" class="btn btn-sm btn-danger shadow-sm mr-2" id="btnBulkTolakBerkas">
                    <i class="fas fa-times-circle mr-1"></i> Tolak Massal
                </button>
                <button type="button" class="btn btn-sm btn-light border" id="btnBulkBerkasClear">
                    Batal Pilih
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr class="text-center">
                        <?php if ($canVerifyBerkas): ?>
                        <th style="width: 3%;">
                            <?php if ($hasMenungguRow): ?>
                                <input type="checkbox" id="checkAllBerkasMenunggu" title="Pilih Semua Berstatus Menunggu" aria-label="Pilih Semua Berstatus Menunggu">
                            <?php endif; ?>
                        </th>
                        <?php endif; ?>
                        <th style="width: 4%;">No</th>
                        <th style="width: 12%;">NPM</th>
                        <th style="width: 24%;">Nama Mahasiswa</th>
                        <th style="width: 16%;">Prodi</th>
                        <th style="width: 12%;">Tanggal Yudisium</th>
                        <th style="width: 13%;">Jumlah Berkas</th>
                        <th style="width: 14%;">Status Berkas</th>
                        <th style="width: 12%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarBerkasPendaftaran)): ?>
                    <tr class="text-center">
                        <td colspan="<?= $canVerifyBerkas ? 9 : 8 ?>" class="text-gray-500 py-4">
                            <i class="fas fa-folder-open fa-2x mb-2 text-gray-300 d-block"></i>
                            Tidak ada data berkas persyaratan wisuda yang sesuai filter.
                        </td>
                    </tr>
                    <?php endif; ?>

                    <?php $no = 1; foreach ($daftarBerkasPendaftaran as $p): 
                        $files = $berkasPerPendaftaran[$p['id']] ?? [];
                        $totalFiles = count($files);
                        $stRow = strtoupper((string) ($p['status_berkas'] ?? 'MENUNGGU'));
                    ?>
                    <tr class="text-center align-middle">
                        <?php if ($canVerifyBerkas): ?>
                        <td>
                            <?php if ($stRow === 'MENUNGGU'): ?>
                                <input type="checkbox" class="check-berkas-item" value="<?= (int) $p['id'] ?>" data-nama="<?= esc($p['nama'], 'attr') ?>" aria-label="Pilih <?= esc($p['nama'], 'attr') ?>">
                            <?php else: ?>
                                <span class="text-muted small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        <td><?= $no++ ?></td>
                        <td class="font-weight-bold"><?= esc($p['npm']) ?></td>
                        <td class="text-left font-weight-bold text-gray-900"><?= esc($p['nama']) ?></td>
                        <td><?= esc($p['prodi'] ?? '-') ?></td>
                        <td><?= esc($formatDate($p['tanggal_lulus'] ?? null)) ?></td>
                        <td>
                            <span class="badge badge-primary px-2 py-1"><i class="fas fa-file-alt mr-1"></i> <?= $totalFiles ?> Berkas</span>
                        </td>
                        <td>
                            <?php 
                            $st = $p['status_berkas'] ?? 'MENUNGGU';
                            if ($st === 'DISETUJUI'): ?>
                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Disetujui</span>
                            <?php elseif ($st === 'DITOLAK'): ?>
                                <span class="badge badge-danger px-2 py-1"><i class="fas fa-times-circle mr-1"></i> Ditolak</span>
                            <?php else: ?>
                                <span class="badge badge-warning px-2 py-1 text-dark"><i class="fas fa-hourglass-half mr-1"></i> Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-primary btn-sm periksa-berkas" data-toggle="tooltip" data-placement="top" title="Periksa Berkas" data-id="<?= esc($p['id']) ?>">
                                <i class="fas fa-search mr-1"></i> Periksa
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- Modal Periksa & Verifikasi Berkas -->
<div class="modal fade" id="modalPeriksaBerkas" tabindex="-1" role="dialog" aria-labelledby="modalPeriksaBerkasLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalPeriksaBerkasLabel"><i class="fas fa-folder-open mr-2"></i> Periksa Dokumen Persyaratan Wisuda</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Info Singkat Mahasiswa -->
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body py-2 px-3">
                        <div class="row align-items-center">
                            <div class="col-sm-8">
                                <h6 class="font-weight-bold text-gray-900 mb-0" id="berkasModalNama">-</h6>
                                <small class="text-muted">NPM: <strong id="berkasModalNpm" class="text-primary">-</strong> | Prodi: <span id="berkasModalProdi">-</span></small>
                            </div>
                            <div class="col-sm-4 text-sm-right mt-2 mt-sm-0">
                                <span id="berkasModalStatusBadge" class="badge badge-warning px-3 py-2 text-dark font-weight-bold">MENUNGGU</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Dokumen Terunggah -->
                <h6 class="font-weight-bold text-gray-800 mb-2"><i class="fas fa-list-alt mr-1"></i> Berkas yang Diunggah Mahasiswa</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm table-hover mb-0">
                        <thead class="thead-light text-center">
                            <tr>
                                <th style="width: 5%;">No</th>
                                <th style="width: 45%;">Nama Persyaratan</th>
                                <th style="width: 20%;">Ukuran File</th>
                                <th style="width: 15%;">Status</th>
                                <th style="width: 15%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="detailBerkasTbody">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Form Verifikasi Berkas -->
                <form id="formVerifikasiBerkas" method="post" action="<?= base_url('graduate/berkasWisudaVerifikasi') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="verifikasiBerkasPendaftaranId" value="">
                    <input type="hidden" name="status" id="verifikasiBerkasStatusInput" value="">

                    <div class="form-group mb-2">
                        <label for="catatanBerkas" class="font-weight-bold text-gray-800">
                            Catatan Verifikasi Berkas <small class="text-muted">(Wajib diisi jika menolak berkas)</small>
                        </label>
                        <textarea class="form-control" id="catatanBerkas" name="catatan_berkas" rows="3" placeholder="Tuliskan catatan perbaikan berkas (misal: scan ijazah buram, toefl kadaluarsa, dsb.)..."></textarea>
                    </div>

                    <div class="d-flex justify-content-end align-items-center mt-3 pt-2 border-top">
                        <button type="button" class="btn btn-secondary mr-auto" data-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-danger mr-2" id="btnTolakBerkas">
                            <i class="fas fa-times-circle mr-1"></i> Tolak Berkas
                        </button>
                        <button type="button" class="btn btn-success" id="btnSetujuiBerkas">
                            <i class="fas fa-check-circle mr-1"></i> Setujui Seluruh Berkas
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<!-- End of Content -->

<?php if ($canVerifyBerkas): ?>
<!-- Form Tersembunyi Verifikasi Massal (B-34b) -->
<form method="post" action="<?= base_url('graduate/berkasWisudaVerifikasiMassal') ?>" id="formBulkVerifikasiBerkas" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="status" id="bulkBerkasStatusInput" value="">
    <input type="hidden" name="catatan_berkas" id="bulkBerkasCatatanInput" value="">
    <div id="bulkBerkasIdsContainer"></div>
</form>

<!-- Modal Tolak Massal (B-34b) -->
<div class="modal fade" id="modalBulkTolakBerkas" tabindex="-1" role="dialog" aria-labelledby="modalBulkTolakBerkasLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold" id="modalBulkTolakBerkasLabel">
                    <i class="fas fa-times-circle mr-2"></i> Tolak Pendaftaran Wisuda Secara Massal
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small text-gray-700 mb-3">
                    <i class="fas fa-exclamation-triangle text-danger mr-1"></i>
                    Anda akan menolak <strong id="modalBulkTolakCount">0</strong> pendaftaran wisuda sekaligus. Alasan/keterangan kekurangan di bawah ini akan tersimpan pada setiap pendaftaran terpilih.
                </div>
                <div class="form-group mb-0">
                    <label for="modalBulkTolakCatatan" class="font-weight-bold text-dark small mb-1">
                        Alasan / Keterangan Kekurangan <span class="text-danger">*</span>
                    </label>
                    <textarea class="form-control form-control-sm" id="modalBulkTolakCatatan" rows="3" placeholder="Tuliskan alasan penolakan atau berkas yang perlu diperbaiki..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger btn-sm font-weight-bold" id="btnConfirmBulkTolakBerkas">
                    <i class="fas fa-times-circle mr-1"></i> Tolak Semua Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>

    <script>
        $(function () {
            var dataDetail = <?= json_encode($dataDetail, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

            // SweetAlert flashdata popup
            var flashData = $('#flashdata');
            if (flashData.length && flashData.data('open')) {
                var icon  = $('#icon').text();
                var title = $('#title').text();
                var text  = $('#text').text();
                if (text && typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: icon || 'info',
                        title: title || (icon === 'success' ? 'Berhasil' : (icon === 'error' ? 'Gagal' : 'Informasi')),
                        text: text,
                        confirmButtonColor: '#1C476C'
                    });
                }
            }

            // Buka Modal Periksa Berkas
            $('.periksa-berkas').on('click', function () {
                var id = $(this).data('id');
                var d  = dataDetail[id];
                if (!d) return;

                $('#verifikasiBerkasPendaftaranId').val(d.id);
                $('#berkasModalNama').text(d.nama);
                $('#berkasModalNpm').text(d.npm);
                $('#berkasModalProdi').text(d.prodi);
                $('#catatanBerkas').val(d.catatan || '');

                var badge = $('#berkasModalStatusBadge');
                badge.removeClass('badge-success badge-danger badge-warning');
                if (d.status === 'DISETUJUI') {
                    badge.addClass('badge-success').text('DISETUJUI');
                } else if (d.status === 'DITOLAK') {
                    badge.addClass('badge-danger').text('DITOLAK');
                } else {
                    badge.addClass('badge-warning text-dark').text('MENUNGGU');
                }

                var tbody = $('#detailBerkasTbody');
                tbody.empty();

                if (!d.berkas || d.berkas.length === 0) {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted py-3">Belum ada berkas yang diunggah.</td></tr>');
                } else {
                    $.each(d.berkas, function (idx, b) {
                        var viewUrl = '<?= base_url('graduate/berkas/view') ?>/' + encodeURIComponent(b.nama_file);
                        var sizeText = b.ukuran_kb ? (b.ukuran_kb + ' KB') : '-';
                        var stBadge = '<span class="badge badge-success px-2 py-1">Diunggah</span>';

                        var rowHtml = '<tr class="text-center align-middle">' +
                                      '<td>' + (idx + 1) + '</td>' +
                                      '<td class="text-left font-weight-bold text-gray-900">' + $('<div>').text(b.nama_persyaratan || '-').html() + '</td>' +
                                      '<td>' + sizeText + '</td>' +
                                      '<td>' + stBadge + '</td>' +
                                      '<td><a href="' + viewUrl + '" target="_blank" class="btn btn-sm btn-info py-0 px-2" title="Lihat Berkas"><i class="fas fa-eye mr-1"></i> Buka</a></td>' +
                                      '</tr>';
                        tbody.append(rowHtml);
                    });
                }

                $('#modalPeriksaBerkas').modal('show');
            });

            // Action Setujui Berkas
            $('#btnSetujuiBerkas').on('click', function () {
                var nama = $('#berkasModalNama').text();
                Swal.fire({
                    title: 'Setujui Berkas?',
                    text: 'Apakah Anda yakin ingin menyetujui seluruh berkas persyaratan wisuda mahasiswa ' + nama + '?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Setujui',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#verifikasiBerkasStatusInput').val('DISETUJUI');
                        $('#formVerifikasiBerkas').submit();
                    }
                });
            });

            // Action Tolak Berkas
            $('#btnTolakBerkas').on('click', function () {
                var catatan = $.trim($('#catatanBerkas').val());
                if (catatan === '') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Catatan Wajib Diisi',
                        text: 'Harap berikan catatan perbaikan atau alasan penolakan berkas mahasiswa.',
                        confirmButtonColor: '#1C476C'
                    });
                    $('#catatanBerkas').focus();
                    return;
                }

                var nama = $('#berkasModalNama').text();
                Swal.fire({
                    title: 'Tolak Berkas?',
                    text: 'Apakah Anda yakin ingin menolak berkas persyaratan wisuda mahasiswa ' + nama + '?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Tolak',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#verifikasiBerkasStatusInput').val('DITOLAK');
                        $('#formVerifikasiBerkas').submit();
                    }
                });
            });

            // B-34b: Bulk select & verifikasi massal (Setujui / Tolak)
            function getSelectedBerkasIds() {
                var ids = [];
                $('.check-berkas-item:checked').each(function () {
                    ids.push($(this).val());
                });
                return ids;
            }

            function refreshBulkBerkasToolbar() {
                var $items   = $('.check-berkas-item');
                var $checked = $('.check-berkas-item:checked');
                var count    = $checked.length;

                $('#bulkBerkasCount').text(count);
                if (count > 0) {
                    $('#bulkBerkasToolbar').removeClass('d-none').addClass('d-flex');
                } else {
                    $('#bulkBerkasToolbar').removeClass('d-flex').addClass('d-none');
                }

                var allChecked = ($items.length > 0 && count === $items.length);
                $('#checkAllBerkasMenunggu').prop('checked', allChecked);
                $('#checkAllBerkasMenunggu').prop('indeterminate', count > 0 && count < $items.length);
            }

            function submitBulkVerifikasiBerkas(status, catatan) {
                var ids = getSelectedBerkasIds();
                if (ids.length === 0) return;

                var $container = $('#bulkBerkasIdsContainer').empty();
                ids.forEach(function (id) {
                    $container.append($('<input>', { type: 'hidden', name: 'ids[]', value: id }));
                });
                $('#bulkBerkasStatusInput').val(status);
                $('#bulkBerkasCatatanInput').val(catatan || '');
                $('#formBulkVerifikasiBerkas')[0].submit();
            }

            $('#checkAllBerkasMenunggu').on('change', function () {
                $('.check-berkas-item').prop('checked', $(this).is(':checked'));
                refreshBulkBerkasToolbar();
            });

            $(document).on('change', '.check-berkas-item', refreshBulkBerkasToolbar);

            $('#btnBulkBerkasClear').on('click', function () {
                $('.check-berkas-item, #checkAllBerkasMenunggu').prop('checked', false);
                refreshBulkBerkasToolbar();
            });

            $('#btnBulkSetujuiBerkas').on('click', function () {
                var ids = getSelectedBerkasIds();
                if (ids.length === 0) return;

                var text = 'Apakah Anda yakin ingin menyetujui ' + ids.length + ' pendaftaran wisuda terpilih sekaligus?';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'question',
                        title: 'Setujui Massal?',
                        text: text,
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Setujui Semua',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            submitBulkVerifikasiBerkas('DISETUJUI', '');
                        }
                    });
                } else if (window.confirm(text)) {
                    submitBulkVerifikasiBerkas('DISETUJUI', '');
                }
            });

            $('#btnBulkTolakBerkas').on('click', function () {
                var ids = getSelectedBerkasIds();
                if (ids.length === 0) return;
                $('#modalBulkTolakCount').text(ids.length);
                $('#modalBulkTolakCatatan').val('');
                $('#modalBulkTolakBerkas').modal('show');
            });

            $('#btnConfirmBulkTolakBerkas').on('click', function () {
                var ids     = getSelectedBerkasIds();
                var catatan = $.trim($('#modalBulkTolakCatatan').val() || '');
                if (ids.length === 0) return;

                if (catatan === '') {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Alasan Penolakan Wajib Diisi',
                            text: 'Harap tuliskan alasan atau keterangan kekurangan sebelum menolak pendaftaran secara massal.',
                            confirmButtonColor: '#1C476C'
                        });
                    }
                    $('#modalBulkTolakCatatan').focus();
                    return;
                }

                var text = 'Tolak ' + ids.length + ' pendaftaran wisuda terpilih dengan alasan yang telah diisi?';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Konfirmasi Penolakan Massal',
                        text: text,
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Tolak Semua',
                        cancelButtonText: 'Batal',
                        reverseButtons: true
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            $('#modalBulkTolakBerkas').modal('hide');
                            submitBulkVerifikasiBerkas('DITOLAK', catatan);
                        }
                    });
                } else if (window.confirm(text)) {
                    $('#modalBulkTolakBerkas').modal('hide');
                    submitBulkVerifikasiBerkas('DITOLAK', catatan);
                }
            });
        });
    </script>

<?= $this->endSection(); ?>

