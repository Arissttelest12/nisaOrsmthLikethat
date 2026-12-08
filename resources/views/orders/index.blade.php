<x-app-layout>
    <x-slot name="title">Daftar Pesanan</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Manajemen Pesanan Pelanggan</h2>
            <p class="text-muted small mb-0">Pencatatan pesanan dengan reservasi stok tersedia dan snapshot harga jual.</p>
        </div>
        <div>
            @can('create', \App\Models\Order::class)
                <a href="{{ route('orders.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2 btn-mobile-touch">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Pesanan Baru</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode order (ORD-...) atau nama pelanggan...">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status Pesanan</option>
                    <option value="baru" {{ request('status') === 'baru' ? 'selected' : '' }}>Baru</option>
                    <option value="diverifikasi" {{ request('status') === 'diverifikasi' ? 'selected' : '' }}>Diverifikasi</option>
                    <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>Diproses Gudang</option>
                    <option value="dikirim" {{ request('status') === 'dikirim' ? 'selected' : '' }}>Dalam Pengiriman</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai / Diterima</option>
                    <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['q', 'status']))
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$orders->isEmpty()" emptyMessage="Belum ada transaksi pesanan yang sesuai kriteria.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 18%;">Kode Order</th>
                    <th style="width: 25%;">Pelanggan</th>
                    <th style="width: 13%;">Tgl Order</th>
                    <th style="width: 15%;" class="text-end">Total Nilai</th>
                    <th style="width: 14%;" class="text-center">Status</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $index => $o)
                    <tr>
                        <td class="tabular-nums">{{ $orders->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark font-monospace">{{ $o->kode_order }}</strong>
                            <small class="text-muted d-block tabular-nums">{{ $o->items->count() }} jenis produk</small>
                        </td>
                        <td>
                            <strong class="text-dark">{{ $o->customer->nama_pelanggan }}</strong>
                            <span class="badge text-bg-light border text-secondary d-inline-block mt-1" style="font-size: 0.68rem;">
                                {{ ucwords(str_replace('_', ' ', $o->customer->tipe_pelanggan)) }}
                            </span>
                        </td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($o->tanggal_order)->translatedFormat('d M Y') }}</td>
                        <td class="text-end fw-bold text-dark text-rupiah">
                            Rp {{ number_format($o->total_harga, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <x-badge-status :status="$o->status_order" />
                        </td>
                        <td class="text-center">
                            <a href="{{ route('orders.show', $o) }}" class="btn btn-sm btn-outline-secondary">
                                Rincian
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $orders->links() }}
            </x-slot>
        </x-data-table>
    </div>
</x-app-layout>
