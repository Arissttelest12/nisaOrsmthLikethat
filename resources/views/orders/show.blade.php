<x-app-layout>
    <x-slot name="title">Rincian Pesanan {{ $order->kode_order }}</x-slot>

    <div class="mb-3">
        <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Pesanan</span>
        </a>
    </div>

    <!-- Order Summary Card -->
    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge bg-light text-muted border text-uppercase mb-1" style="font-size: 0.75rem;">Faktur Pesanan Pelanggan</span>
                <h2 class="brand-font fw-bold mb-1 text-dark">{{ $order->kode_order }}</h2>
                <h5 class="text-primary mb-1">{{ $order->customer->nama_pelanggan }}</h5>
                <p class="text-muted small mb-0">
                    Alamat: {{ $order->customer->alamat ?: '-' }} | Kontak: {{ $order->customer->kontak ?: '-' }}
                </p>
                <span class="text-muted small d-block mt-1">
                    Dibuat oleh: <strong>{{ $order->user->nama }}</strong> pada {{ \Carbon\Carbon::parse($order->tanggal_order)->format('d F Y') }}
                </span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status Pesanan:</span>
                    <x-badge-status :status="$order->status_order" />
                </div>

                <!-- Shipment Link or Button -->
                @if($order->shipment)
                    <a href="{{ route('shipments.show', $order->shipment) }}" class="btn btn-sm btn-info text-white d-inline-flex align-items-center gap-1 mt-2">
                        <span>🚚 Lihat Surat Jalan: {{ $order->shipment->no_surat_jalan }}</span>
                    </a>
                @elseif($order->status_order !== 'dibatalkan' && $order->status_order !== 'selesai')
                    @can('create', \App\Models\Shipment::class)
                        <a href="{{ route('shipments.create', $order) }}" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm mt-2 btn-mobile-touch">
                            <span>🚚 Terbitkan Surat Jalan Pengiriman</span>
                        </a>
                    @endcan
                @endif
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-4">
                <span class="text-muted small d-block">Total Nilai Transaksi:</span>
                <strong class="fs-4 text-primary brand-font">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</strong>
            </div>
            <div class="col-sm-6 col-md-4">
                <span class="text-muted small d-block">Status Pengiriman Barang:</span>
                @if($order->shipment)
                    <x-badge-status :status="$order->shipment->status_pengiriman" />
                @else
                    <span class="badge bg-light text-muted border">Belum Terbit Surat Jalan</span>
                @endif
            </div>
            <div class="col-sm-12 col-md-4">
                <span class="text-muted small d-block">Catatan Khusus:</span>
                <span class="text-dark">{{ $order->catatan ?: 'Tidak ada catatan khusus.' }}</span>
            </div>
        </div>

        <!-- Status Management Action Bar -->
        @if($order->status_order !== 'dibatalkan' && $order->status_order !== 'selesai')
            <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <div class="d-flex gap-2">
                    @if($order->status_order === 'baru')
                        <form method="POST" action="{{ route('orders.update-status', $order) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="diverifikasi">
                            <button type="submit" class="btn btn-sm btn-outline-success">
                                ✓ Tandai Diverifikasi
                            </button>
                        </form>
                    @elseif($order->status_order === 'diverifikasi')
                        <form method="POST" action="{{ route('orders.update-status', $order) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="diproses">
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                ⚙ Tandai Diproses Gudang
                            </button>
                        </form>
                    @endif
                </div>

                @can('update', $order)
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalCancelOrder">
                        ✕ Batalkan Pesanan Ini
                    </button>
                @endcan
            </div>
        @endif
    </div>

    <!-- Order Items Table -->
    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Rincian Barang yang Dipesan</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 20%;">Kode SKU</th>
                        <th style="width: 35%;">Nama Produk Abon</th>
                        <th style="width: 15%;" class="text-center">Kuantitas</th>
                        <th style="width: 12%;" class="text-end">Harga Satuan (Snapshot)</th>
                        <th style="width: 13%;" class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><code class="fw-bold text-dark fs-6">{{ $item->productVariant->sku }}</code></td>
                            <td>
                                <strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong>
                                <span class="badge bg-light text-dark border ms-1">{{ $item->productVariant->ukuran_kemasan }}</span>
                            </td>
                            <td class="text-center fw-bold fs-6">{{ number_format($item->jumlah, 0) }} pcs</td>
                            <td class="text-end text-muted">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-dark">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Grand Total:</td>
                        <td class="text-end fw-bold fs-5 text-primary">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Modal Cancel Order -->
    <div class="modal fade" id="modalCancelOrder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-danger">Batalkan Pesanan: {{ $order->kode_order }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Pesanan yang dibatalkan tidak akan mengubah stok fisik produk karena pemotongan stok hanya dilakukan saat barang resmi dikonfirmasi terkirim.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alasan Pembatalan</label>
                        <input type="text" name="alasan" class="form-control" placeholder="Contoh: Pelanggan membatalkan permintaan / salah input" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Konfirmasi Pembatalan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
