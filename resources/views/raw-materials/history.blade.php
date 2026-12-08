<x-app-layout>
    <x-slot name="title">Buku Besar Mutasi Bahan Baku</x-slot>

    <div class="mb-3">
        <a href="{{ route('raw-materials.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Bahan Baku</span>
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Buku Besar Audit: {{ $rawMaterial->nama_bahan }}</h2>
            <p class="text-muted mb-0">Riwayat transaksi mutasi stok yang tidak dapat diubah (immutable ledger trail).</p>
        </div>
        <div class="text-end">
            <span class="text-muted small d-block">Stok Terkini:</span>
            <span class="fs-4 fw-bold text-dark font-monospace">{{ number_format($rawMaterial->stok_saat_ini, 2) }} {{ $rawMaterial->satuan }}</span>
        </div>
    </div>

    <div class="card card-siabon p-3">
        <x-data-table :empty="$movements->isEmpty()" emptyMessage="Belum ada transaksi mutasi untuk bahan baku ini.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Waktu & Tanggal</th>
                    <th style="width: 12%;">Jenis Transaksi</th>
                    <th style="width: 12%;" class="text-end">Jumlah</th>
                    <th style="width: 12%;" class="text-end">Stok Sebelum</th>
                    <th style="width: 12%;" class="text-end">Stok Sesudah</th>
                    <th style="width: 18%;">Pemasok / Referensi</th>
                    <th style="width: 14%;">Petugas Input</th>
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
                            <span class="badge {{ $m->jenis_transaksi === 'masuk' ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger' }}">
                                {{ strtoupper($m->jenis_transaksi) }}
                            </span>
                        </td>
                        <td class="text-end fw-bold">
                            {{ $m->jenis_transaksi === 'masuk' ? '+' : '-' }}{{ number_format($m->jumlah, 2) }}
                        </td>
                        <td class="text-end text-muted">{{ number_format($m->stok_sebelum, 2) }}</td>
                        <td class="text-end fw-semibold text-dark">{{ number_format($m->stok_sesudah, 2) }}</td>
                        <td>
                            @if($m->supplier)
                                <span class="d-block fw-semibold text-dark">{{ $m->supplier->nama_pemasok }}</span>
                            @endif
                            <small class="text-muted">{{ $m->catatan_qc ?: '-' }}</small>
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
