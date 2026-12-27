<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
/**
 * Hasil Penilaian Sidang Skripsi - TI.
 * Data seluruhnya berasal dari controller; tidak menggunakan data dummy.
 */
$detail = is_array($detailTugasAkhir ?? null)
    ? $detailTugasAkhir
    : (is_array($detailSkripsi ?? null) ? $detailSkripsi : []);

$daftarPenilai = is_array($daftarPenilai ?? null) ? $daftarPenilai : [];
$hasilAkhir = is_array($hasilAkhir ?? null) ? $hasilAkhir : [];

$nilaiAkhir = $hasilAkhir['nilai'] ?? null;
$predikat = $hasilAkhir['predikat'] ?? null;
$status = $hasilAkhir['status'] ?? null;
$statusTampilan = ($tampilkanDetailPenilaian ?? false) ? ($status ?? 'Belum tersedia') : 'Belum tersedia';
$statusRingkasan = ($tampilkanDetailPenilaian ?? false) ? ($status ?? 'Status belum tersedia') : 'Status belum tersedia';

$formatNilai = static function ($nilai, int $desimal = 2) {
    return ($nilai === null || $nilai === '')
        ? '-'
        : number_format((float) $nilai, $desimal, '.', '');
};

/*
 * Satukan Pembimbing Ilmu 1 dan 2 menjadi satu kelompok tampilan,
 * seperti pada halaman Proyek Akhir. Bobot dan kontribusi dijumlahkan,
 * sedangkan nilai gabungan dihitung dari kontribusi / bobot gabungan.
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
        $key = 'penguji_agama';
        $label = $kategoriAsli === 'Pembimbing Agama' ? 'Pembimbing Agama' : 'Penguji Agama';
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
?>

<div class="hasil-penilaian-ti">
    <div class="hp-heading">
        <div>
            <h1>Hasil Penilaian Sidang Skripsi</h1>
            <p>Ringkasan nilai dari penilai (Pembimbing Ilmu, Penguji Ilmu, dan Penguji Agama) beserta nilai akhir Anda.</p>
        </div>
        <span class="hp-complete">
            <i class="fas fa-check-circle"></i>
            Penilai memiliki nilai (<?= esc($jumlahPenilaiAdaNilai); ?>/<?= esc(count($kelompokPenilai)); ?>)
        </span>
    </div>

    <section class="hp-project-card">
        <div class="hp-project-info">
            <span class="hp-eyebrow"><?= esc($detail['jenis'] ?? 'SKRIPSI'); ?></span>
            <h2><?= esc($detail['judul'] ?? '-'); ?></h2>
            <div class="hp-project-meta">
                Mahasiswa: <strong><?= esc($detail['mahasiswa'] ?? '-'); ?></strong>
                <span class="hp-meta-separator">•</span>
                Tanggal Sidang: <?= esc($detail['tanggal'] ?? '-'); ?>
            </div>
        </div>
        <div class="hp-final-score">
            <span>Nilai Akhir Gabungan</span>
            <div class="hp-score-line">
                <strong><?= esc($formatNilai($nilaiAkhir)); ?></strong>
                <small>/100</small>
                <b><?= esc($predikat ?? '-'); ?></b>
            </div>
            <em><?= esc($statusTampilan); ?></em>
        </div>
    </section>

    <section class="hp-review-grid">
        <?php if (empty($kelompokPenilai)) : ?>
            <article class="hp-review-card hp-empty-card">
                <p>Belum ada data penilaian.</p>
            </article>
        <?php else : ?>
            <?php foreach ($kelompokPenilai as $item) : ?>
                <article class="hp-review-card">
                    <div class="hp-review-top">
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
                    <div class="hp-review-score"><?= esc($formatNilai($item['nilai'])); ?></div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="hp-table-card">
        <div class="hp-table-heading">
            <h2>Rincian Nilai per Penilai</h2>
            <span>Akumulasi dari <?= esc(count($kelompokPenilai)); ?> kelompok penilai (<?= esc(number_format($totalBobot, 0)); ?>%)</span>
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
                    <?php if (empty($kelompokPenilai)) : ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted">Belum ada data penilaian.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($kelompokPenilai as $index => $item) : ?>
                            <tr>
                                <td><?= esc($index + 1); ?>. <?= esc($item['kategori']); ?></td>
                                <td class="text-center">
                                    <?= esc(rtrim(rtrim(number_format((float) $item['bobot'], 2, '.', ''), '0'), '.') . '%'); ?>
                                </td>
                                <td class="text-center"><?= esc($formatNilai($item['nilai'])); ?></td>
                                <td class="text-right hp-contribution">
                                    <?= $item['ada_kontribusi'] ? esc($formatNilai($item['kontribusi'])) : '-'; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center"><?= esc(number_format($totalBobot, 0)); ?>%</th>
                        <th class="text-center">-</th>
                        <th class="text-right hp-total-value">
                            <?= esc($formatNilai($nilaiAkhir)); ?> (<?= esc($predikat ?? '-'); ?>)
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="hp-result-note">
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
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 13px;
}
.hasil-penilaian-ti .hp-review-card {
    min-width: 0;
    min-height: 137px;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    padding: 12px 13px 10px;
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
.hasil-penilaian-ti .hp-empty-card {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #778291;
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
    padding: 18px 20px;
    text-align: center;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    color: #3f4a58;
    font-size: 16px;
    line-height: 1.6;
}
.hasil-penilaian-ti .hp-result-note b {
    color: #23945b;
    margin: 0 3px;
    font-size: 17px;
    font-weight: 800;
}
.hasil-penilaian-ti .hp-result-note strong {
    font-size: 18px;
    font-weight: 800;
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

/* Ukuran huruf seragam: heading 18px dan seluruh isi 15px. */
.hasil-penilaian-ti,
.hasil-penilaian-ti * {
    font-size: 15px !important;
}

.hasil-penilaian-ti h1,
.hasil-penilaian-ti h2,
.hasil-penilaian-ti h3,
.hasil-penilaian-ti .hp-score-table thead th {
    font-size: 18px !important;
}

</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Halaman hasil penilaian menampilkan data dari backend.
</script>
<?= $this->endSection(); ?>
