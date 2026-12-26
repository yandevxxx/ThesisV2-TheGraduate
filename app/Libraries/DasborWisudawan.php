<?php

namespace App\Libraries;

use App\Models\BerkasPendaftaranWisudaModel;
use App\Models\InfoPengambilanIjazahModel;
use App\Models\PendaftaranWisudaModel;
use App\Models\PengajuanSklModel;
use App\Models\PengambilanIjazahModel;
use App\Models\PersyaratanWisudaModel;
use App\Models\StatusIjazahModel;

/**
 * Ringkasan data untuk Dasbor Wisudawan (role alumni).
 *
 * BUG-25: dasbor sebelumnya memakai data contoh yang ditulis langsung di view.
 * Seluruh nilai kini dibaca dari pendaftaran wisuda, pengajuan SKL, berkas
 * persyaratan wisuda, dan form pengambilan ijazah milik wisudawan.
 */
final class DasborWisudawan
{
    public static function ringkasan(string $npm): array
    {
        $npm = trim($npm);

        $pendaftaran = $npm !== '' ? self::aman(static fn () => (new PendaftaranWisudaModel())->getByNpm($npm)) : null;
        $skl         = $npm !== '' ? self::aman(static fn () => (new PengajuanSklModel())->getByNpm($npm)) : null;
        $pengambilan = $npm !== '' ? self::aman(static fn () => (new PengambilanIjazahModel())->getByNpm($npm)) : null;

        $ijazah      = $npm !== '' ? self::aman(static fn () => (new StatusIjazahModel())->getByNpm($npm)) : null;

        // Lokasi & jadwal mengikuti periode lulusan, sama dengan email "Ijazah Siap Diambil" (B-57).
        $infoIjazah = null;
        if ($pendaftaran !== null && strtoupper((string) ($ijazah['status'] ?? '')) === StatusIjazahModel::SIAP_DIAMBIL) {
            $infoIjazah = self::aman(static fn () => (new InfoPengambilanIjazahModel())->getByKodeSemester((string) ($pendaftaran['kode_semester'] ?? '')));
        }

        $berkasMap = [];
        if ($pendaftaran !== null) {
            $berkasMap = self::aman(static fn () => (new BerkasPendaftaranWisudaModel())->getBerkasMapByPendaftaranId((int) $pendaftaran['id'])) ?? [];
        }

        $berkas = [];
        foreach (self::aman(static fn () => (new PersyaratanWisudaModel())->getPersyaratanAktif()) ?? [] as $item) {
            $berkas[] = [
                'nama'     => (string) $item['nama'],
                'is_wajib' => ! empty($item['is_wajib']),
                'status'   => isset($berkasMap[$item['nama']]) || isset($berkasMap['id_' . $item['id']]),
            ];
        }
        $terpenuhi = count(array_filter($berkas, static fn (array $b): bool => $b['status']));

        return [
            'pendaftaran' => self::statusPendaftaran($pendaftaran),
            'skl'         => self::statusSkl($skl),
            'pengambilan' => self::statusPengambilan($pengambilan),
            'ijazah'      => self::statusIjazah($ijazah, $infoIjazah),
            'berkas'      => $berkas,
            'terpenuhi'   => $terpenuhi,
            'total'       => count($berkas),
            'persen'      => $berkas === [] ? 0 : (int) round($terpenuhi / count($berkas) * 100),
        ];
    }

    /** @return array{label: string, keterangan: string} */
    public static function statusPendaftaran(?array $pendaftaran): array
    {
        if ($pendaftaran === null || strtoupper((string) ($pendaftaran['status_biodata'] ?? '')) === 'DRAFT') {
            return ['label' => 'Belum Mendaftar', 'keterangan' => ''];
        }
        if (strtoupper((string) ($pendaftaran['status_wisudawan'] ?? '')) === 'DISETUJUI') {
            $tanggal = (string) ($pendaftaran['tanggal_wisuda'] ?? '');
            $waktu   = $tanggal !== '' ? strtotime($tanggal) : false;

            return ['label' => 'Wisudawan', 'keterangan' => $waktu ? 'Tanggal wisuda ' . date('d/m/Y', $waktu) : 'Tanggal wisuda belum ditetapkan'];
        }

        return ['label' => 'Sudah Mendaftar', 'keterangan' => 'Menunggu penetapan wisudawan'];
    }

    /** @return array{label: string, keterangan: string} */
    public static function statusSkl(?array $pengajuan): array
    {
        if ($pengajuan === null) {
            return ['label' => 'Belum Diajukan', 'keterangan' => ''];
        }
        $status = strtolower(trim((string) ($pengajuan['status'] ?? '')));
        if ($status === 'disetujui' && trim((string) ($pengajuan['file_skl'] ?? '')) !== '') {
            return ['label' => 'Sudah Terbit', 'keterangan' => 'SKL Resmi sudah dikirim'];
        }
        if ($status === 'ditolak') {
            return ['label' => 'Belum Terbit', 'keterangan' => 'Pengajuan ditolak'];
        }

        return ['label' => 'Belum Terbit', 'keterangan' => 'Pengajuan sedang diproses'];
    }

    /** @return array{label: string, keterangan: string} */
    public static function statusPengambilan(?array $form): array
    {
        switch (strtoupper((string) ($form['status'] ?? ''))) {
            case 'MENUNGGU':
                return ['label' => 'Menunggu Verifikasi', 'keterangan' => 'Form sedang diperiksa Staf'];

            case 'DISETUJUI':
                return ['label' => 'Disetujui', 'keterangan' => 'Form pengambilan ijazah disetujui'];

            case 'DITOLAK':
                return ['label' => 'Ditolak', 'keterangan' => 'Perbaiki lalu kirim ulang form'];

            default:
                return ['label' => 'Belum Diajukan', 'keterangan' => 'Isi form di menu Pengambilan Ijazah'];
        }
    }

    /**
     * Status ijazah yang dicatat Staf (B-47). Info pengambilan hanya diisi saat "Siap Diambil".
     *
     * @return array{label: string, warna: string, keterangan: string, info: array<string, string>}
     */
    public static function statusIjazah(?array $status, ?array $info = null): array
    {
        $kode  = strtoupper((string) ($status['status'] ?? ''));
        $hasil = ['label' => StatusIjazahModel::label($kode), 'warna' => 'secondary', 'keterangan' => 'Ijazah belum dapat diambil.', 'info' => []];

        if ($kode === StatusIjazahModel::SUDAH_DIAMBIL) {
            return ['warna' => 'success', 'keterangan' => 'Ijazah sudah diserahterimakan.'] + $hasil;
        }
        if ($kode !== StatusIjazahModel::SIAP_DIAMBIL) {
            return $hasil;
        }

        foreach (['Lokasi' => 'lokasi', 'Jadwal' => 'jadwal_pengambilan', 'Dokumen yang dibawa' => 'dokumen_dibawa'] as $judul => $kolom) {
            $isi = trim((string) ($info[$kolom] ?? ''));
            if ($isi !== '') {
                $hasil['info'][$judul] = $isi;
            }
        }

        return [
            'warna'      => 'primary',
            'keterangan' => $hasil['info'] === []
                ? 'Ijazah sudah dapat diambil. Hubungi Staf untuk lokasi dan jadwalnya.'
                : 'Ijazah sudah dapat diambil sesuai informasi berikut.',
        ] + $hasil;
    }

    /** Menjalankan query tanpa menghentikan dasbor bila tabel belum tersedia. */
    private static function aman(callable $ambil)
    {
        try {
            return $ambil();
        } catch (\Throwable $e) {
            log_message('error', '[DasborWisudawan] ' . $e->getMessage());

            return null;
        }
    }
}
