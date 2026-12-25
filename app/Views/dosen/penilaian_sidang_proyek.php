<?php
/**
 * View pengarah penilaian sidang proyek.
 * Tampilan TI dan PDSI dipisah agar perubahan UI tidak saling memengaruhi.
 */
$inisialProdiPengarah = strtolower(trim((string) ($inisialProdi ?? '')));
$viewPenilaianPengarah = ($inisialProdiPengarah === 'ti')
    ? 'dosen/penilaian_sidang_ti'
    : 'dosen/penilaian_sidang_pdsi';

echo view($viewPenilaianPengarah, get_defined_vars());
