<x-app-layout>
    <x-slot name="title">Data Pelanggan</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Jaringan Pelanggan &amp; Mitra Distribusi</h2>
            <p class="text-muted small mb-0">Database toko oleh-oleh, minimarket mitra, distributor regional, dan pembeli langsung.</p>
        </div>
        <div>
            @can('create', \App\Models\Customer::class)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddCustomer">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Pelanggan</span>
                </button>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('customers.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama pelanggan atau kontak...">
            </div>
            <div class="col-md-3">
                <select name="tipe" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="retail_langsung" {{ request('tipe') === 'retail_langsung' ? 'selected' : '' }}>Retail Langsung</option>
                    <option value="minimarket" {{ request('tipe') === 'minimarket' ? 'selected' : '' }}>Minimarket</option>
                    <option value="toko_oleh_oleh" {{ request('tipe') === 'toko_oleh_oleh' ? 'selected' : '' }}>Toko Oleh-Oleh</option>
                    <option value="distributor" {{ request('tipe') === 'distributor' ? 'selected' : '' }}>Distributor Regional</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                @if(request()->hasAny(['q', 'tipe']))
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$customers->isEmpty()" emptyMessage="Belum ada data pelanggan yang terdaftar.">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 24%;">Nama Pelanggan</th>
                    <th style="width: 16%;">Kategori</th>
                    <th style="width: 14%;">Kontak</th>
                    <th style="width: 26%;">Alamat</th>
                    <th style="width: 14%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($customers as $index => $c)
                    <tr>
                        <td class="tabular-nums">{{ $customers->firstItem() + $index }}</td>
                        <td><strong class="text-dark">{{ $c->nama_pelanggan }}</strong></td>
                        <td>
                            <span class="badge text-bg-light border text-dark">
                                {{ ucwords(str_replace('_', ' ', $c->tipe_pelanggan)) }}
                            </span>
                        </td>
                        <td class="tabular-nums">{{ $c->kontak ?: '-' }}</td>
                        <td class="text-muted small">{{ $c->alamat ?: '-' }}</td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1">
                                @can('update', $c)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditCustomer{{ $c->id }}">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                @endcan
                                @can('delete', $c)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteCustomer{{ $c->id }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Edit Customer -->
                    <div class="modal fade" id="modalEditCustomer{{ $c->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('customers.update', $c) }}" class="modal-content">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Edit Data Pelanggan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Pelanggan / Toko <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_pelanggan" value="{{ $c->nama_pelanggan }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Tipe Pelanggan <span class="text-danger">*</span></label>
                                        <select name="tipe_pelanggan" class="form-select" required>
                                            <option value="retail_langsung" {{ $c->tipe_pelanggan === 'retail_langsung' ? 'selected' : '' }}>Retail Langsung</option>
                                            <option value="minimarket" {{ $c->tipe_pelanggan === 'minimarket' ? 'selected' : '' }}>Minimarket</option>
                                            <option value="toko_oleh_oleh" {{ $c->tipe_pelanggan === 'toko_oleh_oleh' ? 'selected' : '' }}>Toko Oleh-Oleh</option>
                                            <option value="distributor" {{ $c->tipe_pelanggan === 'distributor' ? 'selected' : '' }}>Distributor</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Kontak / No. Telepon</label>
                                        <input type="text" name="kontak" value="{{ $c->kontak }}" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2">{{ $c->alamat }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Modal Delete Customer -->
                    @can('delete', $c)
                    <div class="modal fade" id="modalDeleteCustomer{{ $c->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('customers.destroy', $c) }}" class="modal-content">
                                @csrf
                                @method('DELETE')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold text-danger">Hapus Pelanggan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="mb-0">Apakah Anda yakin ingin menghapus pelanggan <strong>{{ $c->nama_pelanggan }}</strong>? Pelanggan yang sudah memiliki riwayat pesanan tidak dapat dihapus.</p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-danger">Hapus Pelanggan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endcan
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $customers->links() }}
            </x-slot>
        </x-data-table>
    </div>

    <!-- Modal Add Customer -->
    <div class="modal fade" id="modalAddCustomer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('customers.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tambah Pelanggan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pelanggan / Toko <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" class="form-control @error('nama_pelanggan') is-invalid @enderror" placeholder="Contoh: Toko Manisan & Abon Berkah" required>
                        @error('nama_pelanggan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tipe Pelanggan <span class="text-danger">*</span></label>
                        <select name="tipe_pelanggan" class="form-select" required>
                            <option value="retail_langsung">Retail Langsung (Konsumen Perorangan)</option>
                            <option value="toko_oleh_oleh" selected>Toko Oleh-Oleh</option>
                            <option value="minimarket">Minimarket</option>
                            <option value="distributor">Distributor Regional</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kontak / No. WhatsApp</label>
                        <input type="text" name="kontak" value="{{ old('kontak') }}" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Pengiriman</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap tujuan pengiriman">{{ old('alamat') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pelanggan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
