<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
/**
 * Tampilan Hasil Penilaian Proyek Akhir Mahasiswa TI.
 * Data di bawah merupakan data contoh sementara dan dapat diganti
 * dengan variabel dari controller/backend.
 */
$detail = $detailTugasAkhir ?? [
    'jenis' => 'PROYEK AKHIR - INFORMATIKA',
    'judul' => 'Pengembangan Sistem Prestasi Gemilang Mahasiswa (SIGMA 2.0) melalui Implementasi Elemen Gamifikasi untuk Meningkatkan Pengalaman Pengguna dalam Mendukung Penerbitan SKPI',
    'mahasiswa' => 'Rarindya Navika Putri',
    'tanggal' => '15 Desember 2025',
];

$penilai = $daftarPenilai ?? [
    [
        'kategori' => 'Pembimbing Ilmu',
        'nama' => 'Dr. Mubarik Ahmad, M.Kom.',
        'nilai' => 85.00,
        'bobot' => 35,
        'komentar' => 'Program pengembangan SIGMA 2.0 konsisten setiap pekan dan laporan teknis tersusun rapi.',
    ],
    [
        'kategori' => 'Penguji Ilmu',
        'nama' => 'Herika Hayurani, S.Kom., M.Kom.',
        'nilai' => 83.89,
        'bobot' => 35,
        'komentar' => 'Arsitektur sistem dan demo fitur gamifikasi stabil; pertahankan kedalaman evaluasi UX.',
    ],
    [
        'kategori' => 'Klien / Mitra',
        'nama' => 'Direktorat Kemahasiswaan',
        'nilai' => 85.90,
        'bobot' => 10,
        'komentar' => 'Fitur pemberitahuan data SKPI sesuai kebutuhan unit dan proses serah terima berjalan lancar.',
    ],
    [
        'kategori' => 'Penguji Agama',
        'nama' => 'Irwandi M. Zen, Lc., M.A.',
        'nilai' => 85.10,
        'bobot' => 20,
        'komentar' => 'Kajian etika memberi dasar moral dan rujukan dalam keislaman disampaikan dengan santun.',
    ],
];

$totalNilai = $hasilAkhir['nilai'] ?? 84.72;
$predikat = $hasilAkhir['predikat'] ?? 'A';
$status = $hasilAkhir['status'] ?? 'LULUS';
$totalBobot = array_sum(array_map(static fn ($item) => (float) ($item['bobot'] ?? 0), $penilai));
?>

<div class="hasil-penilaian-ti">
    <div class="hp-heading">
        <div>
            <h1>Hasil Penilaian Sidang Proyek Akhir</h1>
            <p>Ringkasan nilai dari keempat penilai (Pembimbing Ilmu, Penguji Ilmu, Klien, dan Penguji Agama) beserta nilai akhir Anda.</p>
        </div>
        <span class="hp-complete"><i class="fas fa-check-circle"></i> Semua Penilai Selesai (<?= count($penilai); ?>/4)</span>
    </div>

    <section class="hp-project-card">
        <div class="hp-project-info">
            <span class="hp-eyebrow"><?= esc($detail['jenis']); ?></span>
            <h2><?= esc($detail['judul']); ?></h2>
            <div class="hp-project-meta">
                Mahasiswa: <strong><?= esc($detail['mahasiswa']); ?></strong>
                <span class="hp-meta-separator">•</span>
                Tanggal Sidang: <?= esc($detail['tanggal']); ?>
            </div>
        </div>
        <div class="hp-final-score">
            <span>Nilai Akhir Gabungan</span>
            <div class="hp-score-line">
                <strong><?= number_format((float) $totalNilai, 2); ?></strong>
                <small>/100</small>
                <b><?= esc($predikat); ?></b>
            </div>
            <em><?= esc($status); ?></em>
        </div>
    </section>

    <section class="hp-review-grid">
        <?php foreach ($penilai as $item) : ?>
            <article class="hp-review-card">
                <div class="hp-review-top">
                    <span><?= esc($item['kategori'] ?? 'Penilai'); ?></span>
                    <b><i class="fas fa-check"></i></b>
                </div>
                <h3><?= esc($item['nama'] ?? '-'); ?></h3>
                <div class="hp-review-score"><?= number_format((float) ($item['nilai'] ?? 0), 2); ?></div>
                <p>“<?= esc($item['komentar'] ?? 'Penilaian telah diselesaikan.'); ?>”</p>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="hp-table-card">
        <div class="hp-table-heading">
            <h2>Rincian Nilai per Penilai</h2>
            <span>Akumulasi dari 4 penilai (100%)</span>
        </div>
        <div class="table-responsive">
            <table class="table hp-score-table mb-0">
                <thead>
                    <tr>
                        <th>Penilai</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Nilai</th>
                        <th class="text-right">Kontribusi Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1. Pembimbing Ilmu</td>
                        <td class="text-center">35%</td>
                        <td class="text-center">85.00</td>
                        <td class="text-right hp-contribution">29.75</td>
                    </tr>
                    <tr>
                        <td>2. Penguji Ilmu</td>
                        <td class="text-center">35%</td>
                        <td class="text-center">83.89</td>
                        <td class="text-right hp-contribution">29.36</td>
                    </tr>
                    <tr>
                        <td>3. Klien / Mitra</td>
                        <td class="text-center">10%</td>
                        <td class="text-center">85.90</td>
                        <td class="text-right hp-contribution">8.59</td>
                    </tr>
                    <tr>
                        <td>4. Penguji Agama</td>
                        <td class="text-center">20%</td>
                        <td class="text-center">85.10</td>
                        <td class="text-right hp-contribution">17.02</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center">100%</th>
                        <th class="text-center">-</th>
                        <th class="text-right hp-total-value">84.72 (A)</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="hp-result-note">
        <strong><?= esc($detail['mahasiswa']); ?></strong> dinyatakan
        <b><?= esc($status); ?></b> dengan nilai akhir
        <strong><?= number_format((float) $totalNilai, 2); ?> (<?= esc($predikat); ?>)</strong>
    </div>
</div>

<style>
.hasil-penilaian-ti {
    color: #263445;
    font-family: 'Nunito', sans-serif;
    padding: 0 2px 12px;
}
.hasil-penilaian-ti .hp-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin: 2px 0 17px;
}
.hasil-penilaian-ti .hp-heading h1 {
    color: #172334;
    font-size: 21px;
    font-weight: 800;
    margin: 0 0 3px;
}
.hasil-penilaian-ti .hp-heading p {
    color: #687586;
    font-size: 11px;
    margin: 0;
}
.hasil-penilaian-ti .hp-complete {
    flex: 0 0 auto;
    margin-top: 2px;
    padding: 7px 11px;
    border-radius: 20px;
    color: #218653;
    background: #e7f8ef;
    font-size: 9px;
    font-weight: 700;
}
.hasil-penilaian-ti .hp-project-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 10px;
    padding: 17px 18px;
    margin-bottom: 13px;
    box-shadow: 0 2px 7px rgba(30, 50, 75, .035);
}
.hasil-penilaian-ti .hp-project-info { min-width: 0; }
.hasil-penilaian-ti .hp-eyebrow {
    display: block;
    color: #2455b7;
    font-size: 8px;
    font-weight: 800;
    letter-spacing: .35px;
    margin-bottom: 4px;
}
.hasil-penilaian-ti .hp-project-info h2 {
    color: #202b3a;
    font-size: 12px;
    line-height: 1.5;
    font-weight: 800;
    margin: 0 0 5px;
}
.hasil-penilaian-ti .hp-project-meta {
    color: #6d7887;
    font-size: 9px;
}
.hasil-penilaian-ti .hp-project-meta strong { color: #303b49; }
.hasil-penilaian-ti .hp-meta-separator { margin: 0 5px; }
.hasil-penilaian-ti .hp-final-score {
    flex: 0 0 124px;
    border: 1px solid #ccebd9;
    border-radius: 9px;
    background: #effbf4;
    padding: 9px 11px 7px;
}
.hasil-penilaian-ti .hp-final-score > span {
    display: block;
    color: #657568;
    font-size: 8px;
    margin-bottom: 2px;
}
.hasil-penilaian-ti .hp-score-line {
    display: flex;
    align-items: baseline;
    gap: 3px;
    white-space: nowrap;
}
.hasil-penilaian-ti .hp-score-line strong {
    color: #172b3d;
    font-size: 20px;
    line-height: 1.2;
    font-weight: 800;
}
.hasil-penilaian-ti .hp-score-line small {
    color: #657568;
    font-size: 8px;
}
.hasil-penilaian-ti .hp-score-line b {
    margin-left: auto;
    background: #285bd5;
    color: #fff;
    border-radius: 5px;
    min-width: 20px;
    padding: 4px 5px;
    text-align: center;
    font-size: 10px;
}
.hasil-penilaian-ti .hp-final-score em {
    display: block;
    color: #218653;
    font-size: 8px;
    font-style: normal;
    text-align: right;
    margin-top: 1px;
}
.hasil-penilaian-ti .hp-review-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 13px;
}
.hasil-penilaian-ti .hp-review-card {
    min-width: 0;
    min-height: 137px;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    padding: 12px 12px 10px;
    box-shadow: 0 2px 7px rgba(30, 50, 75, .035);
}
.hasil-penilaian-ti .hp-review-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 5px;
    margin-bottom: 7px;
}
.hasil-penilaian-ti .hp-review-top span {
    color: #2856ad;
    background: #eaf1ff;
    border-radius: 12px;
    padding: 4px 7px;
    font-size: 8px;
    font-weight: 700;
    white-space: nowrap;
}
.hasil-penilaian-ti .hp-review-top b {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 14px;
    height: 14px;
    border-radius: 4px;
    color: #23945b;
    background: #e6f8ed;
    font-size: 7px;
}
.hasil-penilaian-ti .hp-review-card h3 {
    color: #263445;
    font-size: 9px;
    line-height: 1.45;
    font-weight: 800;
    min-height: 26px;
    margin: 0 0 3px;
}
.hasil-penilaian-ti .hp-review-score {
    color: #285bd5;
    font-size: 18px;
    line-height: 1.25;
    font-weight: 800;
    margin-bottom: 3px;
}
.hasil-penilaian-ti .hp-review-card p {
    color: #778291;
    font-size: 8px;
    line-height: 1.45;
    margin: 0;
}
.hasil-penilaian-ti .hp-table-card {
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    overflow: hidden;
    box-shadow: 0 2px 7px rgba(30, 50, 75, .035);
}
.hasil-penilaian-ti .hp-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 14px;
    border-bottom: 1px solid #edf0f4;
}
.hasil-penilaian-ti .hp-table-heading h2 {
    color: #303b49;
    font-size: 10px;
    font-weight: 800;
    margin: 0;
}
.hasil-penilaian-ti .hp-table-heading span {
    color: #778291;
    font-size: 8px;
}
.hasil-penilaian-ti .hp-score-table {
    color: #4d5968;
    font-size: 8px;
}
.hasil-penilaian-ti .hp-score-table thead th {
    color: #657181;
    font-weight: 700;
    border-top: 0;
    border-bottom: 1px solid #edf0f4;
    padding: 9px 12px;
}
.hasil-penilaian-ti .hp-score-table tbody td {
    padding: 9px 12px;
    border-top: 1px solid #edf0f4;
    vertical-align: middle;
}
.hasil-penilaian-ti .hp-score-table tfoot th {
    color: #273445;
    background: #f8fafc;
    border-top: 1px solid #e7ecf1;
    padding: 10px 12px;
    font-weight: 800;
}
.hasil-penilaian-ti .hp-score-table .hp-contribution,
.hasil-penilaian-ti .hp-score-table .hp-total-value {
    color: #285bd5;
    font-weight: 800;
}
.hasil-penilaian-ti .hp-result-note {
    margin-top: 12px;
    padding: 12px 14px;
    text-align: center;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    color: #3f4a58;
    font-size: 9px;
}
.hasil-penilaian-ti .hp-result-note b {
    color: #23945b;
    margin: 0 2px;
}
.hasil-penilaian-ti .hp-result-note strong:last-child { color: #285bd5; }

@media (max-width: 767.98px) {
    .hasil-penilaian-ti .hp-heading { flex-direction: column; }
    .hasil-penilaian-ti .hp-project-card { align-items: flex-start; flex-direction: column; }
    .hasil-penilaian-ti .hp-final-score { width: 100%; flex-basis: auto; }
    .hasil-penilaian-ti .hp-review-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
    .hasil-penilaian-ti .hp-review-grid { grid-template-columns: 1fr; }
    .hasil-penilaian-ti .hp-table-heading { align-items: flex-start; flex-direction: column; }
    .hasil-penilaian-ti .hp-score-table { min-width: 480px; }
}
</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Halaman hasil penilaian saat ini hanya menampilkan data.
    // Integrasi data dari backend dilakukan pada tahap berikutnya.
</script>
<?= $this->endSection(); ?>
