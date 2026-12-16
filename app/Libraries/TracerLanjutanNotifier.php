<?php

namespace App\Libraries;

use App\Models\PendaftaranWisudaModel;
use App\Models\PengaturanGraduateModel;

/**
 * B-39 & B-40 - Layanan penjadwalan dan pengiriman notifikasi Tracer Study Lanjutan.
 *
 * Aturan 1 jadwal aktif per wisudawan (Pilihan 2):
 * - Default otomatis (B-39): tepat 2 tahun sejak tanggal_sk_yudisium (B-09a).
 * - Jadwal kustom Staf/Prodi (B-40): jadwal_tracer_lanjutan menggantikan jadwal 2 tahun.
 * - Setelah terkirim, notif_tracer_lanjutan_dikirim_pada diisi sehingga tidak terkirim ganda.
 */
class TracerLanjutanNotifier
{
    /**
     * Hitung tanggal jatuh tempo pengiriman notifikasi Tracer Study Lanjutan untuk 1 wisudawan.
     *
     * @return array{tanggal: string, sumber: string}|null
     */
    public static function hitungJadwalAktif(array $pendaftaran, ?string $tanggalSkYudisium = null): ?array
    {
        $jadwalKustom = trim((string) ($pendaftaran['jadwal_tracer_lanjutan'] ?? ''));
        if ($jadwalKustom !== '' && $jadwalKustom !== '0000-00-00') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', substr($jadwalKustom, 0, 10));
            if ($dt !== false) {
                return [
                    'tanggal' => $dt->format('Y-m-d'),
                    'sumber'  => 'manual',
                ];
            }
        }

        $tglSk = trim((string) ($tanggalSkYudisium ?? ''));
        if ($tglSk === '' || $tglSk === '0000-00-00') {
            $tglSk = trim((string) ($pendaftaran['tanggal_lulus'] ?? ''));
        }

        if ($tglSk === '' || $tglSk === '0000-00-00') {
            return null;
        }

        $dtSk = \DateTimeImmutable::createFromFormat('Y-m-d', substr($tglSk, 0, 10));
        if ($dtSk === false) {
            return null;
        }

        return [
            'tanggal' => $dtSk->modify('+2 years')->format('Y-m-d'),
            'sumber'  => 'otomatis_2_tahun',
        ];
    }

    /**
     * Cari email terbaru wisudawan (prioritas Data Tambahan B-32 -> Pengajuan SKL -> Biodata -> Mahasiswa -> Akun).
     */
    public static function resolveEmailWisudawan(array $pendaftaran): ?string
    {
        $npm = trim((string) ($pendaftaran['npm'] ?? ''));
        $db  = \Config\Database::connect();

        if ($npm !== '') {
            try {
                if ($db->tableExists('data_tambahan_mahasiswa')) {
                    $dt    = $db->table('data_tambahan_mahasiswa')->where('npm', $npm)->get()->getRowArray();
                    $email = trim((string) ($dt['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if ($db->tableExists('pengajuan_skl') && $db->fieldExists('email', 'pengajuan_skl')) {
                    $skl   = $db->table('pengajuan_skl')->where('npm', $npm)->orderBy('id', 'DESC')->get()->getRowArray();
                    $email = trim((string) ($skl['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $emailBio = trim((string) ($pendaftaran['email'] ?? ''));
        if ($emailBio !== '' && filter_var($emailBio, FILTER_VALIDATE_EMAIL)) {
            return $emailBio;
        }

        if ($npm !== '') {
            try {
                if ($db->tableExists('mahasiswa')) {
                    $mhs   = $db->table('mahasiswa')->where('npm', $npm)->get()->getRowArray();
                    $email = trim((string) ($mhs['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }

            try {
                if ($db->tableExists('akun')) {
                    $akun  = $db->table('akun')->where('username', $npm)->get()->getRowArray();
                    $email = trim((string) ($akun['email'] ?? ''));
                    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        return $email;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return null;
    }

    /**
     * Ambil peta npm => tanggal_sk_yudisium dari mahasiswa_terplot_sk_yudisium.
     *
     * @param string[] $npms
     * @return array<string, string>
     */
    public static function mapTanggalSkYudisiumByNpm(array $npms): array
    {
        $cleanNpms = array_values(array_unique(array_filter(array_map(static function ($n): string {
            return trim((string) $n);
        }, $npms))));

        if ($cleanNpms === []) {
            return [];
        }

        $map = [];
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('mahasiswa_terplot_sk_yudisium')) {
                return [];
            }

            $rows = $db->table('mahasiswa_terplot_sk_yudisium')
                ->select('npm, tanggal_sk_yudisium')
                ->whereIn('npm', $cleanNpms)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $npm = trim((string) ($row['npm'] ?? ''));
                $tgl = trim((string) ($row['tanggal_sk_yudisium'] ?? ''));
                if ($npm !== '' && $tgl !== '' && $tgl !== '0000-00-00') {
                    $map[$npm] = substr($tgl, 0, 10);
                }
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $map;
    }

    /**
     * Kirim satu email notifikasi Tracer Study Lanjutan untuk wisudawan tertentu.
     *
     * @return array{status: bool, email: string|null, reason: string}
     */
    public static function kirimEmailKeWisudawan(
        array $pendaftaran,
        ?string $tautanForm = null,
        string $pesanTambahan = '',
        string $sumber = 'manual'
    ): array {
        $emailTujuan = self::resolveEmailWisudawan($pendaftaran);
        if ($emailTujuan === null) {
            return ['status' => false, 'email' => null, 'reason' => 'tanpa_email'];
        }

        $tglWisudaRaw = ! empty($pendaftaran['tanggal_wisuda'])
            ? (string) $pendaftaran['tanggal_wisuda']
            : (string) ($pendaftaran['tgl_approval_wisudawan'] ?? '');
        $tglWisudaFmt = ($tglWisudaRaw !== '' && strtotime($tglWisudaRaw) > 0)
            ? date('d F Y', strtotime($tglWisudaRaw))
            : '-';

        if ($tautanForm === null) {
            $tautanForm = (new PengaturanGraduateModel())->getTautanTracerLanjutan();
        }

        $pesanFinal = trim($pesanTambahan);
        if ($pesanFinal === '' && $sumber === 'otomatis_2_tahun') {
            $pesanFinal = 'Sudah 2 tahun sejak tanggal SK Yudisium Anda. Mohon kesediaannya untuk meluangkan waktu mengisi formulir Tracer Study Lanjutan.';
        }

        try {
            $pesanHtml = view('emails/notifikasi_tracer_lanjutan', [
                'nama'           => $pendaftaran['nama'] ?? 'Alumni',
                'npm'            => (string) ($pendaftaran['npm'] ?? '-'),
                'prodi'          => $pendaftaran['prodi'] ?? '-',
                'tanggal_wisuda' => $tglWisudaFmt,
                'tautan_form'    => $tautanForm,
                'pesan_tambahan' => $pesanFinal,
            ]);

            $email         = \Config\Services::email();
            $emailConfig   = config('Email');
            $pengirimEmail = ! empty($emailConfig->fromEmail)
                ? $emailConfig->fromEmail
                : (! empty($emailConfig->SMTPUser) ? $emailConfig->SMTPUser : 'no-reply@yarsi.ac.id');

            $email->clear(true);
            $email->setFrom($pengirimEmail, 'Layanan Tracer Study The Graduate');
            $email->setTo($emailTujuan);
            $email->setSubject('Undangan Tracer Study Lanjutan - ' . ($pendaftaran['nama'] ?? $pendaftaran['npm'] ?? 'Alumni'));
            $email->setMessage($pesanHtml);

            if (! $email->send()) {
                log_message('error', '[TracerLanjutanNotifier] Gagal kirim email ke ' . $emailTujuan);
                return ['status' => false, 'email' => $emailTujuan, 'reason' => 'smtp_gagal'];
            }

            return ['status' => true, 'email' => $emailTujuan, 'reason' => 'terkirim'];
        } catch (\Throwable $e) {
            log_message('error', '[TracerLanjutanNotifier] Exception kirim email ke ' . $emailTujuan . ': ' . $e->getMessage());
            return ['status' => false, 'email' => $emailTujuan, 'reason' => 'exception'];
        }
    }

    /**
     * Proses semua notifikasi Tracer Study Lanjutan yang jatuh tempo pada $tanggalAcuan (default hari ini).
     * Mencakup baik jadwal otomatis 2 tahun sejak SK Yudisium (B-39) maupun jadwal kustom Staf/Prodi (B-40).
     *
     * @return array{tanggal: string, kandidat: int, terkirim: int, gagal: int, tanpa_email: int, detail: array}
     */
    public static function prosesJadwalHariIni(?string $tanggalAcuan = null, bool $dryRun = false): array
    {
        $tanggal = ($tanggalAcuan !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAcuan))
            ? $tanggalAcuan
            : date('Y-m-d');

        $result = [
            'tanggal'     => $tanggal,
            'kandidat'    => 0,
            'terkirim'    => 0,
            'gagal'       => 0,
            'tanpa_email' => 0,
            'detail'      => [],
        ];

        $model = new PendaftaranWisudaModel();
        $rows  = $model
            ->where('status_wisudawan', 'DISETUJUI')
            ->where('notif_tracer_lanjutan_dikirim_pada IS NULL', null, false)
            ->findAll();

        if (empty($rows)) {
            return $result;
        }

        $skMap      = self::mapTanggalSkYudisiumByNpm(array_column($rows, 'npm'));
        $tautanForm = (new PengaturanGraduateModel())->getTautanTracerLanjutan();

        foreach ($rows as $row) {
            $npm    = trim((string) ($row['npm'] ?? ''));
            $tglSk  = $skMap[$npm] ?? null;
            $jadwal = self::hitungJadwalAktif($row, $tglSk);

            if ($jadwal === null || $jadwal['tanggal'] !== $tanggal) {
                continue;
            }

            $result['kandidat']++;
            $pesan = trim((string) ($row['pesan_tracer_lanjutan'] ?? ''));

            if ($dryRun) {
                $result['detail'][] = [
                    'npm'    => $npm,
                    'nama'   => $row['nama'] ?? '-',
                    'sumber' => $jadwal['sumber'],
                    'email'  => self::resolveEmailWisudawan($row),
                    'status' => 'dry_run',
                ];
                continue;
            }

            $kirim = self::kirimEmailKeWisudawan($row, $tautanForm, $pesan, $jadwal['sumber']);
            if ($kirim['status']) {
                $model->update((int) $row['id'], [
                    'notif_tracer_lanjutan_dikirim_pada' => date('Y-m-d H:i:s'),
                ]);
                $result['terkirim']++;
            } elseif ($kirim['reason'] === 'tanpa_email') {
                $result['tanpa_email']++;
            } else {
                $result['gagal']++;
            }

            $result['detail'][] = [
                'npm'    => $npm,
                'nama'   => $row['nama'] ?? '-',
                'sumber' => $jadwal['sumber'],
                'email'  => $kirim['email'],
                'status' => $kirim['reason'],
            ];
        }

        return $result;
    }
}
