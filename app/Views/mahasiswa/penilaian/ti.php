//*ini view penilaian ti mahasiswa

<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
/**
 * Hasil Penilaian Sidang Tugas Akhir TI.
 * Seluruh data berasal dari controller/database; tidak ada data contoh.
 */
$detail = is_array($detailTugasAkhir ?? null) ? $detailTugasAkhir : (is_array($detailProyek ?? null) ? $detailProyek : (is_array($detailPublikasi ?? null) ? $detailPublikasi : (is_array($detailSkripsi ?? null) ? $detailSkripsi : [])));
$daftarPenilaiAsli = is_array($daftarPenilai ?? null) ? $daftarPenilai : [];
$daftarAspek = is_array($daftarAspek ?? null) ? $daftarAspek : [];
$hasilAkhir = is_array($hasilAkhir ?? null) ? $hasilAkhir : [];
$tampilkanDetailPenilaian = (bool) ($tampilkanDetailPenilaian ?? false);

$jenisTugasAkhir = trim((string) ($detail['jenis'] ?? $detail['nama_jenis_tugas_akhir'] ?? 'Tugas Akhir'));

$jenisLower = strtolower($jenisTugasAkhir);
if (strpos($jenisLower, 'proyek') !== false) {
    $judulHalaman = 'Hasil Penilaian Sidang Proyek Akhir';
} elseif (strpos($jenisLower, 'publikasi') !== false || strpos($jenisLower, 'ilmiah') !== false) {
    $judulHalaman = 'Hasil Penilaian Sidang Publikasi Ilmiah';
} elseif (strpos($jenisLower, 'skripsi') !== false) {
    $judulHalaman = 'Hasil Penilaian Sidang Skripsi';
} else {
    $judulHalaman = 'Hasil Penilaian Sidang ' . $jenisTugasAkhir;
}

$formatNilai = static function ($nilai) {
    return ($nilai === null || $nilai === '') ? '-' : number_format((float) $nilai, 2);
};

/*
 * Satukan Pembimbing Ilmu 1 dan Pembimbing Ilmu 2 menjadi satu kelompok
 * seperti rancangan UI. Bobot dan kontribusi dijumlahkan, nilai dihitung
 * dari kontribusi/bobot agar tetap sesuai hitungan backend.
 */
$kelompokPenilai = [];
foreach ($daftarPenilaiAsli as $item) {
    $kategoriAsli = trim((string) ($item['kategori'] ?? $item['peran_penilai'] ?? 'Penilai'));
    $kategoriLower = strtolower($kategoriAsli);

    if (strpos($kategoriLower, 'pembimbing ilmu') !== false) {
        $kategori = 'Pembimbing Ilmu';
    } elseif (strpos($kategoriLower, 'penguji ilmu') !== false || $kategoriLower === 'penguji') {
        $kategori = 'Penguji Ilmu';
    } elseif (strpos($kategoriLower, 'klien') !== false || strpos($kategoriLower, 'mitra') !== false) {
        $kategori = 'Klien / Mitra';
    } elseif (strpos($kategoriLower, 'agama') !== false) {
        $kategori = 'Penguji Agama';
    } else {
        $kategori = $kategoriAsli;
    }

    if (!isset($kelompokPenilai[$kategori])) {
        $kelompokPenilai[$kategori] = [
            'kategori' => $kategori,
            'nama' => [],
            'nilai' => [],
            'bobot' => 0.0,
            'kontribusi' => 0.0,
            'adaKontribusi' => false,
        ];
    }

    if (!empty($item['nama'])) {
        $kelompokPenilai[$kategori]['nama'][] = trim((string) $item['nama']);
    }
    if (isset($item['nilai']) && $item['nilai'] !== '') {
        $kelompokPenilai[$kategori]['nilai'][] = (float) $item['nilai'];
    }

    $bobotItem = (float) ($item['bobot'] ?? 0);
    $kelompokPenilai[$kategori]['bobot'] += $bobotItem;

    if (isset($item['kontribusi']) && $item['kontribusi'] !== null && $item['kontribusi'] !== '') {
        $kelompokPenilai[$kategori]['kontribusi'] += (float) $item['kontribusi'];
        $kelompokPenilai[$kategori]['adaKontribusi'] = true;
    } elseif (isset($item['nilai']) && $item['nilai'] !== '' && $bobotItem > 0) {
        $kelompokPenilai[$kategori]['kontribusi'] += (float) $item['nilai'] * $bobotItem / 100;
        $kelompokPenilai[$kategori]['adaKontribusi'] = true;
    }
}

$urutanKategori = ['Pembimbing Ilmu', 'Penguji Ilmu', 'Klien / Mitra', 'Penguji Agama'];
$penilai = [];
foreach ($urutanKategori as $kategori) {
    if (!isset($kelompokPenilai[$kategori])) {
        continue;
    }
    $item = $kelompokPenilai[$kategori];
    $item['nama'] = implode(' / ', array_values(array_unique($item['nama']))) ?: '-';
    $item['nilai'] = $item['bobot'] > 0
        ? round(($item['kontribusi'] / $item['bobot']) * 100, 2)
        : (empty($item['nilai']) ? null : round(array_sum($item['nilai']) / count($item['nilai']), 2));
    $penilai[] = $item;
}
// Tambahkan kategori lain bila ada peran khusus yang dikirim backend.
foreach ($kelompokPenilai as $kategori => $item) {
    if (in_array($kategori, $urutanKategori, true)) {
        continue;
    }
    $item['nama'] = implode(' / ', array_values(array_unique($item['nama']))) ?: '-';
    $item['nilai'] = $item['bobot'] > 0
        ? round(($item['kontribusi'] / $item['bobot']) * 100, 2)
        : (empty($item['nilai']) ? null : round(array_sum($item['nilai']) / count($item['nilai']), 2));
    $penilai[] = $item;
}

$totalNilai = $hasilAkhir['nilai'] ?? null;
$predikat = $hasilAkhir['predikat'] ?? null;
$status = $hasilAkhir['status'] ?? null;
$statusTampilan = $tampilkanDetailPenilaian ? $status : 'Belum tersedia';
$totalBobot = array_sum(array_map(static fn ($item) => (float) ($item['bobot'] ?? 0), $penilai));
$jumlahPenilaiTerisi = count(array_filter(
    $penilai,
    static fn ($item) => ($item['nilai'] ?? null) !== null
));
?>

<div class="hasil-penilaian-ti-generic">
    <div style="margin: 0 0 10px;">
        <a href="<?= base_url('mahasiswa/skripsi'); ?>" class="btn btn-light btn-sm" style="border:1px solid #dce3ec;border-radius:7px;color:#334155;">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
    </div>
    <div class="hp-heading">
        <div>
            <h1><?= esc($judulHalaman); ?></h1>
            <p>Ringkasan nilai dari <?= count($penilai); ?> kelompok penilai beserta nilai akhir Anda.</p>
        </div>
        <span class="hp-complete"><i class="fas fa-user-check"></i> Penilai memiliki nilai (<?= $jumlahPenilaiTerisi; ?>/<?= count($penilai); ?>)</span>
    </div>

    <section class="hp-project-card">
        <div class="hp-project-info">
            <span class="hp-eyebrow"><?= esc($detail['jenis'] ?? $jenisTugasAkhir); ?></span>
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
                <strong><?= esc($formatNilai($totalNilai)); ?></strong>
                <small>/100</small>
                <b><?= esc($predikat ?? '-'); ?></b>
            </div>
            <em><?= esc($statusTampilan ?? 'Belum tersedia'); ?></em>
        </div>
    </section>

    <?php if ($tampilkanDetailPenilaian) : ?>
    <section class="hp-review-grid">
        <?php if (empty($penilai)) : ?>
            <div class="hp-review-card"><p>Belum ada data penilai.</p></div>
        <?php else : ?>
            <?php foreach ($penilai as $item) : ?>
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

    <?php if (!empty($daftarAspek)) : ?>
    <section class="hp-table-card" style="margin-bottom:13px;">
        <div class="hp-table-heading">
            <h2>Rincian Nilai per Kriteria Penilaian</h2>
            <span>Aspek dan kriteria mengikuti rubrik yang digunakan saat sidang</span>
        </div>
        <div class="table-responsive">
            <table class="table hp-score-table mb-0">
                <thead>
                    <tr>
                        <th>Kriteria Penilaian</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Pembimbing</th>
                        <th class="text-center">Penguji</th>
                        <th class="text-center">Agama</th>
                        <th class="text-right">Rata-Rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftarAspek as $aspek) : ?>
                    <tr>
                        <td><?= esc($aspek['nama'] ?? '-'); ?></td>
                        <td class="text-center"><?= esc(($aspek['bobot'] ?? '') !== '' ? $aspek['bobot'] . '%' : '-'); ?></td>
                        <td class="text-center"><?= esc($formatNilai($aspek['pembimbing'] ?? null)); ?></td>
                        <td class="text-center"><?= esc($formatNilai($aspek['penguji'] ?? null)); ?></td>
                        <td class="text-center"><?= esc($formatNilai($aspek['agama'] ?? null)); ?></td>
                        <td class="text-right hp-total-value"><?= esc($formatNilai($aspek['rata'] ?? null)); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <section class="hp-table-card">
        <div class="hp-table-heading">
            <h2>Rincian Nilai per Penilai</h2>
            <span>Akumulasi dari <?= count($penilai); ?> kelompok penilai (<?= number_format($totalBobot, 0); ?>%)</span>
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
                    <?php if (empty($penilai)) : ?>
                        <tr><td colspan="4" class="text-center text-muted">Belum ada data penilaian.</td></tr>
                    <?php else : ?>
                        <?php foreach ($penilai as $index => $item) : ?>
                            <tr>
                                <td><?= ($index + 1); ?>. <?= esc($item['kategori']); ?></td>
                                <td class="text-center"><?= number_format((float) ($item['bobot'] ?? 0), 0); ?>%</td>
                                <td class="text-center"><?= esc($formatNilai($item['nilai'])); ?></td>
                                <td class="text-right hp-contribution">
                                    <?= ($item['nilai'] ?? null) === null || !($item['adaKontribusi'] ?? false) ? '-' : number_format((float) ($item['kontribusi'] ?? 0), 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center"><?= number_format($totalBobot, 0); ?>%</th>
                        <th class="text-center">-</th>
                        <th class="text-right hp-total-value">
                            <?= esc($formatNilai($totalNilai)); ?>
                            <?= $predikat ? '(' . esc($predikat) . ')' : ''; ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    <?php else : ?>
        <div class="hp-table-card" style="padding:18px;text-align:center;margin-bottom:12px;">
            <strong>Rincian penilaian belum dapat ditampilkan.</strong>
            <p style="margin:6px 0 0;color:#687586;font-size:12px;">Rincian nilai akan ditampilkan setelah seluruh penilai memilih Show.</p>
        </div>
    <?php endif; ?>

    <div class="hp-result-note">
        <?php if ($tampilkanDetailPenilaian) : ?>
            <strong><?= esc($detail['mahasiswa'] ?? '-'); ?></strong> dinyatakan
            <b><?= esc($status ?? 'Belum ditetapkan'); ?></b> dengan nilai akhir
            <strong><?= esc($formatNilai($totalNilai)); ?><?= $predikat ? ' (' . esc($predikat) . ')' : ''; ?></strong>
        <?php else : ?>
            <strong><?= esc($detail['mahasiswa'] ?? '-'); ?></strong> dinyatakan
            <b>Status belum tersedia</b> dengan nilai akhir
            <strong><?= esc($formatNilai($totalNilai)); ?><?= $predikat ? ' (' . esc($predikat) . ')' : ''; ?></strong>
        <?php endif; ?>
    </div>
</div>

<style>
.hasil-penilaian-ti-generic {
    color: #263445;
    font-family: 'Nunito', sans-serif;
    padding: 0 2px 12px;
}
.hasil-penilaian-ti-generic .hp-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    margin: 2px 0 17px;
}
.hasil-penilaian-ti-generic .hp-heading h1 {
    color: #172334;
    font-size: 21px;
    font-weight: 800;
    margin: 0 0 3px;
}
.hasil-penilaian-ti-generic .hp-heading p {
    color: #687586;
    font-size: 11px;
    margin: 0;
}
.hasil-penilaian-ti-generic .hp-complete {
    flex: 0 0 auto;
    margin-top: 2px;
    padding: 7px 11px;
    border-radius: 20px;
    color: #218653;
    background: #e7f8ef;
    font-size: 9px;
    font-weight: 700;
}
.hasil-penilaian-ti-generic .hp-project-card {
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
.hasil-penilaian-ti-generic .hp-project-info { min-width: 0; }
.hasil-penilaian-ti-generic .hp-eyebrow {
    display: block;
    color: #2455b7;
    font-size: 8px;
    font-weight: 800;
    letter-spacing: .35px;
    margin-bottom: 4px;
}
.hasil-penilaian-ti-generic .hp-project-info h2 {
    color: #202b3a;
    font-size: 12px;
    line-height: 1.5;
    font-weight: 800;
    margin: 0 0 5px;
}
.hasil-penilaian-ti-generic .hp-project-meta {
    color: #6d7887;
    font-size: 9px;
}
.hasil-penilaian-ti-generic .hp-project-meta strong { color: #303b49; }
.hasil-penilaian-ti-generic .hp-meta-separator { margin: 0 5px; }
.hasil-penilaian-ti-generic .hp-final-score {
    flex: 0 0 124px;
    border: 1px solid #ccebd9;
    border-radius: 9px;
    background: #effbf4;
    padding: 9px 11px 7px;
}
.hasil-penilaian-ti-generic .hp-final-score > span {
    display: block;
    color: #657568;
    font-size: 8px;
    margin-bottom: 2px;
}
.hasil-penilaian-ti-generic .hp-score-line {
    display: flex;
    align-items: baseline;
    gap: 3px;
    white-space: nowrap;
}
.hasil-penilaian-ti-generic .hp-score-line strong {
    color: #172b3d;
    font-size: 20px;
    line-height: 1.2;
    font-weight: 800;
}
.hasil-penilaian-ti-generic .hp-score-line small {
    color: #657568;
    font-size: 8px;
}
.hasil-penilaian-ti-generic .hp-score-line b {
    margin-left: auto;
    background: #285bd5;
    color: #fff;
    border-radius: 5px;
    min-width: 20px;
    padding: 4px 5px;
    text-align: center;
    font-size: 10px;
}
.hasil-penilaian-ti-generic .hp-final-score em {
    display: block;
    color: #218653;
    font-size: 8px;
    font-style: normal;
    text-align: right;
    margin-top: 1px;
}
.hasil-penilaian-ti-generic .hp-review-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 13px;
}
.hasil-penilaian-ti-generic .hp-review-card {
    min-width: 0;
    min-height: 137px;
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    padding: 12px 12px 10px;
    box-shadow: 0 2px 7px rgba(30, 50, 75, .035);
}
.hasil-penilaian-ti-generic .hp-review-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 5px;
    margin-bottom: 7px;
}
.hasil-penilaian-ti-generic .hp-review-top span {
    color: #2856ad;
    background: #eaf1ff;
    border-radius: 12px;
    padding: 4px 7px;
    font-size: 8px;
    font-weight: 700;
    white-space: nowrap;
}
.hasil-penilaian-ti-generic .hp-review-top b {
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
.hasil-penilaian-ti-generic .hp-review-card h3 {
    color: #263445;
    font-size: 9px;
    line-height: 1.45;
    font-weight: 800;
    min-height: 26px;
    margin: 0 0 3px;
}
.hasil-penilaian-ti-generic .hp-review-score {
    color: #285bd5;
    font-size: 18px;
    line-height: 1.25;
    font-weight: 800;
    margin-bottom: 3px;
}
.hasil-penilaian-ti-generic .hp-review-card p {
    color: #778291;
    font-size: 8px;
    line-height: 1.45;
    margin: 0;
}
.hasil-penilaian-ti-generic .hp-table-card {
    background: #fff;
    border: 1px solid #e5eaf0;
    border-radius: 9px;
    overflow: hidden;
    box-shadow: 0 2px 7px rgba(30, 50, 75, .035);
}
.hasil-penilaian-ti-generic .hp-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 14px;
    border-bottom: 1px solid #edf0f4;
}
.hasil-penilaian-ti-generic .hp-table-heading h2 {
    color: #303b49;
    font-size: 10px;
    font-weight: 800;
    margin: 0;
}
.hasil-penilaian-ti-generic .hp-table-heading span {
    color: #778291;
    font-size: 8px;
}
.hasil-penilaian-ti-generic .hp-score-table {
    color: #4d5968;
    font-size: 8px;
}
.hasil-penilaian-ti-generic .hp-score-table thead th {
    color: #657181;
    font-weight: 700;
    border-top: 0;
    border-bottom: 1px solid #edf0f4;
    padding: 9px 12px;
}
.hasil-penilaian-ti-generic .hp-score-table tbody td {
    padding: 9px 12px;
    border-top: 1px solid #edf0f4;
    vertical-align: middle;
}
.hasil-penilaian-ti-generic .hp-score-table tfoot th {
    color: #273445;
    background: #f8fafc;
    border-top: 1px solid #e7ecf1;
    padding: 10px 12px;
    font-weight: 800;
}
.hasil-penilaian-ti-generic .hp-score-table .hp-contribution,
.hasil-penilaian-ti-generic .hp-score-table .hp-total-value {
    color: #285bd5;
    font-weight: 800;
}
.hasil-penilaian-ti-generic .hp-result-note {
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
.hasil-penilaian-ti-generic .hp-result-note b {
    color: #23945b;
    margin: 0 3px;
    font-size: 17px;
    font-weight: 800;
}
.hasil-penilaian-ti-generic .hp-result-note strong {
    font-size: 18px;
    font-weight: 800;
}
.hasil-penilaian-ti-generic .hp-result-note strong:last-child { color: #285bd5; }

@media (max-width: 767.98px) {
    .hasil-penilaian-ti-generic .hp-heading { flex-direction: column; }
    .hasil-penilaian-ti-generic .hp-project-card { align-items: flex-start; flex-direction: column; }
    .hasil-penilaian-ti-generic .hp-final-score { width: 100%; flex-basis: auto; }
    .hasil-penilaian-ti-generic .hp-review-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 480px) {
    .hasil-penilaian-ti-generic .hp-review-grid { grid-template-columns: 1fr; }
    .hasil-penilaian-ti-generic .hp-table-heading { align-items: flex-start; flex-direction: column; }
    .hasil-penilaian-ti-generic .hp-score-table { min-width: 480px; }
}
</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Halaman hanya menampilkan hasil penilaian yang dikirim controller.
</script>
<?= $this->endSection(); ?>
