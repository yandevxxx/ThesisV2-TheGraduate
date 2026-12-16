<?php

$inisialProdi = strtoupper(trim($prodi['inisial'] ?? ''));

if (in_array($inisialProdi, ['TI', 'TEKNIK INFORMATIKA'])) {

    // Tampilan khusus Teknik Informatika
    echo view('kaprodi/rubrik_ti', [
        'title'     => $title,
        'prodi'     => $prodi,
        'rubrikData'=> $rubrikData
    ]);

} elseif (in_array($inisialProdi, [
    'PDSI',
    'PERPUSTAKAAN & SAINS INFORMASI'
])) {

    // Tampilan khusus PdSI
    echo view('kaprodi/rubrik_pdsi', [
        'title'      => $title,
        'prodi'      => $prodi,
        'rubrikData' => $rubrikData
    ]);

} else {

    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
        'Tampilan Rubrik untuk program studi ini belum tersedia.'
    );

}
