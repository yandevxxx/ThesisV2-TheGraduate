<?php  ?>

<div class="row">

        <div class="col-lg-12">

            <?php if($currentSemester == null): ?>
                <div class="alert alert-danger" role="alert">

                    <small>

                        Tidak ada <strong>Semester yang aktif</strong> saat ini. Silahkan hubungi Pihak Fakultas.

                    </small>

                </div>
            <?php elseif ($lastProposal == null): ?>

                <div class="alert alert-danger" role="alert">

                    <small>

                        Silahkan buat <strong>Proposal</strong> terlebih dahulu pada <a href="<?= base_url("mahasiswa/proposal") ?>">Menu Berikut</a>.

                    </small>

                </div>

            <?php elseif($lastProposal['status'] == "DITOLAK" || $lastProposal['status'] == 'TERTUNDA'): ?>

                <div class="alert alert-warning" role="alert">

                    <small>

                        Menu ini hanya dapat digunakan ketika <strong>Proposal</strong> anda telah <strong>Diterima</strong>.

                    </small>

                </div>

            <?php elseif(($lastProposal['status'] == 'DITERIMA' || $lastProposal['status'] == 'REVISI') && $lastSkripsi == null): ?>

                <div class="alert alert-info" role="alert">

                    <small>

                        Silahkan <strong>Tambahkan Tugas Akhir</strong> anda.

                    </small>

                </div>

            <?php elseif ($lastSkripsi != null && $lastSkripsi['status'] == 'Lulus' ): ?>

                <div class="alert alert-success" role="alert">

                    <small>

                        Selamat anda dinyatakan <strong>Lulus</strong>. Silahkan unggah <strong>File Final Skripsi</strong> pada halaman ini dan unggah <strong>File Makalah</strong> anda pada <a href="<?= base_url("mahasiswa/makalah") ?>">Menu Berikut</a>.

                    </small>

                </div>

            <?php elseif ($lastSkripsi != null && $lastSkripsi['status'] == 'Tidak Lulus' ): ?>

                <div class="alert alert-danger" role="alert">

                    <small>

                        Anda dinyatakan <strong>Tidak Lulus</strong> pada Semester ini. Silahkan ikuti program <strong>Skripsi</strong> pada Semester berikutnya.

                    </small>

                </div>

            <?php endif; ?>

        </div>

    </div>

    <div class="card shadow mb-4">

        <div class="card-header py-3">

            Berkas Tugas Akhir

        </div>

        <div class="card-body">

            <div class="row mb-3">

                <div class="col-lg-3 d-flex align-items-center">

                    <?php if ($currentSemester == null || $lastProposal == null || $lastProposal['status'] == 'DITOLAK' || $lastProposal['status'] == 'TERTUNDA' || $lastSkripsi != null) : ?>

                        <button class="btn btn-primary" disabled>Tambahkan Tugas Akhir</button>

                    <?php elseif ($currentSemester != null && ($lastProposal['status'] == 'DITERIMA' || $lastProposal['status'] == 'REVISI') && $lastSkripsi == null): ?>

                        <button class="btn btn-primary" data-toggle="modal" data-target="#tambahSkripsi">Tambahkan Skripsi</button>

                    <?php endif; ?>

                </div>

            </div>



            <div class="table-responsive">

                <table class="table table-bordered" id="tableSkripsi" width="100%" cellspacing="0">

                    <thead>

                        <tr>

                            <th>No</th>

                            <th>Judul</th>

                            <th>Bidang</th>

                            <th>Sifat Penelitian</th>

                            <th>Sumber Penelitian</th>

                            <th>Detail Sumber</th>

                            <th>Jenis</th>

                            <th>Klien/Mitra</th>

                            <th>Pemb. Ilmu 1</th>

                            <th>Pemb. Ilmu 2</th>

                            <th>Pemb. Agama</th>

                            <th>Status</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php $counter = 1 ?>

                        <?php foreach($skripsi as $s): ?>

                            <tr>

                                <td><?= $counter ?></td>

                                <td class="judul" data-id="<?= $s['id'] ?>"><?= $s['judul'] ?></td>

                                <td class="bidang" data-toggle="tooltip" data-placement="top" title="<?= $s['nama_bidang'] ?>" data-id="<?= $s['id_bidang'] ?>"><?= $s['inisial_bidang'] ?></td>

                                <td class="sifat"><?= $s['sifat'] ?></td>

                                <td class="sumber"><?= esc($s['sumber']) ?></td>

                                <td class="detail-sumber">
                                    <?= esc($s['detail_sumber'] ?? '-') ?>
                                </td>

                                <td class="jenis"><?= esc($s['jenis']) ?></td>

                                <?php if ($s['jenis'] === 'Proyek Akhir' && !empty($s['klien'])): ?>
                                    <td class="klien"><?= esc($s['klien']) ?></td>
                                <?php else: ?>
                                    <td class="klien">-</td>
                                <?php endif; ?>

                                <td data-toggle="tooltip" data-placement="top" title="<?= $s['nama_p1'] ?>"><?= ($s['inisial_p1'] == null) ? "-" : $s['inisial_p1'] ?></td>

                                <td data-toggle="tooltip" data-placement="top" title="<?= $s['nama_p2'] ?>"><?= ($s['inisial_p2'] == null) ? "-" : $s['inisial_p2'] ?></td>

                                <td data-toggle="tooltip" data-placement="top" title="<?= $s['nama_pagama'] ?>"><?= ($s['inisial_pagama'] == null) ? "-" : $s['inisial_pagama'] ?></td>

                                <td><?= $s['status'] ?></td>

                                <td>

                                    <a role="button" class="btn btn-primary" href="<?= base_url("mahasiswa/detailSkripsi/".$s['id']) ?>" data-toggle="tooltip" title="Detail"><i class="fas fa-info-circle"></i></a>

                                </td>

                            </tr>

                        <?php $counter++; ?>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>



    
<!-- Modal Tambah Skripsi -->
<div class="modal fade" id="tambahSkripsi" tabindex="-1" role="dialog"
     aria-labelledby="tambahSkripsiLabel" aria-hidden="true">

    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="tambahSkripsiLabel">
                    Tambahkan Tugas Akhir
                </h5>
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form action="<?= base_url("mahasiswa/insertSkripsi") ?>"
                  method="post" id="formTambahSkripsi">

                <div class="modal-body">

                    <input type="hidden" name="npm"
                           value="<?= esc($mahasiswa['npm']) ?>">

                    <div class="form-group">
                        <label for="judul">Judul</label>
                        <textarea class="form-control" id="judul"
                                  name="judul" rows="2" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="bidang">Bidang</label>
                        <select class="form-control" name="bidang"
                                id="bidang" required>
                            <option value="" selected disabled>
                                - Pilih Bidang Penelitian -
                            </option>
                            <?php foreach ($bidang as $b): ?>
                                <option value="<?= $b['id'] ?>">
                                    <?= esc($b['inisial'] . ' | ' . $b['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sifat">Sifat Penelitian</label>
                        <select class="form-control" id="sifat"
                                name="sifat" required>
                            <option value="" selected disabled>
                                - Pilih Sifat Penelitian -
                            </option>
                            <option value="Baru">Baru</option>
                            <option value="Lanjutan">Lanjutan</option>
                        </select>
                    </div>

                    <!-- Informasi Sifat Penelitian -->
                    <div class="alert alert-success mb-3 d-flex align-items-start" role="alert">
                        <i class="fas fa-info-circle mr-2 mt-1" style="font-size: 20px; flex-shrink: 0;"></i>
                        <div>
                            <strong>Informasi Sifat Penelitian</strong>
                            <ul class="mb-0 mt-2 pl-3">
                                <li>
                                    <strong>Baru:</strong> Mengajukan judul dan jenis Tugas Akhir untuk pertama kali pada semester tersebut.
                                </li>
                                <li>
                                    <strong>Lanjutan:</strong> Sudah pernah mengambil Tugas Akhir dengan judul dan jenis Tugas Akhir yang sama pada semester sebelumnya.
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="row">

                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="jenis_skripsi">
                                    Pilihan Jenis Tugas Akhir
                                </label>
                                <select id="jenis_skripsi"
                                        class="form-control" disabled>
                                    <?php foreach ($jenisTugasAkhir as $jenisTA): ?>
                                        <?php if ($jenisTugasAkhirTerpilih === $jenisTA['nama_jenis_tugas_akhir']): ?>
                                            <option value="<?= esc($jenisTA['nama_jenis_tugas_akhir']) ?>" selected>
                                                <?= esc($jenisTA['nama_jenis_tugas_akhir']) ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>

                                <input type="hidden" name="jenis_skripsi"
                                       value="<?= esc($jenisTugasAkhirTerpilih ?? '') ?>">
                            </div>
                        </div>

                        <?php if ($jenisTugasAkhirTerpilih === 'Proyek Akhir'): ?>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="klien">Nama Klien/Nama Mitra</label>
                                    <input type="text" class="form-control"
                                           id="klien" name="klien"
                                           placeholder="Masukkan nama klien/nama mitra"
                                           required>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-6">
                                <div class="form-group">
                                    <label>Sumber Penelitian</label>
                                    <input type="text"
                                        class="form-control"
                                        value="<?= esc($lastProposal['sumber'] ?? '') ?>"
                                        readonly>

                                    <input type="hidden"
                                        name="sumber"
                                        value="<?= esc($lastProposal['sumber'] ?? '') ?>">
                                </div>
                            </div>

                            <?php if (($lastProposal['sumber'] ?? '') === 'Dosen'): ?>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Detail Sumber</label>
                                        <input type="text"
                                            class="form-control"
                                            value="<?= esc($lastProposal['nama_dosen_sumber'] ?? '') ?>"
                                            readonly>

                                        <input type="hidden"
                                            name="nama_dosen_sumber"
                                            value="<?= esc($lastProposal['nama_dosen_sumber'] ?? '') ?>">
                                    </div>
                                </div>

                            <?php elseif (($lastProposal['sumber'] ?? '') === 'Eksternal'): ?>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Detail Sumber</label>
                                        <input type="text"
                                            class="form-control"
                                            value="<?= esc($lastProposal['nama_institusi'] ?? '') ?>"
                                            readonly>

                                        <input type="hidden"
                                            name="nama_institusi"
                                            value="<?= esc($lastProposal['nama_institusi'] ?? '') ?>">
                                    </div>
                                </div>
                            <?php endif; ?>

                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>