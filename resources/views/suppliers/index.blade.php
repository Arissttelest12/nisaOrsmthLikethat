<x-app-layout>
    <x-slot name="title">Daftar Pemasok (Suppliers)</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Mitra Pemasok Bahan Baku</h2>
            <p class="text-muted mb-0">Kelola informasi kontak dan status kemitraan penyuplai daging ayam dan bumbu.</p>
        </div>
        <div>
            @can('create', \App\Models\Supplier::class)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddSupplier">
                    <span>+ Tambah Pemasok</span>
                </button>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <div class="row g-3 align-items-center mb-3">
            <div class="col-md-6">
                <form method="GET" action="{{ route('suppliers.index') }}" class="d-flex gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama pemasok atau kontak...">
                    <button type="submit" class="btn btn-secondary">Cari</button>
                    @if(request('q'))
                        <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Reset</a>
                    @endif
                </form>
            </div>
        </div>

        <x-data-table :empty="$suppliers->isEmpty()" emptyMessage="Belum ada data pemasok yang terdaftar.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 25%;">Nama Pemasok</th>
                    <th style="width: 15%;">Kontak / Telepon</th>
                    <th style="width: 35%;">Alamat</th>
                    <th style="width: 10%;" class="text-center">Status</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($suppliers as $index => $sup)
                    <tr>
                        <td>{{ $suppliers->firstItem() + $index }}</td>
                        <td><strong class="text-dark">{{ $sup->nama_pemasok }}</strong></td>
                        <td>{{ $sup->kontak ?: '-' }}</td>
                        <td class="text-muted small">{{ $sup->alamat ?: '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $sup->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">
                                {{ ucfirst($sup->status) }}
                            </span>
                        </td>
                        <td class="text-center">
                            @can('update', $sup)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditSup{{ $sup->id }}">
                                    Edit
                                </button>
                            @endcan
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
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Pemasok</label>
                                        <input type="text" name="nama_pemasok" value="{{ old('nama_pemasok', $sup->nama_pemasok) }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Kontak</label>
                                        <input type="text" name="kontak" value="{{ old('kontak', $sup->kontak) }}" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2">{{ old('alamat', $sup->alamat) }}</textarea>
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
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>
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
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Pemasok Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pemasok <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pemasok" class="form-control" placeholder="Contoh: Peternakan Barokah Jaya" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kontak / No. WhatsApp</label>
                        <input type="text" name="kontak" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat gudang / kantor pemasok"></textarea>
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pemasok</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
