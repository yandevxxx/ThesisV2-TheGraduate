<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];

$show = static function ($key, $fallback = '-') use ($detail) {
    $value = $detail[$key] ?? null;
    return esc(($value !== null && $value !== '') ? (string) $value : $fallback);
};

$kriteriaPublikasi = [
    [
        'nomor' => '1.1',
        'kode' => 'CPL02-P',
        'bobot' => 8,
        'judul' => 'Mampu mengidentifikasi permasalahan dan kebutuhan publikasi ilmiah',
        'tinggi' => 'Identifikasi masalah sangat jelas, relevan, dan didukung sumber ilmiah yang kuat.',
        'sedang' => 'Identifikasi masalah cukup jelas, tetapi dukungan sumber atau fokus masih perlu diperkuat.',
        'rendah' => 'Permasalahan tidak teridentifikasi dengan jelas atau kurang relevan.'
    ],
    [
        'nomor' => '1.2',
        'kode' => 'CPL04-P',
        'bobot' => 8,
        'judul' => 'Mampu mengembangkan kebaruan dan kontribusi ilmiah',
        'tinggi' => 'Kebaruan dan kontribusi dijelaskan secara kuat serta memiliki nilai tambah yang jelas.',
        'sedang' => 'Kebaruan atau kontribusi sudah terlihat, tetapi penjelasannya belum mendalam.',
        'rendah' => 'Kebaruan dan kontribusi ilmiah belum terlihat atau tidak didukung.'
    ],
    [
        'nomor' => '1.3',
        'kode' => 'CPL08-KK',
        'bobot' => 8,
        'judul' => 'Mampu menerapkan metode penelitian dan analisis data',
        'tinggi' => 'Metode dan analisis diterapkan secara tepat, konsisten, dan dapat dipertanggungjawabkan.',
        'sedang' => 'Metode dan analisis cukup sesuai, tetapi masih terdapat kekurangan penerapan.',
        'rendah' => 'Metode atau analisis tidak sesuai dengan tujuan publikasi.'
    ],
    [
        'nomor' => '1.4',
        'kode' => 'CPL10-KK',
        'bobot' => 8,
        'judul' => 'Mampu menyusun naskah ilmiah sesuai kaidah publikasi',
        'tinggi' => 'Struktur, bahasa, sitasi, dan format naskah sesuai kaidah ilmiah dan pedoman publikasi.',
        'sedang' => 'Naskah cukup sistematis, tetapi masih ada kekurangan format atau penulisan ilmiah.',
        'rendah' => 'Naskah tidak mengikuti struktur atau kaidah penulisan ilmiah.'
    ],
    [
        'nomor' => '1.5',
        'kode' => 'CPL05-KU',
        'bobot' => 8,
        'judul' => 'Mampu mempresentasikan hasil publikasi ilmiah',
        'tinggi' => 'Presentasi runtut, jelas, komunikatif, dan menunjukkan penguasaan materi yang kuat.',
        'sedang' => 'Presentasi cukup jelas, tetapi alur atau penguasaan materi masih perlu ditingkatkan.',
        'rendah' => 'Presentasi tidak runtut dan menunjukkan penguasaan materi yang kurang.'
    ],
    [
        'nomor' => '1.6',
        'kode' => 'CPL04-P',
        'bobot' => 8,
        'judul' => 'Mampu menjawab pertanyaan serta mempertahankan argumentasi ilmiah',
        'tinggi' => 'Jawaban tepat, kritis, dan didukung argumentasi serta referensi ilmiah yang relevan.',
        'sedang' => 'Jawaban cukup tepat, tetapi argumentasi atau dukungan ilmiahnya belum kuat.',
        'rendah' => 'Tidak mampu menjawab pertanyaan atau mempertahankan argumentasi ilmiah.'
    ],
];

$infoFields = [
    ['Nama Mahasiswa', 'nama_mahasiswa'],
    ['NPM', 'npm'],
    ['Bidang', 'nama_bidang'],
    ['Jenis Tugas Akhir', 'jenis_skripsi'],
    ['Judul', 'judul', 'wide'],
    ['Pembimbing Ilmu', 'pembimbing1'],
    ['Pembimbing Ilmu 2', 'pembimbing2'],
    ['Pembimbing Agama', 'pembimbing_agama'],
    ['Dosen Penguji', 'nama_penguji'],
    ['Reviewer Seminar Proposal', 'nama_reviewer_sempro'],
    ['Reviewer Seminar Prasidang', 'nama_reviewer_sempra'],
    ['Rekomendasi Kluster Nilai', 'rekomendasi_nilai'],
    ['Komentar Seminar Proposal Penguji 1', 'komentar_sempro', 'wide'],
    ['Komentar Seminar Proposal Penguji 2', 'komentar_sempra', 'wide'],
    ['Catatan Seminar Prasidang', 'catatan_sempra', 'wide'],
];
?>

<style>
.publikasi-ti-page{font-size:12px;color:#344054}
.publikasi-ti-page .page-heading{font-size:20px;font-weight:700;color:#202b3c;margin:2px 0 5px}
.publikasi-ti-page .page-subtitle{font-size:11px;color:#778397;max-width:850px;margin-bottom:9px}
.publikasi-ti-page .card{border:1px solid #e7ebf1;border-radius:10px;box-shadow:0 2px 8px rgba(25,45,75,.035)}
.publikasi-ti-page .card-header{background:#fff;border-bottom:1px solid #edf0f4;border-radius:10px 10px 0 0;font-weight:700;color:#26364d}
.publikasi-ti-page .soft-badge{display:inline-block;padding:4px 8px;border-radius:20px;font-size:9px;font-weight:600}
.publikasi-ti-page .badge-blue{background:#eaf2ff;color:#2762ae}
.publikasi-ti-page .badge-green{background:#e8f7ef;color:#16834b}
.publikasi-ti-page .field-label{font-size:10px;color:#68768a;font-weight:600;margin-bottom:4px}
.publikasi-ti-page .form-control{font-size:11px;border:1px solid #e4e9f0;border-radius:6px;color:#344054;min-height:31px;padding:6px 9px}
.publikasi-ti-page .form-control:disabled{background:#fbfcfe;color:#475467;opacity:1}
.publikasi-ti-page textarea.form-control{min-height:65px;resize:vertical}
.publikasi-ti-page .info-card .card-body{padding:14px 16px 9px}
.publikasi-ti-page .rubric-card .card-body{padding:12px 14px}
.publikasi-ti-page .rubric-top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.publikasi-ti-page .rubric-title{font-size:12px;font-weight:700;color:#26364d}
.publikasi-ti-page .rubric-meta{font-size:10px;color:#7b8798}
.publikasi-ti-page .rubric-item{padding:10px 2px 11px;border-bottom:1px solid #edf0f4}
.publikasi-ti-page .rubric-item:last-child{border-bottom:0;padding-bottom:3px}
.publikasi-ti-page .rubric-item-head{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-bottom:4px}
.publikasi-ti-page .rubric-no{font-weight:700;color:#2866b2;font-size:10px}
.publikasi-ti-page .rubric-code{font-size:9px;color:#667085}
.publikasi-ti-page .rubric-weight{font-size:9px;color:#2866b2;background:#edf4ff;padding:2px 6px;border-radius:10px;font-weight:600}
.publikasi-ti-page .rubric-name{font-size:11px;font-weight:600;color:#344054;margin-bottom:7px}
.publikasi-ti-page .rubric-content{display:grid;grid-template-columns:1.05fr 1.05fr .72fr;gap:7px;margin-right:145px}
.publikasi-ti-page .level-box{padding:7px 8px;border-radius:5px;min-height:49px;font-size:9px;line-height:1.35}
.publikasi-ti-page .level-box strong{display:block;font-size:9px;margin-bottom:3px}
.publikasi-ti-page .level-high{background:#e9f8f0;border:1px solid #d7f0e2;color:#286b4b}
.publikasi-ti-page .level-mid{background:#edf5ff;border:1px solid #dceafe;color:#315d91}
.publikasi-ti-page .level-low{background:#fff0f0;border:1px solid #f9dddd;color:#a24a4a}
.publikasi-ti-page .rubric-input{position:absolute;right:0;top:0;display:flex;align-items:center;gap:8px}
.publikasi-ti-page .rubric-input small{font-size:9px;color:#778397;white-space:nowrap}
.publikasi-ti-page .rubric-input input{width:62px;height:28px;text-align:center;font-weight:700;padding:3px}
.publikasi-ti-page .rubric-item-main{position:relative}
.publikasi-ti-page .grade-pill{display:inline-block;padding:3px 7px;border-radius:20px;font-size:9px;white-space:nowrap}
.publikasi-ti-page .grade-high{background:#e6f7ed;color:#16834b}
.publikasi-ti-page .grade-mid{background:#eaf2ff;color:#2762ae}
.publikasi-ti-page .grade-low{background:#fff0f0;color:#b54747}
.publikasi-ti-page .summary-number{font-size:16px;font-weight:700;color:#2454c5}
.publikasi-ti-page .summary-table td,.publikasi-ti-page .summary-table th{font-size:10px;padding:7px 5px;vertical-align:middle}
.publikasi-ti-page .summary-table th{color:#748094;font-weight:600;border-top:0}
.publikasi-ti-page .conversion-table td,.publikasi-ti-page .conversion-table th{font-size:9px;padding:5px 6px;vertical-align:middle}
.publikasi-ti-page .conversion-table th{background:#fafbfd;color:#68768a;border-top:0}
.publikasi-ti-page .pass{color:#16834b;font-weight:600}
.publikasi-ti-page .fail{color:#c0392b;font-weight:600}
.publikasi-ti-page .predicate-legend{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.publikasi-ti-page .predicate-legend small{font-size:9px;color:#68768a}
.publikasi-ti-page .bottom-actions{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap}
.publikasi-ti-page .btn{font-size:10px;border-radius:6px;padding:7px 12px}
.publikasi-ti-page .btn-primary{background:#244fce;border-color:#244fce}
.publikasi-ti-page .btn-primary:hover{background:#1d43b4;border-color:#1d43b4}
@media(max-width:767px){
 .publikasi-ti-page .rubric-content{grid-template-columns:1fr;margin-right:0}
 .publikasi-ti-page .rubric-input{position:static;justify-content:flex-end;margin-top:7px}
 .publikasi-ti-page .bottom-actions{width:100%}
 .publikasi-ti-page .bottom-actions .btn{flex:1}
}
</style>

<div class="publikasi-ti-page">
    <div class="mb-3">
        <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted d-inline-block mb-2" style="font-size:10px">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
        <h1 class="page-heading">Form Penilaian Publikasi Ilmiah — Penguji Ilmu</h1>
        <p class="page-subtitle">
            Masukkan nilai skala 0–100 pada seluruh lembar penilaian Publikasi Ilmiah. Nilai rata-rata, kontribusi, bobot, dan konversi nilai akhir dihitung otomatis.
        </p>
        <span class="soft-badge badge-green mr-1">Jenis Rubrik: Publikasi Ilmiah</span>
        <span class="soft-badge badge-blue">Semester Ganjil 2025/2026</span>
    </div>

    <div class="card info-card mb-3">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <i class="fas fa-user-graduate text-primary mr-2"></i>
                Informasi Lengkap Mahasiswa & Sidang Skripsi
                <div class="text-muted mt-1" style="font-size:9px;font-weight:400;margin-left:23px">
                    Data peserta, tim pembimbing, penguji, dan catatan seminar sebelumnya.
                </div>
            </div>
            <div>
                <span class="soft-badge badge-blue">PUBLIKASI ILMIAH</span>
                <span class="soft-badge badge-green">Kluster: TINGGI</span>
            </div>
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

    <div class="card rubric-card mb-3">
        <div class="card-header py-3">
            <div class="rubric-top">
                <div class="rubric-title">
                    <i class="fas fa-clipboard-list text-primary mr-1"></i>
                    1. Lembar Penguji Ilmu — Publikasi Ilmiah
                    <span class="soft-badge badge-blue ml-1">Bobot 40%</span>
                </div>
                <div class="rubric-meta">
                    Rata-rata: <strong id="rataRataPublikasi">0,00</strong>
                    &nbsp; Kontribusi: <strong id="kontribusiPublikasi">0,00</strong>
                </div>
            </div>
        </div>
        <div class="card-body">
            <?php foreach ($kriteriaPublikasi as $i => $item): ?>
                <div class="rubric-item">
                    <div class="rubric-item-main">
                        <div class="rubric-item-head">
                            <span class="rubric-no"><?= esc($item['nomor']) ?></span>
                            <span class="rubric-code"><?= esc($item['kode']) ?></span>
                            <span class="rubric-weight">Bobot <?= $item['bobot'] ?>%</span>
                        </div>
                        <div class="rubric-name"><?= esc($item['judul']) ?></div>
                        <div class="rubric-content">
                            <div class="level-box level-high">
                                <strong>Tinggi (91–100)</strong>
                                <?= esc($item['tinggi']) ?>
                            </div>
                            <div class="level-box level-mid">
                                <strong>Sedang (71–90)</strong>
                                <?= esc($item['sedang']) ?>
                            </div>
                            <div class="level-box level-low">
                                <strong>Rendah (0–70)</strong>
                                <?= esc($item['rendah']) ?>
                            </div>
                        </div>
                        <div class="rubric-input">
                            <small id="statusPublikasi<?= $i ?>">Belum dinilai</small>
                            <input type="number" class="form-control nilai-publikasi"
                                   id="nilaiPublikasi<?= $i ?>" min="0" max="100" step="1"
                                   data-bobot="<?= $item['bobot'] ?>" placeholder="—">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header py-3">
                    <i class="fas fa-calculator text-primary mr-1"></i> Rekap Total Nilai
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table summary-table">
                            <thead>
                                <tr>
                                    <th>Lembar Penilaian</th>
                                    <th class="text-center">Bobot</th>
                                    <th class="text-center">Rata-rata</th>
                                    <th class="text-right">Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1. Lembar Penguji Ilmu — Publikasi Ilmiah</td>
                                    <td class="text-center">40%</td>
                                    <td class="text-center" id="rekapRataPublikasi">0,00</td>
                                    <td class="text-right" id="rekapHasilPublikasi">0,00</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Total Nilai Publikasi Ilmiah</td>
                                    <td class="text-center font-weight-bold">100%</td>
                                    <td class="text-center">—</td>
                                    <td class="text-right summary-number" id="totalNilaiPublikasi">0,00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <small class="text-muted">Konversi Nilai Akhir</small>
                        <div>
                            <strong id="konversiAngkaPublikasi">0,00</strong>
                            <span class="grade-pill grade-low ml-1" id="konversiStatusPublikasi">Tidak Lulus</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header py-3">
                    <i class="far fa-clock text-primary mr-1"></i> Konversi Nilai
                </div>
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
                                <tr><td>80,00 – 100</td><td>4,00</td><td>A</td><td class="pass">Lulus</td></tr>
                                <tr><td>75,00 – 79,99</td><td>3,75</td><td>A-</td><td class="pass">Lulus</td></tr>
                                <tr><td>70,00 – 74,99</td><td>3,50</td><td>B+</td><td class="pass">Lulus</td></tr>
                                <tr><td>65,00 – 69,99</td><td>3,00</td><td>B</td><td class="pass">Lulus</td></tr>
                                <tr><td>60,00 – 64,99</td><td>2,75</td><td>B-</td><td class="fail">Tidak Lulus</td></tr>
                                <tr><td>55,00 – 59,99</td><td>2,50</td><td>C+</td><td class="fail">Tidak Lulus</td></tr>
                                <tr><td>50,00 – 54,99</td><td>2,00</td><td>C</td><td class="fail">Tidak Lulus</td></tr>
                                <tr><td>45,00 – 49,99</td><td>1,50</td><td>D</td><td class="fail">Tidak Lulus</td></tr>
                                <tr><td>0 – 44,99</td><td>0,00</td><td>E</td><td class="fail">Tidak Lulus</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-3">
            <i class="fas fa-chart-bar text-primary mr-1"></i> Keterangan Rentang Predikat Nilai
        </div>
        <div class="card-body predicate-legend">
            <span class="grade-pill grade-high">Sangat Memuaskan</span><small>85–100</small>
            <span class="grade-pill grade-mid">Memuaskan</span><small>70–84,99</small>
            <span class="grade-pill" style="background:#fff4df;color:#9a6700">Kurang Memuaskan</span><small>55–69,99</small>
            <span class="grade-pill grade-low">Tidak Memuaskan</span><small>&lt;55</small>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <small class="text-muted">Batas kelulusan minimal nilai akhir: 65,00 (B).</small>
        <div class="bottom-actions mt-2">
            <button type="button" class="btn btn-light border" id="btnDraftPublikasi">
                <i class="fas fa-save mr-1"></i> Simpan Draft
            </button>
            <button type="button" class="btn btn-primary" id="btnSimpanPublikasi">
                <i class="fas fa-check-circle mr-1"></i> Simpan Nilai Publikasi
            </button>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = Array.from(document.querySelectorAll('.nilai-publikasi'));
    const totalBobot = inputs.reduce((sum, input) => sum + Number(input.dataset.bobot), 0);
    const fmt = value => Number(value).toFixed(2).replace('.', ',');

    function convert(score) {
        if (score >= 80) return ['4,00', 'A', true];
        if (score >= 75) return ['3,75', 'A-', true];
        if (score >= 70) return ['3,50', 'B+', true];
        if (score >= 65) return ['3,00', 'B', true];
        if (score >= 60) return ['2,75', 'B-', false];
        if (score >= 55) return ['2,50', 'C+', false];
        if (score >= 50) return ['2,00', 'C', false];
        if (score >= 45) return ['1,50', 'D', false];
        return ['0,00', 'E', false];
    }

    function calculate() {
        let weighted = 0;
        let complete = true;

        inputs.forEach((input, index) => {
            const value = input.value === '' ? null : Number(input.value);
            const status = document.getElementById('statusPublikasi' + index);

            if (value === null || !Number.isFinite(value) || value < 0 || value > 100) {
                complete = false;
                status.textContent = 'Belum dinilai';
                status.className = 'text-muted';
                return;
            }

            weighted += value * Number(input.dataset.bobot);
            status.textContent = value >= 85 ? 'Sangat Memuaskan'
                : value >= 70 ? 'Memuaskan'
                : value >= 55 ? 'Kurang Memuaskan'
                : 'Tidak Memuaskan';
            status.className = value >= 85 ? 'grade-pill grade-high'
                : value >= 70 ? 'grade-pill grade-mid'
                : value >= 55 ? 'grade-pill'
                : 'grade-pill grade-low';
        });

        const average = complete && totalBobot ? weighted / totalBobot : null;
        const contribution = average === null ? null : average * 0.40;

        document.getElementById('rataRataPublikasi').textContent = average === null ? '0,00' : fmt(average);
        document.getElementById('kontribusiPublikasi').textContent = contribution === null ? '0,00' : fmt(contribution);
        document.getElementById('rekapRataPublikasi').textContent = average === null ? '0,00' : fmt(average);
        document.getElementById('rekapHasilPublikasi').textContent = contribution === null ? '0,00' : fmt(contribution);
        document.getElementById('totalNilaiPublikasi').textContent = contribution === null ? '0,00' : fmt(contribution);

        const angka = document.getElementById('konversiAngkaPublikasi');
        const status = document.getElementById('konversiStatusPublikasi');

        if (average === null) {
            angka.textContent = '0,00';
            status.textContent = 'Tidak Lulus';
            status.className = 'grade-pill grade-low ml-1';
        } else {
            const result = convert(average);
            angka.textContent = result[0];
            status.textContent = result[1] + ' · ' + (result[2] ? 'Lulus' : 'Tidak Lulus');
            status.className = 'grade-pill ' + (result[2] ? 'grade-high' : 'grade-low') + ' ml-1';
        }
        return complete;
    }

    inputs.forEach(input => input.addEventListener('input', function () {
        if (this.value !== '') this.value = Math.max(0, Math.min(100, Number(this.value)));
        calculate();
    }));

    document.getElementById('btnDraftPublikasi').addEventListener('click', function () {
        alert('Tampilan Simpan Draft tersedia. Penyimpanan belum dihubungkan ke backend.');
    });

    document.getElementById('btnSimpanPublikasi').addEventListener('click', function () {
        if (!calculate()) {
            alert('Lengkapi seluruh nilai Penguji Ilmu terlebih dahulu.');
            return;
        }
        alert('Frontend penilaian Publikasi Ilmiah siap. Penyimpanan database dibuat pada tahap backend.');
    });

    calculate();
});
</script>
<?= $this->endSection(); ?>
