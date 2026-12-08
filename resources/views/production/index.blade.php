<x-app-layout>
    <x-slot name="title">Proses Produksi & QC</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Batch Produksi & Pengendalian Mutu (QC)</h2>
            <p class="text-muted mb-0">Pencatatan konversi bahan baku menjadi abon siap kemas, masa simpan, dan kelulusan QC BPOM/Halal.</p>
        </div>
        <div>
            @can('create', \App\Models\ProductionBatch::class)
                <a href="{{ route('production.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm">
                    <span>+ Buat Batch Produksi</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card card-siabon p-3 mb-4">
        <form method="GET" action="{{ route('production.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode batch (BTC-...)">
            </div>
            <div class="col-md-3">
                <select name="status_qc" class="form-select">
                    <option value="">-- Semua Status QC --</option>
                    <option value="menunggu" {{ request('status_qc') === 'menunggu' ? 'selected' : '' }}>Menunggu Verifikasi QC</option>
                    <option value="lolos" {{ request('status_qc') === 'lolos' ? 'selected' : '' }}>Lolos QC (Telah Masuk Stok)</option>
                    <option value="ditolak" {{ request('status_qc') === 'ditolak' ? 'selected' : '' }}>Ditolak QC</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if(request()->hasAny(['q', 'status_qc']))
                    <a href="{{ route('production.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Batches Table -->
    <div class="card card-siabon p-3">
        <x-data-table :empty="$batches->isEmpty()" emptyMessage="Belum ada riwayat batch produksi yang tercatat.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 18%;">Kode Batch</th>
                    <th style="width: 25%;">Varian Produk</th>
                    <th style="width: 12%;" class="text-end">Hasil / Sisa</th>
                    <th style="width: 12%;">Tgl Produksi</th>
                    <th style="width: 12%;">Kedaluwarsa</th>
                    <th style="width: 10%;" class="text-center">Status QC</th>
                    <th style="width: 6%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($batches as $index => $b)
                    <tr>
                        <td>{{ $batches->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark font-monospace">{{ $b->kode_batch }}</strong>
                            <small class="text-muted d-block">{{ $b->user->nama }}</small>
                        </td>
                        <td>
                            <span class="fw-semibold text-dark">{{ $b->productVariant->product->nama_produk }}</span>
                            <small class="text-muted d-block">{{ $b->productVariant->sku }} ({{ $b->productVariant->ukuran_kemasan }})</small>
                        </td>
                        <td class="text-end fw-bold fs-6 text-dark">
                            {{ number_format($b->jumlah_dihasilkan, 0, ',', '.') }} pcs
                            @if($b->status_qc === 'lolos')
                                <small class="d-block text-muted fw-normal">Sisa: {{ number_format($b->sisa_stok, 0, ',', '.') }} pcs</small>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($b->tanggal_produksi)->format('d/m/Y') }}</td>
                        <td>
                            @php
                                $expDate = \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->startOfDay();
                                $isExpired = $expDate->lt(now()->startOfDay());
                                $isNearExp = !$isExpired && $expDate->lte(now()->startOfDay()->addDays(30));
                            @endphp
                            <span class="{{ ($isExpired || $isNearExp) ? 'text-danger fw-bold' : 'text-muted' }}">
                                {{ $expDate->format('d/m/Y') }}
                            </span>
                            @if($isExpired && $b->sisa_stok > 0)
                                <small class="d-block text-danger fw-semibold">Kedaluwarsa</small>
                            @elseif($isNearExp && $b->sisa_stok > 0)
                                <small class="d-block text-warning fw-semibold">H-30 Exp</small>
                            @endif
                        </td>
                        <td class="text-center">
                            <x-badge-status :status="$b->status_qc" />
                        </td>
                        <td class="text-center">
                            <a href="{{ route('production.show', $b) }}" class="btn btn-sm btn-outline-primary" title="Lihat Rincian & Verifikasi QC">
                                Rincian
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $batches->links() }}
            </x-slot>
        </x-data-table>
    </div>
</x-app-layout>
