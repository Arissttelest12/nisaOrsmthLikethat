<x-app-layout>
    <x-slot name="title">Buat Pesanan Baru</x-slot>

    <div class="mb-3">
        <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Pesanan</span>
        </a>
    </div>

    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1 text-dark">Formulir Pesanan Produk</h2>
        <p class="text-muted small mb-0">Harga satuan produk di-snapshot saat pesanan disimpan dan stok direservasi terhadap order aktif.</p>
    </div>

    <form method="POST" action="{{ route('orders.store') }}" x-data="orderForm()" @submit="validateOrder($event)">
        @csrf

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card card-siabon p-4">
                    <h5 class="fw-bold mb-3 text-dark border-bottom pb-2 fs-6">Informasi Pemesan</h5>

                    <div class="mb-3">
                        <label for="customer_id" class="form-label fw-semibold">Pelanggan / Toko <span class="text-danger">*</span></label>
                        <select id="customer_id" name="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->nama_pelanggan }} ({{ ucwords(str_replace('_', ' ', $c->tipe_pelanggan)) }})
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_order" class="form-label fw-semibold">Tanggal Pemesanan <span class="text-danger">*</span></label>
                        <input id="tanggal_order" type="date" name="tanggal_order" value="{{ old('tanggal_order', date('Y-m-d')) }}" class="form-control @error('tanggal_order') is-invalid @enderror" required>
                        @error('tanggal_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="catatan" class="form-label fw-semibold">Catatan Pesanan / Pengiriman</label>
                        <textarea id="catatan" name="catatan" class="form-control" rows="3" placeholder="Contoh: Kirim sebelum pukul 14.00, packing kardus tebal">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="p-3 bg-light rounded border">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="fw-bold text-muted text-uppercase small">Estimasi Total</span>
                            <span class="fs-5 fw-bold text-dark text-rupiah" x-text="formatRupiah(calculateTotal())">Rp 0</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-siabon p-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark fs-6">Rincian Item Produk</h5>
                            <small class="text-muted">Pilih varian kemasan dan kuantitas pesanan.</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="addItemRow()">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Item
                        </button>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 46%;">Varian Produk &amp; Stok Tersedia</th>
                                    <th style="width: 22%;">Jumlah (Pcs)</th>
                                    <th style="width: 22%;" class="text-end">Subtotal</th>
                                    <th style="width: 10%;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, idx) in items" :key="idx">
                                    <tr>
                                        <td>
                                            <select :name="'items[' + idx + '][product_variant_id]'"
                                                    class="form-select form-select-sm"
                                                    x-model="item.product_variant_id"
                                                    @change="updateItemPrice(item, $event)"
                                                    required>
                                                <option value="">-- Pilih Varian --</option>
                                                @foreach($variants as $v)
                                                    @php $avail = $v->availableStock(); @endphp
                                                    <option value="{{ $v->id }}" data-price="{{ $v->harga_jual }}" data-stock="{{ $avail }}">
                                                        {{ $v->sku }} — {{ $v->product->nama_produk }} ({{ $v->ukuran_kemasan }}) | Sedia: {{ number_format($avail, 0, ',', '.') }} pcs
                                                    </option>
                                                @endforeach
                                            </select>
                                            <div class="mt-1 small text-muted text-rupiah" x-show="item.unitPrice > 0">
                                                Harga: <span class="fw-semibold text-dark" x-text="formatRupiah(item.unitPrice)"></span>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number"
                                                   :name="'items[' + idx + '][jumlah]'"
                                                   class="form-control form-control-sm fw-bold tabular-nums text-end"
                                                   placeholder="0"
                                                   x-model.number="item.jumlah"
                                                   required
                                                   min="1">
                                        </td>
                                        <td class="text-end fw-bold text-dark text-rupiah">
                                            <span x-text="formatRupiah((item.jumlah || 0) * (item.unitPrice || 0))">Rp 0</span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger" @click="removeItemRow(idx)" :disabled="items.length <= 1" aria-label="Hapus item">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-light border small d-flex align-items-center gap-2 mb-4" role="note">
                        <i class="bi bi-info-circle text-secondary"></i>
                        <span>Stok fisik berkurang saat kurir mengonfirmasi Surat Jalan pengiriman telah diterima pelanggan.</span>
                    </div>

                    <div class="pt-3 border-top d-flex justify-content-end gap-2">
                        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 btn-mobile-touch">
                            <i class="bi bi-check2-circle me-1"></i>Simpan Pesanan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        function orderForm() {
            return {
                items: [
                    { product_variant_id: '{{ $variants->first()?->id ?? "" }}', jumlah: 10, unitPrice: {{ $variants->first()?->harga_jual ?? 0 }} }
                ],
                addItemRow() {
                    this.items.push({ product_variant_id: '', jumlah: 1, unitPrice: 0 });
                },
                removeItemRow(idx) {
                    if (this.items.length > 1) {
                        this.items.splice(idx, 1);
                    }
                },
                updateItemPrice(item, evt) {
                    const select = evt.target;
                    const opt = select.options[select.selectedIndex];
                    item.unitPrice = parseFloat(opt.getAttribute('data-price') || 0);
                },
                calculateTotal() {
                    return this.items.reduce((sum, item) => sum + ((item.jumlah || 0) * (item.unitPrice || 0)), 0);
                },
                formatRupiah(num) {
                    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
                },
                validateOrder(e) {
                    if (this.items.length === 0) {
                        e.preventDefault();
                    }
                }
            }
        }
    </script>
</x-app-layout>
