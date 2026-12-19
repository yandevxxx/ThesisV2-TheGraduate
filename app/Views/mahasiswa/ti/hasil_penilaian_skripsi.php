<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
/**
 * Frontend Hasil Penilaian Sidang Skripsi Mahasiswa TI.
 * Seluruh data di bawah masih data contoh (dummy), belum terhubung ke backend.
 */
$detailSkripsi = $detailSkripsi ?? [
    'jenis' => 'SKRIPSI - INFORMATIKA',
    'judul' => 'Deteksi Dini Hoaks Kesehatan Berbahasa Indonesia Menggunakan Fine-Tuning IndoBERT dengan Pendekatan Focal Loss pada Data Tidak Seimbang',
    'mahasiswa' => 'Rarindya Navika Putri',
    'tanggal' => '16 Desember 2025',
];

$daftarPenilai = $daftarPenilai ?? [
    [
        'kategori' => 'Pembimbing Ilmu',
        'nama' => 'Dr. Ummi Azizah Rachmawati, M.Kom.',
        'nilai' => 85.75,
        'bobot' => 40,
        'kontribusi' => 34.30,
        'komentar' => 'Eksperimen mandiri berjalan disiplin dengan integritas data dan sitasi yang terjaga baik.',
    ],
    [
        'kategori' => 'Penguji Ilmu',
        'nama' => 'Andreas Febrian, Ph.D.',
        'nilai' => 84.90,
        'bobot' => 40,
        'kontribusi' => 33.96,
        'komentar' => 'Justifikasi metode Focal Loss pada data tidak seimbang terukur baik dan presentasi lugas.',
    ],
    [
        'kategori' => 'Penguji Agama',
        'nama' => 'Dr. Zuhri Humaidi, M.Ag.',
        'nilai' => 85.10,
        'bobot' => 20,
        'kontribusi' => 17.02,
        'komentar' => 'Relevansi pencegahan misinformasi kesehatan dikaitkan secara tepat dengan prinsip tabayyun.',
    ],
];

$hasilAkhir = $hasilAkhir ?? [
    'nilai' => 85.28,
    'predikat' => 'A',
    'status' => 'LULUS',
];
$totalBobot = array_sum(array_map(static fn ($item) => (float) ($item['bobot'] ?? 0), $daftarPenilai));
?>

<div class="hasil-penilaian-skripsi-ti">
    <div class="hps-heading">
        <div>
            <h1>Hasil Penilaian Sidang Skripsi</h1>
            <p>Ringkasan nilai dari ketiga penilai (Pembimbing Ilmu, Penguji Ilmu, dan Penguji Agama) beserta nilai akhir Anda.</p>
        </div>
        <span class="hps-complete"><i class="fas fa-check-circle"></i> Semua Penilai Selesai (<?= count($daftarPenilai); ?>/3)</span>
    </div>

    <section class="hps-project-card">
        <div class="hps-project-info">
            <span class="hps-eyebrow"><?= esc($detailSkripsi['jenis']); ?></span>
            <h2><?= esc($detailSkripsi['judul']); ?></h2>
            <div class="hps-project-meta">
                Mahasiswa: <strong><?= esc($detailSkripsi['mahasiswa']); ?></strong>
                <span class="hps-meta-separator">•</span>
                Tanggal Sidang: <?= esc($detailSkripsi['tanggal']); ?>
            </div>
        </div>
        <div class="hps-final-score">
            <span>Nilai Akhir Gabungan</span>
            <div class="hps-score-line">
                <strong><?= number_format((float) $hasilAkhir['nilai'], 2); ?></strong>
                <small>/100</small>
                <b><?= esc($hasilAkhir['predikat']); ?></b>
            </div>
            <em><?= esc($hasilAkhir['status']); ?></em>
        </div>
    </section>

    <section class="hps-review-grid">
        <?php foreach ($daftarPenilai as $item) : ?>
            <article class="hps-review-card">
                <div class="hps-review-top">
                    <span><?= esc($item['kategori']); ?></span>
                    <b><i class="fas fa-check"></i></b>
                </div>
                <h3><?= esc($item['nama']); ?></h3>
                <div class="hps-review-score"><?= number_format((float) $item['nilai'], 2); ?></div>
                <p>“<?= esc($item['komentar']); ?>”</p>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="hps-table-card">
        <div class="hps-table-heading">
            <h2>Rincian Nilai per Penilai</h2>
            <span>Akumulasi dari <?= count($daftarPenilai); ?> penilai (<?= number_format($totalBobot, 0); ?>%)</span>
        </div>
        <div class="table-responsive">
            <table class="table hps-score-table mb-0">
                <thead>
                    <tr>
                        <th>Penilai</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Nilai</th>
                        <th class="text-right">Kontribusi Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarPenilai as $index => $item) : ?>
                        <tr>
                            <td><?= $index + 1; ?>. <?= esc($item['kategori']); ?></td>
                            <td class="text-center"><?= number_format((float) $item['bobot'], 0); ?>%</td>
                            <td class="text-center"><?= number_format((float) $item['nilai'], 2); ?></td>
                            <td class="text-right hps-contribution"><?= number_format((float) $item['kontribusi'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center"><?= number_format($totalBobot, 0); ?>%</th>
                        <th class="text-center">-</th>
                        <th class="text-right hps-total-value">
                            <?= number_format((float) $hasilAkhir['nilai'], 2); ?> (<?= esc($hasilAkhir['predikat']); ?>)
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="hps-result-note">
        <strong><?= esc($detailSkripsi['mahasiswa']); ?></strong> dinyatakan
        <b><?= esc($hasilAkhir['status']); ?></b> dengan nilai akhir
        <strong><?= number_format((float) $hasilAkhir['nilai'], 2); ?> (<?= esc($hasilAkhir['predikat']); ?>)</strong>
    </div>
</div>

<style>
.hasil-penilaian-skripsi-ti{color:#263445;font-family:'Nunito',sans-serif;padding:0 2px 12px}
.hasil-penilaian-skripsi-ti .hps-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:2px 0 17px}
.hasil-penilaian-skripsi-ti .hps-heading h1{color:#172334;font-size:21px;font-weight:800;margin:0 0 3px}
.hasil-penilaian-skripsi-ti .hps-heading p{color:#687586;font-size:11px;margin:0}
.hasil-penilaian-skripsi-ti .hps-complete{flex:0 0 auto;margin-top:2px;padding:7px 11px;border-radius:20px;color:#218653;background:#e7f8ef;font-size:9px;font-weight:700}
.hasil-penilaian-skripsi-ti .hps-project-card{display:flex;align-items:center;justify-content:space-between;gap:20px;background:#fff;border:1px solid #e5eaf0;border-radius:10px;padding:17px 18px;margin-bottom:13px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-skripsi-ti .hps-project-info{min-width:0}
.hasil-penilaian-skripsi-ti .hps-eyebrow{display:block;color:#2455b7;font-size:8px;font-weight:800;letter-spacing:.35px;margin-bottom:4px}
.hasil-penilaian-skripsi-ti .hps-project-info h2{color:#202b3a;font-size:12px;line-height:1.5;font-weight:800;margin:0 0 5px}
.hasil-penilaian-skripsi-ti .hps-project-meta{color:#6d7887;font-size:9px}
.hasil-penilaian-skripsi-ti .hps-project-meta strong{color:#303b49}
.hasil-penilaian-skripsi-ti .hps-meta-separator{margin:0 5px}
.hasil-penilaian-skripsi-ti .hps-final-score{flex:0 0 124px;border:1px solid #ccebd9;border-radius:9px;background:#effbf4;padding:9px 11px 7px}
.hasil-penilaian-skripsi-ti .hps-final-score>span{display:block;color:#657568;font-size:8px;margin-bottom:2px}
.hasil-penilaian-skripsi-ti .hps-score-line{display:flex;align-items:baseline;gap:3px;white-space:nowrap}
.hasil-penilaian-skripsi-ti .hps-score-line strong{color:#172b3d;font-size:20px;line-height:1.2;font-weight:800}
.hasil-penilaian-skripsi-ti .hps-score-line small{color:#657568;font-size:8px}
.hasil-penilaian-skripsi-ti .hps-score-line b{margin-left:auto;background:#285bd5;color:#fff;border-radius:5px;min-width:20px;padding:4px 5px;text-align:center;font-size:10px}
.hasil-penilaian-skripsi-ti .hps-final-score em{display:block;color:#218653;font-size:8px;font-style:normal;text-align:right;margin-top:1px}
.hasil-penilaian-skripsi-ti .hps-review-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:13px}
.hasil-penilaian-skripsi-ti .hps-review-card{min-width:0;min-height:137px;background:#fff;border:1px solid #e5eaf0;border-radius:9px;padding:12px 13px 10px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-skripsi-ti .hps-review-top{display:flex;align-items:center;justify-content:space-between;gap:5px;margin-bottom:7px}
.hasil-penilaian-skripsi-ti .hps-review-top span{color:#2856ad;background:#eaf1ff;border-radius:12px;padding:4px 7px;font-size:8px;font-weight:700;white-space:nowrap}
.hasil-penilaian-skripsi-ti .hps-review-top b{display:inline-flex;align-items:center;justify-content:center;width:14px;height:14px;border-radius:4px;color:#23945b;background:#e6f8ed;font-size:7px}
.hasil-penilaian-skripsi-ti .hps-review-card h3{color:#263445;font-size:9px;line-height:1.45;font-weight:800;min-height:26px;margin:0 0 3px}
.hasil-penilaian-skripsi-ti .hps-review-score{color:#285bd5;font-size:18px;line-height:1.25;font-weight:800;margin-bottom:3px}
.hasil-penilaian-skripsi-ti .hps-review-card p{color:#778291;font-size:8px;line-height:1.45;margin:0}
.hasil-penilaian-skripsi-ti .hps-table-card{background:#fff;border:1px solid #e5eaf0;border-radius:9px;overflow:hidden;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-skripsi-ti .hps-table-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid #edf0f4}
.hasil-penilaian-skripsi-ti .hps-table-heading h2{color:#303b49;font-size:10px;font-weight:800;margin:0}
.hasil-penilaian-skripsi-ti .hps-table-heading span{color:#778291;font-size:8px}
.hasil-penilaian-skripsi-ti .hps-score-table{color:#4d5968;font-size:8px}
.hasil-penilaian-skripsi-ti .hps-score-table thead th{color:#657181;font-weight:700;border-top:0;border-bottom:1px solid #edf0f4;padding:9px 12px}
.hasil-penilaian-skripsi-ti .hps-score-table tbody td{padding:9px 12px;border-top:1px solid #edf0f4;vertical-align:middle}
.hasil-penilaian-skripsi-ti .hps-score-table tfoot th{color:#273445;background:#f8fafc;border-top:1px solid #e7ecf1;padding:10px 12px;font-weight:800}
.hasil-penilaian-skripsi-ti .hps-score-table .hps-contribution,.hasil-penilaian-skripsi-ti .hps-score-table .hps-total-value{color:#285bd5;font-weight:800}
.hasil-penilaian-skripsi-ti .hps-result-note{margin-top:12px;padding:12px 14px;text-align:center;background:#fff;border:1px solid #e5eaf0;border-radius:9px;color:#3f4a58;font-size:9px}
.hasil-penilaian-skripsi-ti .hps-result-note b{color:#23945b;margin:0 2px}
.hasil-penilaian-skripsi-ti .hps-result-note strong:last-child{color:#285bd5}
@media(max-width:767.98px){.hasil-penilaian-skripsi-ti .hps-heading{flex-direction:column}.hasil-penilaian-skripsi-ti .hps-project-card{align-items:flex-start;flex-direction:column}.hasil-penilaian-skripsi-ti .hps-final-score{width:100%;flex-basis:auto}.hasil-penilaian-skripsi-ti .hps-review-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.hasil-penilaian-skripsi-ti .hps-review-grid{grid-template-columns:1fr}.hasil-penilaian-skripsi-ti .hps-table-heading{align-items:flex-start;flex-direction:column}.hasil-penilaian-skripsi-ti .hps-score-table{min-width:480px}}
</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Halaman ini masih frontend dengan data dummy.
    // Integrasi data backend dilakukan pada tahap berikutnya.
</script>
<?= $this->endSection(); ?>
