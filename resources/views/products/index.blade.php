<x-app-layout>
    <x-slot name="title">Katalog Produk &amp; Varian</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Katalog Produk &amp; Varian Kemasan</h2>
            <p class="text-muted small mb-0">Manajemen produk abon dan gepuk, ukuran kemasan, harga jual, dan stok siap kirim.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('create', \App\Models\Product::class)
                <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddVariant">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Varian</span>
                </button>
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalAddProduct">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Produk</span>
                </button>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3 mb-4">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama produk atau SKU...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                @if(request('q'))
                    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @forelse($products as $prod)
        <div class="card card-siabon p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 border-bottom pb-3 mb-3">
                <div>
                    <span class="badge text-bg-light border text-secondary text-uppercase mb-1" style="font-size: 0.7rem;">
                        {{ $prod->kategori }}
                    </span>
                    <h4 class="h5 fw-bold mb-1 text-dark">{{ $prod->nama_produk }}</h4>
                    <p class="text-muted small mb-0">{{ $prod->deskripsi ?: 'Tidak ada deskripsi produk.' }}</p>
                </div>
                <div class="d-flex gap-1">
                    @can('update', $prod)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditProd{{ $prod->id }}">
                            <i class="bi bi-pencil me-1"></i>Edit Produk
                        </button>
                    @endcan
                    @can('delete', $prod)
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteProd{{ $prod->id }}">
                            <i class="bi bi-trash"></i>
                        </button>
                    @endcan
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 15%;">SKU</th>
                            <th style="width: 12%;">Kemasan</th>
                            <th style="width: 16%;" class="text-end">Harga Jual</th>
                            <th style="width: 13%;" class="text-end">Stok Fisik</th>
                            <th style="width: 15%;" class="text-end">Ambang (Min - Max)</th>
                            <th style="width: 11%;" class="text-center">Status</th>
                            <th style="width: 18%;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($prod->variants as $variant)
                            <tr>
                                <td><code class="fw-bold text-dark">{{ $variant->sku }}</code></td>
                                <td><span class="badge text-bg-light border text-dark">{{ $variant->ukuran_kemasan }}</span></td>
                                <td class="text-end fw-semibold text-rupiah">Rp {{ number_format($variant->harga_jual, 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">
                                    <strong class="{{ $variant->status_stok === 'kritis' ? 'text-danger' : 'text-dark' }}">
                                        {{ number_format($variant->stok_saat_ini, 0, ',', '.') }} pcs
                                    </strong>
                                </td>
                                <td class="text-end text-muted small tabular-nums">
                                    {{ number_format($variant->stok_minimum, 0, ',', '.') }} — {{ number_format($variant->stok_maksimum, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <x-badge-status :status="$variant->status_stok" />
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('products.variant-history', $variant) }}" class="btn btn-sm btn-outline-secondary" title="Riwayat Mutasi">
                                            <i class="bi bi-journal-text me-1"></i>Mutasi
                                        </a>
                                        @can('update', $variant)
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditVariant{{ $variant->id }}" title="Edit Varian">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        @endcan
                                        @can('delete', $variant)
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalDeleteVariant{{ $variant->id }}" title="Hapus Varian">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Belum ada varian kemasan untuk produk ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="card card-siabon p-5 text-center text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
            <p class="mb-0">Belum ada produk yang sesuai dengan pencarian.</p>
        </div>
    @endforelse

    <div class="mt-3">
        {{ $products->links() }}
    </div>

    {{-- Modals rendered outside cards and tables --}}
    @foreach($products as $prod)
        @can('update', $prod)
        <div class="modal fade" id="modalEditProd{{ $prod->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('products.update', $prod) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Edit Informasi Produk</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                                <input type="text" name="nama_produk" value="{{ $prod->nama_produk }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                                <input type="text" name="kategori" value="{{ $prod->kategori }}" class="form-control" required>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="3">{{ $prod->deskripsi }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan

        @can('delete', $prod)
        <div class="modal fade" id="modalDeleteProd{{ $prod->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('products.destroy', $prod) }}">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold text-danger">Hapus Produk</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-0">Apakah Anda yakin ingin menghapus produk <strong>{{ $prod->nama_produk }}</strong>? Pastikan seluruh varian kemasan pada produk ini telah dihapus terlebih dahulu.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Hapus Produk</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endcan

        @foreach($prod->variants as $variant)
            @can('update', $variant)
            <div class="modal fade" id="modalEditVariant{{ $variant->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('products.update-variant', $variant) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="product_id" value="{{ $prod->id }}">
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold">Edit Varian: {{ $variant->sku }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Ukuran Kemasan <span class="text-danger">*</span></label>
                                    <input type="text" name="ukuran_kemasan" value="{{ $variant->ukuran_kemasan }}" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Kode SKU <span class="text-danger">*</span></label>
                                    <input type="text" name="sku" value="{{ $variant->sku }}" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Harga Jual Satuan (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" step="100" name="harga_jual" value="{{ $variant->harga_jual }}" class="form-control" required>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6 mb-0">
                                        <label class="form-label fw-semibold">Stok Minimum <span class="text-danger">*</span></label>
                                        <input type="number" name="stok_minimum" value="{{ $variant->stok_minimum }}" class="form-control" required>
                                    </div>
                                    <div class="col-6 mb-0">
                                        <label class="form-label fw-semibold">Stok Maksimum <span class="text-danger">*</span></label>
                                        <input type="number" name="stok_maksimum" value="{{ $variant->stok_maksimum }}" class="form-control" required>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Varian</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endcan

            @can('delete', $variant)
            <div class="modal fade" id="modalDeleteVariant{{ $variant->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('products.destroy-variant', $variant) }}">
                            @csrf
                            @method('DELETE')
                            <div class="modal-header">
                                <h5 class="modal-title fw-bold text-danger">Hapus Varian</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <p class="mb-0">Apakah Anda yakin ingin menghapus varian <strong>{{ $variant->sku }} ({{ $variant->ukuran_kemasan }})</strong>? Varian yang sudah memiliki batch produksi, pesanan, atau mutasi stok tidak dapat dihapus.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-danger">Hapus Varian</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endcan
        @endforeach
    @endforeach

    <!-- Modal Add Product -->
    @can('create', \App\Models\Product::class)
    <div class="modal fade" id="modalAddProduct" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('products.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tambah Produk Utama</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="nama_produk" value="{{ old('nama_produk') }}" class="form-control @error('nama_produk') is-invalid @enderror" placeholder="Contoh: Abon Ayam Pedas Manis Karwati" required>
                            @error('nama_produk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="kategori" value="{{ old('kategori', 'abon') }}" class="form-control" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Deskripsi Singkat</label>
                            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Informasi komposisi produk">{{ old('deskripsi') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Add Variant -->
    <div class="modal fade" id="modalAddVariant" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('products.store-variant') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tambah Varian Kemasan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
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
                            <input type="text" name="ukuran_kemasan" value="{{ old('ukuran_kemasan') }}" class="form-control" placeholder="Contoh: 100g, 250g, 500g" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kode SKU Unik <span class="text-danger">*</span></label>
                            <input type="text" name="sku" value="{{ old('sku') }}" class="form-control @error('sku') is-invalid @enderror" placeholder="Contoh: ABN-AYM-250G" required>
                            @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Harga Jual Satuan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="100" name="harga_jual" value="{{ old('harga_jual') }}" class="form-control" placeholder="60000" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-6 mb-0">
                                <label class="form-label fw-semibold">Stok Minimum <span class="text-danger">*</span></label>
                                <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 15) }}" class="form-control" required>
                            </div>
                            <div class="col-6 mb-0">
                                <label class="form-label fw-semibold">Stok Maksimum <span class="text-danger">*</span></label>
                                <input type="number" name="stok_maksimum" value="{{ old('stok_maksimum', 200) }}" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Varian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan
</x-app-layout>
