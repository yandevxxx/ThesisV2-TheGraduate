<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keputusan Verifikasi Pengambilan Ijazah</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
<?php
$statusKey        = strtoupper(trim((string) ($status ?? 'DITOLAK')));
$isDisetujui      = ($statusKey === 'DISETUJUI');
$statusLabel      = $isDisetujui ? 'Disetujui' : 'Ditolak';
$jenisPenerimaKey = strtoupper(trim((string) ($jenis_penerima ?? 'DIRI_SENDIRI')));
$isPerwakilan     = ($jenisPenerimaKey === 'PERWAKILAN');
$penerimaLabel    = $isPerwakilan ? 'Perwakilan' : 'Diri Sendiri';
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
                            <?php if ($isDisetujui): ?>
                            <div style="background-color: #ecfdf5; border-left: 4px solid #10b981; padding: 12px 16px; border-radius: 6px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #065f46; font-size: 15px; font-weight: 600;">
                                    &#10003; Form Pengambilan Ijazah Anda Telah Disetujui
                                </p>
                            </div>
                            <?php else: ?>
                            <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 12px 16px; border-radius: 6px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #991b1b; font-size: 15px; font-weight: 600;">
                                    &#10007; Form Pengambilan Ijazah Anda Ditolak &mdash; Perlu Perbaikan
                                </p>
                            </div>
                            <?php endif; ?>

                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #334155;">
                                Yth. Sdr/i <strong><?= esc($nama) ?></strong>,
                            </p>
                            <?php if ($isDisetujui): ?>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Kami informasikan bahwa formulir <strong>Pengambilan Ijazah</strong> Anda telah diverifikasi dan <strong>disetujui</strong> oleh Staf Akademik.
                            </p>
                            <?php else: ?>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Kami informasikan bahwa formulir <strong>Pengambilan Ijazah</strong> Anda saat ini <strong>ditolak</strong> oleh Staf Akademik dan memerlukan perbaikan sebelum dapat diproses lebih lanjut.
                            </p>
                            <?php endif; ?>

                            <!-- DETAIL TABLE -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse: collapse; margin-bottom: 24px; font-size: 14px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; width: 35%; border-bottom: 1px solid #e2e8f0;">Nama Wisudawan</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><strong><?= esc($nama) ?></strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">NPM</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($npm) ?></td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Program Studi</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($prodi) ?></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Tanggal Pengambilan</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($tgl_pengambilan ?? '-') ?></td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Penerima Ijazah</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;">
                                        <strong><?= esc($nama_penerima ?? '-') ?></strong> (<?= esc($penerimaLabel) ?>)
                                        <?php if ($isPerwakilan && ! empty($hubungan_penerima)): ?>
                                            <br><span style="font-size: 12px; color: #64748b;">Hubungan: <?= esc($hubungan_penerima) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Status Verifikasi</td>
                                    <td style="padding: 10px 14px; border-bottom: 1px solid #e2e8f0;">
                                        <?php if ($isDisetujui): ?>
                                        <span style="display: inline-block; background-color: #d1fae5; color: #065f46; font-weight: 700; padding: 3px 10px; border-radius: 999px; font-size: 12px;"><?= esc($statusLabel) ?></span>
                                        <?php else: ?>
                                        <span style="display: inline-block; background-color: #fee2e2; color: #991b1b; font-weight: 700; padding: 3px 10px; border-radius: 999px; font-size: 12px;"><?= esc($statusLabel) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr style="background-color: #f8fafc;">
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Tanggal Keputusan</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($tgl_keputusan) ?></td>
                                </tr>
                                <?php if (! empty($catatan)): ?>
                                <tr>
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;"><?= $isDisetujui ? 'Catatan Staf' : 'Alasan Penolakan' ?></td>
                                    <td style="padding: 10px 14px; color: <?= $isDisetujui ? '#334155' : '#991b1b' ?>; border-bottom: 1px solid #e2e8f0;"><?= nl2br(esc($catatan)) ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>

                            <?php if ($isDisetujui): ?>
                            <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 18px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #1e40af; font-size: 13px; line-height: 1.5;">
                                    <strong>Informasi:</strong> Silakan melakukan pengambilan ijazah sesuai tanggal pengambilan yang telah disetujui dan pantau statusnya melalui portal <strong>The Graduate</strong> pada menu <em>Pengambilan Ijazah</em>.
                                </p>
                            </div>
                            <?php else: ?>
                            <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 14px 18px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #92400e; font-size: 13px; line-height: 1.5;">
                                    <strong>Langkah Selanjutnya:</strong> Harap perbaiki data atau unggah ulang berkas SKL sesuai alasan penolakan di atas, lalu kirim ulang melalui portal <strong>The Graduate</strong> pada menu <em>Pengambilan Ijazah</em>.
                                </p>
                            </div>
                            <?php endif; ?>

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
