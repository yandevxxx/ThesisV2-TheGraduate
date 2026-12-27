//*ini view penilaian sidang pdsi.

<?= $this->extend("layout/template"); ?>
<?= $this->section("content"); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$kelompokDinamis = $kelompokDinamis ?? [];
$nilaiMap = $nilaiMap ?? [];
$konversi = $konversi ?? [];
$tingkatRubrik = $tingkatRubrik ?? [];
$peranPenilai = $peranPenilai ?? '';
$jenisRubrik = $jenisRubrik ?? 'Skripsi';
$statusVisibilitasNilai = (int) ($statusVisibilitasNilai ?? 0);
$idSidangVisibilitas = (int) ($detailSidangSkripsi['id'] ?? $detailSidangSkripsi['id_sidang_skripsi'] ?? 0);

$safe = static function ($key, $fallback = '-') use ($detail) {
    return esc($detail[$key] ?? $fallback);
};

$fmt = static function ($value) {
    return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
};

$totalBobot = 0;
$totalKriteria = 0;
foreach ($kelompokDinamis as $g) {
    $totalBobot += (float) ($g['bobot'] ?? 0);
    $totalKriteria += count($g['kriteria'] ?? []);
}
?>

<style>
:root{--pn-navy:#102747;--pn-blue:#2454d6;--pn-bg:#f3f7fb;--pn-border:#e5ebf2;--pn-muted:#718096;--pn-text:#263449;--pn-green:#16a36a}
.pn-page{background:var(--pn-bg);margin:-1.5rem -1.5rem 0;padding:22px 24px 30px;color:var(--pn-text);min-height:100vh;box-sizing:border-box}
.pn-page *{box-sizing:border-box}
.pn-top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:18px}
.pn-backtop{font-size:14px;color:#68788d;text-decoration:none}
.pn-title{font-size:21px;font-weight:750;color:#17243a;margin:5px 0}
.pn-subtitle{font-size:12px;color:#6b7788;margin:0 0 10px}
.pn-tags{display:flex;gap:8px;flex-wrap:wrap}
.pn-tag{font-size:10px;padding:5px 10px;border-radius:20px;background:#e8efff;color:#3157b7;font-weight:650}
.pn-tag.green{background:#e0f8ec;color:#16804f}
.pn-card{background:#fff;border:1px solid var(--pn-border);border-radius:12px;box-shadow:0 2px 7px rgba(26,48,79,.035);margin-bottom:15px;overflow:hidden}
.pn-card-head{padding:13px 16px;border-bottom:1px solid var(--pn-border);display:flex;align-items:center;justify-content:space-between;gap:10px}
.pn-card-title{font-size:13px;font-weight:750;color:#263449;margin:0}
.pn-card-sub{font-size:10px;color:#7b8796;margin-top:3px}
.pn-card-body{padding:15px}
.pn-info-head{background:#fbfdff}
.pn-info-icon{width:34px;height:34px;border-radius:50%;background:#e8f0ff;color:#2454d6;display:inline-flex;align-items:center;justify-content:center;margin-right:9px}
.pn-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
.pn-field label{display:block;font-size:13px;color:#59677a;margin:0 0 5px}
.pn-field input,.pn-field textarea{width:100%;background:#f8fafc;border:1px solid #e7edf4;border-radius:7px;padding:8px 10px;color:#34445b;font-size:14px;min-height:34px}
.pn-field textarea{height:75px;resize:vertical}
.pn-field.full{grid-column:1/-1}
.pn-group{margin-bottom:14px}
.pn-group-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:13px 16px;background:#fff;border:1px solid var(--pn-border);border-bottom:0;border-radius:11px 11px 0 0}
.pn-group-name{font-size:15px;font-weight:750;color:#263449}
.pn-weight{font-size:12px;color:#3157b7;background:#eaf0ff;border-radius:20px;padding:4px 8px;margin-left:7px;font-weight:650}
.pn-group-stats{font-size:12px;color:#6d7888;display:flex;gap:14px}
.pn-group-stats strong{color:#263449}
.pn-criteria{background:#fff;border:1px solid var(--pn-border);border-radius:0 0 11px 11px;overflow:hidden}
.pn-criterion{padding:12px 14px;border-bottom:1px solid #edf1f5;background:#fff}
.pn-criterion:last-child{border-bottom:0}
.pn-criterion-top{display:grid;grid-template-columns:34px minmax(0,1fr) 112px 78px;gap:10px;align-items:center}
.pn-number{font-size:14px;color:#3157b7;font-weight:750}
.pn-description{font-size:15px;color:#39485d;line-height:1.45;font-weight:650}
.pn-rating{justify-self:end;font-size:14px;padding:4px 7px;border-radius:15px;background:#e7f8ee;color:#17804f;white-space:nowrap}
.pn-rating.mid{background:#eaf0ff;color:#3157b7}
.pn-score{width:78px;border:1px solid #e1e8f0;border-radius:6px;padding:6px 4px;font-size:14px;text-align:center;color:#24344b}
.pn-score:focus{outline:0;border-color:var(--pn-blue);box-shadow:0 0 0 2px rgba(36,84,214,.10)}
.pn-levels{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:7px;margin:10px 0 0 44px}
.pn-level{font-size:12px;line-height:1.4;padding:8px;border-radius:7px;background:#f6f8fb;color:#59677a;border:1px solid #edf1f5}
.pn-level strong{display:block;font-size:12px;margin-bottom:4px}
.pn-level:nth-child(1){background:#e8f7ee;border-color:#d8f0e1;color:#18784b}
.pn-level:nth-child(2){background:#eaf0ff;border-color:#dce6ff;color:#3157b7}
.pn-level:nth-child(3){background:#fff6df;border-color:#f6e9c2;color:#89651b}
.pn-level:nth-child(4){background:#ffeded;border-color:#f7dede;color:#ae4d4d}
.pn-summary-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:stretch}
.pn-summary-grid>.pn-card{min-width:0}
.pn-summary-table{width:100%;border-collapse:collapse;font-size:10px}
.pn-summary-table th{color:#788596;font-weight:500;text-align:left;padding:8px 5px;border-bottom:1px solid #edf1f5}
.pn-summary-table td{padding:9px 5px;border-bottom:1px solid #edf1f5;color:#435168}
.pn-summary-table td:last-child,.pn-summary-table th:last-child{text-align:right}
.pn-total{font-weight:800;color:#2454d6!important;font-size:15px}
.pn-pass{color:#16804f!important;font-weight:700}
.pn-range{margin-top:14px}
.pn-range-items{display:flex;gap:8px;flex-wrap:wrap;padding:12px 14px}
.pn-range-item{font-size:9px;border-radius:18px;padding:6px 9px;background:#e5f8ed;color:#16804f}
.pn-range-item.blue{background:#eaf0ff;color:#3157b7}
.pn-range-item.gray{background:#fff6df;color:#89651b}
.pn-range-item.red{background:#ffeded;color:#c34b4b}
.pn-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 0 0}
.pn-actions small{font-size:14px;color:#788596}
.pn-action-buttons{display:flex;gap:8px}
.pn-btn{border:0;border-radius:7px;padding:9px 15px;font-size:11px;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;gap:7px}
.pn-action-buttons .pn-btn{font-size:14px}
.pn-btn-light{background:#fff;color:#34445b;border:1px solid #e2e8f0}
.pn-btn-primary{background:#2454d6;color:#fff}
.pn-empty{font-size:11px;color:#7b8796;padding:16px;text-align:center}
.pn-visibility{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:13px 16px}
.pn-visibility-info{font-size:11px;color:#59677a;line-height:1.5}
.pn-visibility-info strong{display:block;color:#263449;font-size:12px;margin-bottom:3px}
.pn-visibility-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.pn-visibility-status{font-size:10px;font-weight:700;padding:5px 9px;border-radius:20px}
.pn-visibility-status.show{background:#e0f8ec;color:#16804f}
.pn-visibility-status.hide{background:#fff1df;color:#a56a12}
.pn-visibility-btn{border:0;border-radius:7px;padding:8px 12px;font-size:10px;font-weight:650;cursor:pointer}
.pn-visibility-btn.show{background:#2454d6;color:#fff}
.pn-visibility-btn.hide{background:#fff;color:#34445b;border:1px solid #e2e8f0}
@media(max-width:767px){.pn-visibility{align-items:flex-start;flex-direction:column}.pn-visibility-actions{width:100%}}

.pn-document-grid{display:grid;grid-template-columns:1fr;gap:14px}
.pn-document-item{border:1px solid var(--pn-border);border-radius:9px;overflow:hidden;background:#fff}
.pn-document-title{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:11px 13px;background:#fbfdff;border-bottom:1px solid var(--pn-border);font-size:11px;color:var(--pn-text)}
.pn-document-open{font-size:10px;color:#2454d6;text-decoration:none;white-space:nowrap}
.pn-document-item iframe{display:block;width:100%;height:480px;border:0;background:#f8fafc}
.pn-document-empty{min-height:100px;display:flex;align-items:center;justify-content:center;gap:8px;color:#7b8796;font-size:11px;background:#f8fafc}
@media(max-width:767px){.pn-document-title{align-items:flex-start;flex-direction:column}.pn-document-item iframe{height:360px}}
/* Warna label tingkat penilaian mengikuti warna deskripsi */

.label-sangat-memuaskan {
    color: #198754 !important;
    background-color: #e8f7ef !important;
}

.label-memuaskan {
    color: #2864b4 !important;
    background-color: #eaf1ff !important;
}

.label-kurang-memuaskan {
    color: #a87900 !important;
    background-color: #fff5dc !important;
}

.label-tidak-memuaskan {
    color: #c03945 !important;
    background-color: #fdebed !important;
}

/* Badge predikat di samping input memakai warna yang sama dengan deskripsi. */
.pn-rating.label-sangat-memuaskan,
.pn-rating.label-memuaskan,
.pn-rating.label-kurang-memuaskan,
.pn-rating.label-tidak-memuaskan {
    border: 1px solid transparent;
    font-weight: 650;
}
@media(max-width:767px){.pn-page{margin:-1rem -1rem 0;padding:16px 12px}.pn-info-grid,.pn-summary-grid{grid-template-columns:1fr}.pn-criterion-top{grid-template-columns:22px minmax(0,1fr) 60px;gap:7px}.pn-rating{display:none}.pn-levels{grid-template-columns:repeat(2,minmax(0,1fr));margin-left:29px}.pn-group-stats{gap:6px;flex-direction:column;text-align:right}.pn-actions{align-items:flex-start;flex-direction:column}.pn-action-buttons{width:100%}.pn-action-buttons .pn-btn{flex:1;justify-content:center}}
</style>

<div class="pn-page">
    <?php if (session()->getFlashdata('message')): $flash = session()->getFlashdata('message'); ?>
        <div id="flashdata" data-open="true">
            <p id="icon" hidden><?= esc($flash['icon'] ?? '') ?></p>
            <p id="title" hidden><?= esc($flash['title'] ?? '') ?></p>
            <p id="text" hidden><?= esc($flash['text'] ?? '') ?></p>
        </div>
    <?php endif; ?>

    <div class="pn-top">
        <div>
            <a class="pn-backtop" href="<?= base_url('dosen/pengujiSidangSkripsi') ?>">← Kembali ke Jadwal Sidang</a>
            <h1 class="pn-title">Form Penilaian <?= esc($jenisRubrik) ?></h1>
            <p class="pn-subtitle">Masukkan nilai skala 0–100 pada setiap kriteria. Deskripsi dan rentang predikat mengikuti rubrik yang ditetapkan Kaprodi.</p>
            <div class="pn-tags">
                <span class="pn-tag">Jenis Tugas Akhir: <?= esc($jenisRubrik) ?></span>
                <span class="pn-tag">Penilai: <?= esc($peranPenilai) ?></span>
                <span class="pn-tag green">Versi rubrik aktif</span>
            </div>
        </div>
    </div>

    <?php if ($idSidangVisibilitas > 0): ?>
        <section class="pn-card pn-visibility">
            <div class="pn-visibility-info">
                <strong>Visibilitas Rincian Penilaian</strong>
                Pengaturan ini menentukan apakah rincian nilai dari penilaian Anda dapat dilihat mahasiswa.
                <br>Rincian ditampilkan kepada mahasiswa hanya jika seluruh penilai yang diwajibkan memilih Tampilkan.
            </div>
            <div class="pn-visibility-actions">
                <span class="pn-visibility-status <?= $statusVisibilitasNilai === 1 ? 'show' : 'hide' ?>">
                    <?= $statusVisibilitasNilai === 1 ? 'Saat ini: Ditampilkan' : 'Saat ini: Disembunyikan' ?>
                </span>
                <form action="<?= base_url('dosen/penilaianSidangSkripsi/' . $idSidangVisibilitas . '/visibilitas') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ditampilkan" value="<?= $statusVisibilitasNilai === 1 ? '0' : '1' ?>">
                    <button type="submit" class="pn-visibility-btn <?= $statusVisibilitasNilai === 1 ? 'hide' : 'show' ?>">
                        <?= $statusVisibilitasNilai === 1 ? 'Sembunyikan' : 'Tampilkan' ?> Rincian
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>


    <section class="pn-card">
        <div class="pn-card-head pn-info-head">
            <div style="display:flex;align-items:center">
                <span class="pn-info-icon"><i class="fas fa-user-graduate"></i></span>
                <div><h2 class="pn-card-title">Informasi Lengkap Mahasiswa &amp; Sidang</h2><div class="pn-card-sub">Data peserta, tim pembimbing, penguji, dan catatan seminar sebelumnya</div></div>
            </div>
            <div class="pn-tags"><span class="pn-tag"><?= esc($jenisRubrik) ?></span></div>
        </div>
        <div class="pn-card-body">
            <div class="pn-info-grid">
    <div class="pn-field">
        <label>Nama Mahasiswa</label>
        <input readonly value="<?= $safe('nama_mahasiswa') ?>">
    </div>

    <div class="pn-field">
        <label>NPM</label>
        <input readonly value="<?= $safe('npm') ?>">
    </div>

    <div class="pn-field">
        <label>Bidang</label>
        <input readonly value="<?= $safe('nama_bidang', $detail['bidang'] ?? '-') ?>">
    </div>

    <div class="pn-field">
        <label>Jenis Tugas Akhir</label>
        <input readonly value="<?= $safe('jenis_skripsi', $jenisRubrik) ?>">
    </div>

    <div class="pn-field full">
        <label>Judul</label>
        <input readonly value="<?= $safe('judul') ?>">
    </div>

    <div class="pn-field">
        <label>Pembimbing Ilmu</label>
        <input readonly value="<?= $safe('pembimbing1') ?>">
    </div>

    <div class="pn-field">
        <label>Pembimbing Ilmu 2</label>
        <input readonly value="<?= $safe('pembimbing2') ?>">
    </div>

    <div class="pn-field">
        <label>Pembimbing Agama</label>
        <input readonly value="<?= $safe('pembimbing_agama') ?>">
    </div>

    <div class="pn-field">
        <label>Dosen Penguji</label>
        <input readonly value="<?= $safe('nama_penguji') ?>">
    </div>

    
<div class="pn-field">
    <label>Klien</label>
    <input readonly value="<?= esc(
        !empty($detail['nama_klien'])
            ? $detail['nama_klien'] . ' (' . ($detail['instansi_klien'] ?? '-') . ')'
            : ($detail['instansi_klien'] ?? '-')
    ) ?>">
</div>

<div class="pn-field">
    <label>Reviewer Seminar Proposal</label>
    <input readonly value="<?= esc($detail['nama_reviewer_sempro'] ?? '-') ?>">
</div>

<div class="pn-field">
    <label>Reviewer Seminar Prasidang</label>
    <input readonly value="<?= esc($detail['nama_reviewer_sempra'] ?? '-') ?>">
</div>

<div class="pn-field">
    <label>Rekomendasi Klaster Nilai</label>
    <input readonly value="<?= esc($detail['rekomendasi_nilai'] ?? '-') ?>">
</div>

<div class="pn-field">
    <label>Komentar Seminar Proposal Penguji 1</label>
    <textarea readonly><?= esc($detail['komentar_sempro_1'] ?? '-') ?></textarea>
</div>

<div class="pn-field">
    <label>Komentar Seminar Proposal Penguji 2</label>
    <textarea readonly><?= esc($detail['komentar_sempro_2'] ?? '-') ?></textarea>
</div>

<div class="pn-field">
    <label>Catatan Seminar Prasidang</label>
    <textarea readonly><?= esc($detail['komentar_sempra'] ?? '-') ?></textarea>
</div>

        </div>
    </section>

    <form action="<?= base_url('dosen/insertNilaiSidangSkripsiN') ?>" method="post" id="formPenilaianSidang">
        <?= csrf_field() ?>
        <input type="hidden" value="<?= esc($dataAkun['id'] ?? '') ?>" name="id_penilai">
        <input type="hidden" value="<?= esc($peranPenilai) ?>" name="peran_penilai">
        <input type="hidden" value="<?= esc($detail['id'] ?? $detail['id_sidang_skripsi'] ?? '') ?>" name="id_sidang_skripsi">
        <input type="hidden" value="<?= esc($detail['jenis_skripsi'] ?? $jenisRubrik) ?>" name="jenis_skripsi">
        <input type="hidden" value="<?= esc($idJenisTugasAkhir ?? '') ?>" name="id_jenis_tugas_akhir">
        <input type="hidden" value="<?= esc($idVersi ?? '') ?>" name="id_versi">

        <?php if (empty($kelompokDinamis)): ?>
            <div class="pn-card"><div class="pn-empty">Belum ada kelompok atau kriteria pada rubrik aktif untuk jenis tugas akhir ini. Periksa pengaturan rubrik Kaprodi.</div></div>
        <?php else: ?>
            <?php foreach ($kelompokDinamis as $index => $group): ?>
                <?php
                    $items = $group['kriteria'] ?? [];
                    if (!$items) continue;
                    $groupId = (int) ($group['id_kelompok'] ?? $index);
                    $weight = (float) ($group['bobot'] ?? 0);
                ?>
                <section class="pn-group" data-group="<?= esc($groupId) ?>" data-weight="<?= esc($weight) ?>">
                    <div class="pn-group-head">
                        <div>
                            <span class="pn-group-name"><?= ($index + 1) ?>. <?= esc($group['nama_kelompok'] ?? 'Kelompok Penilaian') ?></span>
                            <span class="pn-weight">Bobot <?= $fmt($weight) ?>%</span>
                        </div>
                        <div class="pn-group-stats">
                            <span>Rata-rata: <strong class="js-average">0.00</strong></span>
                            <span>Kontribusi: <strong class="js-contribution">0.00</strong></span>
                        </div>
                    </div>
                    <div class="pn-criteria">
                        <?php foreach ($items as $criterion): ?>
                            <?php
                                $criterionId = (int) $criterion['id_kriteria'];
                                $saved = $nilaiMap[$criterionId] ?? [];
                                $score = $saved['nilai'] ?? '';
                                $levels = $criterion['tingkat'] ?? [];
                            ?>
                            <div class="pn-criterion">
                                <div class="pn-criterion-top">
                                    <span class="pn-number"><?= esc($criterion['kode_kriteria'] ?? $criterion['urutan'] ?? '') ?></span>
                                    <span class="pn-description"><?= esc($criterion['nama_kriteria'] ?? '') ?></span>
                                    <span class="pn-rating js-rating">Belum dinilai</span>
                                    <input class="pn-score js-score" type="number" name="nilai_kriteria[<?= $criterionId ?>]" min="0" max="100" step="0.01" value="<?= esc($score) ?>" required aria-label="Nilai <?= esc($criterion['nama_kriteria'] ?? '') ?>">
                                </div>
                                <?php if ($levels): ?>
                                    <div class="pn-levels">
                                        <?php foreach ($levels as $level): ?>
                                            <div class="pn-level">
                                                <strong><?= esc($level['nama_tingkat'] ?? '') ?> (<?= $fmt($level['skor_min'] ?? 0) ?>–<?= $fmt($level['skor_max'] ?? 0) ?>)</strong>
                                                <?= esc($level['deskripsi'] ?? '') ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="pn-summary-grid">
            <section class="pn-card">
                <div class="pn-card-head"><h2 class="pn-card-title"><i class="fas fa-calculator" style="color:#2454d6;margin-right:7px"></i>Rekap Total Nilai</h2></div>
                <div class="pn-card-body">
                    <table class="pn-summary-table">
                        <thead><tr><th>Kelompok</th><th>Bobot</th><th>Rata-rata</th><th>Hasil</th></tr></thead>
                        <tbody id="pn-summary-rows">
                        <?php foreach ($kelompokDinamis as $index => $group): ?>
                            <?php if (empty($group['kriteria'])) continue; ?>
                            <tr data-summary-group="<?= esc((int) ($group['id_kelompok'] ?? $index)) ?>">
                                <td><?= esc($group['nama_kelompok'] ?? '') ?></td>
                                <td><?= $fmt($group['bobot'] ?? 0) ?>%</td>
                                <td class="js-summary-average">0.00</td>
                                <td class="js-summary-contribution">0.00</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3"><strong>Total Nilai <?= esc($jenisRubrik) ?></strong></td><td class="pn-total" id="pn-total">0.00</td></tr>
                        </tfoot>
                    </table>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;font-size:10px">
                        <span>Konversi Nilai Akhir</span><strong id="pn-grade">-</strong><span id="pn-status" class="pn-pass">-</span>
                    </div>
                </div>
            </section>

            <section class="pn-card">
                <div class="pn-card-head"><h2 class="pn-card-title"><i class="fas fa-info-circle" style="color:#68788d;margin-right:7px"></i>Konversi Nilai</h2></div>
                <div class="pn-card-body">
                    <table class="pn-summary-table pn-convert">
                        <thead><tr><th>Rentang Skor</th><th>Angka</th><th>Huruf</th><th>Arti / Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($konversi as $row): ?>
                            <tr>
                                <td><?= $fmt($row['skor_min'] ?? 0) ?> – <?= $fmt($row['skor_max'] ?? 0) ?></td>
                                <td><?= esc($row['nilai_angka'] ?? '-') ?></td>
                                <td><?= esc($row['nilai_huruf'] ?? '-') ?></td>
                                <td class="<?= strtolower((string)($row['status_kelulusan'] ?? '')) === 'lulus' ? 'pn-pass' : '' ?>"><?= esc($row['status_kelulusan'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$konversi): ?><tr><td colspan="4" class="pn-empty">Konversi nilai belum diatur Kaprodi.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="pn-card pn-range">
            <div class="pn-card-head">
                <h2 class="pn-card-title">
                    <i class="fas fa-sliders-h" style="color:#2454d6;margin-right:7px"></i>
                    Keterangan Rentang Predikat Nilai
                </h2>
            </div>
            <div class="pn-range-items">
                <?php if (!empty($tingkatRubrik)): ?>
                    <?php foreach ($tingkatRubrik as $tingkat): ?>
                        <?php
                            $namaTingkat = strtolower($tingkat['nama_tingkat'] ?? '');

                            if (strpos($namaTingkat, 'sangat') !== false) {
                                $classTingkat = 'label-sangat-memuaskan';
                            } elseif (strpos($namaTingkat, 'kurang') !== false) {
                                $classTingkat = 'label-kurang-memuaskan';
                            } elseif (strpos($namaTingkat, 'tidak') !== false) {
                                $classTingkat = 'label-tidak-memuaskan';
                            } else {
                                $classTingkat = 'label-memuaskan';
                            }
                        ?>
                        <span class="badge pn-range-item <?= $classTingkat ?>">
                            <?= esc($tingkat['nama_tingkat'] ?? '-') ?>
                            (<?= $fmt($tingkat['skor_min'] ?? 0) ?>–<?= $fmt($tingkat['skor_max'] ?? 0) ?>)
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="pn-empty">Rentang predikat belum tersedia pada rubrik ini.</div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Dokumen mahasiswa: ditampilkan setelah keterangan rentang predikat -->
        <section class="pn-card pn-documents">
            <div class="pn-card-head">
                <div>
                    <h2 class="pn-card-title">
                        <i class="fas fa-file-pdf" style="color:#2454d6;margin-right:7px"></i>
                        Dokumen Persyaratan Mahasiswa
                    </h2>
                    <div class="pn-card-sub">Dokumen yang diunggah mahasiswa untuk diperiksa dosen.</div>
                </div>
            </div>
            <div class="pn-card-body">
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

                <div class="pn-document-grid">
                    <?php foreach ($dokumenMahasiswa as $dokumen): ?>
                        <div class="pn-document-item">
                            <div class="pn-document-title">
                                <strong><?= esc($dokumen['label']) ?></strong>
                                <?php if (!empty($dokumen['file'])): ?>
                                    <a class="pn-document-open"
                                       href="<?= base_url($dokumen['folder'] . '/' . rawurlencode(basename((string) $dokumen['file']))) ?>"
                                       target="_blank" rel="noopener">
                                        <i class="fas fa-external-link-alt"></i> Buka file
                                    </a>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($dokumen['file'])): ?>
                                <iframe
                                    src="<?= base_url($dokumen['folder'] . '/' . rawurlencode(basename((string) $dokumen['file']))) ?>"
                                    title="<?= esc($dokumen['label']) ?>"
                                    loading="lazy">
                                </iframe>
                            <?php else: ?>
                                <div class="pn-document-empty">
                                    <i class="fas fa-file-excel"></i>
                                    <span>Dokumen belum diunggah mahasiswa.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <div class="pn-actions">
            <small>Total bobot kelompok: <?= $fmt($totalBobot) ?>% · Kriteria: <?= $totalKriteria ?></small>
            <div class="pn-action-buttons">
                <a class="pn-btn pn-btn-light" href="<?= base_url('dosen/pengujiSidangSkripsi') ?>">Kembali</a>
                <button type="submit" class="pn-btn pn-btn-primary"><i class="fas fa-check-circle"></i>Simpan Penilaian</button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const groups = [...document.querySelectorAll('.pn-group')];
    const summaryRows = [...document.querySelectorAll('[data-summary-group]')];
    const conversions = <?= json_encode(array_map(static function ($row) {
        return [
            'min' => (float) ($row['skor_min'] ?? 0),
            'max' => (float) ($row['skor_max'] ?? 0),
            'grade' => (string) ($row['nilai_huruf'] ?? ''),
            'status' => (string) ($row['status_kelulusan'] ?? ''),
        ];
    }, $konversi), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const levels = <?= json_encode(array_map(static function ($level) {
        return [
            'name' => (string) ($level['nama_tingkat'] ?? ''),
            'min' => (float) ($level['skor_min'] ?? 0),
            'max' => (float) ($level['skor_max'] ?? 0),
        ];
    }, $tingkatRubrik), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    function getLevelClass(name) {
        const normalized = (name || '').toLowerCase();

        if (normalized.includes('sangat')) {
            return 'label-sangat-memuaskan';
        }
        if (normalized.includes('kurang')) {
            return 'label-kurang-memuaskan';
        }
        if (normalized.includes('tidak')) {
            return 'label-tidak-memuaskan';
        }
        return 'label-memuaskan';
    }

    function update() {
        let total = 0;
        groups.forEach(group => {
            const id = group.dataset.group;
            const inputs = [...group.querySelectorAll('.js-score')];
            const values = inputs.map(el => el.value.trim() === '' ? null : Number(el.value))
                .filter(v => v !== null && Number.isFinite(v));
            const avg = values.length ? values.reduce((a, b) => a + b, 0) / values.length : 0;
            const weight = Number(group.dataset.weight || 0);
            const contribution = avg * weight / 100;
            total += contribution;

            group.querySelector('.js-average').textContent = avg.toFixed(2);
            group.querySelector('.js-contribution').textContent = contribution.toFixed(2);

            const row = summaryRows.find(el => el.dataset.summaryGroup === id);
            if (row) {
                row.querySelector('.js-summary-average').textContent = avg.toFixed(2);
                row.querySelector('.js-summary-contribution').textContent = contribution.toFixed(2);
            }

            inputs.forEach(input => {
                const value = input.value.trim() === '' ? null : Number(input.value);
                const badge = input.closest('.pn-criterion').querySelector('.js-rating');
                if (value === null || !Number.isFinite(value)) {
                    badge.textContent = 'Belum dinilai';
                    badge.className = 'pn-rating js-rating mid';
                } else {
                    const level = levels.find(item => value >= item.min && value <= item.max);
                    badge.textContent = level ? level.name : 'Di luar rentang';
                    badge.className = 'pn-rating js-rating' + (level ? ' ' + getLevelClass(level.name) : ' mid');
                }
            });
        });

        document.getElementById('pn-total').textContent = total.toFixed(2);
        const conversion = conversions.find(c => total >= c.min && total <= c.max);
        document.getElementById('pn-grade').textContent = conversion ? conversion.grade : '-';
        const status = conversion ? conversion.status : '-';
        const statusEl = document.getElementById('pn-status');
        statusEl.textContent = status;
        statusEl.className = status.toLowerCase() === 'lulus' ? 'pn-pass' : '';
    }

    document.querySelectorAll('.js-score').forEach(el => {
        el.addEventListener('input', () => {
            const n = Number(el.value);
            if (el.value !== '' && (n < 0 || n > 100)) {
                el.setCustomValidity('Nilai harus berada pada rentang 0 sampai 100.');
            } else {
                el.setCustomValidity('');
            }
            update();
        });
    });

    document.getElementById('formPenilaianSidang')?.addEventListener('submit', function (event) {
        const inputs = [...this.querySelectorAll('.js-score')];
        const incomplete = inputs.some(input => input.value.trim() === '');
        if (incomplete) {
            event.preventDefault();
            alert('Lengkapi nilai untuk seluruh kriteria terlebih dahulu.');
        }
    });

    update();
})();
</script>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script src="<?= base_url('assets/js/dosen/penilaianSidangNonProyek.js') ?>" defer></script>
<?= $this->endSection(); ?>
