<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
/**
 * Hasil Penilaian Sidang Publikasi Ilmiah - TI.
 * Seluruh data penilaian berasal dari controller.
 */
$detail = is_array($detailTugasAkhir ?? null)
    ? $detailTugasAkhir
    : (is_array($detailPublikasi ?? null) ? $detailPublikasi : []);

$daftarPenilai = is_array($daftarPenilai ?? null) ? $daftarPenilai : [];
$daftarAspek = is_array($daftarAspek ?? null) ? $daftarAspek : [];
$hasilAkhir = is_array($hasilAkhir ?? null) ? $hasilAkhir : [];

$nilaiAkhir = $hasilAkhir['nilai'] ?? null;
$predikat = $hasilAkhir['predikat'] ?? null;
$status = $hasilAkhir['status'] ?? null;
$statusTampilan = ($tampilkanDetailPenilaian ?? false) ? ($status ?? 'Belum tersedia') : 'Belum tersedia';
$statusRingkasan = ($tampilkanDetailPenilaian ?? false) ? ($status ?? 'Status belum tersedia') : 'Status belum tersedia';

$jenisTugasAkhir = trim((string) ($detail['jenis'] ?? 'Publikasi Ilmiah'));
$jenisTugasAkhir = preg_replace('/^sidang\s+/i', '', $jenisTugasAkhir);
$judulHasil = 'Hasil Penilaian Sidang ' . $jenisTugasAkhir;
$urlKembali = $urlKembali ?? previous_url();

$formatNilai = static function ($nilai, int $desimal = 2) {
    return ($nilai === null || $nilai === '')
        ? '-'
        : number_format((float) $nilai, $desimal, '.', '');
};

/*
 * Gabungkan Pembimbing Ilmu 1 dan 2 dalam satu kartu ringkasan.
 * Bobot dan kontribusi dijumlahkan; nilai gabungan dihitung dari
 * kontribusi dibagi bobot gabungan agar sesuai perhitungan backend.
 */
$kelompokPenilai = [];
foreach ($daftarPenilai as $item) {
    $kategoriAsli = trim((string) ($item['kategori'] ?? 'Penilai'));
    $kategoriKey = strtolower($kategoriAsli);

    if (in_array($kategoriKey, ['pembimbing ilmu 1', 'pembimbing ilmu 2', 'pembimbing ilmu'], true)) {
        $key = 'pembimbing_ilmu';
        $label = 'Pembimbing Ilmu';
    } elseif (in_array($kategoriKey, ['penguji ilmu', 'penguji'], true)) {
        $key = 'penguji_ilmu';
        $label = 'Penguji Ilmu';
    } elseif (in_array($kategoriKey, ['penguji agama', 'pembimbing agama'], true)) {
        $key = 'agama';
        $label = $kategoriKey === 'pembimbing agama' ? 'Pembimbing Agama' : 'Penguji Agama';
    } else {
        $key = 'lainnya_' . md5($kategoriAsli . '|' . (string) ($item['nama'] ?? ''));
        $label = $kategoriAsli;
    }

    if (!isset($kelompokPenilai[$key])) {
        $kelompokPenilai[$key] = [
            'kategori' => $label,
            'nama' => [],
            'nilai' => null,
            'bobot' => 0.0,
            'kontribusi' => 0.0,
            'ada_kontribusi' => false,
            'jumlah_nilai' => 0,
            'total_nilai' => 0.0,
        ];
    }

    $nama = trim((string) ($item['nama'] ?? ''));
    if ($nama !== '' && !in_array($nama, $kelompokPenilai[$key]['nama'], true)) {
        $kelompokPenilai[$key]['nama'][] = $nama;
    }

    if (isset($item['nilai']) && $item['nilai'] !== '') {
        $kelompokPenilai[$key]['total_nilai'] += (float) $item['nilai'];
        $kelompokPenilai[$key]['jumlah_nilai']++;
    }

    $kelompokPenilai[$key]['bobot'] += (float) ($item['bobot'] ?? 0);

    if (isset($item['kontribusi']) && $item['kontribusi'] !== '') {
        $kelompokPenilai[$key]['kontribusi'] += (float) $item['kontribusi'];
        $kelompokPenilai[$key]['ada_kontribusi'] = true;
    }

}

foreach ($kelompokPenilai as &$kelompok) {
    if ($kelompok['ada_kontribusi'] && $kelompok['bobot'] > 0) {
        $kelompok['nilai'] = round(($kelompok['kontribusi'] / $kelompok['bobot']) * 100, 2);
    } elseif ($kelompok['jumlah_nilai'] > 0) {
        $kelompok['nilai'] = round($kelompok['total_nilai'] / $kelompok['jumlah_nilai'], 2);
    }

    $kelompok['nama'] = empty($kelompok['nama']) ? '-' : implode(' / ', $kelompok['nama']);
    unset($kelompok['jumlah_nilai'], $kelompok['total_nilai']);
}
unset($kelompok);

$kelompokPenilai = array_values($kelompokPenilai);
$totalBobot = array_sum(array_map(
    static fn($item) => (float) ($item['bobot'] ?? 0),
    $kelompokPenilai
));
$jumlahPenilaiAdaNilai = count(array_filter(
    $kelompokPenilai,
    static fn($item) => $item['nilai'] !== null
));

/* Ambil nilai kelompok secara tepat untuk baris total tabel aspek. */
$nilaiFooter = [
    'pembimbing' => null,
    'penguji' => null,
    'agama' => null,
];
foreach ($kelompokPenilai as $item) {
    $kategori = strtolower((string) $item['kategori']);
    if ($kategori === 'pembimbing ilmu') {
        $nilaiFooter['pembimbing'] = $item['nilai'];
    } elseif ($kategori === 'penguji ilmu') {
        $nilaiFooter['penguji'] = $item['nilai'];
    } elseif (in_array($kategori, ['penguji agama', 'pembimbing agama'], true)) {
        $nilaiFooter['agama'] = $item['nilai'];
    }
}
?>

<div class="hasil-penilaian-publikasi-ti">
    <div class="hsp-heading">
        <div>
            <a href="<?= esc($urlKembali, 'attr'); ?>" class="hsp-back-button">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Jadwal Sidang</span>
            </a>
            <h1><?= esc($judulHasil); ?></h1>
            <p>Ringkasan nilai penilai dan rincian setiap aspek penilaian beserta nilai akhir Anda.</p>
        </div>
        <span class="hsp-complete">
            <i class="fas fa-check-circle"></i>
            Penilai memiliki nilai (<?= esc($jumlahPenilaiAdaNilai); ?>/<?= esc(count($kelompokPenilai)); ?>)
        </span>
    </div>

    <section class="hsp-project-card">
        <div class="hsp-project-info">
            <span class="hsp-eyebrow"><?= esc($detail['jenis'] ?? 'Publikasi Ilmiah'); ?></span>
            <h2><?= esc($detail['judul'] ?? '-'); ?></h2>
            <div class="hsp-project-meta">
                Mahasiswa: <strong><?= esc($detail['mahasiswa'] ?? '-'); ?></strong>
                <span class="hsp-meta-separator">•</span>
                Tanggal Sidang: <?= esc($detail['tanggal'] ?? '-'); ?>
            </div>
        </div>
        <div class="hsp-final-score">
            <span>Nilai Akhir Gabungan</span>
            <div class="hsp-score-line">
                <strong><?= esc($formatNilai($nilaiAkhir)); ?></strong>
                <small>/100</small>
                <b><?= esc($predikat ?? '-'); ?></b>
            </div>
            <em><?= esc($statusTampilan); ?></em>
        </div>
    </section>

    <section class="hsp-review-grid">
        <?php if (empty($kelompokPenilai)) : ?>
            <article class="hsp-review-card hsp-empty-card">
                <p>Belum ada data penilaian.</p>
            </article>
        <?php else : ?>
            <?php foreach ($kelompokPenilai as $item) : ?>
                <article class="hsp-review-card">
                    <div class="hsp-review-top">
                        <span><?= esc($item['kategori']); ?></span>
                        <b>
                            <?php if ($item['nilai'] !== null) : ?>
                                <i class="fas fa-check"></i>
                            <?php else : ?>
                                <i class="fas fa-minus"></i>
                            <?php endif; ?>
                        </b>
                    </div>
                    <h3><?= esc($item['nama']); ?></h3>
                    <div class="hsp-review-score"><?= esc($formatNilai($item['nilai'])); ?></div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="hsp-table-card">
        <div class="hsp-table-heading">
            <h2>Rincian Nilai per Aspek Penilaian</h2>
            <span>Rata-rata dari penilai yang memberikan nilai</span>
        </div>
        <div class="table-responsive">
            <table class="table hsp-score-table mb-0">
                <thead>
                    <tr>
                        <th>Aspek Penilaian</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Pembimbing Ilmu</th>
                        <th class="text-center">Penguji Ilmu</th>
                        <th class="text-center">Pembimbing/Penguji Agama</th>
                        <th class="text-right">Rata-Rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarAspek)) : ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Belum ada rincian penilaian.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($daftarAspek as $aspek) : ?>
                            <tr>
                                <td><?= esc($aspek['nama'] ?? '-'); ?></td>
                                <td class="text-center"><?= esc($aspek['bobot'] ?? '-'); ?></td>
                                <td class="text-center"><?= esc($formatNilai($aspek['pembimbing'] ?? null)); ?></td>
                                <td class="text-center"><?= esc($formatNilai($aspek['penguji'] ?? null)); ?></td>
                                <td class="text-center"><?= esc($formatNilai($aspek['agama'] ?? null)); ?></td>
                                <td class="text-right hsp-average"><?= esc($formatNilai($aspek['rata'] ?? null)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center"><?= esc(number_format($totalBobot, 0)); ?>%</th>
                        <th class="text-center"><?= esc($formatNilai($nilaiFooter['pembimbing'])); ?></th>
                        <th class="text-center"><?= esc($formatNilai($nilaiFooter['penguji'])); ?></th>
                        <th class="text-center"><?= esc($formatNilai($nilaiFooter['agama'])); ?></th>
                        <th class="text-right hsp-total-value">
                            <?= esc($formatNilai($nilaiAkhir)); ?> (<?= esc($predikat ?? '-'); ?>)
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="hsp-result-note">
        <?php if ($nilaiAkhir !== null && $nilaiAkhir !== '') : ?>
            <strong><?= esc($detail['mahasiswa'] ?? '-'); ?></strong>
            dinyatakan <b><?= esc($statusRingkasan); ?></b>
            dengan nilai akhir
            <strong><?= esc($formatNilai($nilaiAkhir)); ?> (<?= esc($predikat ?? '-'); ?>)</strong>
        <?php else : ?>
            Hasil akhir belum tersedia.
        <?php endif; ?>
    </div>
</div>

<style>


.hsp-back-button{
    display:inline-flex;align-items:center;gap:7px;
    margin:0 0 10px;padding:7px 11px;
    color:#495057;background:#fff;border:1px solid #dfe5ec;
    border-radius:7px;font-size:10px;font-weight:700;
    text-decoration:none;transition:all .2s ease;
}
.hsp-back-button:hover{
    color:#fff;background:#1C476C;border-color:#1C476C;
    text-decoration:none;
}
.hsp-back-button i{font-size:10px}
.hasil-penilaian-publikasi-ti{color:#263445;font-family:'Nunito',sans-serif;padding:0 2px 12px}
.hasil-penilaian-publikasi-ti .hsp-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:2px 0 17px}
.hasil-penilaian-publikasi-ti .hsp-heading h1{color:#172334;font-size:21px;font-weight:800;margin:0 0 3px}
.hasil-penilaian-publikasi-ti .hsp-heading p{color:#687586;font-size:11px;margin:0}
.hasil-penilaian-publikasi-ti .hsp-complete{flex:0 0 auto;margin-top:2px;padding:7px 11px;border-radius:20px;color:#218653;background:#e7f8ef;font-size:9px;font-weight:700}
.hasil-penilaian-publikasi-ti .hsp-project-card{display:flex;align-items:center;justify-content:space-between;gap:20px;background:#fff;border:1px solid #e5eaf0;border-radius:10px;padding:17px 18px;margin-bottom:13px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-publikasi-ti .hsp-project-info{min-width:0}
.hasil-penilaian-publikasi-ti .hsp-eyebrow{display:block;color:#2455b7;font-size:8px;font-weight:800;letter-spacing:.35px;margin-bottom:4px}
.hasil-penilaian-publikasi-ti .hsp-project-info h2{color:#202b3a;font-size:12px;line-height:1.5;font-weight:800;margin:0 0 5px}
.hasil-penilaian-publikasi-ti .hsp-project-meta{color:#6d7887;font-size:9px}
.hasil-penilaian-publikasi-ti .hsp-project-meta strong{color:#303b49}
.hasil-penilaian-publikasi-ti .hsp-meta-separator{margin:0 5px}
.hasil-penilaian-publikasi-ti .hsp-final-score{flex:0 0 140px;border:1px solid #ccebd9;border-radius:9px;background:#effbf4;padding:9px 11px 7px}
.hasil-penilaian-publikasi-ti .hsp-final-score>span{display:block;color:#657568;font-size:8px;margin-bottom:2px}
.hasil-penilaian-publikasi-ti .hsp-score-line{display:flex;align-items:baseline;gap:3px;white-space:nowrap}
.hasil-penilaian-publikasi-ti .hsp-score-line strong{color:#172b3d;font-size:20px;line-height:1.2;font-weight:800}
.hasil-penilaian-publikasi-ti .hsp-score-line small{color:#657568;font-size:8px}
.hasil-penilaian-publikasi-ti .hsp-score-line b{margin-left:auto;background:#285bd5;color:#fff;border-radius:5px;min-width:20px;padding:4px 5px;text-align:center;font-size:10px}
.hasil-penilaian-publikasi-ti .hsp-final-score em{display:block;color:#218653;font-size:8px;font-style:normal;text-align:right;margin-top:1px}
.hasil-penilaian-publikasi-ti .hsp-review-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:13px}
.hasil-penilaian-publikasi-ti .hsp-review-card{min-width:0;min-height:137px;background:#fff;border:1px solid #e5eaf0;border-radius:9px;padding:12px 13px 10px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-publikasi-ti .hsp-review-top{display:flex;align-items:center;justify-content:space-between;gap:5px;margin-bottom:7px}
.hasil-penilaian-publikasi-ti .hsp-review-top span{color:#2856ad;background:#eaf1ff;border-radius:12px;padding:4px 7px;font-size:8px;font-weight:700;white-space:nowrap}
.hasil-penilaian-publikasi-ti .hsp-review-top b{display:inline-flex;align-items:center;justify-content:center;width:14px;height:14px;border-radius:4px;color:#23945b;background:#e6f8ed;font-size:7px}
.hasil-penilaian-publikasi-ti .hsp-review-card h3{color:#263445;font-size:9px;line-height:1.45;font-weight:800;min-height:26px;margin:0 0 3px}
.hasil-penilaian-publikasi-ti .hsp-review-score{color:#285bd5;font-size:18px;line-height:1.25;font-weight:800;margin-bottom:3px}
.hasil-penilaian-publikasi-ti .hsp-table-card{background:#fff;border:1px solid #e5eaf0;border-radius:9px;overflow:hidden;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-publikasi-ti .hsp-table-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid #edf0f4}
.hasil-penilaian-publikasi-ti .hsp-table-heading h2{color:#303b49;font-size:10px;font-weight:800;margin:0}
.hasil-penilaian-publikasi-ti .hsp-table-heading span{color:#778291;font-size:8px}
.hasil-penilaian-publikasi-ti .hsp-score-table{color:#4d5968;font-size:8px}
.hasil-penilaian-publikasi-ti .hsp-score-table thead th{color:#657181;font-weight:700;border-top:0;border-bottom:1px solid #edf0f4;padding:9px 12px;white-space:nowrap}
.hasil-penilaian-publikasi-ti .hsp-score-table tbody td{padding:9px 12px;border-top:1px solid #edf0f4;vertical-align:middle}
.hasil-penilaian-publikasi-ti .hsp-score-table tfoot th{color:#273445;background:#f8fafc;border-top:1px solid #e7ecf1;padding:10px 12px;font-weight:800;white-space:nowrap}
.hasil-penilaian-publikasi-ti .hsp-score-table .hsp-average,.hasil-penilaian-publikasi-ti .hsp-score-table .hsp-total-value{color:#285bd5;font-weight:800}
.hasil-penilaian-publikasi-ti .hsp-result-note {
    margin-top: 12px;
    padding: 18px 20px;
    text-align: center;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    color: #3f4a58;
    font-size: 16px;
    line-height: 1.6;
}
.hasil-penilaian-publikasi-ti .hsp-result-note b {
    color: #23945b;
    margin: 0 3px;
    font-size: 17px;
    font-weight: 800;
}
.hasil-penilaian-publikasi-ti .hsp-result-note strong {
    font-size: 18px;
    font-weight: 800;
}
.hasil-penilaian-publikasi-ti .hsp-result-note strong:last-child { color: #285bd5; }
@media(max-width:767.98px){.hasil-penilaian-publikasi-ti .hsp-heading{flex-direction:column}.hasil-penilaian-publikasi-ti .hsp-project-card{align-items:flex-start;flex-direction:column}.hasil-penilaian-publikasi-ti .hsp-final-score{width:100%;flex-basis:auto}.hasil-penilaian-publikasi-ti .hsp-review-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.hasil-penilaian-publikasi-ti .hsp-review-grid{grid-template-columns:1fr}.hasil-penilaian-publikasi-ti .hsp-table-heading{align-items:flex-start;flex-direction:column}.hasil-penilaian-publikasi-ti .hsp-score-table{min-width:650px}}

.hasil-penilaian-publikasi-ti .hsp-empty-card {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #778291;
}

/* Ukuran huruf seragam: seluruh isi 15px dan heading 18px. */
.hasil-penilaian-publikasi-ti,
.hasil-penilaian-publikasi-ti * {
    font-size: 15px !important;
}

.hasil-penilaian-publikasi-ti h1,
.hasil-penilaian-publikasi-ti h2,
.hasil-penilaian-publikasi-ti h3,
.hasil-penilaian-publikasi-ti .hsp-score-table thead th {
    font-size: 18px !important;
}
</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Halaman hasil penilaian menampilkan data dari backend.
</script>
<?= $this->endSection(); ?>
