<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>
<?php
/** @var array $rubrikData */
?>

<style>
.rubrik-page { color:#263445; font-size:13px; }
.rubrik-heading { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
.rubrik-heading h4 { font-size:22px; font-weight:700; margin:0 0 5px; }
.rubrik-heading p { color:#7b8794; margin:0; }
.rubrik-tabs { display:flex; gap:6px; padding:4px; border:1px solid #dce3ed; border-radius:7px; margin-bottom:20px; }
.rubrik-tabs button { flex:1; border:0; background:transparent; padding:9px; border-radius:5px; color:#526174; font-weight:600; }
.rubrik-tabs button.active { background:#142e50; color:white; }
.rubrik-section { border:1px solid #dce3ed; border-radius:8px; overflow:hidden; margin-bottom:20px; background:white; }
.rubrik-section-head { display:flex; justify-content:space-between; align-items:center; padding:11px 12px; background:#edf3fb; border-bottom:1px solid #dce3ed; gap:10px; flex-wrap:wrap; }
.rubrik-section-title { display:flex; align-items:center; gap:8px; font-weight:700; }
.rubrik-section-title .number { color:#526174; }
.rubrik-weight { color:#245b9a; background:#dceafa; border-radius:12px; padding:3px 8px; font-size:11px; }
.rubrik-actions { display:flex; gap:5px; flex-wrap:wrap; }
.rubrik-actions button { font-size:11px; padding:4px 8px; border:1px solid #cbd7e6; background:white; border-radius:4px; color:#315b8b; }
.rubrik-actions .delete { color:#c44d4d; border-color:#efcccc; }
.rubrik-table-wrap { overflow-x:auto; }
.rubrik-table { width:100%; border-collapse:collapse; min-width:850px; font-size:11px; }
.rubrik-table th, .rubrik-table td { border:1px solid #dce3e9; padding:8px 7px; vertical-align:top; }
.rubrik-table thead th { text-align:center; font-weight:700; }
.rubrik-table .th-neutral { background:#f7f9fc; }
.rubrik-table .th-green { background:#d9f2e3; color:#236a45; }
.rubrik-table .th-blue { background:#dceafa; color:#285c94; }
.rubrik-table .th-yellow { background:#fff0cf; color:#8b6418; }
.rubrik-table .th-red { background:#f9dddd; color:#a53d3d; }
.rubrik-table td:first-child, .rubrik-table td:last-child { text-align:center; }
.rubrik-table td:nth-child(2) { font-weight:600; min-width:130px; }
.rubrik-table td:nth-child(n+3):nth-child(-n+6) { min-width:145px; line-height:1.5; }
.rubrik-table .action-cell { min-width:60px; }
.row-action { border:0; border-radius:4px; padding:4px 6px; margin:1px; background:#fff0cf; color:#9a701c; }
.row-action.delete { background:#f9dddd; color:#b44444; }
.rubrik-summary { display:grid; grid-template-columns:1fr 1.5fr; gap:14px; margin-top:22px; }
.summary-card { border:1px solid #dce3ed; border-radius:8px; background:white; padding:13px; }
.summary-card h6 { font-weight:700; font-size:13px; margin-bottom:12px; }
.summary-table { width:100%; font-size:11px; border-collapse:collapse; }
.summary-table th, .summary-table td { border:1px solid #e0e5ec; padding:7px; text-align:center; }
.summary-table th { background:#f4f7fb; }
.summary-table .total-row { background:#eaf2fc; font-weight:700; }
.summary-table .pass { color:#218653; font-weight:600; }
.summary-table .fail { color:#c34a4a; font-weight:600; }
.rubrik-add { background:#edf3fb; color:#245b9a; border:1px dashed #9bb5d4; border-radius:5px; padding:7px 10px; font-size:11px; }
@media(max-width:768px) {
 .rubrik-summary { grid-template-columns:1fr; }
 .rubrik-heading { align-items:flex-start; flex-direction:column; }
}

/* Form tambah rubrik — diselaraskan dengan desain referensi */

.kelompok-rubrik-baru-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:18px; }
.kelompok-rubrik-baru-head h4 { margin:0 0 5px; font-size:21px; font-weight:700; }
.kelompok-rubrik-baru-head p { margin:0; color:#7b8794; font-size:12px; }
.kelompok-rubrik-baru-card { background:#fff; border:1px solid #dce3ed; border-radius:9px; padding:22px; }
.kelompok-rubrik-baru-card label { display:block; margin-bottom:7px; font-weight:600; color:#34465b; }
.kelompok-rubrik-baru-card .form-control { min-height:40px; border:1px solid #cfd9e5; border-radius:6px; }
.kelompok-rubrik-baru-actions { display:flex; justify-content:flex-end; gap:9px; margin-top:22px; padding-top:16px; border-top:1px solid #edf0f4; }
.rubrik-create-page { display:none; color:#263445; }
.rubrik-create-back { display:inline-flex; align-items:center; gap:7px; padding:6px 13px; border:1px solid #b9c9f4; border-radius:6px; background:#fff; color:#2454d7; font-size:12px; }
.rubrik-create-title { margin:17px 0 3px; color:#252b36; font-size:21px; font-weight:700; }
.rubrik-create-subtitle { margin:0 0 17px; color:#7b8794; font-size:11px; }
.rubrik-create-card { margin-bottom:12px; border:1px solid #d5dfed; border-radius:9px; background:#fff; overflow:hidden; }
.rubrik-create-card-head { display:flex; align-items:center; gap:8px; padding:14px 17px 8px; font-size:12px; font-weight:700; color:#252b36; }
.rubrik-create-card-head i { color:#2454d7; font-size:13px; }
.rubrik-create-card-body { padding:4px 17px 15px; }
.rubrik-create-card label { display:block; margin-bottom:5px; color:#343b49; font-size:10px; font-weight:600; }
.rubrik-create-card .form-control { min-height:30px; border:1px solid #cfd9e8; border-radius:6px; font-size:11px; box-shadow:none; }
.rubrik-create-card .form-control:focus { border-color:#8ba7ed; box-shadow:0 0 0 2px rgba(36,84,215,.10); }
.rubrik-create-card textarea.form-control { min-height:58px; resize:vertical; }
.rubrik-create-help { display:block; margin-top:4px; color:#8993a3; font-size:9px; }
.rubrik-create-section-head { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:13px 17px 8px; }
.rubrik-create-section-head .heading { display:flex; align-items:center; gap:8px; font-size:12px; font-weight:700; }
.rubrik-create-section-head .heading i { color:#2454d7; }
.rubrik-create-section-head p { margin:2px 0 0 21px; color:#7b8794; font-size:9px; }
.rubrik-create-add { border:0; border-radius:6px; padding:6px 12px; background:#2454d7; color:white; font-size:10px; font-weight:600; }
.rubrik-create-table-wrap { padding:0 17px 15px; overflow-x:auto; }
.rubrik-create-table { width:100%; border-collapse:collapse; font-size:10px; }
.rubrik-create-table th,.rubrik-create-table td { padding:6px 9px; border:1px solid #dce3ed; vertical-align:middle; }
.rubrik-create-table th { background:#f5f7fb; font-weight:700; }
.rubrik-create-table td input { width:100%; min-width:70px; height:24px; padding:3px 7px; border:1px solid #d2dbe8; border-radius:5px; font-size:10px; }
.rubrik-create-table .weight-input { max-width:70px; text-align:center; }
.rubrik-create-icon-btn { width:22px; height:22px; border:0; border-radius:5px; background:#fff1c9; color:#9a701c; }
.rubrik-create-icon-btn.delete { margin-left:4px; background:#fce1e1; color:#b44444; }
.rubrik-create-total { background:#f3f7fc; font-weight:700; }
.rubrik-create-total-pill { display:inline-block; min-width:53px; padding:3px 8px; border-radius:20px; background:#dcf7e7; color:#187849; text-align:center; font-size:9px; }
.rubrik-create-total-pill.invalid { background:#fde4e4; color:#b42318; }
.rubrik-create-footer { display:flex; justify-content:space-between; align-items:center; margin-top:13px; }
.rubrik-create-footer .btn { min-width:60px; padding:5px 13px; border-radius:6px; font-size:10px; }
.rubrik-create-footer .btn-primary { background:#2454d7; border-color:#2454d7; }
@media(max-width:767px) { .rubrik-create-card-body { padding-left:12px; padding-right:12px; } .rubrik-create-section-head { align-items:flex-start; flex-direction:column; } }
.rubrik-actions .btn-tambah-kriteria {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 8px;
    border: 1px solid #2454d7;
    border-radius: 4px;
    background: #2454d7;
    color: #fff;
    font-size: 11px;
    text-decoration: none;
}

.rubrik-actions .btn-tambah-kriteria:hover {
    background: #1945bd;
    color: #fff;
}

/* Halaman penuh Tambah Kelompok */
#halamanTambahKelompok { display:none; max-width:900px; margin:0 auto 24px; }
.kelompok-page-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:18px; }
.kelompok-page-head h4 { font-size:21px; font-weight:700; margin:0 0 5px; color:#263445; }
.kelompok-page-head p { color:#7b8794; margin:0; }
.kelompok-form-card { background:#fff; border:1px solid #dce3ed; border-radius:9px; padding:22px; box-shadow:0 2px 8px rgba(30,55,85,.04); }
.kelompok-form-card .form-label { display:block; font-weight:600; color:#34465b; margin-bottom:7px; }
.kelompok-form-card .form-control { min-height:42px; border:1px solid #cfd9e5; border-radius:6px; }
.kelompok-form-actions { display:flex; justify-content:flex-end; gap:9px; margin-top:22px; padding-top:16px; border-top:1px solid #edf0f4; }
@media(max-width:576px) { .kelompok-form-card { padding:16px; } .kelompok-page-head { flex-direction:column; } }




/* ===== Penyesuaian lanjutan ukuran font tabel agar lebih nyaman dibaca ===== */
.rubrik-page .rubric-design-group .rubrik-section-title {
    font-size: 13px;
}
.rubrik-page .rubric-design-group .rubrik-actions button,
.rubrik-page .rubric-design-group .rubrik-actions .btn-tambah-kriteria {
    font-size: 11px;
    padding: 6px 9px;
}
.rubrik-page .rubric-design-table {
    min-width: 980px;
    font-size: 12px;
}
.rubrik-page .rubric-design-table th,
.rubrik-page .rubric-design-table td {
    font-size: 12px;
    line-height: 1.55;
    padding: 9px 9px;
}
.rubrik-page .rubric-design-table thead th {
    font-size: 12px;
    line-height: 1.45;
}
.rubrik-page .rubric-design-table .cpl-chip {
    font-size: 11px;
    padding: 3px 8px;
}
.rubrik-page .rubric-design-table td small {
    font-size: 11px;
    line-height: 1.45;
}
.rubrik-page .rubrik-score-range {
    font-size: 11px;
    padding: 3px 7px;
}
.rubrik-page .rubric-design-table .rubrik-empty-row td {
    font-size: 12px;
    padding: 17px 11px;
}
.rubrik-page .summary-card h6 {
    font-size: 13px;
}
.rubrik-page .summary-table {
    font-size: 11.5px;
}
.rubrik-page .summary-table th,
.rubrik-page .summary-table td {
    font-size: 11.5px;
    line-height: 1.45;
    padding: 8px 7px;
}
.rubrik-page #formKonversi .summary-table input,
.rubrik-page #formKonversi .summary-table select {
    font-size: 11.5px;
}
.rubrik-page #formKonversi .btn {
    font-size: 11px;
}
@media (max-width: 767px) {
    .rubrik-page .rubric-design-table th,
    .rubrik-page .rubric-design-table td {
        padding: 8px 8px;
    }
}


</style>

<div class="container-fluid rubrik-page">

    <div class="rubrik-heading">
        <div>
            <h4>Detail Rubrik Penilaian</h4>
            <p>Kelola rubrik, kelompok penilaian, kriteria, dan tingkat capaian penilaian.</p>
        </div>
        <?php $adaJenisBelumPunyaRubrik = false; ?>
        <?php foreach ($rubrikData as $itemCekRubrik): ?>
            <?php if (empty($itemCekRubrik['id_rubrik'])): $adaJenisBelumPunyaRubrik = true; break; endif; ?>
        <?php endforeach; ?>
        <?php if ($adaJenisBelumPunyaRubrik): ?>
            <button type="button" class="btn btn-primary btn-sm" id="btnBukaFormRubrik">
                <i class="fas fa-plus mr-1"></i> Tambah Rubrik
            </button>
        <?php endif; ?>
    </div>

    <!-- FORM TAMBAH RUBRIK: tampilan mengikuti desain referensi -->
    <div class="rubrik-create-page" id="halamanTambahRubrik">
        <button type="button" class="rubrik-create-back" id="btnKembaliRubrik">
            <i class="fas fa-arrow-left"></i> Kembali
        </button>
        <h4 class="rubrik-create-title">Tambahkan Rubrik Jenis Tugas Akhir</h4>
        <p class="rubrik-create-subtitle">Buat rubrik penilaian untuk salah satu jenis tugas akhir.</p>

        <form id="formTambahRubrik">
            <?= csrf_field() ?>
            <div class="rubrik-create-card">
                <div class="rubrik-create-card-head">
                    <i class="fas fa-info-circle"></i><span>Informasi Rubrik</span>
                </div>
                <div class="rubrik-create-card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                            <label for="rubrikJenisTA">Jenis Tugas Akhir <span class="text-danger">*</span></label>
                            <select class="form-control" id="rubrikJenisTA" name="id_jenis_tugas_akhir" required>
                                <option value="">Pilih jenis tugas akhir</option>
                                <?php foreach ($rubrikData as $idJenis => $itemRubrik): ?>
                                    <?php if (empty($itemRubrik['id_rubrik'])): ?>
                                        <option value="<?= esc($idJenis, 'attr') ?>"><?= esc($itemRubrik['nama_jenis_tugas_akhir']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label for="rubrikNama">Nama Rubrik <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rubrikNama" name="nama_rubrik" maxlength="100" placeholder="Contoh: Rubrik Penilaian Skripsi" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="rubrikDeskripsi">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="rubrikDeskripsi" name="deskripsi" maxlength="250" rows="3" placeholder="Contoh: Rubrik untuk menilai skripsi mahasiswa."></textarea>
                        <div class="d-flex justify-content-end"><small class="rubrik-create-help"><span id="rubrikDeskripsiCount">0</span>/250</small></div>
                    </div>
                </div>
            </div>

            <div class="rubrik-create-card">
                <div class="rubrik-create-section-head">
                    <div>
                        <div class="heading"><i class="fas fa-layer-group"></i><span>Kelompok Penilaian</span></div>
                        <p>Tentukan kelompok penilaian dan bobotnya. Total bobot harus 100%.</p>
                    </div>
                    <button type="button" class="rubrik-create-add" id="btnTambahBarisKelompok">
                        <i class="fas fa-plus mr-1"></i> Tambah Kelompok
                    </button>
                </div>
                <div class="rubrik-create-table-wrap">
                    <table class="rubrik-create-table">
                        <thead>
                            <tr>
                                <th style="width:7%">No.</th>
                                <th>Nama Kelompok Penilaian</th>
                                <th style="width:20%">Bobot</th>
                                <th style="width:13%; text-align:center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="rubrikKelompokBody">
                            <tr class="rubrik-kelompok-row">
                                <td class="rubrik-row-number">1.</td>
                                <td><input type="text" name="kelompok[0][nama_kelompok]" placeholder="Contoh: Teknik dan Sistematika Penulisan" required></td>
                                <td><div class="d-flex align-items-center"><input class="weight-input rubrik-weight-input" type="number" name="kelompok[0][bobot]" min="0" max="100" step="0.01" value="20" required><span class="ml-1">%</span></div></td>
                                <td class="text-center"><button type="button" class="rubrik-create-icon-btn btn-edit-baris" title="Edit nama"><i class="fas fa-pen"></i></button><button type="button" class="rubrik-create-icon-btn delete btn-hapus-baris" title="Hapus"><i class="fas fa-trash"></i></button></td>
                            </tr>
                            <tr class="rubrik-kelompok-row">
                                <td class="rubrik-row-number">2.</td>
                                <td><input type="text" name="kelompok[1][nama_kelompok]" placeholder="Contoh: Isi Tulisan" required></td>
                                <td><div class="d-flex align-items-center"><input class="weight-input rubrik-weight-input" type="number" name="kelompok[1][bobot]" min="0" max="100" step="0.01" value="25" required><span class="ml-1">%</span></div></td>
                                <td class="text-center"><button type="button" class="rubrik-create-icon-btn btn-edit-baris" title="Edit nama"><i class="fas fa-pen"></i></button><button type="button" class="rubrik-create-icon-btn delete btn-hapus-baris" title="Hapus"><i class="fas fa-trash"></i></button></td>
                            </tr>
                            <tr class="rubrik-kelompok-row">
                                <td class="rubrik-row-number">3.</td>
                                <td><input type="text" name="kelompok[2][nama_kelompok]" placeholder="Contoh: Penyajian Lisan" required></td>
                                <td><div class="d-flex align-items-center"><input class="weight-input rubrik-weight-input" type="number" name="kelompok[2][bobot]" min="0" max="100" step="0.01" value="15" required><span class="ml-1">%</span></div></td>
                                <td class="text-center"><button type="button" class="rubrik-create-icon-btn btn-edit-baris" title="Edit nama"><i class="fas fa-pen"></i></button><button type="button" class="rubrik-create-icon-btn delete btn-hapus-baris" title="Hapus"><i class="fas fa-trash"></i></button></td>
                            </tr>
                            <tr class="rubrik-kelompok-row">
                                <td class="rubrik-row-number">4.</td>
                                <td><input type="text" name="kelompok[3][nama_kelompok]" placeholder="Contoh: Tanya Jawab" required></td>
                                <td><div class="d-flex align-items-center"><input class="weight-input rubrik-weight-input" type="number" name="kelompok[3][bobot]" min="0" max="100" step="0.01" value="40" required><span class="ml-1">%</span></div></td>
                                <td class="text-center"><button type="button" class="rubrik-create-icon-btn btn-edit-baris" title="Edit nama"><i class="fas fa-pen"></i></button><button type="button" class="rubrik-create-icon-btn delete btn-hapus-baris" title="Hapus"><i class="fas fa-trash"></i></button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="rubrik-create-total">
                                <td colspan="2">Total Bobot</td>
                                <td><span class="rubrik-create-total-pill" id="rubrikTotalBobot">100% <i class="fas fa-check-circle"></i></span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="rubrik-create-footer">
                <button type="button" class="btn btn-light border" id="btnBatalTambahRubrik">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSimpanRubrik"><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </form>
        <div class="alert alert-info mt-3 mb-0" id="rubrikApiNotice" style="display:none;">
            Tampilan form dan validasi sudah siap. Penyimpanan rubrik baru memerlukan endpoint API untuk membuat rubrik/versi dan menyimpan kelompok penilaian; endpoint tersebut belum terlihat pada file view yang diberikan.
        </div>
    </div>

   

    
    <!-- HALAMAN TERPISAH: TAMBAH KELOMPOK UNTUK RUBRIK BARU -->
    <section id="halamanTambahKelompokRubrikBaru" style="display:none;">
        <div class="kelompok-rubrik-baru-head">
            <div>
                <h4><i class="fas fa-layer-group mr-2 text-primary"></i>Tambah Kelompok Penilaian</h4>
                <p>Isi nama kelompok dan bobotnya, lalu tambahkan ke rubrik baru.</p>
            </div>
            <button type="button" class="btn btn-light border" id="btnKembaliKelompokRubrikBaru">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </button>
        </div>
        <div class="kelompok-rubrik-baru-card">
            <form id="formKelompokRubrikBaru">
                <div class="form-group">
                    <label for="namaKelompokRubrikBaru">Nama Kelompok Penilaian <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="namaKelompokRubrikBaru" maxlength="150"
                        placeholder="Contoh: Teknik dan Sistematika Penulisan" required>
                </div>
                <div class="form-group mb-0">
                    <label for="bobotKelompokRubrikBaru">Bobot Penilaian (%) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="bobotKelompokRubrikBaru"
                        min="0" max="100" step="0.01" placeholder="Contoh: 20" required>
                    <small class="form-text text-muted">Total bobot seluruh kelompok harus tepat 100%.</small>
                </div>
                <div class="kelompok-rubrik-baru-actions">
                    <button type="button" class="btn btn-light border" id="btnBatalKelompokRubrikBaru">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Tambahkan Kelompok</button>
                </div>
            </form>
        </div>
    </section>

<!-- HALAMAN TAMBAH KELOMPOK -->
    <section id="halamanTambahKelompok">
        <div class="kelompok-page-head">
            <div>
                <h4><i class="fas fa-layer-group mr-2"></i>Tambah Kelompok Penilaian</h4>
                <p>Lengkapi nama kelompok dan bobot penilaian untuk rubrik yang dipilih.</p>
            </div>
            <button type="button" class="btn btn-light border" id="btnKembaliDariTambahKelompok">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </button>
        </div>
        <div class="kelompok-form-card">
            <form id="formTambahKelompok">
                <input type="hidden" name="id_versi" id="tambahKelompokIdVersi">
                <?= csrf_field() ?>
                <div class="form-group mb-4">
                    <label class="form-label" for="tambahNamaKelompok">Nama Kelompok Penilaian</label>
                    <input type="text" class="form-control" id="tambahNamaKelompok" name="nama_kelompok"
                        maxlength="150" placeholder="Contoh: Teknik dan Sistematika Penulisan" required>
                    <small class="form-text text-muted">Masukkan nama kelompok yang akan dinilai.</small>
                </div>
                <div class="form-group mb-0">
                    <label class="form-label" for="tambahBobotKelompok">Bobot Penilaian (%)</label>
                    <input type="number" class="form-control" id="tambahBobotKelompok" name="bobot"
                        min="0.01" max="100" step="0.01" placeholder="Contoh: 20" required>
                    <small class="form-text text-muted">Isi bobot dalam persen, maksimal 100%.</small>
                </div>
                <div class="kelompok-form-actions">
                    <button type="button" class="btn btn-light border" id="btnBatalTambahKelompok">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanTambahKelompok">
                        <i class="fas fa-save mr-1"></i> Simpan Kelompok
                    </button>
                </div>
            </form>
        </div>
    </section>

<!-- TAB JENIS TUGAS AKHIR -->
<div class="rubrik-tabs" role="tablist">
    <?php $nomorTab = 0; ?>

    <?php foreach ($rubrikData as $idJenis => $rubrik): ?>
        <button
            type="button"
            class="<?= $nomorTab === 0 ? 'active' : '' ?>"
            data-target="rubrik-<?= $idJenis ?>">
            <?= esc($rubrik['nama_jenis_tugas_akhir']) ?>
        </button>

        <?php $nomorTab++; ?>
    <?php endforeach; ?>
</div>

<!-- PANEL RUBRIK DINAMIS -->
<?php $nomorPanel = 0; ?>

<?php foreach ($rubrikData as $idJenis => $rubrik): ?>

<div
    class="rubrik-panel"
    id="rubrik-<?= $idJenis ?>"
    style="<?= $nomorPanel === 0 ? '' : 'display:none;' ?>">

    <?php
        $statusVersi = strtolower($rubrik['versi_aktif']['status'] ?? '');
        $idVersiRubrik = $rubrik['versi_aktif']['id_versi'] ?? '';
        $idRubrik = (int) ($rubrik['id_rubrik'] ?? 0);
    ?>

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 p-3 bg-white border rounded">
        <div class="d-flex flex-column">
            <strong><?= esc($rubrik['nama_jenis_tugas_akhir']) ?></strong>
            <small class="text-muted mt-1">
                Mode: <strong class="text-dark">
                    <?= $statusVersi === 'aktif' ? 'Aktif' : ($statusVersi === 'draft' ? 'Draft' : ($statusVersi === 'arsip' ? 'Nonaktif' : 'Belum dibuat')) ?>
                </strong>
            </small>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px">
            <?php if ($idRubrik > 0 && $statusVersi === 'draft'): ?>
                <button type="button" class="btn btn-sm btn-primary btn-aktifkan-rubrik"
                    data-id="<?= $idRubrik ?>" data-nama="<?= esc($rubrik['nama_jenis_tugas_akhir'], 'attr') ?>" data-status="draft">
                    <i class="fas fa-power-off mr-1"></i> Aktifkan Rubrik
                </button>
            <?php elseif ($idRubrik > 0 && $statusVersi === 'aktif'): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-nonaktifkan-rubrik"
                    data-id="<?= $idRubrik ?>" data-nama="<?= esc($rubrik['nama_jenis_tugas_akhir'], 'attr') ?>" data-status="aktif">
                    <i class="fas fa-toggle-off mr-1"></i> Nonaktifkan Rubrik
                </button>
            <?php elseif ($idRubrik > 0 && $statusVersi === 'arsip'): ?>
                <button type="button" class="btn btn-sm btn-primary btn-aktifkan-rubrik"
                    data-id="<?= $idRubrik ?>" data-nama="<?= esc($rubrik['nama_jenis_tugas_akhir'], 'attr') ?>" data-status="arsip">
                    <i class="fas fa-power-off mr-1"></i> Aktifkan Kembali
                </button>
            <?php endif; ?>
        </div>
    </div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <strong>Pengaturan Tingkat Capaian</strong>
        <p class="text-muted mb-0 small">
            Atur rentang skor untuk setiap tingkat capaian.
            Pengaturan ini berlaku untuk seluruh kriteria dalam versi rubrik.
        </p>
    </div>

    <div class="card-body">

       
<?php if (!$idVersiRubrik): ?>

    <div class="alert alert-info mb-0">
        Buat rubrik terlebih dahulu untuk mengatur rentang skor.
    </div>

<?php else: ?>

    <form class="formRentangTingkat">
        <?= csrf_field() ?>

        <input type="hidden"
            name="id_versi"
            value="<?= esc($idVersiRubrik) ?>">

        <div class="row">

            <?php foreach ($rubrik['tingkat'] as $tingkat): ?>

                <div class="col-md-6 mb-3">
                    <div class="border rounded p-3 h-100">

                        <strong>
                            <?= esc($tingkat['nama_tingkat']) ?>
                        </strong>

                        <div class="row mt-2">
                            <div class="col-6">
                                <label>Skor Minimum</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    name="tingkat[<?= esc($tingkat['id_tingkat']) ?>][skor_min]"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="<?= esc($tingkat['skor_min'] ?? '') ?>"
                                    placeholder="Contoh: 85">
                            </div>

                            <div class="col-6">
                                <label>Skor Maksimum</label>
                                <input
                                    type="number"
                                    class="form-control"
                                    name="tingkat[<?= esc($tingkat['id_tingkat']) ?>][skor_max]"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="<?= esc($tingkat['skor_max'] ?? '') ?>"
                                    placeholder="Contoh: 100">
                            </div>
                        </div>

                    </div>
                </div>

            <?php endforeach; ?>

        </div>

        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save mr-1"></i>
            Simpan Rentang Skor
        </button>

    </form>

<?php endif; ?>


    </div>
</div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong>Daftar Kriteria Penilaian</strong>

        <button
            type="button"
            class="btn btn-sm btn-primary btn-tambah-kelompok"
            data-id-versi="<?= esc($rubrik['versi_aktif']['id_versi'] ?? '', 'attr') ?>"
            <?= empty($rubrik['versi_aktif']) ? 'disabled' : '' ?>>
            <i class="fas fa-plus"></i>
            Tambah Kelompok
        </button>
    </div>

    <?php if (empty($rubrik['versi'])): ?>

        <div class="alert alert-info">
            Rubrik ini belum memiliki versi penilaian.
        </div>

    <?php elseif (empty($rubrik['kelompok'])): ?>

        <div class="rubrik-section">
            <div class="p-4 text-center text-muted">
                Belum ada kelompok penilaian.
                Tambahkan kelompok untuk memulai.
            </div>
        </div>

    <?php else: ?>

        <?php foreach ($rubrik['kelompok'] as $index => $kelompok): ?>

        <div class="rubrik-section">

            <div class="rubrik-section-head">

                <div class="rubrik-section-title">
                    <span class="number"><?= $index + 1 ?>.</span>

                    <span>
                        <?= esc($kelompok['nama_kelompok']) ?>
                    </span>

                    <span class="rubrik-weight">
                        Bobot <?= number_format((float) $kelompok['bobot'], 0) ?>%
                    </span>
                </div>

                <div class="rubrik-actions">

                    <button
                        type="button"
                        class="btn-edit-kelompok"
                        data-id="<?= esc($kelompok['id_kelompok'], 'attr') ?>"
                        data-nama="<?= esc($kelompok['nama_kelompok'], 'attr') ?>"
                        data-bobot="<?= esc($kelompok['bobot'], 'attr') ?>"
                        data-toggle="modal"
                        data-target="#modalKelompok">
                        <i class="fas fa-edit"></i>
                        Edit Kelompok
                    </button>

                    <button
                        type="button"
                        class="delete btn-hapus-kelompok"
                        data-id="<?= esc($kelompok['id_kelompok'], 'attr') ?>"
                        data-nama="<?= esc($kelompok['nama_kelompok'], 'attr') ?>">
                        <i class="fas fa-trash"></i>
                        Hapus Kelompok
                    </button>

                    <a
    href="<?= site_url('Kaprodi/rubrik/kriteria/tambah/' . (int) $kelompok['id_kelompok']) ?>"
    class="btn-tambah-kriteria">
    <i class="fas fa-plus"></i>
    Tambah Kriteria
</a>

                </div>
            </div>

            <div class="rubrik-table-wrap">

                <table class="rubrik-table">

                    <thead>
                        <tr>
                            <th class="th-neutral" rowspan="2">No.</th>
                            <th class="th-neutral" rowspan="2">
                                Kriteria Penilaian
                            </th>

                            <th colspan="<?= max(count($rubrik['tingkat']), 1) ?>">
                                Tingkat Capaian dan Penjelasan
                            </th>

                            <th class="th-neutral" rowspan="2">Aksi</th>
                        </tr>

                        <tr>
                            <?php
                            $warnaTingkat = [
                                'th-green',
                                'th-blue',
                                'th-yellow',
                                'th-red'
                            ];
                            ?>

                            <?php foreach ($rubrik['tingkat'] as $i => $tingkat): ?>

                                <th class="<?= $warnaTingkat[$i % 4] ?>">
                                    <?= esc($tingkat['nama_tingkat']) ?><br>

                                    <?php if ($tingkat['skor_min'] !== null && $tingkat['skor_min'] !== '' && $tingkat['skor_max'] !== null && $tingkat['skor_max'] !== ''): ?>
                                        <?= number_format((float) $tingkat['skor_min'], 2, ',', '.') ?>
                                        -
                                        <?= number_format((float) $tingkat['skor_max'], 2, ',', '.') ?>
                                    <?php else: ?>
                                        Rentang belum diatur
                                    <?php endif; ?>
                                    <br>
                                    <?= esc($tingkat['nilai_huruf'] ?? '-') ?>
                                </th>

                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($kelompok['kriteria'])): ?>

                            <tr>
                                <td colspan="<?= count($rubrik['tingkat']) + 3 ?>"
                                    class="text-center text-muted">
                                    Belum ada kriteria penilaian.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($kelompok['kriteria'] as $kriteria): ?>

                            <tr>

                                <td>
                                    <?= esc($kriteria['kode_kriteria']) ?>
                                </td>

                                <td>
                                    <?= esc($kriteria['nama_kriteria']) ?>
                                </td>

                                <?php foreach ($rubrik['tingkat'] as $tingkat): ?>

                                    <td>
                                        <?= esc(
                                            $kriteria['deskripsi_tingkat']
                                            [$tingkat['id_tingkat']] ?? '-'
                                        ) ?>
                                    </td>

                                <?php endforeach; ?>

                                <td class="action-cell">

                                    <a
    href="<?= site_url('Kaprodi/rubrik/kriteria/edit/' . (int) $kriteria['id_kriteria']) ?>"
    class="row-action btn-edit-kriteria"
    title="Edit">
    <i class="fas fa-pen"></i>
</a>

                                    <button
                                        type="button"
                                        class="row-action delete btn-hapus-kriteria"
                                        title="Hapus"
                                        data-id="<?= esc($kriteria['id_kriteria'], 'attr') ?>"
                                        data-nama="<?= esc($kriteria['nama_kriteria'], 'attr') ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php $nomorPanel++; ?>
<?php endforeach; ?>


<script>
document.addEventListener('DOMContentLoaded', function () {
    // Halaman Tambah Kelompok terpisah dari form Tambah Rubrik.
    const halamanTambahKelompok = document.getElementById('halamanTambahKelompok');
    const headingRubrikKelompok = document.querySelector('.rubrik-heading');
    const tabsRubrikKelompok = document.querySelector('.rubrik-tabs');
    const panelsRubrikKelompok = document.querySelectorAll('.rubrik-panel');
    const summaryRubrikKelompok = document.querySelector('.rubrik-summary');
    const halamanTambahRubrik = document.getElementById('halamanTambahRubrik');
    const formTambahKelompok = document.getElementById('formTambahKelompok');
    const inputIdVersiTambah = document.getElementById('tambahKelompokIdVersi');
    const inputNamaTambah = document.getElementById('tambahNamaKelompok');
    const inputBobotTambah = document.getElementById('tambahBobotKelompok');
    const tombolSimpanTambah = document.getElementById('btnSimpanTambahKelompok');

    function tampilkanHalamanTambahKelompok(idVersi) {
        if (!idVersi) {
            alert('Versi rubrik belum tersedia. Buat versi rubrik terlebih dahulu.');
            return;
        }
        formTambahKelompok.reset();
        inputIdVersiTambah.value = idVersi;
        halamanTambahKelompok.style.display = 'block';
        if (headingRubrikKelompok) headingRubrikKelompok.style.display = 'none';
        if (tabsRubrikKelompok) tabsRubrikKelompok.style.display = 'none';
        panelsRubrikKelompok.forEach(panel => panel.style.display = 'none');
        if (summaryRubrikKelompok) summaryRubrikKelompok.style.display = 'none';
        if (halamanTambahRubrik) halamanTambahRubrik.style.display = 'none';
        halamanTambahKelompok.scrollIntoView({behavior:'smooth', block:'start'});
        inputNamaTambah.focus();
    }

    function kembaliKeDaftarDariKelompok() {
        halamanTambahKelompok.style.display = 'none';

        if (headingRubrikKelompok) headingRubrikKelompok.style.display = '';
        if (tabsRubrikKelompok) tabsRubrikKelompok.style.display = '';
        if (summaryRubrikKelompok) summaryRubrikKelompok.style.display = '';

        const tabAktif = document.querySelector('.rubrik-tabs button.active');

        panelsRubrikKelompok.forEach(panel => {
            panel.style.display =
                tabAktif && panel.id === tabAktif.dataset.target ? 'block' : 'none';
        });
    }

    // Menyimpan rentang skor untuk empat tingkat capaian.
    document.querySelectorAll('.formRentangTingkat').forEach(form => {
        form.addEventListener('submit', async function(event) {
            event.preventDefault();

            const inputsMin = form.querySelectorAll('[name$="[skor_min]"]');
            const inputsMax = form.querySelectorAll('[name$="[skor_max]"]');

            for (let i = 0; i < inputsMin.length; i++) {
                const min = inputsMin[i].value.trim();
                const max = inputsMax[i].value.trim();

                if ((min === '') !== (max === '')) {
                    alert('Skor minimum dan maksimum harus diisi berpasangan.');
                    return;
                }

                if (min !== '' && max !== '') {
                    const nilaiMin = Number(min);
                    const nilaiMax = Number(max);

                    if (
                        !Number.isFinite(nilaiMin) ||
                        !Number.isFinite(nilaiMax) ||
                        nilaiMin < 0 ||
                        nilaiMax > 100 ||
                        nilaiMin > nilaiMax
                    ) {
                        alert('Rentang skor harus berada antara 0–100 dan skor minimum tidak boleh melebihi maksimum.');
                        return;
                    }
                }
            }

            const tombol = form.querySelector('button[type="submit"]');
            tombol.disabled = true;
            tombol.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

            try {
                const response = await fetch(
                    '<?= base_url('api/kaprodi/rubrik/tingkat') ?>',
                    {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                const result = await response.json();

                if (!response.ok || result.status !== 'success') {
                    throw new Error(result.message || 'Gagal menyimpan rentang skor.');
                }

                alert(result.message || 'Rentang skor berhasil disimpan.');
                window.location.reload();

            } catch (error) {
                alert(error.message || 'Terjadi kesalahan saat menyimpan rentang skor.');
                tombol.disabled = false;
                tombol.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Rentang Skor';
            }
        });
    });

    document.querySelectorAll('.btn-tambah-kelompok').forEach(button => {
        button.addEventListener('click', function () {
            tampilkanHalamanTambahKelompok(this.dataset.idVersi || '');
        });
    });
    document.getElementById('btnKembaliDariTambahKelompok').addEventListener('click', kembaliKeDaftarDariKelompok);
    document.getElementById('btnBatalTambahKelompok').addEventListener('click', kembaliKeDaftarDariKelompok);

    formTambahKelompok.addEventListener('submit', async function(event) {
        event.preventDefault();
        if (!inputNamaTambah.value.trim()) {
            alert('Nama kelompok wajib diisi.');
            inputNamaTambah.focus();
            return;
        }
        const bobot = Number(inputBobotTambah.value);
        if (!Number.isFinite(bobot) || bobot <= 0 || bobot > 100) {
            alert('Bobot harus lebih dari 0 dan maksimal 100%.');
            inputBobotTambah.focus();
            return;
        }

        tombolSimpanTambah.disabled = true;
        tombolSimpanTambah.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
        try {
            const response = await fetch('<?= base_url('api/kaprodi/rubrik/kelompok') ?>', {
                method:'POST',
                body:new FormData(formTambahKelompok),
                headers:{'X-Requested-With':'XMLHttpRequest'}
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Gagal menyimpan kelompok penilaian.');
            }
            alert(result.message || 'Kelompok penilaian berhasil ditambahkan.');
            window.location.reload();
        } catch(error) {
            alert(error.message || 'Terjadi kesalahan saat menyimpan kelompok.');
            tombolSimpanTambah.disabled = false;
            tombolSimpanTambah.innerHTML = '<i class="fas fa-save mr-1"></i> Simpan Kelompok';
        }
    });

    const listArea = document.querySelector('.rubrik-tabs');
    const panels = document.querySelectorAll('.rubrik-panel');
    const originalPanelDisplays = Array.from(panels).map(panel => panel.style.display);
    const summary = document.querySelector('.rubrik-summary');
    const heading = document.querySelector('.rubrik-heading');
    const createPage = document.getElementById('halamanTambahRubrik');
    const form = document.getElementById('formTambahRubrik');
    const body = document.getElementById('rubrikKelompokBody');
    const totalBadge = document.getElementById('rubrikTotalBobot');
    let rowIndex = body ? body.querySelectorAll('.rubrik-kelompok-row').length : 0;

    function showCreatePage(show) {
        if (!createPage) return;
        createPage.style.display = show ? 'block' : 'none';
        if (heading) heading.style.display = show ? 'none' : 'flex';
        if (listArea) listArea.style.display = show ? 'none' : 'flex';
        panels.forEach((panel, index) => {
            panel.style.display = show ? 'none' : originalPanelDisplays[index];
        });
        if (summary) summary.style.display = show ? 'none' : '';
        if (show) window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    document.getElementById('btnBukaFormRubrik')?.addEventListener('click', () => showCreatePage(true));
    document.getElementById('btnKembaliRubrik')?.addEventListener('click', () => showCreatePage(false));
    document.getElementById('btnBatalTambahRubrik')?.addEventListener('click', () => showCreatePage(false));

    function updateTotal() {
        let total = 0;
        body.querySelectorAll('.rubrik-weight-input').forEach(input => total += Number(input.value) || 0);
        const valid = Math.abs(total - 100) < 0.001;
        totalBadge.classList.toggle('invalid', !valid);
        totalBadge.innerHTML = `${total.toLocaleString('id-ID', {maximumFractionDigits:2})}% ${valid ? '<i class="fas fa-check-circle"></i>' : '<i class="fas fa-exclamation-circle"></i>'}`;
        return total;
    }

    function renumberRows() {
        const rows = body.querySelectorAll('.rubrik-kelompok-row');
        rows.forEach((row, index) => {
            row.querySelector('.rubrik-row-number').textContent = `${index + 1}.`;
            row.querySelector('input[type="text"]').name = `kelompok[${index}][nama_kelompok]`;
            row.querySelector('.rubrik-weight-input').name = `kelompok[${index}][bobot]`;
        });
        rowIndex = rows.length;
        updateTotal();
    }

    
    const halamanKelompokRubrikBaru = document.getElementById('halamanTambahKelompokRubrikBaru');
    const formKelompokRubrikBaru = document.getElementById('formKelompokRubrikBaru');
    const inputNamaKelompokRubrikBaru = document.getElementById('namaKelompokRubrikBaru');
    const inputBobotKelompokRubrikBaru = document.getElementById('bobotKelompokRubrikBaru');

    function bukaHalamanKelompokRubrikBaru() {
        createPage.style.display = 'none';
        halamanKelompokRubrikBaru.style.display = 'block';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        inputNamaKelompokRubrikBaru.focus();
    }

    function kembaliKeFormRubrikBaru() {
        halamanKelompokRubrikBaru.style.display = 'none';
        showCreatePage(true);
    }

    document.getElementById('btnTambahBarisKelompok')?.addEventListener('click', bukaHalamanKelompokRubrikBaru);
    document.getElementById('btnKembaliKelompokRubrikBaru')?.addEventListener('click', kembaliKeFormRubrikBaru);
    document.getElementById('btnBatalKelompokRubrikBaru')?.addEventListener('click', kembaliKeFormRubrikBaru);

    formKelompokRubrikBaru?.addEventListener('submit', function(event) {
        event.preventDefault();
        if (!formKelompokRubrikBaru.reportValidity()) return;
        const nama = inputNamaKelompokRubrikBaru.value.trim();
        const bobot = Number(inputBobotKelompokRubrikBaru.value);
        if (!nama || !Number.isFinite(bobot) || bobot < 0 || bobot > 100) {
            alert('Isi nama kelompok dan bobot antara 0 sampai 100%.');
            return;
        }

        const row = document.createElement('tr');
        row.className = 'rubrik-kelompok-row';
        row.innerHTML = `
            <td class="rubrik-row-number"></td>
            <td><input type="text" placeholder="Nama kelompok penilaian" required></td>
            <td><div class="d-flex align-items-center"><input class="weight-input rubrik-weight-input" type="number" min="0" max="100" step="0.01" value="0" required><span class="ml-1">%</span></div></td>
            <td class="text-center"><button type="button" class="rubrik-create-icon-btn btn-edit-baris" title="Edit nama"><i class="fas fa-pen"></i></button><button type="button" class="rubrik-create-icon-btn delete btn-hapus-baris" title="Hapus"><i class="fas fa-trash"></i></button></td>`;
        row.querySelector('input[type="text"]').value = nama;
        row.querySelector('.rubrik-weight-input').value = bobot;
        body.appendChild(row);
        renumberRows();
        formKelompokRubrikBaru.reset();
        kembaliKeFormRubrikBaru();
    });


    body?.addEventListener('input', function (event) {
        if (event.target.classList.contains('rubrik-weight-input')) updateTotal();
    });

    body?.addEventListener('click', function (event) {
        const deleteButton = event.target.closest('.btn-hapus-baris');
        const editButton = event.target.closest('.btn-edit-baris');
        if (deleteButton) {
            const rows = body.querySelectorAll('.rubrik-kelompok-row');
            if (rows.length <= 1) {
                alert('Minimal harus ada satu kelompok penilaian.');
                return;
            }
            deleteButton.closest('tr').remove();
            renumberRows();
        }
        if (editButton) {
            const input = editButton.closest('tr').querySelector('input[type="text"]');
            input.focus();
            input.select();
        }
    });

    document.getElementById('rubrikDeskripsi')?.addEventListener('input', function () {
        document.getElementById('rubrikDeskripsiCount').textContent = this.value.length;
    });

    
form?.addEventListener('submit', async function (event) {
    event.preventDefault();

    if (!form.reportValidity()) return;

    const total = updateTotal();

    if (Math.abs(total - 100) >= 0.001) {
        alert('Total bobot kelompok penilaian harus tepat 100%.');
        return;
    }

    const tombolSimpan = document.getElementById('btnSimpanRubrik');
    const notice = document.getElementById('rubrikApiNotice');

    tombolSimpan.disabled = true;
    tombolSimpan.innerHTML =
        '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

    try {
        const response = await fetch(
            '<?= base_url('api/kaprodi/rubrik/buat') ?>',
            {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }
        );

        const result = await response.json();

        if (!response.ok || result.status !== 'success') {
            throw new Error(
                result.message || 'Gagal menyimpan rubrik.'
            );
        }

        if (notice) notice.style.display = 'none';

        alert(result.message || 'Rubrik berhasil disimpan.');

        window.location.reload();

    } catch (error) {
        alert(error.message || 'Terjadi kesalahan saat menyimpan rubrik.');

        tombolSimpan.disabled = false;
        tombolSimpan.innerHTML =
            '<i class="fas fa-save mr-1"></i> Simpan';
    }
});

    updateTotal();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Navigasi tab jenis tugas akhir
const tabs = document.querySelectorAll('.rubrik-tabs button');
const panels = document.querySelectorAll('.rubrik-panel');

const STORAGE_KEY = 'kaprodi_rubrik_tab_aktif';

function aktifkanTab(targetId) {
    const tabDipilih = Array.from(tabs).find(
        tab => tab.dataset.target === targetId
    );

    if (!tabDipilih) return;

    tabs.forEach(tab => {
        tab.classList.toggle('active', tab === tabDipilih);
    });

    panels.forEach(panel => {
        panel.style.display = panel.id === targetId ? 'block' : 'none';
    });

    sessionStorage.setItem(STORAGE_KEY, targetId);
}

// Pulihkan tab terakhir setelah halaman dimuat ulang
const tabTersimpan = sessionStorage.getItem(STORAGE_KEY);
const targetAwal = Array.from(tabs).some(
    tab => tab.dataset.target === tabTersimpan
)
    ? tabTersimpan
    : (tabs[0]?.dataset.target || '');

if (targetAwal) {
    aktifkanTab(targetAwal);
}

// Simpan tab setiap kali dipilih
tabs.forEach(tab => {
    tab.addEventListener('click', function () {
        aktifkanTab(this.dataset.target);
    });
});

    const modalKelompok = document.getElementById('modalKelompok');
    const formKelompok = document.getElementById('formKelompok');
    const judulKelompok = document.getElementById('judulModalKelompok');
    const idKelompok = document.getElementById('id_kelompok');
    const idVersi = document.getElementById('id_versi');
    const namaKelompok = document.getElementById('nama_kelompok');
    const bobotKelompok = document.getElementById('bobot_kelompok');
    const tombolSimpan = document.getElementById('btnSimpanKelompok');

    // Modal edit: isi data kelompok terpilih
    document.querySelectorAll('.btn-edit-kelompok').forEach(function (btn) {
        btn.addEventListener('click', function () {
            idKelompok.value = this.dataset.id;
            idVersi.value = '';
            namaKelompok.value = this.dataset.nama;
            bobotKelompok.value = this.dataset.bobot;
            judulKelompok.textContent = 'Edit Kelompok Penilaian';
            tombolSimpan.textContent = 'Perbarui';
        });
    });

   
tombolSimpan.addEventListener('click', async function (event) {
    event.preventDefault();

    if (!formKelompok.reportValidity()) {
        return;
    }

    const id = idKelompok.value;

    if (
        !namaKelompok.value.trim() ||
        !bobotKelompok.value ||
        Number(bobotKelompok.value) <= 0 ||
        Number(bobotKelompok.value) > 100
    ) {
        alert('Nama dan bobot kelompok wajib diisi. Bobot harus lebih dari 0 dan maksimal 100.');
        return;
    }

    if (!id && !idVersi.value) {
        alert('Versi rubrik belum tersedia.');
        return;
    }

    tombolSimpan.disabled = true;
    tombolSimpan.textContent = 'Menyimpan...';

    try {
        const url = id
            ? '<?= base_url('api/kaprodi/rubrik/kelompok') ?>/' + encodeURIComponent(id)
            : '<?= base_url('api/kaprodi/rubrik/kelompok') ?>';

        const response = await fetch(url, {
            method: 'POST',
            body: new FormData(formKelompok),
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        if (!response.ok || result.status !== 'success') {
            throw new Error(
                result.message || 'Gagal menyimpan kelompok.'
            );
        }

        alert(result.message || 'Kelompok berhasil diperbarui.');
        window.location.reload();

    } catch (error) {
        alert(error.message || 'Terjadi kesalahan saat menyimpan kelompok.');

        tombolSimpan.disabled = false;
        tombolSimpan.textContent = id ? 'Perbarui' : 'Simpan';
    }
});


    // Hapus kelompok
document.querySelectorAll('.btn-hapus-kelompok').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        const id = this.dataset.id;
        const nama = this.dataset.nama;

        if (!confirm('Hapus kelompok "' + nama + '" beserta seluruh kriteria di dalamnya?')) {
            return;
        }

        this.disabled = true;

        try {
            const baseUrl = '<?= rtrim(base_url('api/kaprodi/rubrik/kelompok'), '/') ?>';
            const url = baseUrl + '/' + encodeURIComponent(id);

            console.log('URL hapus kelompok:', url);

            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Gagal menghapus kelompok.');
            }

            alert(result.message || 'Kelompok berhasil dihapus.');
            window.location.reload();

        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat menghapus kelompok.');
            this.disabled = false;
        }
    });
});

    // Hapus kriteria
    document.querySelectorAll('.btn-hapus-kriteria').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const id = this.dataset.id;
            const nama = this.dataset.nama;
            if (!confirm('Yakin ingin menghapus kriteria "' + nama + '"?')) return;
            this.disabled = true;
            try {
                const baseUrl = '<?= rtrim(base_url('api/kaprodi/rubrik/kriteria'), '/') ?>';
                const url = baseUrl + '/' + encodeURIComponent(id);

                console.log('URL hapus kriteria:', url);

                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const result = await response.json();
                if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Gagal menghapus kriteria.');
                alert(result.message || 'Kriteria berhasil dihapus.');
                window.location.reload();
            } catch (error) {
                alert(error.message || 'Terjadi kesalahan saat menghapus kriteria.');
                this.disabled = false;
            }
        });
    });

    // Reset modal ketika ditutup
    if (window.jQuery && modalKelompok) {
        window.jQuery(modalKelompok).on('hidden.bs.modal', function () {
            formKelompok.reset();
            idKelompok.value = '';
            idVersi.value = '';
            judulKelompok.textContent = 'Tambah Kelompok Penilaian';
            tombolSimpan.textContent = 'Simpan';
        });
    }
});
</script>


    <!-- REKAP DAN KONVERSI -->
    <?php
        $rubrikPertama = reset($rubrikData);
        $konversiAwal = $rubrikPertama['konversi'] ?? [];
        $versiAwal = $rubrikPertama['versi_aktif']['id_versi'] ?? '';
    ?>
    <div class="rubrik-summary">
        <div class="summary-card">
            <h6><i class="fas fa-chart-pie text-primary"></i> Rekap Bobot Penilaian</h6>
            <table class="summary-table">
                <thead>
                    <tr><th>No.</th><th>Kelompok Penilaian</th><th>Bobot</th></tr>
                </thead>
                <tbody id="rekapBobotBody">
                    <?php
                        $totalBobot = 0;
                    ?>
                    <?php foreach (($rubrikPertama['kelompok'] ?? []) as $i => $itemKelompok): ?>
                        <?php $totalBobot += (float) $itemKelompok['bobot']; ?>
                        <tr>
                            <td><?= $i + 1 ?>.</td>
                            <td><?= esc($itemKelompok['nama_kelompok']) ?></td>
                            <td><?= number_format((float) $itemKelompok['bobot'] / 100, 2, ',', '.') ?> (<?= number_format((float) $itemKelompok['bobot'], 2, ',', '.') ?>%)</td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="2">Total</td>
                        <td><?= number_format($totalBobot / 100, 2, ',', '.') ?> (<?= number_format($totalBobot, 2, ',', '.') ?>%)</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="summary-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                <h6 class="mb-2"><i class="fas fa-trophy text-primary"></i> Konversi Nilai Akhir</h6>
                <button type="button" class="btn btn-sm btn-primary" id="btnTambahKonversi">
                    <i class="fas fa-plus"></i> Tambah Konversi
                </button>
            </div>

            <form id="formKonversi">
                <?= csrf_field() ?>
                <input type="hidden" name="id_versi" id="konversi_id_versi" value="<?= esc($versiAwal, 'attr') ?>">

                <div class="table-responsive">
                    <table class="summary-table">
                        <thead>
                            <tr>
                                <th>Rentang Skor Minimum</th>
                                <th>Rentang Skor Maksimum</th>
                                <th>Angka</th>
                                <th>Huruf</th>
                                <th>Arti Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="konversiBody">
                            <?php if (!empty($konversiAwal)): ?>
                                <?php foreach ($konversiAwal as $i => $grade): ?>
                                    <tr class="konversi-row">
                                        <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[<?= $i ?>][skor_min]" value="<?= esc($grade['skor_min']) ?>" required></td>
                                        <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[<?= $i ?>][skor_max]" value="<?= esc($grade['skor_max']) ?>" required></td>
                                        <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[<?= $i ?>][nilai_angka]" value="<?= esc($grade['nilai_angka']) ?>" required></td>
                                        <td><input class="form-control form-control-sm" type="text" maxlength="50" name="konversi[<?= $i ?>][nilai_huruf]" value="<?= esc($grade['nilai_huruf']) ?>" required></td>
                                        <td>
                                            <select class="form-control form-control-sm" name="konversi[<?= $i ?>][status_kelulusan]" required>
                                                <option value="Lulus" <?= $grade['status_kelulusan'] === 'Lulus' ? 'selected' : '' ?>>Lulus</option>
                                                <option value="Tidak Lulus" <?= $grade['status_kelulusan'] === 'Tidak Lulus' ? 'selected' : '' ?>>Tidak Lulus</option>
                                            </select>
                                        </td>
                                        <td><button type="button" class="btn btn-sm btn-danger btn-hapus-konversi" title="Hapus"><i class="fas fa-trash"></i></button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="konversi-empty">
                                    <td colspan="6" class="text-muted">Belum ada data konversi nilai. Tambahkan baris untuk mulai mengisi.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-end mt-3">
                    <button type="submit" class="btn btn-primary btn-sm" id="btnSimpanKonversi">
                        <i class="fas fa-save"></i> Simpan Konversi
                    </button>
                </div>
            </form>
            <small class="text-muted d-block mt-2">Rentang skor dan nilai konversi diatur oleh Kaprodi. Rentang tidak boleh saling bertabrakan.</small>
        </div>
    </div>
</div>

<!-- MODAL KELOMPOK -->
<div class="modal fade" id="modalKelompok" tabindex="-1" role="dialog" aria-labelledby="judulModalKelompok" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formKelompok">
                <div class="modal-header">
                    <h5 class="modal-title" id="judulModalKelompok">Tambah Kelompok Penilaian</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="id_kelompok" name="id_kelompok">
                    <input type="hidden" id="id_versi" name="id_versi">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="nama_kelompok">Nama Kelompok Penilaian</label>
                        <input type="text" id="nama_kelompok" name="nama_kelompok" class="form-control" placeholder="Masukkan nama kelompok" required>
                    </div>
                    <div class="form-group">
                        <label for="bobot_kelompok">Bobot (%)</label>
                        <input type="number" id="bobot_kelompok" name="bobot" class="form-control" placeholder="Contoh: 20" min="0.01" max="100" step="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanKelompok">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function renderRekap(panel) {
        const tbody = document.getElementById('rekapBobotBody');
        if (!tbody || !panel) return;

        const kelompok = panel.querySelectorAll('.rubrik-section');
        let total = 0;
        let rows = '';

        kelompok.forEach(function (section, index) {
            const nama = section.querySelector('.rubrik-section-title span:nth-child(2)');
            const bobot = section.querySelector('.rubrik-weight');
            const angka = bobot
                ? parseFloat(bobot.textContent.replace(/[^0-9,.-]/g, '').replace(',', '.')) || 0
                : 0;

            total += angka;
            rows += `<tr><td>${index + 1}.</td><td>${escapeHtml(nama ? nama.textContent.trim() : '-')}</td><td>${(angka / 100).toFixed(2).replace('.', ',')} (${angka.toFixed(2).replace('.', ',')}%)</td></tr>`;
        });

        if (!rows) rows = '<tr><td colspan="3" class="text-muted">Belum ada kelompok penilaian.</td></tr>';
        rows += `<tr class="total-row"><td colspan="2">Total</td><td>${(total / 100).toFixed(2).replace('.', ',')} (${total.toFixed(2).replace('.', ',')}%)</td></tr>`;
        tbody.innerHTML = rows;
    }

    document.querySelectorAll('.rubrik-tabs button').forEach(function (tab) {
        tab.addEventListener('click', function () {
            renderRekap(document.getElementById(tab.dataset.target));
        });
    });

    const tabAktif = document.querySelector('.rubrik-tabs button.active');
    if (tabAktif) renderRekap(document.getElementById(tabAktif.dataset.target));
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dataKonversi = <?= json_encode(array_map(function ($rubrik) {
        return [
            'id_versi' => $rubrik['versi_aktif']['id_versi'] ?? '',
            'konversi' => $rubrik['konversi'] ?? []
        ];
    }, $rubrikData), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const form = document.getElementById('formKonversi');
    const tbody = document.getElementById('konversiBody');
    const inputVersi = document.getElementById('konversi_id_versi');
    const btnTambah = document.getElementById('btnTambahKonversi');
    const btnSimpan = document.getElementById('btnSimpanKonversi');

    if (!form || !tbody) return;

    let nomorBaris = 0;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;', '<': '&lt;', '>': '&gt;',
                '"': '&quot;', "'": '&#039;'
            }[char];
        });
    }

    function buatBarisKonversi(data = {}) {
        const index = nomorBaris++;
        const row = document.createElement('tr');
        row.className = 'konversi-row';
        row.innerHTML = `
            <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[${index}][skor_min]" value="${escapeHtml(data.skor_min ?? '')}" placeholder="Minimum" required></td>
            <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[${index}][skor_max]" value="${escapeHtml(data.skor_max ?? '')}" placeholder="Maksimum" required></td>
            <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="konversi[${index}][nilai_angka]" value="${escapeHtml(data.nilai_angka ?? '')}" placeholder="Angka" required></td>
            <td><input class="form-control form-control-sm" type="text" maxlength="50" name="konversi[${index}][nilai_huruf]" value="${escapeHtml(data.nilai_huruf ?? '')}" placeholder="Huruf" required></td>
            <td>
                <select class="form-control form-control-sm" name="konversi[${index}][status_kelulusan]" required>
                    <option value="">Pilih status</option>
                    <option value="Lulus" ${data.status_kelulusan === 'Lulus' ? 'selected' : ''}>Lulus</option>
                    <option value="Tidak Lulus" ${data.status_kelulusan === 'Tidak Lulus' ? 'selected' : ''}>Tidak Lulus</option>
                </select>
            </td>
            <td><button type="button" class="btn btn-sm btn-danger btn-hapus-konversi" title="Hapus"><i class="fas fa-trash"></i></button></td>
        `;
        tbody.appendChild(row);
    }

    function tampilkanKonversi(idJenis) {
        const item = dataKonversi[idJenis] || { id_versi: '', konversi: [] };
        inputVersi.value = item.id_versi || '';
        tbody.innerHTML = '';
        nomorBaris = 0;

        if (Array.isArray(item.konversi) && item.konversi.length) {
            item.konversi.forEach(row => buatBarisKonversi(row));
        } else {
            tbody.innerHTML = '<tr class="konversi-empty"><td colspan="6" class="text-muted">Belum ada data konversi nilai. Tambahkan baris untuk mulai mengisi.</td></tr>';
        }

        const disabled = !item.id_versi;
        btnTambah.disabled = disabled;
        btnSimpan.disabled = disabled;
    }

    btnTambah.addEventListener('click', function () {
        const empty = tbody.querySelector('.konversi-empty');
        if (empty) tbody.innerHTML = '';
        buatBarisKonversi();
    });

    tbody.addEventListener('click', function (event) {
        const button = event.target.closest('.btn-hapus-konversi');
        if (!button) return;
        const row = button.closest('tr');
        if (row) row.remove();

        if (!tbody.querySelector('.konversi-row')) {
            tbody.innerHTML = '<tr class="konversi-empty"><td colspan="6" class="text-muted">Belum ada baris konversi. Klik Tambah Konversi untuk menambahkan.</td></tr>';
        }
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (!inputVersi.value) {
            alert('Versi rubrik belum tersedia untuk jenis tugas akhir ini.');
            return;
        }

        const rows = Array.from(tbody.querySelectorAll('.konversi-row'));
        if (!rows.length) {
            alert('Tambahkan minimal satu baris konversi nilai.');
            return;
        }

        // Validasi sederhana agar rentang terisi dan berurutan/tidak bertabrakan.
        const rentang = [];
        for (const row of rows) {
            const min = Number(row.querySelector('[name$="[skor_min]"]').value);
            const max = Number(row.querySelector('[name$="[skor_max]"]').value);
            if (!Number.isFinite(min) || !Number.isFinite(max) || min < 0 || max > 100 || min > max) {
                alert('Rentang skor harus diisi dengan benar antara 0 sampai 100.');
                return;
            }
            rentang.push({ min, max });
        }

        rentang.sort((a, b) => a.min - b.min);
        for (let i = 1; i < rentang.length; i++) {
            if (rentang[i].min <= rentang[i - 1].max) {
                alert('Rentang skor konversi tidak boleh saling bertabrakan.');
                return;
            }
        }

        btnSimpan.disabled = true;
        btnSimpan.textContent = 'Menyimpan...';

        try {
            const response = await fetch('<?= base_url('api/kaprodi/rubrik/konversi') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Gagal menyimpan konversi nilai.');
            }

            alert(result.message || 'Konversi nilai berhasil disimpan.');
            window.location.reload();
        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat menyimpan konversi.');
            btnSimpan.disabled = false;
            btnSimpan.innerHTML = '<i class="fas fa-save"></i> Simpan Konversi';
        }
    });

    const tabs = document.querySelectorAll('.rubrik-tabs button');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const idJenis = tab.dataset.target.replace('rubrik-', '');
            tampilkanKonversi(idJenis);
        });
    });

    const tabAktif = document.querySelector('.rubrik-tabs button.active');
    if (tabAktif) {
        tampilkanKonversi(tabAktif.dataset.target.replace('rubrik-', ''));
    }
});
</script>


<script>
// Pengelolaan isi rubrik hanya diperbolehkan ketika statusnya Nonaktif (arsip).
document.addEventListener('DOMContentLoaded', function () {
    function statusPanel(element) {
        let panel = element.closest('.rubrik-panel');
        // Form konversi berada di luar panel; ikuti tab jenis tugas akhir yang sedang dipilih.
        if (!panel && element.id === 'formKonversi') {
            const tab = document.querySelector('.rubrik-tabs button.active');
            panel = tab ? document.getElementById(tab.dataset.target) : null;
        }
        if (!panel) return '';
        const tombolStatus = panel.querySelector('.btn-aktifkan-rubrik, .btn-nonaktifkan-rubrik');
        return tombolStatus ? (tombolStatus.dataset.status || '') : '';
    }

    function bolehKelola(element) {
        const status = statusPanel(element);
        if (status === 'arsip') return true;
        if (status === 'aktif') {
            alert('Rubrik masih Aktif. Nonaktifkan rubrik terlebih dahulu sebelum menambah, mengedit, atau menghapus data.');
        } else if (status === 'draft') {
            alert('Rubrik masih Draft. Aktifkan rubrik terlebih dahulu, kemudian nonaktifkan jika ingin mengubah data.');
        }
        return false;
    }

    document.addEventListener('click', function (event) {
        const target = event.target.closest(
            '.btn-tambah-kelompok, .btn-edit-kelompok, .btn-hapus-kelompok, .btn-tambah-kriteria, .btn-edit-kriteria, .btn-hapus-kriteria'
        );
        if (!target) return;
        if (!bolehKelola(target)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form.matches('.formRentangTingkat, #formKelompok, #formKonversi')) {
            if (!bolehKelola(form)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }
    }, true);

    document.addEventListener('click', function (event) {
        const target = event.target.closest('#btnTambahKonversi, .btn-hapus-konversi');
        if (!target) return;
        const form = document.getElementById('formKonversi');
        const panelAktif = document.querySelector('.rubrik-panel:not([style*="display: none"])');
        if (panelAktif && !bolehKelola(panelAktif)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
});
</script>



<script>
// Handler untuk mengaktifkan dan menonaktifkan rubrik.
document.addEventListener('click', async function (event) {
    const tombolNonaktif = event.target.closest('.btn-nonaktifkan-rubrik');
    const tombolAktif = event.target.closest('.btn-aktifkan-rubrik');
    const tombol = tombolNonaktif || tombolAktif;
    if (!tombol) return;

    event.preventDefault();
    if (tombol.disabled) return;

    const id = tombol.dataset.id;
    const nama = tombol.dataset.nama || 'rubrik ini';
    if (!id) {
        alert('ID rubrik tidak ditemukan.');
        return;
    }

    const aksi = tombolNonaktif ? 'nonaktifkan' : 'aktifkan';
    const pesanKonfirmasi = tombolNonaktif
        ? `Nonaktifkan rubrik "${nama}"? Rubrik akan diarsipkan dan riwayatnya tetap tersimpan.`
        : `Aktifkan rubrik "${nama}"?`;
    if (!confirm(pesanKonfirmasi)) return;

    const teksAwal = tombol.innerHTML;
    tombol.disabled = true;
    tombol.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

    try {
        const endpoint = aksi === 'nonaktifkan'
            ? '<?= rtrim(base_url('api/kaprodi/rubrik/nonaktifkan'), '/') ?>/'
            : '<?= rtrim(base_url('api/kaprodi/rubrik/aktifkan'), '/') ?>/';

        const response = await fetch(endpoint + encodeURIComponent(id), {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || `Gagal ${aksi} rubrik.`);
        }

        alert(result.message || `Rubrik berhasil di${aksi}kan.`);
        window.location.reload();
    } catch (error) {
        alert(error.message || 'Terjadi kesalahan saat memproses status rubrik.');
        tombol.disabled = false;
        tombol.innerHTML = teksAwal;
    }
});
</script>

<?= $this->endSection(); ?>