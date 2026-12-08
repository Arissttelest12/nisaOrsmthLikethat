<x-app-layout>
    <x-slot name="title">Surat Jalan {{ $shipment->no_surat_jalan }}</x-slot>

    <div class="mb-3 d-flex justify-content-between align-items-center">
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Surat Jalan</span>
        </a>
        <a href="{{ route('shipments.pdf', $shipment) }}" target="_blank" class="btn btn-sm btn-outline-dark d-inline-flex align-items-center gap-1">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/>
                <path d="M4.603 14.087a.81.81 0 0 1-.438-.42c-.195-.388-.13-.776.08-1.103.14-.216.36-.39.65-.512.454-.19 1.096-.284 1.9-.284.18 0 .36.006.54.017.29-.29.58-.61.85-.95.42-.53.76-1.1 1.01-1.68.14-.33.24-.65.31-.96.06-.27.08-.5.06-.69a.9.9 0 0 0-.25-.56.68.68 0 0 0-.53-.2c-.3 0-.54.12-.7.34-.17.23-.23.55-.18.94.03.22.09.47.18.73.11.3.26.63.45.97.23.41.51.84.83 1.28.32.44.68.86 1.07 1.25.33.33.67.63 1.02.89.28.21.56.38.82.5.26.13.49.2.68.2.2 0 .36-.06.47-.18.12-.13.17-.32.14-.57-.03-.28-.15-.62-.35-1.02-.19-.39-.47-.84-.82-1.33-.35-.49-.77-1.01-1.25-1.54-.48-.54-1.01-1.08-1.57-1.61a35 35 0 0 0-1.64-1.48c-.53-.45-1.05-.86-1.55-1.21-.49-.35-.95-.62-1.35-.8-.4-.18-.73-.26-.98-.24-.31.02-.55.15-.71.38-.17.23-.22.56-.16.98.05.34.18.73.39 1.15.2.42.48.87.83 1.34.35.47.76.95 1.22 1.43.46.48.96.95 1.48 1.4z"/>
            </svg>
            <span>Cetak Dokumen PDF Surat Jalan</span>
        </a>
    </div>

    <!-- Surat Jalan Header Card -->
    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge bg-light text-muted border text-uppercase mb-1" style="font-size: 0.75rem;">Surat Jalan Distribusi</span>
                <h2 class="brand-font fw-bold mb-1 text-dark">{{ $shipment->no_surat_jalan }}</h2>
                <h5 class="text-primary mb-1">Tujuan: {{ $shipment->order->customer->nama_pelanggan }}</h5>
                <p class="text-muted small mb-0">
                    Alamat: {{ $shipment->order->customer->alamat ?: '-' }} | Kontak: {{ $shipment->order->customer->kontak ?: '-' }}
                </p>
                <span class="text-muted small d-block mt-1">
                    Petugas Dispatch: <strong>{{ $shipment->user->nama }}</strong> | Referensi: 
                    <a href="{{ route('orders.show', $shipment->order) }}" class="fw-semibold text-decoration-none">
                        {{ $shipment->order->kode_order }}
                    </a>
                </span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status Pengiriman:</span>
                    <x-badge-status :status="$shipment->status_pengiriman" />
                </div>

                @if($shipment->status_pengiriman !== 'diterima')
                    @can('update', $shipment)
                        <form method="POST" action="{{ route('shipments.confirm', $shipment) }}" onsubmit="return confirm('Apakah Anda yakin barang telah sampai dan diterima dengan baik oleh pelanggan? Konfirmasi ini akan otomatis memotong stok fisik produk di gudang.');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-success btn-mobile-touch shadow-sm mt-2">
                                <span class="fs-6 fw-bold">✓ Konfirmasi Barang Diterima Pelanggan</span>
                            </button>
                        </form>
                    @endcan
                @else
                    <div class="badge bg-success-subtle text-success border border-success p-2 mt-2">
                        ✓ Telah Diterima pada {{ \Carbon\Carbon::parse($shipment->tanggal_diterima)->format('d F Y') }}
                    </div>
                @endif
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Armada / Kurir:</span>
                <strong class="fs-5 text-dark">{{ $shipment->kurir }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Berangkat:</span>
                <strong class="fs-5 text-dark">{{ $shipment->tanggal_kirim ? \Carbon\Carbon::parse($shipment->tanggal_kirim)->format('d F Y') : '-' }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Penerimaan:</span>
                <strong class="fs-5 text-dark">{{ $shipment->tanggal_diterima ? \Carbon\Carbon::parse($shipment->tanggal_diterima)->format('d F Y') : 'Dalam Perjalanan' }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Status Pesanan Terkait:</span>
                <x-badge-status :status="$shipment->order->status_order" />
            </div>
        </div>
    </div>

    <!-- Items in Shipment -->
    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Daftar Muatan Produk dalam Surat Jalan</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 25%;">Kode SKU</th>
                        <th style="width: 45%;">Nama Produk Abon</th>
                        <th style="width: 15%;" class="text-center">Ukuran Kemasan</th>
                        <th style="width: 10%;" class="text-center">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shipment->order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><code>{{ $item->productVariant->sku }}</code></td>
                            <td><strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $item->productVariant->ukuran_kemasan }}</span></td>
                            <td class="text-center fw-bold fs-6">{{ $item->jumlah }} pcs</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stock Movement Ledger Trace (if delivered) -->
    @if($shipment->status_pengiriman === 'diterima')
        @php
            $movements = \App\Models\ProductStockMovement::where('order_id', $shipment->order_id)->with('productVariant.product')->get();
        @endphp
        @if($movements->isNotEmpty())
            <div class="card card-siabon p-4 mb-4">
                <h5 class="fw-bold mb-3 text-success border-bottom pb-2">Jejak Mutasi Buku Besar Stok (Barang Keluar Gudang)</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>SKU Produk</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah Dipotong</th>
                                <th class="text-end">Stok Sebelum</th>
                                <th class="text-end">Stok Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movements as $m)
                                <tr>
                                    <td>{{ $m->created_at->format('d/m/Y H:i') }} WIB</td>
                                    <td><code>{{ $m->productVariant->sku }}</code></td>
                                    <td><span class="badge bg-primary">KELUAR (PENGIRIMAN)</span></td>
                                    <td class="text-end fw-bold text-danger">-{{ number_format($m->jumlah, 0) }} pcs</td>
                                    <td class="text-end text-muted">{{ number_format($m->stok_sebelum, 0) }}</td>
                                    <td class="text-end fw-bold text-dark">{{ number_format($m->stok_sesudah, 0) }} pcs</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</x-app-layout>
