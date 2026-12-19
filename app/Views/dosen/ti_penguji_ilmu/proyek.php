<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$escv = static fn($value, $fallback = '-') => esc(($value !== null && $value !== '') ? (string) $value : $fallback);

// Nilai contoh hanya untuk memperlihatkan desain frontend sebelum data dummy/testing disiapkan.
$kriteriaPengujiIlmu = [
    ['nomor' => '2.1', 'nama' => 'Mampu merancang arsitektur, model data, dan antarmuka sistem', 'kode' => 'CPL09 - KK', 'bobot' => 8, 'nilai' => 86],
    ['nomor' => '2.2', 'nama' => 'Mampu mengimplementasikan sistem yang berjalan dengan kode berkualitas', 'kode' => 'CPL08 - KK', 'bobot' => 10, 'nilai' => 84],
    ['nomor' => '2.3', 'nama' => 'Mampu menguji dan memvalidasi sistem', 'kode' => 'CPL10 - KK', 'bobot' => 8, 'nilai' => 82],
    ['nomor' => '2.4', 'nama' => 'Mampu mendemonstrasikan dan mempresentasikan sistem', 'kode' => 'CPL01 - S', 'bobot' => 4, 'nilai' => 88],
    ['nomor' => '2.5', 'nama' => 'Mampu menjawab pertanyaan dan mempertahankan keputusan desain', 'kode' => 'CPL04 - P', 'bobot' => 5, 'nilai' => 80],
];

$infoFields = [
    ['Nama Mahasiswa', $detail['nama_mahasiswa'] ?? 'Muhammad Arya Kusuma'],
    ['NPM', $detail['npm'] ?? '1402022039'],
    ['Bidang', $detail['nama_bidang'] ?? 'Software Engineering & Human Computer Interaction'],
    ['Jenis Skripsi', $detail['jenis_skripsi'] ?? 'PROYEK AKHIR (PROYEK TIM)'],
    ['Judul', $detail['judul'] ?? 'Pengembangan Sistem Prestasi Gemilang Mahasiswa (SIGMA 2.0) melalui Implementasi Elemen Gamifikasi untuk Meningkatkan Pengalaman Pengguna dalam Mendukung Penerbitan SKPI', 'wide'],
    ['Pembimbing Ilmu 1', $detail['pembimbing1'] ?? 'Dr. Mubarik Ahmad, M.Kom.'],
    ['Pembimbing Ilmu 2', $detail['pembimbing2'] ?? '-'],
    ['Pembimbing Agama', $detail['pembimbing_agama'] ?? 'Irwandi M. Zen, Lc., M.A.'],
    ['Dosen Penguji', $detail['nama_penguji'] ?? 'Herika Hayurani, S.Kom., M.Kom.'],
    ['Klien', $detail['instansi_klien'] ?? 'Direktorat Kemahasiswaan YARSI'],
    ['Reviewer Seminar Proposal', $detail['nama_reviewer_sempro'] ?? 'Herika Hayurani, S.Kom., M.Kom.'],
    ['Reviewer Seminar Prasidang', $detail['nama_reviewer_sempra'] ?? 'Herika Hayurani, S.Kom., M.Kom.'],
    ['Rekomendasi Kluster Nilai', $detail['rekomendasi_nilai'] ?? 'TINGGI'],
    ['Komentar Seminar Proposal', $detail['komentar_sempro'] ?? '1. Tuliskan perbandingan fitur antara SIGMA 1.0 dan SIGMA 2.0 secara terstruktur pada bab latar belakang.\n2. Lakukan evaluasi efektivitas elemen gamifikasi terhadap peningkatan partisipasi mahasiswa menggunakan metode pengukuran UX yang sesuai.', 'wide'],
    ['Catatan Seminar Prasidang', $detail['komentar_sempra'] ?? '1. Pastikan validasi data prestasi mahasiswa sinkron dengan format penerbitan SKPI Direktorat Kemahasiswaan.\n2. Lengkapi dokumentasi hasil pengujian UAT bersama klien dan sertakan bukti serta hasil sistem.', 'wide'],
];
?>

<style>
/* Khusus halaman Penguji Ilmu Proyek Akhir TI */
.ti-proyek-page{font-size:12px;color:#263449}
.ti-proyek-page .page-heading{font-size:20px;font-weight:700;color:#172b4d;margin:0 0 4px}
.ti-proyek-page .page-subtitle{font-size:11px;color:#7b8798;margin:0;line-height:1.5}
.ti-proyek-page .top-chip{display:inline-flex;align-items:center;padding:5px 10px;border-radius:20px;font-size:10px;font-weight:600;margin:8px 5px 0 0}
.ti-proyek-page .chip-project{background:#e4f7eb;color:#23834e}
.ti-proyek-page .chip-semester{background:#e8f1ff;color:#3569b5}
.ti-proyek-page .ti-card{background:#fff;border:1px solid #e8edf3;border-radius:9px;box-shadow:0 2px 8px rgba(28,52,84,.035);margin-bottom:14px;overflow:hidden}
.ti-proyek-page .ti-card-header{min-height:43px;padding:12px 14px;border-bottom:1px solid #edf0f4;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.ti-proyek-page .ti-card-title{font-size:12px;font-weight:700;color:#263449;margin:0}
.ti-proyek-page .ti-card-body{padding:13px}
.ti-proyek-page .info-label{font-size:9px;color:#758196;margin-bottom:4px;display:block}
.ti-proyek-page .info-value{min-height:29px;border:1px solid #e7ebf1;background:#fbfcfe;border-radius:5px;padding:7px 9px;font-size:10px;color:#344054;line-height:1.45;overflow-wrap:anywhere}
.ti-proyek-page .info-value.multiline{min-height:49px;white-space:pre-line}
.ti-proyek-page .role-chip{font-size:9px;border-radius:20px;padding:4px 9px;background:#e8f2ff;color:#3973bb;font-weight:600}
.ti-proyek-page .project-chip{font-size:9px;border-radius:20px;padding:4px 9px;background:#e7f7ed;color:#27834f;font-weight:600}
.ti-proyek-page .rubric-title{font-size:11px;font-weight:700;color:#263449}
.ti-proyek-page .weight-chip{font-size:9px;background:#e8f1ff;color:#3569b5;border-radius:15px;padding:3px 7px;margin-left:5px}
.ti-proyek-page .rubric-meta{font-size:9px;color:#7c8798}
.ti-proyek-page .rubric-table{margin:0;min-width:620px}
.ti-proyek-page .rubric-table thead th{font-size:9px;color:#778398;font-weight:600;background:#fafbfd;border-top:0;border-bottom:1px solid #edf0f4;padding:9px 8px;white-space:nowrap}
.ti-proyek-page .rubric-table tbody td{font-size:9px;color:#344054;padding:8px;vertical-align:middle;border-color:#edf0f4}
.ti-proyek-page .rubric-no{color:#3569b5!important;font-weight:700;white-space:nowrap}
.ti-proyek-page .rubric-code{font-size:8px;color:#8a94a5;white-space:nowrap}
.ti-proyek-page .rubric-score{width:43px;height:25px;border:1px solid #e4e9f0;border-radius:5px;text-align:center;font-size:10px;font-weight:700;color:#27364b;padding:2px}
.ti-proyek-page .grade-pill{display:inline-block;border-radius:15px;padding:4px 8px;font-size:8px;white-space:nowrap;font-weight:600}
.ti-proyek-page .grade-high{background:#e1f7e9;color:#21834d}
.ti-proyek-page .grade-good{background:#e8f1ff;color:#326bb5}
.ti-proyek-page .grade-mid{background:#fff3d7;color:#a36b12}
.ti-proyek-page .grade-low{background:#fde9e8;color:#bd3f37}
.ti-proyek-page .summary-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.ti-proyek-page .summary-card{border:1px solid #e9edf3;border-radius:8px;background:#fff;height:100%;overflow:hidden}
.ti-proyek-page .summary-head{padding:10px 12px;border-bottom:1px solid #eef1f5;font-size:10px;font-weight:700;color:#344054}
.ti-proyek-page .summary-body{padding:10px 12px}
.ti-proyek-page .summary-table{width:100%;border-collapse:collapse}
.ti-proyek-page .summary-table th{font-size:8px;color:#8490a1;font-weight:600;text-align:left;padding:5px 3px;border-bottom:1px solid #eef1f5}
.ti-proyek-page .summary-table td{font-size:8px;color:#46546a;padding:7px 3px;border-bottom:1px solid #f0f2f5}
.ti-proyek-page .summary-table td.num,.ti-proyek-page .summary-table th.num{text-align:right;white-space:nowrap}
.ti-proyek-page .summary-total td{font-weight:700;color:#253b60;border-top:1px solid #dfe5ed;border-bottom:0;padding-top:9px}
.ti-proyek-page .total-blue{color:#2855c7!important;font-size:10px!important}
.ti-proyek-page .conversion-table{width:100%;border-collapse:collapse}
.ti-proyek-page .conversion-table th{font-size:8px;font-weight:600;color:#8993a3;background:#fafbfd;padding:6px 5px;text-align:left}
.ti-proyek-page .conversion-table td{font-size:8px;padding:6px 5px;border-bottom:1px solid #f0f2f5;color:#526075}
.ti-proyek-page .status-pass{color:#26905b!important;font-weight:600}
.ti-proyek-page .status-fail{color:#c4433b!important;font-weight:600}
.ti-proyek-page .predikat-list{display:flex;align-items:center;flex-wrap:wrap;gap:15px}
.ti-proyek-page .predikat-item{display:flex;align-items:center;gap:5px;font-size:8px;color:#697589}
.ti-proyek-page .predikat-item .grade-pill{font-size:8px}
.ti-proyek-page .action-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:15px 0 22px}
.ti-proyek-page .action-row small{font-size:9px;color:#7c8798}
.ti-proyek-page .btn-draft{background:#fff;border:1px solid #e2e7ef;color:#48566b;border-radius:5px;font-size:9px;padding:7px 12px}
.ti-proyek-page .btn-save{background:#244fce;border:1px solid #244fce;color:#fff;border-radius:5px;font-size:9px;padding:7px 12px}
.ti-proyek-page .btn-save:hover{background:#1d43b4;color:#fff}
.ti-proyek-page .action-buttons{display:flex;gap:8px}
@media(max-width:767.98px){.ti-proyek-page .summary-grid{grid-template-columns:1fr}.ti-proyek-page .ti-card-header{align-items:flex-start}.ti-proyek-page .action-row{align-items:flex-start}.ti-proyek-page .action-buttons{width:100%}.ti-proyek-page .action-buttons button{flex:1}}
</style>

<div class="ti-proyek-page">
    <div class="mb-3">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div>
                <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted" style="font-size:9px;text-decoration:none">
                    <i class="fas fa-arrow-left mr-1"></i>Kembali ke Jadwal Sidang
                </a>
                <h1 class="page-heading mt-2">Form Penilaian Proyek Akhir</h1>
                <p class="page-subtitle">Masukkan nilai skala 0–100 pada seluruh lembar penilaian Proyek Akhir (Pembimbing, Penguji Ilmu, Klien, dan Penguji Agama). Nilai rata-rata, kontribusi bobot, dan konversi nilai akhir dihitung otomatis.</p>
                <span class="top-chip chip-project"><i class="fas fa-book-open mr-1"></i> Rubrik Proyek Akhir</span>
                <span class="top-chip chip-semester"><i class="far fa-calendar-alt mr-1"></i> Semester Ganjil 2025/2026</span>
            </div>
        </div>
    </div>

    <!-- Informasi mahasiswa dan sidang -->
    <section class="ti-card">
        <div class="ti-card-header">
            <div>
                <div class="ti-card-title"><i class="fas fa-user-graduate text-primary mr-2"></i>Informasi Lengkap Mahasiswa &amp; Sidang Skripsi</div>
                <div class="rubric-meta ml-4 mt-1">Data peserta, tim pembimbing, penguji, dan catatan seminar sebelumnya.</div>
            </div>
            <div class="d-flex align-items-center" style="gap:6px">
                <span class="project-chip">PROYEK AKHIR</span>
                <span class="role-chip">Kluster: <?= $escv($detail['rekomendasi_nilai'] ?? 'TINGGI') ?></span>
            </div>
        </div>
        <div class="ti-card-body">
            <div class="row">
                <?php foreach ($infoFields as $field): $wide = (($field[2] ?? '') === 'wide'); ?>
                    <div class="<?= $wide ? 'col-12' : 'col-md-6' ?> mb-2">
                        <label class="info-label"><?= esc($field[0]) ?></label>
                        <div class="info-value <?= $wide ? 'multiline' : '' ?>"><?= $escv($field[1]) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Lembar penilaian Penguji Ilmu -->
    <section class="ti-card">
        <div class="ti-card-header">
            <div class="d-flex align-items-center flex-wrap">
                <span class="rubric-title"><i class="fas fa-clipboard-list text-primary mr-1"></i>1. Lembar Penguji Ilmu – Proyek Akhir</span>
                <span class="weight-chip">Bobot 35%</span>
            </div>
            <div class="rubric-meta">Rata-rata: <strong id="rataRataPenguji">83,89</strong> &nbsp; Kontribusi: <strong id="kontribusiPenguji">29,36</strong></div>
        </div>
        <div class="table-responsive">
            <table class="table rubric-table">
                <thead>
                    <tr>
                        <th style="width:42px">No.</th>
                        <th>Kriteria Penilaian</th>
                        <th>Kode CPL</th>
                        <th class="text-center">Predikat</th>
                        <th class="text-center">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kriteriaPengujiIlmu as $i => $k): ?>
                        <tr>
                            <td class="rubric-no"><?= esc($k['nomor']) ?></td>
                            <td><?= esc($k['nama']) ?></td>
                            <td><span class="rubric-code"><?= esc($k['kode']) ?> · <?= $k['bobot'] ?>%</span></td>
                            <td class="text-center"><span class="grade-pill grade-high" id="predikat-<?= $i ?>">Sangat Memuaskan</span></td>
                            <td class="text-center"><input class="rubric-score js-score" type="number" min="0" max="100" step="1" value="<?= $k['nilai'] ?>" data-bobot="<?= $k['bobot'] ?>" aria-label="Nilai kriteria <?= esc($k['nomor']) ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Rekap nilai dan konversi -->
    <div class="summary-grid mb-3">
        <section class="summary-card">
            <div class="summary-head"><i class="fas fa-calculator text-primary mr-1"></i> Rekap Total Nilai</div>
            <div class="summary-body">
                <table class="summary-table">
                    <thead><tr><th>Lembar Penilaian</th><th class="num">Bobot</th><th class="num">Rata-rata</th><th class="num">Hasil</th></tr></thead>
                    <tbody>
                        <tr><td>1. Lembar Pembimbing – Proyek Akhir</td><td class="num">35%</td><td class="num">85,00</td><td class="num">29,75</td></tr>
                        <tr><td>2. Lembar Penguji Ilmu – Proyek Akhir</td><td class="num">35%</td><td class="num" id="rekapRataPenguji">83,89</td><td class="num" id="rekapHasilPenguji">29,36</td></tr>
                        <tr><td>3. Lembar Klien – Proyek Akhir</td><td class="num">10%</td><td class="num">85,90</td><td class="num">8,59</td></tr>
                        <tr><td>4. Lembar Penguji Agama (Semua Jalur)</td><td class="num">20%</td><td class="num">85,10</td><td class="num">17,02</td></tr>
                        <tr class="summary-total"><td>Total Nilai Proyek Akhir</td><td class="num">100%</td><td></td><td class="num total-blue" id="totalNilaiAkhir">84,72</td></tr>
                    </tbody>
                </table>
                <div class="d-flex justify-content-between align-items-center mt-3" style="font-size:9px">
                    <span>Konversi Nilai Akhir</span>
                    <span>Skala 4: <strong id="konversiAngka">4,00</strong> &nbsp; <span class="grade-pill grade-high" id="konversiHuruf">A · Lulus</span></span>
                </div>
            </div>
        </section>

        <section class="summary-card">
            <div class="summary-head"><i class="far fa-clock text-secondary mr-1"></i> Konversi Nilai</div>
            <div class="summary-body">
                <table class="conversion-table">
                    <thead><tr><th>Rentang Skor (Skala 100)</th><th>Angka (Skala 4)</th><th>Huruf</th><th>Arti / Status</th></tr></thead>
                    <tbody>
                        <tr><td>80,00 – 100</td><td>4,00</td><td>A</td><td class="status-pass">Lulus</td></tr>
                        <tr><td>76,25 – 79,99</td><td>3,75</td><td>A-</td><td class="status-pass">Lulus</td></tr>
                        <tr><td>72,50 – 76,24</td><td>3,50</td><td>B+</td><td class="status-pass">Lulus</td></tr>
                        <tr><td>68,75 – 72,49</td><td>3,25</td><td>B</td><td class="status-pass">Lulus</td></tr>
                        <tr><td>65,00 – 68,74</td><td>3,00</td><td>B-</td><td class="status-pass">Lulus</td></tr>
                        <tr><td>61,25 – 64,99</td><td>2,75</td><td>C+</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>57,50 – 61,24</td><td>2,50</td><td>C</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>53,75 – 57,49</td><td>2,25</td><td>C-</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>50,00 – 53,74</td><td>2,00</td><td>D</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>46,25 – 49,99</td><td>1,75</td><td>D-</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>42,50 – 46,24</td><td>1,50</td><td>E</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>37,85 – 42,49</td><td>1,25</td><td>E-</td><td class="status-fail">Tidak Lulus</td></tr>
                        <tr><td>0 – 37,84</td><td>0,00</td><td>E</td><td class="status-fail">Tidak Lulus</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Keterangan predikat -->
    <section class="ti-card">
        <div class="ti-card-header"><div class="ti-card-title"><i class="fas fa-sliders-h text-primary mr-1"></i> Keterangan Rentang Predikat Nilai</div></div>
        <div class="ti-card-body">
            <div class="predikat-list">
                <div class="predikat-item"><span class="grade-pill grade-high">Sangat Memuaskan</span><span>85 – 100</span></div>
                <div class="predikat-item"><span class="grade-pill grade-good">Memuaskan</span><span>70 – 84,99</span></div>
                <div class="predikat-item"><span class="grade-pill grade-mid">Kurang Memuaskan</span><span>55 – 69,99</span></div>
                <div class="predikat-item"><span class="grade-pill grade-low">Tidak Memuaskan</span><span>&lt; 55</span></div>
            </div>
        </div>
    </section>

    <!-- Aksi -->
    <div class="action-row">
        <small>Batas kelulusan minimal nilai akhir: 65,00 (B).</small>
        <div class="action-buttons">
            <button type="button" class="btn-draft" id="btnSimpanDraft"><i class="far fa-save mr-1"></i> Simpan Draft</button>
            <button type="button" class="btn-save" id="btnSimpanNilai"><i class="fas fa-check-circle mr-1"></i> Simpan Nilai Proyek Akhir</button>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputs = Array.from(document.querySelectorAll('.js-score'));
    const fmt = value => Number(value).toFixed(2).replace('.', ',');

    function grade(score) {
        if (score >= 85) return {label: 'Sangat Memuaskan', cls: 'grade-high'};
        if (score >= 70) return {label: 'Memuaskan', cls: 'grade-good'};
        if (score >= 55) return {label: 'Kurang Memuaskan', cls: 'grade-mid'};
        return {label: 'Tidak Memuaskan', cls: 'grade-low'};
    }

    function convert(score) {
        if (score >= 80) return ['4,00', 'A', true];
        if (score >= 76.25) return ['3,75', 'A-', true];
        if (score >= 72.50) return ['3,50', 'B+', true];
        if (score >= 68.75) return ['3,25', 'B', true];
        if (score >= 65) return ['3,00', 'B-', true];
        if (score >= 61.25) return ['2,75', 'C+', false];
        if (score >= 57.50) return ['2,50', 'C', false];
        if (score >= 53.75) return ['2,25', 'C-', false];
        if (score >= 50) return ['2,00', 'D', false];
        if (score >= 46.25) return ['1,75', 'D-', false];
        if (score >= 42.50) return ['1,50', 'E', false];
        if (score >= 37.85) return ['1,25', 'E-', false];
        return ['0,00', 'E', false];
    }

    function calculate() {
        let weightedTotal = 0;
        let totalWeight = 0;
        let complete = true;

        inputs.forEach((input, index) => {
            const value = input.value.trim() === '' ? null : Number(input.value);
            const badge = document.getElementById('predikat-' + index);
            if (value === null || !Number.isFinite(value) || value < 0 || value > 100) {
                complete = false;
                badge.textContent = 'Belum dinilai';
                badge.className = 'grade-pill grade-low';
                return;
            }
            const result = grade(value);
            badge.textContent = result.label;
            badge.className = 'grade-pill ' + result.cls;
            const weight = Number(input.dataset.bobot);
            weightedTotal += value * weight;
            totalWeight += weight;
        });

        const average = complete && totalWeight ? weightedTotal / totalWeight : null;
        const contribution = average === null ? null : average * 0.35;
        document.getElementById('rataRataPenguji').textContent = average === null ? '—' : fmt(average);
        document.getElementById('kontribusiPenguji').textContent = contribution === null ? '—' : fmt(contribution);
        document.getElementById('rekapRataPenguji').textContent = average === null ? '—' : fmt(average);
        document.getElementById('rekapHasilPenguji').textContent = contribution === null ? '—' : fmt(contribution);

        // Total sementara mengikuti contoh tiga role lainnya pada desain.
        const totalOtherRoles = 29.75 + 8.59 + 17.02;
        const total = contribution === null ? null : totalOtherRoles + contribution;
        document.getElementById('totalNilaiAkhir').textContent = total === null ? '—' : fmt(total);
        const conversion = document.getElementById('konversiHuruf');
        if (total === null) {
            conversion.textContent = 'Belum lengkap';
            conversion.className = 'grade-pill grade-mid';
            document.getElementById('konversiAngka').textContent = '—';
        } else {
            const [number, letter, pass] = convert(total);
            document.getElementById('konversiAngka').textContent = number;
            conversion.textContent = letter + ' · ' + (pass ? 'Lulus' : 'Tidak Lulus');
            conversion.className = 'grade-pill ' + (pass ? 'grade-high' : 'grade-low');
        }
        return complete;
    }

    inputs.forEach(input => input.addEventListener('input', function () {
        if (this.value !== '') {
            this.value = Math.max(0, Math.min(100, Number(this.value)));
        }
        calculate();
    }));

    document.getElementById('btnSimpanDraft').addEventListener('click', function () {
        alert('Tampilan Simpan Draft sudah tersedia. Penyimpanan belum dihubungkan ke backend.');
    });
    document.getElementById('btnSimpanNilai').addEventListener('click', function () {
        if (!calculate()) {
            alert('Lengkapi seluruh nilai Penguji Ilmu terlebih dahulu.');
            return;
        }
        alert('Frontend penilaian Penguji Ilmu sudah siap. Penyimpanan database akan dibuat pada tahap backend.');
    });

    calculate();
});
</script>
<?= $this->endSection(); ?>
