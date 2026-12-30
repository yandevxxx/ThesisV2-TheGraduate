<?php
$adaKlien = !empty($data['nama_klien']);

$daftarPenguji = $data['daftar_penguji'] ?? [];

$formatTanggal = function ($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
};
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Surat Tugas Penguji</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 2cm 2.5cm;
        }

        body {
            font-family: "Times New Roman", serif;
            font-size: 11pt;
            color: #000;
            line-height: 1.35;
        }

        .kop {
            width: 100%;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .logo {
            width: 85px;
            text-align: center;
        }

        .logo img {
            width: 75px;
        }

        .kop-text {
            text-align: center;
        }

        .kop-text h3 {
            margin: 0;
            font-size: 14pt;
        }

        .kop-text p {
            margin: 2px 0;
            font-size: 9pt;
        }

        .judul {
            text-align: center;
            font-weight: bold;
            text-decoration: underline;
            margin-top: 20px;
            margin-bottom: 3px;
        }

        .nomor {
            text-align: center;
            margin-bottom: 25px;
        }

        .isi {
            text-align: justify;
        }

        table.identitas {
            width: 100%;
            margin: 12px 0;
            border-collapse: collapse;
        }

        table.identitas td {
            padding: 3px 4px;
            vertical-align: top;
        }

        table.penguji {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
        }

        table.penguji td {
            padding: 4px;
            vertical-align: top;
        }

        .ttd {
            width: 100%;
            margin-top: 35px;
        }

        .ttd td {
            vertical-align: top;
        }

        .tembusan {
            margin-top: 25px;
            font-size: 10pt;
        }

        .center {
            text-align: center;
        }
    </style>
</head>

<body>

    <!-- KOP SURAT -->
    <table class="kop">
        <tr>
            <td class="logo">
                <?php if (!empty($logo_src)): ?>
                    <img src="<?= $logo_src ?>">
                <?php endif; ?>
            </td>

            <td class="kop-text">
                <h3>UNIVERSITAS YARSI</h3>
                <h3>FAKULTAS TEKNOLOGI INFORMASI</h3>
                <p>Jl. Letjen Suprapto, Cempaka Putih, Jakarta Pusat</p>
                <p>Website: www.yarsi.ac.id</p>
            </td>
        </tr>
    </table>

    <!-- JUDUL SURAT -->
    <div class="judul">
        SURAT TUGAS PENGUJI SIDANG TUGAS AKHIR
    </div>

    <div class="nomor">
        Nomor: <?= esc($no_surat ?? '-') ?>
    </div>

    <div class="isi">

        <p>
            Sehubungan dengan pelaksanaan Sidang Tugas Akhir mahasiswa
            Program Studi <?= esc($data['nama_prodi'] ?? '-') ?>,
            Fakultas Teknologi Informasi Universitas YARSI,
            dengan ini Kepala Program Studi menugaskan dosen sebagai
            penguji sidang mahasiswa berikut:
        </p>

        <!-- IDENTITAS MAHASISWA -->
        <table class="identitas">
            <tr>
                <td width="28%">Nama</td>
                <td width="3%">:</td>
                <td><?= esc($data['nama_mhs'] ?? '-') ?></td>
            </tr>

            <tr>
                <td>NPM</td>
                <td>:</td>
                <td><?= esc($data['npm'] ?? '-') ?></td>
            </tr>

            <tr>
                <td>Program Studi</td>
                <td>:</td>
                <td><?= esc($data['nama_prodi'] ?? '-') ?></td>
            </tr>

            <tr>
                <td>Jenis Tugas Akhir</td>
                <td>:</td>
                <td><?= esc($data['nama_jenis_tugas_akhir'] ?? '-') ?></td>
            </tr>

            <tr>
                <td>Judul</td>
                <td>:</td>
                <td><?= esc($data['judul'] ?? '-') ?></td>
            </tr>

            <?php if ($adaKlien): ?>
                <tr>
                    <td>Klien</td>
                    <td>:</td>
                    <td><?= esc($data['nama_klien']) ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <p>
            Adapun dosen yang ditugaskan sebagai penguji adalah:
        </p>

        <!-- DAFTAR PENGUJI -->
        <table class="penguji">
            <?php foreach ($daftarPenguji as $index => $penguji): ?>
                <tr>
                    <td width="8%"><?= $index + 1 ?>.</td>
                    <td width="52%">
                        <?= esc($penguji['nama'] ?? '-') ?>
                    </td>
                    <td>
                        <?= esc($penguji['jabatan'] ?? 'Penguji') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <p>
            Sidang Tugas Akhir tersebut akan dilaksanakan pada:
        </p>

        <!-- JADWAL SIDANG -->
        <table class="identitas">
            <tr>
                <td width="28%">Hari/Tanggal</td>
                <td width="3%">:</td>
                <td>
                    <?= esc($hari_sidang ?? '-') ?>,
                    <?= esc($tgl_sidang ?? '-') ?>
                </td>
            </tr>

            <tr>
                <td>Waktu</td>
                <td>:</td>
                <td><?= esc($jam_mulai ?? '-') ?> WIB</td>
            </tr>

            <tr>
                <td>Tempat</td>
                <td>:</td>
                <td><?= esc($data['ruang'] ?? '-') ?></td>
            </tr>
        </table>

        <p>
            Demikian surat tugas ini dibuat untuk dilaksanakan
            sebagaimana mestinya.
        </p>

    </div>

    <!-- TANDA TANGAN -->
    <table class="ttd">
        <tr>
            <td width="45%"></td>
            <td width="55%">
                Jakarta, <?= esc($tanggal_surat ?? '-') ?><br>
                <?= esc($jabatan_kaprodi ?? 'Kepala Program Studi') ?>

                <br><br><br><br>

                <strong>
                    <?= esc($kaprodi ?? '-') ?>
                </strong>
            </td>
        </tr>
    </table>

    <!-- TEMBUSAN -->
    <div class="tembusan">
        <strong>Tembusan:</strong>
        <ol>
            <li>Dekan Fakultas Teknologi Informasi</li>
            <li>Arsip</li>
        </ol>
    </div>

</body>

</html>