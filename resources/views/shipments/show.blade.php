<x-app-layout>
    <x-slot name="title">Surat Jalan {{ $shipment->no_surat_jalan }}</x-slot>

    <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Surat Jalan</span>
        </a>
        <a href="{{ route('shipments.pdf', $shipment) }}" target="_blank" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-file-earmark-pdf"></i>
            <span>Cetak PDF Surat Jalan</span>
        </a>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge text-bg-light border text-secondary text-uppercase mb-1">Surat Jalan Distribusi</span>
                <h2 class="h4 fw-bold mb-1 text-dark font-monospace">{{ $shipment->no_surat_jalan }}</h2>
                <div class="fw-semibold text-dark mb-1">Tujuan: {{ $shipment->order->customer->nama_pelanggan }}</div>
                <p class="text-muted small mb-0">
                    Alamat: {{ $shipment->order->customer->alamat ?: '-' }} · Kontak: {{ $shipment->order->customer->kontak ?: '-' }}
                </p>
                <span class="text-muted small d-block mt-1">
                    Petugas: <strong>{{ $shipment->user->nama }}</strong> · Referensi:
                    <a href="{{ route('orders.show', $shipment->order) }}" class="fw-semibold text-decoration-none font-monospace">
                        {{ $shipment->order->kode_order }}
                    </a>
                </span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status Pengiriman:</span>
                    <x-badge-status :status="$shipment->status_pengiriman" />
                </div>

                @if($shipment->status_pengiriman === 'dikirim')
                    @can('update', $shipment)
                        <button type="button" class="btn btn-primary btn-mobile-touch mt-1" data-bs-toggle="modal" data-bs-target="#modalConfirmDelivery">
                            <i class="bi bi-check2-circle me-2"></i>Konfirmasi Barang Diterima
                        </button>
                    @endcan
                @elseif($shipment->status_pengiriman === 'diterima')
                    <span class="badge text-bg-success p-2 mt-1">
                        <i class="bi bi-check-circle me-1"></i>Diterima pada {{ \Carbon\Carbon::parse($shipment->tanggal_diterima)->translatedFormat('d M Y') }}
                    </span>
                @endif
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Armada / Kurir</span>
                <strong class="text-dark">{{ $shipment->kurir }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Berangkat</span>
                <strong class="text-dark">{{ $shipment->tanggal_kirim ? \Carbon\Carbon::parse($shipment->tanggal_kirim)->translatedFormat('d M Y') : '-' }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Penerimaan</span>
                <strong class="text-dark">{{ $shipment->tanggal_diterima ? \Carbon\Carbon::parse($shipment->tanggal_diterima)->translatedFormat('d M Y') : 'Dalam Perjalanan' }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Status Pesanan</span>
                <x-badge-status :status="$shipment->order->status_order" />
            </div>
        </div>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Daftar Muatan Produk dalam Surat Jalan</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th style="width: 22%;">Kode SKU</th>
                        <th style="width: 44%;">Nama Produk</th>
                        <th style="width: 14%;" class="text-center">Kemasan</th>
                        <th style="width: 14%;" class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($shipment->order->items as $idx => $item)
                        <tr>
                            <td class="tabular-nums">{{ $idx + 1 }}</td>
                            <td><code>{{ $item->productVariant->sku }}</code></td>
                            <td><strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong></td>
                            <td class="text-center"><span class="badge text-bg-light border text-dark">{{ $item->productVariant->ukuran_kemasan }}</span></td>
                            <td class="text-end fw-bold tabular-nums">{{ number_format($item->jumlah, 0, ',', '.') }} pcs</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($shipment->status_pengiriman === 'diterima')
        @php
            $movements = \App\Models\ProductStockMovement::where('order_id', $shipment->order_id)->with(['productVariant.product', 'productionBatch'])->get();
        @endphp
        @if($movements->isNotEmpty())
            <div class="card card-siabon p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Jejak Mutasi Buku Besar Stok (FEFO)</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>SKU Produk</th>
                                <th>Batch (FEFO)</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Stok Sebelum</th>
                                <th class="text-end">Stok Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movements as $m)
                                <tr>
                                    <td class="text-nowrap">{{ $m->created_at->translatedFormat('d M Y, H:i') }} WIB</td>
                                    <td><code>{{ $m->productVariant->sku }}</code></td>
                                    <td class="font-monospace small">{{ $m->productionBatch?->kode_batch ?? '-' }}</td>
                                    <td><span class="badge text-bg-secondary">KELUAR</span></td>
                                    <td class="text-end fw-bold text-danger tabular-nums">-{{ number_format($m->jumlah, 0, ',', '.') }} pcs</td>
                                    <td class="text-end text-muted tabular-nums">{{ number_format($m->stok_sebelum, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-dark tabular-nums">{{ number_format($m->stok_sesudah, 0, ',', '.') }} pcs</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    @if($shipment->status_pengiriman === 'dikirim')
        @can('update', $shipment)
        <div class="modal fade" id="modalConfirmDelivery" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('shipments.confirm', $shipment) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Konfirmasi Penerimaan Barang</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">
                            Apakah Anda yakin muatan pada Surat Jalan <strong>{{ $shipment->no_surat_jalan }}</strong> telah diterima oleh <strong>{{ $shipment->order->customer->nama_pelanggan }}</strong>? Tindakan ini memotong stok fisik produk menggunakan metode FEFO dan menandai pesanan selesai.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Ya, Konfirmasi Diterima</button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    @endif
</x-app-layout>
