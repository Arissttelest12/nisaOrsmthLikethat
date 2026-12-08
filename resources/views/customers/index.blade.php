<x-app-layout>
    <x-slot name="title">Data Pelanggan</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Jaringan Pelanggan & Mitra Distribusi</h2>
            <p class="text-muted mb-0">Database toko oleh-oleh, minimarket mitra, distributor regional, dan pembeli langsung.</p>
        </div>
        <div>
            @can('create', \App\Models\Customer::class)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddCustomer">
                    <span>+ Tambah Pelanggan</span>
                </button>
            @endcan
        </div>
    </div>

    <!-- Filters & Table -->
    <div class="card card-siabon p-3">
        <form method="GET" action="{{ route('customers.index') }}" class="row g-2 align-items-center mb-3">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama pelanggan atau kontak...">
            </div>
            <div class="col-md-3">
                <select name="tipe" class="form-select">
                    <option value="">-- Semua Kategori --</option>
                    <option value="retail_langsung" {{ request('tipe') === 'retail_langsung' ? 'selected' : '' }}>Retail Langsung</option>
                    <option value="minimarket" {{ request('tipe') === 'minimarket' ? 'selected' : '' }}>Minimarket</option>
                    <option value="toko_oleh_oleh" {{ request('tipe') === 'toko_oleh_oleh' ? 'selected' : '' }}>Toko Oleh-Oleh</option>
                    <option value="distributor" {{ request('tipe') === 'distributor' ? 'selected' : '' }}>Distributor Regional</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">Filter</button>
                @if(request()->hasAny(['q', 'tipe']))
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>

        <x-data-table :empty="$customers->isEmpty()" emptyMessage="Belum ada data pelanggan yang terdaftar.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 25%;">Nama Pelanggan</th>
                    <th style="width: 15%;">Kategori</th>
                    <th style="width: 15%;">Kontak</th>
                    <th style="width: 30%;">Alamat</th>
                    <th style="width: 10%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($customers as $index => $c)
                    <tr>
                        <td>{{ $customers->firstItem() + $index }}</td>
                        <td><strong class="text-dark">{{ $c->nama_pelanggan }}</strong></td>
                        <td>
                            @php
                                $badgeClass = match($c->tipe_pelanggan) {
                                    'distributor' => 'bg-primary-subtle text-primary border border-primary',
                                    'toko_oleh_oleh' => 'bg-warning-subtle text-warning border border-warning',
                                    'minimarket' => 'bg-info-subtle text-info border border-info',
                                    default => 'bg-light text-dark border'
                                };
                            @endphp
                            <span class="badge {{ $badgeClass }}">
                                {{ ucwords(str_replace('_', ' ', $c->tipe_pelanggan)) }}
                            </span>
                        </td>
                        <td>{{ $c->kontak ?: '-' }}</td>
                        <td class="text-muted small">{{ $c->alamat ?: '-' }}</td>
                        <td class="text-center">
                            @can('update', $c)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditCustomer{{ $c->id }}">
                                    Edit
                                </button>
                            @endcan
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
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Pelanggan / Toko</label>
                                        <input type="text" name="nama_pelanggan" value="{{ old('nama_pelanggan', $c->nama_pelanggan) }}" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Tipe Pelanggan</label>
                                        <select name="tipe_pelanggan" class="form-select" required>
                                            <option value="retail_langsung" {{ $c->tipe_pelanggan === 'retail_langsung' ? 'selected' : '' }}>Retail Langsung</option>
                                            <option value="minimarket" {{ $c->tipe_pelanggan === 'minimarket' ? 'selected' : '' }}>Minimarket</option>
                                            <option value="toko_oleh_oleh" {{ $c->tipe_pelanggan === 'toko_oleh_oleh' ? 'selected' : '' }}>Toko Oleh-Oleh</option>
                                            <option value="distributor" {{ $c->tipe_pelanggan === 'distributor' ? 'selected' : '' }}>Distributor</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Kontak / No. Telepon</label>
                                        <input type="text" name="kontak" value="{{ old('kontak', $c->kontak) }}" class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="2">{{ old('alamat', $c->alamat) }}</textarea>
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
                {{ $customers->links() }}
            </x-slot>
        </x-data-table>
    </div>

    <!-- Modal Add Customer -->
    <div class="modal fade" id="modalAddCustomer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('customers.store') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Pelanggan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Pelanggan / Toko <span class="text-danger">*</span></label>
                        <input type="text" name="nama_pelanggan" class="form-control" placeholder="Contoh: Toko Manisan & Abon Berkah" required>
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
                        <input type="text" name="kontak" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Pengiriman</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap tujuan pengiriman"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pelanggan</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
