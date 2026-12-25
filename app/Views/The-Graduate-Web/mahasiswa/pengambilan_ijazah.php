<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<?php
$pendaftaran = $pendaftaran ?? [];
$pengajuan   = $pengajuan ?? null;

$statusForm  = strtoupper((string) ($pengajuan['status'] ?? ''));
$isPending   = ($statusForm === 'MENUNGGU');
$isApproved  = ($statusForm === 'DISETUJUI');
$isRejected  = ($statusForm === 'DITOLAK');
$canEdit     = (! $isPending && ! $isApproved);

$npmDisplay   = (string) ($pendaftaran['npm'] ?? ($user['npm'] ?? '-'));
$namaDisplay  = (string) ($pendaftaran['nama'] ?? ($user['nama'] ?? '-'));
$prodiDisplay = (string) ($pendaftaran['prodi'] ?? '-');
$tglWisudaRaw = ! empty($pendaftaran['tanggal_wisuda']) ? (string) $pendaftaran['tanggal_wisuda'] : (string) ($pendaftaran['tgl_approval_wisudawan'] ?? '');

$formatDate = static function (?string $date): string {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($date);
    return ($ts !== false && $ts > 0) ? date('d/m/Y', $ts) : '-';
};

$valTglPengambilan = old('tanggal_pengambilan', $pengajuan['tanggal_pengambilan'] ?? date('Y-m-d'));
$valJenisPenerima  = old('jenis_penerima', $pengajuan['jenis_penerima'] ?? 'DIRI_SENDIRI');
$valNamaPenerima   = old('nama_penerima', $pengajuan['nama_penerima'] ?? $namaDisplay);
$valHubungan       = old('hubungan_penerima', $pengajuan['hubungan_penerima'] ?? '');
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-book-open text-primary mr-2"></i>Form Pengambilan Ijazah</h1>
    <span class="badge badge-success px-3 py-2 shadow-sm">
        <i class="fas fa-graduation-cap mr-1"></i> Status: Wisudawan
    </span>
</div>

<!-- Banner Status Pengajuan -->
<?php if ($isPending): ?>
    <div class="alert alert-warning border-left-warning shadow-sm mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-hourglass-half fa-2x mr-3 text-warning"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">Status: Menunggu Verifikasi Staf</h5>
                <p class="mb-0">Form pengambilan ijazah Anda telah terkirim dan sedang menunggu verifikasi oleh Staf Akademik.</p>
            </div>
        </div>
    </div>
<?php elseif ($isApproved): ?>
    <div class="alert alert-success border-left-success shadow-sm mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-check-circle fa-2x mr-3 text-success"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">Status: Pengambilan Ijazah Disetujui</h5>
                <p class="mb-0">Pengajuan pengambilan ijazah Anda telah diverifikasi dan disetujui oleh Staf Akademik.</p>
            </div>
        </div>
    </div>
<?php elseif ($isRejected): ?>
    <div class="alert alert-danger border-left-danger shadow-sm mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-times-circle fa-2x mr-3 text-danger"></i>
            <div>
                <h5 class="alert-heading font-weight-bold mb-1">Status: Ditolak / Perlu Perbaikan</h5>
                <p class="mb-1"><strong>Catatan Staf:</strong> <?= esc($pengajuan['catatan_staf'] ?? 'Harap perbaiki data atau berkas yang diunggah.') ?></p>
                <small class="text-gray-700">Silakan perbarui data di bawah ini lalu kirim ulang formulir.</small>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Informasi Wisudawan -->
<div class="card border-left-primary shadow-sm mb-4">
    <div class="card-body py-3">
        <div class="row small">
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="text-muted">NPM</div>
                <div class="font-weight-bold text-gray-900"><?= esc($npmDisplay) ?></div>
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <div class="text-muted">Nama Wisudawan</div>
                <div class="font-weight-bold text-gray-900"><?= esc($namaDisplay) ?></div>
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="text-muted">Program Studi</div>
                <div class="font-weight-bold text-gray-900"><?= esc($prodiDisplay) ?></div>
            </div>
            <div class="col-md-2">
                <div class="text-muted">Tanggal Wisuda</div>
                <div class="font-weight-bold text-gray-900"><?= esc($formatDate($tglWisudaRaw)) ?></div>
            </div>
        </div>
    </div>
</div>

<?php if (! $canEdit && $pengajuan !== null): ?>
<!-- Ringkasan Readonly saat Menunggu Verifikasi / Disetujui -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-clipboard-check mr-1"></i> Ringkasan Pengambilan Ijazah</h6>
        <span class="badge <?= $isApproved ? 'badge-success' : 'badge-warning text-dark' ?> px-3 py-2">
            <?= $isApproved ? 'Disetujui' : 'Menunggu Verifikasi Staf' ?>
        </span>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-sm table-bordered mb-0">
            <tbody>
                <tr>
                    <th class="bg-light" style="width: 30%;">Berkas SKL</th>
                    <td>
                        <?php if (! empty($pengajuan['file_berkas'])): ?>
                            <a href="<?= base_url('graduate/pengambilan_ijazah/berkas/' . rawurlencode($pengajuan['file_berkas'])) ?>" target="_blank" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-eye mr-1"></i> Lihat Berkas Terunggah
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th class="bg-light">Tanggal Pengambilan</th>
                    <td><?= esc($formatDate($pengajuan['tanggal_pengambilan'] ?? null)) ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Penerima Ijazah</th>
                    <td>
                        <strong><?= esc($pengajuan['nama_penerima'] ?? '-') ?></strong>
                        <span class="badge badge-light border ml-1">
                            <?= ($pengajuan['jenis_penerima'] ?? '') === 'PERWAKILAN' ? 'Perwakilan' : 'Diri Sendiri' ?>
                        </span>
                        <?php if (($pengajuan['jenis_penerima'] ?? '') === 'PERWAKILAN' && ! empty($pengajuan['hubungan_penerima'])): ?>
                            <small class="text-muted d-block">Hubungan: <?= esc($pengajuan['hubungan_penerima']) ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<!-- Formulir Pengambilan Ijazah (B-42) -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-edit mr-1"></i> Isian Pengambilan Ijazah</h6>
    </div>
    <div class="card-body">
        <form method="post" action="<?= base_url('graduate/pengambilan_ijazah/submit') ?>" enctype="multipart/form-data" id="formPengambilanIjazah">
            <?= csrf_field() ?>

            <div class="form-row">
                <!-- Unggah Berkas SKL -->
                <div class="form-group col-md-7">
                    <label for="fileBerkas" class="font-weight-bold">
                        Unggah Berkas SKL <span class="text-danger">*</span>
                    </label>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="fileBerkas" name="file_berkas" accept=".pdf,.jpg,.jpeg,.png" <?= empty($pengajuan['file_berkas']) ? 'required' : '' ?>>
                        <label class="custom-file-label text-truncate" for="fileBerkas">Pilih berkas SKL (PDF, JPG, PNG, maks. 5 MB)...</label>
                    </div>
                    <?php if (! empty($pengajuan['file_berkas'])): ?>
                        <small class="form-text text-muted mt-1">
                            Berkas sebelumnya:
                            <a href="<?= base_url('graduate/pengambilan_ijazah/berkas/' . rawurlencode($pengajuan['file_berkas'])) ?>" target="_blank">Lihat berkas terunggah</a>
                            (kosongkan jika tidak ingin mengganti berkas).
                        </small>
                    <?php else: ?>
                        <small class="form-text text-muted">Unggah berkas SKL (Surat Keterangan Lulus). Format: PDF, JPG, JPEG, PNG (maks. 5 MB).</small>
                    <?php endif; ?>
                </div>

                <!-- Tanggal Pengambilan -->
                <div class="form-group col-md-5">
                    <label for="tanggalPengambilan" class="font-weight-bold">Tanggal Pengambilan Ijazah <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="tanggalPengambilan" name="tanggal_pengambilan" value="<?= esc($valTglPengambilan) ?>" min="<?= esc(date('Y-m-d'), 'attr') ?>" required>
                </div>

                <!-- Jenis Penerima (Diri Sendiri / Perwakilan) -->
                <div class="form-group col-md-12">
                    <label class="font-weight-bold d-block">Penerima Ijazah <span class="text-danger">*</span></label>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="penerimaDiriSendiri" name="jenis_penerima" class="custom-control-input" value="DIRI_SENDIRI" <?= ($valJenisPenerima === 'DIRI_SENDIRI') ? 'checked' : '' ?> required>
                        <label class="custom-control-label" for="penerimaDiriSendiri">Diri Sendiri</label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" id="penerimaPerwakilan" name="jenis_penerima" class="custom-control-input" value="PERWAKILAN" <?= ($valJenisPenerima === 'PERWAKILAN') ? 'checked' : '' ?> required>
                        <label class="custom-control-label" for="penerimaPerwakilan">Perwakilan</label>
                    </div>
                </div>

                <!-- Nama Penerima -->
                <div class="form-group col-md-6">
                    <label for="namaPenerima" class="font-weight-bold">Nama Penerima <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="namaPenerima" name="nama_penerima"
                           value="<?= esc($valNamaPenerima) ?>"
                           data-nama-sendiri="<?= esc($namaDisplay, 'attr') ?>"
                           placeholder="Nama lengkap penerima ijazah" required>
                </div>

                <!-- Hubungan Penerima (khusus Perwakilan) -->
                <div class="form-group col-md-6 <?= ($valJenisPenerima === 'PERWAKILAN') ? '' : 'd-none' ?>" id="wrapHubunganPenerima">
                    <label for="hubunganPenerima" class="font-weight-bold">Hubungan dengan Wisudawan (Opsional)</label>
                    <input type="text" class="form-control" id="hubunganPenerima" name="hubungan_penerima"
                           value="<?= esc($valHubungan) ?>"
                           placeholder="Contoh: Orang Tua, Kakak, Saudara">
                </div>
            </div>

            <div class="d-flex justify-content-end border-top pt-3 mt-2">
                <button type="submit" class="btn btn-success font-weight-bold px-4">
                    <i class="fas fa-paper-plane mr-1"></i> <?= $isRejected ? 'Kirim Ulang Form Pengambilan Ijazah' : 'Kirim Form Pengambilan Ijazah' ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- B-32: Data Tambahan (HP, Gmail, LinkedIn) dapat diperbarui dari halaman Pengambilan Ijazah -->
<div class="card shadow mb-4" id="cardDataTambahan">
    <div class="card-header py-3 d-flex align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-address-book mr-1"></i> Data Tambahan</h6>
        <?php if (! empty($dataTambahan['updated_at'])): ?>
            <small class="text-muted">Terakhir diperbarui: <?= esc(date('d/m/Y H:i', strtotime((string) $dataTambahan['updated_at']))) ?></small>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form id="formDataTambahan" method="post" action="<?= base_url('graduate/data_tambahan') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="kembali" value="pengambilan_ijazah">
            <p class="small text-muted mb-3">Perbarui nomor HP, Gmail, dan LinkedIn Anda bila berubah. Gmail ini dipakai sebagai tujuan notifikasi sistem, termasuk notifikasi Tracer Study Lanjutan.</p>
            <?= view('The-Graduate-Web/mahasiswa/_data_tambahan_fields', ['prefill' => $prefillDataTambahan ?? ['no_hp' => '', 'email' => '', 'linkedin' => '']]) ?>
            <div class="text-right mt-3">
                <button type="submit" class="btn btn-primary" id="btnSimpanDataTambahan">
                    <i class="fas fa-save fa-fw"></i> Simpan Data Tambahan
                </button>
            </div>
        </form>
    </div>
</div>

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

    $('#fileBerkas').on('change', function () {
        var name = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass('selected').text(name || 'Pilih berkas...');
    });

    function syncPenerima() {
        var jenis = $('input[name="jenis_penerima"]:checked').val();
        var $nama = $('#namaPenerima');
        var namaSendiri = $nama.data('nama-sendiri') || '';

        if (jenis === 'PERWAKILAN') {
            $('#wrapHubunganPenerima').removeClass('d-none');
            $nama.prop('readonly', false);
            if ($nama.val() === namaSendiri) {
                $nama.val('');
            }
        } else {
            $('#wrapHubunganPenerima').addClass('d-none');
            $nama.val(namaSendiri).prop('readonly', true);
        }
    }

    $('input[name="jenis_penerima"]').on('change', syncPenerima);
    syncPenerima();
});
</script>
<?= $this->endSection(); ?>
