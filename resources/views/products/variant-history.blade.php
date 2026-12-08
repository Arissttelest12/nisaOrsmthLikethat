<x-app-layout>
    <x-slot name="title">Buku Besar Mutasi Produk: {{ $variant->sku }}</x-slot>

    <div class="mb-3">
        <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Katalog Produk</span>
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Buku Besar Mutasi: {{ $variant->sku }}</h2>
            <p class="text-muted mb-0">{{ $variant->product->nama_produk }} — Kemasan {{ $variant->ukuran_kemasan }} (Immutable Append-only Ledger).</p>
        </div>
        <div class="text-end">
            <span class="text-muted small d-block">Stok Terkini Siap Distribusi:</span>
            <span class="fs-4 fw-bold text-dark font-monospace">{{ number_format($variant->stok_saat_ini, 0) }} pcs</span>
        </div>
    </div>

    <div class="card card-siabon p-3">
        <x-data-table :empty="$movements->isEmpty()" emptyMessage="Belum ada transaksi pergerakan stok untuk produk ini.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Waktu & Tanggal</th>
                    <th style="width: 12%;">Jenis Mutasi</th>
                    <th style="width: 12%;" class="text-end">Jumlah</th>
                    <th style="width: 12%;" class="text-end">Stok Sebelum</th>
                    <th style="width: 12%;" class="text-end">Stok Sesudah</th>
                    <th style="width: 20%;">Referensi Transaksi</th>
                    <th style="width: 12%;">Petugas</th>
                </tr>
            </thead>
            <tbody>
                @foreach($movements as $idx => $m)
                    <tr>
                        <td>{{ $movements->firstItem() + $idx }}</td>
                        <td>
                            <strong class="d-block text-dark">{{ \Carbon\Carbon::parse($m->tanggal)->format('d/m/Y') }}</strong>
                            <small class="text-muted">{{ $m->created_at->format('H:i') }} WIB</small>
                        </td>
                        <td>
                            <span class="badge {{ $m->jenis_transaksi === 'masuk' ? 'bg-success-subtle text-success border border-success' : 'bg-primary-subtle text-primary border border-primary' }}">
                                {{ strtoupper($m->jenis_transaksi) }}
                            </span>
                        </td>
                        <td class="text-end fw-bold">
                            {{ $m->jenis_transaksi === 'masuk' ? '+' : '-' }}{{ number_format($m->jumlah, 0) }} pcs
                        </td>
                        <td class="text-end text-muted">{{ number_format($m->stok_sebelum, 0) }}</td>
                        <td class="text-end fw-semibold text-dark">{{ number_format($m->stok_sesudah, 0) }}</td>
                        <td>
                            @if($m->productionBatch)
                                <a href="{{ route('production.show', $m->productionBatch) }}" class="text-decoration-none fw-semibold">
                                    Batch: {{ $m->productionBatch->kode_batch }}
                                </a>
                            @elseif($m->order)
                                <a href="{{ route('orders.show', $m->order) }}" class="text-decoration-none fw-semibold">
                                    Pesanan: {{ $m->order->kode_order }}
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $m->user->nama }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $movements->links() }}
            </x-slot>
        </x-data-table>
    </div>
</x-app-layout>
