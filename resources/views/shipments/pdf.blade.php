<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan {{ $shipment->no_surat_jalan }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #222;
            line-height: 1.4;
            margin: 20px;
        }
        .header {
            border-bottom: 2px solid #9A3412;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .company-title {
            font-size: 18px;
            font-weight: bold;
            color: #9A3412;
            margin: 0;
        }
        .company-sub {
            font-size: 10px;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .doc-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            color: #0F172A;
            margin: 15px 0 5px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-number {
            text-align: center;
            font-size: 11px;
            color: #555;
            margin-bottom: 15px;
        }
        table.meta {
            width: 100%;
            margin-bottom: 15px;
        }
        table.meta td {
            vertical-align: top;
            padding: 3px 0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        table.data th, table.data td {
            border: 1px solid #ccc;
            padding: 8px;
        }
        table.data th {
            background-color: #F8EFE4;
            color: #333;
            text-align: left;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        table.signatures {
            width: 100%;
            margin-top: 30px;
        }
        table.signatures td {
            text-align: center;
            vertical-align: bottom;
            width: 33.33%;
            height: 70px;
        }
        .sign-line {
            border-bottom: 1px solid #333;
            width: 80%;
            margin: 0 auto;
            padding-top: 50px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <h1 class="company-title">UD. ABON IBU KARWATI</h1>
                    <p class="company-sub">Produsen Abon Ayam Khas Cianjur Berkualitas — Berdiri Sejak 1991</p>
                    <p class="company-sub">Jl. Raya Sukabumi No. 45 Cianjur, Jawa Barat | Telp: (0263) 261890</p>
                </td>
                <td style="text-align: right; vertical-align: top;">
                    <span style="border: 1px solid #4E7A3D; color: #4E7A3D; padding: 4px 8px; font-weight: bold; font-size: 10px; border-radius: 4px;">
                        HALAL ID3211000000000
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <div class="doc-title">SURAT JALAN PENGIRIMAN</div>
    <div class="doc-number">Nomor: {{ $shipment->no_surat_jalan }}</div>

    <table class="meta">
        <tr>
            <td style="width: 55%;">
                <strong>Penerima / Tujuan:</strong><br>
                <strong>{{ $shipment->order->customer->nama_pelanggan }}</strong><br>
                {{ $shipment->order->customer->alamat ?? '-' }}<br>
                Kontak: {{ $shipment->order->customer->kontak ?? '-' }}
            </td>
            <td style="width: 45%;">
                <strong>Referensi Pesanan:</strong> {{ $shipment->order->kode_order }}<br>
                <strong>Tanggal Kirim:</strong> {{ \Carbon\Carbon::parse($shipment->tanggal_kirim)->format('d/m/Y') }}<br>
                <strong>Kurir / Ekspedisi:</strong> {{ $shipment->kurir }}<br>
                <strong>Petugas Pengirim:</strong> {{ $shipment->user->nama }}
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 25%;">Kode SKU</th>
                <th style="width: 45%;">Nama Produk</th>
                <th style="width: 15%;" class="text-center">Ukuran</th>
                <th style="width: 10%;" class="text-center">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shipment->order->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><code>{{ $item->productVariant->sku }}</code></td>
                    <td>{{ $item->productVariant->product->nama_produk }}</td>
                    <td class="text-center">{{ $item->productVariant->ukuran_kemasan }}</td>
                    <td class="text-center"><strong>{{ $item->jumlah }} pcs</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-size: 11px; font-style: italic; margin-top: 10px;">
        * Catatan: Barang telah diperiksa dalam kondisi baik dan tersegel higienis sebelum diserahkan kepada kurir.
    </p>

    <table class="signatures">
        <tr>
            <td>
                Petugas Gudang / Logistik
                <div class="sign-line">{{ $shipment->user->nama }}</div>
            </td>
            <td>
                Kurir / Pengantar
                <div class="sign-line">{{ $shipment->kurir }}</div>
            </td>
            <td>
                Penerima Barang
                <div class="sign-line">{{ $shipment->order->customer->nama_pelanggan }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
