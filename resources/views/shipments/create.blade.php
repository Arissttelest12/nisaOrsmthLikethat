<x-app-layout>
    <x-slot name="title">Terbitkan Surat Jalan</x-slot>

    <div class="mb-3">
        <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Pengiriman</span>
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Penerbitan Surat Jalan Pengiriman</h2>
            <p class="text-muted mb-0">Dokumen resmi pengantar barang untuk kurir ekspedisi dan tanda terima pelanggan.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Order Summary Card -->
        <div class="col-lg-5">
            <div class="card card-siabon p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Rujukan Pesanan</h5>
                <div class="mb-2">
                    <span class="text-muted small d-block">Kode Pesanan:</span>
                    <strong class="fs-5 text-dark font-monospace">{{ $order->kode_order }}</strong>
                </div>
                <div class="mb-2">
                    <span class="text-muted small d-block">Pelanggan Penerima:</span>
                    <strong class="text-primary">{{ $order->customer->nama_pelanggan }}</strong>
                    <div class="small text-muted">{{ $order->customer->alamat ?: '-' }}</div>
                    <div class="small text-muted">Kontak: {{ $order->customer->kontak ?: '-' }}</div>
                </div>
                <div class="mb-3">
                    <span class="text-muted small d-block">Tanggal Order:</span>
                    <span class="text-dark">{{ \Carbon\Carbon::parse($order->tanggal_order)->format('d F Y') }}</span>
                </div>

                <div class="border-top pt-3">
                    <h6 class="fw-bold text-dark mb-2">Item yang Dikirim:</h6>
                    <ul class="list-group list-group-flush small">
                        @foreach($order->items as $item)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="text-dark">{{ $item->productVariant->product->nama_produk }}</strong>
                                    <span class="text-muted d-block">{{ $item->productVariant->sku }} ({{ $item->productVariant->ukuran_kemasan }})</span>
                                </div>
                                <span class="badge bg-primary rounded-pill">{{ $item->jumlah }} pcs</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <!-- Form Dispatch -->
        <div class="col-lg-7">
            <div class="card card-siabon p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Data Pengiriman & Ekspedisi</h5>

                <form method="POST" action="{{ route('shipments.store', $order) }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kurir / Petugas Ekspedisi / Armada <span class="text-danger">*</span></label>
                        <input type="text" name="kurir" value="{{ old('kurir') }}" class="form-control form-control-lg" placeholder="Contoh: Kurir Toko (Pak Endang - Motor Box) / JNE Trucking" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Berangkat / Kirim <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_kirim" value="{{ old('tanggal_kirim', date('Y-m-d')) }}" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Status Awal Pengiriman</label>
                        <select name="status_pengiriman" class="form-select">
                            <option value="dikirim" selected>Dalam Pengiriman (Sedang dibawa kurir)</option>
                            <option value="dijadwalkan">Dijadwalkan (Menunggu armada siap)</option>
                        </select>
                    </div>

                    <div class="alert alert-warning py-2 px-3 small d-flex align-items-center gap-2 mb-4" role="alert">
                        <span>⚠</span>
                        <span>Stok produk fisik akan berkurang saat Anda menekan tombol 'Konfirmasi Barang Diterima' pada halaman rincian Surat Jalan ini.</span>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ route('shipments.index') }}" class="btn btn-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 btn-mobile-touch">
                            Terbitkan Surat Jalan (SJ)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
