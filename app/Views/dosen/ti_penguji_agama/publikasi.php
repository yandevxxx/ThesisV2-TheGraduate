<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$show = static function ($key, $fallback = '-') use ($detail) {
    $value = $detail[$key] ?? null;
    return esc(($value !== null && $value !== '') ? (string) $value : $fallback);
};

$kriteriaPengujiAgama = [
    ['nomor'=>'1.1','kode'=>'CPL06-KU','bobot'=>6,'judul'=>'Mampu mengaitkan topik TA dengan nilai dan ajaran Islam','tinggi'=>'Kaitan dijelaskan secara tepat dan relevan dengan etika Islam.','sedang'=>'Kaitan cukup relevan, tetapi penjelasannya masih umum.','rendah'=>'Tidak ada kaitan dengan nilai dan ajaran Islam.'],
    ['nomor'=>'1.2','kode'=>'CPL07-KU','bobot'=>6,'judul'=>'Mampu menggunakan rujukan Al-Qur’an, hadis, atau pendapat ulama secara tepat','tinggi'=>'Rujukan relevan, sumbernya jelas, dan ditafsirkan dengan tepat.','sedang'=>'Rujukan ada, tetapi kurang relevan atau penjelasannya belum mendalam.','rendah'=>'Tanpa rujukan atau menggunakan rujukan yang keliru.'],
    ['nomor'=>'1.3','kode'=>'CPL07-KU','bobot'=>4,'judul'=>'Mampu menjelaskan kemaslahatan dan batasan etis karya dalam pandangan Islam','tinggi'=>'Menjelaskan manfaat dan batasan etis secara seimbang.','sedang'=>'Menjelaskan manfaat tanpa membahas batasan etis secara memadai.','rendah'=>'Tidak dapat menjelaskan manfaat atau batasan etis.'],
    ['nomor'=>'1.4','kode'=>'CPL05-S','bobot'=>4,'judul'=>'Mampu menjawab pertanyaan keislaman dengan adab seorang muslim','tinggi'=>'Menjawab tepat dengan sikap santun dan dewasa.','sedang'=>'Menjawab sebagian dengan adab yang baik.','rendah'=>'Tidak dapat menjawab atau tidak beradab.'],
];

$infoFields = [
    ['Nama Mahasiswa','nama_mahasiswa'], ['NPM','npm'],
    ['Bidang','nama_bidang'], ['Jenis Tugas Akhir','jenis_skripsi'],
    ['Judul','judul','wide'],
    ['Pembimbing Ilmu','pembimbing1'], ['Pembimbing Ilmu 2','pembimbing2'],
    ['Pembimbing Agama','pembimbing_agama'], ['Dosen Penguji','nama_penguji'],
    ['Klien','nama_klien'], ['Reviewer Seminar Proposal','nama_reviewer_sempro'],
    ['Reviewer Seminar Prasidang','nama_reviewer_sempra'], ['Rekomendasi Kluster Nilai','rekomendasi_nilai'],
    ['Komentar Seminar Proposal Penguji 1','komentar_sempro','wide'],
    ['Komentar Seminar Proposal Penguji 2','komentar_sempra','wide'],
    ['Catatan Seminar Prasidang','catatan_sempra','wide'],
];
?>

<style>
.penguji-agama-publikasi-ti{font-size:12px;color:#344054}
.penguji-agama-publikasi-ti .page-heading{font-size:20px;font-weight:700;color:#202b3c;margin:2px 0 5px}
.penguji-agama-publikasi-ti .page-subtitle{font-size:11px;color:#778397;max-width:850px;margin-bottom:9px}
.penguji-agama-publikasi-ti .card{border:1px solid #e7ebf1;border-radius:10px;box-shadow:0 2px 8px rgba(25,45,75,.035)}
.penguji-agama-publikasi-ti .card-header{background:#fff;border-bottom:1px solid #edf0f4;border-radius:10px 10px 0 0;font-weight:700;color:#26364d}
.penguji-agama-publikasi-ti .soft-badge{display:inline-block;padding:4px 8px;border-radius:20px;font-size:9px;font-weight:600}
.penguji-agama-publikasi-ti .badge-blue{background:#eaf2ff;color:#2762ae}
.penguji-agama-publikasi-ti .badge-green{background:#e8f7ef;color:#16834b}
.penguji-agama-publikasi-ti .field-label{font-size:10px;color:#68768a;font-weight:600;margin-bottom:4px}
.penguji-agama-publikasi-ti .form-control{font-size:11px;border:1px solid #e4e9f0;border-radius:6px;color:#344054;min-height:31px;padding:6px 9px}
.penguji-agama-publikasi-ti .form-control:disabled{background:#fbfcfe;color:#475467;opacity:1}
.penguji-agama-publikasi-ti textarea.form-control{min-height:65px;resize:vertical}
.penguji-agama-publikasi-ti .info-card .card-body{padding:14px 16px 9px}
.penguji-agama-publikasi-ti .rubric-card .card-body{padding:12px 14px}
.penguji-agama-publikasi-ti .rubric-top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.penguji-agama-publikasi-ti .rubric-title{font-size:12px;font-weight:700;color:#26364d}
.penguji-agama-publikasi-ti .rubric-meta{font-size:10px;color:#7b8798}
.penguji-agama-publikasi-ti .rubric-item{padding:10px 2px 11px;border-bottom:1px solid #edf0f4}
.penguji-agama-publikasi-ti .rubric-item:last-child{border-bottom:0;padding-bottom:3px}
.penguji-agama-publikasi-ti .rubric-item-head{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-bottom:4px}
.penguji-agama-publikasi-ti .rubric-no{font-weight:700;color:#2866b2;font-size:10px}
.penguji-agama-publikasi-ti .rubric-code{font-size:9px;color:#667085}
.penguji-agama-publikasi-ti .rubric-weight{font-size:9px;color:#2866b2;background:#edf4ff;padding:2px 6px;border-radius:10px;font-weight:600}
.penguji-agama-publikasi-ti .rubric-name{font-size:11px;font-weight:600;color:#344054;margin-bottom:7px}
.penguji-agama-publikasi-ti .rubric-content{display:grid;grid-template-columns:1.05fr 1.05fr .72fr;gap:7px;margin-right:145px}
.penguji-agama-publikasi-ti .level-box{padding:7px 8px;border-radius:5px;min-height:49px;font-size:9px;line-height:1.35}
.penguji-agama-publikasi-ti .level-box strong{display:block;font-size:9px;margin-bottom:3px}
.penguji-agama-publikasi-ti .level-high{background:#e9f8f0;border:1px solid #d7f0e2;color:#286b4b}
.penguji-agama-publikasi-ti .level-mid{background:#edf5ff;border:1px solid #dceafe;color:#315d91}
.penguji-agama-publikasi-ti .level-low{background:#fff0f0;border:1px solid #f9dddd;color:#a24a4a}
.penguji-agama-publikasi-ti .rubric-input{position:absolute;right:0;top:0;display:flex;align-items:center;gap:8px}
.penguji-agama-publikasi-ti .rubric-input small{font-size:9px;color:#778397;white-space:nowrap}
.penguji-agama-publikasi-ti .rubric-input input{width:62px;height:28px;text-align:center;font-weight:700;padding:3px}
.penguji-agama-publikasi-ti .rubric-item-main{position:relative}
.penguji-agama-publikasi-ti .grade-pill{display:inline-block;padding:3px 7px;border-radius:20px;font-size:9px;white-space:nowrap}
.penguji-agama-publikasi-ti .grade-high{background:#e6f7ed;color:#16834b}
.penguji-agama-publikasi-ti .grade-mid{background:#eaf2ff;color:#2762ae}
.penguji-agama-publikasi-ti .grade-low{background:#fff0f0;color:#b54747}
.penguji-agama-publikasi-ti .summary-number{font-size:16px;font-weight:700;color:#2454c5}
.penguji-agama-publikasi-ti .summary-table td,.penguji-agama-publikasi-ti .summary-table th{font-size:10px;padding:7px 5px;vertical-align:middle}
.penguji-agama-publikasi-ti .summary-table th{color:#748094;font-weight:600;border-top:0}
.penguji-agama-publikasi-ti .conversion-table td,.penguji-agama-publikasi-ti .conversion-table th{font-size:9px;padding:5px 6px;vertical-align:middle}
.penguji-agama-publikasi-ti .conversion-table th{background:#fafbfd;color:#68768a;border-top:0}
.penguji-agama-publikasi-ti .pass{color:#16834b;font-weight:600}
.penguji-agama-publikasi-ti .fail{color:#c0392b;font-weight:600}
.penguji-agama-publikasi-ti .predicate-legend{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.penguji-agama-publikasi-ti .predicate-legend small{font-size:9px;color:#68768a}
.penguji-agama-publikasi-ti .bottom-actions{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap}
.penguji-agama-publikasi-ti .btn{font-size:10px;border-radius:6px;padding:7px 12px}
.penguji-agama-publikasi-ti .btn-primary{background:#244fce;border-color:#244fce}
.penguji-agama-publikasi-ti .btn-primary:hover{background:#1d43b4;border-color:#1d43b4}
@media(max-width:767px){.penguji-agama-publikasi-ti .rubric-content{grid-template-columns:1fr;margin-right:0}.penguji-agama-publikasi-ti .rubric-input{position:static;justify-content:flex-end;margin-top:7px}.penguji-agama-publikasi-ti .bottom-actions{width:100%}.penguji-agama-publikasi-ti .bottom-actions .btn{flex:1}}
</style>

<div class="penguji-agama-publikasi-ti">
    <div class="mb-3">
        <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted d-inline-block mb-2" style="font-size:10px">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
        <h1 class="page-heading">Form Penilaian Publikasi Ilmiah — Penguji Agama</h1>
        <p class="page-subtitle">Masukkan nilai skala 0–100 pada empat kriteria penilaian Penguji Agama Publikasi Ilmiah. Nilai rata-rata dan kontribusi bobot dihitung otomatis.</p>
        <span class="soft-badge badge-green mr-1">Jenis Rubrik: Publikasi Ilmiah</span>
        <span class="soft-badge badge-blue">Semester Ganjil 2025/2026</span>
    </div>

    <div class="card info-card mb-3">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <i class="fas fa-user-graduate text-primary mr-2"></i>
                Informasi Lengkap Mahasiswa & Sidang Publikasi Ilmiah
                <div class="text-muted mt-1" style="font-size:9px;font-weight:400;margin-left:23px">Data peserta, tim pembimbing, penguji, dan catatan seminar sebelumnya.</div>
            </div>
            <div><span class="soft-badge badge-blue">SKRIPSI</span> <span class="soft-badge badge-green">Kluster: TINGGI</span></div>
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
                <div class="rubric-title"><i class="fas fa-clipboard-list text-primary mr-1"></i> 1. Lembar Penguji Agama <span class="soft-badge badge-blue ml-1">Bobot 20%</span></div>
                <div class="rubric-meta">Rata-rata: <strong id="rataRataPengujiAgama">0,00</strong> &nbsp; Kontribusi: <strong id="kontribusiPengujiAgama">0,00</strong></div>
            </div>
        </div>
        <div class="card-body">
            <?php foreach ($kriteriaPengujiAgama as $i => $item): ?>
                <div class="rubric-item">
                    <div class="rubric-item-main">
                        <div class="rubric-item-head">
                            <span class="rubric-no"><?= esc($item['nomor']) ?></span>
                            <span class="rubric-code"><?= esc($item['kode']) ?></span>
                            <span class="rubric-weight">Bobot <?= $item['bobot'] ?>%</span>
                        </div>
                        <div class="rubric-name"><?= esc($item['judul']) ?></div>
                        <div class="rubric-content">
                            <div class="level-box level-high"><strong>Tinggi (91–100)</strong><?= esc($item['tinggi']) ?></div>
                            <div class="level-box level-mid"><strong>Sedang (71–90)</strong><?= esc($item['sedang']) ?></div>
                            <div class="level-box level-low"><strong>Rendah (0–70)</strong><?= esc($item['rendah']) ?></div>
                        </div>
                        <div class="rubric-input">
                            <small id="statusPengujiAgama<?= $i ?>">Belum dinilai</small>
                            <input type="number" class="form-control nilai-penguji-agama" min="0" max="100" step="1" data-bobot="<?= $item['bobot'] ?>" placeholder="—">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header py-3"><i class="fas fa-calculator text-primary mr-1"></i> Rekap Total Nilai</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table summary-table">
                            <thead><tr><th>Penilaian</th><th class="text-center">Bobot</th><th class="text-center">Rata-rata</th><th class="text-right">Hasil</th></tr></thead>
                            <tbody>
                                <tr><td>1. Lembar Pembimbing — Publikasi Ilmiah</td><td class="text-center">40%</td><td class="text-center">0,00</td><td class="text-right">0,00</td></tr>
                                <tr><td>2. Lembar Penguji Ilmu — Publikasi Ilmiah</td><td class="text-center">40%</td><td class="text-center">0,00</td><td class="text-right">0,00</td></tr>
                                <tr><td colspan="4" class="text-muted">Nilai role lain akan ditampilkan setelah form masing-masing role diisi.</td></tr>
                                <tr><td>3. Lembar Penguji Agama — Publikasi Ilmiah</td><td class="text-center">20%</td><td class="text-center" id="rekapRataPengujiAgama">0,00</td><td class="text-right" id="rekapHasilPengujiAgama">0,00</td></tr>
                                <tr><td class="font-weight-bold">Total Nilai Publikasi Ilmiah</td><td class="text-center font-weight-bold">100%</td><td class="text-center">—</td><td class="text-right summary-number" id="totalNilaiSkripsiAgama">0,00</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-4"><small class="text-muted">Konversi Nilai Akhir</small><div><strong id="konversiAngkaPengujiAgama">0,00</strong> <span class="grade-pill grade-low ml-1" id="konversiStatusPengujiAgama">Tidak Lulus</span></div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="card h-100">
                <div class="card-header py-3"><i class="far fa-clock text-primary mr-1"></i> Konversi Nilai</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered conversion-table mb-0">
                            <thead><tr><th>Rentang Skor (Skala 100)</th><th>Angka (Skala 4)</th><th>Huruf</th><th>Arti / Status</th></tr></thead>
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
        <div class="card-header py-3"><i class="fas fa-chart-bar text-primary mr-1"></i> Keterangan Rentang Predikat Nilai</div>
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
            <button type="button" class="btn btn-light border" id="btnDraftPengujiAgama"><i class="fas fa-save mr-1"></i> Simpan Draft</button>
            <button type="button" class="btn btn-primary" id="btnSimpanPengujiAgama"><i class="fas fa-check-circle mr-1"></i> Simpan Nilai Publikasi</button>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = Array.from(document.querySelectorAll('.nilai-penguji-agama'));
    const totalBobot = inputs.reduce((sum, input) => sum + Number(input.dataset.bobot), 0);
    const fmt = value => Number(value).toFixed(2).replace('.', ',');

    function convert(score) {
        if (score >= 80) return ['4,00','A',true];
        if (score >= 75) return ['3,75','A-',true];
        if (score >= 70) return ['3,50','B+',true];
        if (score >= 65) return ['3,00','B',true];
        if (score >= 60) return ['2,75','B-',false];
        if (score >= 55) return ['2,50','C+',false];
        if (score >= 50) return ['2,00','C',false];
        if (score >= 45) return ['1,50','D',false];
        return ['0,00','E',false];
    }

    function calculate() {
        let weighted = 0;
        let complete = true;
        inputs.forEach((input, index) => {
            const value = input.value === '' ? null : Number(input.value);
            const status = document.getElementById('statusPengujiAgama' + index);
            if (value === null || !Number.isFinite(value) || value < 0 || value > 100) {
                complete = false;
                status.textContent = 'Belum dinilai';
                status.className = 'text-muted';
                return;
            }
            weighted += value * Number(input.dataset.bobot);
            status.textContent = value >= 85 ? 'Sangat Memuaskan' : value >= 70 ? 'Memuaskan' : value >= 55 ? 'Kurang Memuaskan' : 'Tidak Memuaskan';
            status.className = value >= 85 ? 'grade-pill grade-high' : value >= 70 ? 'grade-pill grade-mid' : value >= 55 ? 'grade-pill' : 'grade-pill grade-low';
        });

        const average = complete && totalBobot ? weighted / totalBobot : null;
        const contribution = average === null ? null : average * 0.20;
        document.getElementById('rataRataPengujiAgama').textContent = average === null ? '0,00' : fmt(average);
        document.getElementById('kontribusiPengujiAgama').textContent = contribution === null ? '0,00' : fmt(contribution);
        document.getElementById('rekapRataPengujiAgama').textContent = average === null ? '0,00' : fmt(average);
        document.getElementById('rekapHasilPengujiAgama').textContent = contribution === null ? '0,00' : fmt(contribution);

        // Nilai total akhir belum final sampai tiga role lain diisi.
        document.getElementById('totalNilaiSkripsiAgama').textContent = contribution === null ? '0,00' : fmt(contribution);

        const angka = document.getElementById('konversiAngkaPengujiAgama');
        const status = document.getElementById('konversiStatusPengujiAgama');
        if (average === null) {
            angka.textContent = '0,00';
            status.textContent = 'Menunggu nilai';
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

    document.getElementById('btnDraftPengujiAgama').addEventListener('click', function () {
        alert('Tampilan Simpan Draft tersedia. Penyimpanan belum dihubungkan ke backend.');
    });
    document.getElementById('btnSimpanPengujiAgama').addEventListener('click', function () {
        if (!calculate()) {
            alert('Lengkapi seluruh nilai Penguji Agama Publikasi Ilmiah terlebih dahulu.');
            return;
        }
        alert('Frontend penilaian Penguji Agama Publikasi Ilmiah siap. Penyimpanan database dibuat pada tahap backend.');
    });
    calculate();
});
</script>
<?= $this->endSection(); ?>
