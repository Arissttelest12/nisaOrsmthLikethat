<x-app-layout>
    <x-slot name="title">Rincian Batch {{ $batch->kode_batch }}</x-slot>

    <div class="mb-3">
        <a href="{{ route('production.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <span>&larr; Kembali ke Daftar Batch</span>
        </a>
    </div>

    <!-- Batch Summary Header -->
    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge bg-light text-muted border text-uppercase mb-1" style="font-size: 0.75rem;">Batch Produksi Pabrik</span>
                <h2 class="brand-font fw-bold mb-1 text-dark">{{ $batch->kode_batch }}</h2>
                <h5 class="text-primary mb-2">{{ $batch->productVariant->product->nama_produk }} — {{ $batch->productVariant->sku }} ({{ $batch->productVariant->ukuran_kemasan }})</h5>
                <span class="text-muted small">Dibuat oleh: <strong>{{ $batch->user->nama }}</strong> pada {{ $batch->created_at->format('d F Y, H:i') }} WIB</span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status Pengujian Mutu:</span>
                    <x-badge-status :status="$batch->status_qc" />
                </div>

                @can('update', $batch)
                    @if($batch->status_qc === 'menunggu')
                        <button type="button" class="btn btn-success d-inline-flex align-items-center gap-1 shadow-sm mt-2" data-bs-toggle="modal" data-bs-target="#modalVerifyQc">
                            <span>✓ Verifikasi Kelulusan QC</span>
                        </button>
                    @endif
                @endcan
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Jumlah Dihasilkan / Sisa Batch:</span>
                <strong class="fs-4 text-dark">{{ number_format($batch->jumlah_dihasilkan, 0, ',', '.') }} pcs</strong>
                @if($batch->status_qc === 'lolos')
                    <small class="d-block text-muted">Sisa stok batch: <strong>{{ number_format($batch->sisa_stok, 0, ',', '.') }} pcs</strong></small>
                @endif
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Pengolahan:</span>
                <strong class="fs-5 text-dark">{{ \Carbon\Carbon::parse($batch->tanggal_produksi)->format('d F Y') }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Batas Kedaluwarsa:</span>
                <strong class="fs-5 text-danger">{{ \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa)->format('d F Y') }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Catatan QC:</span>
                <span class="text-dark">{{ $batch->catatan_qc ?: 'Tidak ada catatan khusus.' }}</span>
            </div>
        </div>
    </div>

    <!-- Bill of Materials (BOM) Used -->
    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2">Komposisi Bahan Baku Terpakai (Bill of Materials)</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 45%;">Nama Bahan Baku</th>
                        <th style="width: 25%;" class="text-end">Jumlah Terpakai</th>
                        <th style="width: 25%;" class="text-center">Satuan Pengukuran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batch->batchMaterials as $idx => $bm)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><strong class="text-dark">{{ $bm->rawMaterial->nama_bahan }}</strong></td>
                            <td class="text-end fw-bold text-danger">-{{ number_format($bm->jumlah_dipakai, 2, ',', '.') }}</td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $bm->rawMaterial->satuan }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Product Stock Movements created from this batch -->
    @if($batch->status_qc === 'lolos' && $batch->productStockMovements->isNotEmpty())
        <div class="card card-siabon p-4 mb-4">
            <h5 class="fw-bold mb-3 text-success border-bottom pb-2">Jejak Mutasi Produk Jadi Masuk ke Persediaan</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu Pencatatan</th>
                            <th>SKU Produk</th>
                            <th>Jenis Transaksi</th>
                            <th class="text-end">Jumlah Ditambahkan</th>
                            <th class="text-end">Stok Akhir Produk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($batch->productStockMovements as $psm)
                            <tr>
                                <td>{{ $psm->created_at->format('d/m/Y H:i') }} WIB</td>
                                <td><code>{{ $psm->productVariant->sku }}</code></td>
                                <td><span class="badge bg-success">MASUK (PRODUKSI)</span></td>
                                <td class="text-end fw-bold text-success">+{{ number_format($psm->jumlah, 0) }} pcs</td>
                                <td class="text-end fw-bold text-dark">{{ number_format($psm->stok_sesudah, 0) }} pcs</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal Verify QC -->
    <div class="modal fade" id="modalVerifyQc" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('production.update-qc', $batch) }}" class="modal-content">
                @csrf
                @method('PATCH')
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Verifikasi Kelayakan Mutu (QC)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Pilih keputusan inspeksi mutu untuk batch <strong>{{ $batch->kode_batch }}</strong>. Jika disetujui 'Lolos', kuantitas {{ number_format($batch->jumlah_dihasilkan, 0) }} pcs akan otomatis dimasukkan ke stok produk siap kirim.
                    </p>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keputusan QC <span class="text-danger">*</span></label>
                        <select name="status_qc" class="form-select form-select-lg fw-bold" required>
                            <option value="lolos" class="text-success">✓ Lolos Uji Mutu (Siap Kemas & Jual)</option>
                            <option value="ditolak" class="text-danger">✕ Ditolak (Mutu tidak sesuai standar)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Catatan Hasil Pemeriksaan QC</label>
                        <textarea name="catatan_qc" class="form-control" rows="3" placeholder="Aroma khas gurih, kerenyahan baik, kadar air sesuai standar BPOM..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Keputusan QC</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
