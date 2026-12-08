<x-app-layout>
    <x-slot name="title">Inventaris Bahan Baku</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Manajemen Bahan Baku & Stok</h2>
            <p class="text-muted mb-0">Pengawasan kuantitas, ambang batas minimum/maksimum, dan mutasi penerimaan logistik.</p>
        </div>
        <div class="d-flex gap-2">
            @can('create', \App\Models\RawMaterial::class)
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalMovement">
                    <span>↕ Catat Mutasi Masuk/Keluar</span>
                </button>
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddMaterial">
                    <span>+ Tambah Bahan Baku</span>
                </button>
            @endcan
        </div>
    </div>

    <!-- Stock Cards Grid -->
    <div class="row g-3 mb-4">
        @foreach($rawMaterials->take(3) as $bahan)
            <div class="col-md-4">
                <x-card-stok :item="$bahan" :unit="$bahan->satuan" />
            </div>
        @endforeach
    </div>

    <!-- Filter & Table Card -->
    <div class="card card-siabon p-3 mb-4">
        <div class="row g-3 align-items-center mb-3">
            <div class="col-md-6">
                <form method="GET" action="{{ route('raw-materials.index') }}" class="d-flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama bahan baku...">
                    <button type="submit" class="btn btn-secondary">Cari</button>
                    @if(request('q'))
                        <a href="{{ route('raw-materials.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <x-data-table :empty="$rawMaterials->isEmpty()" emptyMessage="Tidak ada data bahan baku yang ditemukan.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 30%;">Nama Bahan Baku</th>
                    <th style="width: 10%;" class="text-center">Satuan</th>
                    <th style="width: 15%;" class="text-end">Stok Terkini</th>
                    <th style="width: 15%;" class="text-end">Ambang (Min - Max)</th>
                    <th style="width: 10%;" class="text-center">Status</th>
                    <th style="width: 15%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rawMaterials as $index => $item)
                    <tr>
                        <td>{{ $rawMaterials->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark">{{ $item->nama_bahan }}</strong>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $item->satuan }}</span></td>
                        <td class="text-end">
                            <span class="fs-6 fw-bold {{ $item->status_stok === 'kritis' ? 'text-danger' : 'text-dark' }}">
                                {{ number_format($item->stok_saat_ini, 2, ',', '.') }}
                            </span>
                        </td>
                        <td class="text-end text-muted small">
                            {{ number_format($item->stok_minimum, 0) }} — {{ number_format($item->stok_maksimum, 0) }}
                        </td>
                        <td class="text-center">
                            <x-badge-status :status="$item->status_stok" />
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('raw-materials.history', $item) }}" class="btn btn-outline-secondary" title="Riwayat Buku Besar Mutasi">
                                    Buku Besar
                                </a>
                                @can('update', $item)
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditMaterial{{ $item->id }}">
                                        Edit
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Edit Material -->
                    <div class="modal fade" id="modalEditMaterial{{ $item->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('raw-materials.update', $item) }}" class="modal-content">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Bahan Baku: {{ $item->nama_bahan }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Bahan</label>
                                        <input type="text" name="nama_bahan" value="{{ old('nama_bahan', $item->nama_bahan) }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Satuan (kg/liter/pack/dsb)</label>
                                        <input type="text" name="satuan" value="{{ old('satuan', $item->satuan) }}" class="form-control" required>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Stok Minimum</label>
                                            <input type="number" step="0.01" name="stok_minimum" value="{{ old('stok_minimum', $item->stok_minimum) }}" class="form-control" required>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label class="form-label fw-semibold">Stok Maksimum</label>
                                            <input type="number" step="0.01" name="stok_maksimum" value="{{ old('stok_maksimum', $item->stok_maksimum) }}" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $rawMaterials->links() }}
            </x-slot>
        </x-data-table>
    </div>

    <!-- Modal Record Movement (Masuk/Keluar) -->
    <div class="modal fade" id="modalMovement" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('raw-materials.movement') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Pencatatan Mutasi Bahan Baku</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Bahan Baku <span class="text-danger">*</span></label>
                        <select name="raw_material_id" class="form-select" required>
                            <option value="">-- Pilih Bahan Baku --</option>
                            @foreach($rawMaterials as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->nama_bahan }} (Stok saat ini: {{ number_format($rm->stok_saat_ini, 2) }} {{ $rm->satuan }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Transaksi <span class="text-danger">*</span></label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_transaksi" id="transMasuk" value="masuk" checked>
                                <label class="form-check-label fw-bold text-success" for="transMasuk">
                                    Masuk (Penerimaan dari Supplier)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="jenis_transaksi" id="transKeluar" value="keluar">
                                <label class="form-check-label fw-bold text-danger" for="transKeluar">
                                    Keluar (Penyesuaian / Afkir)
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Jumlah Mutasi <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="jumlah" class="form-control" placeholder="0.00" required min="0.01">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pemasok (Khusus Penerimaan Masuk)</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">-- Tanpa Pemasok / Pengadaan Mandiri --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->nama_pemasok }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan / Keterangan QC</label>
                        <input type="text" name="catatan_qc" class="form-control" placeholder="Contoh: Daging segar bersertifikat halal, suhu cold-box 2°C">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan ke Buku Besar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Add Raw Material -->
    <div class="modal fade" id="modalAddMaterial" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('raw-materials.store') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Bahan Baku Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Bahan Baku <span class="text-danger">*</span></label>
                        <input type="text" name="nama_bahan" class="form-control" placeholder="Contoh: Bawang Merah Goreng" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Satuan Ukuran <span class="text-danger">*</span></label>
                        <input type="text" name="satuan" class="form-control" placeholder="Contoh: kg, liter, bungkus" value="kg" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Stok Awal</label>
                        <input type="number" step="0.01" name="stok_saat_ini" class="form-control" value="0">
                    </div>
                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Ambang Minimum <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="stok_minimum" class="form-control" value="10" required>
                            <small class="text-muted">Pemicu alert stok kritis</small>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Ambang Maksimum <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="stok_maksimum" class="form-control" value="100" required>
                            <small class="text-muted">Pemicu alert overstock</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Bahan Baku</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
