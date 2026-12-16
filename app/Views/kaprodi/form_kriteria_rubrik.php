<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>
<?php
    $isEdit = !empty($modeEdit);
    $namaKelompok = $kelompok['nama_kelompok'] ?? 'Kelompok Penilaian';
    $bobotKelompok = isset($kelompok['bobot']) ? rtrim(rtrim(number_format((float) $kelompok['bobot'], 2, ',', '.'), '0'), ',') : '—';
    $kodeKriteria = $kriteria['kode_kriteria'] ?? '';
    $namaKriteria = $kriteria['nama_kriteria'] ?? '';
    $idKelompok = (int) ($kelompok['id_kelompok'] ?? 0);
    $idVersi = (int) ($kelompok['id_versi'] ?? 0);
    $idKriteria = (int) ($kriteria['id_kriteria'] ?? 0);
?>
<style>
.kriteria-page{color:#263445;font-size:12px;max-width:1200px;margin:0 auto;padding-bottom:24px}
.kriteria-back{display:inline-flex;align-items:center;gap:7px;color:#526174;text-decoration:none;font-size:11px;margin:0 0 12px;padding:4px 0}
.kriteria-back:hover{color:#2454d7;text-decoration:none}
.kriteria-title-row{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:17px}
.kriteria-title-row h4{font-size:20px;font-weight:700;color:#202b3b;margin:0 0 4px}
.kriteria-title-row p{font-size:10px;color:#7b8794;margin:0}
.kriteria-context-badge{background:#e6efff;color:#2454d7;border-radius:14px;padding:6px 10px;font-size:9px;font-weight:600;white-space:nowrap}
.kriteria-card{background:#fff;border:1px solid #dce4ef;border-radius:9px;margin-bottom:13px;padding:14px 15px}
.kriteria-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:13px}
.kriteria-card-head .heading{display:flex;align-items:center;gap:8px;font-weight:700;color:#27364a;font-size:11px}
.kriteria-card-head .heading i{color:#2454d7}
.kriteria-card-head small{font-size:9px;color:#7b8794}
.kriteria-meta{font-size:9px;color:#596779;background:#f5f7fb;border:1px solid #e2e8f0;padding:4px 8px;border-radius:12px}
.kriteria-grid{display:grid;grid-template-columns:1.15fr 1.15fr 1.15fr;gap:10px 12px}
.kriteria-field label{display:block;font-size:9px;font-weight:600;color:#354256;margin-bottom:4px}
.kriteria-field label .required{color:#dc3545}
.kriteria-field .form-control{height:32px;border:1px solid #d6deea;border-radius:6px;font-size:10px;color:#344054;box-shadow:none;padding:6px 9px}
.kriteria-field .form-control:focus{border-color:#8ba7ed;box-shadow:0 0 0 2px rgba(36,84,215,.08)}
.kriteria-field .form-control[readonly],.kriteria-field .form-control:disabled{background:#f8fafc;color:#596579}
.kriteria-field.full{grid-column:1/-1}
.kriteria-field textarea.form-control{height:auto;min-height:44px;resize:vertical}
.kriteria-hint{font-size:8px;color:#8792a2;margin-top:3px}
.kriteria-level-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:11px}
.kriteria-level-head .title{display:flex;align-items:center;gap:8px;font-size:11px;font-weight:700}
.kriteria-level-head .title i{color:#2454d7}
.kriteria-level-head small{font-size:9px;color:#7b8794}
.kriteria-level-list{display:grid;gap:9px}
.kriteria-level{border:1px solid #dce4ef;border-radius:7px;overflow:hidden;background:#fff}
.kriteria-level-top{min-height:32px;padding:5px 9px;display:flex;align-items:center;justify-content:space-between;gap:10px;background:#fbfcfe;border-bottom:1px solid #e7edf4}
.kriteria-level-label{font-size:9px;font-weight:700;border-radius:12px;padding:3px 8px}
.kriteria-level-label.green{background:#e2f7e9;color:#25834d}.kriteria-level-label.blue{background:#e2efff;color:#2867b2}.kriteria-level-label.yellow{background:#fff3d6;color:#9a6b0c}.kriteria-level-label.red{background:#fde8e8;color:#b33d3d}
.kriteria-level-tools{display:flex;align-items:center;gap:5px}
.kriteria-score{font-size:9px;color:#344054;background:#f0f3f7;border-radius:10px;padding:3px 7px;white-space:nowrap}
.kriteria-icon{width:22px;height:22px;border:0;border-radius:5px;background:#e4ebff;color:#2454d7;font-size:9px}
.kriteria-icon.danger{background:#fde7e7;color:#c43d3d}
.kriteria-level-body{padding:8px 9px}
.kriteria-level-body textarea{border:0;box-shadow:none;resize:vertical;min-height:32px;font-size:10px;padding:2px;color:#344054}
.kriteria-level-body textarea:focus{box-shadow:none;border:0}
.kriteria-score-editor{display:none;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:7px}
.kriteria-score-editor.open{display:grid}
.kriteria-score-editor label{display:block;font-size:8px;color:#657184;margin-bottom:3px}
.kriteria-score-editor input{height:27px;font-size:9px;border:1px solid #d6deea;border-radius:5px}
.kriteria-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:15px}
.kriteria-actions .btn{font-size:10px;padding:7px 13px;border-radius:6px}
.kriteria-actions .btn-primary{background:#2454d7;border-color:#2454d7}
@media(max-width:767px){.kriteria-title-row{flex-direction:column}.kriteria-grid{grid-template-columns:1fr}.kriteria-field.full{grid-column:auto}.kriteria-level-head{align-items:flex-start;flex-direction:column}}
</style>

<div class="container-fluid kriteria-page">
    <a class="kriteria-back" href="<?= site_url('Kaprodi/rubrik') ?>"><i class="fas fa-arrow-left"></i> Kembali ke Detail Rubrik Penilaian</a>

    <div class="kriteria-title-row">
        <div>
            <h4><?= $isEdit ? 'Tambah / Edit Kriteria Penilaian' : 'Tambah Kriteria Penilaian' ?></h4>
            <p>Kelola butir penilaian berdasarkan jalur Tugas Akhir, lembar penilai, CPL, cakupan, bobot, dan indikator.</p>
        </div>
        <span class="kriteria-context-badge"><?= esc($namaKelompok) ?> · Bobot <?= esc($bobotKelompok) ?>%</span>
    </div>

    <form id="formKriteriaRubrik">
        <?= csrf_field() ?>
        <input type="hidden" name="id_kelompok" value="<?= $idKelompok ?>">
        <input type="hidden" name="id_versi" value="<?= $idVersi ?>">

        <section class="kriteria-card">
            <div class="kriteria-card-head">
                <div class="heading"><i class="fas fa-sliders-h"></i> Informasi Kriteria</div>
                <span class="kriteria-meta">Butir Rubrik: <?= $isEdit ? esc($kodeKriteria) : 'Butir baru' ?></span>
            </div>
            <div class="kriteria-grid">
                <div class="kriteria-field">
                    <label>Jalur Tugas Akhir <span class="required">*</span></label>
                    <input class="form-control" type="text" value="Jenis tugas akhir mengikuti kelompok rubrik" readonly>
                </div>
                <div class="kriteria-field">
                    <label>Lembar Penilai <span class="required">*</span></label>
                    <input class="form-control" type="text" value="<?= esc($namaKelompok) ?>" readonly>
                </div>
                <div class="kriteria-field">
                    <label>No. Kriteria <span class="required">*</span></label>
                    <input class="form-control" type="text" name="kode_kriteria" id="kode_kriteria" maxlength="30" value="<?= esc($kodeKriteria, 'attr') ?>" placeholder="Contoh: 1" required>
                </div>
                <div class="kriteria-field">
                    <label>CPL <span class="required">*</span></label>
                    <input class="form-control" type="text" value="Diatur melalui data CPL" readonly>
                </div>
                <div class="kriteria-field">
                    <label>Bobot (%) <span class="required">*</span></label>
                    <input class="form-control" type="text" value="Bobot kelompok <?= esc($bobotKelompok) ?>%" readonly>
                </div>
                <div class="kriteria-field full">
                    <label>Cakupan / Nama Kriteria <span class="required">*</span></label>
                    <textarea class="form-control" name="nama_kriteria" id="nama_kriteria" maxlength="150" rows="2" placeholder="Tuliskan cakupan kemampuan yang dinilai" required><?= esc($namaKriteria) ?></textarea>
                    <div class="kriteria-hint">Nama/cakupan kriteria akan disimpan ke data kriteria yang sudah digunakan aplikasi.</div>
                </div>
            </div>
        </section>

        <section class="kriteria-card">
            <div class="kriteria-level-head">
                <div class="title"><i class="fas fa-clipboard-check"></i> Indikator Penilaian</div>
                <small>Klik ikon pensil untuk mengubah rentang nilai atau tempat sampah untuk menghapus deskripsi.</small>
            </div>
            <div class="d-flex justify-content-end mb-2">
                <span class="kriteria-meta">Tingkat capaian mengikuti pengaturan rubrik</span>
            </div>
            <div class="kriteria-level-list" id="kriteriaLevelList">
                <?php foreach (($tingkat ?? []) as $index => $level): ?>
                    <?php
                        $idTingkat = (int) ($level['id_tingkat'] ?? 0);
                        $min = $level['skor_min'] ?? '';
                        $max = $level['skor_max'] ?? '';
                        $namaLevel = $level['nama_tingkat'] ?? 'Tingkat ' . ($index + 1);
                        $deskripsiLevel = $deskripsi[$idTingkat] ?? '';
                        $warnaLevel = ['green', 'blue', 'yellow', 'red'][$index % 4];
                    ?>
                    <div class="kriteria-level" data-id-tingkat="<?= $idTingkat ?>">
                        <div class="kriteria-level-top">
                            <span class="kriteria-level-label <?= $warnaLevel ?>"><?= esc($namaLevel) ?></span>
                            <div class="kriteria-level-tools">
                                <span class="kriteria-score"><?= esc($min) ?>-<?= esc($max) ?></span>
                                <button class="kriteria-icon btn-edit-score" type="button" title="Ubah rentang"><i class="fas fa-pen"></i></button>
                                <button class="kriteria-icon danger btn-clear-description" type="button" title="Kosongkan deskripsi"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                        <div class="kriteria-level-body">
                            <div class="kriteria-score-editor">
                                <div><label>Skor Minimum</label><input class="form-control score-min" type="number" min="0" max="100" step="0.01" name="tingkat[<?= $idTingkat ?>][skor_min]" value="<?= esc($min, 'attr') ?>"></div>
                                <div><label>Skor Maksimum</label><input class="form-control score-max" type="number" min="0" max="100" step="0.01" name="tingkat[<?= $idTingkat ?>][skor_max]" value="<?= esc($max, 'attr') ?>"></div>
                            </div>
                            <textarea class="form-control w-100 description-level" name="deskripsi[<?= $idTingkat ?>]" rows="2" maxlength="1000" placeholder="Tuliskan indikator untuk tingkat <?= esc($namaLevel, 'attr') ?>..."><?= esc($deskripsiLevel) ?></textarea>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (empty($tingkat)): ?>
                <div class="alert alert-warning mb-0">Tingkat capaian untuk rubrik ini belum tersedia. Atur tingkat capaian terlebih dahulu.</div>
            <?php endif; ?>
        </section>

        <div class="kriteria-actions">
            <a href="<?= site_url('Kaprodi/rubrik') ?>" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-primary" id="btnSimpanKriteria"><i class="fas fa-save mr-1"></i> Simpan Kriteria</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formKriteriaRubrik');
    const saveButton = document.getElementById('btnSimpanKriteria');
    const idKriteria = <?= $idKriteria ?>;
    const modeEdit = <?= $isEdit ? 'true' : 'false' ?>;
    const idVersi = <?= $idVersi ?>;

    document.querySelectorAll('.btn-edit-score').forEach(function (button) {
        button.addEventListener('click', function () {
            const editor = this.closest('.kriteria-level').querySelector('.kriteria-score-editor');
            editor.classList.toggle('open');
            this.innerHTML = editor.classList.contains('open') ? '<i class="fas fa-check"></i>' : '<i class="fas fa-pen"></i>';
        });
    });
    document.querySelectorAll('.btn-clear-description').forEach(function (button) {
        button.addEventListener('click', function () {
            const textarea = this.closest('.kriteria-level').querySelector('.description-level');
            if (confirm('Kosongkan deskripsi indikator pada tingkat ini?')) textarea.value = '';
        });
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (!form.reportValidity()) return;
        const levels = Array.from(document.querySelectorAll('.kriteria-level'));
        if (levels.length !== 4) {
            alert('Rubrik harus memiliki empat tingkat capaian sebelum kriteria disimpan.');
            return;
        }
        for (const level of levels) {
            const min = level.querySelector('.score-min').value;
            const max = level.querySelector('.score-max').value;
            if ((min === '') !== (max === '') || (min !== '' && Number(min) > Number(max))) {
                alert('Rentang skor minimum dan maksimum tidak valid.');
                return;
            }
        }

        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
        const formData = new FormData(form);
        try {
            const tingkatResponse = await fetch('<?= base_url('api/kaprodi/rubrik/tingkat') ?>', {
                method: 'POST', body: formData, headers: {'X-Requested-With':'XMLHttpRequest'}
            });
            const tingkatResult = await tingkatResponse.json();
            if (!tingkatResponse.ok || tingkatResult.status !== 'success') throw new Error(tingkatResult.message || 'Gagal menyimpan rentang indikator.');

            const url = modeEdit
                ? '<?= base_url('api/kaprodi/rubrik/kriteria') ?>/' + idKriteria
                : '<?= base_url('api/kaprodi/rubrik/kriteria') ?>';
            const kriteriaResponse = await fetch(url, {
                method: 'POST', body: formData, headers: {'X-Requested-With':'XMLHttpRequest'}
            });
            const kriteriaResult = await kriteriaResponse.json();
            if (!kriteriaResponse.ok || kriteriaResult.status !== 'success') throw new Error(kriteriaResult.message || 'Gagal menyimpan kriteria.');

            alert(kriteriaResult.message || 'Kriteria berhasil disimpan.');
            window.location.href = '<?= site_url('Kaprodi/rubrik') ?>';
        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat menyimpan kriteria.');
            saveButton.disabled = false;
            saveButton.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Kriteria';
        }
    });
});
</script>
<?= $this->endSection(); ?>