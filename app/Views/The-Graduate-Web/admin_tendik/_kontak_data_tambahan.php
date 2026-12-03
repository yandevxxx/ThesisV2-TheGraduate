<?php
/**
 * B-32: kontak terbaru mahasiswa/alumni untuk Staf.
 * Mengutamakan Data Tambahan; bila belum diisi memakai email biodata.
 *
 * @var array      $m             baris pendaftaran_wisuda
 * @var array|null $dataTambahan  baris data_tambahan_mahasiswa
 */
$dataTambahan = $dataTambahan ?? null;
$emailKontak  = trim((string) ($dataTambahan['email'] ?? '')) !== '' ? (string) $dataTambahan['email'] : (string) ($m['email'] ?? '');
?>
<?php if ($emailKontak !== '') : ?>
    <small class="text-muted d-block"><i class="fas fa-envelope fa-xs mr-1"></i><?= esc($emailKontak) ?></small>
<?php endif; ?>
<?php if (! empty($dataTambahan['no_hp'])) : ?>
    <small class="text-muted d-block"><i class="fas fa-phone fa-xs mr-1"></i><?= esc($dataTambahan['no_hp']) ?></small>
<?php endif; ?>
<?php if (! empty($dataTambahan['linkedin'])) : ?>
    <small class="d-block"><a href="<?= esc($dataTambahan['linkedin'], 'attr') ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-linkedin fa-xs mr-1"></i>LinkedIn</a></small>
<?php endif; ?>
<?php if ($dataTambahan === null) : ?>
    <small class="text-warning d-block font-weight-normal"><i class="fas fa-exclamation-circle fa-xs mr-1"></i>Data tambahan belum diisi</small>
<?php endif; ?>
