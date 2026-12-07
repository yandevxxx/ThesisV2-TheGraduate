
<?= $this->extend('layout/template') ?>

<?= $this->section('content') ?>

<div class="container-fluid">

    <!-- Judul Halaman -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            Periode Kelulusan Mahasiswa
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
                        Informasi Periode Kelulusan
                    </h5>
                    <p class="text-muted mb-0">
                        Halaman ini menampilkan daftar mahasiswa beserta periode
                        kelulusan yang ditentukan berdasarkan tahun angkatan
                        dan semester pertama pengajuan Proposal.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Jalur Kelulusan -->
    <div class="card shadow mb-4">

        <div class="card-header py-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                Daftar Periode Kelulusan Mahasiswa
            </h6>
        </div>

        <div class="card-body">

            <!-- Dropdown Semester -->
            <div class="row mb-3">
                <div class="col-lg-5"></div>

                <div class="col-lg-7 d-flex justify-content-end align-items-center">

                    <form
                        class="form-inline"
                        action="<?= base_url('fakultas/jalur-kelulusan-mahasiswa') ?>"
                        method="get"
                        id="semesterForm"
                    >
                        <div class="form-group">
                            <select
                                class="form-control"
                                id="semesterOption"
                                name="semester"
                                onchange="this.form.submit()"
                            >
                                <?php foreach ($semesterList as $semester): ?>
                                    <option
                                        value="<?= esc($semester['kode']) ?>"
                                        <?= (
                                            isset($currentSemester['kode']) &&
                                            $currentSemester['kode'] === $semester['kode']
                                        ) ? 'selected' : '' ?>
                                    >
                                        <?= esc($semester['nama']) ?>
                                        <?= $semester['status'] === 'AKTIF' ? '(Aktif)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                </div>
            </div>

            <!-- Pencarian Mahasiswa -->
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

            <!-- Tabel -->
            <div class="table-responsive">

                <table
                    class="table table-bordered table-hover"
                    id="tabelJalurKelulusan"
                    width="100%"
                    cellspacing="0"
                >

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

                                <?php
                                    $jalur = $mahasiswa['jalur_kelulusan'] ?? 'Belum ditentukan';
                                ?>

                                <tr>

                                    <td class="text-center">
                                        <?= $no++ ?>
                                    </td>

                                    <td>
                                        <?= esc($mahasiswa['nama'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= esc($mahasiswa['npm'] ?? '-') ?>
                                    </td>

                                    <td>
                                        <?= esc($mahasiswa['prodi'] ?? '-') ?>
                                    </td>

                                    <td class="text-center">

                                        <?php if ($jalur === '3,5 Tahun'): ?>

                                            <span class="badge badge-info px-3 py-2">
                                                3,5 Tahun
                                            </span>

                                        <?php elseif ($jalur === '4 Tahun'): ?>

                                            <span class="badge badge-primary px-3 py-2">
                                                4 Tahun
                                            </span>

                                        <?php elseif ($jalur === 'Melebihi 4 Tahun'): ?>

                                            <span class="badge badge-warning px-3 py-2">
                                                Melebihi 4 Tahun
                                            </span>

                                        <?php elseif ($jalur === 'Belum mengajukan'): ?>

                                            <span class="badge badge-secondary px-3 py-2">
                                                Belum mengajukan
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
                                    Belum ada data jalur kelulusan mahasiswa
                                    pada semester ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

<!-- Pencarian Mahasiswa -->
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
