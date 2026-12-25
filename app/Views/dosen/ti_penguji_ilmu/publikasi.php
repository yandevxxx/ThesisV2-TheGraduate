<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$show = static function ($key, $fallback = '-') use ($detail) {
    $value = $detail[$key] ?? null;
    return esc(($value !== null && $value !== '') ? (string) $value : $fallback);
};

$kelompokDinamis = $kelompokDinamis ?? [];
$nilaiMap = $nilaiMap ?? [];
$konversi = $konversi ?? [];
$rekapPeran = $rekapPeran ?? [];
$bobotPeran = $bobotPeran ?? [];
$tingkatRubrik = $tingkatRubrik ?? (($kelompokDinamis[0]['kriteria'][0]['tingkat'] ?? []));
$peranPenilai = $peranPenilai ?? 'Penguji Ilmu';
$idSidang = (int) ($detail['id_sidang_skripsi'] ?? $detail['id_sidang'] ?? $detail['id'] ?? 0);
$idJenisTugasAkhir = (int) ($idJenisTugasAkhir ?? 0);
$semesterAktif = $semesterAktif ?? ($detail['semester_sidang'] ?? $detail['semester'] ?? '-');
$fmt = static fn($n) => number_format((float) $n, 2, ',', '.');
$getLevel = static function (array $levels, string $target) {
    foreach ($levels as $level) {
        if (strtolower(trim((string) ($level['nama_tingkat'] ?? ''))) === strtolower($target)) return $level;
    }
    $ordered = array_values($levels);
    $index = ['Rendah' => 0, 'Sedang' => 1, 'Tinggi' => 2][$target] ?? -1;
    return $ordered[$index] ?? [];
};


$infoFields = [
    ['Nama Mahasiswa', 'nama_mahasiswa'],
    ['NPM', 'npm'],
    ['Bidang', 'nama_bidang'],
    ['Jenis Tugas Akhir', 'jenis_skripsi'],
    ['Judul', 'judul', 'wide'],
    ['Pembimbing Ilmu 1', 'pembimbing1'],
    ['Pembimbing Ilmu 2', 'pembimbing2'],
    ['Pembimbing Agama', 'pembimbing_agama'],
    ['Dosen Penguji', 'nama_penguji'],
    ['Klien', 'nama_klien'],
    ['Reviewer Seminar Proposal', 'nama_reviewer_sempro'],
    ['Reviewer Seminar Prasidang', 'nama_reviewer_sempra'],
    ['Komentar Seminar Proposal Penguji 1', 'komentar_sempro_1', 'wide'],
    ['Komentar Seminar Proposal Penguji 2', 'komentar_sempro_2', 'wide'],
    ['Komentar Pra Sidang', 'komentar_sempra', 'wide'],
];
?>

<style>
    .penguji-ilmu-ti {
        font-size: 12px;
        color: #344054
    }

    .penguji-ilmu-ti .page-heading {
        font-size: 20px;
        font-weight: 700;
        color: #202b3c;
        margin: 2px 0 5px
    }

    .penguji-ilmu-ti .page-subtitle {
        font-size: 11px;
        color: #778397;
        max-width: 850px;
        margin-bottom: 9px
    }

    .penguji-ilmu-ti .card {
        border: 1px solid #e7ebf1;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(25, 45, 75, .035)
    }

    .penguji-ilmu-ti .card-header {
        background: #fff;
        border-bottom: 1px solid #edf0f4;
        border-radius: 10px 10px 0 0;
        font-weight: 700;
        color: #26364d
    }

    .penguji-ilmu-ti .soft-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 9px;
        font-weight: 600
    }

    .penguji-ilmu-ti .badge-blue {
        background: #eaf2ff;
        color: #2762ae
    }

    .penguji-ilmu-ti .badge-green {
        background: #e8f7ef;
        color: #16834b
    }

    .penguji-ilmu-ti .field-label {
        font-size: 10px;
        color: #68768a;
        font-weight: 600;
        margin-bottom: 4px
    }

    .penguji-ilmu-ti .form-control {
        font-size: 11px;
        border: 1px solid #e4e9f0;
        border-radius: 6px;
        color: #344054;
        min-height: 31px;
        padding: 6px 9px
    }

    .penguji-ilmu-ti .form-control:disabled {
        background: #fbfcfe;
        color: #475467;
        opacity: 1
    }

    .penguji-ilmu-ti textarea.form-control {
        min-height: 65px;
        resize: vertical
    }

    .penguji-ilmu-ti .info-card .card-body {
        padding: 14px 16px 9px
    }

    .penguji-ilmu-ti .rubric-card .card-body {
        padding: 12px 14px
    }

    .penguji-ilmu-ti .rubric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap
    }

    .penguji-ilmu-ti .rubric-title {
        font-size: 15px;
        font-weight: 700;
        color: #26364d
    }

    .penguji-ilmu-ti .rubric-meta {
        font-size: 12px;
        color: #7b8798
    }

    .penguji-ilmu-ti .rubric-card .soft-badge {
        font-size: 12px;
        padding: 5px 10px
    }

    .penguji-ilmu-ti .rubric-item {
        padding: 10px 2px 11px;
        border-bottom: 1px solid #edf0f4
    }

    .penguji-ilmu-ti .rubric-item:last-child {
        border-bottom: 0;
        padding-bottom: 3px
    }

    .penguji-ilmu-ti .rubric-item-head {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap;
        margin-bottom: 4px
    }

    .penguji-ilmu-ti .rubric-no {
        font-weight: 700;
        color: #2866b2;
        font-size: 14px
    }

    .penguji-ilmu-ti .rubric-code {
        font-size: 14px;
        color: #667085
    }

    .penguji-ilmu-ti .rubric-weight {
        font-size: 11px;
        color: #2866b2;
        background: #edf4ff;
        padding: 2px 6px;
        border-radius: 10px;
        font-weight: 600
    }

    .penguji-ilmu-ti .rubric-name {
        font-size: 13px;
        font-weight: 600;
        color: #344054;
        margin-bottom: 7px
    }

    .penguji-ilmu-ti .rubric-content {
        display: grid;
        grid-template-columns: 1.05fr 1.05fr .72fr;
        gap: 7px;
        margin-right: 145px
    }

    .penguji-ilmu-ti .level-box {
        padding: 7px 8px;
        border-radius: 5px;
        min-height: 49px;
        font-size: 12px;
        line-height: 1.4
    }

    .penguji-ilmu-ti .level-box strong {
        display: block;
        font-size: 12px;
        margin-bottom: 3px
    }

    .penguji-ilmu-ti .level-high {
        background: #e9f8f0;
        border: 1px solid #d7f0e2;
        color: #286b4b
    }

    .penguji-ilmu-ti .level-mid {
        background: #edf5ff;
        border: 1px solid #dceafe;
        color: #315d91
    }

    .penguji-ilmu-ti .level-low {
        background: #fff0f0;
        border: 1px solid #f9dddd;
        color: #a24a4a
    }

    .penguji-ilmu-ti .rubric-input {
        position: absolute;
        right: 0;
        top: 0;
        display: flex;
        align-items: center;
        gap: 8px
    }

    .penguji-ilmu-ti .rubric-input small {
        font-size: 14px;
        color: #778397;
        white-space: nowrap
    }

    .penguji-ilmu-ti .rubric-input input {
        width: 80px;
        height: 28px;
        text-align: center;
        font-weight: 700;
        padding: 3px;
        font-size: 14px
    }

    .penguji-ilmu-ti .rubric-item-main {
        position: relative
    }

    .penguji-ilmu-ti .grade-pill {
        display: inline-block;
        padding: 3px 7px;
        border-radius: 20px;
        font-size: 14px;
        white-space: nowrap
    }

    .penguji-ilmu-ti .grade-high {
        background: #e6f7ed;
        color: #16834b
    }

    .penguji-ilmu-ti .grade-mid {
        background: #eaf2ff;
        color: #2762ae
    }

    .penguji-ilmu-ti .grade-low {
        background: #fff0f0;
        color: #b54747
    }

    .penguji-ilmu-ti .summary-number {
        font-size: 16px;
        font-weight: 700;
        color: #2454c5
    }

    .penguji-ilmu-ti .summary-table td,
    .penguji-ilmu-ti .summary-table th {
        font-size: 10px;
        padding: 7px 5px;
        vertical-align: middle
    }

    .penguji-ilmu-ti .summary-table th {
        color: #748094;
        font-weight: 600;
        border-top: 0
    }

    .penguji-ilmu-ti .conversion-table td,
    .penguji-ilmu-ti .conversion-table th {
        font-size: 9px;
        padding: 5px 6px;
        vertical-align: middle
    }

    .penguji-ilmu-ti .conversion-table th {
        background: #fafbfd;
        color: #68768a;
        border-top: 0
    }

    .penguji-ilmu-ti .pass {
        color: #16834b;
        font-weight: 600
    }

    .penguji-ilmu-ti .fail {
        color: #c0392b;
        font-weight: 600
    }

    .penguji-ilmu-ti .predicate-legend {
        display: flex;
        align-items: center;
        gap: 7px;
        flex-wrap: wrap
    }

    .penguji-ilmu-ti .predicate-legend small {
        font-size: 9px;
        color: #68768a
    }

    .penguji-ilmu-ti .bottom-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        flex-wrap: wrap
    }

    .penguji-ilmu-ti .dokumen-mahasiswa {
        border: 1px solid #e7ebf1;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(25, 45, 75, .035);
        overflow: hidden
    }

    .penguji-ilmu-ti .dokumen-grid {
        padding: 12px 14px;
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px
    }

    .penguji-ilmu-ti .dokumen-item {
        border: 1px solid #e7ebf1;
        border-radius: 8px;
        overflow: hidden;
        background: #fff
    }

    .penguji-ilmu-ti .dokumen-item-head {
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

    .penguji-ilmu-ti .dokumen-item-head a {
        font-size: 10px;
        color: #2762ae;
        text-decoration: none;
        white-space: nowrap
    }

    .penguji-ilmu-ti .dokumen-item iframe {
        display: block;
        width: 100%;
        height: 430px;
        border: 0;
        background: #f8fafc
    }

    .penguji-ilmu-ti .dokumen-kosong {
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
        .penguji-ilmu-ti .dokumen-item iframe {
            height: 300px
        }
    }

    .penguji-ilmu-ti .btn {
        font-size: 13px;
        border-radius: 6px;
        padding: 10px 16px
    }

    .penguji-ilmu-ti .btn-primary {
        background: #244fce;
        border-color: #244fce
    }

    .penguji-ilmu-ti .btn-primary:hover {
        background: #1d43b4;
        border-color: #1d43b4
    }

    @media(max-width:767px) {
        .penguji-ilmu-ti .rubric-content {
            grid-template-columns: 1fr;
            margin-right: 0
        }

        .penguji-ilmu-ti .rubric-input {
            position: static;
            justify-content: flex-end;
            margin-top: 7px
        }

        .penguji-ilmu-ti .bottom-actions {
            width: 100%
        }

        .penguji-ilmu-ti .bottom-actions .btn {
            flex: 1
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

<div class="penguji-ilmu-ti">
    <div class="mb-3">
        <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted d-inline-block mb-2" style="font-size:14px">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
        <h1 class="page-heading">Form Penilaian <?= esc($jenisRubrik ?? 'Tugas Akhir') ?> — <?= esc($peranPenilai) ?></h1>
        <p class="page-subtitle">Masukkan nilai sesuai rentang yang ditetapkan pada setiap kriteria Penguji Ilmu. Nilai rata-rata, kontribusi, bobot, dan konversi nilai akhir dihitung otomatis.</p>
        <span class="soft-badge badge-green mr-1">Jenis Rubrik: <?= esc($jenisRubrik ?? 'Tugas Akhir') ?></span>
        <span class="soft-badge badge-blue">Semester <?= esc($semesterAktif ?: '-') ?></span>
    </div>

    <div class="card info-card mb-3">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <i class="fas fa-user-graduate text-primary mr-2"></i>
                Informasi Lengkap Mahasiswa & Sidang Skripsi
                <div class="text-muted mt-1" style="font-size:9px;font-weight:400;margin-left:23px">Data mahasiswa, tim pembimbing, penguji, dan catatan seminar sebelumnya.</div>
            </div>
            <div><span class="soft-badge badge-blue"><?= esc(strtoupper($jenisRubrik ?? 'PROYEK AKHIR')) ?></span> <span class="soft-badge badge-green">Peran: <?= esc($peranPenilai) ?></span></div>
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

    <form action="<?= base_url('dosen/insertNilaiSidangSkripsiN') ?>" method="post" id="formPenilaianTiPengujiIlmu">
        <?= csrf_field() ?>
        <input type="hidden" name="id_sidang_skripsi" value="<?= $idSidang ?>">
        <input type="hidden" name="id_jenis_tugas_akhir" value="<?= $idJenisTugasAkhir ?>">
        <input type="hidden" name="rubrik_slug" value="<?= esc(strtolower(url_title($jenisRubrik ?? '', '-', true))) ?>">
        <input type="hidden" name="id_penilai" value="<?= (int) (($dataAkun['id'] ?? session()->get('user_session')['id'] ?? 0)) ?>">
        <input type="hidden" name="peran_penilai" value="<?= esc($peranPenilai) ?>">

        <?php foreach ($kelompokDinamis as $indexKelompok => $grup): ?>
            <?php
            $kriteriaGrup = $grup['kriteria'] ?? [];
            $bobotKelompok = (float) ($grup['bobot'] ?? 0);
            ?>
            <div class="card rubric-card mb-3" data-group-weight="<?= esc($bobotKelompok) ?>">
                <div class="card-header py-3">
                    <div class="rubric-top">
                        <div class="rubric-title">
                            <i class="fas fa-clipboard-list text-primary mr-1"></i>
                            <?= $indexKelompok + 1 ?>. <?= esc($grup['nama_kelompok'] ?? 'Kelompok Penilaian') ?>
                            <span class="soft-badge badge-blue ml-1">Bobot <?= $fmt($bobotKelompok) ?>%</span>
                        </div>
                        <div class="rubric-meta">
                            Rata-rata: <strong id="rataKelompokPengujiIlmu<?= $indexKelompok ?>">0,00</strong>
                            &nbsp; Kontribusi: <strong id="kontribusiKelompokPengujiIlmu<?= $indexKelompok ?>">0,00</strong>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <?php foreach ($kriteriaGrup as $i => $item): ?>
                        <?php
                        $idKriteria = (int) ($item['id_kriteria'] ?? 0);
                        $tingkatItem = $item['tingkat'] ?? [];
                        $nilaiAwal = $nilaiMap[$idKriteria]['nilai'] ?? '';
                        $rendah = $getLevel($tingkatItem, 'Rendah');
                        $sedang = $getLevel($tingkatItem, 'Sedang');
                        $tinggi = $getLevel($tingkatItem, 'Tinggi');
                        ?>
                        <div class="rubric-item">
                            <div class="rubric-item-main">
                                <div class="rubric-item-head">
                                    <span class="rubric-no"><?= esc($item['kode_kriteria'] ?? ($indexKelompok + 1) . '.' . ($i + 1)) ?></span>
                                    <span class="rubric-code"><?= esc(trim(($item['cpl'] ?? '') . ' ' . ($item['ranah_cpl'] ?? ''))) ?></span>

                                </div>
                                <div class="rubric-name"><?= esc($item['nama_kriteria'] ?? 'Kriteria') ?></div>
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
                                    <small id="statusPengujiIlmu<?= $idKriteria ?>">Belum dinilai</small>
                                    <input type="number" class="form-control nilai-penguji-ilmu"
                                        name="nilai_kriteria[<?= $idKriteria ?>]"
                                        min="<?= esc(min(array_map(static fn($t) => (float) ($t['skor_min'] ?? 0), $tingkatItem ?: [['skor_min' => 0]]))) ?>"
                                        max="<?= esc(max(array_map(static fn($t) => (float) ($t['skor_max'] ?? 100), $tingkatItem ?: [['skor_max' => 100]]))) ?>"
                                        step="0.01" data-group="<?= $indexKelompok ?>"
                                        data-bobot-kelompok="<?= esc($bobotKelompok) ?>"
                                        value="<?= esc($nilaiAwal) ?>" placeholder="—" required>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="card h-100">
                    <div class="card-header py-3"><i class="fas fa-calculator text-primary mr-1"></i> Rekap Total Nilai</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table summary-table">
                                <thead>
                                    <tr>
                                        <th>Penilaian</th>
                                        <th class="text-center">Bobot</th>
                                        <th class="text-center">Rata-rata</th>
                                        <th class="text-right">Hasil</th>
                                    </tr>
                                </thead>
                                <tbody id="rekapNilaiBody">
                                    <?php foreach ($bobotPeran as $namaPeranRekap => $bobotRekap): ?>
                                        <?php $nilaiRekap = $rekapPeran[$namaPeranRekap] ?? null; ?>
                                        <tr class="baris-rekap-peran"
                                            data-role="<?= esc($namaPeranRekap) ?>"
                                            data-weight="<?= esc($bobotRekap) ?>"
                                            data-value="<?= $nilaiRekap === null ? '' : esc($nilaiRekap) ?>">
                                            <td><?= esc($namaPeranRekap) ?></td>
                                            <td class="text-center"><?= $fmt($bobotRekap) ?>%</td>
                                            <td class="text-center nilai-rekap"><?= $nilaiRekap === null ? '—' : $fmt($nilaiRekap) ?></td>
                                            <td class="text-right hasil-rekap"><?= $nilaiRekap === null ? '—' : $fmt($nilaiRekap * $bobotRekap / 100) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr>
                                        <td class="font-weight-bold">Total Nilai Akhir</td>
                                        <td class="text-center font-weight-bold"><?= $fmt(array_sum($bobotPeran)) ?>%</td>
                                        <td class="text-center">—</td>
                                        <td class="text-right summary-number" id="totalNilaiPengujiIlmu">—</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-4"><small class="text-muted">Konversi Nilai Akhir</small>
                            <div><strong id="konversiAngkaPengujiIlmu">0,00</strong> <span class="grade-pill grade-low ml-1" id="konversiStatusPengujiIlmu">Tidak Lulus</span></div>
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
                                        <th>Rentang Skor (Skala 100)</th>
                                        <th>Angka (Skala 4)</th>
                                        <th>Huruf</th>
                                        <th>Arti / Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($konversi as $barisKonversi): ?>
                                        <tr>
                                            <td><?= $fmt($barisKonversi['skor_min']) ?> – <?= $fmt($barisKonversi['skor_max']) ?></td>
                                            <td><?= $fmt($barisKonversi['nilai_angka']) ?></td>
                                            <td><?= esc($barisKonversi['nilai_huruf']) ?></td>
                                            <td class="<?= strtolower($barisKonversi['status_kelulusan'] ?? '') === 'lulus' ? 'pass' : 'fail' ?>"><?= esc($barisKonversi['status_kelulusan'] ?? '-') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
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
                <?php if (!empty($tingkatRubrik)): ?>
                    <?php foreach ($tingkatRubrik as $tingkat): ?>
                        <?php
                        $namaTingkat = strtolower((string) ($tingkat['nama_tingkat'] ?? ''));
                        $kelasTingkat = strpos($namaTingkat, 'tinggi') !== false ? 'grade-high' : (strpos($namaTingkat, 'sedang') !== false ? 'grade-mid' : 'grade-low');
                        ?>
                        <span class="grade-pill <?= $kelasTingkat ?>"><?= esc($tingkat['nama_tingkat'] ?? 'Predikat') ?></span>
                        <small><?= $fmt($tingkat['skor_min'] ?? 0) ?>–<?= $fmt($tingkat['skor_max'] ?? 0) ?></small>
                    <?php endforeach; ?>
                <?php else: ?>
                    <small>Rentang predikat belum diatur oleh Kaprodi.</small>
                <?php endif; ?>
            </div>
        </div>


        <!-- Preview dokumen mahasiswa: diletakkan setelah Keterangan Rentang Predikat Nilai -->
        <?php
        $dokumenDataPreview = $dokumenMahasiswa ?? [];
        $dokumenPreviewList = [
            [
                'label' => 'Draft Final Skripsi',
                'file' => $dokumenDataPreview['file_draft_final']
                    ?? $detail['file_draft_final']
                    ?? $file_draft_final
                    ?? '',
                'folder' => 'folderDraftFinal',
            ],
            [
                'label' => 'Form Bimbingan Skripsi',
                'file' => $dokumenDataPreview['file_form_bimbingan']
                    ?? $detail['file_form_bimbingan']
                    ?? $file_form_bimbingan
                    ?? '',
                'folder' => 'folderFormBimbingan',
            ],
            [
                'label' => 'Persyaratan Sidang',
                'file' => $dokumenDataPreview['file_persyaratan_sidang']
                    ?? $detail['file_persyaratan_sidang']
                    ?? $file_persyaratan_sidang
                    ?? '',
                'folder' => 'folderPersyaratanSidang',
            ],
        ];
        ?>
        <div class="card dokumen-mahasiswa mb-3">
            <div class="card-header py-3">
                <i class="fas fa-file-pdf text-primary mr-2"></i>
                Dokumen Persyaratan Mahasiswa
                <div class="text-muted mt-1" style="font-size:10px;font-weight:400">
                    Dokumen yang diunggah mahasiswa untuk diperiksa dosen penguji.
                </div>
            </div>
            <div class="dokumen-grid">
                <?php foreach ($dokumenPreviewList as $dokumenPreview): ?>
                    <?php
                    $namaFilePreview = trim((string) ($dokumenPreview['file'] ?? ''));
                    $urlPreview = $namaFilePreview !== ''
                        ? base_url($dokumenPreview['folder'] . '/' . rawurlencode(basename($namaFilePreview)))
                        : '';
                    ?>
                    <div class="dokumen-item">
                        <div class="dokumen-item-head">
                            <strong><?= esc($dokumenPreview['label']) ?></strong>
                            <?php if ($urlPreview !== ''): ?>
                                <a href="<?= esc($urlPreview) ?>" target="_blank" rel="noopener">
                                    <i class="fas fa-external-link-alt"></i> Buka file
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php if ($urlPreview !== ''): ?>
                            <iframe src="<?= esc($urlPreview) ?>"
                                title="<?= esc($dokumenPreview['label']) ?>"
                                loading="lazy"></iframe>
                        <?php else: ?>
                            <div class="dokumen-kosong">
                                <i class="fas fa-file-alt"></i>
                                <span>Dokumen belum diunggah mahasiswa.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
            <small class="text-muted" style="font-size:12px">Bobot dan rentang kelulusan mengikuti konfigurasi rubrik Kaprodi.</small>
            <div class="bottom-actions mt-2">
                <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="btn btn-light border"><i class="fas fa-arrow-left mr-1"></i> Kembali</a>
                <button type="submit" name="aksi_penilaian" value="final" class="btn btn-primary"><i class="fas fa-check-circle mr-1"></i> Simpan Nilai</button>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('formPenilaianTiPengujiIlmu');
        if (!form) return;

        const inputs = Array.from(form.querySelectorAll('.nilai-penguji-ilmu'));
        const fmt = value => Number(value).toFixed(2).replace('.', ',');
        const konversi = <?= json_encode(array_values($konversi), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const tingkatRubrik = <?= json_encode(array_values($tingkatRubrik), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        const currentRole = <?= json_encode($peranPenilai, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

        function predikat(nilai) {
            const tingkat = tingkatRubrik.find(item =>
                nilai >= Number(item.skor_min) && nilai <= Number(item.skor_max)
            );
            return tingkat ? tingkat.nama_tingkat : 'Di luar rentang';
        }

        function calculate() {
            const groups = {};
            let allComplete = inputs.length > 0;

            inputs.forEach(input => {
                const key = input.dataset.group;
                if (!groups[key]) {
                    const card = input.closest('.rubric-card');
                    groups[key] = {
                        sum: 0,
                        count: 0,
                        weight: Number(card?.dataset.groupWeight || 0),
                        complete: true
                    };
                }

                const value = input.value.trim() === '' ? null : Number(input.value);
                const valid = value !== null && Number.isFinite(value) &&
                    value >= Number(input.min) && value <= Number(input.max);

                const idMatch = input.name.match(/\[(\d+)\]/);
                const status = idMatch ? document.getElementById('statusPengujiIlmu' + idMatch[1]) : null;

                if (!valid) {
                    groups[key].complete = false;
                    allComplete = false;
                    if (status) status.textContent = 'Belum dinilai';
                    return;
                }

                groups[key].sum += value;
                groups[key].count++;
                if (status) status.textContent = predikat(value);
            });

            let currentRoleWeightedTotal = 0;
            let currentRoleWeight = 0;
            Object.keys(groups).forEach(key => {
                const group = groups[key];
                const avg = group.complete && group.count > 0 ? group.sum / group.count : null;
                const avgEl = document.getElementById('rataKelompokPengujiIlmu' + key);
                const contributionEl = document.getElementById('kontribusiKelompokPengujiIlmu' + key);
                if (avgEl) avgEl.textContent = avg === null ? '—' : fmt(avg);
                if (contributionEl) contributionEl.textContent = avg === null ? '—' : fmt(avg * group.weight / 100);
                if (avg !== null) {
                    currentRoleWeightedTotal += avg * group.weight;
                    currentRoleWeight += group.weight;
                }
            });

            const currentRoleValue = allComplete && currentRoleWeight > 0 ?
                currentRoleWeightedTotal / currentRoleWeight : null;
            const currentRow = Array.from(document.querySelectorAll('.baris-rekap-peran'))
                .find(row => row.dataset.role === currentRole);

            if (currentRow) {
                currentRow.dataset.value = currentRoleValue === null ? '' : String(currentRoleValue);
                const nilaiCell = currentRow.querySelector('.nilai-rekap');
                if (nilaiCell) nilaiCell.textContent = currentRoleValue === null ? '—' : fmt(currentRoleValue);
            }

            let total = 0;
            let totalWeight = 0;
            let totalComplete = true;
            document.querySelectorAll('.baris-rekap-peran').forEach(row => {
                const weight = Number(row.dataset.weight || 0);
                const valueRaw = row.dataset.value;
                const value = valueRaw === '' ? null : Number(valueRaw);
                const resultCell = row.querySelector('.hasil-rekap');
                if (value === null || !Number.isFinite(value)) {
                    totalComplete = false;
                    if (resultCell) resultCell.textContent = '—';
                    return;
                }
                const result = value * weight / 100;
                total += result;
                totalWeight += weight;
                if (resultCell) resultCell.textContent = fmt(result);
            });

            const totalEl = document.getElementById('totalNilaiPengujiIlmu');
            const conversionEl = document.getElementById('konversiAngkaPengujiIlmu');
            const statusEl = document.getElementById('konversiStatusPengujiIlmu');
            const finalReady = totalComplete && totalWeight > 0;
            if (totalEl) totalEl.textContent = finalReady ? fmt(total) : '—';
            if (conversionEl) conversionEl.textContent = finalReady ? fmt(total) : '—';
            if (statusEl) {
                const hasilKonversi = finalReady ? konversi.find(item =>
                    total >= Number(item.skor_min) && total <= Number(item.skor_max)
                ) : null;
                statusEl.textContent = hasilKonversi ?
                    (hasilKonversi.nilai_huruf + ' · ' + hasilKonversi.status_kelulusan) :
                    (finalReady ? 'Di luar rentang' : 'Menunggu nilai');
                statusEl.className = 'grade-pill ml-1 ' +
                    (hasilKonversi && String(hasilKonversi.status_kelulusan).toLowerCase() === 'lulus' ?
                        'grade-high' : 'grade-low');
            }
            return allComplete;
        }

        inputs.forEach(input => input.addEventListener('input', calculate));
        calculate();

        form.addEventListener('submit', function(event) {
            const submitter = event.submitter;
            if (submitter && submitter.value === 'final' && !calculate()) {
                event.preventDefault();
                alert('Lengkapi seluruh nilai kriteria sebelum menyimpan nilai final.');
            }
        });
    });
</script>
<?= $this->endSection(); ?>