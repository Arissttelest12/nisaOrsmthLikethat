<x-app-layout>
    <x-slot name="title">Terbitkan Surat Jalan</x-slot>

    <div class="mb-3">
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Pengiriman</span>
        </a>
    </div>

    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1 text-dark">Penerbitan Surat Jalan Pengiriman</h2>
        <p class="text-muted small mb-0">Dokumen resmi pengantar barang untuk kurir ekspedisi dan tanda terima pelanggan.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card card-siabon p-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Rujukan Pesanan</h5>
                <div class="mb-2">
                    <span class="text-muted small d-block">Kode Pesanan</span>
                    <strong class="fs-5 text-dark font-monospace">{{ $order->kode_order }}</strong>
                </div>
                <div class="mb-2">
                    <span class="text-muted small d-block">Pelanggan Penerima</span>
                    <strong class="text-dark">{{ $order->customer->nama_pelanggan }}</strong>
                    <div class="small text-muted">{{ $order->customer->alamat ?: '-' }}</div>
                    <div class="small text-muted">Kontak: {{ $order->customer->kontak ?: '-' }}</div>
                </div>
                <div class="mb-3">
                    <span class="text-muted small d-block">Tanggal Order</span>
                    <span class="text-dark">{{ \Carbon\Carbon::parse($order->tanggal_order)->translatedFormat('d M Y') }}</span>
                </div>

                <div class="border-top pt-3">
                    <h6 class="fw-bold text-dark mb-2 small">Item yang Dikirim:</h6>
                    <ul class="list-group list-group-flush small">
                        @foreach($order->items as $item)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong>
                                    <span class="text-muted d-block">{{ $item->productVariant->sku }} ({{ $item->productVariant->ukuran_kemasan }})</span>
                                </div>
                                <span class="badge text-bg-secondary tabular-nums">{{ number_format($item->jumlah, 0, ',', '.') }} pcs</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card card-siabon p-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Data Pengiriman &amp; Ekspedisi</h5>

                <form method="POST" action="{{ route('shipments.store', $order) }}">
                    @csrf

                    <div class="mb-3">
                        <label for="kurir" class="form-label fw-semibold">Kurir / Petugas Ekspedisi / Armada <span class="text-danger">*</span></label>
                        <input id="kurir" type="text" name="kurir" value="{{ old('kurir') }}" class="form-control @error('kurir') is-invalid @enderror" placeholder="Contoh: Kurir Toko (Pak Endang - Motor Box)" required>
                        @error('kurir')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_kirim" class="form-label fw-semibold">Tanggal Berangkat / Kirim <span class="text-danger">*</span></label>
                        <input id="tanggal_kirim" type="date" name="tanggal_kirim" value="{{ old('tanggal_kirim', date('Y-m-d')) }}" class="form-control @error('tanggal_kirim') is-invalid @enderror" required>
                        @error('tanggal_kirim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status Awal Pengiriman</label>
                        <div class="form-control bg-light text-muted small">
                            Dikirim (Surat jalan terbit langsung berstatus dalam pengiriman)
                        </div>
                    </div>

                    <div class="alert alert-light border small d-flex align-items-center gap-2 mb-4" role="note">
                        <i class="bi bi-info-circle text-secondary"></i>
                        <span>Stok produk fisik (FEFO) dipotong saat Anda mengonfirmasi barang telah diterima pelanggan pada rincian Surat Jalan.</span>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 btn-mobile-touch">
                            <i class="bi bi-file-earmark-check me-1"></i>Terbitkan Surat Jalan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
