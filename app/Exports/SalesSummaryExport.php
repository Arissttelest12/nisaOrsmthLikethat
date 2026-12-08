<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SalesSummaryExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    public function collection(): Collection
    {
        return DB::table('v_ringkasan_penjualan_harian')
            ->select('tanggal_order', 'jumlah_order', 'total_penjualan')
            ->orderBy('tanggal_order', 'desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Tanggal Order',
            'Jumlah Order Selesai/Aktif',
            'Total Nilai Penjualan (Rp)',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '7A3418']]],
        ];
    }
}
