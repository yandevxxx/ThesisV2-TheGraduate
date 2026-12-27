<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<?php
$detail = $detailSidangSkripsi ?? [];
$kelompok = $kelompokDinamis ?? $kelompok ?? [];
$nilaiMap = $nilaiMap ?? [];
$peran = $peranPenilai ?? 'Klien';
$idSidang = (int) ($detail['id_sidang_skripsi'] ?? $detail['id_sidang'] ?? $detail['id'] ?? 0);
$idJenis = (int) ($idJenisTugasAkhir ?? 0);
$idPenilai = (int) ($dataAkun['id'] ?? (session()->get('user_session')['id'] ?? 0));
$statusVisibilitasNilai = (int) ($statusVisibilitasNilai ?? 0);
$idSidangVisibilitas = $idSidang;
$oldNilai = old('nilai_kriteria') ?? [];
$semesterAktif = $semesterAktif ?? ($detail['semester_sidang'] ?? $detail['semester'] ?? '-');

$show = static function ($key, $fallback = '-') use ($detail) {
    $value = $detail[$key] ?? null;
    return esc(($value !== null && $value !== '') ? (string) $value : $fallback);
};
$fmt = static fn($value) => number_format((float) $value, 2, ',', '.');

$getLevel = static function (array $levels, string $target) {
    foreach ($levels as $level) {
        $name = strtolower(trim((string) ($level['nama_tingkat'] ?? '')));
        if ($name === strtolower($target)) return $level;
    }
    $ordered = array_values($levels);
    // Konfigurasi rubrik umumnya tersimpan Rendah, Sedang, Tinggi.
    $index = ['Rendah' => 0, 'Sedang' => 1, 'Tinggi' => 2][$target] ?? -1;
    return $ordered[$index] ?? [];
};

$infoFields = [
    ['Nama Mahasiswa', 'nama_mahasiswa'],
    ['NPM', 'npm'],
    ['Bidang', 'nama_bidang'],
    ['Jenis Tugas Akhir', 'jenis_skripsi'],
    ['Judul', 'judul', 'wide'],
];
?>

<style>
.klien-proyek-ti{font-size:12px;color:#344054}
.klien-proyek-ti .page-heading{font-size:20px;font-weight:700;color:#202b3c;margin:2px 0 5px}
.klien-proyek-ti .page-subtitle{font-size:11px;color:#778397;margin-bottom:10px}
.klien-proyek-ti .card{border:1px solid #e7ebf1;border-radius:10px;box-shadow:0 2px 8px rgba(25,45,75,.035)}
.klien-proyek-ti .card-header{background:#fff;border-bottom:1px solid #edf0f4;border-radius:10px 10px 0 0;font-weight:700;color:#26364d}
.klien-proyek-ti .soft-badge{display:inline-block;padding:4px 8px;border-radius:20px;font-size:12px;font-weight:600}
.klien-proyek-ti .badge-blue{background:#eaf2ff;color:#2762ae}
.klien-proyek-ti .badge-green{background:#e8f7ef;color:#16834b}
.klien-proyek-ti .field-label{font-size:13px;color:#68768a;font-weight:600;margin-bottom:4px}
.klien-proyek-ti .form-control{font-size:14px;border:1px solid #e4e9f0;border-radius:6px;color:#344054;min-height:31px;padding:6px 9px}
.klien-proyek-ti .form-control:disabled{background:#fbfcfe;color:#475467;opacity:1}
.klien-proyek-ti textarea.form-control{min-height:58px;resize:vertical}
.klien-proyek-ti .info-card .card-body{padding:14px 16px 9px}
.klien-proyek-ti .rubric-card .card-body{padding:12px 14px}
.klien-proyek-ti .rubric-top{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.klien-proyek-ti .rubric-title{font-size:15px;font-weight:700;color:#26364d}
.klien-proyek-ti .rubric-meta{font-size:12px;color:#7b8798}
.klien-proyek-ti .rubric-item{padding:11px 2px;border-bottom:1px solid #edf0f4}
.klien-proyek-ti .rubric-item:last-child{border-bottom:0;padding-bottom:3px}
.klien-proyek-ti .rubric-item-head{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-bottom:4px}
.klien-proyek-ti .rubric-no{font-weight:700;color:#2866b2;font-size:14px}
.klien-proyek-ti .rubric-name{font-size:15px;font-weight:600;color:#344054;margin-bottom:7px}
.klien-proyek-ti .rubric-content{display:grid;grid-template-columns:1.05fr 1.05fr .72fr;gap:7px;margin-right:150px}
.klien-proyek-ti .level-box{padding:7px 8px;border-radius:5px;min-height:49px;font-size:12px;line-height:1.4}
.klien-proyek-ti .level-box strong{display:block;font-size:12px;margin-bottom:3px}
.klien-proyek-ti .level-high{background:#e9f8f0;border:1px solid #d7f0e2;color:#286b4b}
.klien-proyek-ti .level-mid{background:#edf5ff;border:1px solid #dceafe;color:#315d91}
.klien-proyek-ti .level-low{background:#fff0f0;border:1px solid #f9dddd;color:#a24a4a}
.klien-proyek-ti .rubric-item-main{position:relative}
.klien-proyek-ti .rubric-input{position:absolute;right:0;top:0;display:flex;align-items:center;gap:7px}
.klien-proyek-ti .rubric-input small{font-size:14px;color:#778397;white-space:nowrap}
.klien-proyek-ti .rubric-input input{width:80px;height:29px;text-align:center;font-weight:700;padding:3px;font-size:14px}
.klien-proyek-ti .predicate-pill{display:inline-block;padding:3px 7px;border-radius:20px;font-size:14px;white-space:nowrap}
.klien-proyek-ti .predicate-high{background:#e6f7ed;color:#16834b}
.klien-proyek-ti .predicate-mid{background:#eaf2ff;color:#2762ae}
.klien-proyek-ti .predicate-low{background:#fff0f0;color:#b54747}
.klien-proyek-ti .bottom-actions{display:flex;justify-content:flex-end;gap:9px;flex-wrap:wrap}
.klien-proyek-ti .bottom-actions .btn{font-size:14px;padding:9px 16px}
.klien-proyek-ti .btn{font-size:10px;border-radius:6px;padding:7px 12px}
.klien-proyek-ti .btn-primary{background:#244fce;border-color:#244fce}
.klien-proyek-ti .dokumen-mahasiswa{margin-bottom:18px}
.klien-proyek-ti .dokumen-grid{display:grid;grid-template-columns:1fr;gap:13px;padding:14px}
.klien-proyek-ti .dokumen-item{border:1px solid #e7ebf1;border-radius:8px;overflow:hidden;background:#fff}
.klien-proyek-ti .dokumen-item-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;background:#fbfcfe;border-bottom:1px solid #edf0f4;font-size:11px;color:#26364d}
.klien-proyek-ti .dokumen-item-head a{font-size:10px;color:#244fce;text-decoration:none;white-space:nowrap}
.klien-proyek-ti .dokumen-item iframe{display:block;width:100%;height:430px;border:0;background:#f8fafc}
.klien-proyek-ti .dokumen-kosong{min-height:95px;display:flex;align-items:center;justify-content:center;gap:8px;color:#778397;font-size:11px;background:#f8fafc}
@media(max-width:767px){.klien-proyek-ti .dokumen-item-head{align-items:flex-start;flex-direction:column}.klien-proyek-ti .dokumen-item iframe{height:340px}}
@media(max-width:767px){
 .klien-proyek-ti .rubric-content{grid-template-columns:1fr;margin-right:0}
 .klien-proyek-ti .rubric-input{position:static;justify-content:flex-end;margin-top:8px}
 .klien-proyek-ti .bottom-actions{width:100%}
 .klien-proyek-ti .bottom-actions .btn{flex:1}
}

.klien-proyek-ti .visibility-card{border:1px solid #dce7f5;border-radius:9px;background:#f8fbff;box-shadow:none}
.klien-proyek-ti .visibility-card .card-body{padding:12px 15px}
.klien-proyek-ti .visibility-title{font-size:11px;font-weight:700;color:#26364d;margin-bottom:4px}
.klien-proyek-ti .visibility-description{font-size:10px;color:#68768a;margin:0}
.klien-proyek-ti .visibility-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.klien-proyek-ti .visibility-status{font-size:10px;font-weight:600}
.klien-proyek-ti .visibility-btn{font-size:10px;border-radius:6px;padding:6px 10px}
</style>

<div class="klien-proyek-ti">
    <div class="mb-3">
        <a href="<?= base_url('dosen/pengujiSidangSkripsi') ?>" class="text-muted d-inline-block mb-2" style="font-size:14px">
            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Jadwal Sidang
        </a>
        <h1 class="page-heading">Form Penilaian Proyek — Klien</h1>
        <p class="page-subtitle">Masukkan nilai setiap kriteria berdasarkan deskripsi tingkat penilaian. Predikat nilai akan menyesuaikan rentang Tinggi, Sedang, dan Rendah.</p>
        <span class="soft-badge badge-green mr-1">Jenis Rubrik: Proyek Akhir</span>
        <span class="soft-badge badge-blue">Semester <?= esc($semesterAktif ?: '-') ?></span>
    </div>

    <?php if ($idSidangVisibilitas > 0): ?>
        <div class="card visibility-card mb-3">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap" style="gap:12px">
                <div>
                    <div class="visibility-title"><i class="fas fa-eye text-primary mr-1"></i> Visibilitas Rincian Hasil Penilaian</div>
                    <p class="visibility-description">Pilih apakah rincian nilai dari penilaian Klien dapat dilihat mahasiswa. Rincian hanya ditampilkan jika seluruh penilai yang diwajibkan memilih Tampilkan.</p>
                </div>
                <form action="<?= base_url('dosen/penilaianSidangSkripsi/' . $idSidangVisibilitas . '/visibilitas') ?>" method="post" class="visibility-actions">
                    <?= csrf_field() ?>
                    <input type="hidden" name="ditampilkan" value="<?= $statusVisibilitasNilai === 1 ? 0 : 1 ?>">
                    <span class="visibility-status <?= $statusVisibilitasNilai === 1 ? 'text-success' : 'text-muted' ?>">
                        <?= $statusVisibilitasNilai === 1 ? 'Saat ini: Ditampilkan' : 'Saat ini: Disembunyikan' ?>
                    </span>
                    <button type="submit" class="btn <?= $statusVisibilitasNilai === 1 ? 'btn-outline-secondary' : 'btn-primary' ?> visibility-btn">
                        <i class="fas <?= $statusVisibilitasNilai === 1 ? 'fa-eye-slash' : 'fa-eye' ?> mr-1"></i>
                        <?= $statusVisibilitasNilai === 1 ? 'Sembunyikan Rincian' : 'Tampilkan Rincian' ?>
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="card info-card mb-3">
        <div class="card-header py-3">
            <i class="fas fa-user-graduate text-primary mr-2"></i>
            Informasi Mahasiswa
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



    <?php if (empty($kelompok)): ?>
        <div class="alert alert-warning">
            Kelompok rubrik untuk peran Klien belum tersedia. Silakan minta Kaprodi mengatur kelompok rubrik dan perannya.
        </div>
    <?php else: ?>
        <form action="<?= base_url('dosen/insertNilaiSidangSkripsiN') ?>" method="post" id="formPenilaianTiKlien">
            <?= csrf_field() ?>
            <input type="hidden" name="id_sidang_skripsi" value="<?= $idSidang ?>">
            <input type="hidden" name="id_jenis_tugas_akhir" value="<?= $idJenis ?>">
            <input type="hidden" name="id_penilai" value="<?= $idPenilai ?>">
            <input type="hidden" name="peran_penilai" value="<?= esc($peran) ?>">

            <?php foreach ($kelompok as $index => $grup): ?>
                <?php
                $kriteriaGrup = $grup['kriteria'] ?? [];
                $bobotKelompok = (float) ($grup['bobot'] ?? 0);
                ?>
                <div class="card rubric-card mb-3" data-group-weight="<?= esc($bobotKelompok) ?>">
                    <div class="card-header py-3">
                        <div class="rubric-top">
                            <div class="rubric-title">
                                <i class="fas fa-clipboard-list text-primary mr-1"></i>
                                <?= $index + 1 ?>. <?= esc($grup['nama_kelompok'] ?? ('Kelompok Penilaian ' . ($index + 1))) ?>
                                <span class="soft-badge badge-blue ml-1">Bobot <?= $fmt($bobotKelompok) ?>%</span>
                            </div>
                            <div class="rubric-meta">
                                <span id="jumlahDinilai<?= $index ?>">0/<?= count($kriteriaGrup) ?> kriteria dinilai</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php foreach ($kriteriaGrup as $i => $kriteria): ?>
                            <?php
                            $idKriteria = (int) ($kriteria['id_kriteria'] ?? 0);
                            $tingkat = $kriteria['tingkat'] ?? [];
                            $rendah = $getLevel($tingkat, 'Rendah');
                            $sedang = $getLevel($tingkat, 'Sedang');
                            $tinggi = $getLevel($tingkat, 'Tinggi');
                            $nilaiTersimpan = $oldNilai[$idKriteria] ?? ($nilaiMap[$idKriteria]['nilai'] ?? '');
                            $semuaLevel = array_values($tingkat);
                            $minNilai = $semuaLevel ? min(array_map(static fn($level) => (float) ($level['skor_min'] ?? 0), $semuaLevel)) : 0;
                            $maxNilai = $semuaLevel ? max(array_map(static fn($level) => (float) ($level['skor_max'] ?? 100), $semuaLevel)) : 100;
                            ?>
                            <div class="rubric-item">
                                <div class="rubric-item-main">
                                    <div class="rubric-item-head">
                                        <span class="rubric-no"><?= esc($kriteria['kode_kriteria'] ?? (($index + 1) . '.' . ($i + 1))) ?></span>
                                        <span class="text-muted" style="font-size:9px"><?= esc(trim(($kriteria['cpl'] ?? '') . ' ' . ($kriteria['ranah_cpl'] ?? ''))) ?></span>
                                    </div>
                                    <div class="rubric-name"><?= esc($kriteria['nama_kriteria'] ?? ('Kriteria ' . ($i + 1))) ?></div>

                                    <div class="rubric-content">
                                        <div class="level-box level-high">
                                            <strong><?= esc($tinggi['nama_tingkat'] ?? 'Tinggi') ?> (<?= esc($tinggi['skor_min'] ?? '-') ?>–<?= esc($tinggi['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($tinggi['deskripsi'] ?? '-') ?>
                                        </div>
                                        <div class="level-box level-mid">
                                            <strong><?= esc($sedang['nama_tingkat'] ?? 'Sedang') ?> (<?= esc($sedang['skor_min'] ?? '-') ?>–<?= esc($sedang['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($sedang['deskripsi'] ?? '-') ?>
                                        </div>
                                        <div class="level-box level-low">
                                            <strong><?= esc($rendah['nama_tingkat'] ?? 'Rendah') ?> (<?= esc($rendah['skor_min'] ?? '-') ?>–<?= esc($rendah['skor_max'] ?? '-') ?>)</strong>
                                            <?= esc($rendah['deskripsi'] ?? '-') ?>
                                        </div>
                                    </div>

                                    <div class="rubric-input">
                                        <small class="predikat-klien" id="predikatKlien<?= $idKriteria ?>">Belum dinilai</small>
                                        <input type="number"
                                            class="form-control nilai-klien"
                                            id="nilaiKlien<?= $idKriteria ?>"
                                            name="nilai_kriteria[<?= $idKriteria ?>]"
                                            min="<?= esc($minNilai) ?>"
                                            max="<?= esc($maxNilai) ?>"
                                            step="0.01"
                                            data-group="<?= $index ?>"
                                            data-low-min="<?= esc($rendah['skor_min'] ?? '') ?>"
                                            data-low-max="<?= esc($rendah['skor_max'] ?? '') ?>"
                                            data-mid-min="<?= esc($sedang['skor_min'] ?? '') ?>"
                                            data-mid-max="<?= esc($sedang['skor_max'] ?? '') ?>"
                                            data-high-min="<?= esc($tinggi['skor_min'] ?? '') ?>"
                                            data-high-max="<?= esc($tinggi['skor_max'] ?? '') ?>"
                                            value="<?= esc($nilaiTersimpan) ?>"
                                            placeholder="<?= esc($minNilai . '–' . $maxNilai) ?>"
                                            required>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (empty($kriteriaGrup)): ?>
                            <div class="text-muted">Belum ada kriteria pada kelompok ini.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="row mb-3">
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header py-3"><i class="fas fa-calculator text-primary mr-1"></i> Rekap Total Nilai</div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table summary-table">
                                    <thead><tr><th>Kelompok Penilaian</th><th class="text-center">Bobot</th><th class="text-center">Rata-rata</th><th class="text-right">Kontribusi</th></tr></thead>
                                    <tbody>
                                        <tr>
                                            <td class="font-weight-bold">Total Nilai Akhir</td>
                                            <td class="text-center font-weight-bold">0,00%</td>
                                            <td class="text-center">—</td>
                                            <td class="text-right summary-number">0,00</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <small class="text-muted">Konversi Nilai Akhir</small>
                                <div><strong>0,00</strong> <span class="grade-pill grade-low ml-1">Menunggu nilai</span></div>
                            </div>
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
                                        <?php foreach ($konversi as $barisKonversi): ?>
                                            <tr>
                                                <td><?= $fmt($barisKonversi['skor_min'] ?? 0) ?> – <?= $fmt($barisKonversi['skor_max'] ?? 0) ?></td>
                                                <td><?= esc($barisKonversi['nilai_angka'] ?? '-') ?></td>
                                                <td><?= esc($barisKonversi['nilai_huruf'] ?? '-') ?></td>
                                                <td><?= esc($barisKonversi['status_kelulusan'] ?? '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dokumen mahasiswa ditampilkan sebelum tombol simpan penilaian. -->
            <div class="card dokumen-mahasiswa mb-3">
                <div class="card-header py-3">
                    <i class="fas fa-file-pdf text-primary mr-2"></i>
                    Dokumen Persyaratan Mahasiswa
                    <div class="text-muted mt-1" style="font-size:10px;font-weight:400">Dokumen yang diunggah mahasiswa untuk diperiksa klien.</div>
                </div>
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
                <div class="dokumen-grid">
                    <?php foreach ($dokumenMahasiswa as $dokumen): ?>
                        <?php $urlDokumen = !empty($dokumen['file'])
                            ? base_url($dokumen['folder'] . '/' . rawurlencode(basename((string) $dokumen['file'])))
                            : ''; ?>
                        <div class="dokumen-item">
                            <div class="dokumen-item-head">
                                <strong><?= esc($dokumen['label']) ?></strong>
                                <?php if ($urlDokumen): ?>
                                    <a href="<?= esc($urlDokumen) ?>" target="_blank" rel="noopener">
                                        <i class="fas fa-external-link-alt"></i> Buka file
                                    </a>
                                <?php endif; ?>
                            </div>
                            <?php if ($urlDokumen): ?>
                                <iframe src="<?= esc($urlDokumen) ?>" title="<?= esc($dokumen['label']) ?>" loading="lazy"></iframe>
                            <?php else: ?>
                                <div class="dokumen-kosong">
                                    <i class="fas fa-file-excel"></i>
                                    <span>Dokumen belum diunggah mahasiswa.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bottom-actions mb-4">
                <button type="submit" class="btn btn-primary" id="btnSimpanPenilaianKlien">
                    <i class="fas fa-save mr-1"></i> Simpan Penilaian
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formPenilaianTiKlien');
    if (!form) return;

    const inputs = Array.from(form.querySelectorAll('.nilai-klien'));

    function numberOrNull(value) {
        if (value === '' || value === null || value === undefined) return null;
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : null;
    }

    function getPredicate(input, value) {
        const ranges = [
            {name: 'Tinggi', min: numberOrNull(input.dataset.highMin), max: numberOrNull(input.dataset.highMax), cls: 'predicate-high'},
            {name: 'Sedang', min: numberOrNull(input.dataset.midMin), max: numberOrNull(input.dataset.midMax), cls: 'predicate-mid'},
            {name: 'Rendah', min: numberOrNull(input.dataset.lowMin), max: numberOrNull(input.dataset.lowMax), cls: 'predicate-low'}
        ];
        return ranges.find(range => range.min !== null && range.max !== null && value >= range.min && value <= range.max) || null;
    }

    function refreshGroupCounts() {
        form.querySelectorAll('.rubric-card').forEach((card, index) => {
            const groupInputs = Array.from(card.querySelectorAll('.nilai-klien'));
            const filled = groupInputs.filter(input => input.value !== '').length;
            const target = document.getElementById('jumlahDinilai' + index);
            if (target) target.textContent = filled + '/' + groupInputs.length + ' kriteria dinilai';
        });
    }

    function refreshInput(input) {
        const value = numberOrNull(input.value);
        const target = document.getElementById('predikatKlien' + input.id.replace('nilaiKlien', ''));
        if (!target) return;

        target.className = 'predikat-klien';
        if (value === null) {
            target.textContent = 'Belum dinilai';
            return;
        }

        const predicate = getPredicate(input, value);
        if (!predicate) {
            target.textContent = 'Di luar rentang';
            return;
        }

        target.textContent = predicate.name;
        target.classList.add('predicate-pill', predicate.cls);
    }

    inputs.forEach(input => {
        input.addEventListener('input', function () {
            refreshInput(input);
            refreshGroupCounts();
        });
        refreshInput(input);
    });
    refreshGroupCounts();

    form.addEventListener('submit', function (event) {
        for (const input of inputs) {
            const value = numberOrNull(input.value);
            const min = Number(input.min);
            const max = Number(input.max);
            if (value === null || value < min || value > max || !getPredicate(input, value)) {
                event.preventDefault();
                input.focus();
                alert('Periksa kembali nilai. Nilai harus berada pada rentang predikat Tinggi, Sedang, atau Rendah.');
                return;
            }
        }
    });
});
</script>
<script src="<?= base_url('assets/js/dosen/rekapNilaiRubrikTi.js') ?>" defer></script>
<?= $this->endSection(); ?>
