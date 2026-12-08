<x-app-layout>
    <x-slot name="title">Surat Jalan &amp; Pengiriman</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Distribusi &amp; Surat Jalan Pengiriman</h2>
            <p class="text-muted small mb-0">Penerbitan surat jalan resmi, pelacakan kurir, dan konfirmasi penerimaan barang di pelanggan.</p>
        </div>
    </div>

    <!-- Pending Orders Ready to Ship -->
    @if($pendingOrders->isNotEmpty())
        <div class="card card-siabon border-start border-4 border-warning p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0 text-dark fs-6">
                    <i class="bi bi-clock-history me-1 text-warning"></i>Pesanan Siap Dikirim ({{ $pendingOrders->count() }})
                </h5>
                <small class="text-muted">Menunggu penerbitan Surat Jalan</small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Order</th>
                            <th>Pelanggan</th>
                            <th>Tgl Order</th>
                            <th class="text-end">Total Nilai</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingOrders as $po)
                            <tr>
                                <td><strong class="text-dark font-monospace">{{ $po->kode_order }}</strong></td>
                                <td>{{ $po->customer->nama_pelanggan }}</td>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($po->tanggal_order)->translatedFormat('d M Y') }}</td>
                                <td class="text-end fw-semibold text-rupiah">Rp {{ number_format($po->total_harga, 0, ',', '.') }}</td>
                                <td class="text-center"><x-badge-status :status="$po->status_order" /></td>
                                <td class="text-end">
                                    @can('create', \App\Models\Shipment::class)
                                        <a href="{{ route('shipments.create', $po) }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-plus-lg"></i>
                                            <span>Buat Surat Jalan</span>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Filter & Shipments Table -->
    <div class="card card-siabon p-3">
        <h5 class="fw-bold mb-3 text-dark fs-6">Daftar Surat Jalan Pengiriman</h5>
        <form method="GET" action="{{ route('shipments.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nomor surat jalan (SJ-...) atau kurir...">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status Pengiriman</option>
                    <option value="dikirim" {{ request('status') === 'dikirim' ? 'selected' : '' }}>Dalam Perjalanan (Dikirim)</option>
                    <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima Pelanggan</option>
                    <option value="gagal" {{ request('status') === 'gagal' ? 'selected' : '' }}>Gagal Kirim</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$shipments->isEmpty()" emptyMessage="Belum ada data pengiriman surat jalan.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 20%;">No. Surat Jalan</th>
                    <th style="width: 16%;">Ref. Pesanan</th>
                    <th style="width: 22%;">Tujuan Pelanggan</th>
                    <th style="width: 15%;">Kurir / Ekspedisi</th>
                    <th style="width: 10%;" class="text-center">Status</th>
                    <th style="width: 12%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($shipments as $index => $s)
                    <tr>
                        <td class="tabular-nums">{{ $shipments->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark font-monospace">{{ $s->no_surat_jalan }}</strong>
                            <small class="text-muted d-block">
                                Kirim: {{ $s->tanggal_kirim ? \Carbon\Carbon::parse($s->tanggal_kirim)->translatedFormat('d M Y') : '-' }}
                            </small>
                        </td>
                        <td>
                            <a href="{{ route('orders.show', $s->order) }}" class="text-decoration-none fw-semibold font-monospace">
                                {{ $s->order->kode_order }}
                            </a>
                        </td>
                        <td>
                            <strong class="text-dark">{{ $s->order->customer->nama_pelanggan }}</strong>
                            <small class="text-muted d-block text-truncate" style="max-width: 200px;">{{ $s->order->customer->alamat ?: '-' }}</small>
                        </td>
                        <td>
                            <span class="badge text-bg-light border text-dark">{{ $s->kurir }}</span>
                            <small class="text-muted d-block mt-1">Oleh: {{ $s->user->nama }}</small>
                        </td>
                        <td class="text-center">
                            <x-badge-status :status="$s->status_pengiriman" />
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('shipments.show', $s) }}" class="btn btn-sm btn-outline-secondary">
                                    Buka
                                </a>
                                <a href="{{ route('shipments.pdf', $s) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak PDF Surat Jalan">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $shipments->links() }}
            </x-slot>
        </x-data-table>
    </div>
</x-app-layout>
