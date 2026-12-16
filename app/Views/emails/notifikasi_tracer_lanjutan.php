<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Pengisian Tracer Study Lanjutan</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f1f5f9; padding: 30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 620px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: 1px solid #e2e8f0;">
                    <!-- HEADER -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); padding: 30px 25px; text-align: center; color: #ffffff;">
                            <h1 style="margin: 0; font-size: 22px; font-weight: 700; letter-spacing: 0.5px;">UNIVERSITAS YARSI</h1>
                            <p style="margin: 6px 0 0 0; font-size: 14px; opacity: 0.9; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 500;">The Graduate &bull; Tracer Study Lanjutan</p>
                        </td>
                    </tr>

                    <!-- BODY CONTENT -->
                    <tr>
                        <td style="padding: 30px 30px 20px 30px;">
                            <div style="background-color: #eff6ff; border-left: 4px solid #3b82f6; padding: 12px 16px; border-radius: 6px; margin-bottom: 24px;">
                                <p style="margin: 0; color: #1e40af; font-size: 15px; font-weight: 600;">
                                    Undangan Pengisian Tracer Study Lanjutan Alumni
                                </p>
                            </div>

                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #334155;">
                                Yth. Sdr/i <strong><?= esc($nama) ?></strong>,
                            </p>
                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Terima kasih telah menjadi bagian dari alumni Universitas YARSI. Dalam rangka evaluasi mutu pendidikan dan pengembangan karir lulusan, kami mengundang Anda untuk berpartisipasi dalam pengisian <strong>Tracer Study Lanjutan</strong> melalui portal <strong>The Graduate</strong>.
                            </p>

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
                                    <td style="padding: 10px 14px; font-weight: 600; color: #475569; border-bottom: 1px solid #e2e8f0;">Tanggal Wisuda</td>
                                    <td style="padding: 10px 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0;"><?= esc($tanggal_wisuda) ?></td>
                                </tr>
                            </table>

                            <?php if (! empty($tautan_form)): ?>
                            <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 18px 20px; margin-bottom: 24px; text-align: center;">
                                <p style="margin: 0 0 12px 0; color: #1e3a8a; font-size: 14px; font-weight: 600;">
                                    Silakan isi kuesioner Tracer Study Lanjutan melalui tautan berikut:
                                </p>
                                <a href="<?= esc($tautan_form, 'attr') ?>" target="_blank" rel="noopener noreferrer"
                                   style="display: inline-block; background-color: #1d4ed8; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 11px 22px; border-radius: 8px;">
                                    Isi Google Form Tracer Study Lanjutan
                                </a>
                                <p style="margin: 12px 0 0 0; font-size: 12px; color: #475569; word-break: break-all;">
                                    Atau buka langsung tautan: <a href="<?= esc($tautan_form, 'attr') ?>" style="color: #1d4ed8;"><?= esc($tautan_form) ?></a>
                                </p>
                            </div>
                            <?php endif; ?>

                            <?php if (! empty($pesan_tambahan)): ?>
                            <div style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px 18px; margin-bottom: 24px;">
                                <p style="margin: 0 0 6px 0; font-size: 13px; font-weight: 600; color: #334155;">Informasi / Pesan dari Staf &amp; Prodi:</p>
                                <p style="margin: 0; color: #475569; font-size: 13px; line-height: 1.6;"><?= nl2br(esc($pesan_tambahan)) ?></p>
                            </div>
                            <?php endif; ?>

                            <p style="margin: 0 0 6px 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Partisipasi Anda sangat berarti bagi kemajuan almamater kita.
                            </p>
                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #475569;">
                                Salam hangat,<br>
                                <strong>Bagian Akademik &amp; Program Studi &bull; Universitas YARSI</strong>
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
