<x-app-layout>
    <x-slot name="title">Rincian Batch {{ $batch->kode_batch }}</x-slot>

    <div class="mb-3">
        <a href="{{ route('production.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Batch</span>
        </a>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <span class="badge text-bg-light border text-secondary text-uppercase mb-1">Batch Produksi</span>
                <h2 class="h4 fw-bold mb-1 text-dark font-monospace">{{ $batch->kode_batch }}</h2>
                <div class="fw-semibold text-dark mb-1">{{ $batch->productVariant->product->nama_produk }} — {{ $batch->productVariant->sku }} ({{ $batch->productVariant->ukuran_kemasan }})</div>
                <span class="text-muted small">Dibuat oleh <strong>{{ $batch->user->nama }}</strong> pada {{ $batch->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
            </div>

            <div class="d-flex flex-column align-items-end gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small">Status QC:</span>
                    <x-badge-status :status="$batch->status_qc" />
                </div>

                @can('update', $batch)
                    @if($batch->status_qc === 'menunggu')
                        <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-2 mt-1" data-bs-toggle="modal" data-bs-target="#modalVerifyQc">
                            <i class="bi bi-clipboard-check"></i>
                            <span>Verifikasi Kelulusan QC</span>
                        </button>
                    @endif
                @endcan
            </div>
        </div>

        <div class="row g-3 mt-3 pt-3 border-top">
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Hasil / Sisa Stok Batch</span>
                <strong class="fs-5 text-dark tabular-nums">{{ number_format($batch->jumlah_dihasilkan, 0, ',', '.') }} pcs</strong>
                @if($batch->status_qc === 'lolos')
                    <small class="d-block text-muted tabular-nums">Sisa stok: <strong>{{ number_format($batch->sisa_stok, 0, ',', '.') }} pcs</strong></small>
                @endif
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Tanggal Produksi</span>
                <strong class="text-dark">{{ \Carbon\Carbon::parse($batch->tanggal_produksi)->translatedFormat('d M Y') }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Batas Kedaluwarsa</span>
                <strong class="text-danger">{{ \Carbon\Carbon::parse($batch->tanggal_kedaluwarsa)->translatedFormat('d M Y') }}</strong>
            </div>
            <div class="col-sm-6 col-md-3">
                <span class="text-muted small d-block">Catatan QC</span>
                <span class="text-dark">{{ $batch->catatan_qc ?: 'Tidak ada catatan khusus.' }}</span>
            </div>
        </div>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Komposisi Bahan Baku Terpakai</h5>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th style="width: 50%;">Nama Bahan Baku</th>
                        <th style="width: 24%;" class="text-end">Jumlah Terpakai</th>
                        <th style="width: 20%;" class="text-center">Satuan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batch->batchMaterials as $idx => $bm)
                        <tr>
                            <td class="tabular-nums">{{ $idx + 1 }}</td>
                            <td><strong class="text-dark">{{ $bm->rawMaterial->nama_bahan }}</strong></td>
                            <td class="text-end fw-bold text-danger tabular-nums">-{{ number_format($bm->jumlah_dipakai, 2, ',', '.') }}</td>
                            <td class="text-center"><span class="badge text-bg-light border text-dark">{{ $bm->rawMaterial->satuan }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($batch->status_qc === 'lolos' && $batch->productStockMovements->isNotEmpty())
        <div class="card card-siabon p-4 mb-4">
            <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Jejak Mutasi Produk Jadi</h5>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu Pencatatan</th>
                            <th>SKU Produk</th>
                            <th>Jenis Transaksi</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Stok Akhir Produk</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($batch->productStockMovements as $psm)
                            <tr>
                                <td class="text-nowrap">{{ $psm->created_at->translatedFormat('d M Y, H:i') }} WIB</td>
                                <td><code>{{ $psm->productVariant->sku }}</code></td>
                                <td>
                                    <span class="badge {{ $psm->jenis_transaksi === 'masuk' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ strtoupper($psm->jenis_transaksi) }}
                                    </span>
                                </td>
                                <td class="text-end fw-bold tabular-nums {{ $psm->jenis_transaksi === 'masuk' ? 'text-success' : 'text-danger' }}">
                                    {{ $psm->jenis_transaksi === 'masuk' ? '+' : '-' }}{{ number_format($psm->jumlah, 0, ',', '.') }} pcs
                                </td>
                                <td class="text-end fw-bold text-dark tabular-nums">{{ number_format($psm->stok_sesudah, 0, ',', '.') }} pcs</td>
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
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Verifikasi Kelayakan Mutu (QC)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Tetapkan keputusan QC untuk batch <strong>{{ $batch->kode_batch }}</strong>. Jika disetujui <strong>Lolos</strong>, kuantitas {{ number_format($batch->jumlah_dihasilkan, 0, ',', '.') }} pcs akan masuk ke stok produk. Keputusan QC bersifat final dan tidak dapat diubah ulang.
                    </p>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keputusan QC <span class="text-danger">*</span></label>
                        <select name="status_qc" class="form-select fw-semibold" required>
                            <option value="lolos">Lolos Uji Mutu (Siap Kemas &amp; Jual)</option>
                            <option value="ditolak">Ditolak (Mutu tidak sesuai standar)</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Catatan Hasil Pemeriksaan QC</label>
                        <textarea name="catatan_qc" class="form-control" rows="3" placeholder="Aroma, kerenyahan, kadar air, kelayakan kemasan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Keputusan QC</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
