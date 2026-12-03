
<?= $this->extend("layout/template"); ?>

<?= $this->section("content"); ?>

<h1 class="h3 mb-2 text-gray-800">
    <?= esc($title) ?>
</h1>

<p class="mb-4 text-gray-600">
    Halaman ini digunakan untuk melihat jadwal dan hasil sidang skripsi mahasiswa pada fakultas.
</p>

<!-- Filter Semester -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            Filter Semester
        </h6>
    </div>

    <div class="card-body">
        <form method="get" action="<?= base_url('fakultas/hasil-sidang-skripsi') ?>">
            <div class="form-row align-items-end">
                <div class="col-md-5">
                    <label for="semester">Semester</label>
                    <select name="semester" id="semester" class="form-control">
                        <?php foreach ($semesterList as $semester): ?>
                            <option
                                value="<?= esc($semester['kode']) ?>"
                                <?= ($currentSemester['kode'] ?? '') == $semester['kode'] ? 'selected' : '' ?>>
                                <?= esc($semester['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 mt-2">
                    <button type="submit" class="btn btn-primary">
                        Tampilkan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Jadwal dan Hasil Sidang -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">
            Daftar Jadwal dan Hasil Sidang Skripsi
        </h6>
    </div>

    <div class="card-body">

        <?php if (empty($currentSemester)): ?>

            <div class="alert alert-info">
                Belum ada semester yang tersedia.
            </div>

        <?php elseif (empty($hasilSidangSkripsi)): ?>

            <div class="alert alert-info">
                Belum ada jadwal atau hasil sidang skripsi pada semester ini.
            </div>

        <?php else: ?>

            <div class="table-responsive">
                <table class="table table-bordered table-striped"
                       width="100%"
                       cellspacing="0">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NPM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Program Studi</th>
                            <th>Judul Skripsi</th>

                            <!-- Informasi Jadwal Sidang (US-45) -->
                            <th>Tanggal dan Waktu Sidang</th>
                            <th>Ruangan</th>
                            <th>Ketua Sidang</th>
                            <th>Dosen Penguji</th>

                            <!-- Informasi Hasil Sidang (US-46) -->
                            <th>Total Nilai</th>
                            <th>Grade</th>
                            <th>Status Hasil</th>
                            <th>Detail Hasil</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php foreach ($hasilSidangSkripsi as $row): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= esc($row['npm'] ?? '-') ?></td>

                                <td><?= esc($row['nama_mahasiswa'] ?? '-') ?></td>

                                <td><?= esc($row['nama_prodi'] ?? '-') ?></td>

                                <td><?= esc($row['judul'] ?? '-') ?></td>

                                <td>
                                    <?php if (!empty($row['tanggal'])): ?>
                                        <?= esc(date('d-m-Y H:i', strtotime($row['tanggal']))) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td><?= esc($row['ruangan'] ?? '-') ?></td>

                                <td><?= esc($row['nama_ketua'] ?? '-') ?></td>

                                <td><?= esc($row['nama_penguji'] ?? '-') ?></td>

                                <td>
                                    <?= isset($row['total_nilai']) && $row['total_nilai'] !== null
                                        ? esc($row['total_nilai'])
                                        : '-' ?>
                                </td>

                                <td><?= esc($row['grade'] ?? '-') ?></td>

                                <td>
                                    <?php if (!empty($row['status'])): ?>
                                        <?= esc($row['status']) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td class="text-center">
                                    <a href="<?= base_url('fakultas/hasilSidangSkripsi/' . $row['id_skripsi']) . '?return=' . urlencode(base_url('fakultas/hasil-sidang-skripsi')) ?>"
                                    class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </div>
</div>

<?= $this->endSection(); ?>
