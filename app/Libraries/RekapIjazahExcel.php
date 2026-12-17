<?php

namespace App\Libraries;

use App\Models\SemesterGraduateModel;
use App\Models\StatusIjazahModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * B-58 - Berkas Excel rekap ijazah: lembar "Rekap per Periode" dan "Daftar Lulusan".
 */
class RekapIjazahExcel
{
    private const LABEL_FORM = [
        'MENUNGGU'  => 'Menunggu Verifikasi',
        'DISETUJUI' => 'Disetujui',
        'DITOLAK'   => 'Ditolak',
    ];

    /**
     * @param array<string, array>  $rekap      jumlah per status untuk tiap periode, beserta "label" dan "total"
     * @param array[]               $lulusan    baris sesuai filter
     * @param array<string, string> $keterangan keterangan filter, mis. ['Periode' => 'Semua Periode']
     */
    public function buat(array $rekap, array $lulusan, array $keterangan): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        $baris = [];
        $total = array_fill_keys(array_keys(StatusIjazahModel::LABEL), 0) + ['total' => 0];
        foreach ($rekap as $item) {
            $baris[] = $this->barisRekap($item['label'], $item);
            foreach (array_keys($total) as $kunci) {
                $total[$kunci] += $item[$kunci];
            }
        }
        $baris[] = $this->barisRekap('Total', $total);

        $sheet = $spreadsheet->getActiveSheet()->setTitle('Rekap per Periode');
        $akhir = $this->isiLembar(
            $sheet,
            'Rekap Pengambilan Ijazah',
            $keterangan,
            array_merge(['Periode'], array_values(StatusIjazahModel::LABEL), ['Total']),
            $baris
        );
        $sheet->getStyle("A{$akhir}:E{$akhir}")->getFont()->setBold(true);

        $baris = [];
        foreach (array_values($lulusan) as $i => $r) {
            $baris[] = [
                $i + 1,
                $r['npm'],
                $r['nama'] ?: '-',
                $r['prodi'] ?: '-',
                SemesterGraduateModel::formatNama(null, $r['kode_semester'] ?: '-'),
                $this->tanggal($r['tanggal_wisuda'], 'd/m/Y'),
                self::LABEL_FORM[$r['status_form']] ?? 'Belum Mengisi',
                StatusIjazahModel::label($r['status_ijazah']),
                $r['dicatat_oleh_nama'] ?: '-',
                $this->tanggal($r['dicatat_pada'], 'd/m/Y H:i'),
            ];
        }
        $this->isiLembar(
            $spreadsheet->createSheet()->setTitle('Daftar Lulusan'),
            'Daftar Lulusan',
            $keterangan,
            ['No', 'NPM', 'Nama Lulusan', 'Program Studi', 'Periode', 'Tanggal Wisuda', 'Form Pengambilan', 'Status Ijazah', 'Dicatat Oleh', 'Dicatat Pada'],
            $baris
        );
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function barisRekap(string $label, array $jumlah): array
    {
        $baris = [$label];
        foreach (array_keys(StatusIjazahModel::LABEL) as $kode) {
            $baris[] = (int) $jumlah[$kode];
        }
        $baris[] = (int) $jumlah['total'];

        return $baris;
    }

    private function tanggal(string $nilai, string $format): string
    {
        $ts = ($nilai === '' || str_starts_with($nilai, '0000')) ? false : strtotime($nilai);

        return $ts ? date($format, $ts) : '-';
    }

    /** Isi judul, keterangan filter, lalu tabel. Mengembalikan nomor baris terakhir. */
    private function isiLembar(Worksheet $sheet, string $judul, array $keterangan, array $header, array $baris): int
    {
        $kolomAkhir = Coordinate::stringFromColumnIndex(count($header));

        $sheet->setCellValueExplicit('A1', $judul, DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $no = 2;
        foreach ($keterangan as $nama => $nilai) {
            $sheet->setCellValueExplicit('A' . $no++, $nama . ': ' . $nilai, DataType::TYPE_STRING);
        }

        $awal  = ++$no; // satu baris kosong sebelum tabel
        $lebar = array_map('mb_strlen', $header);
        foreach (array_merge([$header], $baris) as $isi) {
            foreach ($isi as $i => $nilai) {
                // Teks ditulis eksplisit: NPM tidak berubah menjadi angka dan "=..." tidak menjadi rumus.
                $sheet->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($i + 1) . $no,
                    $nilai,
                    is_int($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING
                );
                $lebar[$i] = max($lebar[$i], mb_strlen((string) $nilai));
            }
            $no++;
        }
        $akhir = $no - 1;

        $sheet->getStyle("A{$awal}:{$kolomAkhir}{$awal}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1C476C']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A{$awal}:{$kolomAkhir}{$akhir}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D1D3E2');
        $sheet->freezePane('A' . ($awal + 1));

        foreach ($lebar as $i => $panjang) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth(min($panjang + 4, 45));
        }

        return $akhir;
    }
}
