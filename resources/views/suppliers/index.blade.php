<x-app-layout>
    <x-slot name="title">Daftar Pemasok</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Mitra Pemasok Bahan Baku</h2>
            <p class="text-muted small mb-0">Kelola informasi kontak dan status kemitraan penyuplai daging dan bumbu.</p>
        </div>
        <div>
            @can('create', \App\Models\Supplier::class)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddSupplier">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Pemasok</span>
                </button>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('suppliers.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama pemasok atau kontak...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                @if(request('q'))
                    <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$suppliers->isEmpty()" emptyMessage="Belum ada data pemasok yang terdaftar.">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 24%;">Nama Pemasok</th>
                    <th style="width: 15%;">Kontak / Telepon</th>
                    <th style="width: 31%;">Alamat</th>
                    <th style="width: 10%;" class="text-center">Status</th>
                    <th style="width: 14%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suppliers as $index => $sup)
                    <tr>
                        <td class="tabular-nums">{{ $suppliers->firstItem() + $index }}</td>
                        <td><strong class="text-dark">{{ $sup->nama_pemasok }}</strong></td>
                        <td class="tabular-nums">{{ $sup->kontak ?: '-' }}</td>
                        <td class="text-muted small">{{ $sup->alamat ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $sup->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ ucfirst($sup->status) }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1">
                                @can('update', $sup)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditSup{{ $sup->id }}">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                @endcan
                                @can('delete', $sup)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteSup{{ $sup->id }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Edit Supplier -->
                    <div class="modal fade" id="modalEditSup{{ $sup->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('suppliers.update', $sup) }}" class="modal-content">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Pemasok</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Pemasok <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_pemasok" value="{{ $sup->nama_pemasok }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Kontak</label>
                                        <input type="text" name="kontak" value="{{ $sup->kontak }}" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2">{{ $sup->alamat }}</textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Status Kemitraan</label>
                                        <select name="status" class="form-select">
                                            <option value="aktif" {{ $sup->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                            <option value="nonaktif" {{ $sup->status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Modal Delete Supplier -->
                    @can('delete', $sup)
                    <div class="modal fade" id="modalDeleteSup{{ $sup->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('suppliers.destroy', $sup) }}" class="modal-content">
                                @csrf
                                @method('DELETE')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold text-danger">Hapus Pemasok</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="mb-0">Apakah Anda yakin ingin menghapus pemasok <strong>{{ $sup->nama_pemasok }}</strong>? Pemasok yang sudah tercatat pada transaksi mutasi bahan baku tidak dapat dihapus.</p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-danger">Hapus Pemasok</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endcan
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $suppliers->links() }}
            </x-slot>
        </x-data-table>
    </div>

    <!-- Modal Add Supplier -->
    <div class="modal fade" id="modalAddSupplier" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('suppliers.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Pemasok Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pemasok <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pemasok" value="{{ old('nama_pemasok') }}" class="form-control @error('nama_pemasok') is-invalid @enderror" placeholder="Contoh: Peternakan Barokah Jaya" required>
                        @error('nama_pemasok')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kontak / No. WhatsApp</label>
                        <input type="text" name="kontak" value="{{ old('kontak') }}" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat gudang / kantor pemasok">{{ old('alamat') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="aktif" selected>Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pemasok</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
