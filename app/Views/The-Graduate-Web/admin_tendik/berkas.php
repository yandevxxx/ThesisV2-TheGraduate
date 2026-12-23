<?= $this->extend("The-Graduate-Web/layout/template"); ?>

<?= $this->section("content"); ?>

<!-- Begin of Content -->
<?php
use App\Libraries\BerkasMahasiswa;
use App\Models\SemesterGraduateModel;

/*
 * B-70 s.d. B-76 - Berkas mahasiswa terplot (SK Yudisium).
 * Tombol berwarna = sudah tersedia (klik untuk melihat, ikon unduh untuk mengunduh); abu-abu = belum tersedia.
 * SKL diambil dari SKL resmi yang dikirim lewat SKL Kelola, jadi tidak diunggah di sini.
 */
$mahasiswa        = $mahasiswa ?? [];
$petaBerkas       = $petaBerkas ?? [];
$daftarSemester   = $daftarSemester ?? [];
$selectedSemester = (string) ($selectedSemester ?? 'SEMUA');
$kataCari         = (string) ($kataCari ?? '');
$maksMb           = BerkasMahasiswa::MAKS_KB / 1024;
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><i class="fas fa-folder-open text-primary mr-2"></i>Berkas Mahasiswa</h1>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Berkas Mahasiswa Terplot</h6>
        <span class="badge badge-primary px-3 py-2 mt-1 mt-sm-0">Total: <?= count($mahasiswa) ?> Mahasiswa</span>
    </div>
    <div class="card-body">

        <form class="form-row align-items-end mb-3" method="get" action="<?= base_url('graduate/berkas') ?>">
            <div class="col-md-4 col-sm-6 mb-2">
                <label class="small font-weight-bold text-gray-700 mb-1" for="semester">Semester</label>
                <select class="custom-select custom-select-sm" id="semester" name="semester">
                    <option value="SEMUA" <?= $selectedSemester === 'SEMUA' ? 'selected' : '' ?>>Semua Semester</option>
                    <?php foreach ($daftarSemester as $s): ?>
                    <option value="<?= esc($s['kode'], 'attr') ?>" <?= $selectedSemester === $s['kode'] ? 'selected' : '' ?>>
                        <?= esc(SemesterGraduateModel::formatNama($s['nama'] ?? null, $s['kode'])) ?><?= strtoupper((string) ($s['status'] ?? '')) === 'AKTIF' ? ' (Aktif)' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5 col-sm-6 mb-2">
                <label class="small font-weight-bold text-gray-700 mb-1" for="cari">Cari Mahasiswa</label>
                <input type="text" class="form-control form-control-sm" id="cari" name="cari" placeholder="Cari NPM / nama..." value="<?= esc($kataCari, 'attr') ?>">
            </div>
            <div class="col-md-3 mb-2">
                <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-filter fa-sm mr-1"></i> Terapkan</button>
            </div>
        </form>

        <p class="small text-muted mb-2">
            <i class="fas fa-info-circle mr-1"></i>Klik tombol berwarna untuk melihat berkas, ikon <i class="fas fa-download fa-xs"></i> untuk mengunduh.
            Berkas yang diunggah berupa PDF, maksimal <?= esc(rtrim(rtrim(number_format($maksMb, 1), '0'), '.')) ?> MB. SKL mengikuti SKL resmi yang dikirim di menu SKL Kelola.
        </p>

        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead class="thead-light">
                    <tr class="text-center">
                        <th style="width: 4%;">No</th>
                        <th style="width: 11%;">NPM</th>
                        <th style="width: 20%;">Nama Mahasiswa</th>
                        <th style="width: 55%;">Berkas</th>
                        <th style="width: 10%;">Upload</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mahasiswa)): ?>
                    <tr class="text-center">
                        <td colspan="5" class="text-gray-500 py-4"><?= $kataCari !== '' ? 'Mahasiswa tidak ditemukan.' : 'Belum ada mahasiswa terplot pada semester ini.' ?></td>
                    </tr>
                    <?php endif; ?>

                    <?php $no = 1; foreach ($mahasiswa as $m): $npm = (string) $m['npm']; $ada = $petaBerkas[$npm] ?? []; ?>
                    <tr class="text-center">
                        <td class="align-middle"><?= $no++ ?></td>
                        <td class="align-middle"><?= esc($npm) ?></td>
                        <td class="text-left align-middle">
                            <span class="font-weight-bold text-gray-800"><?= esc($m['nama']) ?></span>
                            <?php if (($m['prodi'] ?? '') !== ''): ?><small class="d-block text-muted"><?= esc($m['prodi']) ?></small><?php endif; ?>
                        </td>
                        <td class="align-middle">
                            <?php foreach (BerkasMahasiswa::DOKUMEN as $jenis => $doc): ?>
                                <?php if (isset($ada[$jenis])): ?>
                                <div class="btn-group m-1" role="group">
                                    <a class="btn btn-sm btn-<?= $doc['color'] ?>" href="<?= base_url('graduate/berkas/lihat/' . rawurlencode($npm) . '/' . $jenis) ?>" target="_blank" rel="noopener" title="Lihat <?= esc($doc['label'], 'attr') ?>"><?= esc($doc['label']) ?></a>
                                    <a class="btn btn-sm btn-<?= $doc['color'] ?> border-left" href="<?= base_url('graduate/berkas/unduh/' . rawurlencode($npm) . '/' . $jenis) ?>" title="Unduh <?= esc($doc['label'], 'attr') ?>" aria-label="Unduh <?= esc($doc['label'], 'attr') ?>"><i class="fas fa-download fa-xs"></i></a>
                                </div>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary m-1" disabled title="<?= esc($doc['label'], 'attr') ?> belum tersedia"><?= esc($doc['label']) ?></button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </td>
                        <td class="align-middle">
                            <div class="dropdown d-inline-block">
                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fas fa-upload fa-fw"></i> Upload
                                </button>
                                <div class="dropdown-menu dropdown-menu-right text-left">
                                    <?php foreach (BerkasMahasiswa::JENIS_UNGGAH as $jenis): $doc = BerkasMahasiswa::DOKUMEN[$jenis]; ?>
                                    <a class="dropdown-item btn-unggah-berkas" href="#"
                                       data-npm="<?= esc($npm, 'attr') ?>" data-nama="<?= esc($m['nama'], 'attr') ?>"
                                       data-jenis="<?= esc($jenis, 'attr') ?>" data-label="<?= esc($doc['label'], 'attr') ?>" data-ganti="<?= isset($ada[$jenis]) ? '1' : '0' ?>">
                                        <i class="fas <?= isset($ada[$jenis]) ? 'fa-sync-alt text-muted' : 'fa-upload' ?> fa-fw mr-1"></i><?= esc($doc['label']) ?><?= isset($ada[$jenis]) ? ' <small class="text-muted">(ganti)</small>' : '' ?>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal unggah berkas -->
<div class="modal fade" id="modalUnggahBerkas" tabindex="-1" role="dialog" aria-labelledby="modalUnggahBerkasLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" method="post" action="<?= base_url('graduate/berkas/unggah') ?>" enctype="multipart/form-data" id="formUnggahBerkas">
            <?= csrf_field() ?>
            <input type="hidden" name="npm" id="unggahNpm">
            <input type="hidden" name="jenis" id="unggahJenis">
            <input type="hidden" name="semester" value="<?= esc($selectedSemester, 'attr') ?>">
            <input type="hidden" name="cari" value="<?= esc($kataCari, 'attr') ?>">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="modalUnggahBerkasLabel"><i class="fas fa-upload mr-2"></i> Unggah <span id="unggahLabel"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Mahasiswa: <strong id="unggahNama"></strong> (<span id="unggahNpmTeks"></span>)</p>
                <div class="alert alert-warning small py-2 d-none" id="unggahGanti">Berkas ini sudah ada. Unggahan baru akan <strong>menggantikan</strong> berkas lama.</div>
                <div class="form-group mb-1">
                    <label class="small font-weight-bold" for="unggahFile">Berkas PDF</label>
                    <input type="file" class="form-control-file" id="unggahFile" name="berkas" accept="application/pdf,.pdf" required>
                </div>
                <small class="text-muted">Hanya PDF, maksimal <?= esc(rtrim(rtrim(number_format($maksMb, 1), '0'), '.')) ?> MB.</small>
                <div class="text-danger small mt-2 d-none" id="unggahError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-upload fa-sm mr-1"></i> Unggah</button>
            </div>
        </form>
    </div>
</div>

<!-- End of Content -->

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<?php $flashMessage = session()->getFlashdata('message'); ?>
<script>
$(function () {
    <?php if (is_array($flashMessage) && ! empty($flashMessage['text'])): ?>
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: <?= json_encode((string) ($flashMessage['icon'] ?? 'info')) ?>,
            title: <?= json_encode((string) ($flashMessage['title'] ?? 'Informasi')) ?>,
            text: <?= json_encode((string) $flashMessage['text']) ?>,
            confirmButtonColor: '#1C476C'
        });
    }
    <?php endif; ?>

    var maksByte = <?= (int) BerkasMahasiswa::MAKS_KB ?> * 1024;

    $(document).on('click', '.btn-unggah-berkas', function (e) {
        e.preventDefault();
        var d = $(this).data();
        $('#unggahNpm').val(d.npm);
        $('#unggahJenis').val(d.jenis);
        $('#unggahLabel').text(d.label);
        $('#unggahNama').text(d.nama);
        $('#unggahNpmTeks').text(d.npm);
        $('#unggahGanti').toggleClass('d-none', String(d.ganti) !== '1');
        $('#unggahFile').val('');
        $('#unggahError').addClass('d-none').text('');
        $('#modalUnggahBerkas').modal('show');
    });

    // Pemeriksaan awal di browser; server tetap memeriksa ulang format dan ukuran.
    $('#formUnggahBerkas').on('submit', function (e) {
        var f = $('#unggahFile')[0].files[0];
        var pesan = '';
        if (!f) {
            pesan = 'Pilih berkas PDF terlebih dahulu.';
        } else if (!/\.pdf$/i.test(f.name)) {
            pesan = 'Format file tidak diizinkan. Hanya PDF.';
        } else if (f.size > maksByte) {
            pesan = 'Ukuran berkas melebihi batas maksimal (' + (maksByte / 1048576) + ' MB).';
        }
        if (pesan !== '') {
            e.preventDefault();
            $('#unggahError').removeClass('d-none').text(pesan);
        }
    });
});
</script>
<?= $this->endSection(); ?>
