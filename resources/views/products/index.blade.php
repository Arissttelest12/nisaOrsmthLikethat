<x-app-layout>
    <x-slot name="title">Katalog Produk & Varian</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Katalog Produk Abon & Varian</h2>
            <p class="text-muted mb-0">Manajemen varian kemasan, harga jual satuan, dan status ketersediaan stok siap kirim.</p>
        </div>
        <div class="d-flex gap-2">
            @can('create', \App\Models\Product::class)
                <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddVariant">
                    <span>+ Tambah Varian Kemasan</span>
                </button>
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddProduct">
                    <span>+ Tambah Produk Utama</span>
                </button>
            @endcan
        </div>
    </div>

    <!-- Products & Variants Listing -->
    @foreach($products as $prod)
        <div class="card card-siabon p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                <div>
                    <span class="badge bg-primary-subtle text-primary border border-primary text-uppercase mb-1" style="font-size: 0.72rem;">
                        {{ $prod->kategori }}
                    </span>
                    <h4 class="fw-bold mb-1 text-dark brand-font">{{ $prod->nama_produk }}</h4>
                    <p class="text-muted small mb-0">{{ $prod->deskripsi ?: 'Tidak ada deskripsi produk.' }}</p>
                </div>
                @can('update', $prod)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditProd{{ $prod->id }}">
                        Edit Info Produk
                    </button>
                @endcan
            </div>

            <!-- Table of Variants for this Product -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 15%;">SKU</th>
                            <th style="width: 15%;">Kemasan</th>
                            <th style="width: 20%;" class="text-end">Harga Jual</th>
                            <th style="width: 15%;" class="text-end">Stok Tersedia</th>
                            <th style="width: 15%;" class="text-end">Ambang (Min - Max)</th>
                            <th style="width: 10%;" class="text-center">Status</th>
                            <th style="width: 10%;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prod->variants as $variant)
                            <tr>
                                <td><code class="fw-bold text-dark fs-6">{{ $variant->sku }}</code></td>
                                <td><span class="badge bg-light text-dark border">{{ $variant->ukuran_kemasan }}</span></td>
                                <td class="text-end fw-semibold">Rp {{ number_format($variant->harga_jual, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <strong class="fs-6 {{ $variant->status_stok === 'kritis' ? 'text-danger' : 'text-dark' }}">
                                        {{ number_format($variant->stok_saat_ini, 0, ',', '.') }} pcs
                                    </strong>
                                </td>
                                <td class="text-end text-muted small">
                                    {{ number_format($variant->stok_minimum, 0) }} — {{ number_format($variant->stok_maksimum, 0) }}
                                </td>
                                <td class="text-center">
                                    <x-badge-status :status="$variant->status_stok" />
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('products.variant-history', $variant) }}" class="btn btn-outline-secondary" title="Buku Besar Mutasi Produk">
                                            Mutasi
                                        </a>
                                        @can('update', $variant)
                                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditVariant{{ $variant->id }}">
                                                Edit
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>

                            <!-- Modal Edit Variant -->
                            <div class="modal fade" id="modalEditVariant{{ $variant->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <form method="POST" action="{{ route('products.update-variant', $variant) }}" class="modal-content">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="product_id" value="{{ $prod->id }}">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Edit Varian: {{ $variant->sku }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Ukuran Kemasan</label>
                                                <input type="text" name="ukuran_kemasan" value="{{ old('ukuran_kemasan', $variant->ukuran_kemasan) }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Kode SKU</label>
                                                <input type="text" name="sku" value="{{ old('sku', $variant->sku) }}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Harga Jual Satuan (Rp)</label>
                                                <input type="number" step="100" name="harga_jual" value="{{ old('harga_jual', $variant->harga_jual) }}" class="form-control" required>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-6 mb-3">
                                                    <label class="form-label fw-semibold">Stok Minimum</label>
                                                    <input type="number" name="stok_minimum" value="{{ old('stok_minimum', $variant->stok_minimum) }}" class="form-control" required>
                                                </div>
                                                <div class="col-6 mb-3">
                                                    <label class="form-label fw-semibold">Stok Maksimum</label>
                                                    <input type="number" name="stok_maksimum" value="{{ old('stok_maksimum', $variant->stok_maksimum) }}" class="form-control" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary">Simpan Varian</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Belum ada varian kemasan untuk produk ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Edit Product -->
        <div class="modal fade" id="modalEditProd{{ $prod->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('products.update', $prod) }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Informasi Produk</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Produk</label>
                            <input type="text" name="nama_produk" value="{{ old('nama_produk', $prod->nama_produk) }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kategori</label>
                            <input type="text" name="kategori" value="{{ old('kategori', $prod->kategori) }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3">{{ old('deskripsi', $prod->deskripsi) }}</textarea>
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

    <!-- Modal Add Product -->
    <div class="modal fade" id="modalAddProduct" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('products.store') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Produk Utama</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="nama_produk" class="form-control" placeholder="Contoh: Abon Ayam Pedas Manis Karwati" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="kategori" class="form-control" value="abon" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi Singkat</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Informasi komposisi dan keunikan resep"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Add Variant -->
    <div class="modal fade" id="modalAddVariant" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('products.store-variant') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Varian Kemasan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih Produk Utama <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select" required>
                            <option value="">-- Pilih Produk --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_produk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ukuran Kemasan <span class="text-danger">*</span></label>
                        <input type="text" name="ukuran_kemasan" class="form-control" placeholder="Contoh: 100g, 250g, 500g" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kode SKU Unik <span class="text-danger">*</span></label>
                        <input type="text" name="sku" class="form-control" placeholder="Contoh: ABN-AYM-250G" required>
                        <small class="text-muted">Harus unik di seluruh sistem katalog.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Harga Jual Satuan (Rp) <span class="text-danger">*</span></label>
                        <input type="number" step="100" name="harga_jual" class="form-control" placeholder="60000" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Stok Minimum <span class="text-danger">*</span></label>
                            <input type="number" name="stok_minimum" class="form-control" value="15" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Stok Maksimum <span class="text-danger">*</span></label>
                            <input type="number" name="stok_maksimum" class="form-control" value="200" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Varian</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
