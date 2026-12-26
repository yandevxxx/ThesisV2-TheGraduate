<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Ijazah Siap Diambil</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
<?php
$lokasiTeks  = trim((string) ($lokasi ?? ''));
$jadwalTeks  = trim((string) ($jadwal_pengambilan ?? ''));
$dokumenTeks = trim((string) ($dokumen_dibawa ?? ''));
?>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 620px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0;">
                    <!-- HEADER -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); padding: 30px 25px; text-align: center; color: #ffffff;">
                            <h1 style="margin: 0; font-size: 22px; font-weight: 700; letter-spacing: 0.5px;">UNIVERSITAS YARSI</h1>
                            <p style="margin: 6px 0 0 0; font-size: 14px; opacity: 0.9; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 500;">The Graduate &bull; Pengambilan Ijazah</p>
                        </td>
                    </tr>

                    <!-- BODY CONTENT -->
                    <tr>
                        <td style="padding: 30px 30px 20px 30px;">
                            <div style="background-color: #ecfdf5; border-left: 4px solid #10b981; padding: 12px 16px; border-radius: 6px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #065f46; font-size: 15px; font-weight: 600;">
                                    &#10003; Ijazah Anda Sudah Siap Diambil
                                </p>
                            </div>

                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #334155;">
                                Yth. Sdr/i <strong><?= esc($nama ?? 'Mahasiswa') ?></strong>,
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Kami informasikan bahwa <strong>ijazah</strong> Anda kini berstatus <strong>Siap Diambil</strong>. Mohon perhatikan informasi lokasi, jadwal pengambilan, serta dokumen yang harus dibawa berikut ini agar proses pengambilan berjalan lancar.
                            </p>

                            <!-- DETAIL LULUSAN -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse; margin-bottom: 20px; font-size: 14px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; width: 35%; border-bottom: 1px solid #e2e8f0;">Nama Wisudawan</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><strong><?= esc($nama ?? '-') ?></strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">NPM</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($npm ?? '-') ?></td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Program Studi</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($prodi ?? '-') ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Periode</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($periode_label ?? '-') ?></td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Status Ijazah</td>
                                    <td style="padding: 10px 14px; border-bottom: 1px solid #e2e8f0;">
                                        <span style="display: inline-block; background-color: #dbeafe; color: #1e40af; font-weight: 700; padding: 3px 10px; border-radius: 999px; font-size: 12px;">Siap Diambil</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569;">Tanggal Pemberitahuan</td>
                                    <td style="padding: 10px 14px; color: #1e293b;"><?= esc($tgl_notifikasi ?? date('d F Y')) ?></td>
                                </tr>
                            </table>

                            <!-- INFORMASI PENGAMBILAN IJAZAH -->
                            <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 18px 20px; margin-bottom: 24px;">
                                <h2 style="margin: 0 0 14px 0; font-size: 15px; font-weight: 700; color: #1e3a8a;">
                                    Informasi Pengambilan Ijazah
                                </h2>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse; font-size: 14px;">
                                    <tr>
                                        <td style="padding: 6px 0; font-weight: 600; color: #475569; width: 35%; vertical-align: top;">Lokasi Pengambilan</td>
                                        <td style="padding: 6px 0; color: #1e293b; vertical-align: top;">
                                            <?= $lokasiTeks !== '' ? nl2br(esc($lokasiTeks)) : '<span style="color:#64748b;">Silakan konfirmasi ke Bagian Akademik / Staf Fakultas.</span>' ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-weight: 600; color: #475569; vertical-align: top;">Jadwal Pengambilan</td>
                                        <td style="padding: 6px 0; color: #1e293b; vertical-align: top;">
                                            <?= $jadwalTeks !== '' ? nl2br(esc($jadwalTeks)) : '<span style="color:#64748b;">Sesuai jam layanan Bagian Akademik.</span>' ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-weight: 600; color: #475569; vertical-align: top;">Dokumen yang Harus Dibawa</td>
                                        <td style="padding: 6px 0; color: #1e293b; vertical-align: top;">
                                            <?= $dokumenTeks !== '' ? nl2br(esc($dokumenTeks)) : '<span style="color:#64748b;">Kartu identitas (KTP/KTM) dan berkas SKL asli.</span>' ?>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 18px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #1e40af; font-size: 13px; line-height: 1.5;">
                                    <strong>Catatan:</strong> Pastikan Anda telah mengisi dan memperoleh persetujuan <em>Form Pengambilan Ijazah</em> di portal <strong>The Graduate</strong> sebelum mengambil ijazah.
                                </p>
                            </div>

                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Salam hangat,<br>
                                <strong>Bagian Akademik &amp; Kemahasiswaan / Staf</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 30px; text-align: center;">
                            <p style="margin: 0; font-size: 12px; color: #94a3b8; line-height: 1.5;">
                                Email ini dikirimkan secara otomatis oleh sistem <strong>The Graduate</strong> Universitas YARSI.<br>
                                Harap tidak membalas email ini secara langsung.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
