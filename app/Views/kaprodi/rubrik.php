
<?= $this->extend('layout/template'); ?>
<?= $this->section('content'); ?>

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
</style>

<div class="container-fluid rubrik-page">

    <div class="rubrik-heading">
        <div>
            <h4>Detail Rubrik Penilaian</h4>
            <p>Kelola rubrik, kelompok penilaian, kriteria, dan tingkat capaian penilaian.</p>
        </div>
    </div>

    <!-- TAB JENIS TUGAS AKHIR -->
    <div class="rubrik-tabs" role="tablist">
        <button type="button" class="active" data-target="skripsi">▣ Skripsi</button>
        <button type="button" data-target="proyek">▱ Proyek Akhir</button>
        <button type="button" data-target="publikasi">▤ Publikasi Ilmiah</button>
    </div>

    <!-- PANEL SKRIPSI -->
    <div class="rubrik-panel" id="skripsi">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong>Daftar Kriteria Penilaian</strong>
            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalKelompok">
                <i class="fas fa-plus"></i> Tambah Kelompok Penilaian
            </button>
        </div>

        <?php
        $groups = [
            [
                'name' => 'Teknik dan Sistematika Penulisan',
                'weight' => '20%',
                'criteria' => [
                    ['1.1','Kesinambungan antar alinea, antar bab, dan antar bab dalam susunan skripsi',
                    'Terdapat kesinambungan antar alinea yang sangat baik pada seluruh bab, menciptakan susunan skripsi yang mudah dipahami.',
                    'Terdapat kesinambungan yang baik pada sebagian besar bab, tetapi ada beberapa bagian yang perlu ditingkatkan.',
                    'Terdapat kesinambungan yang kurang baik antar alinea, tetapi masih dapat diperbaiki.',
                    'Kesinambungan tidak jelas, membuat susunan skripsi sulit diikuti.'],
                    ['1.2','Tata cara penulisan pustaka (kepustakaan) dan catatan kaki',
                    'Penggunaan kepustakaan dan catatan kaki sesuai dengan aturan dan konsisten dalam penerapannya.',
                    'Penggunaan kepustakaan dan catatan kaki sudah baik, dengan sedikit kesalahan.',
                    'Penggunaan kepustakaan dan catatan kaki belum konsisten.',
                    'Penggunaan kepustakaan dan catatan kaki tidak sesuai aturan.'],
                    ['1.3','Kebersihan dan kerapihan tulisan',
                    'Tata letak, huruf, dan spasi sangat rapi, menciptakan presentasi visual yang profesional.',
                    'Tata letak, huruf, dan spasi cukup rapi, meskipun terdapat sedikit perbaikan.',
                    'Tata letak, huruf, dan spasi perlu perbaikan untuk mencapai presentasi visual yang baik.',
                    'Tata letak, huruf, dan spasi sangat tidak rapi, mengganggu penyampaian informasi.']
                ]
            ],
            [
                'name' => 'Isi Tulisan',
                'weight' => '25%',
                'criteria' => [
                    ['2.1','Kejelasan rumusan permasalahan',
                    'Rumusan permasalahan sangat jelas, padat dan terdefinisi dengan sangat baik.',
                    'Rumusan permasalahan cukup jelas, meskipun ada beberapa kekurangan.',
                    'Rumusan permasalahan kurang jelas dan memerlukan klarifikasi.',
                    'Rumusan permasalahan sangat tidak jelas dan membingungkan.'],
                    ['2.2','Kesesuaian kajian teori dengan judul skripsi',
                    'Kajian teori sangat relevan dan mendukung judul skripsi.',
                    'Kajian teori cukup relevan dengan judul skripsi.',
                    'Kajian teori kurang relevan dengan judul skripsi.',
                    'Kajian teori tidak relevan dengan judul skripsi.'],
                    ['2.3','Kemampuan membuat analisa dan pembahasan',
                    'Kemampuan membuat analisa dan pembahasan sangat baik dan mendalam.',
                    'Analisis dan pembahasan cukup baik dengan beberapa kelemahan.',
                    'Analisis dan pembahasan kurang mendalam.',
                    'Analisis dan pembahasan sangat tidak tepat.']
                ]
            ],
            [
                'name' => 'Penyajian Lisan',
                'weight' => '15%',
                'criteria' => [
                    ['3.1','Penyajian sesuai dengan waktu yang disediakan',
                    'Menyajikan dengan sangat tepat waktu, tanpa melewati atau kurang dari batas waktu.',
                    'Menyajikan dengan hampir sesuai waktu yang ditentukan.',
                    'Penyajian kurang tepat waktu.',
                    'Penyajian sangat jauh dari waktu yang ditentukan.'],
                    ['3.2','Relevansi penyajian dengan isi skripsi',
                    'Setiap bagian penyajian sangat relevan dengan isi skripsi.',
                    'Sebagian besar penyajian relevan dengan isi skripsi.',
                    'Hubungan antar isi penyajian dan skripsi kurang tepat.',
                    'Penyajian tidak relevan dengan isi skripsi.'],
                    ['3.3','Cara penyajian',
                    'Penyajian sangat lancar, jelas, dan didukung alat peraga yang tepat.',
                    'Penyajian cukup lancar dan jelas.',
                    'Penyajian kurang lancar dan kurang jelas.',
                    'Penyajian sangat terputus-putus dan tidak komunikatif.']
                ]
            ],
            [
                'name' => 'Tanya Jawab',
                'weight' => '40%',
                'criteria' => [
                    ['4.1','Pengetahuan umum yang berhubungan dengan bidang tulisan',
                    'Mahasiswa menjelaskan keterkaitan materi dengan pengetahuan umum dengan sangat baik.',
                    'Mahasiswa menjelaskan keterkaitan materi dengan pengetahuan umum dengan cukup baik.',
                    'Mahasiswa menjelaskan keterkaitan materi dengan pengetahuan umum secara terbatas.',
                    'Mahasiswa tidak bisa menjelaskan keterkaitan materi dengan pengetahuan umum.'],
                    ['4.2','Pengetahuan khusus tentang isi tulisan',
                    'Mahasiswa memiliki pemahaman khusus yang mendalam pada seluruh isi tulisan.',
                    'Mahasiswa memiliki pemahaman khusus pada sebagian besar isi tulisan.',
                    'Mahasiswa hanya memiliki sebagian kecil pemahaman tentang isi tulisan.',
                    'Mahasiswa tidak memiliki pemahaman khusus tentang isi tulisan.'],
                    ['4.3','Ketepatan menjawab',
                    'Mahasiswa menjawab pertanyaan dengan sangat tepat dan mendalam.',
                    'Mahasiswa memberikan jawaban yang cukup tepat.',
                    'Mahasiswa memberikan jawaban kurang tepat dan kurang mendalam.',
                    'Mahasiswa memberikan jawaban yang tidak tepat atau tidak menjawab.']
                ]
            ]
        ];
        ?>

        <?php foreach ($groups as $index => $group): ?>
        <div class="rubrik-section">
            <div class="rubrik-section-head">
                <div class="rubrik-section-title">
                    <span class="number"><?= $index + 1 ?>.</span>
                    <span><?= esc($group['name']) ?></span>
                    <span class="rubrik-weight">Bobot <?= esc($group['weight']) ?></span>
                </div>
                <div class="rubrik-actions">
                    <button data-toggle="modal" data-target="#modalKelompok"><i class="fas fa-edit"></i> Edit Kelompok</button>
                    <button class="delete" onclick="alert('Fitur hapus belum diaktifkan.')"><i class="fas fa-trash"></i> Hapus Kelompok</button>
                    <button data-toggle="modal" data-target="#modalKriteria"><i class="fas fa-plus"></i> Tambah Kriteria</button>
                </div>
            </div>

            <div class="rubrik-table-wrap">
                <table class="rubrik-table">
                    <thead>
                        <tr>
                            <th class="th-neutral" rowspan="2">No.</th>
                            <th class="th-neutral" rowspan="2">Kriteria Penilaian</th>
                            <th colspan="4">Tingkat Capaian dan Penjelasan</th>
                            <th class="th-neutral" rowspan="2">Aksi</th>
                        </tr>
                        <tr>
                            <th class="th-green">Sangat Memuaskan<br>85 - 100<br>A</th>
                            <th class="th-blue">Memuaskan<br>70 - 84,99<br>A-, AB, B+</th>
                            <th class="th-yellow">Kurang Memuaskan<br>55 - 69,99<br>B, B-</th>
                            <th class="th-red">Tidak Memuaskan<br>&lt; 55<br>B-</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($group['criteria'] as $criterion): ?>
                        <tr>
                            <td><?= esc($criterion[0]) ?></td>
                            <td><?= esc($criterion[1]) ?></td>
                            <?php for ($i = 2; $i <= 5; $i++): ?>
                                <td><?= esc($criterion[$i]) ?></td>
                            <?php endfor; ?>
                            <td class="action-cell">
                                <button class="row-action" title="Edit" data-toggle="modal" data-target="#modalKriteria"><i class="fas fa-pen"></i></button>
                                <button class="row-action delete" title="Hapus" onclick="alert('Fitur hapus belum diaktifkan.')"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- PANEL PROYEK AKHIR -->
    <div class="rubrik-panel" id="proyek" style="display:none;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong>Daftar Kriteria Penilaian</strong>
            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalKelompok"><i class="fas fa-plus"></i> Tambah Kelompok Penilaian</button>
        </div>
        <div class="rubrik-section">
            <div class="rubrik-section-head">
                <div class="rubrik-section-title">1. Penilaian Proyek Akhir <span class="rubrik-weight">Bobot 100%</span></div>
                <div class="rubrik-actions">
                    <button data-toggle="modal" data-target="#modalKelompok">Edit Kelompok</button>
                    <button class="delete">Hapus Kelompok</button>
                    <button data-toggle="modal" data-target="#modalKriteria">+ Tambah Kriteria</button>
                </div>
            </div>
            <div class="p-4 text-center text-muted">Belum ada data rubrik Proyek Akhir. Tambahkan kelompok penilaian untuk memulai.</div>
        </div>
    </div>

    <!-- PANEL PUBLIKASI ILMIAH -->
    <div class="rubrik-panel" id="publikasi" style="display:none;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <strong>Daftar Kriteria Penilaian</strong>
            <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalKelompok"><i class="fas fa-plus"></i> Tambah Kelompok Penilaian</button>
        </div>
        <div class="rubrik-section">
            <div class="rubrik-section-head">
                <div class="rubrik-section-title">1. Penilaian Publikasi Ilmiah <span class="rubrik-weight">Bobot 100%</span></div>
                <div class="rubrik-actions">
                    <button data-toggle="modal" data-target="#modalKelompok">Edit Kelompok</button>
                    <button class="delete">Hapus Kelompok</button>
                    <button data-toggle="modal" data-target="#modalKriteria">+ Tambah Kriteria</button>
                </div>
            </div>
            <div class="p-4 text-center text-muted">Belum ada data rubrik Publikasi Ilmiah. Tambahkan kelompok penilaian untuk memulai.</div>
        </div>
    </div>

    <!-- REKAP DAN KONVERSI -->
    <div class="rubrik-summary">
        <div class="summary-card">
            <h6><i class="fas fa-chart-pie text-primary"></i> Rekap Bobot Penilaian</h6>
            <table class="summary-table">
                <thead><tr><th>No.</th><th>Kelompok Penilaian</th><th>Bobot</th></tr></thead>
                <tbody>
                    <tr><td>1.</td><td>Teknik dan Sistematika Penulisan</td><td>0,20 (20%)</td></tr>
                    <tr><td>2.</td><td>Isi Tulisan</td><td>0,25 (25%)</td></tr>
                    <tr><td>3.</td><td>Penyajian Lisan</td><td>0,15 (15%)</td></tr>
                    <tr><td>4.</td><td>Tanya Jawab</td><td>0,40 (40%)</td></tr>
                    <tr class="total-row"><td colspan="2">Total</td><td>1,00 (100%)</td></tr>
                </tbody>
            </table>
        </div>

        <div class="summary-card">
            <h6><i class="fas fa-trophy text-primary"></i> Konversi Nilai Akhir</h6>
            <table class="summary-table">
                <thead><tr><th>Rentang Skor (Skala 100)</th><th>Angka</th><th>Huruf</th><th>Arti Status</th></tr></thead>
                <tbody>
                    <?php
                    $grades = [
                        ['80 - 100','4,00','A','Lulus',true],
                        ['76,25 - 79,99','3,75','A-','Lulus',true],
                        ['72,5 - 76,24','3,50','AB','Lulus',true],
                        ['68,75 - 72,49','3,25','B+','Lulus',true],
                        ['65 - 68,74','3,00','B','Lulus',true],
                        ['61,25 - 64,99','2,75','B-','Tidak Lulus',false],
                        ['57,5 - 61,24','2,50','BC','Tidak Lulus',false],
                        ['53,75 - 57,49','2,25','C+','Tidak Lulus',false],
                        ['50 - 53,74','2,00','C','Tidak Lulus',false],
                        ['46,25 - 49,99','1,75','C-','Tidak Lulus',false],
                        ['42,5 - 46,24','1,50','CD','Tidak Lulus',false],
                        ['38,75 - 42,49','1,25','D+','Tidak Lulus',false],
                        ['35 - 38,74','1,00','D','Tidak Lulus',false],
                        ['0 - 34,99','0,00','E','Tidak Lulus',false]
                    ];
                    foreach ($grades as $grade):
                    ?>
                    <tr>
                        <td><?= esc($grade[0]) ?></td>
                        <td><?= esc($grade[1]) ?></td>
                        <td><?= esc($grade[2]) ?></td>
                        <td class="<?= $grade[4] ? 'pass' : 'fail' ?>"><?= esc($grade[3]) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL KELOMPOK -->
<div class="modal fade" id="modalKelompok" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kelompok Penilaian</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Kelompok Penilaian</label>
                    <input type="text" class="form-control" placeholder="Masukkan nama kelompok">
                </div>
                <div class="form-group">
                    <label>Bobot (%)</label>
                    <input type="number" class="form-control" placeholder="Contoh: 20">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button class="btn btn-primary" onclick="alert('Penyimpanan belum diaktifkan.')">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL KRITERIA -->
<div class="modal fade" id="modalKriteria" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kriteria Penilaian</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Kode Kriteria</label>
                    <input type="text" class="form-control" placeholder="Contoh: 1.1">
                </div>
                <div class="form-group">
                    <label>Nama Kriteria Penilaian</label>
                    <input type="text" class="form-control" placeholder="Masukkan nama kriteria">
                </div>
                <hr>
                <h6 class="font-weight-bold mb-3">Tingkat Capaian dan Penjelasan</h6>
                <?php
                $levels = [
                    ['Sangat Memuaskan','success'],
                    ['Memuaskan','primary'],
                    ['Kurang Memuaskan','warning'],
                    ['Tidak Memuaskan','danger']
                ];
                foreach ($levels as $level):
                ?>
                <div class="form-group">
                    <label class="text-<?= $level[1] ?> font-weight-bold"><?= esc($level[0]) ?></label>
                    <textarea class="form-control" rows="2" placeholder="Masukkan deskripsi penilaian"></textarea>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button class="btn btn-primary" onclick="alert('Penyimpanan belum diaktifkan.')">Simpan Kriteria</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabs = document.querySelectorAll('.rubrik-tabs button');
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
});
</script>

<?= $this->endSection(); ?>