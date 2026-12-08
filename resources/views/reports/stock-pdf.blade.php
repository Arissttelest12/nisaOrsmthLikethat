<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok SiAbon - {{ $date }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #222;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #9A3412;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .title {
            color: #9A3412;
            font-size: 16px;
            font-weight: bold;
            margin: 0;
        }
        .sub {
            font-size: 10px;
            color: #475569;
            margin: 2px 0;
        }
        .report-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            color: #0F172A;
            margin: 15px 0 5px 0;
            text-transform: uppercase;
        }
        .date-sub {
            text-align: center;
            font-size: 10px;
            color: #475569;
            margin-bottom: 15px;
        }
        h3 {
            font-size: 12px;
            color: #9A3412;
            margin-top: 15px;
            margin-bottom: 6px;
            border-bottom: 1px solid #E2E8F0;
            padding-bottom: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 6px 8px;
        }
        th {
            background-color: #F8EFE4;
            font-weight: bold;
            text-align: left;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .badge {
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 9px;
            display: inline-block;
        }
        .badge-aman { background: #EAF3E7; color: #1e4514; }
        .badge-kritis { background: #FDEDEC; color: #781c13; }
        .badge-overstock { background: #FEF5E7; color: #875402; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">UD. ABON IBU KARWATI</div>
        <div class="sub">Sistem Informasi Manajemen Stok & Distribusi (SiAbon)</div>
    </div>

    <div class="report-title">LAPORAN POSISI STOK & INVENTARIS</div>
    <div class="date-sub">Posisi per tanggal: {{ $date }}</div>

    <h3>1. Bahan Baku & Komponen Produksi</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 40%;">Nama Bahan Baku</th>
                <th style="width: 15%;" class="text-center">Satuan</th>
                <th style="width: 15%;" class="text-right">Stok Saat Ini</th>
                <th style="width: 15%;" class="text-right">Ambang Min - Max</th>
                <th style="width: 10%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rawMaterials as $idx => $rm)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $rm->nama_bahan }}</td>
                    <td class="text-center">{{ $rm->satuan }}</td>
                    <td class="text-right"><strong>{{ number_format($rm->stok_saat_ini, 2, ',', '.') }}</strong></td>
                    <td class="text-right">{{ number_format($rm->stok_minimum, 0) }} - {{ number_format($rm->stok_maksimum, 0) }}</td>
                    <td class="text-center">
                        <span class="badge badge-{{ $rm->status_stok }}">{{ strtoupper($rm->status_stok) }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>2. Produk Jadi Siap Distribusi</h3>
    <table>
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 20%;">SKU</th>
                <th style="width: 30%;">Nama Produk</th>
                <th style="width: 15%;" class="text-center">Ukuran</th>
                <th style="width: 15%;" class="text-right">Stok (Pcs)</th>
                <th style="width: 15%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $idx => $p)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><code>{{ $p->sku }}</code></td>
                    <td>{{ $p->nama_produk }}</td>
                    <td class="text-center">{{ $p->ukuran_kemasan }}</td>
                    <td class="text-right"><strong>{{ number_format($p->stok_saat_ini, 0, ',', '.') }}</strong></td>
                    <td class="text-center">
                        <span class="badge badge-{{ $p->status_stok }}">{{ strtoupper($p->status_stok) }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
