<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$kelompokDinamis = $kelompokDinamis ?? $kelompok ?? [];
$nilaiMap = $nilaiMap ?? [];
$konversi = $konversi ?? [];
$peranPenilai = $peranPenilai ?? 'Pembimbing Ilmu';
$idSidang = (int) ($detail['id_sidang_skripsi'] ?? $detail['id_sidang'] ?? $detail['id'] ?? 0);
$idJenis = (int) ($idJenisTugasAkhir ?? 0);
$idPenilai = (int) ($dataAkun['id'] ?? (session()->get('user_session')['id'] ?? 0));
$oldNilai = old('nilai_kriteria') ?? [];

$show = static function ($key, $fallback = '-') use ($detail) {
    $value = $detail[$key] ?? null;
    return esc(($value !== null && $value !== '') ? (string) $value : $fallback);
};
$getSaved = static function ($idKriteria) use ($nilaiMap, $oldNilai) {
    if (array_key_exists($idKriteria, $oldNilai)) return $oldNilai[$idKriteria];
    $item = $nilaiMap[$idKriteria] ?? null;
    return is_array($item) ? ($item['nilai'] ?? '') : ($item ?? '');
};
$getLevel = static function (array $levels, string $target) {
    foreach ($levels as $level) {
        if (strtolower(trim((string) ($level['nama_tingkat'] ?? ''))) === strtolower($target)) return $level;
    }
    // Urutan fallback hanya dipakai jika nama tingkat tidak tersedia.
    $ordered = array_values($levels);
    $index = ['Rendah' => 0, 'Sedang' => 1, 'Tinggi' => 2][$target] ?? -1;
    return $ordered[$index] ?? [];
};
$semesterLabel = $semesterAktif ?? ($detail['semester_sidang'] ?? $detail['semester'] ?? null);
$infoFields = [
    ['Nama Mahasiswa', 'nama_mahasiswa'],
    ['NPM', 'npm'],
    ['Bidang', 'nama_bidang'],
    ['Jenis Publikasi', 'jenis_publikasi'],
    ['Judul', 'judul', 'wide'],
    ['Pembimbing Ilmu 1', 'pembimbing1'],
    ['Pembimbing Ilmu 2', 'pembimbing2'],
    ['Pembimbing Agama', 'pembimbing_agama'],
    ['Dosen Penguji', 'nama_penguji'],
    ['Reviewer Seminar Proposal', 'nama_reviewer_sempro'],
    ['Reviewer Seminar Prasidang', 'nama_reviewer_sempra'],
    ['Rekomendasi Kluster Nilai', 'rekomendasi_nilai'],
    ['Komentar Seminar Proposal Penguji 1', 'komentar_sempro', 'wide'],
    ['Komentar Seminar Prasidang Penguji 2', 'komentar_sempra', 'wide'],
    ['Catatan Seminar Prasidang', 'catatan_sempra', 'wide'],
];
$fmt = static fn($value) => number_format((float) $value, 2, ',', '.');
?>

<style>
    .publikasi-pembimbing {
        font-size: 12px;
        color: #344054
    }

    .publikasi-pembimbing .page-heading {
        font-size: 20px;
        font-weight: 700;
        color: #202b3c;
        margin: 2px 0 5px
    }

    .publikasi-pembimbing .page-subtitle {
        font-size: 11px;
        color: #778397;
        max-width: 850px;
        margin-bottom: 9px
    }

    .publikasi-pembimbing .card {
        border: 1px solid #e7ebf1;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(25, 45, 75, .035)
    }

    .publikasi-pembimbing .card-header {
        background: #fff;
        border-bottom: 1px solid #edf0f4;
        border-radius: 10px 10px 0 0;
        font-weight: 700;
        color: #26364d
    }

    .publikasi-pembimbing .soft-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 9px;
        font-weight: 600
    }

    .publikasi-pembimbing .badge-blue {
        background: #eaf2ff;
        color: #2762ae
    }

    .publikasi-pembimbing .badge-green {
        background: #e8f7ef;
        color: #16834b
    }

    .publikasi-pembimbing .field-label {
        font-size: 10px;
        color: #68768a;
        font-weight: 600;
        margin-bottom: 4px
    }

    .publikasi-pembimbing .form-control {
        font-size: 11px;
        border: 1px solid #e4e9f0;
        border-radius: 6px;
        color: #344054;
        min-height: 31px;
        padding: 6px 9px
    }

    .publikasi-pembimbing .form-control:disabled {
        background: #fbfcfe;
        color: #475467;
        opacity: 1
    }

    .publikasi-pembimbing textarea.form-control {
        min-height: 58px;
        resize: vertical
    }

    .publikasi-pembimbing .info-card .card-body,
    .publikasi-pembimbing .rubric-card .card-body {
        padding: 13px 15px
    }

    .publikasi-pembimbing .rubric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap
    }

    .publikasi-pembimbing .rubric-title {
        font-size: 15px;
        font-weight: 700;
        color: #26364d
    }

    .publikasi-pembimbing .rubric-meta {
        font-size: 12px;
        color: #7b8798
    }

    .publikasi-pembimbing .rubric-card .soft-badge {
        font-size: 12px;
        padding: 5px 10px
    }

    .publikasi-pembimbing .rubric-item {
        padding: 11px 2px;
        border-bottom: 1px solid #edf0f4
    }

    .publikasi-pembimbing .rubric-item:last-child {
        border-bottom: 0
    }

    .publikasi-pembimbing .rubric-item-main {
        position: relative
    }

    .publikasi-pembimbing .rubric-item-head {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
        margin-bottom: 4px
    }

    .publikasi-pembimbing .rubric-no {
        font-weight: 700;
        color: #2866b2;
        font-size: 11px
    }

    .publikasi-pembimbing .rubric-code {
        font-size: 11px;
        color: #667085
    }

    .publikasi-pembimbing .rubric-name {
        font-size: 13px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 7px
    }

    .publikasi-pembimbing .rubric-content {
        display: grid;
        grid-template-columns: 1.05fr 1.05fr .72fr;
        gap: 7px;
        margin-right: 145px
    }

    .publikasi-pembimbing .level-box {
        padding: 7px 8px;
        border-radius: 5px;
        min-height: 49px;
        font-size: 12px;
        line-height: 1.4
    }

    .publikasi-pembimbing .level-box strong {
        display: block;
        font-size: 12px;
        margin-bottom: 3px
    }

    .publikasi-pembimbing .level-high {
        background: #e9f8f0;
        border: 1px solid #d7f0e2;
        color: #286b4b
    }

    .publikasi-pembimbing .level-mid {
        background: #edf5ff;
        border: 1px solid #dceafe;
        color: #315d91
    }

    .publikasi-pembimbing .level-low {
        background: #fff0f0;
        border: 1px solid #f9dddd;
        color: #a24a4a
    }

    .publikasi-pembimbing .rubric-input {
        position: absolute;
        right: 0;
        top: 0;
        display: flex;
        align-items: center;
        gap: 8px
    }

    .publikasi-pembimbing .rubric-input small {
        font-size: 14px;
        color: #778397;
        white-space: nowrap
    }

    .publikasi-pembimbing .rubric-input input {
        width: 80px;
        height: 29px;
        text-align: center;
        font-weight: 700;
        padding: 3px;
        font-size: 14px
    }

    .publikasi-pembimbing .predicate-pill {
        display: inline-block;
        padding: 3px 7px;
        border-radius: 20px;
        font-size: 14px;
        white-space: nowrap
    }

    .publikasi-pembimbing .predicate-high {
        background: #e6f7ed;
        color: #16834b
    }

    .publikasi-pembimbing .predicate-mid {
        background: #eaf2ff;
        color: #2762ae
    }

    .publikasi-pembimbing .predicate-low {
        background: #fff0f0;
        color: #b54747
    }

    .publikasi-pembimbing .summary-number {
        font-size: 16px;
        font-weight: 700;
        color: #2454c5
    }

    .publikasi-pembimbing .summary-table td,
    .publikasi-pembimbing .summary-table th,
    .publikasi-pembimbing .conversion-table td,
    .publikasi-pembimbing .conversion-table th {
        font-size: 9px;
        padding: 6px;
        vertical-align: middle
    }

    .publikasi-pembimbing .summary-table th,
    .publikasi-pembimbing .conversion-table th {
        background: #fafbfd;
        color: #68768a;
        border-top: 0
    }

    .publikasi-pembimbing .predicate-legend {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap
    }

    .publikasi-pembimbing .predicate-legend small {
        font-size: 9px;
        color: #68768a
    }

    .publikasi-pembimbing .bottom-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        flex-wrap: wrap
    }

    .publikasi-pembimbing .btn {
        font-size: 13px;
        border-radius: 6px;
        padding: 10px 16px
    }

    .publikasi-pembimbing .btn-primary {
        background: #244fce;
        border-color: #244fce
    }

    @media(max-width:767px) {
        .publikasi-pembimbing .rubric-content {
            grid-template-columns: 1fr;
            margin-right: 0
        }

        .publikasi-pembimbing .rubric-input {
            position: static;
            justify-content: flex-end;
            margin-top: 8px
        }

        .publikasi-pembimbing .bottom-actions {
            width: 100%
        }

        .publikasi-pembimbing .bottom-actions .btn {
            flex: 1
        }
    }

    .publikasi-pembimbing .dokumen-mahasiswa {
        border: 1px solid #e7ebf1;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(25, 45, 75, .035);
        overflow: hidden
    }

    .publikasi-pembimbing .dokumen-mahasiswa .card-header {
        background: #fff;
        border-bottom: 1px solid #edf0f4;
        font-weight: 700;
        color: #26364d
    }

    .publikasi-pembimbing .dokumen-grid {
        padding: 12px 14px;
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px
    }

    .publikasi-pembimbing .dokumen-item {
        border: 1px solid #e7ebf1;
        border-radius: 8px;
        overflow: hidden;
        background: #fff
    }

    .publikasi-pembimbing .dokumen-item-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        background: #fbfcfe;
        border-bottom: 1px solid #edf0f4;
        font-size: 11px;
        color: #344054
    }

    .publikasi-pembimbing .dokumen-item-head a {
        font-size: 10px;
        color: #2762ae;
        text-decoration: none;
        white-space: nowrap
    }

    .publikasi-pembimbing .dokumen-item iframe {
        display: block;
        width: 100%;
        height: 430px;
        border: 0;
        background: #f8fafc
    }

    .publikasi-pembimbing .dokumen-kosong {
        height: 110px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        color: #8792a2;
        font-size: 11px;
        background: #fbfcfe
    }

    @media(max-width:767px) {
        .publikasi-pembimbing .dokumen-item iframe {
            height: 300px
        }
    }

    .info-card .field-label {
        font-size: 12px
    }

    .info-card .form-control {
        font-size: 13px
    }

    .info-card .card-header .text-muted {
        font-size: 12px !important
    }

    .card:not(.rubric-card)>.card-header {
        font-size: 14px
    }

    .card .summary-table td,
    .card .summary-table th {
        font-size: 12px
    }

    .card .conversion-table td,
    .card .conversion-table th {
        font-size: 12px
    }

    .card .predicate-legend small {
        font-size: 11px
    }

    .card .predicate-legend .grade-pill,
    .card .predicate-legend .predicate-pill {
        font-size: 14px
    }

    .dokumen-mahasiswa>.card-header .text-muted {
        font-size: 12px !important
    }

    .dokumen-mahasiswa .dokumen-item-head {
        font-size: 13px
    }

    .dokumen-mahasiswa .dokumen-item-head a {
        font-size: 12px
    }

    .dokumen-mahasiswa .dokumen-kosong {
        font-size: 12px
    }

    .rubric-card .rubric-title {
        font-size: 15px
    }

    .rubric-card .rubric-meta {
        font-size: 12px
    }

    .rubric-card .soft-badge {
        font-size: 12px;
        padding: 5px 10px
    }
</style>

<div class="publikasi-pembimbing">
    <div class="mb-3">
        <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted d-inline-block mb-2" style="font-size:14px">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
        <h1 class="page-heading">Form Penilaian Publikasi Ilmiah — <?= esc($peranPenilai) ?></h1>
        <p class="page-subtitle">Isi nilai setiap kriteria berdasarkan deskripsi tingkat penilaian. Predikat Tinggi, Sedang, dan Rendah mengikuti rentang yang dikonfigurasi Kaprodi.</p>
        <span class="soft-badge badge-green mr-1">Jenis Rubrik: Publikasi Ilmiah</span>
        <?php if ($semesterLabel): ?><span class="soft-badge badge-blue">Semester <?= esc($semesterLabel) ?></span><?php endif; ?>
    </div>

    <div class="card info-card mb-3">
        <div class="card-header py-3">
            <i class="fas fa-user-graduate text-primary mr-2"></i>
            Informasi Lengkap Mahasiswa & Sidang Publikasi Ilmiah
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($infoFields as $field): ?>
                    <div class="<?= ($field[2] ?? '') === 'wide' ? 'col-12' : 'col-md-6' ?> mb-2">
                        <label class="field-label"><?= esc($field[0]) ?></label>
                        <?php if (($field[2] ?? '') === 'wide'): ?>
                            <textarea class="form-control" disabled><?= $show($field[1]) ?></textarea>
                        <?php else: ?>
                            <input type="text" class="form-control" value="<?= $show($field[1]) ?>" disabled>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (empty($kelompokDinamis)): ?>
        <div class="alert alert-warning">Rubrik untuk peran <?= esc($peranPenilai) ?> belum tersedia atau belum dihubungkan pada controller.</div>
    <?php else: ?>
        <form action="<?= base_url('dosen/insertNilaiSidangSkripsiN') ?>" method="post" id="formPembimbingPublikasi">
            <?= csrf_field() ?>
            <input type="hidden" name="id_sidang_skripsi" value="<?= $idSidang ?>">
            <input type="hidden" name="id_penilai" value="<?= $idPenilai ?>">
            <input type="hidden" name="peran_penilai" value="<?= esc($peranPenilai) ?>">
            <input type="hidden" name="id_jenis_tugas_akhir" value="<?= $idJenis ?>">

            <?php foreach ($kelompokDinamis as $index => $kelompokItem): ?>
                <?php $kriteriaList = $kelompokItem['kriteria'] ?? []; ?>
                <div class="card rubric-card mb-3">
                    <div class="card-header py-3">
                        <div class="rubric-top">
                            <div class="rubric-title">
                                <i class="fas fa-clipboard-list text-primary mr-1"></i>
                                <?= $index + 1 ?>. <?= esc($kelompokItem['nama_kelompok'] ?? 'Kelompok Penilaian') ?>
                                <span class="soft-badge badge-blue ml-1">Bobot <?= $fmt($kelompokItem['bobot'] ?? 0) ?>%</span>
                            </div>
                            <div class="rubric-meta"><span id="jumlahDinilaiPublikasi<?= $index ?>">0/<?= count($kriteriaList) ?> kriteria dinilai</span></div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php foreach ($kriteriaList as $i => $kriteria): ?>
                            <?php
                            $idKriteria = (int) ($kriteria['id_kriteria'] ?? $kriteria['id'] ?? 0);
                            $tingkat = $kriteria['tingkat'] ?? [];
                            $rendah = $getLevel($tingkat, 'Rendah');
                            $sedang = $getLevel($tingkat, 'Sedang');
                            $tinggi = $getLevel($tingkat, 'Tinggi');
                            $allLevels = array_values($tingkat);
                            $minNilai = $allLevels ? min(array_map(static fn($v) => (float) ($v['skor_min'] ?? 0), $allLevels)) : 0;
                            $maxNilai = $allLevels ? max(array_map(static fn($v) => (float) ($v['skor_max'] ?? 100), $allLevels)) : 100;
                            ?>
                            <div class="rubric-item">
                                <div class="rubric-item-main">
                                    <div class="rubric-item-head">
                                        <span class="rubric-no"><?= esc($kriteria['nomor'] ?? ($index + 1) . '.' . ($i + 1)) ?></span>
                                        <span class="rubric-code"><?= esc($kriteria['kode'] ?? $kriteria['kode_kriteria'] ?? '') ?></span>
                                    </div>
                                    <div class="rubric-name"><?= esc($kriteria['nama_kriteria'] ?? $kriteria['nama'] ?? '-') ?></div>
                                    <div class="rubric-content">
                                        <div class="level-box level-high">
                                            <strong><?= esc($tinggi['nama_tingkat'] ?? 'Tinggi') ?> (<?= esc($tinggi['skor_min'] ?? '-') ?>–<?= esc($tinggi['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($tinggi['deskripsi'] ?? '-') ?>
                                        </div>
                                        <div class="level-box level-mid">
                                            <strong><?= esc($sedang['nama_tingkat'] ?? 'Sedang') ?> (<?= esc($sedang['skor_min'] ?? '-') ?>–<?= esc($sedang['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($sedang['deskripsi'] ?? '-') ?>
                                        </div>
                                        <div class="level-box level-low">
                                            <strong><?= esc($rendah['nama_tingkat'] ?? 'Rendah') ?> (<?= esc($rendah['skor_min'] ?? '-') ?>–<?= esc($rendah['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($rendah['deskripsi'] ?? '-') ?>
                                        </div>
                                    </div>
                                    <div class="rubric-input">
                                        <small class="predikat-publikasi" id="predikatPublikasi<?= $idKriteria ?>">Belum dinilai</small>
                                        <input type="number" class="form-control nilai-publikasi"
                                            id="nilaiPublikasi<?= $idKriteria ?>"
                                            name="nilai_kriteria[<?= $idKriteria ?>]"
                                            min="<?= esc($minNilai) ?>" max="<?= esc($maxNilai) ?>" step="0.01"
                                            data-group="<?= $index ?>"
                                            data-low-min="<?= esc($rendah['skor_min'] ?? '') ?>" data-low-max="<?= esc($rendah['skor_max'] ?? '') ?>"
                                            data-mid-min="<?= esc($sedang['skor_min'] ?? '') ?>" data-mid-max="<?= esc($sedang['skor_max'] ?? '') ?>"
                                            data-high-min="<?= esc($tinggi['skor_min'] ?? '') ?>" data-high-max="<?= esc($tinggi['skor_max'] ?? '') ?>"
                                            value="<?= esc($getSaved($idKriteria)) ?>" placeholder="<?= esc($minNilai . '–' . $maxNilai) ?>" required>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($kriteriaList)): ?><div class="text-muted">Belum ada kriteria pada kelompok ini.</div><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="row">
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header py-3"><i class="fas fa-calculator text-primary mr-1"></i> Rekap Nilai Pembimbing</div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table summary-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Kelompok Penilaian</th>
                                            <th class="text-center">Bobot</th>
                                            <th class="text-center">Rata-rata</th>
                                            <th class="text-right">Kontribusi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kelompokDinamis as $index => $kelompokItem): ?>
                                            <tr>
                                                <td><?= esc($kelompokItem['nama_kelompok'] ?? 'Kelompok Penilaian') ?></td>
                                                <td class="text-center"><?= $fmt($kelompokItem['bobot'] ?? 0) ?>%</td>
                                                <td class="text-center" id="rataKelompokPublikasi<?= $index ?>">—</td>
                                                <td class="text-right" id="hasilKelompokPublikasi<?= $index ?>">—</td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="font-weight-bold">
                                            <td>Nilai Pembimbing</td>
                                            <td class="text-center" id="totalBobotPublikasi">0,00%</td>
                                            <td class="text-center">—</td>
                                            <td class="text-right summary-number" id="totalPembimbingPublikasi">—</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <small class="text-muted">Predikat berdasarkan rentang nilai rubrik</small>
                                <strong id="predikatAkhirPembimbingPublikasi">—</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header py-3"><i class="far fa-clock text-primary mr-1"></i> Konversi Nilai</div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered conversion-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Rentang Skor</th>
                                            <th>Angka</th>
                                            <th>Huruf</th>
                                            <th>Arti / Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($konversi)): ?>
                                            <?php foreach ($konversi as $item): ?>
                                                <tr>
                                                    <td><?= esc($item['skor_min'] ?? '-') ?> – <?= esc($item['skor_max'] ?? '-') ?></td>
                                                    <td><?= esc($item['nilai_angka'] ?? '-') ?></td>
                                                    <td><?= esc($item['nilai_huruf'] ?? '-') ?></td>
                                                    <td><?= esc($item['status_kelulusan'] ?? '-') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Data konversi belum tersedia dari controller.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header py-3"><i class="fas fa-chart-bar text-primary mr-1"></i> Keterangan Rentang Predikat Nilai</div>
                <div class="card-body predicate-legend">
                    <span class="predicate-pill predicate-high">Tinggi</span><small>mengikuti rentang tingkat rubrik</small>
                    <span class="predicate-pill predicate-mid">Sedang</span><small>mengikuti rentang tingkat rubrik</small>
                    <span class="predicate-pill predicate-low">Rendah</span><small>mengikuti rentang tingkat rubrik</small>
                </div>
            </div>


            <!-- Preview dokumen mahasiswa -->
            <div class="card dokumen-mahasiswa mb-3">
                <div class="card-header py-3">
                    <i class="fas fa-file-pdf text-primary mr-2"></i>
                    Dokumen Persyaratan Mahasiswa
                    <div class="text-muted mt-1" style="font-size:10px;font-weight:400">Dokumen yang diunggah mahasiswa untuk diperiksa dosen.</div>
                </div>
                <?php
                $dokumenMahasiswa = [
                    [
                        'label' => 'Draft Final Skripsi',
                        'file' => $detail['file_draft_final'] ?? '',
                        'folder' => 'folderDraftFinal',
                    ],
                    [
                        'label' => 'Form Bimbingan Skripsi',
                        'file' => $detail['file_form_bimbingan'] ?? '',
                        'folder' => 'folderFormBimbingan',
                    ],
                    [
                        'label' => 'Persyaratan Sidang',
                        'file' => $detail['file_persyaratan_sidang'] ?? '',
                        'folder' => 'folderPersyaratanSidang',
                    ],
                ];
                ?>
                <div class="dokumen-grid">
                    <?php foreach ($dokumenMahasiswa as $dokumen): ?>
                        <?php
                        $urlDokumen = !empty($dokumen['file'])
                            ? base_url($dokumen['folder'] . '/' . rawurlencode(basename((string) $dokumen['file'])))
                            : '';
                        ?>
                        <div class="dokumen-item">
                            <div class="dokumen-item-head">
                                <strong><?= esc($dokumen['label']) ?></strong>
                                <?php if ($urlDokumen): ?>
                                    <a href="<?= esc($urlDokumen) ?>" target="_blank" rel="noopener">
                                        <i class="fas fa-external-link-alt"></i> Buka file
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($urlDokumen): ?>
                                <iframe src="<?= esc($urlDokumen) ?>" title="<?= esc($dokumen['label']) ?>" loading="lazy"></iframe>
                            <?php else: ?>
                                <div class="dokumen-kosong">
                                    <i class="fas fa-file-excel"></i>
                                    <span>Dokumen belum diunggah mahasiswa.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bottom-actions mb-4">
                <button type="submit" class="btn btn-primary" id="btnSimpanPembimbingPublikasi">
                    <i class="fas fa-save mr-1"></i> Simpan Nilai Publikasi
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('formPembimbingPublikasi');
        if (!form) return;

        const inputs = Array.from(form.querySelectorAll('.nilai-publikasi'));
        const groups = <?= json_encode(array_map(static fn($g) => (float) ($g['bobot'] ?? 0), $kelompokDinamis), JSON_NUMERIC_CHECK) ?>;
        const conversion = <?= json_encode(array_map(static fn($c) => [
                                'min' => (float) ($c['skor_min'] ?? 0),
                                'max' => (float) ($c['skor_max'] ?? 0),
                                'angka' => $c['nilai_angka'] ?? null,
                                'huruf' => $c['nilai_huruf'] ?? null,
                                'status' => $c['status_kelulusan'] ?? null
                            ], $konversi), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

        const number = value => value === '' || value === null || value === undefined ? null : (Number.isFinite(Number(value)) ? Number(value) : null);
        const fmt = value => Number(value).toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function predicate(input, value) {
            const levels = [{
                    name: 'Tinggi',
                    min: number(input.dataset.highMin),
                    max: number(input.dataset.highMax),
                    cls: 'predicate-high'
                },
                {
                    name: 'Sedang',
                    min: number(input.dataset.midMin),
                    max: number(input.dataset.midMax),
                    cls: 'predicate-mid'
                },
                {
                    name: 'Rendah',
                    min: number(input.dataset.lowMin),
                    max: number(input.dataset.lowMax),
                    cls: 'predicate-low'
                }
            ];
            return levels.find(level => level.min !== null && level.max !== null && value >= level.min && value <= level.max) || null;
        }

        function updateInput(input) {
            const value = number(input.value);
            const label = document.getElementById('predikatPublikasi' + input.id.replace('nilaiPublikasi', ''));
            if (!label) return null;
            label.className = 'predikat-publikasi';
            if (value === null) {
                label.textContent = 'Belum dinilai';
                return null;
            }
            const result = predicate(input, value);
            if (!result) {
                label.textContent = 'Di luar rentang';
                return null;
            }
            label.textContent = result.name;
            label.classList.add('predicate-pill', result.cls);
            return result;
        }

        function calculate() {
            const groupCards = Array.from(form.querySelectorAll('.rubric-card'));
            let weightedTotal = 0;
            let totalWeight = 0;
            let allComplete = true;

            groupCards.forEach((card, index) => {
                const groupInputs = Array.from(card.querySelectorAll('.nilai-publikasi'));
                const validValues = groupInputs.map(input => number(input.value)).filter(value => value !== null);
                const complete = groupInputs.length > 0 && validValues.length === groupInputs.length;
                const avg = complete ? validValues.reduce((a, b) => a + b, 0) / validValues.length : null;
                const weight = Number(groups[index] || 0);
                const contribution = avg === null ? null : avg * weight / 100;

                const avgEl = document.getElementById('rataKelompokPublikasi' + index);
                const resultEl = document.getElementById('hasilKelompokPublikasi' + index);
                const countEl = document.getElementById('jumlahDinilaiPublikasi' + index);
                if (avgEl) avgEl.textContent = avg === null ? '—' : fmt(avg);
                if (resultEl) resultEl.textContent = contribution === null ? '—' : fmt(contribution);
                if (countEl) countEl.textContent = validValues.length + '/' + groupInputs.length + ' kriteria dinilai';

                if (!complete) allComplete = false;
                if (contribution !== null) weightedTotal += contribution;
                if (avg !== null) totalWeight += weight;
            });

            const totalWeightEl = document.getElementById('totalBobotPublikasi');
            const totalEl = document.getElementById('totalPembimbingPublikasi');
            const predicateEl = document.getElementById('predikatAkhirPembimbingPublikasi');
            if (totalWeightEl) totalWeightEl.textContent = fmt(totalWeight) + '%';

            if (!allComplete || totalWeight <= 0) {
                if (totalEl) totalEl.textContent = '—';
                if (predicateEl) predicateEl.textContent = 'Menunggu nilai lengkap';
                return;
            }

            // Normalisasi terhadap bobot kelompok yang memang ditugaskan pada peran pembimbing.
            const finalScore = weightedTotal * 100 / totalWeight;
            if (totalEl) totalEl.textContent = fmt(finalScore);

            const allInputs = inputs;
            const predicates = allInputs.map(input => {
                const val = number(input.value);
                return val === null ? null : predicate(input, val);
            });
            const counts = {
                Tinggi: 0,
                Sedang: 0,
                Rendah: 0
            };
            predicates.forEach(item => {
                if (item) counts[item.name]++;
            });
            const finalPredicate = finalScore >= 0 ? (counts.Tinggi >= counts.Sedang && counts.Tinggi >= counts.Rendah ? 'Tinggi' : (counts.Sedang >= counts.Rendah ? 'Sedang' : 'Rendah')) : '—';
            if (predicateEl) predicateEl.textContent = finalPredicate;

            // Konversi tabel hanya ditampilkan; hasil angka/huruf tidak dijadikan predikat Tinggi/Sedang/Rendah.
        }

        inputs.forEach(input => {
            input.addEventListener('input', () => {
                updateInput(input);
                calculate();
            });
            updateInput(input);
        });
        calculate();

        form.addEventListener('submit', function(event) {
            for (const input of inputs) {
                const value = number(input.value);
                if (value === null || value < Number(input.min) || value > Number(input.max) || !predicate(input, value)) {
                    event.preventDefault();
                    input.focus();
                    alert('Periksa kembali nilai. Nilai harus berada pada rentang predikat Tinggi, Sedang, atau Rendah.');
                    return;
                }
            }
        });
    });
</script>
<?= $this->endSection(); ?>