<x-app-layout>
    <x-slot name="title">Audit Trail & Compliance</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Jejak Rekam Audit Sistem (Audit Trail)</h2>
            <p class="text-muted mb-0">Pencatatan otomatis setiap manipulasi data master dan transaksi (siapa, kapan, perubahan nilai).</p>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card card-siabon p-3 mb-4">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="model" value="{{ request('model') }}" class="form-control" placeholder="Cari model (contoh: Order, RawMaterial, Batch...)">
            </div>
            <div class="col-md-3">
                <select name="aksi" class="form-select">
                    <option value="">-- Semua Aksi --</option>
                    <option value="create" {{ request('aksi') === 'create' ? 'selected' : '' }}>Create (Penambahan)</option>
                    <option value="update" {{ request('aksi') === 'update' ? 'selected' : '' }}>Update (Perubahan)</option>
                    <option value="delete" {{ request('aksi') === 'delete' ? 'selected' : '' }}>Delete (Penghapusan)</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if(request()->hasAny(['model', 'aksi']))
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Audit Logs Table -->
    <div class="card card-siabon p-3">
        <x-data-table :empty="$logs->isEmpty()" emptyMessage="Belum ada catatan aktivitas di buku audit.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Waktu Eksekusi</th>
                    <th style="width: 15%;">Pengguna (Actor)</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                    <th style="width: 20%;">Entitas Terkait</th>
                    <th style="width: 35%;">Perubahan Nilai (JSON Diff)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $index => $log)
                    <tr>
                        <td>{{ $logs->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark d-block">{{ $log->created_at->format('d/m/Y') }}</strong>
                            <small class="text-muted">{{ $log->created_at->format('H:i:s') }} WIB</small>
                        </td>
                        <td>
                            @if($log->user)
                                <strong class="text-dark d-block">{{ $log->user->nama }}</strong>
                                <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">
                                    {{ $log->user->role }}
                                </span>
                            @else
                                <span class="badge bg-secondary text-white">SYSTEM / SEEDER</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @php
                                $badgeAksi = match($log->aksi) {
                                    'create' => 'bg-success text-white',
                                    'update' => 'bg-warning text-dark',
                                    'delete' => 'bg-danger text-white',
                                    default => 'bg-secondary text-white'
                                };
                            @endphp
                            <span class="badge {{ $badgeAksi }} text-uppercase" style="font-size: 0.72rem;">
                                {{ $log->aksi }}
                            </span>
                        </td>
                        <td>
                            <code class="fw-semibold text-primary">
                                {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                            </code>
                        </td>
                        <td>
                            <div x-data="{ open: false }">
                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" @click="open = !open">
                                    <span x-text="open ? 'Sembunyikan Rincian ▴' : 'Lihat Data Nilai (JSON) ▾'"></span>
                                </button>
                                <div x-show="open" class="mt-2 p-2 bg-light rounded border small font-monospace" style="max-height: 180px; overflow-y: auto;">
                                    @if($log->data_lama)
                                        <div class="mb-1 text-danger">
                                            <strong>Data Lama:</strong>
                                            <pre class="mb-0 text-wrap">{{ json_encode($log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </div>
                                    @endif
                                    @if($log->data_baru)
                                        <div class="text-success">
                                            <strong>Data Baru:</strong>
                                            <pre class="mb-0 text-wrap">{{ json_encode($log->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </div>
                                    @endif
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
