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



/* Penyelarasan tampilan halaman daftar rubrik */
.rubrik-page { max-width: 1440px; margin: 0 auto; padding: 22px 28px 32px; color:#202b3c; font-size:13px; }
.rubrik-heading { min-height:66px; margin-bottom:22px; }
.rubrik-heading h4 { color:#1f2937; font-size:22px; letter-spacing:-.25px; }
.rubrik-heading p { margin-top:4px; font-size:12px; color:#7b8493; }
.rubrik-heading > .btn { padding:9px 15px; border-radius:6px; background:#2454d7; border-color:#2454d7; font-size:12px; font-weight:600; box-shadow:0 2px 5px rgba(36,84,215,.12); }
.rubrik-tabs { display:flex; gap:8px; padding:0 0 10px; margin:0 0 22px; border:0; border-bottom:1px solid #e3e8f0; border-radius:0; overflow-x:auto; }
.rubrik-tabs button { flex:0 0 auto; min-width:150px; padding:11px 18px; border:1px solid #e0e6ef; border-radius:7px 7px 0 0; background:#fff; color:#596579; font-size:12px; font-weight:600; white-space:nowrap; transition:background .15s ease,color .15s ease,border-color .15s ease; }
.rubrik-tabs button.active { background:#2454d7; border-color:#2454d7; color:#fff; box-shadow:0 2px 5px rgba(36,84,215,.12); }
.rubrik-tabs button:not(.active):hover { background:#f5f8ff; border-color:#b9c9f4; color:#2454d7; }
.rubrik-panel > .d-flex { margin-bottom:13px !important; }
.rubrik-panel > .d-flex strong { color:#253247; font-size:14px; font-weight:700; }
.rubrik-panel > .d-flex .btn { padding:8px 13px; border-radius:6px; background:#2454d7; border-color:#2454d7; font-size:11px; font-weight:600; }
.rubrik-section { margin-bottom:16px; border:1px solid #dfe5ee; border-radius:9px; box-shadow:0 2px 8px rgba(25,42,70,.035); }
.rubrik-section-head { min-height:54px; padding:12px 16px; background:#f5f8fd; border-bottom:1px solid #e3e9f2; }
.rubrik-section-title { gap:9px; color:#253247; font-size:12px; }
.rubrik-section-title .number { color:#78869a; font-weight:700; }
.rubrik-weight { padding:4px 9px; background:#e8efff; color:#2454d7; border-radius:5px; font-size:10px; font-weight:700; }
.rubrik-actions { gap:6px; }
.rubrik-actions button { padding:6px 9px; border-radius:5px; background:#fff; border-color:#d8e0ec; color:#43536a; font-size:10px; font-weight:600; }
.rubrik-actions button:hover { background:#f4f7fc; }
.rubrik-actions .delete { color:#c24141; border-color:#f0d4d4; }
.rubrik-actions .btn-tambah-kriteria { padding:6px 10px; border-radius:5px; background:#2454d7; border-color:#2454d7; color:#fff; }
.rubrik-table-wrap { padding:0; }
.rubrik-table { min-width:900px; font-size:10.5px; }
.rubrik-table th,.rubrik-table td { padding:10px 9px; border-color:#e0e6ee; }
.rubrik-table thead th { vertical-align:middle; line-height:1.4; }
.rubrik-table .th-neutral { background:#f5f7fa; color:#435168; }
.rubrik-table .th-green { background:#e3f5e9; color:#26734a; }
.rubrik-table .th-blue { background:#e7efff; color:#2857a5; }
.rubrik-table .th-yellow { background:#fff4d9; color:#8a6419; }
.rubrik-table .th-red { background:#fde9e9; color:#a83f3f; }
.rubrik-table tbody tr:nth-child(even) { background:#fbfcfe; }
.rubrik-table tbody tr:hover { background:#f5f8ff; }
.rubrik-table td:nth-child(2) { color:#29364a; }
.rubrik-table td:nth-child(n+3):nth-child(-n+6) { line-height:1.55; color:#536174; }
.row-action { width:27px; height:26px; padding:4px; background:#fff3d6; }
.row-action.delete { background:#fde8e8; }
.rubrik-summary { gap:16px; margin-top:24px; }
.summary-card { padding:17px; border-color:#dfe5ee; border-radius:9px; box-shadow:0 2px 8px rgba(25,42,70,.035); }
.summary-card h6 { color:#253247; font-size:13px; }
.summary-table { font-size:10.5px; }
.summary-table th,.summary-table td { padding:9px 8px; border-color:#e2e7ef; }
.summary-table th { background:#f5f7fb; color:#435168; }
.summary-table .total-row { background:#edf3ff; color:#253f79; }
.rubrik-add { border-radius:6px; padding:8px 12px; background:#f5f8ff; color:#2454d7; border-color:#b9c9f4; font-weight:600; }
#halamanTambahKelompok { max-width:900px; margin:0 auto 28px; }
.kelompok-page-head h4 { color:#202b3c; }
.kelompok-form-card { border-color:#dfe5ee; border-radius:9px; box-shadow:0 2px 8px rgba(25,42,70,.035); }
@media(max-width:768px) {
 .rubrik-page { padding:16px 12px 24px; }
 .rubrik-heading { gap:14px; }
 .rubrik-heading > .btn { align-self:flex-start; }
 .rubrik-tabs button { min-width:130px; }
 .rubrik-section-head { align-items:flex-start; }
 .rubrik-actions { width:100%; }
 .rubrik-summary { grid-template-columns:1fr; }
}



/* ===== Tata letak halaman Rubrik Penilaian mengikuti desain Figma ===== */
.rubrik-page{font-size:12px;color:#243247;padding-top:10px}
.rubrik-heading{margin:0 0 14px;align-items:flex-start}
.rubrik-heading h4{font-size:21px;color:#17263d;letter-spacing:-.2px}
.rubrik-heading p{font-size:11px}
#btnBukaFormRubrik{display:none}
.rubrik-type-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:18px 0 18px}
.rubrik-type-toolbar .rubrik-tabs{flex:1;display:flex;align-items:center;gap:7px;margin:0;padding:0;border:0;overflow:visible}
.rubrik-type-toolbar .rubrik-tabs button{min-width:0;flex:0 0 auto;padding:8px 13px;border:1px solid #dce3ec;border-radius:6px;background:#fff;color:#526174;font-size:11px}
.rubrik-type-toolbar .rubrik-tabs button.active{background:#edf3ff;border-color:#cbd9ff;color:#244fc5;box-shadow:none}
.rubrik-type-toolbar .rubrik-tabs .rubrik-add-type{border-style:dashed;border-color:#9eacc0;color:#53657c;background:#fff}
.rubrik-type-toolbar .rubrik-tabs .rubrik-add-type:hover{border-color:#2454d7;color:#2454d7}
.btn-tambah-kelompok-utama{white-space:nowrap;border-radius:6px;background:#2454d7;border-color:#2454d7;font-size:11px;padding:8px 12px}
.rubrik-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 12px;padding:0 0 8px;border-bottom:1px solid #e6ebf2}
.rubrik-panel-heading h5{display:flex;align-items:center;gap:8px;margin:0;color:#1f2d43;font-size:13px;font-weight:700}
.rubrik-panel-heading .heading-accent{width:3px;height:17px;border-radius:3px;background:#2454d7}
.rubrik-panel-heading small{font-size:10px;color:#78869a}
.rubrik-section.rubric-design-group{margin-bottom:13px;border:1px solid #e0e6ef;border-radius:8px;box-shadow:0 1px 4px rgba(25,42,70,.035);overflow:hidden}
.rubric-design-group .rubrik-section-head{min-height:42px;padding:7px 12px;background:#f8faff;border-bottom:1px solid #e6ebf2}
.rubric-design-group .rubrik-section-title{gap:7px;font-size:11px;color:#26364d}
.group-chevron{color:#8492a6;font-size:9px;margin-right:2px}
.rubric-design-group .rubrik-weight{padding:3px 7px;background:#e8efff;color:#2454c5;font-size:9px}
.rubric-design-group .rubrik-actions{gap:5px;align-items:center}
.rubric-design-group .rubrik-actions button,.rubric-design-group .rubrik-actions .btn-tambah-kriteria{display:inline-flex;align-items:center;gap:4px;padding:4px 7px;border:1px solid #d8e0ec;border-radius:4px;background:#fff;color:#526174;font-size:9px;line-height:1.3}
.rubric-design-group .rubrik-actions .delete{color:#c44a4a;border-color:#f0d5d5;background:#fff}
.rubric-design-group .rubrik-actions .btn-tambah-kriteria{background:#2454d7;border-color:#2454d7;color:#fff}
.rubric-design-group .rubrik-actions button:disabled,.rubric-design-group .rubrik-actions .btn-tambah-kriteria:disabled{opacity:.65;cursor:not-allowed}
.rubric-design-table{min-width:900px;font-size:9px;border:0}
.rubric-design-table th,.rubric-design-table td{padding:6px 8px;border-color:#e5eaf1;vertical-align:top;line-height:1.45}
.rubric-design-table thead th{background:#f9fbfe;color:#647187;font-size:9px;font-weight:600;vertical-align:middle}
.rubric-design-table thead tr:first-child th{text-align:center}
.rubric-design-table thead .level-low{background:#fff0f0;color:#bd4b4b}
.rubric-design-table thead .level-mid{background:#eef4ff;color:#4568a8}
.rubric-design-table thead .level-high{background:#eaf8ef;color:#278453}
.rubric-design-table td:first-child,.rubric-design-table td:last-child{text-align:center}
.rubric-design-table td:nth-child(2){min-width:110px;font-weight:400}
.rubric-design-table td:nth-child(3){min-width:155px;font-weight:400}
.rubric-design-table td:nth-child(4){min-width:48px;text-align:center;font-weight:600}
.rubric-design-table td:nth-child(5),.rubric-design-table td:nth-child(6),.rubric-design-table td:nth-child(7){min-width:112px}
.rubric-design-table .cpl-chip{display:inline-block;padding:2px 6px;border-radius:10px;background:#e9efff;color:#3157ad;font-size:8px}
.rubric-design-table td small{display:block;margin-top:3px;color:#8792a3;font-size:8px}
.rubric-design-table .rubrik-empty-row td{text-align:center!important;padding:18px 10px;color:#8792a3;font-size:10px}
.rubrik-design-group .row-action{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;padding:0;background:#f5f7fb;color:#63738a}
.rubrik-design-group .row-action.delete{background:#fff0f0;color:#c34a4a}
.rubrik-summary{grid-template-columns:1fr 1.08fr 1.45fr;gap:13px;margin-top:18px;align-items:stretch}
.summary-card{min-width:0;padding:12px;border-color:#e0e6ef;border-radius:8px;box-shadow:0 1px 4px rgba(25,42,70,.03)}
.summary-card h6{display:flex;align-items:center;gap:6px;font-size:11px;color:#26364d;margin:0 0 10px}
.summary-table{font-size:9px}
.summary-table th,.summary-table td{padding:6px 5px;border-color:#e7ebf2;vertical-align:middle}
.summary-table th{background:#f8faff;color:#66748a;font-size:8px}
.summary-table .total-row{background:#f7f9fd;color:#273c5b}
.cpl-summary-table td:first-child{font-weight:600;color:#3157ad}
#formKonversi .summary-table input,#formKonversi .summary-table select{min-width:55px;height:25px;padding:2px 4px;font-size:9px}
#formKonversi .btn{font-size:9px;padding:4px 7px}
@media(max-width:1100px){.rubrik-summary{grid-template-columns:1fr 1fr}.rubrik-summary .summary-card:last-child{grid-column:1/-1}}
@media(max-width:767px){.rubrik-type-toolbar{align-items:stretch;flex-direction:column}.rubrik-type-toolbar .rubrik-tabs{overflow-x:auto;padding-bottom:4px}.btn-tambah-kelompok-utama{align-self:flex-start}.rubrik-panel-heading{align-items:flex-start;flex-direction:column}.rubrik-summary{grid-template-columns:1fr}.rubrik-summary .summary-card:last-child{grid-column:auto}}


/* ===== Penyesuaian ukuran TI agar sepadan dengan halaman PdSI ===== */
.rubrik-page{
    max-width: none;
    padding: 14px 18px 24px;
    font-size: 12px;
}
.rubrik-heading{
    min-height: auto;
    margin: 0 0 12px;
}
.rubrik-heading h4{font-size:19px; margin-bottom:3px}
.rubrik-heading p{font-size:10px; margin-top:2px}
.rubrik-type-toolbar{gap:10px; margin:12px 0 13px}
.rubrik-type-toolbar .rubrik-tabs{gap:6px}
.rubrik-type-toolbar .rubrik-tabs button{
    padding:6px 10px;
    font-size:10px;
    border-radius:5px;
}
.btn-tambah-kelompok-utama{
    padding:6px 10px;
    font-size:10px;
    border-radius:5px;
}
.rubrik-panel-heading{margin-bottom:9px; padding-bottom:6px}
.rubrik-panel-heading h5{font-size:12px}
.rubrik-panel-heading small{font-size:9px}
.rubrik-panel > .d-flex{
    padding:10px 12px !important;
    margin-bottom:10px !important;
}
.rubrik-panel > .d-flex strong{font-size:12px}
.rubrik-panel > .d-flex small{font-size:10px}
.rubrik-panel > .d-flex .btn{
    padding:6px 10px;
    font-size:10px;
}
/* Tombol Nonaktifkan mengikuti tampilan PdSI: putih dengan garis abu-abu */
.rubrik-panel > .d-flex .btn-nonaktifkan-rubrik{
    background:#fff !important;
    color:#6c757d !important;
    border:1px solid #adb5bd !important;
    box-shadow:none !important;
}
.rubrik-panel > .d-flex .btn-nonaktifkan-rubrik:hover,
.rubrik-panel > .d-flex .btn-nonaktifkan-rubrik:focus{
    background:#f8f9fa !important;
    color:#495057 !important;
    border-color:#8f969d !important;
}
.rubrik-panel > .d-flex .btn-nonaktifkan-rubrik i{
    color:inherit !important;
}
.rubrik-section.rubric-design-group{
    margin-bottom:10px;
    border-radius:7px;
}
.rubric-design-group .rubrik-section-head{
    min-height:36px;
    padding:5px 9px;
}
.rubric-design-group .rubrik-section-title{
    gap:6px;
    font-size:10px;
}
.rubric-design-group .rubrik-weight{
    padding:2px 6px;
    font-size:8px;
}
.rubric-design-group .rubrik-actions{gap:4px}
.rubric-design-group .rubrik-actions button,
.rubric-design-group .rubrik-actions .btn-tambah-kriteria{
    padding:3px 6px;
    font-size:8px;
    gap:3px;
}
.rubric-design-table{min-width:850px;font-size:8px}
.rubric-design-table th,
.rubric-design-table td{
    padding:5px 6px;
    line-height:1.35;
}
.rubric-design-table thead th{font-size:8px}
.rubric-design-table td:nth-child(2){min-width:95px}
.rubric-design-table td:nth-child(3){min-width:135px}
.rubric-design-table td:nth-child(5),
.rubric-design-table td:nth-child(6),
.rubric-design-table td:nth-child(7){min-width:100px}
.rubrik-design-group .row-action{
    width:20px;height:20px;
}
.rubric-design-table .rubrik-empty-row td{
    padding:13px 8px;
    font-size:9px;
}
.rubrik-summary{margin-top:14px;gap:10px}
.summary-card{padding:10px}
.summary-card h6{font-size:10px;margin-bottom:8px}
.summary-table{font-size:8px}
.summary-table th,.summary-table td{padding:5px 4px}
@media(max-width:767px){
    .rubrik-page{padding:12px 10px 20px}
    .rubrik-type-toolbar{gap:8px}
    .rubrik-type-toolbar .rubrik-tabs{gap:5px}
}


.rubrik-score-range{display:inline-block;margin-bottom:4px;padding:2px 5px;border-radius:4px;background:#f1f5f9;color:#34445b;font-size:8px;white-space:nowrap}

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
        <button type="button" class="btn btn-primary btn-sm" id="btnBukaFormRubrik">
            <i class="fas fa-plus mr-1"></i> Tambah Rubrik
        </button>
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
                                    <option value="<?= esc($idJenis, 'attr') ?>"><?= esc($itemRubrik['nama_jenis_tugas_akhir']) ?></option>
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
                            <tr class="rubrik-kelompok-empty">
                                <td colspan="4" class="text-center text-muted" style="padding:16px;">Belum ada kelompok. Klik <b>Tambah Kelompok</b> untuk menambahkan.</td>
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
                        placeholder="Contoh: Lembar penguji" required>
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
                        maxlength="150" placeholder="Contoh: Lembar penguji" required>
                    <small class="form-text text-muted">Masukkan nama kelompok yang akan dinilai.</small>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label">Peran Penilai <span class="text-danger">*</span></label>
                    <div class="d-flex flex-wrap" style="gap:12px 18px;">
                        <?php foreach (['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2', 'Penguji', 'Klien', 'Pembimbing Agama'] as $peran): ?>
                            <label class="mb-0" style="font-weight:400;display:flex;align-items:center;gap:6px;">
                                <input type="checkbox" name="peran_penilai[]" value="<?= esc($peran, 'attr') ?>"> <?= esc($peran) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <small class="form-text text-muted">Pilih satu atau lebih peran yang berhak mengisi kelompok ini.</small>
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

<!-- HEADER JENIS RUBRIK DAN AKSI UTAMA -->
<?php
// Tab selalu ditampilkan berurutan: Proyek Akhir, Skripsi, Publikasi Ilmiah.
// Panel dan isi data di bawahnya tetap menggunakan data backend yang sama.
$urutanJenisRubrik = [];
$jenisRubrikAktif = null;
$prioritasNamaJenis = ['proyek akhir', 'skripsi', 'publikasi'];
foreach ($prioritasNamaJenis as $kataKunciJenis) {
    foreach ($rubrikData as $idJenisAktif => $dataJenisAktif) {
        $namaJenisAktif = (string)($dataJenisAktif['nama_jenis_tugas_akhir'] ?? '');
        if (stripos($namaJenisAktif, $kataKunciJenis) !== false) {
            $urutanJenisRubrik[] = (string)$idJenisAktif;
            if ($kataKunciJenis === 'proyek akhir') {
                $jenisRubrikAktif = (string)$idJenisAktif;
            }
            break;
        }
    }
}
// Jenis tambahan tetap ditampilkan setelah tiga jenis utama.
foreach ($rubrikData as $idJenis => $rubrik) {
    if (!in_array((string)$idJenis, $urutanJenisRubrik, true)) {
        $urutanJenisRubrik[] = (string)$idJenis;
    }
}
if ($jenisRubrikAktif === null && !empty($urutanJenisRubrik)) {
    $jenisRubrikAktif = $urutanJenisRubrik[0];
}
?>
<div class="rubrik-type-toolbar">
    <div class="rubrik-tabs" role="tablist">
        <?php foreach ($urutanJenisRubrik as $idJenisUrut): ?>
            <?php $rubrik = $rubrikData[$idJenisUrut]; ?>
            <button type="button" class="<?= (string)$idJenisUrut === $jenisRubrikAktif ? 'active' : '' ?>" data-target="rubrik-<?= esc($idJenisUrut, 'attr') ?>">
                <?= esc($rubrik['nama_jenis_tugas_akhir']) ?>
            </button>
        <?php endforeach; ?>
        <button type="button" class="rubrik-add-type" id="btnTambahJenisRubrik"><i class="fas fa-plus"></i> Tambah Jenis</button>
    </div>
    <button type="button" class="btn btn-primary btn-sm btn-tambah-kelompok-utama" id="btnTambahKelompokUtama">
        <i class="fas fa-plus"></i> Tambah Kelompok Penilaian
    </button>
</div>

<!-- PANEL JENIS RUBRIK -->
<?php foreach ($rubrikData as $idJenis => $rubrik): ?>
<div class="rubrik-panel" id="rubrik-<?= esc($idJenis, 'attr') ?>" data-id-versi="<?= esc($rubrik['versi_aktif']['id_versi'] ?? '', 'attr') ?>" style="<?= (string)$idJenis === $jenisRubrikAktif ? '' : 'display:none;' ?>">
    <?php
        // Status rubrik mengikuti implementasi PdSI.
        $statusVersi = strtolower((string) ($rubrik['versi_aktif']['status'] ?? ''));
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
    <div class="rubrik-panel-heading">
        <h5><span class="heading-accent"></span>Daftar Kriteria Penilaian — <?= esc($rubrik['nama_jenis_tugas_akhir']) ?></h5>
        <small>Skema bobot: Pembimbing — Penguji — Penilai</small>
    </div>

    <?php if (!empty($rubrik['kelompok'])): ?>
        <?php foreach ($rubrik['kelompok'] as $index => $kelompok): ?>
        <section class="rubrik-section rubric-design-group">
            <div class="rubrik-section-head">
                <div class="rubrik-section-title">
                    <span class="group-chevron"><i class="fas fa-chevron-up"></i></span>
                    <span class="number"><?= $index + 1 ?>.</span>
                    <span><?= esc($kelompok['nama_kelompok']) ?></span>
                    <span class="rubrik-weight">Bobot <?= number_format((float)($kelompok['bobot'] ?? 0), 0) ?>%</span>
                </div>
                <div class="rubrik-actions">
                    <button type="button" class="btn-edit-kelompok" data-id="<?= esc($kelompok['id_kelompok'], 'attr') ?>" data-nama="<?= esc($kelompok['nama_kelompok'], 'attr') ?>" data-bobot="<?= esc($kelompok['bobot'], 'attr') ?>" data-peran="<?= esc(json_encode($kelompok['peran_penilai'] ?? []), 'attr') ?>" data-toggle="modal" data-target="#modalKelompok"><i class="fas fa-pen"></i> Edit Kelompok</button>
                    <button type="button" class="delete btn-hapus-kelompok" data-id="<?= esc($kelompok['id_kelompok'], 'attr') ?>" data-nama="<?= esc($kelompok['nama_kelompok'], 'attr') ?>"><i class="fas fa-trash"></i> Hapus Kelompok</button>
                    <a href="<?= site_url('Kaprodi/rubrik/kriteria/tambah/' . (int)$kelompok['id_kelompok']) ?>" class="btn-tambah-kriteria"><i class="fas fa-plus"></i> Tambah Kriteria</a>
                </div>
            </div>
            <div class="rubrik-table-wrap">
                <table class="rubrik-table rubric-design-table">
                    <thead>
                        <tr>
                            <th rowspan="2">No.</th><th rowspan="2">CPL &amp; Ranah</th><th rowspan="2">Cakupan Kemampuan</th><th rowspan="2">Bobot</th>
                            <th colspan="3">Indikator Penilaian (Skala 0–100)</th><th rowspan="2">Aksi</th>
                        </tr>
                        <tr><th class="level-low">Rendah</th><th class="level-mid">Sedang</th><th class="level-high">Tinggi</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kelompok['kriteria'])): ?>
                            <tr class="rubrik-empty-row"><td colspan="8">Belum ada kriteria penilaian. Klik <b>Tambah Kriteria</b> untuk mulai mengisi.</td></tr>
                        <?php else: ?>
                            <?php foreach ($kelompok['kriteria'] as $i => $kriteria): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td>
                                    <span class="cpl-chip"><?= esc($kriteria['cpl'] ?? '—') ?></span>
                                    <small><?= esc($kriteria['ranah_cpl'] ?? 'Ranah belum diatur') ?></small>
                                </td>
                                <td><?= esc($kriteria['nama_kriteria']) ?></td>
                                <td><?= isset($kriteria['bobot_kriteria']) && $kriteria['bobot_kriteria'] !== null ? number_format((float) $kriteria['bobot_kriteria'], 2, ',', '.') . '%' : '—' ?></td>
                                <?php foreach (array_slice($rubrik['tingkat'] ?? [], 0, 3) as $tingkat): ?>
                                    <td>
                                        <?php
                                            $skorMin = $tingkat['skor_min'] ?? null;
                                            $skorMax = $tingkat['skor_max'] ?? null;
                                            $rentangSkor = ($skorMin !== null && $skorMin !== '' && $skorMax !== null && $skorMax !== '')
                                                ? rtrim(rtrim(number_format((float) $skorMin, 2, ',', '.'), '0'), ',') . '–' . rtrim(rtrim(number_format((float) $skorMax, 2, ',', '.'), '0'), ',')
                                                : 'Rentang belum diatur';
                                        ?>
                                        <strong class="rubrik-score-range"><?= esc($rentangSkor) ?></strong>
                                        <div><?= esc($kriteria['deskripsi_tingkat'][$tingkat['id_tingkat']] ?? '—') ?></div>
                                    </td>
                                <?php endforeach; ?>
                                <?php for ($j=count($rubrik['tingkat'] ?? []); $j<3; $j++): ?><td>—</td><?php endfor; ?>
                                <td class="action-cell"><a href="<?= site_url('Kaprodi/rubrik/kriteria/edit/' . (int)$kriteria['id_kriteria']) ?>" class="row-action btn-edit-kriteria" title="Edit"><i class="fas fa-pen"></i></a><button type="button" class="row-action delete btn-hapus-kriteria" data-id="<?= esc($kriteria['id_kriteria'], 'attr') ?>" data-nama="<?= esc($kriteria['nama_kriteria'], 'attr') ?>" title="Hapus"><i class="fas fa-trash"></i></button></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php endforeach; ?>
    <?php else: ?>
        <section class="rubrik-section rubric-empty-state" style="padding:34px 20px; text-align:center; background:#fff; border:1px dashed #cfd8e6; border-radius:8px;">
            <div style="font-size:28px; color:#9aa8ba; margin-bottom:10px;"><i class="fas fa-clipboard-list"></i></div>
            <strong style="display:block; color:#34445b; font-size:12px; margin-bottom:5px;">Belum ada kelompok penilaian</strong>
            <p style="margin:0; color:#8792a3; font-size:10px;">Buat rubrik terlebih dahulu, kemudian tambahkan kelompok dan kriteria penilaian.</p>
        </section>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const addType = document.getElementById('btnTambahJenisRubrik');
    const oldAddRubric = document.getElementById('btnBukaFormRubrik');
    if (addType && oldAddRubric) addType.addEventListener('click', () => oldAddRubric.click());
});
</script>



<script>
document.addEventListener('DOMContentLoaded', function () {
    // Halaman Tambah Kelompok terpisah dari form Tambah Rubrik.
    const halamanTambahKelompok = document.getElementById('halamanTambahKelompok');
    const headingRubrikKelompok = document.querySelector('.rubrik-heading');
    const tabsRubrikKelompok = document.querySelector('.rubrik-tabs');
    const toolbarRubrikKelompok = document.querySelector('.rubrik-type-toolbar');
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
            alert('Rubrik untuk jenis tugas akhir ini belum dibuat. Buat rubrik terlebih dahulu sebelum menambahkan kelompok.');
            return;
        }
        formTambahKelompok.reset();
        inputIdVersiTambah.value = idVersi;
        halamanTambahKelompok.style.display = 'block';
        if (headingRubrikKelompok) headingRubrikKelompok.style.display = 'none';
        if (tabsRubrikKelompok) tabsRubrikKelompok.style.display = 'none';
        if (toolbarRubrikKelompok) toolbarRubrikKelompok.style.display = 'none';
        panelsRubrikKelompok.forEach(panel => panel.style.display = 'none');
        if (summaryRubrikKelompok) summaryRubrikKelompok.style.display = 'none';
        if (halamanTambahRubrik) halamanTambahRubrik.style.display = 'none';
        halamanTambahKelompok.scrollIntoView({behavior:'smooth', block:'start'});
        inputNamaTambah.focus();
    }

    // Tombol Tambah Kelompok utama memakai versi aktif dari tab yang sedang dipilih.
    const addGroupMain = document.getElementById('btnTambahKelompokUtama');
    if (addGroupMain) {
        addGroupMain.addEventListener('click', function () {
            const activeTab = document.querySelector('.rubrik-tabs button.active[data-target]');
            const activePanel = activeTab ? document.getElementById(activeTab.dataset.target) : null;
            const idVersiAktif = activePanel ? activePanel.dataset.idVersi : '';
            tampilkanHalamanTambahKelompok(idVersiAktif || '');
        });
    }

    function kembaliKeDaftarDariKelompok() {
        halamanTambahKelompok.style.display = 'none';
        if (headingRubrikKelompok) headingRubrikKelompok.style.display = '';
        if (tabsRubrikKelompok) tabsRubrikKelompok.style.display = '';
        if (toolbarRubrikKelompok) toolbarRubrikKelompok.style.display = '';
        if (summaryRubrikKelompok) summaryRubrikKelompok.style.display = '';
        const tabAktif = document.querySelector('.rubrik-tabs button.active');
        panelsRubrikKelompok.forEach(panel => {
            panel.style.display = tabAktif && panel.id === tabAktif.dataset.target ? 'block' : 'none';
        });
    }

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
    const mainTypeToolbar = document.querySelector('.rubrik-type-toolbar');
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
        // Sembunyikan seluruh toolbar saat form Tambah Rubrik terbuka,
        // termasuk tombol Tambah Kelompok Penilaian di sisi kanan.
        if (mainTypeToolbar) mainTypeToolbar.style.display = show ? 'none' : 'flex';
        else if (listArea) listArea.style.display = show ? 'none' : 'flex';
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

        const emptyRow = body.querySelector('.rubrik-kelompok-empty');
        if (emptyRow) emptyRow.remove();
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
            deleteButton.closest('tr').remove();
            if (!body.querySelector('.rubrik-kelompok-row')) {
                body.innerHTML = '<tr class=\"rubrik-kelompok-empty\"><td colspan=\"4\" class=\"text-center text-muted\" style=\"padding:16px;\">Belum ada kelompok. Klik <b>Tambah Kelompok</b> untuk menambahkan.</td></tr>';
            }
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
        const jumlahKelompok = body.querySelectorAll('.rubrik-kelompok-row').length;
        if (jumlahKelompok === 0) {
            alert('Tambahkan minimal satu kelompok penilaian terlebih dahulu.');
            return;
        }
        if (Math.abs(total - 100) >= 0.001) {
            alert('Total bobot kelompok penilaian harus tepat 100%.');
            return;
        }

        const tombolSimpanRubrik = document.getElementById('btnSimpanRubrik');
        const teksAwal = tombolSimpanRubrik.innerHTML;
        tombolSimpanRubrik.disabled = true;
        tombolSimpanRubrik.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';

        try {
            const response = await fetch('<?= base_url('api/kaprodi/rubrik/buat') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                throw new Error(result.message || 'Gagal membuat rubrik.');
            }
            alert(result.message || 'Rubrik berhasil dibuat.');
            window.location.reload();
        } catch (error) {
            alert(error.message || 'Terjadi kesalahan saat membuat rubrik.');
            tombolSimpanRubrik.disabled = false;
            tombolSimpanRubrik.innerHTML = teksAwal;
        }
    });

    updateTotal();
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Navigasi tab jenis tugas akhir
    const tabs = document.querySelectorAll('.rubrik-tabs button[data-target]');
    const panels = document.querySelectorAll('.rubrik-panel');
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(item => item.classList.remove('active'));
            panels.forEach(panel => panel.style.display = 'none');
            tab.classList.add('active');
            const target = document.getElementById(tab.dataset.target);
            if (target) target.style.display = 'block';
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
            const peranTerpilih = JSON.parse(this.dataset.peran || '[]');
            formKelompok.querySelectorAll('.edit-peran-penilai').forEach(function (checkbox) {
                checkbox.checked = peranTerpilih.includes(checkbox.value);
            });
            judulKelompok.textContent = 'Edit Kelompok Penilaian';
            tombolSimpan.textContent = 'Perbarui';
        });
    });

    // Simpan tambah atau edit kelompok
    if (formKelompok) formKelompok.addEventListener('submit', async function (event) {
        event.preventDefault();
        const id = idKelompok.value;
        if (!formKelompok.querySelector('input[name="peran_penilai[]"]:checked')) {
            alert('Pilih minimal satu peran penilai.');
            return;
        }
        if (!namaKelompok.value.trim() || !bobotKelompok.value || Number(bobotKelompok.value) <= 0 || Number(bobotKelompok.value) > 100) {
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
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Gagal menyimpan kelompok.');
            alert(result.message || 'Kelompok berhasil disimpan.');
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
            <h6><i class="fas fa-th-large text-primary"></i> Sebaran Bobot CPL</h6>
            <table class="summary-table cpl-summary-table">
                <thead><tr><th>Kode CPL</th><th>Ranah</th><th>Bobot</th></tr></thead>
                
                    <?php
                    $sebaranCPL = [];
                    $totalSebaranCPL = 0;

                    foreach (($rubrikPertama['kelompok'] ?? []) as $kelompok) {
                        foreach (($kelompok['kriteria'] ?? []) as $kriteria) {
                            $kodeCPL = trim((string) ($kriteria['cpl'] ?? ''));
                            $ranahCPL = trim((string) ($kriteria['ranah_cpl'] ?? ''));
                            $bobot = (float) ($kriteria['bobot_kriteria'] ?? 0);

                            if ($kodeCPL === '') {
                                continue;
                            }

                            $key = strtolower($kodeCPL . '|' . $ranahCPL);

                            if (!isset($sebaranCPL[$key])) {
                                $sebaranCPL[$key] = [
                                    'kode' => $kodeCPL,
                                    'ranah' => $ranahCPL,
                                    'bobot' => 0
                                ];
                            }

                            $sebaranCPL[$key]['bobot'] += $bobot;
                            $totalSebaranCPL += $bobot;
                        }
                    }
                    ?>

                    <tbody id="sebaranCplBody">
                        <?php if (!empty($sebaranCPL)): ?>
                            <?php foreach ($sebaranCPL as $item): ?>
                                <tr>
                                    <td><?= esc($item['kode']) ?></td>
                                    <td><?= esc($item['ranah']) ?></td>
                                    <td>
                                        <?= number_format($item['bobot'], 2, ',', '.') ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-muted">
                                    Belum ada data CPL.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                    <tfoot>
                        <tr class="total-row">
                            <td colspan="2">Total Sebaran CPL</td>
                            <td id="totalSebaranCpl">
                                <?= number_format($totalSebaranCPL, 2, ',', '.') ?>%
                            </td>
                        </tr>
                    </tfoot>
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
                        <input type="text" id="nama_kelompok" name="nama_kelompok" class="form-control" placeholder="Contoh: Lembar Penguji" required>
                    </div>
                    <div class="form-group">
                        <label>Peran Penilai <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap" style="gap:10px 16px;">
                            <?php foreach (['Pembimbing Ilmu 1', 'Pembimbing Ilmu 2', 'Penguji', 'Klien', 'Pembimbing Agama'] as $peran): ?>
                                <label style="font-weight:400;display:flex;align-items:center;gap:5px;margin:0;">
                                    <input type="checkbox" name="peran_penilai[]" value="<?= esc($peran, 'attr') ?>" class="edit-peran-penilai"> <?= esc($peran) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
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
        if (!panel) return;

        // 1. Rekap bobot kelompok mengikuti tab jenis tugas akhir yang dipilih.
        const tbody = document.getElementById('rekapBobotBody');
        if (tbody) {
            const kelompok = panel.querySelectorAll('.rubrik-section');
            let total = 0;
            let rows = '';

            kelompok.forEach(function (section, index) {
                const nama = section.querySelector('.rubrik-section-title span:nth-child(3)');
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

        // 2. Sebaran CPL diambil dari baris kriteria pada panel aktif, bukan dari
        //    elemen pertama $rubrikData yang bisa berasal dari jenis tugas lain.
        const cplBody = document.getElementById('sebaranCplBody');
        const cplTotal = document.getElementById('totalSebaranCpl');
        if (!cplBody) return;

        const sebaran = new Map();
        let totalCPL = 0;
        panel.querySelectorAll('.rubric-design-table tbody tr').forEach(function (row) {
            const cells = row.querySelectorAll('td');
            if (cells.length < 4 || row.classList.contains('rubrik-empty-row')) return;

            const chip = cells[1].querySelector('.cpl-chip');
            const ranahEl = cells[1].querySelector('small');
            const kode = chip ? chip.textContent.trim() : '';
            const ranah = ranahEl ? ranahEl.textContent.trim() : '';
            const bobotText = cells[3].textContent.replace('%', '').trim().replace(/\./g, '').replace(',', '.');
            const bobot = Number.parseFloat(bobotText);

            if (!kode || kode === '—' || !Number.isFinite(bobot)) return;
            const key = `${kode.toLowerCase()}|${ranah.toLowerCase()}`;
            if (!sebaran.has(key)) sebaran.set(key, { kode, ranah, bobot: 0 });
            sebaran.get(key).bobot += bobot;
            totalCPL += bobot;
        });

        if (sebaran.size) {
            cplBody.innerHTML = Array.from(sebaran.values()).map(function (item) {
                return `<tr><td>${escapeHtml(item.kode)}</td><td>${escapeHtml(item.ranah)}</td><td>${item.bobot.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2})}%</td></tr>`;
            }).join('');
        } else {
            cplBody.innerHTML = '<tr><td colspan="3" class="text-muted">Belum ada data CPL pada jenis tugas akhir ini.</td></tr>';
        }
        if (cplTotal) cplTotal.textContent = totalCPL.toLocaleString('id-ID', {minimumFractionDigits:2, maximumFractionDigits:2}) + '%';
    }

    document.querySelectorAll('.rubrik-tabs button[data-target]').forEach(function (tab) {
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

    const tabs = document.querySelectorAll('.rubrik-tabs button[data-target]');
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
// Pengelolaan isi rubrik diperbolehkan pada status Draft dan Nonaktif (arsip). Status Aktif dikunci.
document.addEventListener('DOMContentLoaded', function () {
    function statusPanel(element) {
        // Kontrol di dalam panel langsung memakai status panel tersebut.
        let panel = element.closest('.rubrik-panel');

        // Tombol utama dan form ringkasan berada di luar panel.
        // Ambil panel dari tab yang sedang aktif, bukan status prodi lain.
        if (!panel) {
            const tabAktif = document.querySelector('.rubrik-tabs button.active[data-target]');
            panel = tabAktif ? document.getElementById(tabAktif.dataset.target) : null;
        }

        if (!panel) return '';
        const tombolStatus = panel.querySelector('.btn-aktifkan-rubrik, .btn-nonaktifkan-rubrik');
        return tombolStatus ? String(tombolStatus.dataset.status || '').toLowerCase() : '';
    }

    function bolehKelola(element) {
        const status = statusPanel(element);
        if (status === 'draft' || status === 'arsip') return true;
        if (status === 'aktif') {
            alert('Rubrik masih Aktif. Nonaktifkan rubrik terlebih dahulu sebelum menambah, mengedit, atau menghapus data.');
        } else {
            alert('Status rubrik belum tersedia. Buat rubrik terlebih dahulu.');
        }
        return false;
    }

    document.addEventListener('click', function (event) {
        const target = event.target.closest(
            '.btn-tambah-kelompok-utama, .btn-edit-kelompok, .btn-hapus-kelompok, .btn-tambah-kriteria, .btn-edit-kriteria, .btn-hapus-kriteria'
        );
        if (!target) return;
        if (!bolehKelola(target)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form.matches('.formRentangTingkat, #formKelompok, #formTambahKelompok, #formKonversi')) {
            if (!bolehKelola(form)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }
    }, true);
});

// Handler aktivasi dan nonaktifkan rubrik, mengikuti implementasi PdSI.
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


<script>
// Pertahankan tab jenis tugas akhir setelah tambah, edit, hapus, atau reload halaman.
document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'rubrik_ti_tab_aktif';
    const tabs = document.querySelectorAll('.rubrik-tabs button[data-target]');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            sessionStorage.setItem(storageKey, tab.dataset.target);
        });
    });

    const targetTersimpan = sessionStorage.getItem(storageKey);
    if (!targetTersimpan) return;

    const tabTersimpan = Array.from(tabs).find(function (tab) {
        return tab.dataset.target === targetTersimpan;
    });

    if (tabTersimpan && !tabTersimpan.classList.contains('active')) {
        // Handler tab yang sudah ada ikut memperbarui panel, rekap CPL, dan konversi.
        tabTersimpan.click();
    }
});
</script>


<?= $this->endSection(); ?>
