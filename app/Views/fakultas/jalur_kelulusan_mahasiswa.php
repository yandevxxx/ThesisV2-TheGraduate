
<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<div class="container-fluid">

    <!-- Judul Halaman -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            Jalur Kelulusan Mahasiswa
        </h1>
    </div>

    <!-- Informasi Halaman -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex align-items-center">
                <div class="mr-3 text-primary">
                    <i class="fas fa-graduation-cap fa-2x"></i>
                </div>
                <div>
                    <h5 class="font-weight-bold text-gray-800 mb-1">
                        Informasi Jalur Kelulusan
                    </h5>
                    <p class="text-muted mb-0">
                        Halaman ini menampilkan daftar mahasiswa beserta jalur
                        kelulusan yang telah ditentukan berdasarkan data akademik.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Jalur Kelulusan -->
    <div class="card shadow mb-4">

        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                Daftar Jalur Kelulusan Mahasiswa
            </h6>
        </div>

        <div class="card-body">

            <!-- Pencarian -->
            <div class="row mb-3">
                <div class="col-md-4 ml-auto">
                    <input
                        type="text"
                        id="cariMahasiswa"
                        class="form-control"
                        placeholder="Cari nama, NPM, atau prodi..."
                    >
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="tabelJalurKelulusan">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-center" width="5%">No.</th>
                            <th>Nama Mahasiswa</th>
                            <th>NPM</th>
                            <th>Program Studi</th>
                            <th class="text-center">Jalur Kelulusan</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!empty($daftarJalurKelulusan)): ?>
                            <?php $no = 1; ?>
                            <?php foreach ($daftarJalurKelulusan as $mahasiswa): ?>
                                <tr>
                                    <td class="text-center"><?= $no++ ?></td>
                                    <td><?= esc($mahasiswa['nama'] ?? '-') ?></td>
                                    <td><?= esc($mahasiswa['npm'] ?? '-') ?></td>
                                    <td><?= esc($mahasiswa['prodi'] ?? '-') ?></td>
                                    <td class="text-center">
                                        <?php if (($mahasiswa['jalur_kelulusan'] ?? '') === '3,5 Tahun'): ?>
                                            <span class="badge badge-info px-3 py-2">
                                                3,5 Tahun
                                            </span>
                                        <?php elseif (($mahasiswa['jalur_kelulusan'] ?? '') === '4 Tahun'): ?>
                                            <span class="badge badge-primary px-3 py-2">
                                                4 Tahun
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary px-3 py-2">
                                                Belum ditentukan
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Belum ada data jalur kelulusan mahasiswa.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputCari = document.getElementById('cariMahasiswa');
    const tabel = document.getElementById('tabelJalurKelulusan');

    if (inputCari && tabel) {
        inputCari.addEventListener('keyup', function () {
            const kataKunci = this.value.toLowerCase();
            const baris = tabel.querySelectorAll('tbody tr');

            baris.forEach(function (row) {
                const isiBaris = row.textContent.toLowerCase();
                row.style.display = isiBaris.includes(kataKunci) ? '' : 'none';
            });
        });
    }
});
</script>

<?= $this->endSection() ?>