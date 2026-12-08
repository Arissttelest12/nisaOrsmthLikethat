<x-app-layout>
    <x-slot name="title">Buat Batch Produksi Baru</x-slot>

    <div class="mb-3">
        <a href="{{ route('production.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Batch</span>
        </a>
    </div>

    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1 text-dark">Formulir Perintah Produksi</h2>
        <p class="text-muted small mb-0">Pengurangan stok bahan baku diproses secara atomik dengan penguncian baris transaksi.</p>
    </div>

    <form method="POST" action="{{ route('production.store') }}" x-data="productionForm()" @submit="validateBeforeSubmit($event)">
        @csrf

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card card-siabon p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Spesifikasi Batch &amp; Target</h5>

                    <div class="mb-3">
                        <label for="product_variant_id" class="form-label fw-semibold">Varian Produk <span class="text-danger">*</span></label>
                        <select id="product_variant_id" name="product_variant_id" class="form-select @error('product_variant_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Produk &amp; Kemasan --</option>
                            @foreach($variants as $v)
                                <option value="{{ $v->id }}" {{ old('product_variant_id') == $v->id ? 'selected' : '' }}>
                                    {{ $v->sku }} — {{ $v->product->nama_produk }} ({{ $v->ukuran_kemasan }})
                                </option>
                            @endforeach
                        </select>
                        @error('product_variant_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="row g-2">
                        <div class="col-6 mb-3">
                            <label for="tanggal_produksi" class="form-label fw-semibold">Tgl Produksi <span class="text-danger">*</span></label>
                            <input id="tanggal_produksi" type="date" name="tanggal_produksi" value="{{ old('tanggal_produksi', date('Y-m-d')) }}" class="form-control @error('tanggal_produksi') is-invalid @enderror" required>
                            @error('tanggal_produksi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-6 mb-3">
                            <label for="tanggal_kedaluwarsa" class="form-label fw-semibold">Kedaluwarsa <span class="text-danger">*</span></label>
                            <input id="tanggal_kedaluwarsa" type="date" name="tanggal_kedaluwarsa" value="{{ old('tanggal_kedaluwarsa', date('Y-m-d', strtotime('+6 months'))) }}" class="form-control @error('tanggal_kedaluwarsa') is-invalid @enderror" required>
                            @error('tanggal_kedaluwarsa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="jumlah_dihasilkan" class="form-label fw-semibold">Target Hasil Kemasan (Pcs) <span class="text-danger">*</span></label>
                        <input id="jumlah_dihasilkan" type="number" name="jumlah_dihasilkan" value="{{ old('jumlah_dihasilkan', 100) }}" class="form-control fw-bold tabular-nums @error('jumlah_dihasilkan') is-invalid @enderror" min="1" required>
                        @error('jumlah_dihasilkan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status Awal QC</label>
                        <div class="form-control bg-light text-muted small">
                            Menunggu Pengujian Mutu (verifikasi dilakukan setelah batch dibuat)
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="catatan_qc" class="form-label fw-semibold">Catatan Produksi / QC</label>
                        <textarea id="catatan_qc" name="catatan_qc" class="form-control" rows="2" placeholder="Catatan shift kerja, nomor batch penggorengan, dll.">{{ old('catatan_qc') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-siabon p-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark fs-6">Komposisi Bahan Baku Terpakai</h5>
                            <small class="text-muted">Stok bahan baku dipotong saat batch dibuat.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="addMaterialRow()">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Bahan
                        </button>
                    </div>

                    <div class="p-2 mb-3 bg-light rounded border">
                        <small class="fw-bold text-dark d-block mb-1">Ketersediaan Bahan Baku Terkini:</small>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($rawMaterials as $rm)
                                <span class="badge text-bg-light border text-dark tabular-nums">
                                    {{ $rm->nama_bahan }}: <strong>{{ number_format($rm->stok_saat_ini, 2, ',', '.') }} {{ $rm->satuan }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 55%;">Bahan Baku</th>
                                    <th style="width: 33%;">Jumlah Pemakaian</th>
                                    <th style="width: 12%;" class="text-center">Hapus</th>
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
                                                        {{ $rm->nama_bahan }} (Sedia: {{ number_format($rm->stok_saat_ini, 2, ',', '.') }} {{ $rm->satuan }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" :name="'materials[' + idx + '][jumlah_dipakai]'" class="form-control form-control-sm tabular-nums text-end" placeholder="0.00" x-model="mat.jumlah_dipakai" required min="0.01">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeMaterialRow(idx)" :disabled="materials.length <= 1" aria-label="Hapus baris bahan">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ route('production.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 btn-mobile-touch">
                            <i class="bi bi-check2-circle me-1"></i>Simpan Batch Produksi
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
                        e.preventDefault();
                    }
                }
            }
        }
    </script>
</x-app-layout>
