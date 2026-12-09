
<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<?php
$daftarVerifikasi = $daftarVerifikasi ?? [];
$daftarPersyaratan = $daftarPersyaratan ?? [];

$belumDiperiksa = 0;
$sedangDiperiksa = 0;
$lengkap = 0;
$tidakLengkap = 0;

foreach ($daftarVerifikasi as $item) {
    switch ($item['status_verifikasi']) {
        case 'BELUM_DIPERIKSA':
            $belumDiperiksa++;
            break;
        case 'PROSES':
            $sedangDiperiksa++;
            break;
        case 'LENGKAP':
            $lengkap++;
            break;
        case 'TIDAK_LENGKAP':
            $tidakLengkap++;
            break;
    }
}
?>

<h1 class="h3 mb-2 text-gray-800">Verifikasi Berkas Fisik</h1>
<p class="mb-4 text-gray-600">
    Kelola pemeriksaan kelengkapan berkas fisik mahasiswa yang mengajukan Tugas Akhir.
</p>

<?php if (session()->getFlashdata('success')) : ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">
            Daftar Verifikasi Berkas
        </h6>

        <button type="button" class="btn btn-primary btn-sm"
                data-toggle="modal" data-target="#modalKelolaPersyaratan">
            <i class="fas fa-cog mr-1"></i> Kelola Persyaratan
        </button>
    </div>

    <div class="card-body">

        <!-- Ringkasan Status -->
        <div class="row mb-4">

            <div class="col-md-3 mb-3">
                <div class="card border-left-secondary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-secondary text-uppercase mb-1">
                            Belum Diperiksa
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $belumDiperiksa ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Sedang Diperiksa
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $sedangDiperiksa ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Berkas Lengkap
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $lengkap ?></div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 mb-3">
                <div class="card border-left-danger shadow h-100 py-2">
                    <div class="card-body">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                            Berkas Tidak Lengkap
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $tidakLengkap ?></div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Filter -->
        <div class="row mb-3">

            <div class="col-md-4">
                <label for="filterStatus">Filter Status Verifikasi</label>
                <select class="form-control" id="filterStatus">
                    <option value="">Semua Status</option>
                    <option value="Belum diperiksa">Belum diperiksa</option>
                    <option value="Sedang diperiksa">Sedang diperiksa</option>
                    <option value="Lengkap">Lengkap</option>
                    <option value="Tidak lengkap">Tidak lengkap</option>
                </select>
            </div>

        </div>

        <!-- Tabel -->
        <div class="table-responsive">

            <table class="table table-bordered" id="tabelVerifikasiBerkas"
                   width="100%" cellspacing="0">

                <thead class="text-center">
                    <tr>
                        <th>No</th>
                        <th>NPM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Jenis Pengajuan</th>
                        <th>Tanggal Penyerahan</th>
                        <th>Status Verifikasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($daftarVerifikasi)) : ?>
                        <?php $counter = 1; ?>

                        <?php foreach ($daftarVerifikasi as $data) : ?>
                            <?php
                                $status = $data['status_verifikasi'];

                                $labelStatus = [
                                    'BELUM_DIPERIKSA' => 'Belum diperiksa',
                                    'PROSES' => 'Sedang diperiksa',
                                    'LENGKAP' => 'Lengkap',
                                    'TIDAK_LENGKAP' => 'Tidak lengkap'
                                ];

                                $warnaStatus = [
                                    'BELUM_DIPERIKSA' => 'secondary',
                                    'PROSES' => 'info',
                                    'LENGKAP' => 'success',
                                    'TIDAK_LENGKAP' => 'danger'
                                ];
                            ?>

                            <tr>
                            <td class="text-center"><?= $counter++ ?></td>
                            <td><?= esc($data['npm']) ?></td>
                            <td><?= esc($data['nama']) ?></td>
                            <td><?= esc($data['jenis_tugas_akhir'] ?? '-') ?></td>

                            <td class="text-center">
                                <?= !empty($data['tanggal_pengajuan_skripsi'])
                                    ? date('d-m-Y', strtotime($data['tanggal_pengajuan_skripsi']))
                                    : '-' ?>
                            </td>

                            <td class="text-center">
                                <span class="badge badge-<?= $warnaStatus[$status] ?? 'secondary' ?>">
                                    <?= $labelStatus[$status] ?? 'Belum diperiksa' ?>
                                </span>
                            </td>

                            <td class="text-center">
                                <a href="<?= base_url('TenagaKependidikan/detailVerifikasiBerkasFisik/' . $data['npm']) ?>"
                                class="btn btn-primary btn-sm">
                                    <i class="fas fa-search"></i> Periksa
                                </a>
                            </td>
                        </tr>

                        <?php endforeach; ?>

                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                Belum ada mahasiswa yang mengajukan sidang skripsi.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>

            </table>

        </div>

    </div>
</div>

<!-- Modal Pemeriksaan Berkas -->
<div class="modal fade" id="modalPeriksaBerkas" tabindex="-1" role="dialog"
     aria-labelledby="judulModalPeriksa" aria-hidden="true">

    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="judulModalPeriksa">
                    <i class="fas fa-clipboard-check mr-2"></i>
                    Pemeriksaan Berkas Fisik
                </h5>

                <button type="button" class="close text-white" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <!-- Informasi Mahasiswa -->
                <div class="card border-left-primary shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <small class="text-muted">NPM</small>
                                <div class="font-weight-bold" id="detailNpm">-</div>
                            </div>

                            <div class="col-md-8 mb-2">
                                <small class="text-muted">Nama Mahasiswa</small>
                                <div class="font-weight-bold" id="detailNama">-</div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <small class="text-muted">Jenis Pengajuan</small>
                                <div class="font-weight-bold">Sidang Skripsi</div>
                            </div>

                            <div class="col-md-6">
                                <small class="text-muted">Status Verifikasi</small>
                                <div id="detailStatus">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Checklist Berkas -->
                <h6 class="font-weight-bold text-primary mb-3">
                    Checklist Kelengkapan Berkas
                </h6>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i>
                    Periksa berkas fisik mahasiswa dan tandai berkas yang sudah lengkap.
                </div>

                <div id="daftarChecklistBerkas">

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input checklist-berkas"
                               id="berkas1">
                        <label class="custom-control-label" for="berkas1">
                            Formulir pengajuan sidang skripsi
                        </label>
                    </div>

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input checklist-berkas"
                               id="berkas2">
                        <label class="custom-control-label" for="berkas2">
                            Lembar persetujuan pembimbing
                        </label>
                    </div>

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input checklist-berkas"
                               id="berkas3">
                        <label class="custom-control-label" for="berkas3">
                            Bukti persyaratan akademik
                        </label>
                    </div>

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input checklist-berkas"
                               id="berkas4">
                        <label class="custom-control-label" for="berkas4">
                            Dokumen naskah skripsi
                        </label>
                    </div>

                    <div class="custom-control custom-checkbox mb-3">
                        <input type="checkbox" class="custom-control-input checklist-berkas"
                               id="berkas5">
                        <label class="custom-control-label" for="berkas5">
                            Bukti administrasi yang diperlukan
                        </label>
                    </div>

                </div>

                <!-- Catatan -->
                <div class="form-group mt-4">
                    <label for="catatanVerifikasi" class="font-weight-bold">
                        Catatan Pemeriksaan
                    </label>

                    <textarea class="form-control" id="catatanVerifikasi" rows="3"
                              placeholder="Tuliskan catatan jika terdapat berkas yang kurang atau perlu diperbaiki..."></textarea>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times mr-1"></i>
                    Batal
                </button>

                <button type="button" class="btn btn-success" id="btnSimpanVerifikasi">
                    <i class="fas fa-save mr-1"></i>
                    Simpan Verifikasi
                </button>
            </div>

        </div>
    </div>
</div>

<!-- MODAL KELOLA PERSYARATAN BERKAS FISIK -->
<div class="modal fade" id="modalKelolaPersyaratan" tabindex="-1"
     role="dialog" aria-labelledby="judulKelolaPersyaratan" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="judulKelolaPersyaratan">
                    <i class="fas fa-clipboard-list mr-2"></i>
                    Kelola Persyaratan Berkas Fisik
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <!-- FORM TAMBAH PERSYARATAN -->
                <form action="<?= base_url('TenagaKependidikan/tambahPersyaratanBerkasFisik') ?>"
                      method="post" class="mb-4">
                    <?= csrf_field() ?>
                    <label for="namaBerkasBaru" class="font-weight-bold">
                        Tambah Persyaratan Baru
                    </label>
                    <div class="input-group">
                        <input type="text" name="nama_berkas" id="namaBerkasBaru"
                               class="form-control" maxlength="150"
                               placeholder="Masukkan nama persyaratan..." required>
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus mr-1"></i> Tambah
                            </button>
                        </div>
                    </div>
                </form>

                <hr>

                <h6 class="font-weight-bold text-gray-800 mb-3">Daftar Persyaratan</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="text-center bg-light">
                            <tr>
                                <th width="8%">No</th>
                                <th>Nama Persyaratan</th>
                                <th width="15%">Status</th>
                                <th width="25%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($daftarPersyaratan)) : ?>
                                <?php foreach ($daftarPersyaratan as $index => $item) : ?>
                                    <tr>
                                        <td class="text-center"><?= $index + 1 ?></td>
                                        <td><?= esc($item['nama_berkas']) ?></td>
                                        <td class="text-center">
                                            <?php if ((int) $item['aktif'] === 1) : ?>
                                                <span class="badge badge-success">Aktif</span>
                                            <?php else : ?>
                                                <span class="badge badge-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ((int) $item['aktif'] === 1) : ?>
                                                <button type="button"
                                                        class="btn btn-warning btn-sm btn-edit-persyaratan"
                                                        data-id="<?= esc($item['id']) ?>"
                                                        data-nama="<?= esc($item['nama_berkas'], 'attr') ?>"
                                                        title="Ubah">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <form action="<?= base_url('TenagaKependidikan/nonaktifkanPersyaratanBerkasFisik/' . $item['id']) ?>"
                                                      method="post" class="d-inline"
                                                      onsubmit="return confirm('Yakin ingin menonaktifkan persyaratan ini?')">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Nonaktifkan">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                </form>
                                            <?php else : ?>
                                    <form action="<?= base_url('TenagaKependidikan/aktifkanPersyaratanBerkasFisik/' . $item['id']) ?>"
                                        method="post"
                                        class="d-inline"
                                        onsubmit="return confirm('Yakin ingin mengaktifkan kembali persyaratan ini?')">

                                        <?= csrf_field() ?>

                                        <button type="submit" class="btn btn-success btn-sm" title="Aktifkan">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        Belum ada persyaratan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT PERSYARATAN -->
<div class="modal fade" id="modalEditPersyaratan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditPersyaratan" method="post">
                <?= csrf_field() ?>
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">
                        <i class="fas fa-edit mr-2"></i> Ubah Persyaratan
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="editNamaBerkas" class="font-weight-bold">Nama Persyaratan</label>
                        <input type="text" name="nama_berkas" id="editNamaBerkas"
                               class="form-control" maxlength="150" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    let tombolAktif = null;

    // ==============================
    // TOMBOL PERIKSA
    // ==============================
    document.querySelectorAll('.btn-periksa').forEach(function (button) {

        button.addEventListener('click', function () {

            tombolAktif = this;

            const npm = this.getAttribute('data-npm');
            const nama = this.getAttribute('data-nama');
            const status = this.getAttribute('data-status');

            document.getElementById('detailNpm').textContent = npm;
            document.getElementById('detailNama').textContent = nama;

            tampilkanStatus(status);

            document.querySelectorAll('.checklist-berkas')
                .forEach(function (checkbox) {
                    checkbox.checked = false;
                });

            document.getElementById('catatanVerifikasi').value = '';

            // Tampilkan modal Bootstrap
            window.jQuery('#modalPeriksaBerkas').modal('show');

        });

    });


    // Filter status verifikasi
const filterStatus = document.getElementById('filterStatus');

filterStatus.addEventListener('change', function () {
    const statusDipilih = this.value.trim().toLowerCase();
    const barisTabel = document.querySelectorAll(
        '#tabelVerifikasiBerkas tbody tr'
    );

    barisTabel.forEach(function (baris) {
        const badge = baris.querySelector('td:nth-child(6) .badge');
        const statusBaris = badge
            ? badge.textContent.trim().toLowerCase()
            : '';

        baris.style.display =
            statusDipilih === '' || statusBaris === statusDipilih
                ? ''
                : 'none';
    });
});


    // ==============================
    // SIMPAN VERIFIKASI
    // ==============================
    document.getElementById('btnSimpanVerifikasi')
        .addEventListener('click', function () {

            if (!tombolAktif) {
                return;
            }

            const checklist = document.querySelectorAll('.checklist-berkas');
            const totalBerkas = checklist.length;

            let berkasLengkap = 0;

            checklist.forEach(function (checkbox) {
                if (checkbox.checked) {
                    berkasLengkap++;
                }
            });

            const catatan = document.getElementById('catatanVerifikasi').value.trim();

            const statusBaru = berkasLengkap === totalBerkas
                ? 'Lengkap'
                : 'Tidak lengkap';

            // Update status tombol
            tombolAktif.setAttribute('data-status', statusBaru);

            // Update badge pada tabel
            const baris = tombolAktif.closest('tr');
            const kolomStatus = baris.querySelector('td:nth-child(6)');

            let classBadge = statusBaru === 'Lengkap'
                ? 'badge-success'
                : 'badge-danger';

            kolomStatus.innerHTML =
                '<span class="badge ' + classBadge + '">' +
                statusBaru +
                '</span>';

            // Update ringkasan
            hitungRingkasan();

            // Tutup modal
            window.jQuery('#modalPeriksaBerkas').modal('hide');

            // Notifikasi
            Swal.fire({
                icon: statusBaru === 'Lengkap' ? 'success' : 'warning',
                title: 'Verifikasi Berhasil',
                html:
                    '<strong>' +
                    document.getElementById('detailNama').textContent +
                    '</strong><br>' +
                    'Status berkas: <strong>' + statusBaru + '</strong>' +
                    (catatan
                        ? '<br><br><small>Catatan: ' + catatan + '</small>'
                        : ''),
                confirmButtonColor: '#4e73df'
            });

        });


    // ==============================
    // HITUNG RINGKASAN
    // ==============================
    function hitungRingkasan() {

        let belumDiperiksa = 0;
        let sedangDiperiksa = 0;
        let lengkap = 0;
        let tidakLengkap = 0;

        document.querySelectorAll('#tabelVerifikasiBerkas tbody tr')
            .forEach(function (baris) {

                const tombol = baris.querySelector('.btn-periksa');
                const status = tombol.getAttribute('data-status');

                if (status === 'Belum diperiksa') {
                    belumDiperiksa++;
                } else if (status === 'Sedang diperiksa') {
                    sedangDiperiksa++;
                } else if (status === 'Lengkap') {
                    lengkap++;
                } else if (status === 'Tidak lengkap') {
                    tidakLengkap++;
                }

            });

        const ringkasan = document.querySelectorAll(
            '.card-body .row.mb-4 .col-md-3 .h5'
        );

        ringkasan[0].textContent = belumDiperiksa;
        ringkasan[1].textContent = sedangDiperiksa;
        ringkasan[2].textContent = lengkap;
        ringkasan[3].textContent = tidakLengkap;

    }

    // ==============================
    // EDIT PERSYARATAN BERKAS FISIK
    // ==============================
    document.querySelectorAll('.btn-edit-persyaratan').forEach(function (button) {
        button.addEventListener('click', function () {
            const id = this.dataset.id;
            const nama = this.dataset.nama;

            document.getElementById('editNamaBerkas').value = nama;
            document.getElementById('formEditPersyaratan').action =
                '<?= base_url("TenagaKependidikan/ubahPersyaratanBerkasFisik") ?>/' + id;

            window.jQuery('#modalKelolaPersyaratan').modal('hide');
            window.jQuery('#modalEditPersyaratan').modal('show');
        });
    });

});
</script>

<?= $this->endSection(); ?>