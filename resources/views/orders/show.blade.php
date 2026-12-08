<x-app-layout>
    <x-slot name="title">Rincian Pesanan {{ $order->kode_order }}</x-slot>

    <div class="mb-3">
        <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Pesanan</span>
        </a>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge text-bg-light border text-secondary text-uppercase mb-1">Faktur Pesanan Pelanggan</span>
                <h2 class="h4 fw-bold mb-1 text-dark font-monospace">{{ $order->kode_order }}</h2>
                <div class="fw-semibold text-dark mb-1">{{ $order->customer->nama_pelanggan }}</div>
                <p class="text-muted small mb-0">
                    Alamat: {{ $order->customer->alamat ?: '-' }} · Kontak: {{ $order->customer->kontak ?: '-' }}
                </p>
                <span class="text-muted small d-block mt-1">
                    Dibuat oleh <strong>{{ $order->user->nama }}</strong> pada {{ \Carbon\Carbon::parse($order->tanggal_order)->translatedFormat('d M Y') }}
                </span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status Pesanan:</span>
                    <x-badge-status :status="$order->status_order" />
                </div>

                @if($order->shipment)
                    <a href="{{ route('shipments.show', $order->shipment) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-2 mt-1">
                        <i class="bi bi-truck"></i>
                        <span>Lihat Surat Jalan: {{ $order->shipment->no_surat_jalan }}</span>
                    </a>
                @elseif(in_array($order->status_order, ['baru', 'diverifikasi', 'diproses'], true))
                    @can('create', \App\Models\Shipment::class)
                        <a href="{{ route('shipments.create', $order) }}" class="btn btn-primary d-inline-flex align-items-center gap-2 mt-1 btn-mobile-touch">
                            <i class="bi bi-file-earmark-plus"></i>
                            <span>Terbitkan Surat Jalan</span>
                        </a>
                    @endcan
                @endif
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-4">
                <span class="text-muted small d-block">Total Nilai Transaksi</span>
                <strong class="fs-5 text-dark text-rupiah">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</strong>
            </div>
            <div class="col-sm-6 col-md-4">
                <span class="text-muted small d-block">Status Pengiriman</span>
                @if($order->shipment)
                    <x-badge-status :status="$order->shipment->status_pengiriman" />
                @else
                    <span class="badge text-bg-light border text-secondary">Belum Terbit Surat Jalan</span>
                @endif
            </div>
            <div class="col-sm-12 col-md-4">
                <span class="text-muted small d-block">Catatan Khusus</span>
                <span class="text-dark">{{ $order->catatan ?: 'Tidak ada catatan khusus.' }}</span>
            </div>
        </div>

        @if(in_array($order->status_order, ['baru', 'diverifikasi', 'diproses'], true))
            @can('update', $order)
                <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex gap-2">
                        @if($order->status_order === 'baru')
                            <form method="POST" action="{{ route('orders.update-status', $order) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="diverifikasi">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-check2-circle me-1"></i>Tandai Diverifikasi
                                </button>
                            </form>
                        @elseif($order->status_order === 'diverifikasi')
                            <form method="POST" action="{{ route('orders.update-status', $order) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="diproses">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-gear me-1"></i>Tandai Diproses Gudang
                                </button>
                            </form>
                        @endif
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalCancelOrder">
                        <i class="bi bi-x-circle me-1"></i>Batalkan Pesanan
                    </button>
                </div>
            @endcan
        @endif
    </div>

    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Rincian Barang yang Dipesan</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 18%;">Kode SKU</th>
                        <th style="width: 35%;">Nama Produk</th>
                        <th style="width: 12%;" class="text-end">Kuantitas</th>
                        <th style="width: 15%;" class="text-end">Harga Satuan</th>
                        <th style="width: 15%;" class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td class="tabular-nums">{{ $idx + 1 }}</td>
                            <td><code class="fw-bold text-dark">{{ $item->productVariant->sku }}</code></td>
                            <td>
                                <strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong>
                                <span class="badge text-bg-light border text-dark ms-1">{{ $item->productVariant->ukuran_kemasan }}</span>
                            </td>
                            <td class="text-end fw-bold tabular-nums">{{ number_format($item->jumlah, 0, ',', '.') }} pcs</td>
                            <td class="text-end text-muted text-rupiah">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold text-dark text-rupiah">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total Keseluruhan</td>
                        <td class="text-end fw-bold fs-6 text-dark text-rupiah">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    @can('update', $order)
    <div class="modal fade" id="modalCancelOrder" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('orders.cancel', $order) }}" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-danger">Batalkan Pesanan: {{ $order->kode_order }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Pesanan yang dibatalkan melepaskan reservasi stok tanpa mengubah stok fisik produk.
                    </p>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <input type="text" name="alasan" class="form-control" placeholder="Contoh: Pelanggan membatalkan permintaan" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Konfirmasi Pembatalan</button>
                </div>
            </form>
        </div>
    </div>
    @endcan
</x-app-layout>
