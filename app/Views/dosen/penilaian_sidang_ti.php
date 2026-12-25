
<?php
/**
 * ini view penilaian sidang ti.
 * Dispatcher khusus penilaian sidang Dosen TI.
 * Memilih folder berdasarkan peran dosen, lalu memilih form berdasarkan jenis tugas akhir.
 * View PDSI dan controller tidak disentuh.
 */

$roleRaw = trim((string) ($peranPenilai ?? ''));
$role = strtolower($roleRaw);
$role = preg_replace('/\s+/', ' ', $role);

// Normalisasi nama peran.
if (
    $role === 'penguji' ||
    strpos($role, 'penguji ilmu') !== false
) {
    $folderRole = 'ti_penguji_ilmu';
    $namaRole = 'Penguji Ilmu';

} elseif (
    strpos($role, 'penguji agama') !== false ||
    strpos($role, 'pembimbing agama') !== false
) {
    $folderRole = 'ti_penguji_agama';
    $namaRole = 'Penguji Agama';

} elseif (strpos($role, 'klien') !== false) {
    $folderRole = 'ti_klien';
    $namaRole = 'Klien';

} elseif (
    strpos($role, 'pembimbing proyek') !== false ||
    strpos($role, 'pembimbing ilmu') !== false ||
    strpos($role, 'pembimbing') !== false
) {
    $folderRole = 'ti_pembimbing_proyek';
    $namaRole = 'Pembimbing';

} else {
    $folderRole = null;
    $namaRole = $roleRaw !== '' ? $roleRaw : 'Belum diketahui';
}

// Jenis rubrik yang dipilih melalui parameter URL.
$jenisRubrikDipilih = strtolower(
    trim((string) service('request')->getGet('rubrik'))
);

$opsiRubrik = [
    'skripsi' => [
        'judul' => 'Rubrik Penilaian Skripsi',
        'file' => 'skripsi',
        'icon' => 'fas fa-book-open',
        'warna' => 'blue',
    ],
    'proyek' => [
        'judul' => 'Rubrik Penilaian Proyek',
        'file' => 'proyek',
        'icon' => 'fas fa-tools',
        'warna' => 'green',
    ],
    'publikasi-ilmiah' => [
        'judul' => 'Rubrik Penilaian Publikasi Ilmiah',
        'file' => 'publikasi',
        'icon' => 'fas fa-file-alt',
        'warna' => 'yellow',
    ],
];

// Role Klien hanya mempunyai form Proyek Akhir.
if ($folderRole === 'ti_klien') {
    $opsiRubrik = [
        'proyek' => $opsiRubrik['proyek'],
    ];
}

$rubrikDipilihValid = isset($opsiRubrik[$jenisRubrikDipilih]);

$namaMahasiswaModal = $detailSidangSkripsi['nama_mahasiswa'] ?? '-';
$npmMahasiswaModal = $detailSidangSkripsi['npm'] ?? '-';

// Jika role tidak dikenali.
if ($folderRole === null) {
    echo '<div class="alert alert-danger m-3">';
    echo '<strong>Role dosen TI belum dikenali.</strong><br>';
    echo 'Nilai peran yang diterima: ' . esc($namaRole);
    echo '<br>Periksa nilai variabel $peranPenilai dari controller.';
    echo '</div>';
    return;
}

// Jika rubrik sudah dipilih, tampilkan halaman sesuai role.
if ($rubrikDipilihValid) {
    $viewRole = 'dosen/' . $folderRole . '/' .
        $opsiRubrik[$jenisRubrikDipilih]['file'];

    echo view($viewRole, get_defined_vars());
    return;
}

// Jika parameter rubrik tidak valid.
if ($jenisRubrikDipilih !== '' && !$rubrikDipilihValid) {
    echo '<div class="alert alert-warning m-3">';
    echo 'Jenis tugas akhir ini belum tersedia untuk role ' .
        esc($namaRole) . '.';
    echo '</div>';
    return;
}
?>

<style>
.ti-rubrik-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.48);
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px;
}

.ti-rubrik-modal {
    width: 100%;
    max-width: 440px;
    background: #fff;
    border-radius: 9px;
    box-shadow: 0 12px 35px rgba(0,0,0,.2);
    overflow: hidden;
}

.ti-rubrik-head {
    padding: 16px 18px 10px;
    display: flex;
    justify-content: space-between;
    border-bottom: 1px solid #edf0f4;
}

.ti-rubrik-head h5 {
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 4px;
}

.ti-rubrik-head p {
    font-size: 11px;
    color: #6c757d;
    margin: 0;
}

.ti-rubrik-close {
    border: 0;
    background: transparent;
    font-size: 19px;
    cursor: pointer;
}

.ti-rubrik-identitas {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    border-bottom: 1px solid #edf0f4;
    font-size: 11px;
}

.ti-rubrik-identitas strong {
    font-size: 12px;
}

.ti-rubrik-identitas .npm {
    border: 1px solid #dce2eb;
    border-radius: 5px;
    padding: 2px 6px;
    margin-left: 5px;
}

.ti-rubrik-role {
    background: #e7f3ff;
    color: #1671b9;
    border-radius: 20px;
    padding: 4px 9px;
    font-size: 10px;
    white-space: nowrap;
}

.ti-rubrik-options {
    padding: 14px 16px 16px;
    display: grid;
    gap: 10px;
}

.ti-rubrik-option {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none !important;
    border: 1px solid #dce3ed;
    border-radius: 9px;
    padding: 11px 10px;
    color: #252b35 !important;
}

.ti-rubrik-option:hover {
    border-color: #1C476C;
    background: #f8fbff;
}

.ti-rubrik-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 30px;
}

.ti-rubrik-icon.blue {
    background: #e1f2ff;
    color: #1671b9;
}

.ti-rubrik-icon.green {
    background: #dcfce9;
    color: #16834b;
}

.ti-rubrik-icon.yellow {
    background: #fff2c7;
    color: #b7791f;
}

.ti-rubrik-option strong {
    font-size: 11px;
    flex: 1;
}

.ti-rubrik-foot {
    background: #f8fafc;
    border-top: 1px solid #edf0f4;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.ti-rubrik-foot small {
    font-size: 10px;
    color: #687385;
}

.ti-rubrik-cancel {
    font-size: 11px;
    padding: 5px 13px;
    border: 1px solid #d7dee8;
    border-radius: 6px;
    background: #fff;
}
</style>

<div class="ti-rubrik-backdrop" id="tiRubrikBackdrop">
    <div class="ti-rubrik-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="tiRubrikTitle">

        <div class="ti-rubrik-head">
            <div>
                <h5 id="tiRubrikTitle">Pilih Jenis Rubrik Penilaian</h5>
                <p>
                    Pilih rubrik sesuai jalur tugas akhir mahasiswa
                    sebelum mengisi nilai.
                </p>
            </div>

            <button type="button"
                    class="ti-rubrik-close"
                    onclick="history.back()"
                    aria-label="Tutup">
                &times;
            </button>
        </div>

        <div class="ti-rubrik-identitas">
            <div>
                <strong><?= esc($namaMahasiswaModal) ?></strong>
                <span class="npm"><?= esc($npmMahasiswaModal) ?></span>
            </div>

            <span class="ti-rubrik-role">
                <?= esc($namaRole) ?>
            </span>
        </div>

        <div class="ti-rubrik-options">
            <?php foreach ($opsiRubrik as $keyRubrik => $opsi): ?>
                <a
                    class="ti-rubrik-option"
                    href="<?= esc(
                        current_url() . '?rubrik=' . rawurlencode($keyRubrik),
                        'attr'
                    ) ?>"
                >
                    <span class="ti-rubrik-icon <?= esc($opsi['warna']) ?>">
                        <i class="<?= esc($opsi['icon']) ?>"></i>
                    </span>

                    <strong><?= esc($opsi['judul']) ?></strong>

                    <i class="fas fa-arrow-right"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="ti-rubrik-foot">
            <small>
                Klik salah satu jenis rubrik untuk membuka formulir penilaian.
            </small>

            <button
                type="button"
                class="ti-rubrik-cancel"
                onclick="history.back()"
            >
                Batal
            </button>
        </div>
    </div>
</div>
