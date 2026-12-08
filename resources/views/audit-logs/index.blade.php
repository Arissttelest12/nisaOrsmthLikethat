<x-app-layout>
    <x-slot name="title">Audit Trail Log</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Jejak Rekam Audit Sistem (Audit Trail)</h2>
            <p class="text-muted small mb-0">Pencatatan otomatis penambahan, perubahan, dan penghapusan data master serta transaksi.</p>
        </div>
    </div>

    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="model" value="{{ request('model') }}" class="form-control" placeholder="Cari model (Order, RawMaterial, ProductionBatch...)">
            </div>
            <div class="col-md-3">
                <select name="aksi" class="form-select">
                    <option value="">Semua Aksi</option>
                    <option value="create" {{ request('aksi') === 'create' ? 'selected' : '' }}>Create (Penambahan)</option>
                    <option value="update" {{ request('aksi') === 'update' ? 'selected' : '' }}>Update (Perubahan)</option>
                    <option value="delete" {{ request('aksi') === 'delete' ? 'selected' : '' }}>Delete (Penghapusan)</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['model', 'aksi']))
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$logs->isEmpty()" emptyMessage="Belum ada catatan aktivitas di buku audit.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Waktu Eksekusi</th>
                    <th style="width: 17%;">Pengguna</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                    <th style="width: 17%;">Entitas Terkait</th>
                    <th style="width: 36%;">Perbedaan Data (Lama vs Baru)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $index => $log)
                    @php
                        $oldData = is_array($log->data_lama) ? $log->data_lama : [];
                        $newData = is_array($log->data_baru) ? $log->data_baru : [];
                        $diffKeys = array_unique(array_merge(array_keys($oldData), array_keys($newData)));
                        $badgeAksi = match($log->aksi) {
                            'create' => 'text-bg-success',
                            'update' => 'text-bg-warning',
                            'delete' => 'text-bg-danger',
                            default => 'text-bg-secondary'
                        };
                    @endphp
                    <tr>
                        <td class="tabular-nums">{{ $logs->firstItem() + $index }}</td>
                        <td>
                            <strong class="d-block text-dark text-nowrap">{{ $log->created_at->translatedFormat('d M Y') }}</strong>
                            <small class="text-muted tabular-nums">{{ $log->created_at->format('H:i:s') }} WIB</small>
                        </td>
                        <td>
                            @if($log->user)
                                <strong class="text-dark d-block">{{ $log->user->nama }}</strong>
                                <span class="badge text-bg-light border text-secondary" style="font-size: 0.68rem;">
                                    {{ $log->user->roleLabel() }}
                                </span>
                            @else
                                <span class="badge text-bg-secondary">SISTEM / SEEDER</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $badgeAksi }} text-uppercase" style="font-size: 0.72rem;">
                                {{ $log->aksi }}
                            </span>
                        </td>
                        <td>
                            <code class="fw-semibold text-dark">
                                {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                            </code>
                        </td>
                        <td>
                            <div x-data="{ open: false }">
                                <button type="button" class="btn btn-sm btn-outline-secondary" @click="open = !open">
                                    <i class="bi" :class="open ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                                    <span x-text="open ? 'Tutup Perbandingan' : 'Lihat Beda Data ({{ count($diffKeys) }} field)'"></span>
                                </button>
                                <div x-show="open" class="mt-2 border rounded overflow-hidden">
                                    <table class="table table-sm table-bordered mb-0 small">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Field</th>
                                                <th class="text-danger">Data Lama</th>
                                                <th class="text-success">Data Baru</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($diffKeys as $key)
                                                @php
                                                    $oldVal = $oldData[$key] ?? null;
                                                    $newVal = $newData[$key] ?? null;
                                                    $oldStr = is_array($oldVal) ? json_encode($oldVal) : (is_bool($oldVal) ? ($oldVal ? 'true' : 'false') : ($oldVal ?? '-'));
                                                    $newStr = is_array($newVal) ? json_encode($newVal) : (is_bool($newVal) ? ($newVal ? 'true' : 'false') : ($newVal ?? '-'));
                                                @endphp
                                                <tr>
                                                    <td class="font-monospace fw-semibold">{{ $key }}</td>
                                                    <td class="text-danger font-monospace text-break">{{ $oldStr }}</td>
                                                    <td class="text-success font-monospace text-break">{{ $newStr }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">Tidak ada rincian perubahan.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $logs->links() }}
            </x-slot>
        </x-data-table>
    </div>
</x-app-layout>
