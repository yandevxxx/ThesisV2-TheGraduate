<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<?php
use App\Controllers\TheGraduateWeb\StatusIjazahController;
use App\Models\StatusIjazahModel;

$flashMessage = session()->getFlashdata('message');
if (is_array($flashMessage) && ($flashMessage['text'] ?? '') !== '') : ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= esc((string) ($flashMessage['icon'] ?? 'info')); ?></p>
        <p id="title" hidden><?= esc((string) ($flashMessage['title'] ?? '')); ?></p>
        <p id="text" hidden><?= esc((string) $flashMessage['text']); ?></p>
    </div>
<?php endif; ?>

<?php
$lulusanList        = $lulusanList ?? [];
$stats              = $stats ?? ['total' => 0];
$filterStatus       = (string) ($filterStatus ?? 'ALL');
$kataCari           = (string) ($kataCari ?? '');
$canUbah            = ! empty($canUbah);
$filterSemester     = (string) ($filterSemester ?? 'ALL');
$rekapPeriode       = $rekapPeriode ?? [];
$hasActiveFilter    = ($filterSemester !== 'ALL') || ($filterStatus !== 'ALL') || ($kataCari !== '');
$daftarPeriode      = $daftarPeriode ?? [];
$selectedPeriode    = (string) ($selectedPeriode ?? '');
$infoPengambilanMap = $infoPengambilanMap ?? [];
$infoAktif          = ($selectedPeriode !== '' && isset($infoPengambilanMap[$selectedPeriode]))
    ? $infoPengambilanMap[$selectedPeriode]
    : null;

$badgeIjazah = [
    StatusIjazahModel::BELUM_SIAP    => 'badge-secondary',
    StatusIjazahModel::SIAP_DIAMBIL  => 'badge-info',
    StatusIjazahModel::SUDAH_DIAMBIL => 'badge-success',
];
$badgeForm = [
    'MENUNGGU'  => ['badge-warning text-dark', 'Menunggu Verifikasi'],
    'DISETUJUI' => ['badge-success', 'Disetujui'],
    'DITOLAK'   => ['badge-danger', 'Ditolak'],
];

$formatDate = static function (?string $date): string {
    $ts = ($date === null || $date === '' || str_starts_with($date, '0000')) ? false : strtotime($date);
    return ($ts !== false && $ts > 0) ? date('d/m/Y', $ts) : '-';
};
$formatDateTime = static function (?string $dt): string {
    $ts = ($dt === null || $dt === '' || str_starts_with($dt, '0000')) ? false : strtotime($dt);
    return ($ts !== false && $ts > 0) ? date('d/m/Y H:i', $ts) : '-';
};
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">
        <i class="fas fa-certificate text-primary mr-2"></i>Status Ijazah
    </h1>
    <a href="<?= base_url('graduate/pengambilan_ijazah_verifikasi') ?>" class="btn btn-sm btn-outline-secondary shadow-sm mt-2 mt-sm-0">
        <i class="fas fa-book-open fa-sm mr-1"></i> Verifikasi Pengambilan Ijazah
    </a>
</div>

<!-- Pengaturan Informasi Pengambilan Ijazah per Periode (B-57) -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-envelope-open-text mr-1"></i> Pengaturan Info Pengambilan Ijazah per Periode (Email Siap Diambil)
        </h6>
        <span class="badge <?= $infoAktif !== null ? 'badge-success' : 'badge-warning text-dark' ?> px-2 py-1 mt-2 mt-md-0" id="badgeStatusInfoPeriode">
            <?= $infoAktif !== null ? 'Sudah Diatur' : 'Belum Diatur' ?>
        </span>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-3">
            Lokasi, jadwal pengambilan, dan dokumen yang harus dibawa di bawah ini akan otomatis dicantumkan dalam email notifikasi ke Gmail mahasiswa saat status ijazah diubah menjadi <strong>Siap Diambil</strong>.
        </p>

        <?php if ($daftarPeriode === []) : ?>
            <div class="alert alert-light border text-muted small mb-0">
                <i class="fas fa-info-circle mr-1"></i> Belum ada data periode semester. Silakan tambahkan periode pada menu <strong>Semester</strong> terlebih dahulu.
            </div>
        <?php else : ?>
            <form method="post" action="<?= base_url('graduate/status_ijazah/info_pengambilan') ?>" id="formInfoPengambilanIjazah">
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label for="infoPeriode" class="font-weight-bold small">Periode / Semester <span class="text-danger">*</span></label>
                        <select class="custom-select custom-select-sm" id="infoPeriode" name="kode_semester" required>
                            <?php foreach ($daftarPeriode as $kodeSem => $semInfo) : ?>
                                <?php $sudahDiatur = isset($infoPengambilanMap[$kodeSem]); ?>
                                <option value="<?= esc((string) $kodeSem, 'attr') ?>" <?= ((string) $kodeSem === $selectedPeriode) ? 'selected' : '' ?>>
                                    <?= esc((string) ($semInfo['label'] ?? $kodeSem)) ?>
                                    <?= ! empty($semInfo['aktif']) ? ' (Aktif)' : '' ?>
                                    <?= $sudahDiatur ? ' ✓' : ' (Belum diatur)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-7">
                        <label for="infoLokasi" class="font-weight-bold small">Lokasi Pengambilan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" id="infoLokasi" name="lokasi" maxlength="255"
                               value="<?= esc((string) ($infoAktif['lokasi'] ?? ''), 'attr') ?>"
                               placeholder="Contoh: Ruang Akademik Lantai 2, Gedung Universitas YARSI"
                               <?= $canUbah ? 'required' : 'readonly' ?>>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="infoJadwal" class="font-weight-bold small">Jadwal Pengambilan <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="infoJadwal" name="jadwal_pengambilan" rows="3" maxlength="2000"
                                  placeholder="Contoh: Senin - Jumat, pukul 09.00 - 15.00 WIB (10 - 24 Januari 2027)"
                                  <?= $canUbah ? 'required' : 'readonly' ?>><?= esc((string) ($infoAktif['jadwal_pengambilan'] ?? '')) ?></textarea>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="infoDokumen" class="font-weight-bold small">Dokumen yang Harus Dibawa <span class="text-danger">*</span></label>
                        <textarea class="form-control form-control-sm" id="infoDokumen" name="dokumen_dibawa" rows="3" maxlength="2000"
                                  placeholder="Contoh:&#10;1. KTP / Kartu Identitas asli&#10;2. Berkas SKL asli&#10;3. Surat kuasa bermeterai (jika diwakilkan)"
                                  <?= $canUbah ? 'required' : 'readonly' ?>><?= esc((string) ($infoAktif['dokumen_dibawa'] ?? '')) ?></textarea>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between pt-2 border-top">
                    <small class="text-muted" id="infoUpdatedMeta">
                        <?php if ($infoAktif !== null && ! empty($infoAktif['updated_at'])) : ?>
                            Terakhir diperbarui oleh <strong><?= esc((string) ($infoAktif['diperbarui_oleh_nama'] ?? 'Staf')) ?></strong> pada <?= esc($formatDateTime($infoAktif['updated_at'])) ?>
                        <?php else : ?>
                            Belum ada informasi pengambilan yang tersimpan untuk periode ini.
                        <?php endif; ?>
                    </small>
                    <?php if ($canUbah) : ?>
                        <button type="submit" class="btn btn-sm btn-primary font-weight-bold mt-2 mt-sm-0" id="btnSimpanInfoPengambilan">
                            <i class="fas fa-save mr-1"></i> Simpan Info Pengambilan
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Rekap jumlah per periode (B-58) -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-chart-bar mr-1"></i> Rekap Pengambilan Ijazah per Periode
        </h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" id="tabelRekapPeriode">
                <thead class="thead-light">
                    <tr>
                        <th>Periode</th>
                        <?php foreach (StatusIjazahModel::LABEL as $label) : ?>
                            <th class="text-center text-nowrap"><?= esc($label) ?></th>
                        <?php endforeach; ?>
                        <th class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rekapPeriode === []) : ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada lulusan pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rekapPeriode as $kodeSem => $rekap) : ?>
                        <tr>
                            <td>
                                <?php if ((string) $kodeSem !== '') : ?>
                                    <a href="<?= base_url('graduate/status_ijazah') . '?semester=' . rawurlencode((string) $kodeSem) ?>"><?= esc($rekap['label']) ?></a>
                                <?php else : ?>
                                    <?= esc($rekap['label']) ?>
                                <?php endif; ?>
                            </td>
                            <?php foreach (array_keys(StatusIjazahModel::LABEL) as $kode) : ?>
                                <td class="text-center"><?= (int) $rekap[$kode] ?></td>
                            <?php endforeach; ?>
                            <td class="text-center font-weight-bold"><?= (int) $rekap['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if (count($rekapPeriode) > 1) : ?>
                <tfoot class="font-weight-bold bg-light">
                    <tr>
                        <td>Total</td>
                        <?php foreach (array_keys(StatusIjazahModel::LABEL) as $kode) : ?>
                            <td class="text-center"><?= (int) ($stats[$kode] ?? 0) ?></td>
                        <?php endforeach; ?>
                        <td class="text-center"><?= (int) $stats['total'] ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-list mr-1"></i> Status Ijazah per Lulusan
        </h6>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap: 0.4rem;">
            <span class="badge badge-primary px-2 py-1">Total: <?= (int) ($stats['total'] ?? 0) ?></span>
            <?php foreach (StatusIjazahModel::LABEL as $kode => $label) : ?>
                <span class="badge <?= $badgeIjazah[$kode] ?> px-2 py-1"><?= esc($label) ?>: <?= (int) ($stats[$kode] ?? 0) ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card-body">
        <div class="bg-light border rounded p-3 mb-3">
            <form method="get" action="<?= base_url('graduate/status_ijazah') ?>" class="form-row align-items-end mb-0">
                <div class="form-group col-12 col-md-6 col-lg-3 mb-2 mb-lg-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterSemester">Periode / Semester</label>
                    <select class="custom-select custom-select-sm" id="filterSemester" name="semester">
                        <option value="ALL">Semua Periode</option>
                        <?php foreach ($daftarPeriode as $kodeSem => $semInfo) : ?>
                            <option value="<?= esc((string) $kodeSem, 'attr') ?>" <?= (string) $kodeSem === $filterSemester ? 'selected' : '' ?>><?= esc($semInfo['label']) ?><?= ! empty($semInfo['aktif']) ? ' (Aktif)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-3 mb-2 mb-lg-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterCari">Cari Lulusan</label>
                    <div class="input-group input-group-sm">
                        <input type="search" class="form-control" id="filterCari" name="cari"
                               placeholder="Cari NPM, nama, atau program studi..."
                               value="<?= esc($kataCari, 'attr') ?>">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                    </div>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-3 mb-2 mb-lg-0">
                    <label class="small font-weight-bold text-gray-700 mb-1" for="filterStatus">Status Ijazah</label>
                    <select class="custom-select custom-select-sm" id="filterStatus" name="status">
                        <option value="ALL" <?= $filterStatus === 'ALL' ? 'selected' : '' ?>>Semua Status</option>
                        <?php foreach (StatusIjazahController::labelFilterStatus() as $kode => $label) : ?>
                            <option value="<?= esc($kode, 'attr') ?>" <?= $filterStatus === $kode ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group col-12 col-md-6 col-lg-3 mb-0 d-flex flex-wrap align-items-center" style="row-gap: 0.4rem;">
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold mr-2">
                        <i class="fas fa-filter fa-xs mr-1"></i> Filter
                    </button>
                    <?php if ($hasActiveFilter) : ?>
                        <a href="<?= base_url('graduate/status_ijazah') ?>" class="btn btn-sm btn-outline-secondary mr-2">Reset</a>
                    <?php endif; ?>
                    <a href="<?= base_url('graduate/status_ijazah/ekspor') . '?' . esc(http_build_query(['semester' => $filterSemester, 'status' => $filterStatus, 'cari' => $kataCari])) ?>"
                       class="btn btn-sm btn-success" id="btnEksporRekap">
                        <i class="fas fa-file-excel fa-xs mr-1"></i> Ekspor Excel
                    </a>
                </div>
            </form>
        </div>

        <?php if ($canUbah) : ?>
        <!-- Toolbar B-82: Kirim Pengingat Ambil Ijazah (Massal) -->
        <div class="d-flex flex-wrap align-items-center justify-content-between bg-light border rounded px-3 py-2 mb-3" id="toolbarPengingatIjazah">
            <div class="small text-gray-700 mb-1 mb-sm-0">
                <i class="fas fa-bell text-warning mr-1"></i>
                <strong id="jmlPengingatTerpilih">0</strong> lulusan belum mengambil ijazah dipilih untuk pengingat email.
            </div>
            <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold text-nowrap" id="btnKirimPengingatMassal" disabled>
                <i class="fas fa-paper-plane fa-xs mr-1"></i> Kirim Pengingat Terpilih
            </button>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr>
                        <?php if ($canUbah) : ?>
                            <th class="text-center" style="width: 38px;">
                                <input type="checkbox" id="checkAllPengingat" title="Pilih semua lulusan yang belum mengambil ijazah">
                            </th>
                        <?php endif; ?>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th style="width: 120px;">NPM</th>
                        <th>Nama Lulusan</th>
                        <th>Program Studi</th>
                        <th>Periode</th>
                        <th class="text-center text-nowrap" style="width: 120px;">Tgl Wisuda</th>
                        <th class="text-center text-nowrap" style="width: 150px;">Form Pengambilan</th>
                        <th class="text-nowrap" style="width: 200px;">Status Ijazah</th>
                        <th class="text-center text-nowrap" style="width: 145px;">Pengingat Terakhir</th>
                        <th class="text-center text-nowrap" style="width: 150px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($lulusanList === []) : ?>
                        <tr>
                            <td colspan="<?= $canUbah ? 11 : 10 ?>" class="text-center text-muted py-5">
                                <i class="fas fa-folder-open fa-2x d-block mb-2 text-gray-400"></i>
                                Belum ada lulusan berstatus Wisudawan<?= $hasActiveFilter ? ' sesuai filter yang dipilih' : '' ?>.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($lulusanList as $idx => $item) : ?>
                            <?php
                            $stIjazah       = $item['status_ijazah'];
                            $belumDiambil   = ($stIjazah !== StatusIjazahModel::SUDAH_DIAMBIL);
                            $pengingatPada  = (string) ($item['pengingat_terakhir_pada'] ?? '');
                            $form           = $badgeForm[$item['status_form']] ?? ['badge-light border text-muted', 'Belum Mengisi'];
                            $riwayat        = array_map(static fn (array $r): array => [
                                'pada' => $formatDateTime($r['dicatat_pada'] ?? null),
                                'dari' => ($r['status_lama'] ?? null) !== null ? StatusIjazahModel::label($r['status_lama']) : '-',
                                'ke'   => StatusIjazahModel::label($r['status_baru'] ?? null),
                                'oleh' => (string) ($r['dicatat_oleh_nama'] ?? '-'),
                            ], $item['riwayat']);
                            ?>
                            <tr>
                                <?php if ($canUbah) : ?>
                                    <td class="text-center align-middle">
                                        <?php if ($belumDiambil) : ?>
                                            <input type="checkbox" class="cb-pengingat-ijazah"
                                                   value="<?= esc($item['npm'], 'attr') ?>"
                                                   data-nama="<?= esc($item['nama'] ?: $item['npm'], 'attr') ?>">
                                        <?php else : ?>
                                            <span class="text-muted small" title="Ijazah sudah diambil">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="text-center align-middle font-weight-bold"><?= $idx + 1 ?></td>
                                <td class="align-middle text-nowrap font-weight-bold text-gray-900"><?= esc($item['npm']) ?></td>
                                <td class="align-middle text-gray-900"><?= esc($item['nama'] ?: '-') ?></td>
                                <td class="align-middle"><?= esc($item['prodi'] ?: '-') ?></td>
                                <td class="align-middle"><?= esc($daftarPeriode[trim($item['kode_semester'])]['label'] ?? '-') ?></td>
                                <td class="text-center align-middle text-nowrap"><?= esc($formatDate($item['tanggal_wisuda'])) ?></td>
                                <td class="text-center align-middle">
                                    <span class="badge <?= $form[0] ?> px-2 py-1 text-nowrap"><?= esc($form[1]) ?></span>
                                </td>
                                <td class="align-middle">
                                    <span class="badge <?= $badgeIjazah[$stIjazah] ?> px-2 py-1 text-nowrap" data-status-ijazah="<?= esc($stIjazah, 'attr') ?>">
                                        <?= esc(StatusIjazahModel::label($stIjazah)) ?>
                                    </span>
                                    <?php if ($item['dicatat_oleh_nama'] !== '') : ?>
                                        <div class="small text-muted mt-1">
                                            <?= esc($item['dicatat_oleh_nama']) ?> &middot; <?= esc($formatDateTime($item['dicatat_pada'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center align-middle text-nowrap small">
                                    <?= $pengingatPada !== '' ? esc($formatDateTime($pengingatPada)) : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="text-center align-middle text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary text-nowrap btn-status-ijazah"
                                            data-npm="<?= esc($item['npm'], 'attr') ?>"
                                            data-nama="<?= esc($item['nama'] ?: '-', 'attr') ?>"
                                            data-prodi="<?= esc($item['prodi'] ?: '-', 'attr') ?>"
                                            data-status="<?= esc($stIjazah, 'attr') ?>"
                                            data-form-disetujui="<?= $item['status_form'] === 'DISETUJUI' ? '1' : '0' ?>"
                                            data-info-periode="<?= isset($infoPengambilanMap[trim($item['kode_semester'])]) ? '1' : '0' ?>"
                                            data-form-label="<?= esc($form[1], 'attr') ?>"
                                            data-riwayat="<?= esc((string) json_encode($riwayat), 'attr') ?>">
                                        <i class="fas fa-<?= $canUbah ? 'edit' : 'history' ?> fa-xs mr-1"></i> <?= $canUbah ? 'Ubah' : 'Riwayat' ?>
                                    </button>
                                    <?php if ($canUbah && $belumDiambil) : ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-warning text-dark text-nowrap ml-1 btn-kirim-pengingat-satuan"
                                                data-npm="<?= esc($item['npm'], 'attr') ?>"
                                                data-nama="<?= esc($item['nama'] ?: $item['npm'], 'attr') ?>"
                                                title="Kirim pengingat ambil ijazah ke Gmail lulusan ini">
                                            <i class="fas fa-bell fa-xs"></i>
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

<!-- Modal Ubah Status & Riwayat (B-47) -->
<div class="modal fade" id="modalStatusIjazah" tabindex="-1" role="dialog" aria-labelledby="modalStatusIjazahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="modalStatusIjazahLabel">
                    <i class="fas fa-certificate mr-2"></i>Status Ijazah
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-sm table-bordered mb-3">
                    <tbody>
                        <tr>
                            <th class="bg-light" style="width: 32%;">NPM / Nama Lulusan</th>
                            <td><strong id="stNama">-</strong> (<span id="stNpm">-</span>)</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Program Studi</th>
                            <td id="stProdi">-</td>
                        </tr>
                        <tr>
                            <th class="bg-light">Form Pengambilan</th>
                            <td id="stForm">-</td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($canUbah) : ?>
                <form method="post" action="<?= base_url('graduate/status_ijazah') ?>" id="formStatusIjazah" class="mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="npm" id="stInputNpm" value="">
                    <div class="form-group mb-2">
                        <label for="stSelect" class="font-weight-bold">Status Ijazah</label>
                        <select class="custom-select" id="stSelect" name="status">
                            <?php foreach (StatusIjazahModel::LABEL as $kode => $label) : ?>
                                <option value="<?= esc($kode, 'attr') ?>"><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted d-none" id="stHintSudah">
                            <i class="fas fa-info-circle mr-1"></i>"Sudah Diambil" baru dapat dipilih setelah form pengambilan ijazah disetujui.
                        </small>
                        <small class="form-text text-info d-none" id="stHintSiap">
                            <i class="fas fa-envelope mr-1"></i>Menyimpan status "Siap Diambil" akan otomatis mengirim email notifikasi (lokasi, jadwal, dan dokumen) ke Gmail mahasiswa.
                        </small>
                        <small class="form-text text-danger d-none" id="stHintInfoKosong">
                            <i class="fas fa-exclamation-triangle mr-1"></i>Info pengambilan untuk periode lulusan ini belum diisi. Isi lokasi, jadwal, dan dokumennya terlebih dahulu.
                        </small>
                    </div>
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-secondary mr-2" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary" id="stSimpan">
                            <i class="fas fa-save mr-1"></i> Simpan Status
                        </button>
                    </div>
                </form>
                <?php endif; ?>

                <h6 class="font-weight-bold text-gray-800 mb-2"><i class="fas fa-history mr-1"></i> Riwayat Perubahan</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-nowrap">Tanggal</th>
                                <th>Dari</th>
                                <th>Menjadi</th>
                                <th>Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody id="stRiwayat"></tbody>
                    </table>
                </div>

                <?php if (! $canUbah) : ?>
                <div class="d-flex justify-content-end mt-3">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($canUbah) : ?>
<!-- Modal B-82: Konfirmasi Kirim Pengingat Ambil Ijazah -->
<div class="modal fade" id="modalKirimPengingatIjazah" tabindex="-1" role="dialog" aria-labelledby="modalKirimPengingatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title font-weight-bold" id="modalKirimPengingatLabel">
                    <i class="fas fa-bell mr-2"></i>Kirim Pengingat Ambil Ijazah
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" action="<?= base_url('graduate/status_ijazah/pengingat') ?>" id="formKirimPengingatIjazah">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_semester" value="<?= esc($filterSemester, 'attr') ?>">
                <input type="hidden" name="filter_status" value="<?= esc($filterStatus, 'attr') ?>">
                <input type="hidden" name="filter_cari" value="<?= esc($kataCari, 'attr') ?>">
                <div id="pengingatNpmsContainer"></div>

                <div class="modal-body">
                    <div class="alert alert-light border small mb-3" id="pengingatRingkasanTarget">
                        Email pengingat pengambilan ijazah akan langsung dikirim ke Gmail lulusan terpilih.
                    </div>
                    <div class="form-group mb-0">
                        <label for="pengingatCatatan" class="font-weight-bold small text-gray-700">
                            Catatan Tambahan (Opsional)
                        </label>
                        <textarea class="form-control form-control-sm" id="pengingatCatatan" name="catatan" rows="3" maxlength="500"
                                  placeholder="Misal: Mohon segera mengambil ijazah sebelum akhir bulan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-warning text-dark font-weight-bold">
                        <i class="fas fa-paper-plane mr-1"></i> Ya, Kirim Pengingat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script>
$(function () {
    var infoPengambilanMap = <?= json_encode(array_map(static function (array $row) use ($formatDateTime): array {
        return [
            'lokasi'               => (string) ($row['lokasi'] ?? ''),
            'jadwal_pengambilan'   => (string) ($row['jadwal_pengambilan'] ?? ''),
            'dokumen_dibawa'       => (string) ($row['dokumen_dibawa'] ?? ''),
            'diperbarui_oleh_nama' => (string) ($row['diperbarui_oleh_nama'] ?? 'Staf'),
            'updated_at_fmt'       => $formatDateTime($row['updated_at'] ?? null),
        ];
    }, $infoPengambilanMap), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    $('#infoPeriode').on('change', function () {
        var kode = ($(this).val() || '').toString();
        var data = infoPengambilanMap[kode] || null;
        var $badge = $('#badgeStatusInfoPeriode');

        if (data) {
            $('#infoLokasi').val(data.lokasi);
            $('#infoJadwal').val(data.jadwal_pengambilan);
            $('#infoDokumen').val(data.dokumen_dibawa);
            $badge.removeClass('badge-warning text-dark').addClass('badge-success').text('Sudah Diatur');
            $('#infoUpdatedMeta').html('Terakhir diperbarui oleh <strong>' + $('<div>').text(data.diperbarui_oleh_nama).html() + '</strong> pada ' + $('<div>').text(data.updated_at_fmt).html());
        } else {
            $('#infoLokasi').val('');
            $('#infoJadwal').val('');
            $('#infoDokumen').val('');
            $badge.removeClass('badge-success').addClass('badge-warning text-dark').text('Belum Diatur');
            $('#infoUpdatedMeta').text('Belum ada informasi pengambilan yang tersimpan untuk periode ini.');
        }
    });

    var infoPeriodeTersedia = false;

    function syncHintSiap() {
        var isSiap = ($('#stSelect').val() === 'SIAP_DIAMBIL');
        $('#stHintSiap').toggleClass('d-none', ! isSiap || ! infoPeriodeTersedia);
        $('#stHintInfoKosong').toggleClass('d-none', ! isSiap || infoPeriodeTersedia);
    }

    $('#stSelect').on('change', syncHintSiap);

    $(document).on('click', '.btn-status-ijazah', function () {
        var $btn = $(this);
        var status = ($btn.data('status') || 'BELUM_SIAP').toString();
        var formDisetujui = String($btn.data('form-disetujui')) === '1';
        var riwayat = $btn.data('riwayat') || [];
        infoPeriodeTersedia = String($btn.data('info-periode')) === '1';

        $('#stNama').text($btn.data('nama') || '-');
        $('#stNpm').text($btn.data('npm') || '-');
        $('#stProdi').text($btn.data('prodi') || '-');
        $('#stForm').text($btn.data('form-label') || '-');
        $('#stInputNpm').val($btn.data('npm'));

        var $opsiSudah = $('#stSelect option[value="SUDAH_DIAMBIL"]');
        $opsiSudah.prop('disabled', ! formDisetujui && status !== 'SUDAH_DIAMBIL');
        $('#stHintSudah').toggleClass('d-none', formDisetujui);
        $('#stSelect').val(status);
        syncHintSiap();

        var $body = $('#stRiwayat').empty();
        if (! riwayat.length) {
            $body.append($('<tr>').append($('<td colspan="4" class="text-center text-muted small">').text('Belum ada perubahan status yang dicatat.')));
        }
        $.each(riwayat, function (_, r) {
            $body.append($('<tr>')
                .append($('<td class="text-nowrap">').text(r.pada))
                .append($('<td>').text(r.dari))
                .append($('<td class="font-weight-bold">').text(r.ke))
                .append($('<td>').text(r.oleh)));
        });

        $('#modalStatusIjazah').modal('show');
    });

    // B-82: Pilih lulusan & kirim pengingat ambil ijazah (satuan maupun massal)
    function syncPengingatToolbar() {
        var $all = $('.cb-pengingat-ijazah');
        var $checked = $all.filter(':checked');
        $('#jmlPengingatTerpilih').text($checked.length);
        $('#btnKirimPengingatMassal').prop('disabled', $checked.length === 0);
        if ($all.length > 0) {
            $('#checkAllPengingat').prop('checked', $checked.length === $all.length);
        }
    }

    function bukaModalPengingat(items) {
        if (! items.length) {
            return;
        }
        var $container = $('#pengingatNpmsContainer').empty();
        $.each(items, function (_, item) {
            $container.append($('<input>', { type: 'hidden', name: 'npms[]', value: item.npm }));
        });

        var ringkas = items.length === 1
            ? 'Email pengingat pengambilan ijazah akan langsung dikirim ke Gmail <strong>' + $('<div>').text(items[0].nama).html() + '</strong> (' + $('<div>').text(items[0].npm).html() + ').'
            : 'Email pengingat pengambilan ijazah akan langsung dikirim ke Gmail <strong>' + items.length + ' lulusan terpilih</strong>.';

        $('#pengingatRingkasanTarget').html(ringkas);
        $('#pengingatCatatan').val('');
        $('#modalKirimPengingatIjazah').modal('show');
    }

    $('#checkAllPengingat').on('change', function () {
        $('.cb-pengingat-ijazah').prop('checked', $(this).is(':checked'));
        syncPengingatToolbar();
    });

    $(document).on('change', '.cb-pengingat-ijazah', syncPengingatToolbar);

    $('#btnKirimPengingatMassal').on('click', function () {
        var items = [];
        $('.cb-pengingat-ijazah:checked').each(function () {
            items.push({ npm: $(this).val(), nama: ($(this).data('nama') || $(this).val()).toString() });
        });
        bukaModalPengingat(items);
    });

    $(document).on('click', '.btn-kirim-pengingat-satuan', function () {
        var $btn = $(this);
        bukaModalPengingat([{
            npm: ($btn.data('npm') || '').toString(),
            nama: ($btn.data('nama') || $btn.data('npm') || '').toString()
        }]);
    });
});
</script>
<?= $this->endSection(); ?>
