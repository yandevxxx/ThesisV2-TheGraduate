<?php
/**
 * B-32: isian Data Tambahan (HP baru, Gmail, LinkedIn) di halaman SKL.
 * Nama isian Gmail tetap "email_notifikasi" (kompatibel dengan B-52 / B-21b).
 *
 * @var array $prefill ['no_hp' => ..., 'email' => ..., 'linkedin' => ...]
 */
$prefill = $prefill ?? ['no_hp' => '', 'email' => '', 'linkedin' => ''];
$nilai   = static function (string $field, string $key) use ($prefill): string {
    $old = old($field);

    return $old !== null ? (string) $old : (string) ($prefill[$key] ?? '');
};
?>
<div class="form-row data-tambahan-fields">
    <div class="form-group col-md-6">
        <label for="no_hp" class="font-weight-bold text-gray-800 mb-1">Nomor HP Terbaru <span class="text-danger">*</span></label>
        <input type="tel" class="form-control" id="no_hp" name="no_hp" maxlength="20" required inputmode="tel"
               placeholder="contoh: 081234567890"
               value="<?= esc($nilai('no_hp', 'no_hp'), 'attr') ?>">
        <small class="form-text text-muted">Nomor seluler Indonesia aktif, diawali 08 atau +628 (10-15 digit).</small>
    </div>
    <div class="form-group col-md-6">
        <label for="email_notifikasi" class="font-weight-bold text-gray-800 mb-1">Gmail Terbaru <span class="text-danger">*</span></label>
        <input type="email" class="form-control" id="email_notifikasi" name="email_notifikasi" maxlength="150" required
               placeholder="contoh: namaanda@gmail.com"
               value="<?= esc($nilai('email_notifikasi', 'email'), 'attr') ?>">
        <small class="form-text text-muted">Tujuan notifikasi email sistem, termasuk saat SKL resmi siap diunduh.</small>
    </div>
    <div class="form-group col-md-12 mb-0">
        <label for="linkedin" class="font-weight-bold text-gray-800 mb-1">LinkedIn Terbaru <small class="text-muted">(opsional)</small></label>
        <input type="text" class="form-control" id="linkedin" name="linkedin" maxlength="255"
               placeholder="contoh: https://www.linkedin.com/in/nama-anda"
               value="<?= esc($nilai('linkedin', 'linkedin'), 'attr') ?>">
    </div>
</div>
