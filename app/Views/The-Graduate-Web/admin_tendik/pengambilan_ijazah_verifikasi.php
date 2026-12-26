<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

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
$pengajuanList   = $pengajuanList ?? [];
$stats           = $stats ?? ['total' => 0, 'menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
$filterStatus    = (string) ($filterStatus ?? 'ALL');
$kataCari        = (string) ($kataCari ?? '');
$canVerify       = ! empty($canVerify);
$hasActiveFilter = ($filterStatus !== 'ALL') || ($kataCari !== '');

$formatDate = static function (?string $date): string {
    if (empty($date) || $date === '0000-00-00' || str_starts_with($date, '0000-00-00')) {
        return '-';
    }
    $ts = strtotime($date);
    return ($ts !== false && $ts > 0) ? date('d/m/Y', $ts) : '-';
};

$formatDateTime = static function (?string $dt): string {
    if (empty($dt) || str_starts_with($dt, '0000-00-00')) {
        return '-';
    }
    $ts = strtotime($dt);
    return ($ts !== false && $ts > 0) ? date('d/m/Y H:i', $ts) : '-';
};
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-book-open text-primary mr-2"></i>Verifikasi Pengambilan Ijazah
    </h1>
    <a href="<?= base_url('graduate/admin_tendik') ?>" class="btn btn-sm btn-outline-secondary shadow-sm mt-2 mt-sm-0">
        <i class="fas fa-arrow-left fa-sm mr-1"></i> Kembali ke Dasbor
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-list mr-1"></i> Antrean Verifikasi Form Pengambilan Ijazah
        </h6>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap: 0.4rem;">
            <span class="badge badge-primary px-2 py-1">Total: <?= (int) ($stats['total'] ?? 0) ?></span>
            <span class="badge badge-warning text-dark px-2 py-1">Menunggu: <?= (int) ($stats['menunggu'] ?? 0) ?></span>
            <span class="badge badge-success px-2 py-1">Disetujui: <?= (int) ($stats['disetujui'] ?? 0) ?></span>
            <span class="badge badge-danger px-2 py-1">Ditolak: <?= (int) ($stats['ditolak'] ?? 0) ?></span>
        </div>
    </div>

    <div class="card-body">
        <!-- Filter: Pencarian & Status -->
        <div class="bg-light border rounded p-3 mb-3">
            <form method="get" action="<?= base_url('graduate/pengambilan_ijazah_verifikasi') ?>" class="form-row align-items-end mb-0">
                <div class="form-group col-12 col-md-5 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterCari">Cari Wisudawan / Penerima</label>
                    <div class="input-group input-group-sm">
                        <input type="search" class="form-control" id="filterCari" name="cari"
                               placeholder="Cari NPM, nama wisudawan, prodi, atau penerima..."
                               value="<?= esc($kataCari, 'attr') ?>">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                </div>

                <div class="form-group col-12 col-md-4 col-lg-3 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterStatus">Status Verifikasi</label>
                    <select class="custom-select custom-select-sm" id="filterStatus" name="status">
                        <option value="ALL" <?= ($filterStatus === 'ALL') ? 'selected' : '' ?>>Semua Status</option>
                        <option value="MENUNGGU" <?= ($filterStatus === 'MENUNGGU') ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                        <option value="DISETUJUI" <?= ($filterStatus === 'DISETUJUI') ? 'selected' : '' ?>>Disetujui</option>
                        <option value="DITOLAK" <?= ($filterStatus === 'DITOLAK') ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>

                <div class="form-group col-12 col-md-3 col-lg-auto mb-0 d-flex align-items-center">
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold mr-2">
                        <i class="fas fa-filter fa-xs mr-1"></i> Filter
                    </button>
                    <?php if ($hasActiveFilter) : ?>
                        <a href="<?= base_url('graduate/pengambilan_ijazah_verifikasi') ?>" class="btn btn-sm btn-outline-secondary">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Pengajuan -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th style="width: 120px;">NPM</th>
                        <th>Nama Wisudawan</th>
                        <th>Program Studi</th>
                        <th class="text-center text-nowrap" style="width: 130px;">Tgl Pengambilan</th>
                        <th>Penerima</th>
                        <th class="text-center text-nowrap" style="width: 110px;">Berkas SKL</th>
                        <th class="text-center text-nowrap" style="width: 145px;">Status</th>
                        <th class="text-center text-nowrap" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pengajuanList === []): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fas fa-folder-open fa-2x d-block mb-2 text-gray-400"></i>
                                Belum ada form pengambilan ijazah yang masuk<?= $hasActiveFilter ? ' sesuai filter yang dipilih' : '' ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pengajuanList as $idx => $item): ?>
                            <?php
                            $st = strtoupper((string) ($item['status'] ?? 'MENUNGGU'));
                            $badgeClass = 'badge-warning text-dark';
                            $badgeLabel = 'Menunggu';
                            if ($st === 'DISETUJUI') {
                                $badgeClass = 'badge-success';
                                $badgeLabel = 'Disetujui';
                            } elseif ($st === 'DITOLAK') {
                                $badgeClass = 'badge-danger';
                                $badgeLabel = 'Ditolak';
                            }

                            $isPerwakilan = strtoupper((string) ($item['jenis_penerima'] ?? '')) === 'PERWAKILAN';
                            $fileUrl      = ! empty($item['file_berkas'])
                                ? base_url('graduate/pengambilan_ijazah/berkas/' . rawurlencode((string) $item['file_berkas']))
                                : '';
                            ?>
                            <tr>
                                <td class="text-center align-middle font-weight-bold"><?= $idx + 1 ?></td>
                                <td class="align-middle text-nowrap font-weight-bold text-gray-900"><?= esc($item['npm'] ?? '-') ?></td>
                                <td class="align-middle text-gray-900"><?= esc($item['nama'] ?? '-') ?></td>
                                <td class="align-middle"><?= esc($item['prodi'] ?: '-') ?></td>
                                <td class="text-center align-middle text-nowrap"><?= esc($formatDate($item['tanggal_pengambilan'] ?? null)) ?></td>
                                <td class="align-middle">
                                    <div class="font-weight-bold text-gray-900"><?= esc($item['nama_penerima'] ?? '-') ?></div>
                                    <small class="text-muted">
                                        <?= $isPerwakilan ? 'Perwakilan' : 'Diri Sendiri' ?>
                                        <?php if ($isPerwakilan && ! empty($item['hubungan_penerima'])): ?>
                                            &middot; <?= esc($item['hubungan_penerima']) ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <?php if ($fileUrl !== ''): ?>
                                        <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-outline-info text-nowrap">
                                            <i class="fas fa-file-alt mr-1"></i> Lihat
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle">
                                    <span class="badge <?= $badgeClass ?> px-2 py-1 text-nowrap"><?= esc($badgeLabel) ?></span>
                                    <?php if ($st === 'DITOLAK' && ! empty($item['catatan_staf'])): ?>
                                        <div class="small text-danger mt-1 text-left" style="max-width: 180px;">
                                            <?= esc($item['catatan_staf']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-primary text-nowrap btn-detail-verifikasi"
                                            data-id="<?= (int) ($item['id'] ?? 0) ?>"
                                            data-npm="<?= esc((string) ($item['npm'] ?? '-'), 'attr') ?>"
                                            data-nama="<?= esc((string) ($item['nama'] ?? '-'), 'attr') ?>"
                                            data-prodi="<?= esc((string) ($item['prodi'] ?: '-'), 'attr') ?>"
                                            data-tgl-wisuda="<?= esc($formatDate($item['tanggal_wisuda'] ?? null), 'attr') ?>"
                                            data-tgl-ambil="<?= esc($formatDate($item['tanggal_pengambilan'] ?? null), 'attr') ?>"
                                            data-jenis-penerima="<?= esc($isPerwakilan ? 'Perwakilan' : 'Diri Sendiri', 'attr') ?>"
                                            data-nama-penerima="<?= esc((string) ($item['nama_penerima'] ?? '-'), 'attr') ?>"
                                            data-hubungan="<?= esc((string) ($item['hubungan_penerima'] ?? '-'), 'attr') ?>"
                                            data-file-url="<?= esc($fileUrl, 'attr') ?>"
                                            data-file-name="<?= esc((string) ($item['file_berkas'] ?? ''), 'attr') ?>"
                                            data-status="<?= esc($st, 'attr') ?>"
                                            data-catatan="<?= esc((string) ($item['catatan_staf'] ?? ''), 'attr') ?>"
                                            data-verifikator="<?= esc((string) ($item['diverifikasi_oleh'] ?? '-'), 'attr') ?>"
                                            data-verifikasi-pada="<?= esc($formatDateTime($item['diverifikasi_pada'] ?? null), 'attr') ?>">
                                        <i class="fas fa-check-double fa-xs mr-1"></i> <?= $canVerify ? 'Verifikasi' : 'Detail' ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail & Verifikasi Form Pengambilan Ijazah (B-46a) -->
<div class="modal fade" id="modalVerifikasiIjazah" tabindex="-1" role="dialog" aria-labelledby="modalVerifikasiIjazahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="modalVerifikasiIjazahLabel">
                    <i class="fas fa-clipboard-check mr-2"></i>Detail &amp; Verifikasi Pengambilan Ijazah
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-3">
                    <tbody>
                        <tr>
                            <th class="bg-light" style="width: 32%;">NPM / Nama Wisudawan</th>
                            <td><strong id="detNama">-</strong> (<span id="detNpm">-</span>)</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Program Studi</th>
                            <td id="detProdi">-</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Tanggal Wisuda</th>
                            <td id="detTglWisuda">-</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Tanggal Pengambilan</th>
                            <td id="detTglAmbil">-</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Penerima Ijazah</th>
                            <td>
                                <strong id="detNamaPenerima">-</strong>
                                <span class="badge badge-light border ml-1" id="detJenisPenerima">-</span>
                                <div class="small text-muted d-none" id="wrapDetHubungan">Hubungan: <span id="detHubungan">-</span></div>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light">Berkas SKL</th>
                            <td>
                                <a href="#" target="_blank" id="detFileLink" class="btn btn-sm btn-outline-info d-none">
                                    <i class="fas fa-external-link-alt mr-1"></i> Buka Berkas di Tab Baru
                                </a>
                                <span id="detNoFile" class="text-muted small d-none">Tidak ada berkas.</span>
                            </td>
                        </tr>
                        <tr>
                            <th class="bg-light">Status Saat Ini</th>
                            <td>
                                <span class="badge badge-secondary px-2 py-1" id="detStatusBadge">-</span>
                                <div class="small text-muted mt-1 d-none" id="wrapDetVerifInfo">
                                    Diverifikasi oleh <strong id="detVerifikator">-</strong> pada <span id="detVerifPada">-</span>
                                </div>
                            </td>
                        </tr>
                        <tr id="rowDetCatatan" class="d-none">
                            <th class="bg-light">Catatan / Alasan Staf</th>
                            <td id="detCatatanText" class="text-danger">-</td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($canVerify): ?>
                <hr>
                <form method="post" action="<?= base_url('graduate/pengambilanIjazahVerifikasi') ?>" id="formVerifikasiIjazah">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="verifId" value="">
                    <input type="hidden" name="aksi" id="verifAksi" value="">

                    <div class="alert alert-info small d-none" id="infoSudahDiverifikasi" role="alert">
                        <i class="fas fa-info-circle fa-fw"></i>
                        Form ini sudah diverifikasi. Keputusan baru hanya dapat diberikan setelah wisudawan mengirim ulang form (status Menunggu Verifikasi).
                    </div>

                    <div class="form-group mb-3" id="wrapVerifCatatan">
                        <label for="verifCatatan" class="font-weight-bold">
                            Catatan / Alasan Penolakan
                            <span class="text-danger small font-weight-normal">(Wajib diisi jika menolak form)</span>
                        </label>
                        <textarea class="form-control" id="verifCatatan" name="catatan_staf" rows="3" maxlength="1000"
                                  placeholder="Tulis catatan verifikasi atau alasan penolakan (wajib jika menolak)..."></textarea>
                        <div class="invalid-feedback">Alasan penolakan wajib diisi sebelum menolak form.</div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-danger mr-2" id="btnTolakIjazah">
                            <i class="fas fa-times mr-1"></i> Tolak
                        </button>
                        <button type="button" class="btn btn-success" id="btnSetujuiIjazah">
                            <i class="fas fa-check mr-1"></i> Setujui
                        </button>
                    </div>
                </form>
                <?php else: ?>
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script>
$(function () {
    $(document).on('click', '.btn-detail-verifikasi', function () {
        var $btn = $(this);
        var status = ($btn.data('status') || '').toString().toUpperCase();
        var fileUrl = ($btn.data('file-url') || '').toString();
        var jenisPenerima = ($btn.data('jenis-penerima') || '-').toString();
        var hubungan = ($btn.data('hubungan') || '').toString();
        var catatan = ($btn.data('catatan') || '').toString();
        var verifikator = ($btn.data('verifikator') || '-').toString();
        var verifPada = ($btn.data('verifikasi-pada') || '-').toString();

        $('#verifId').val($btn.data('id'));
        $('#detNama').text($btn.data('nama') || '-');
        $('#detNpm').text($btn.data('npm') || '-');
        $('#detProdi').text($btn.data('prodi') || '-');
        $('#detTglWisuda').text($btn.data('tgl-wisuda') || '-');
        $('#detTglAmbil').text($btn.data('tgl-ambil') || '-');
        $('#detNamaPenerima').text($btn.data('nama-penerima') || '-');
        $('#detJenisPenerima').text(jenisPenerima);

        if (jenisPenerima === 'Perwakilan' && hubungan && hubungan !== '-') {
            $('#detHubungan').text(hubungan);
            $('#wrapDetHubungan').removeClass('d-none');
        } else {
            $('#wrapDetHubungan').addClass('d-none');
        }

        if (fileUrl) {
            $('#detFileLink').attr('href', fileUrl).removeClass('d-none');
            $('#detNoFile').addClass('d-none');
        } else {
            $('#detFileLink').addClass('d-none');
            $('#detNoFile').removeClass('d-none');
        }

        var $badge = $('#detStatusBadge');
        $badge.removeClass('badge-warning text-dark badge-success badge-danger badge-secondary');
        if (status === 'DISETUJUI') {
            $badge.addClass('badge-success').text('Disetujui');
        } else if (status === 'DITOLAK') {
            $badge.addClass('badge-danger').text('Ditolak');
        } else {
            $badge.addClass('badge-warning text-dark').text('Menunggu Verifikasi');
        }

        if (verifikator && verifikator !== '-') {
            $('#detVerifikator').text(verifikator);
            $('#detVerifPada').text(verifPada);
            $('#wrapDetVerifInfo').removeClass('d-none');
        } else {
            $('#wrapDetVerifInfo').addClass('d-none');
        }

        if (catatan) {
            $('#detCatatanText').text(catatan);
            $('#rowDetCatatan').removeClass('d-none');
        } else {
            $('#rowDetCatatan').addClass('d-none');
        }

        $('#verifCatatan').val(catatan).removeClass('is-invalid');

        // BUG-24: tombol keputusan hanya untuk form berstatus Menunggu Verifikasi.
        var bisaDiputuskan = (status === '' || status === 'MENUNGGU');
        $('#btnTolakIjazah, #btnSetujuiIjazah').toggleClass('d-none', !bisaDiputuskan);
        $('#wrapVerifCatatan').toggleClass('d-none', !bisaDiputuskan);
        $('#infoSudahDiverifikasi').toggleClass('d-none', bisaDiputuskan);

        $('#modalVerifikasiIjazah').modal('show');
    });

    $('#btnSetujuiIjazah').on('click', function () {
        var nama = $('#detNama').text();
        $('#verifCatatan').removeClass('is-invalid');
        $('#verifAksi').val('DISETUJUI');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'question',
                title: 'Setujui Pengambilan Ijazah?',
                text: 'Form pengambilan ijazah milik ' + nama + ' akan disetujui.',
                showCancelButton: true,
                confirmButtonColor: '#1cc88a',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Setujui',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    $('#formVerifikasiIjazah').submit();
                }
            });
        } else {
            $('#formVerifikasiIjazah').submit();
        }
    });

    $('#btnTolakIjazah').on('click', function () {
        var alasan = $.trim($('#verifCatatan').val());
        if (alasan === '') {
            $('#verifCatatan').addClass('is-invalid').focus();
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Alasan Penolakan Wajib Diisi',
                    text: 'Harap isi alasan penolakan pada kolom catatan sebelum menolak form.',
                    confirmButtonColor: '#e74a3b'
                });
            }
            return;
        }

        $('#verifCatatan').removeClass('is-invalid');
        $('#verifAksi').val('DITOLAK');
        var nama = $('#detNama').text();

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Tolak Pengambilan Ijazah?',
                text: 'Form pengambilan ijazah milik ' + nama + ' akan ditolak dan mahasiswa dapat memperbaikinya.',
                showCancelButton: true,
                confirmButtonColor: '#e74a3b',
                cancelButtonColor: '#858796',
                confirmButtonText: 'Ya, Tolak',
                cancelButtonText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) {
                    $('#formVerifikasiIjazah').submit();
                }
            });
        } else {
            $('#formVerifikasiIjazah').submit();
        }
    });
});
</script>
<?= $this->endSection(); ?>
