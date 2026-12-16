<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

<style>
.kriteria-page { color:#263445; font-size:13px; }
.kriteria-back { display:inline-flex; align-items:center; gap:7px; padding:7px 13px; border:1px solid #b9c9f4; border-radius:6px; background:#fff; color:#2454d7; font-size:12px; text-decoration:none; }
.kriteria-title { margin:17px 0 3px; color:#252b36; font-size:21px; font-weight:700; }
.kriteria-subtitle { margin:0 0 17px; color:#7b8794; font-size:11px; }
.kriteria-card { margin-bottom:13px; border:1px solid #d5dfed; border-radius:9px; background:#fff; overflow:hidden; }
.kriteria-card-head { display:flex; align-items:center; gap:8px; padding:14px 17px 8px; font-size:12px; font-weight:700; }
.kriteria-card-head i { color:#2454d7; }
.kriteria-card-body { padding:5px 17px 16px; }
.kriteria-card label { display:block; margin-bottom:5px; color:#343b49; font-size:11px; font-weight:600; }
.kriteria-card .form-control { min-height:34px; border:1px solid #cfd9e8; border-radius:6px; font-size:12px; box-shadow:none; }
.kriteria-card .form-control:focus { border-color:#8ba7ed; box-shadow:0 0 0 2px rgba(36,84,215,.10); }
.kriteria-card textarea.form-control { min-height:95px; resize:vertical; }
.kriteria-level { border:1px solid #dce3ed; border-radius:7px; margin-bottom:10px; overflow:hidden; }
.kriteria-level-head { padding:9px 12px; background:#f5f7fb; font-size:12px; font-weight:700; }
.kriteria-level-body { padding:11px 12px; }
.kriteria-footer { display:flex; justify-content:space-between; gap:10px; margin-top:14px; }
.kriteria-footer .btn { min-width:85px; font-size:12px; }
@media(max-width:767px) { .kriteria-card-body { padding-left:12px; padding-right:12px; } }
</style>

<div class="container-fluid kriteria-page">
    <a href="<?= base_url('Kaprodi/rubrik') ?>" class="kriteria-back">
        <i class="fas fa-arrow-left"></i> Kembali ke Rubrik
    </a>

    <h4 class="kriteria-title">
        <?= !empty($modeEdit) ? 'Edit Kriteria Penilaian' : 'Tambah Kriteria Penilaian' ?>
    </h4>
    <p class="kriteria-subtitle">
        Isi informasi kriteria dan penjelasan untuk setiap tingkat capaian penilaian.
    </p>

    <div class="kriteria-card">
        <div class="kriteria-card-head">
            <i class="fas fa-info-circle"></i> Informasi Kelompok Penilaian
        </div>
        <div class="kriteria-card-body">
            <div class="form-row">
                <div class="form-group col-md-6 mb-0">
                    <label>Kelompok Penilaian</label>
                    <input type="text" class="form-control" value="<?= esc($kelompok['nama_kelompok']) ?>" readonly>
                </div>
                <div class="form-group col-md-6 mb-0">
                    <label>Bobot Kelompok</label>
                    <input type="text" class="form-control" value="<?= esc(number_format((float) $kelompok['bobot'], 2, ',', '.') . '%') ?>" readonly>
                </div>
            </div>
        </div>
    </div>

    <form id="formKriteriaRubrik">
        <?= csrf_field() ?>
        <input type="hidden" name="id_kelompok" value="<?= esc($kelompok['id_kelompok'], 'attr') ?>">

        <div class="kriteria-card">
            <div class="kriteria-card-head">
                <i class="fas fa-clipboard-list"></i> Informasi Kriteria
            </div>
            <div class="kriteria-card-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="kode_kriteria">Kode Kriteria <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="kode_kriteria" name="kode_kriteria"
                               maxlength="30" placeholder="Contoh: 1.1" required
                               value="<?= esc($kriteria['kode_kriteria'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-8">
                        <label for="nama_kriteria">Nama Kriteria <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_kriteria" name="nama_kriteria"
                               maxlength="255" placeholder="Contoh: Kesesuaian topik dengan bidang penelitian" required
                               value="<?= esc($kriteria['nama_kriteria'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="kriteria-card">
            <div class="kriteria-card-head">
                <i class="fas fa-layer-group"></i> Tingkat Capaian dan Penjelasan
            </div>
            <div class="kriteria-card-body">
                <?php if (empty($tingkat)): ?>
                    <div class="alert alert-warning mb-0">
                        Tingkat capaian belum tersedia. Kembali ke halaman rubrik dan pastikan versi rubrik memiliki empat tingkat capaian.
                    </div>
                <?php else: ?>
                    <?php
                    $levelColors = ['#d9f2e3', '#dceafa', '#fff0cf', '#f9dddd'];
                    $levelTextColors = ['#236a45', '#285c94', '#8b6418', '#a53d3d'];
                    ?>
                    <?php foreach ($tingkat as $i => $itemTingkat): ?>
                        <div class="kriteria-level">
                            <div class="kriteria-level-head" style="background:<?= $levelColors[$i % 4] ?>;color:<?= $levelTextColors[$i % 4] ?>">
                                <?= esc($itemTingkat['nama_tingkat']) ?>
                                <?php if ($itemTingkat['skor_min'] !== null && $itemTingkat['skor_max'] !== null): ?>
                                    <span class="font-weight-normal ml-2">
                                        (<?= esc($itemTingkat['skor_min']) ?>–<?= esc($itemTingkat['skor_max']) ?>)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="kriteria-level-body">
                                <label for="deskripsi_<?= esc($itemTingkat['id_tingkat'], 'attr') ?>">
                                    Penjelasan untuk tingkat <?= esc($itemTingkat['nama_tingkat']) ?>
                                </label>
                                <textarea
                                    class="form-control"
                                    id="deskripsi_<?= esc($itemTingkat['id_tingkat'], 'attr') ?>"
                                    name="deskripsi[<?= esc($itemTingkat['id_tingkat'], 'attr') ?>]"
                                    rows="3"
                                    placeholder="Jelaskan indikator atau hasil yang harus ditunjukkan mahasiswa pada tingkat ini..."
                                    required><?= esc($deskripsi[$itemTingkat['id_tingkat']] ?? '') ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="kriteria-footer">
            <a href="<?= base_url('Kaprodi/rubrik') ?>" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-primary" id="btnSimpanKriteria" <?= empty($tingkat) ? 'disabled' : '' ?>>
                <i class="fas fa-save mr-1"></i>
                <?= !empty($modeEdit) ? 'Simpan Perubahan' : 'Simpan Kriteria' ?>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formKriteriaRubrik');
    const button = document.getElementById('btnSimpanKriteria');
    if (!form || !button) return;

    const isEdit = <?= !empty($modeEdit) ? 'true' : 'false' ?>;
    const idKriteria = <?= !empty($kriteria['id_kriteria']) ? (int) $kriteria['id_kriteria'] : 'null' ?>;
    const endpoint = isEdit
        ? '<?= base_url('api/kaprodi/rubrik/kriteria') ?>/' + idKriteria
        : '<?= base_url('api/kaprodi/rubrik/kriteria') ?>';

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!form.reportValidity()) return;

        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Kriteria gagal disimpan.');
            }

            alert(result.message || 'Kriteria berhasil disimpan.');
            window.location.href = '<?= base_url('Kaprodi/rubrik') ?>';
        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat menyimpan kriteria.');
            button.disabled = false;
            button.innerHTML = isEdit
                ? '<i class="fas fa-save mr-1"></i> Simpan Perubahan'
                : '<i class="fas fa-save mr-1"></i> Simpan Kriteria';
        }
    });
});
</script>

<?= $this->endSection(); ?>