<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->
<?php
use App\Models\SemesterGraduateModel;

$daftarWisudawan       = $daftarWisudawan ?? [];
$daftarSemester        = $daftarSemester ?? [];
$selectedSemester      = $selectedSemester ?? 'SEMUA';
$kataCari              = $kataCari ?? '';
$tautanTracerLanjutan  = $tautanTracerLanjutan ?? '';
$urlDasbor = \App\Libraries\PortalRouter::graduateFolder($role ?? []) === 'prodi' ? 'graduate/prodi' : 'graduate/admin_tendik';
$canManageWisudawan    = \App\Libraries\AccessControl::hasAnyRole($role ?? [], ['tendik', 'staf', 'admin', 'prodi', 'kaprodi']);
$canEkspor             = \App\Libraries\AccessControl::hasAnyRole($role ?? [], ['tendik', 'staf', 'admin']);

$formatDate = static function (?string $date): string {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $time = strtotime($date);
    return ($time !== false && $time > 0) ? date('d/m/Y', $time) : '-';
};
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-graduation-cap text-primary mr-2"></i>Daftar Mahasiswa Wisudawan</h1>
    <a href="<?= base_url($urlDasbor) ?>" class="btn btn-sm btn-outline-secondary shadow-sm">
        <i class="fas fa-arrow-left fa-sm mr-1"></i> Kembali ke Dasbor
    </a>
</div>

<!-- Card Filter: Semester dan Pencarian -->
<div class="card shadow mb-4">
    <div class="card-body py-3">
        <form method="get" action="<?= base_url('graduate/mahasiswa_wisudawan') ?>" class="form-row align-items-end justify-content-between">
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
                <label class="font-weight-bold text-gray-700 small mb-1" for="cariWisudawan">Cari Mahasiswa</label>
                <div class="input-group input-group-sm">
                    <input type="text" class="form-control" id="cariWisudawan" name="q" value="<?= esc($kataCari) ?>" placeholder="Cari NPM, nama, atau prodi...">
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
                    <a href="<?= base_url('graduate/mahasiswa_wisudawan') ?>" class="btn btn-sm btn-outline-secondary shadow-sm">
                        <i class="fas fa-undo fa-sm mr-1"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Card Tabel Mahasiswa Wisudawan -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-sm-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-graduation-cap mr-1"></i> Mahasiswa Berstatus Wisudawan
        </h6>
        <div class="d-flex align-items-center flex-wrap mt-2 mt-sm-0">
            <span class="badge badge-success px-3 py-2 font-weight-bold">
                Total: <?= count($daftarWisudawan) ?> Wisudawan
            </span>
            <?php if ($canEkspor): ?>
            <button type="button" class="btn btn-sm btn-success shadow-sm font-weight-bold ml-2" id="btnEksporWisudawan" data-toggle="modal" data-target="#modalEksporWisudawan">
                <i class="fas fa-file-excel mr-1"></i> Ekspor Excel
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if ($canManageWisudawan && ! empty($daftarWisudawan)): ?>
        <!-- B-37: Toolbar Aksi Massal (Bulk Action) -->
        <div id="bulkActionToolbar" class="alert alert-primary border-left-primary d-none align-items-center justify-content-between flex-wrap py-2 px-3 mb-3 shadow-sm">
            <div class="font-weight-bold text-primary mb-2 mb-md-0">
                <i class="fas fa-check-square mr-1"></i>
                <span id="bulkSelectedCount">0</span> wisudawan dipilih
            </div>
            <div class="d-flex flex-wrap align-items-center">
                <button type="button" class="btn btn-sm btn-primary shadow-sm mr-2" id="btnBulkKirimTracer">
                    <i class="fas fa-paper-plane mr-1"></i> Kirim Notifikasi Tracer Lanjutan
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger shadow-sm mr-2" id="btnBulkBatalWisudawan">
                    <i class="fas fa-undo mr-1"></i> Batalkan Status Massal
                </button>
                <button type="button" class="btn btn-sm btn-light border" id="btnBulkClearSelection">
                    Batal Pilih
                </button>
            </div>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle" width="100%" cellspacing="0">
                <thead class="thead-light text-center">
                    <tr>
                        <?php if ($canManageWisudawan): ?>
                        <th style="width: 3%;">
                            <input type="checkbox" id="checkAllWisudawan" title="Pilih Semua Wisudawan" aria-label="Pilih Semua Wisudawan">
                        </th>
                        <?php endif; ?>
                        <th style="width: 4%;">No</th>
                        <th style="width: 6%;">Foto</th>
                        <th style="width: 12%;">NPM</th>
                        <th style="width: 21%;">Nama Lengkap</th>
                        <th style="width: 15%;">Program Studi</th>
                        <th style="width: 10%;">Semester</th>
                        <th style="width: 10%;">Tgl. Wisuda</th>
                        <th style="width: 9%;">Status</th>
                        <th style="width: 10%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarWisudawan)): ?>
                        <tr>
                            <td colspan="<?= $canManageWisudawan ? 10 : 9 ?>" class="text-center text-muted py-5">
                                <i class="fas fa-info-circle fa-2x d-block mb-2 text-gray-400"></i>
                                Belum ada calon wisudawan yang disetujui menjadi <strong>Wisudawan</strong> pada filter semester ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($daftarWisudawan as $m): ?>
                            <tr>
                                <?php if ($canManageWisudawan): ?>
                                <td class="text-center align-middle">
                                    <input type="checkbox" class="check-wisudawan-item" value="<?= (int) $m['id'] ?>" data-nama="<?= esc($m['nama'], 'attr') ?>" aria-label="Pilih <?= esc($m['nama'], 'attr') ?>">
                                </td>
                                <?php endif; ?>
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
                                <td class="text-center align-middle small font-weight-bold text-gray-800">
                                    <?= ! empty($m['tanggal_wisuda'])
                                        ? $formatDate($m['tanggal_wisuda'])
                                        : (! empty($m['tgl_approval_wisudawan']) ? $formatDate($m['tgl_approval_wisudawan']) : $formatDate($m['tanggal_lulus'] ?? null)) ?>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge badge-success px-2 py-1 shadow-sm">
                                        <i class="fas fa-graduation-cap mr-1"></i> Wisudawan
                                    </span>
                                    <?php
                                    $npmRow        = (string) ($m['npm'] ?? '');
                                    $dikirimPada   = $m['notif_tracer_lanjutan_dikirim_pada'] ?? null;
                                    $jadwalTracer  = \App\Libraries\TracerLanjutanNotifier::hitungJadwalAktif($m, ($tanggalSkMap ?? [])[$npmRow] ?? null);
                                    ?>
                                    <?php if (! empty($dikirimPada)): ?>
                                        <small class="d-block text-success mt-1" title="Notifikasi Tracer Study Lanjutan sudah terkirim">
                                            <i class="fas fa-envelope-open-text mr-1"></i>Tracer: <?= $formatDate($dikirimPada) ?>
                                        </small>
                                    <?php elseif ($jadwalTracer !== null): ?>
                                        <small class="d-block <?= $jadwalTracer['sumber'] === 'manual' ? 'text-primary font-weight-bold' : 'text-muted' ?> mt-1"
                                               title="<?= $jadwalTracer['sumber'] === 'manual' ? 'Jadwal kustom Staf/Prodi (menggantikan otomatis 2 tahun)' : 'Jadwal otomatis 2 tahun sejak SK Yudisium' ?>">
                                            <i class="far fa-clock mr-1"></i><?= $jadwalTracer['sumber'] === 'manual' ? 'Kustom: ' : 'Auto 2 Thn: ' ?><?= $formatDate($jadwalTracer['tanggal']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <?php
                                    $detail = \App\Libraries\DetailWisudawan::susun(
                                        $m,
                                        ($dataTambahanMap ?? [])[$npmRow] ?? null,
                                        ($tanggalSkMap ?? [])[$npmRow] ?? null,
                                        ($angkatanMap ?? [])[$npmRow] ?? null
                                    );
                                    ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary shadow-sm py-1 px-2 btn-detail-wisudawan mb-1"
                                            data-detail="<?= esc(json_encode($detail, JSON_UNESCAPED_UNICODE), 'attr') ?>"
                                            title="Lihat data lengkap <?= esc($m['nama'], 'attr') ?>">
                                        <i class="fas fa-eye fa-xs mr-1"></i> Detail
                                    </button>
                                    <?php if (! $canManageWisudawan): ?>
                                        <span class="badge badge-light border text-muted px-2 py-1">Hanya Lihat</span>
                                    <?php else: ?>
                                        <form method="post" action="<?= base_url('graduate/calon_wisudawan/batal/' . (int) $m['id']) ?>" class="d-inline form-confirm-batal-wisudawan" data-confirm-nama="<?= esc($m['nama'], 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger shadow-sm py-1 px-2" title="Kembalikan ke Calon Wisudawan">
                                                <i class="fas fa-undo fa-xs mr-1"></i> Batalkan
                                            </button>
                                        </form>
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

<?php if ($canManageWisudawan): ?>
<!-- Form Tersembunyi untuk Aksi Massal -->
<form method="post" action="<?= base_url('graduate/mahasiswa_wisudawan/bulk_action') ?>" id="formBulkActionWisudawan" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="bulk_action" id="bulkActionInput" value="">
    <input type="hidden" name="mode_kirim" id="bulkModeKirimInput" value="sekarang">
    <input type="hidden" name="tanggal_kirim" id="bulkTanggalKirimInput" value="">
    <input type="hidden" name="pesan_tambahan" id="bulkPesanTambahanInput" value="">
    <div id="bulkIdsContainer"></div>
</form>

<!-- Modal B-37: Kirim Notifikasi Tracer Study Lanjutan Massal -->
<div class="modal fade" id="modalBulkTracerLanjutan" tabindex="-1" role="dialog" aria-labelledby="modalBulkTracerLanjutanLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="modalBulkTracerLanjutanLabel">
                    <i class="fas fa-paper-plane mr-2"></i> Kirim Notifikasi Tracer Study Lanjutan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small text-gray-700 mb-3">
                    <i class="fas fa-users text-primary mr-1"></i>
                    Notifikasi email undangan <strong>Tracer Study Lanjutan</strong> akan dikirim secara bersamaan ke <strong id="modalBulkCount">0</strong> wisudawan terpilih.
                </div>
                <?php if (! empty($tautanTracerLanjutan)): ?>
                <div class="alert alert-info border-left-info small py-2 px-3 mb-3">
                    <div class="font-weight-bold mb-1"><i class="fas fa-link mr-1"></i> Tautan Google Form yang akan disertakan:</div>
                    <a href="<?= esc($tautanTracerLanjutan, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-break font-weight-bold">
                        <?= esc($tautanTracerLanjutan) ?> <i class="fas fa-external-link-alt fa-xs ml-1"></i>
                    </a>
                </div>
                <?php else: ?>
                <div class="alert alert-warning border-left-warning small py-2 px-3 mb-3">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Perhatian:</strong> Tautan Google Form belum diatur. Email tetap dapat dikirim, namun belum menyertakan tombol link Google Form.
                </div>
                <?php endif; ?>
                <div class="form-group mb-3">
                    <label class="font-weight-bold text-dark small mb-1 d-block">Waktu Pengiriman (B-40)</label>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="modeKirimSekarang" name="modal_mode_kirim" class="custom-control-input" value="sekarang" checked>
                        <label class="custom-control-label small" for="modeKirimSekarang">Kirim Sekarang</label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="modeKirimJadwalkan" name="modal_mode_kirim" class="custom-control-input" value="jadwalkan">
                        <label class="custom-control-label small" for="modeKirimJadwalkan">Jadwalkan Tanggal Kustom</label>
                    </div>
                    <div id="wrapModalTanggalKirim" class="mt-2 d-none">
                        <input type="date" class="form-control form-control-sm" id="modalBulkTanggalKirim" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                        <small class="form-text text-muted">Jadwal kustom akan menggantikan jadwal otomatis 2 tahun agar wisudawan hanya menerima notifikasi 1 kali.</small>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label for="modalBulkPesanTambahan" class="font-weight-bold text-dark small mb-1">
                        Pesan / Tautan Tambahan (Opsional)
                    </label>
                    <textarea class="form-control form-control-sm" id="modalBulkPesanTambahan" rows="3" placeholder="Misal: batas waktu pengisian atau tautan kuesioner Tracer Study Lanjutan..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary btn-sm font-weight-bold" id="btnConfirmBulkKirimTracer">
                    <i class="fas fa-paper-plane mr-1"></i> Kirim Sekarang
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($canEkspor): ?>
<!-- B-68/69: Ekspor data wisudawan ke Excel -->
<div class="modal fade" id="modalEksporWisudawan" tabindex="-1" role="dialog" aria-labelledby="modalEksporWisudawanLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="get" action="<?= base_url('graduate/mahasiswa_wisudawan/ekspor') ?>" id="formEksporWisudawan">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold" id="modalEksporWisudawanLabel">
                        <i class="fas fa-file-excel mr-2"></i> Ekspor Data Wisudawan
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold text-dark small mb-1" for="eksporSemester">Periode Semester</label>
                        <select class="custom-select custom-select-sm" id="eksporSemester" name="semester">
                            <option value="SEMUA" <?= $selectedSemester === 'SEMUA' ? 'selected' : '' ?>>Semua Semester</option>
                            <?php foreach ($daftarSemester as $sem): ?>
                                <option value="<?= esc($sem['kode'], 'attr') ?>" <?= $selectedSemester === $sem['kode'] ? 'selected' : '' ?>>
                                    <?= esc(SemesterGraduateModel::formatNama($sem['nama'] ?? '', $sem['kode'] ?? '')) ?><?= ($sem['status'] ?? '') === 'AKTIF' ? ' (Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="q" value="<?= esc($kataCari, 'attr') ?>">
                        <?php if ($kataCari !== ''): ?>
                            <small class="form-text text-muted">Pencarian "<?= esc($kataCari) ?>" ikut diterapkan.</small>
                        <?php endif; ?>
                    </div>
                    <div class="custom-control custom-checkbox mb-3 d-none" id="wrapEksporTerpilih">
                        <input type="checkbox" class="custom-control-input" id="eksporHanyaTerpilih">
                        <label class="custom-control-label small font-weight-bold" for="eksporHanyaTerpilih">
                            Hanya <span id="eksporJumlahTerpilih">0</span> wisudawan yang dicentang
                        </label>
                    </div>
                    <div id="eksporIdsContainer"></div>
                    <div class="small text-muted">
                        Kolom: NPM, Nama, NIK, Tempat/Tanggal Lahir, Jenis Kelamin, No. HP, E-mail, Alamat, Program Studi,
                        Total SKS, IPK, Semester Kelulusan, Tanggal Yudisium, Tanggal Wisuda, Jenis dan Judul Tugas Akhir.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold" id="btnUnduhEksporWisudawan">
                        <i class="fas fa-download mr-1"></i> Unduh Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal B-63: Data Lengkap Wisudawan (hanya lihat) -->
<div class="modal fade" id="modalDetailWisudawan" tabindex="-1" role="dialog" aria-labelledby="modalDetailWisudawanLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="modalDetailWisudawanLabel">
                    <i class="fas fa-user-graduate mr-2"></i> <span id="detailWisudawanJudul">Data Wisudawan</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detailWisudawanIsi"></div>
            <div class="modal-footer">
                <small class="text-muted mr-auto">Data dari Biodata Wisuda yang disetujui. Hanya untuk dilihat.</small>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- End of Content -->

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<?php $flashMessage = session()->getFlashdata('message'); ?>
<script>
$(function () {
    // B-63: isi modal detail memakai textContent agar data tidak dibaca sebagai HTML.
    $(document).on('click', '.btn-detail-wisudawan', function () {
        var data = $(this).data('detail') || {};
        $('#detailWisudawanJudul').text((data.nama || '-') + ' (' + (data.npm || '-') + ')');
        var $isi = $('#detailWisudawanIsi').empty();
        $.each(data.bagian || {}, function (judul, baris) {
            $('<h6 class="font-weight-bold text-primary border-bottom pb-1 mt-2"></h6>').text(judul).appendTo($isi);
            var $dl = $('<dl class="row mb-2 small"></dl>').appendTo($isi);
            $.each(baris, function (_, kv) {
                $('<dt class="col-sm-4 text-gray-700"></dt>').text(kv[0]).appendTo($dl);
                $('<dd class="col-sm-8 text-gray-900 text-break mb-1"></dd>').text(kv[1]).appendTo($dl);
            });
        });
        $('#modalDetailWisudawan').modal('show');
    });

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

    // B-68/69: ekspor Excel; baris yang dicentang hanya bisa dari daftar periode yang sedang tampil.
    var semesterTampil = <?= json_encode((string) $selectedSemester) ?>;
    $('#modalEksporWisudawan').on('show.bs.modal', function () {
        var jumlah = getSelectedWisudawanIds().length;
        $('#eksporJumlahTerpilih').text(jumlah);
        $('#wrapEksporTerpilih').toggleClass('d-none', jumlah === 0);
        $('#eksporHanyaTerpilih').prop('checked', jumlah > 0).trigger('change');
    });
    $('#eksporHanyaTerpilih').on('change', function () {
        var terpilih = $(this).is(':checked');
        if (terpilih) {
            $('#eksporSemester').val(semesterTampil);
        }
        $('#eksporSemester').prop('disabled', terpilih);
    });
    $('#formEksporWisudawan').on('submit', function () {
        var $wadah = $('#eksporIdsContainer').empty();
        if ($('#eksporHanyaTerpilih').is(':checked')) {
            $wadah.append($('<input>', { type: 'hidden', name: 'semester', value: semesterTampil }));
            getSelectedWisudawanIds().forEach(function (id) {
                $wadah.append($('<input>', { type: 'hidden', name: 'ids[]', value: id }));
            });
        }
        setTimeout(function () { $('#modalEksporWisudawan').modal('hide'); }, 300);
    });

    function getSelectedWisudawanIds() {
        var ids = [];
        $('.check-wisudawan-item:checked').each(function () {
            ids.push($(this).val());
        });
        return ids;
    }

    function refreshBulkToolbar() {
        var $items   = $('.check-wisudawan-item');
        var $checked = $('.check-wisudawan-item:checked');
        var count    = $checked.length;

        $('#bulkSelectedCount').text(count);
        if (count > 0) {
            $('#bulkActionToolbar').removeClass('d-none').addClass('d-flex');
        } else {
            $('#bulkActionToolbar').removeClass('d-flex').addClass('d-none');
        }

        var allChecked = ($items.length > 0 && count === $items.length);
        $('#checkAllWisudawan').prop('checked', allChecked);
        $('#checkAllWisudawan').prop('indeterminate', count > 0 && count < $items.length);
    }

    function submitBulkAction(action, pesanTambahan, modeKirim, tanggalKirim) {
        var ids = getSelectedWisudawanIds();
        if (ids.length === 0) {
            return;
        }
        var $container = $('#bulkIdsContainer').empty();
        ids.forEach(function (id) {
            $container.append($('<input>', { type: 'hidden', name: 'ids[]', value: id }));
        });
        $('#bulkActionInput').val(action);
        $('#bulkModeKirimInput').val(modeKirim || 'sekarang');
        $('#bulkTanggalKirimInput').val(tanggalKirim || '');
        $('#bulkPesanTambahanInput').val(pesanTambahan || '');
        $('#formBulkActionWisudawan')[0].submit();
    }

    $('input[name="modal_mode_kirim"]').on('change', function () {
        var mode = $('input[name="modal_mode_kirim"]:checked').val();
        if (mode === 'jadwalkan') {
            $('#wrapModalTanggalKirim').removeClass('d-none');
            $('#btnConfirmBulkKirimTracer').html('<i class="fas fa-calendar-check mr-1"></i> Simpan Jadwal');
        } else {
            $('#wrapModalTanggalKirim').addClass('d-none');
            $('#btnConfirmBulkKirimTracer').html('<i class="fas fa-paper-plane mr-1"></i> Kirim Sekarang');
        }
    });

    $('#checkAllWisudawan').on('change', function () {
        $('.check-wisudawan-item').prop('checked', $(this).is(':checked'));
        refreshBulkToolbar();
    });

    $(document).on('change', '.check-wisudawan-item', refreshBulkToolbar);

    $('#btnBulkClearSelection').on('click', function () {
        $('.check-wisudawan-item, #checkAllWisudawan').prop('checked', false);
        refreshBulkToolbar();
    });

    $('#btnBulkKirimTracer').on('click', function () {
        var ids = getSelectedWisudawanIds();
        if (ids.length === 0) return;
        $('#modalBulkCount').text(ids.length);
        $('#modalBulkPesanTambahan').val('');
        $('#modeKirimSekarang').prop('checked', true).trigger('change');
        $('#modalBulkTanggalKirim').val('<?= date('Y-m-d') ?>');
        $('#modalBulkTracerLanjutan').modal('show');
    });

    $('#btnConfirmBulkKirimTracer').on('click', function () {
        var ids   = getSelectedWisudawanIds();
        var pesan = $.trim($('#modalBulkPesanTambahan').val() || '');
        var mode  = $('input[name="modal_mode_kirim"]:checked').val() || 'sekarang';
        var tgl   = $.trim($('#modalBulkTanggalKirim').val() || '');
        if (ids.length === 0) return;

        if (mode === 'jadwalkan' && !tgl) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tanggal Wajib Diisi',
                    text: 'Silakan pilih tanggal jadwal pengiriman notifikasi terlebih dahulu.',
                    confirmButtonColor: '#1C476C'
                });
            }
            return;
        }

        var parts  = tgl.split('-');
        var tglFmt = parts.length === 3 ? (parts[2] + '/' + parts[1] + '/' + parts[0]) : tgl;
        var title  = mode === 'jadwalkan' ? 'Konfirmasi Jadwal Pengiriman' : 'Konfirmasi Kirim Massal';
        var text   = mode === 'jadwalkan'
            ? 'Jadwalkan pengiriman Tracer Study Lanjutan untuk ' + ids.length + ' wisudawan terpilih pada tanggal ' + tglFmt + '?'
            : 'Kirim notifikasi Tracer Study Lanjutan sekarang ke ' + ids.length + ' wisudawan terpilih?';

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'question',
                title: title,
                text: text,
                showCancelButton: true,
                confirmButtonColor: '#1C476C',
                cancelButtonColor: '#6c757d',
                confirmButtonText: mode === 'jadwalkan' ? 'Ya, Jadwalkan' : 'Ya, Kirim',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    $('#modalBulkTracerLanjutan').modal('hide');
                    submitBulkAction('kirim_tracer_lanjutan', pesan, mode, mode === 'jadwalkan' ? tgl : '');
                }
            });
        } else if (window.confirm(text)) {
            $('#modalBulkTracerLanjutan').modal('hide');
            submitBulkAction('kirim_tracer_lanjutan', pesan, mode, mode === 'jadwalkan' ? tgl : '');
        }
    });

    $('#btnBulkBatalWisudawan').on('click', function () {
        var ids = getSelectedWisudawanIds();
        if (ids.length === 0) return;

        var text = 'Batalkan status wisudawan untuk ' + ids.length + ' mahasiswa terpilih dan kembalikan ke daftar Calon Wisudawan?';
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Pembatalan Massal',
                text: text,
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Batalkan Semua',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    submitBulkAction('batal_wisudawan', '');
                }
            });
        } else if (window.confirm(text)) {
            submitBulkAction('batal_wisudawan', '');
        }
    });
});

$(document).on('submit', '.form-confirm-batal-wisudawan', function (e) {
    var $form = $(this);
    if ($form.data('confirmed')) {
        return true;
    }

    e.preventDefault();

    var nama = String($form.data('confirm-nama') || '');
    var text = 'Apakah Anda yakin ingin membatalkan status wisudawan untuk ' + nama + '? Status akan dikembalikan menjadi Calon Wisudawan.';

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Batalkan Status Wisudawan?',
            text: text,
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Batalkan',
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
