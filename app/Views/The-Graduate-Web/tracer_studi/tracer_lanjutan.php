<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<?php
$tautanTracerLanjutan = (string) ($tautanTracerLanjutan ?? '');
$tautanInputValue     = (string) old('tautan_tracer_lanjutan', $tautanTracerLanjutan);
$tautanDiperbaruiPada = $tautanDiperbaruiPada ?? null;

$flashMessage = session()->getFlashdata('message');
$flashIcon    = is_array($flashMessage) ? ($flashMessage['icon'] ?? 'info') : '';
$flashTitle   = is_array($flashMessage) ? ($flashMessage['title'] ?? '') : '';
$flashText    = is_array($flashMessage) ? ($flashMessage['text'] ?? '') : '';
?>

<?php if ($flashText !== '') : ?>
    <div id="flashdata" data-open="true">
        <p id="icon" hidden><?= esc($flashIcon) ?></p>
        <p id="title" hidden><?= esc($flashTitle) ?></p>
        <p id="text" hidden><?= esc($flashText) ?></p>
    </div>
<?php endif; ?>

<!-- Begin of Content -->
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
    <h1 class="h3 mb-2 mb-md-0 text-gray-800">
        <i class="fas fa-paper-plane text-primary mr-2"></i>Tracer Study Lanjutan
    </h1>
</div>

<div class="alert alert-info border-left-info shadow-sm mb-4" role="alert">
    <div class="d-flex align-items-center">
        <i class="fas fa-info-circle fa-lg text-info mr-3"></i>
        <div>
            Tracer Study Lanjutan diisi wisudawan melalui <strong>tautan formulir online</strong> (misalnya dari website YARSI, Google Form, atau platform kuesioner lainnya). Tautan yang disimpan di sini
            otomatis disertakan pada setiap email notifikasi Tracer Study Lanjutan, baik yang dikirim terjadwal
            (2 tahun sejak SK Yudisium atau jadwal kustom) maupun yang dikirim manual dari halaman
            <a href="<?= base_url('graduate/mahasiswa_wisudawan') ?>" class="font-weight-bold">Mahasiswa Wisudawan</a>.
        </div>
    </div>
</div>

<!-- Card B-38: Tautan Form Tracer Study Lanjutan -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-link mr-1"></i> Tautan Form Tracer Study Lanjutan
        </h6>
        <?php if ($tautanTracerLanjutan !== ''): ?>
            <span class="badge badge-success px-2 py-1 mt-2 mt-md-0"><i class="fas fa-check-circle mr-1"></i> Tautan Aktif Tersimpan</span>
        <?php else: ?>
            <span class="badge badge-warning text-dark px-2 py-1 mt-2 mt-md-0"><i class="fas fa-exclamation-triangle mr-1"></i> Belum Diatur</span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="post" action="<?= base_url('graduate/tracer_studi_lanjutan/tautan') ?>" id="formTautanTracerLanjutan">
            <?= csrf_field() ?>
            <label class="font-weight-bold text-gray-700 small mb-1" for="inputTautanTracer">URL Form Tracer Study Lanjutan</label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-light"><i class="fas fa-link text-info"></i></span>
                </div>
                <input type="url"
                       class="form-control"
                       id="inputTautanTracer"
                       name="tautan_tracer_lanjutan"
                       value="<?= esc($tautanInputValue, 'attr') ?>"
                       placeholder="https://tracer.yarsi.ac.id/... atau tautan form lainnya"
                       maxlength="500"
                       required>
                <div class="input-group-append">
                    <a href="<?= $tautanInputValue !== '' ? esc($tautanInputValue, 'attr') : '#' ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       id="btnUjiTautanTracer"
                       class="btn btn-outline-info <?= $tautanInputValue === '' ? 'disabled' : '' ?>"
                       title="Buka tautan form di tab baru untuk mengecek apakah form aktif &amp; benar">
                        <i class="fas fa-external-link-alt mr-1"></i> Uji Tautan
                    </a>
                    <button type="submit" class="btn btn-primary font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Simpan Tautan
                    </button>
                </div>
            </div>
            <small class="form-text text-muted mt-2">
                Masukkan tautan formulir online yang valid (misalnya dari website YARSI, Google Form, atau platform survei lainnya).
                Klik <strong>Uji Tautan</strong> untuk memastikan form dapat dibuka sebelum disimpan.
                <?php if (! empty($tautanDiperbaruiPada) && strtotime((string) $tautanDiperbaruiPada)): ?>
                    <br>Terakhir diperbarui: <?= esc(date('d/m/Y H:i', strtotime((string) $tautanDiperbaruiPada))) ?>.
                <?php endif; ?>
            </small>
        </form>
    </div>
</div>

<!-- End of Content -->

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script>
$(function () {
    // Perbarui tombol "Uji Tautan" secara live saat URL diketik
    function syncUjiTautanButton() {
        var $input = $('#inputTautanTracer');
        var $btn   = $('#btnUjiTautanTracer');
        var raw    = $.trim($input.val() || '');

        if (!raw) {
            $btn.attr('href', '#').addClass('disabled');
            return;
        }
        var url = /^https?:\/\//i.test(raw) ? raw : ('https://' + raw.replace(/^\/+/, ''));
        $btn.attr('href', url).removeClass('disabled');
    }

    $('#inputTautanTracer').on('input change blur', syncUjiTautanButton);
    syncUjiTautanButton();
});
</script>
<?= $this->endSection(); ?>
