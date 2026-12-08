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
                'nama_produk',
                'sku',
                'ukuran_kemasan',
                'stok_saat_ini',
                'stok_minimum',
                'stok_maksimum',
                'status_stok'
            )
            ->get()
            ->map(function ($row) {
                return (object) [
                    'kategori' => 'Produk Jadi',
                    'nama_item' => "{$row->nama_produk} ({$row->sku} - {$row->ukuran_kemasan})",
                    'satuan' => 'kemasan',
                    'stok_saat_ini' => $row->stok_saat_ini,
                    'stok_minimum' => $row->stok_minimum,
                    'stok_maksimum' => $row->stok_maksimum,
                    'status_stok' => $row->status_stok,
                ];
            });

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
