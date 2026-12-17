<?= $this->extend("layout/template"); ?>



<?= $this->section("content"); ?>

<?php
    // Pemilihan rubrik hanya mengatur tampilan frontend.
    // Data dan proses penyimpanan penilaian yang sudah ada tetap dipertahankan.
    $jenisRubrikPDSI = strtolower(trim((string) (
    $jenisRubrik ?? service('request')->getGet('rubrik') ?? 'skripsi'
)));
    $pilihanRubrikPDSI = [
        'skripsi' => [
            'judul' => 'Skripsi',
            'deskripsi' => 'Penilaian tugas akhir berbentuk skripsi.',
            'icon' => 'fas fa-file-alt',
        ],
        'proyek' => [
            'judul' => 'Proyek',
            'deskripsi' => 'Penilaian tugas akhir berbentuk proyek.',
            'icon' => 'fas fa-laptop-code',
        ],
        'publikasi-ilmiah' => [
            'judul' => 'Publikasi Ilmiah',
            'deskripsi' => 'Penilaian tugas akhir berbentuk publikasi ilmiah.',
            'icon' => 'fas fa-book-open',
        ],
    ];
    $rubrikTerpilihValid = isset($pilihanRubrikPDSI[$jenisRubrikPDSI]);
    $urlHalamanPenilaian = current_url();
?>


<?php
    $detail = $detailSidangSkripsi ?? [];
    $nilaiSaatIni = $nilaiSaatIni ?? [];
    $rubrik = $rubrik ?? [];
    $peranPenilai = $peranPenilai ?? '';
    $safe = static function ($key, $fallback = '-') use ($detail) {
        return esc($detail[$key] ?? $fallback);
    };
    $rubrikLabel = $pilihanRubrikPDSI[$jenisRubrikPDSI]['judul'];
    $nilaiMap = [];
    foreach ($nilaiSaatIni as $nilaiItem) {
        if (isset($nilaiItem['id_rubrik'])) {
            $nilaiMap[$nilaiItem['id_rubrik']] = $nilaiItem['nilai'] ?? '';
        }
    }
    $kelompok = [];
    $kelompokAktif = 'Penilaian';
    foreach ($rubrik as $item) {
        if (!empty($item['header'])) {
            $kelompokAktif = $item['header'];
            if (!isset($kelompok[$kelompokAktif])) $kelompok[$kelompokAktif] = [];
        } else {
            if (!isset($kelompok[$kelompokAktif])) $kelompok[$kelompokAktif] = [];
            $kelompok[$kelompokAktif][] = $item;
        }
    }
    $warnaRubrik = '#2454D6';
?>

<style>
:root{--pn-navy:#102747;--pn-blue:#2454d6;--pn-bg:#f3f7fb;--pn-border:#e5ebf2;--pn-muted:#718096;--pn-text:#263449;--pn-green:#16a36a}
.pn-page{background:var(--pn-bg);margin:-1.5rem -1.5rem 0;padding:22px 24px 30px;color:var(--pn-text);min-height:100vh;font-family:inherit;box-sizing:border-box}\n.pn-page *{box-sizing:border-box}
.pn-top{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:18px}
.pn-backtop{font-size:12px;color:#68788d;text-decoration:none}
.pn-title{font-size:21px;font-weight:750;color:#17243a;margin:5px 0}
.pn-subtitle{font-size:12px;color:#6b7788;margin:0 0 10px}
.pn-tags{display:flex;gap:8px;flex-wrap:wrap}
.pn-tag{font-size:10px;padding:5px 10px;border-radius:20px;background:#e8efff;color:#3157b7;font-weight:650}
.pn-tag.green{background:#e0f8ec;color:#16804f}
.pn-card{background:#fff;border:1px solid var(--pn-border);border-radius:12px;box-shadow:0 2px 7px rgba(26,48,79,.035);margin-bottom:15px;overflow:hidden}
.pn-card-head{padding:13px 16px;border-bottom:1px solid var(--pn-border);display:flex;align-items:center;justify-content:space-between;gap:10px}
.pn-card-title{font-size:13px;font-weight:750;color:#263449;margin:0}
.pn-card-sub{font-size:10px;color:#7b8796;margin-top:3px}
.pn-card-body{padding:15px}
.pn-info-head{background:#fbfdff}
.pn-info-icon{width:34px;height:34px;border-radius:50%;background:#e8f0ff;color:#2454d6;display:inline-flex;align-items:center;justify-content:center;margin-right:9px}
.pn-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
.pn-field label{display:block;font-size:10px;color:#59677a;margin:0 0 5px}
.pn-field input,.pn-field textarea{width:100%;background:#f8fafc;border:1px solid #e7edf4;border-radius:7px;padding:8px 10px;color:#34445b;font-size:11px;min-height:34px}
.pn-field textarea{height:75px;resize:vertical}
.pn-field.full{grid-column:1/-1}
.pn-group{margin-bottom:14px}
.pn-group:last-child{margin-bottom:0}
.pn-group-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:13px 16px;background:#fff;border:1px solid var(--pn-border);border-bottom:0;border-radius:11px 11px 0 0}
.pn-group-name{font-size:12px;font-weight:750;color:#263449}
.pn-weight{font-size:10px;color:#3157b7;background:#eaf0ff;border-radius:20px;padding:4px 8px;margin-left:7px;font-weight:650}
.pn-group-stats{font-size:10px;color:#6d7888;display:flex;gap:14px}
.pn-group-stats strong{color:#263449}
.pn-criteria{background:#fff;border:1px solid var(--pn-border);border-radius:0 0 11px 11px;overflow:hidden}
.pn-criterion{display:grid;grid-template-columns:28px minmax(0,1fr) 112px 58px;gap:10px;align-items:center;padding:11px 14px;border-bottom:1px solid #edf1f5;min-height:48px;background:#fff}\n.pn-criterion:hover{background:#fbfdff}\n.pn-score:focus{outline:0;border-color:var(--pn-blue);box-shadow:0 0 0 2px rgba(36,84,214,.10)}
.pn-criterion:last-child{border-bottom:0}
.pn-number{font-size:10px;color:#3157b7;font-weight:750}
.pn-description{font-size:10px;color:#39485d;line-height:1.45}
.pn-rating{justify-self:end;font-size:9px;padding:4px 7px;border-radius:15px;background:#e7f8ee;color:#17804f;white-space:nowrap}
.pn-rating.mid{background:#eaf0ff;color:#3157b7}
.pn-score{width:58px;border:1px solid #e1e8f0;border-radius:6px;padding:5px 4px;font-size:11px;text-align:center;color:#24344b}
.pn-summary-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:stretch}\n.pn-summary-grid>.pn-card{min-width:0}
.pn-summary-table{width:100%;border-collapse:collapse;font-size:10px}
.pn-summary-table th{color:#788596;font-weight:500;text-align:left;padding:8px 5px;border-bottom:1px solid #edf1f5}
.pn-summary-table td{padding:9px 5px;border-bottom:1px solid #edf1f5;color:#435168}
.pn-summary-table td:last-child,.pn-summary-table th:last-child{text-align:right}
.pn-total{font-weight:800;color:#2454d6!important;font-size:15px}
.pn-convert td:nth-child(3){font-weight:700;color:#263449}
.pn-pass{color:#16804f!important;font-weight:700}
.pn-range{margin-top:14px}
.pn-range-items{display:flex;gap:8px;flex-wrap:wrap;padding:12px 14px}
.pn-range-item{font-size:9px;border-radius:18px;padding:6px 9px;background:#e5f8ed;color:#16804f}
.pn-range-item.blue{background:#eaf0ff;color:#3157b7}
.pn-range-item.gray{background:#f0f2f5;color:#596273}
.pn-range-item.red{background:#ffeded;color:#c34b4b}
.pn-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 0 0}
.pn-actions small{font-size:10px;color:#788596}
.pn-action-buttons{display:flex;gap:8px}
.pn-btn{border:0;border-radius:7px;padding:9px 15px;font-size:11px;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;gap:7px}
.pn-btn-light{background:#fff;color:#34445b;border:1px solid #e2e8f0}
.pn-btn-primary{background:#2454d6;color:#fff}
.pn-empty{font-size:11px;color:#7b8796;padding:16px;text-align:center}
@media(max-width:767px){.pn-page{margin:-1rem -1rem 0;padding:16px 12px}.pn-info-grid,.pn-summary-grid{grid-template-columns:1fr}.pn-criterion{grid-template-columns:22px minmax(0,1fr) 54px;gap:7px}.pn-rating{display:none}.pn-group-stats{gap:6px;flex-direction:column;text-align:right}.pn-actions{align-items:flex-start;flex-direction:column}.pn-action-buttons{width:100%}.pn-action-buttons .pn-btn{flex:1;justify-content:center}}
</style>

<div class="pn-page">
    <?php if (session()->getFlashdata('message')): ?>
        <div id="flashdata" data-open="true">
            <p id="icon" hidden><?= session()->getFlashdata('message')['icon'] ?? '' ?></p>
            <p id="title" hidden><?= session()->getFlashdata('message')['title'] ?? '' ?></p>
            <p id="text" hidden><?= session()->getFlashdata('message')['text'] ?? '' ?></p>
        </div>
    <?php endif; ?>

    <div class="pn-top">
        <div>
            <a class="pn-backtop" href="<?= base_url('dosen/pengujiSidangSkripsi') ?>">← Kembali ke Jadwal Sidang</a>
            <h1 class="pn-title">Form Penilaian <?= esc($rubrikLabel) ?></h1>
            <p class="pn-subtitle">Masukkan nilai skala 0–100 pada setiap kriteria. Rata-rata, kontribusi bobot, dan nilai akhir dihitung otomatis.</p>
            <div class="pn-tags">
                <span class="pn-tag">Jenis Rubrik: <?= esc($rubrikLabel) ?></span>
                <span class="pn-tag">Semester Ganjil 2025/2026</span>
            </div>
        </div>
    </div>

    <section class="pn-card">
        <div class="pn-card-head pn-info-head">
            <div style="display:flex;align-items:center">
                <span class="pn-info-icon"><i class="fas fa-user-graduate"></i></span>
                <div><h2 class="pn-card-title">Informasi Lengkap Mahasiswa &amp; Sidang Skripsi</h2><div class="pn-card-sub">Data peserta, tim pembimbing, penguji, dan catatan seminar sebelumnya</div></div>
            </div>
            <div class="pn-tags"><span class="pn-tag"><?= esc($rubrikLabel) ?> TIM</span><span class="pn-tag green">Kluster: <?= $safe('rekomendasi_nilai') ?></span></div>
        </div>
        <div class="pn-card-body">
            <div class="pn-info-grid">
                <div class="pn-field"><label>Nama Mahasiswa</label><input readonly value="<?= $safe('nama_mahasiswa') ?>"></div>
                <div class="pn-field"><label>NPM</label><input readonly value="<?= $safe('npm') ?>"></div>
                <div class="pn-field"><label>Bidang</label><input readonly value="<?= $safe('bidang', $detail['nama_bidang'] ?? '-') ?>"></div>
                <div class="pn-field"><label>Jenis Tugas Akhir</label><input readonly value="<?= $safe('jenis_skripsi') ?>"></div>
                <div class="pn-field full"><label>Judul</label><input readonly value="<?= $safe('judul') ?>"></div>
                <div class="pn-field"><label>Pembimbing Ilmu</label><input readonly value="<?= $safe('pembimbing1') ?>"></div>
                <div class="pn-field"><label>Pembimbing Ilmu 2</label><input readonly value="<?= $safe('pembimbing2') ?>"></div>
                <div class="pn-field"><label>Pembimbing Agama</label><input readonly value="<?= $safe('pembimbing_agama') ?>"></div>
                <div class="pn-field"><label>Dosen Penguji</label><input readonly value="<?= $safe('nama_penguji') ?>"></div>
                <div class="pn-field"><label>Klien</label><input readonly value="<?= $safe('instansi_klien') ?>"></div>
                <div class="pn-field"><label>Reviewer Seminar Proposal</label><input readonly value="<?= $safe('nama_reviewer_sempro') ?>"></div>
                <div class="pn-field"><label>Reviewer Seminar Prasidang</label><input readonly value="<?= $safe('nama_reviewer_sempra') ?>"></div>
                <div class="pn-field"><label>Rekomendasi Kluster Nilai</label><input readonly value="<?= $safe('rekomendasi_nilai') ?>"></div>
                <div class="pn-field"><label>Komentar Seminar Proposal</label><textarea readonly><?= $safe('komentar_sempro') ?></textarea></div>
                <div class="pn-field"><label>Catatan Seminar Prasidang</label><textarea readonly><?= $safe('komentar_sempra') ?></textarea></div>
            </div>
        </div>
    </section>

    <form action="<?= base_url('dosen/insertNilaiSidangSkripsiN') ?>" method="post" id="formPenilaianSidang">
        <input type="hidden" value="<?= esc($dataAkun['id'] ?? '') ?>" name="id_penilai">
        <input type="hidden" value="<?= esc($peranPenilai) ?>" name="peran_penilai">
        <input type="hidden" value="<?= esc($detail['id'] ?? '') ?>" name="id_sidang_skripsi">
        <input type="hidden" value="<?= esc($detail['jenis_skripsi'] ?? '') ?>" name="jenis_skripsi">

        <?php $groupIndex = 0; ?>
        <?php foreach ($kelompok as $namaKelompok => $items): ?>
            <?php if (count($items) === 0) continue; $groupIndex++; ?>
            <?php
                $bobotKelompok = 0;
                foreach ($items as $it) if (isset($it['bobot']) && $it['bobot'] !== '') { $bobotKelompok = (float)$it['bobot']; break; }
            ?>
            <section class="pn-group" data-group="<?= $groupIndex ?>" data-weight="<?= $bobotKelompok ?>">
                <div class="pn-group-head">
                    <div><span class="pn-group-name"><?= $groupIndex ?>. <?= esc($namaKelompok) ?></span><span class="pn-weight">Bobot <?= rtrim(rtrim(number_format($bobotKelompok,2,'.',''),'0'),'.') ?>%</span></div>
                    <div class="pn-group-stats"><span>Rata-rata: <strong class="js-average">0.00</strong></span><span>Kontribusi: <strong class="js-contribution">0.00</strong></span></div>
                </div>
                <div class="pn-criteria">
                    <?php foreach ($items as $rub): ?>
                        <?php $score = $nilaiMap[$rub['urutan']] ?? ''; ?>
                        <div class="pn-criterion">
                            <span class="pn-number"><?= esc($rub['urutan']) ?></span>
                            <span class="pn-description"><?= esc($rub['deskripsi'] ?? '') ?></span>
                            <span class="pn-rating js-rating <?= ((float)$score >= 85 ? '' : 'mid') ?>"><?= $score === '' ? 'Belum dinilai' : ((float)$score >= 85 ? 'Sangat Memuaskan' : (((float)$score >= 70) ? 'Memuaskan' : (((float)$score >= 55) ? 'Kurang Memuaskan' : 'Tidak Memuaskan'))) ?></span>
                            <input class="pn-score js-score" type="number" name="nilai_<?= esc($rub['urutan']) ?>" min="0" max="100" step="1" value="<?= esc($score) ?>" required aria-label="Nilai <?= esc($rub['urutan']) ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <?php if (empty($kelompok)): ?><div class="pn-card"><div class="pn-empty">Belum ada kriteria rubrik yang tersedia.</div></div><?php endif; ?>

        <div class="pn-summary-grid">
            <section class="pn-card">
                <div class="pn-card-head"><h2 class="pn-card-title"><i class="fas fa-calculator" style="color:#2454d6;margin-right:7px"></i>Rekap Total Nilai</h2></div>
                <div class="pn-card-body">
                    <table class="pn-summary-table">
                        <thead><tr><th>Kriteria</th><th>Bobot</th><th>Rata-rata</th><th>Hasil</th></tr></thead>
                        <tbody id="pn-summary-rows">
                        <?php $g=0; foreach ($kelompok as $namaKelompok => $items): if (!count($items)) continue; $g++; $b=0; foreach($items as $it) if(isset($it['bobot']) && $it['bobot']!==''){$b=(float)$it['bobot'];break;} ?>
                            <tr data-summary-group="<?= $g ?>"><td><?= $g ?>. <?= esc($namaKelompok) ?></td><td><?= $b ?>%</td><td class="js-summary-average">0.00</td><td class="js-summary-contribution">0.00</td></tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><td colspan="3"><strong>Total Nilai <?= esc($rubrikLabel) ?></strong></td><td class="pn-total" id="pn-total">0.00</td></tr></tfoot>
                    </table>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;font-size:10px"><span>Konversi Nilai Akhir</span><strong id="pn-grade">-</strong><span id="pn-status" class="pn-pass">-</span></div>
                </div>
            </section>
            <section class="pn-card">
                <div class="pn-card-head"><h2 class="pn-card-title"><i class="fas fa-info-circle" style="color:#68788d;margin-right:7px"></i>Konversi Nilai</h2></div>
                <div class="pn-card-body">
                    <table class="pn-summary-table pn-convert">
                        <thead><tr><th>Rentang Skor (Skala 100)</th><th>Angka (Skala 4)</th><th>Huruf</th><th>Arti / Status</th></tr></thead>
                        <tbody>
                            <tr><td>80 – 100</td><td>4,00</td><td>A</td><td class="pn-pass">Lulus</td></tr>
                            <tr><td>76,25 – 79,99</td><td>3,75</td><td>A-</td><td class="pn-pass">Lulus</td></tr>
                            <tr><td>72,5 – 76,24</td><td>3,50</td><td>AB</td><td class="pn-pass">Lulus</td></tr>
                            <tr><td>68,75 – 72,49</td><td>3,25</td><td>B+</td><td class="pn-pass">Lulus</td></tr>
                            <tr><td>65 – 68,74</td><td>3,00</td><td>B</td><td class="pn-pass">Lulus</td></tr>
                            <tr><td>61,25 – 64,99</td><td>2,75</td><td>B-</td><td style="color:#b64b4b">Tidak Lulus</td></tr>
                            <tr><td>57,5 – 61,24</td><td>2,50</td><td>C+</td><td style="color:#b64b4b">Tidak Lulus</td></tr>
                            <tr><td>53,75 – 57,49</td><td>2,00</td><td>C</td><td style="color:#b64b4b">Tidak Lulus</td></tr>
                            <tr><td>45 – 53,74</td><td>1,00</td><td>D</td><td style="color:#b64b4b">Tidak Lulus</td></tr>
                            <tr><td>0 – 44,99</td><td>0,00</td><td>E</td><td style="color:#b64b4b">Tidak Lulus</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section class="pn-card pn-range">
            <div class="pn-card-head"><h2 class="pn-card-title"><i class="fas fa-sliders-h" style="color:#2454d6;margin-right:7px"></i>Keterangan Rentang Predikat Nilai</h2></div>
            <div class="pn-range-items">
                <span class="pn-range-item">Sangat Memuaskan&nbsp; 85 – 100</span>
                <span class="pn-range-item blue">Memuaskan&nbsp; 70 – 84,99</span>
                <span class="pn-range-item gray">Kurang Memuaskan&nbsp; 55 – 69,99</span>
                <span class="pn-range-item red">Tidak Memuaskan&nbsp; &lt;55</span>
            </div>
        </section>

        <div class="pn-actions">
            <small>Batas kelulusan minimal: nilai 65,00 (B)</small>
            <div class="pn-action-buttons">
                <a class="pn-btn pn-btn-light" href="<?= base_url('dosen/pengujiSidangSkripsi') ?>">Kembali</a>
                <button type="submit" class="pn-btn pn-btn-primary"><i class="fas fa-check-circle"></i>Simpan Nilai <?= esc($rubrikLabel) ?></button>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
    const groups = document.querySelectorAll('.pn-group');
    const summaryRows = document.querySelectorAll('[data-summary-group]');
    function update(){
        let total = 0;
        groups.forEach((group, index) => {
            const inputs = [...group.querySelectorAll('.js-score')];
            const values = inputs.map(el => el.value.trim() === '' ? null : Math.max(0, Math.min(100, Number(el.value)))).filter(v => v !== null && Number.isFinite(v));
            const avg = values.length ? values.reduce((a,b)=>a+b,0)/values.length : 0;
            const weight = Number(group.dataset.weight || 0);
            const contribution = avg * weight / 100;
            total += contribution;
            group.querySelector('.js-average').textContent = avg.toFixed(2);
            group.querySelector('.js-contribution').textContent = contribution.toFixed(2);
            const row = summaryRows[index];
            if(row){
                row.querySelector('.js-summary-average').textContent = avg.toFixed(2);
                row.querySelector('.js-summary-contribution').textContent = contribution.toFixed(2);
            }
            inputs.forEach(input=>{
                const val = input.value === '' ? null : Number(input.value);
                const badge = input.closest('.pn-criterion').querySelector('.js-rating');
                if(val === null || !Number.isFinite(val)){badge.textContent='Belum dinilai';badge.className='pn-rating js-rating mid';}
                else if(val>=85){badge.textContent='Sangat Memuaskan';badge.className='pn-rating js-rating';}
                else if(val>=70){badge.textContent='Memuaskan';badge.className='pn-rating js-rating mid';}
                else if(val>=55){badge.textContent='Kurang Memuaskan';badge.className='pn-rating js-rating mid';}
                else{badge.textContent='Tidak Memuaskan';badge.className='pn-rating js-rating mid';}
            });
        });
        document.getElementById('pn-total').textContent = total.toFixed(2);
        let grade='E', status='Tidak Lulus';
        if(total>=80) grade='A';
        else if(total>=76.25) grade='A-';
        else if(total>=72.5) grade='AB';
        else if(total>=68.75) grade='B+';
        else if(total>=65) grade='B';
        else if(total>=61.25) grade='B-';
        else if(total>=57.5) grade='C+';
        else if(total>=53.75) grade='C';
        else if(total>=45) grade='D';
        if(total>=65) status='Lulus';
        document.getElementById('pn-grade').textContent=grade;
        document.getElementById('pn-status').textContent=status;
        document.getElementById('pn-status').className=total>=65?'pn-pass':'';
    }
    document.querySelectorAll('.js-score').forEach(el=>el.addEventListener('input',update));
    update();
})();
</script>


<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script src="<?= base_url('assets/js/dosen/penilaianSidangNonProyek.js') ?>" defer></script>
<?= $this->endSection(); ?>
