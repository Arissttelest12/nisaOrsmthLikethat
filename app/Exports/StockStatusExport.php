<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockStatusExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    public function collection(): Collection
    {
        $rawMaterials = DB::table('v_status_stok_bahan_baku')
            ->select(
                DB::raw("'Bahan Baku' as kategori"),
                'nama_bahan as nama_item',
                'satuan',
                'stok_saat_ini',
                'stok_minimum',
                'stok_maksimum',
                'status_stok'
            )
            ->get();

        $products = DB::table('v_status_stok_produk')
            ->select(
                DB::raw("'Produk Jadi' as kategori"),
                DB::raw("CONCAT(nama_produk, ' (', sku, ' - ', ukuran_kemasan, ')') as nama_item"),
                DB::raw("'kemasan' as satuan"),
                'stok_saat_ini',
                'stok_minimum',
                'stok_maksimum',
                'status_stok'
            )
            ->get();

        return $rawMaterials->concat($products);
    }

    public function headings(): array
    {
        return [
            'Kategori Item',
            'Nama Item / SKU',
            'Satuan',
            'Stok Saat Ini',
            'Stok Minimum',
            'Stok Maksimum',
            'Status Stok',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'B5502E']]],
        ];
    }
}
