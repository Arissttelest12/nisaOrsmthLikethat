<x-app-layout>
    <x-slot name="title">Dashboard Operasional</x-slot>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Dashboard Operasional SiAbon</h2>
            <p class="text-muted small mb-0">Ringkasan peringatan stok, antrean pengiriman, dan performa penjualan.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('create', \App\Models\ProductionBatch::class)
                <a href="{{ route('production.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Batch Produksi</span>
                </a>
            @endcan
            @can('create', \App\Models\Order::class)
                <a href="{{ route('orders.create') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                    <i class="bi bi-plus-lg"></i>
                    <span>Buat Pesanan</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- 1. Peringatan Aktif -->
    @if($metrics['active_alerts']->isNotEmpty())
        <div class="card card-siabon border-start border-4 border-danger p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                    <h5 class="fw-bold mb-0 text-dark fs-6">Peringatan Stok &amp; Kedaluwarsa Aktif ({{ $metrics['active_alerts']->count() }})</h5>
                </div>
                <small class="text-muted">Segera tindaklanjuti item di bawah ini</small>
            </div>
            <div class="row g-2">
                @foreach($metrics['active_alerts'] as $alert)
                    @php
                        $badgeStatus = match($alert->tipe_alert) {
                            'stok_minimum' => 'kritis',
                            'stok_maksimum' => 'overstock',
                            default => $alert->tipe_alert,
                        };
                        $itemName = $alert->tipe_item === 'bahan_baku'
                            ? ($alert->rawMaterial->nama_bahan ?? '-')
                            : ($alert->productVariant->sku ?? '-');
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="p-3 bg-light rounded border h-100 d-flex flex-column justify-content-between gap-2">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate">
                                        {{ $itemName }}
                                        @if($alert->productionBatch)
                                            <span class="text-muted fw-normal small">({{ $alert->productionBatch->kode_batch }})</span>
                                        @endif
                                    </div>
                                    <small class="text-muted tabular-nums">
                                        @if(in_array($alert->tipe_alert, ['akan_kedaluwarsa', 'kedaluwarsa'], true) && $alert->productionBatch)
                                            Kedaluwarsa: {{ \Carbon\Carbon::parse($alert->productionBatch->tanggal_kedaluwarsa)->translatedFormat('d M Y') }} · Sisa {{ number_format($alert->stok_saat_alert, 0, ',', '.') }} pcs
                                        @else
                                            Stok saat alert: <strong>{{ number_format($alert->stok_saat_alert, 2, ',', '.') }}</strong>
                                        @endif
                                    </small>
                                </div>
                                <x-badge-status :status="$badgeStatus" />
                            </div>
                            @can('resolve', $alert)
                                <form method="POST" action="{{ route('stock-alerts.resolve', $alert) }}" class="mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary w-100" data-keep-label="true">
                                        <i class="bi bi-check2 me-1"></i>Tandai Ditangani
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 2. Pesanan Perlu Dikirim -->
    <div class="card card-siabon p-3 mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-truck text-dark"></i>
                <h5 class="fw-bold mb-0 text-dark fs-6">Pesanan Perlu Dikirim ({{ $metrics['pending_orders_count'] }})</h5>
            </div>
            <a href="{{ route('shipments.index') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold">
                Kelola Pengiriman <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        @if($metrics['pending_orders']->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Order</th>
                            <th>Pelanggan</th>
                            <th>Tanggal</th>
                            <th class="text-end">Total Nilai</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($metrics['pending_orders'] as $po)
                            <tr>
                                <td class="font-monospace fw-semibold">{{ $po->kode_order }}</td>
                                <td>{{ $po->customer->nama_pelanggan }}</td>
                                <td class="text-muted small">{{ \Carbon\Carbon::parse($po->tanggal_order)->translatedFormat('d M Y') }}</td>
                                <td class="text-end fw-semibold text-rupiah">Rp {{ number_format($po->total_harga, 0, ',', '.') }}</td>
                                <td class="text-center"><x-badge-status :status="$po->status_order" /></td>
                                <td class="text-end">
                                    @can('create', \App\Models\Shipment::class)
                                        <a href="{{ route('shipments.create', $po) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-file-earmark-plus me-1"></i>Terbitkan SJ
                                        </a>
                                    @else
                                        <a href="{{ route('orders.show', $po) }}" class="btn btn-sm btn-outline-secondary">Rincian</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted small mb-0">Seluruh pesanan aktif telah diterbitkan surat jalannya.</p>
        @endif
    </div>

    <!-- 3. Penjualan dan Grafik -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Penjualan Bulan Ini</span>
                        <div class="fs-4 fw-bold my-1 text-dark text-rupiah">Rp {{ number_format($metrics['total_sales_month'], 0, ',', '.') }}</div>
                        <small class="text-muted tabular-nums">{{ $metrics['total_orders_month'] }} transaksi pesanan</small>
                    </div>
                    <span class="p-2 bg-light rounded border text-dark">
                        <i class="bi bi-cart-check fs-5"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Bahan Baku Aktif</span>
                        <div class="fs-4 fw-bold my-1 text-dark tabular-nums">{{ $metrics['count_raw_materials'] }} <span class="fs-6 text-muted fw-normal">Item</span></div>
                        <small class="text-muted">Tercatat di gudang bahan baku</small>
                    </div>
                    <span class="p-2 bg-light rounded border text-dark">
                        <i class="bi bi-boxes fs-5"></i>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Varian Produk</span>
                        <div class="fs-4 fw-bold my-1 text-dark tabular-nums">{{ $metrics['count_product_variants'] }} <span class="fs-6 text-muted fw-normal">SKU</span></div>
                        <small class="text-muted">Varian kemasan abon &amp; gepuk</small>
                    </div>
                    <span class="p-2 bg-light rounded border text-dark">
                        <i class="bi bi-tags fs-5"></i>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card card-siabon h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark fs-6">Tren Penjualan Harian (30 Hari Terakhir)</h5>
                    <span class="badge text-bg-light border text-secondary">Data Operasional</span>
                </div>
                <div style="height: 280px;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-siabon h-100 p-3">
                <h5 class="fw-bold mb-3 text-dark fs-6">Produk Terlaris</h5>
                @if($metrics['top_products']->isNotEmpty())
                    <div class="list-group list-group-flush">
                        @foreach($metrics['top_products'] as $top)
                            <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center gap-2 border-bottom">
                                <div class="min-w-0">
                                    <span class="fw-bold text-dark d-block font-monospace small">{{ $top->productVariant->sku }}</span>
                                    <small class="text-muted d-block text-truncate">{{ $top->productVariant->product->nama_produk }} ({{ $top->productVariant->ukuran_kemasan }})</small>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <span class="badge text-bg-secondary tabular-nums">{{ number_format($top->total_terjual, 0, ',', '.') }} pcs</span>
                                    <div class="small text-muted mt-1 text-rupiah">Rp {{ number_format($top->total_omset, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted text-center my-auto py-5 small">Belum ada transaksi penjualan yang tercatat.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Live Stock Status Cards Preview -->
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0 text-dark fs-6">Ringkasan Posisi Bahan Baku</h5>
            <a href="{{ route('raw-materials.index') }}" class="btn btn-sm btn-link text-decoration-none fw-semibold">
                Lihat Selengkapnya <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            @foreach(\App\Models\RawMaterial::take(3)->get() as $bahan)
                <div class="col-md-4">
                    <x-card-stok :item="$bahan" :unit="$bahan->satuan" />
                </div>
            @endforeach
        </div>
    </div>

    <!-- Recent Stock Movements Ledgers -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">Mutasi Bahan Baku Terakhir</h6>
                    <span class="badge text-bg-light border text-secondary">Buku Besar</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Bahan</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Sisa Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($metrics['recent_raw_movements'] as $rmm)
                                <tr>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($rmm->tanggal)->translatedFormat('d M Y') }}</td>
                                    <td class="fw-semibold">{{ $rmm->rawMaterial->nama_bahan }}</td>
                                    <td>
                                        <span class="badge {{ $rmm->jenis_transaksi === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">
                                            {{ strtoupper($rmm->jenis_transaksi) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold tabular-nums">{{ number_format($rmm->jumlah, 2, ',', '.') }}</td>
                                    <td class="text-end text-muted tabular-nums">{{ number_format($rmm->stok_sesudah, 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Belum ada mutasi bahan baku.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">Mutasi Produk Jadi Terakhir</h6>
                    <span class="badge text-bg-light border text-secondary">Distribusi</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>SKU Produk</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Sisa Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($metrics['recent_prod_movements'] as $psm)
                                <tr>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($psm->tanggal)->translatedFormat('d M Y') }}</td>
                                    <td class="fw-semibold font-monospace">{{ $psm->productVariant->sku }}</td>
                                    <td>
                                        <span class="badge {{ $psm->jenis_transaksi === 'masuk' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ strtoupper($psm->jenis_transaksi) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold tabular-nums">{{ number_format($psm->jumlah, 0, ',', '.') }} pcs</td>
                                    <td class="text-end text-muted tabular-nums">{{ number_format($psm->stok_sesudah, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Belum ada mutasi produk jadi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js Initialization -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chartData = @json($salesChartData);
            const labels = (chartData.labels && chartData.labels.length) ? chartData.labels : ['{{ now()->translatedFormat("d M Y") }}'];
            const totals = (chartData.totals && chartData.totals.length) ? chartData.totals : [0];

            const ctx = document.getElementById('salesChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Total Penjualan (Rp)',
                        data: totals,
                        borderColor: '#9A3412',
                        backgroundColor: 'rgba(154, 52, 18, 0.08)',
                        fill: true,
                        tension: 0.25,
                        pointBackgroundColor: '#9A3412',
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(val) {
                                    return 'Rp ' + val.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</x-app-layout>
