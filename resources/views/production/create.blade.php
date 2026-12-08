<x-app-layout>
    <x-slot name="title">Buat Batch Produksi Baru</x-slot>

    <div class="mb-3">
        <a href="{{ route('production.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Batch</span>
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Formulir Perintah Produksi Abon</h2>
            <p class="text-muted mb-0">Pengurangan stok bahan baku bersifat otomatis dan terisolasi dengan locking transaksi database.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('production.store') }}" x-data="productionForm()" @submit="validateBeforeSubmit($event)">
        @csrf

        <div class="row g-4">
            <!-- Left Column: Batch & Product Specs -->
            <div class="col-lg-5">
                <div class="card card-siabon p-4 mb-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Spesifikasi Batch & Target</h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Varian Produk Abon <span class="text-danger">*</span></label>
                        <select name="product_variant_id" class="form-select" required>
                            <option value="">-- Pilih Produk & Kemasan --</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}" {{ old('product_variant_id') == $v->id ? 'selected' : '' }}>
                                    {{ $v->sku }} — {{ $v->product->nama_produk }} ({{ $v->ukuran_kemasan }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Tgl Produksi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_produksi" value="{{ old('tanggal_produksi', date('Y-m-d')) }}" class="form-control" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Kedaluwarsa <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_kedaluwarsa" value="{{ old('tanggal_kedaluwarsa', date('Y-m-d', strtotime('+6 months'))) }}" class="form-control" required>
                            <small class="text-muted">Standar shelf-life: 6 bulan</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Target Hasil Kemasan (Pcs) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_dihasilkan" value="{{ old('jumlah_dihasilkan', 100) }}" class="form-control form-control-lg fw-bold" min="1" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status Awal QC <span class="text-danger">*</span></label>
                        <select name="status_qc" class="form-select">
                            <option value="menunggu" selected>Menunggu Pengujian Mutu (Stok produk belum masuk)</option>
                            <option value="lolos">Langsung Lolos QC (Stok produk langsung bertambah)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan Produksi / QC</label>
                        <textarea name="catatan_qc" class="form-control" rows="2" placeholder="Catatan shift kerja, nomor wajan penggorengan, dll.">{{ old('catatan_qc') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Column: Materials Used (BOM) -->
            <div class="col-lg-7">
                <div class="card card-siabon p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Komposisi Bahan Baku Terpakai</h5>
                            <small class="text-muted">Stok bahan baku akan dipotong secara atomik saat batch dibuat.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" @click="addMaterialRow()">
                            + Tambah Bahan
                        </button>
                    </div>

                    <!-- Available Stock Reference Pill Box -->
                    <div class="p-2 mb-3 bg-light rounded border">
                        <small class="fw-bold text-dark d-block mb-1">Informasi Ketersediaan Bahan Terkini:</small>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($rawMaterials as $rm)
                                <span class="badge bg-white text-dark border" style="font-size: 0.75rem;">
                                    {{ $rm->nama_bahan }}: <strong>{{ number_format($rm->stok_saat_ini, 2) }} {{ $rm->satuan }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Dynamic Material Rows -->
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 55%;">Bahan Baku</th>
                                    <th style="width: 35%;">Jumlah Pemakaian</th>
                                    <th style="width: 10%;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(mat, idx) in materials" :key="idx">
                                    <tr>
                                        <td>
                                            <select :name="'materials[' + idx + '][raw_material_id]'" class="form-select form-select-sm" x-model="mat.raw_material_id" required>
                                                <option value="">-- Pilih Bahan --</option>
                                                @foreach($rawMaterials as $rm)
                                                    <option value="{{ $rm->id }}">
                                                        {{ $rm->nama_bahan }} (Sedia: {{ number_format($rm->stok_saat_ini, 2) }} {{ $rm->satuan }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" :name="'materials[' + idx + '][jumlah_dipakai]'" class="form-control form-control-sm" placeholder="Jumlah" x-model="mat.jumlah_dipakai" required min="0.01">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeMaterialRow(idx)" :disabled="materials.length <= 1">
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ route('production.index') }}" class="btn btn-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 btn-mobile-touch">
                            Konfirmasi & Eksekusi Batch Produksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        function productionForm() {
            return {
                materials: [
                    { raw_material_id: '{{ $rawMaterials->first()?->id ?? "" }}', jumlah_dipakai: '25' }
                ],
                addMaterialRow() {
                    this.materials.push({ raw_material_id: '', jumlah_dipakai: '' });
                },
                removeMaterialRow(idx) {
                    if (this.materials.length > 1) {
                        this.materials.splice(idx, 1);
                    }
                },
                validateBeforeSubmit(e) {
                    if (this.materials.length === 0) {
                        alert("Minimal harus ada 1 bahan baku yang digunakan.");
                        e.preventDefault();
                    }
                }
            }
        }
    </script>
</x-app-layout>
