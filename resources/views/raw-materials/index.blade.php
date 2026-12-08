<x-app-layout>
    <x-slot name="title">Inventaris Bahan Baku</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Manajemen Bahan Baku &amp; Stok</h2>
            <p class="text-muted small mb-0">Pengawasan kuantitas, ambang batas minimum/maksimum, dan mutasi penerimaan logistik.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('create', \App\Models\RawMaterial::class)
                <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalMovement">
                    <i class="bi bi-arrow-left-right"></i>
                    <span>Catat Mutasi</span>
                </button>
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddMaterial">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Bahan Baku</span>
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
        <form method="GET" action="{{ route('raw-materials.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama bahan baku...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                @if(request('q'))
                    <a href="{{ route('raw-materials.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$rawMaterials->isEmpty()" emptyMessage="Tidak ada data bahan baku yang ditemukan.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 28%;">Nama Bahan Baku</th>
                    <th style="width: 10%;" class="text-center">Satuan</th>
                    <th style="width: 14%;" class="text-end">Stok Terkini</th>
                    <th style="width: 14%;" class="text-end">Ambang (Min - Max)</th>
                    <th style="width: 11%;" class="text-center">Status</th>
                    <th style="width: 18%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rawMaterials as $index => $item)
                    <tr>
                        <td class="tabular-nums">{{ $rawMaterials->firstItem() + $index }}</td>
                        <td><strong class="text-dark">{{ $item->nama_bahan }}</strong></td>
                        <td class="text-center"><span class="badge text-bg-light border text-dark">{{ $item->satuan }}</span></td>
                        <td class="text-end tabular-nums">
                            <span class="fw-bold {{ $item->status_stok === 'kritis' ? 'text-danger' : 'text-dark' }}">
                                {{ number_format($item->stok_saat_ini, 2, ',', '.') }}
                            </span>
                        </td>
                        <td class="text-end text-muted small tabular-nums">
                            {{ number_format($item->stok_minimum, 0, ',', '.') }} — {{ number_format($item->stok_maksimum, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <x-badge-status :status="$item->status_stok" />
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('raw-materials.history', $item) }}" class="btn btn-sm btn-outline-secondary" title="Riwayat Buku Besar Mutasi">
                                    <i class="bi bi-journal-text me-1"></i>Buku Besar
                                </a>
                                @can('update', $item)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditMaterial{{ $item->id }}" title="Edit Bahan Baku">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                @endcan
                                @can('delete', $item)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteMaterial{{ $item->id }}" title="Hapus Bahan Baku">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $rawMaterials->links() }}
            </x-slot>
        </x-data-table>
    </div>

    {{-- Modals rendered outside table/card --}}
    @foreach($rawMaterials as $item)
        @can('update', $item)
        <div class="modal fade" id="modalEditMaterial{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('raw-materials.update', $item) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Edit Bahan Baku: {{ $item->nama_bahan }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Bahan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_bahan" value="{{ $item->nama_bahan }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
                                <input type="text" name="satuan" value="{{ $item->satuan }}" class="form-control" required>
                            </div>
                            <div class="row g-2">
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-semibold">Stok Minimum <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="stok_minimum" value="{{ $item->stok_minimum }}" class="form-control" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label fw-semibold">Stok Maksimum <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="stok_maksimum" value="{{ $item->stok_maksimum }}" class="form-control" required>
                                </div>
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-info-circle me-1"></i>Perubahan stok hanya dapat dilakukan melalui form Mutasi Masuk/Keluar.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan

        @can('delete', $item)
        <div class="modal fade" id="modalDeleteMaterial{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('raw-materials.destroy', $item) }}">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold text-danger">Hapus Bahan Baku</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">Apakah Anda yakin ingin menghapus bahan baku <strong>{{ $item->nama_bahan }}</strong>? Bahan baku yang sudah dipakai pada mutasi atau batch produksi tidak dapat dihapus.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus Bahan Baku</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan
    @endforeach

    <!-- Modal Record Movement (Masuk/Keluar) -->
    @can('create', \App\Models\RawMaterial::class)
    <div class="modal fade" id="modalMovement" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('raw-materials.movement') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Pencatatan Mutasi Bahan Baku</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Pilih Bahan Baku <span class="text-danger">*</span></label>
                            <select name="raw_material_id" class="form-select @error('raw_material_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Bahan Baku --</option>
                                @foreach($rawMaterials as $rm)
                                    <option value="{{ $rm->id }}">{{ $rm->nama_bahan }} (Stok: {{ number_format($rm->stok_saat_ini, 2, ',', '.') }} {{ $rm->satuan }})</option>
                                @endforeach
                            </select>
                            @error('raw_material_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jenis Transaksi <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_transaksi" id="transMasuk" value="masuk" checked>
                                    <label class="form-check-label fw-semibold text-success" for="transMasuk">
                                        Masuk (Penerimaan)
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_transaksi" id="transKeluar" value="keluar">
                                    <label class="form-check-label fw-semibold text-danger" for="transKeluar">
                                        Keluar (Penyesuaian / Afkir)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Jumlah Mutasi <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="jumlah" value="{{ old('jumlah') }}" class="form-control @error('jumlah') is-invalid @enderror" placeholder="0.00" required min="0.01">
                                @error('jumlah')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" class="form-control" required>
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

                        <div class="mb-0">
                            <label class="form-label fw-semibold">Catatan / Keterangan QC</label>
                            <input type="text" name="catatan_qc" value="{{ old('catatan_qc') }}" class="form-control" placeholder="Contoh: Daging segar bersertifikat halal">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan ke Buku Besar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Raw Material -->
    <div class="modal fade" id="modalAddMaterial" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('raw-materials.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tambah Bahan Baku Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Bahan Baku <span class="text-danger">*</span></label>
                            <input type="text" name="nama_bahan" value="{{ old('nama_bahan') }}" class="form-control @error('nama_bahan') is-invalid @enderror" placeholder="Contoh: Bawang Merah Goreng" required>
                            @error('nama_bahan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Satuan Ukuran <span class="text-danger">*</span></label>
                            <input type="text" name="satuan" value="{{ old('satuan', 'kg') }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Stok Awal</label>
                            <input type="number" step="0.01" name="stok_saat_ini" value="{{ old('stok_saat_ini', 0) }}" class="form-control" min="0">
                            <small class="text-muted">Jika &gt; 0, otomatis tercatat sebagai mutasi masuk awal.</small>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 mb-0">
                                <label class="form-label fw-semibold">Ambang Minimum <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="stok_minimum" value="{{ old('stok_minimum', 10) }}" class="form-control" required>
                            </div>
                            <div class="col-6 mb-0">
                                <label class="form-label fw-semibold">Ambang Maksimum <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="stok_maksimum" value="{{ old('stok_maksimum', 100) }}" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Tambah Bahan Baku</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</x-app-layout>
