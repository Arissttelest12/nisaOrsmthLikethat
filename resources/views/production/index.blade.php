<x-app-layout>
    <x-slot name="title">Proses Produksi &amp; QC</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Batch Produksi &amp; Pengendalian Mutu (QC)</h2>
            <p class="text-muted small mb-0">Pencatatan konversi bahan baku menjadi produk siap kemas, masa simpan, dan kelulusan QC.</p>
        </div>
        <div>
            @can('create', \App\Models\ProductionBatch::class)
                <a href="{{ route('production.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Batch Produksi</span>
                </a>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('production.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-4">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari kode batch (BTC-...)...">
            </div>
            <div class="col-md-3">
                <select name="status_qc" class="form-select">
                    <option value="">Semua Status QC</option>
                    <option value="menunggu" {{ request('status_qc') === 'menunggu' ? 'selected' : '' }}>Menunggu Verifikasi QC</option>
                    <option value="lolos" {{ request('status_qc') === 'lolos' ? 'selected' : '' }}>Lolos QC</option>
                    <option value="ditolak" {{ request('status_qc') === 'ditolak' ? 'selected' : '' }}>Ditolak QC</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['q', 'status_qc']))
                    <a href="{{ route('production.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$batches->isEmpty()" emptyMessage="Belum ada riwayat batch produksi yang tercatat.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 18%;">Kode Batch</th>
                    <th style="width: 24%;">Varian Produk</th>
                    <th style="width: 14%;" class="text-end">Hasil / Sisa</th>
                    <th style="width: 12%;">Tgl Produksi</th>
                    <th style="width: 13%;">Kedaluwarsa</th>
                    <th style="width: 10%;" class="text-center">Status QC</th>
                    <th style="width: 8%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($batches as $index => $b)
                    <tr>
                        <td class="tabular-nums">{{ $batches->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark font-monospace">{{ $b->kode_batch }}</strong>
                            <small class="text-muted d-block">{{ $b->user->nama }}</small>
                        </td>
                        <td>
                            <span class="fw-semibold text-dark">{{ $b->productVariant->product->nama_produk }}</span>
                            <small class="text-muted d-block">{{ $b->productVariant->sku }} ({{ $b->productVariant->ukuran_kemasan }})</small>
                        </td>
                        <td class="text-end tabular-nums">
                            <strong class="text-dark">{{ number_format($b->jumlah_dihasilkan, 0, ',', '.') }} pcs</strong>
                            @if($b->status_qc === 'lolos')
                                <small class="d-block text-muted">Sisa: {{ number_format($b->sisa_stok, 0, ',', '.') }} pcs</small>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($b->tanggal_produksi)->translatedFormat('d M Y') }}</td>
                        <td class="text-nowrap">
                            @php
                                $expDate = \Carbon\Carbon::parse($b->tanggal_kedaluwarsa)->startOfDay();
                                $isExpired = $expDate->lt(now()->startOfDay());
                                $isNearExp = !$isExpired && $expDate->lte(now()->startOfDay()->addDays(30));
                            @endphp
                            <span class="{{ ($isExpired || $isNearExp) ? 'text-danger fw-bold' : 'text-muted' }}">
                                {{ $expDate->translatedFormat('d M Y') }}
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
                            <a href="{{ route('production.show', $b) }}" class="btn btn-sm btn-outline-secondary">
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
