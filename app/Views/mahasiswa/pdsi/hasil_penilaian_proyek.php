<?= $this->extend('layout/template'); ?>

<?= $this->section('content'); ?>

<?php
$detailProyek = is_array($detailProyek ?? null) ? $detailProyek : [];
$daftarPenilai = is_array($daftarPenilai ?? null) ? $daftarPenilai : [];
$daftarAspek = is_array($daftarAspek ?? null) ? $daftarAspek : [];
$hasilAkhir = is_array($hasilAkhir ?? null) ? $hasilAkhir : [];
$nilaiAkhir = $hasilAkhir['nilai'] ?? null;
$predikat = $hasilAkhir['predikat'] ?? null;
$status = $hasilAkhir['status'] ?? null;
$jumlahPenilai = count(array_filter($daftarPenilai, static fn($item) => isset($item['nilai']) && $item['nilai'] !== '' && $item['nilai'] !== null));
$formatNilai = static fn($nilai, int $desimal = 2) => ($nilai === null || $nilai === '') ? '-' : number_format((float) $nilai, $desimal);
$cariNilaiPenilai = static function (array $daftar, array $kataKunci) { foreach ($daftar as $item) { $kategori = strtolower(trim((string) ($item['kategori'] ?? ''))); foreach ($kataKunci as $kata) { if (strpos($kategori, strtolower($kata)) !== false) return $item['nilai'] ?? null; } } return null; };
?>

<div class="hasil-penilaian-proyek-pdsi">
    <div class="hpd-heading">
        <div>
            <h1>Hasil Penilaian Proyek Akhir</h1>
            <p>Ringkasan nilai dari ketiga penilai (Pembimbing Ilmu, Penguji, dan Pembimbing Agama) beserta nilai akhir Anda.</p>
        </div>
        <span class="hpd-complete"><i class="fas fa-check-circle"></i> <?= esc($jumlahPenilai); ?>/<?= esc($totalPenilai); ?> Penilai Mengisi Nilai</span>
    </div>

    <section class="hpd-project-card">
        <div class="hpd-project-info">
            <span class="hpd-eyebrow"><?= esc($detailProyek['jenis'] ?? '-' ?? '-'); ?></span>
            <h2><?= esc($detailProyek['judul'] ?? '-' ?? '-'); ?></h2>
            <div class="hpd-project-meta">
                Mahasiswa: <strong><?= esc($detailProyek['mahasiswa'] ?? '-' ?? '-'); ?></strong>
                <span class="hpd-meta-separator">•</span>
                Tanggal Sidang: <?= esc($detailProyek['tanggal'] ?? '-' ?? '-'); ?>
            </div>
        </div>
        <div class="hpd-final-score">
            <span>Nilai Akhir Gabungan</span>
            <div class="hpd-score-line">
                <strong><?= esc($formatNilai($nilaiAkhir)); ?></strong>
                <small>/100</small>
                <b><?= esc($predikat ?? '-'); ?></b>
            </div>
            <em><?= esc($status ?? 'Belum tersedia'); ?></em>
        </div>
    </section>

    <section class="hpd-review-grid">
        <?php if (empty($daftarPenilai)) : ?><article class="hpd-review-card"><p>Data penilai belum tersedia.</p></article><?php endif; ?>
        <?php foreach ($daftarPenilai as $item) : ?>
            <article class="hpd-review-card">
                <div class="hpd-review-top">
                    <span><?= esc($item['kategori'] ?? 'Penilai'); ?></span>
                    <b><?php if (isset($item['nilai']) && $item['nilai'] !== null && $item['nilai'] !== '') : ?><i class="fas fa-check"></i><?php else : ?><i class="fas fa-minus"></i><?php endif; ?></b>
                </div>
                <h3><?= esc($item['nama'] ?? '-'); ?></h3>
                <div class="hpd-review-score"><?= esc($formatNilai($item["nilai"] ?? null)); ?></div>
                <?php if (!empty($item['komentar'])) : ?>
                    <p>“<?= esc($item['komentar']); ?>”</p>
                <?php else : ?>
                    <p class="hpd-no-comment">Belum ada komentar penilai.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="hpd-table-card">
        <div class="hpd-table-heading">
            <h2>Rincian Nilai per Aspek Penilaian</h2>
            <span>Rata-rata dari 3 penilai</span>
        </div>
        <div class="table-responsive">
            <table class="table hpd-score-table mb-0">
                <thead>
                    <tr>
                        <th>Aspek Penilaian</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-center">Pembimbing Ilmu</th>
                        <th class="text-center">Penguji Ilmu</th>
                        <th class="text-center">Pembimbing Agama</th>
                        <th class="text-right">Rata-Rata</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarAspek)) : ?>
                        <tr><td colspan="6" class="text-center text-muted">Belum ada rincian penilaian.</td></tr>
                    <?php else : ?>
                    <?php foreach ($daftarAspek as $aspek) : ?>
                        <tr>
                            <td><?= esc($aspek['nama'] ?? '-') ; ?></td>
                            <td class="text-center"><?= esc(($aspek['bobot'] ?? '') !== '' ? $aspek['bobot'] : '-'); ?></td>
                            <td class="text-center"><?= esc($formatNilai($aspek['pembimbing'] ?? null)); ?></td>
                            <td class="text-center"><?= esc($formatNilai($aspek['penguji'] ?? null)); ?></td>
                            <td class="text-center"><?= esc($formatNilai($aspek['agama'] ?? null)); ?></td>
                            <td class="text-right hpd-average"><?= esc($formatNilai($aspek['rata'] ?? null)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total Nilai Akhir</th>
                        <th class="text-center">100%</th>
                        <th class="text-center"><?= esc($formatNilai($cariNilaiPenilai($daftarPenilai, 'Pembimbing Ilmu'))); ?></th>
                        <th class="text-center"><?= esc($formatNilai($cariNilaiPenilai($daftarPenilai, 'Penguji'))); ?></th>
                        <th class="text-center"><?= esc($formatNilai($cariNilaiPenilai($daftarPenilai, 'Pembimbing Agama'))); ?></th>
                        <th class="text-right hpd-total-value">
                            <?= esc($formatNilai($nilaiAkhir)); ?> (<?= esc($predikat ?? '-'); ?>)
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <div class="hpd-result-note">
        <?php if ($nilaiAkhir !== null && $nilaiAkhir !== '') : ?>
            <strong><?= esc($detailProyek['mahasiswa'] ?? '-' ?? '-'); ?></strong> dinyatakan
            <b><?= esc($status ?? 'Status belum tersedia'); ?></b> dengan nilai akhir
            <strong><?= esc($formatNilai($nilaiAkhir)); ?> (<?= esc($predikat ?? '-'); ?>)</strong>
        <?php else : ?>
            Hasil akhir belum tersedia.
        <?php endif; ?>
    </div>
</div>

<style>
.hasil-penilaian-proyek-pdsi{color:#263445;font-family:'Nunito',sans-serif;padding:0 2px 12px}
.hasil-penilaian-proyek-pdsi .hpd-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:2px 0 17px}
.hasil-penilaian-proyek-pdsi .hpd-heading h1{color:#172334;font-size:21px;font-weight:800;margin:0 0 3px}
.hasil-penilaian-proyek-pdsi .hpd-heading p{color:#687586;font-size:11px;margin:0}
.hasil-penilaian-proyek-pdsi .hpd-complete{flex:0 0 auto;margin-top:2px;padding:7px 11px;border-radius:20px;color:#218653;background:#e7f8ef;font-size:9px;font-weight:700}
.hasil-penilaian-proyek-pdsi .hpd-project-card{display:flex;align-items:center;justify-content:space-between;gap:20px;background:#fff;border:1px solid #e5eaf0;border-radius:10px;padding:17px 18px;margin-bottom:13px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-proyek-pdsi .hpd-project-info{min-width:0}
.hasil-penilaian-proyek-pdsi .hpd-eyebrow{display:block;color:#2455b7;font-size:8px;font-weight:800;letter-spacing:.35px;margin-bottom:4px}
.hasil-penilaian-proyek-pdsi .hpd-project-info h2{color:#202b3a;font-size:12px;line-height:1.5;font-weight:800;margin:0 0 5px}
.hasil-penilaian-proyek-pdsi .hpd-project-meta{color:#6d7887;font-size:9px}
.hasil-penilaian-proyek-pdsi .hpd-project-meta strong{color:#303b49}
.hasil-penilaian-proyek-pdsi .hpd-meta-separator{margin:0 5px}
.hasil-penilaian-proyek-pdsi .hpd-final-score{flex:0 0 124px;border:1px solid #ccebd9;border-radius:9px;background:#effbf4;padding:9px 11px 7px}
.hasil-penilaian-proyek-pdsi .hpd-final-score>span{display:block;color:#657568;font-size:8px;margin-bottom:2px}
.hasil-penilaian-proyek-pdsi .hpd-score-line{display:flex;align-items:baseline;gap:3px;white-space:nowrap}
.hasil-penilaian-proyek-pdsi .hpd-score-line strong{color:#172b3d;font-size:20px;line-height:1.2;font-weight:800}
.hasil-penilaian-proyek-pdsi .hpd-score-line small{color:#657568;font-size:8px}
.hasil-penilaian-proyek-pdsi .hpd-score-line b{margin-left:auto;background:#285bd5;color:#fff;border-radius:5px;min-width:20px;padding:4px 5px;text-align:center;font-size:10px}
.hasil-penilaian-proyek-pdsi .hpd-final-score em{display:block;color:#218653;font-size:8px;font-style:normal;text-align:right;margin-top:1px}
.hasil-penilaian-proyek-pdsi .hpd-review-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:13px}
.hasil-penilaian-proyek-pdsi .hpd-review-card{min-width:0;min-height:137px;background:#fff;border:1px solid #e5eaf0;border-radius:9px;padding:12px 13px 10px;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-proyek-pdsi .hpd-review-top{display:flex;align-items:center;justify-content:space-between;gap:5px;margin-bottom:7px}
.hasil-penilaian-proyek-pdsi .hpd-review-top span{color:#2856ad;background:#eaf1ff;border-radius:12px;padding:4px 7px;font-size:8px;font-weight:700;white-space:nowrap}
.hasil-penilaian-proyek-pdsi .hpd-review-top b{display:inline-flex;align-items:center;justify-content:center;width:14px;height:14px;border-radius:4px;color:#23945b;background:#e6f8ed;font-size:7px}
.hasil-penilaian-proyek-pdsi .hpd-review-card h3{color:#263445;font-size:9px;line-height:1.45;font-weight:800;min-height:26px;margin:0 0 3px}
.hasil-penilaian-proyek-pdsi .hpd-review-score{color:#285bd5;font-size:18px;line-height:1.25;font-weight:800;margin-bottom:3px}
.hasil-penilaian-proyek-pdsi .hpd-review-card p{color:#778291;font-size:8px;line-height:1.45;margin:0}
.hasil-penilaian-proyek-pdsi .hpd-table-card{background:#fff;border:1px solid #e5eaf0;border-radius:9px;overflow:hidden;box-shadow:0 2px 7px rgba(30,50,75,.035)}
.hasil-penilaian-proyek-pdsi .hpd-table-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid #edf0f4}
.hasil-penilaian-proyek-pdsi .hpd-table-heading h2{color:#303b49;font-size:10px;font-weight:800;margin:0}
.hasil-penilaian-proyek-pdsi .hpd-table-heading span{color:#778291;font-size:8px}
.hasil-penilaian-proyek-pdsi .hpd-score-table{color:#4d5968;font-size:8px}
.hasil-penilaian-proyek-pdsi .hpd-score-table thead th{color:#657181;font-weight:700;border-top:0;border-bottom:1px solid #edf0f4;padding:9px 12px;white-space:nowrap}
.hasil-penilaian-proyek-pdsi .hpd-score-table tbody td{padding:9px 12px;border-top:1px solid #edf0f4;vertical-align:middle}
.hasil-penilaian-proyek-pdsi .hpd-score-table tfoot th{color:#273445;background:#f8fafc;border-top:1px solid #e7ecf1;padding:10px 12px;font-weight:800;white-space:nowrap}
.hasil-penilaian-proyek-pdsi .hpd-score-table .hpd-average,.hasil-penilaian-proyek-pdsi .hpd-score-table .hpd-total-value{color:#285bd5;font-weight:800}
.hasil-penilaian-proyek-pdsi .hpd-result-note{margin-top:12px;padding:12px 14px;text-align:center;background:#fff;border:1px solid #e5eaf0;border-radius:9px;color:#3f4a58;font-size:9px}
.hasil-penilaian-proyek-pdsi .hpd-result-note b{color:#23945b;margin:0 2px}
.hasil-penilaian-proyek-pdsi .hpd-result-note strong:last-child{color:#285bd5}
@media(max-width:767.98px){.hasil-penilaian-proyek-pdsi .hpd-heading{flex-direction:column}.hasil-penilaian-proyek-pdsi .hpd-project-card{align-items:flex-start;flex-direction:column}.hasil-penilaian-proyek-pdsi .hpd-final-score{width:100%;flex-basis:auto}.hasil-penilaian-proyek-pdsi .hpd-review-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.hasil-penilaian-proyek-pdsi .hpd-review-grid{grid-template-columns:1fr}.hasil-penilaian-proyek-pdsi .hpd-table-heading{align-items:flex-start;flex-direction:column}.hasil-penilaian-proyek-pdsi .hpd-score-table{min-width:650px}}
</style>

<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script>
    // Data halaman diambil melalui controller.
</script>
<?= $this->endSection(); ?>
