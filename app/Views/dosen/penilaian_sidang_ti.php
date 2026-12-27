<?php
/**
 * Dispatcher penilaian sidang Dosen TI.
 * Form dipilih otomatis berdasarkan jenis tugas akhir mahasiswa.
 * Tidak menampilkan modal pemilihan rubrik.
 */

$detail = $detailSidangSkripsi ?? [];

// Ambil jenis tugas akhir langsung dari data sidang/mahasiswa.
$jenisRaw = trim((string) (
    $detail['jenis_skripsi']
    ?? $detail['nama_jenis_tugas_akhir']
    ?? $detail['jenis_tugas_akhir']
    ?? ''
));

$jenisNormal = strtolower($jenisRaw);
$jenisNormal = preg_replace('/\s+/', ' ', $jenisNormal);

// Tentukan file form berdasarkan jenis tugas akhir.
if (strpos($jenisNormal, 'proyek') !== false) {
    $jenisRubrikDipilih = 'proyek';
    $fileRubrik = 'proyek';
    $judulRubrik = 'Proyek Akhir';
} elseif (
    strpos($jenisNormal, 'publikasi') !== false ||
    strpos($jenisNormal, 'ilmiah') !== false
) {
    $jenisRubrikDipilih = 'publikasi-ilmiah';
    $fileRubrik = 'publikasi';
    $judulRubrik = 'Publikasi Ilmiah';
} elseif (strpos($jenisNormal, 'skripsi') !== false) {
    $jenisRubrikDipilih = 'skripsi';
    $fileRubrik = 'skripsi';
    $judulRubrik = 'Skripsi';
} else {
    echo '<div class="alert alert-danger m-3">';
    echo '<strong>Jenis tugas akhir mahasiswa tidak dikenali.</strong><br>';
    echo 'Nilai jenis tugas akhir yang diterima: ' . esc($jenisRaw !== '' ? $jenisRaw : '(kosong)');
    echo '<br>Pastikan controller mengirimkan detailSidangSkripsi dengan field jenis_skripsi.';
    echo '</div>';
    return;
}

// Normalisasi peran dosen.
$roleRaw = trim((string) ($peranPenilai ?? ''));
$role = strtolower(preg_replace('/\s+/', ' ', $roleRaw));

if (
    $role === 'penguji' ||
    strpos($role, 'penguji ilmu') !== false ||
    strpos($role, 'dosen penguji') !== false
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
    echo '<div class="alert alert-danger m-3">';
    echo '<strong>Role dosen TI belum dikenali.</strong><br>';
    echo 'Nilai peran yang diterima: ' . esc($roleRaw !== '' ? $roleRaw : '(kosong)');
    echo '</div>';
    return;
}

// Role Klien hanya boleh menilai Proyek Akhir.
if ($folderRole === 'ti_klien' && $jenisRubrikDipilih !== 'proyek') {
    echo '<div class="alert alert-warning m-3">';
    echo 'Role Klien hanya tersedia untuk penilaian Proyek Akhir.';
    echo '</div>';
    return;
}

// Buka form sesuai role dan jenis tugas akhir.
$viewRubrik = 'dosen/' . $folderRole . '/' . $fileRubrik;

$dataView = get_defined_vars();
$dataView['jenisRubrik'] = $jenisRubrikDipilih;
$dataView['judulRubrik'] = $judulRubrik;
$dataView['namaRole'] = $namaRole;

echo view($viewRubrik, $dataView);
