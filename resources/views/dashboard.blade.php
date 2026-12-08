<x-app-layout>
    <x-slot name="title">Dashboard Eksekutif & Operasional</x-slot>

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Dashboard Operasional SiAbon</h2>
            <p class="text-muted mb-0">Ringkasan inventaris pabrik, tren distribusi, dan pengawasan mutu produk.</p>
        </div>
        <div class="d-flex gap-2">
            @can('create', \App\Models\ProductionBatch::class)
                <a href="{{ route('production.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm">
                    <span>+ Buat Batch Produksi</span>
                </a>
            @endcan
            @can('create', \App\Models\Order::class)
                <a href="{{ route('orders.create') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-1 shadow-sm">
                    <span>+ Buat Pesanan Baru</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Active Stock Alerts Banner (if any) -->
    @if($metrics['active_alerts']->isNotEmpty())
        <div class="alert alert-warning border-start border-4 border-warning mb-4 shadow-sm" role="alert">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="fs-5">⚠</span>
                <h5 class="fw-bold mb-0 text-dark">Peringatan Level Stok Aktif ({{ $metrics['active_alerts']->count() }})</h5>
            </div>
            <p class="small text-muted mb-3">Item berikut berada di luar ambang batas aman (kritis / mendekati batas maksimum). Segera tindaklanjuti pengadaan atau evaluasi jadwal produksi.</p>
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
                    <div class="col-md-6 col-lg-4">
                        <div class="p-2 bg-white rounded border d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold text-dark d-block">
                                    {{ $itemName }}
                                    @if($alert->productionBatch)
                                        <small class="text-muted fw-normal">({{ $alert->productionBatch->kode_batch }})</small>
                                    @endif
                                </span>
                                <small class="text-muted">
                                    @if(in_array($alert->tipe_alert, ['akan_kedaluwarsa', 'kedaluwarsa']) && $alert->productionBatch)
                                        Exp: <strong>{{ \Carbon\Carbon::parse($alert->productionBatch->tanggal_kedaluwarsa)->format('d M Y') }}</strong> | Sisa: {{ number_format($alert->stok_saat_alert, 0) }} pcs
                                    @else
                                        Stok saat alert: <strong>{{ number_format($alert->stok_saat_alert, 2) }}</strong>
                                    @endif
                                </small>
                            </div>
                            <x-badge-status :status="$badgeStatus" />
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Key Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card card-siabon p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Penjualan Bulan Ini</span>
                        <h3 class="fw-bold my-1 text-dark">Rp {{ number_format($metrics['total_sales_month'], 0, ',', '.') }}</h3>
                        <small class="text-success fw-medium">{{ $metrics['total_orders_month'] }} transaksi pesanan</small>
                    </div>
                    <div class="p-3 bg-light rounded-circle text-primary align-self-start">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .485.621l-1.5 6A.5.5 0 0 1 13 10H4a.5.5 0 0 1-.485-.379L1.61 3H.5a.5.5 0 0 1-.5-.5zM3.14 5l1.25 5h8.22l1.25-5H3.14zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-siabon p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Bahan Baku Aktif</span>
                        <h3 class="fw-bold my-1 text-dark">{{ $metrics['count_raw_materials'] }} <span class="fs-6 text-muted fw-normal">Item</span></h3>
                        <small class="text-muted">Tercatat di persediaan</small>
                    </div>
                    <div class="p-3 bg-light rounded-circle text-warning align-self-start">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5 8 5.961 14.154 3.5 8.186 1.113zM15 4.239l-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923l6.5 2.6z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-siabon p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Varian Produk Abon</span>
                        <h3 class="fw-bold my-1 text-dark">{{ $metrics['count_product_variants'] }} <span class="fs-6 text-muted fw-normal">SKU</span></h3>
                        <small class="text-muted">Siap didistribusikan</small>
                    </div>
                    <div class="p-3 bg-light rounded-circle text-info align-self-start">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M2 2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2zm2-1a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H4z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card card-siabon p-3">
                <div class="d-flex justify-content-between">
                    <div>
                        <span class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Status Sistem Logistik</span>
                        <h3 class="fw-bold my-1 text-success">Aktif</h3>
                        <small class="text-muted">Strict & Ledger mode ON</small>
                    </div>
                    <div class="p-3 bg-light rounded-circle text-success align-self-start">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425a.247.247 0 0 1 .02-.022Z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Analytics Row -->
    <div class="row g-4 mb-4">
        <!-- Sales & Distribution Chart -->
        <div class="col-lg-8">
            <div class="card card-siabon h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-dark">Tren Penjualan Harian (30 Hari Terakhir)</h5>
                    <span class="badge bg-light text-muted border">Data Real-time</span>
                </div>
                <div style="height: 280px;">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="col-lg-4">
            <div class="card card-siabon h-100 p-3">
                <h5 class="fw-bold mb-3 text-dark">Produk Terlaris</h5>
                @if($metrics['top_products']->isNotEmpty())
                    <div class="list-group list-group-flush">
                        @foreach($metrics['top_products'] as $top)
                            <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center border-bottom">
                                <div>
                                    <span class="fw-bold text-dark d-block">{{ $top->productVariant->sku }}</span>
                                    <small class="text-muted">{{ $top->productVariant->product->nama_produk }} ({{ $top->productVariant->ukuran_kemasan }})</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary rounded-pill">{{ $top->total_terjual }} pcs</span>
                                    <div class="small text-muted mt-1">Rp {{ number_format($top->total_omset, 0, ',', '.') }}</div>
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
            <h5 class="fw-bold mb-0 text-dark">Ringkasan Posisi Bahan Baku Utama</h5>
            <a href="{{ route('raw-materials.index') }}" class="btn btn-sm btn-link text-primary fw-semibold text-decoration-none">
                Lihat Selengkapnya &rarr;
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
        <!-- Raw Materials Movements -->
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">Mutasi Bahan Baku Terakhir</h6>
                    <span class="badge bg-light text-muted border">Buku Besar Audit</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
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
                                    <td>{{ \Carbon\Carbon::parse($rmm->tanggal)->format('d/m/Y') }}</td>
                                    <td class="fw-semibold">{{ $rmm->rawMaterial->nama_bahan }}</td>
                                    <td>
                                        <span class="badge {{ $rmm->jenis_transaksi === 'masuk' ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger' }}">
                                            {{ strtoupper($rmm->jenis_transaksi) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold">{{ number_format($rmm->jumlah, 2) }}</td>
                                    <td class="text-end text-muted">{{ number_format($rmm->stok_sesudah, 2) }}</td>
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

        <!-- Product Stock Movements -->
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark">Mutasi Produk Jadi Terakhir</h6>
                    <span class="badge bg-light text-muted border">Buku Besar Distribusi</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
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
                                    <td>{{ \Carbon\Carbon::parse($psm->tanggal)->format('d/m/Y') }}</td>
                                    <td class="fw-semibold">{{ $psm->productVariant->sku }}</td>
                                    <td>
                                        <span class="badge {{ $psm->jenis_transaksi === 'masuk' ? 'bg-success-subtle text-success border border-success' : 'bg-primary-subtle text-primary border border-primary' }}">
                                            {{ strtoupper($psm->jenis_transaksi) }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold">{{ number_format($psm->jumlah, 0) }} pcs</td>
                                    <td class="text-end text-muted">{{ number_format($psm->stok_sesudah, 0) }}</td>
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
                        borderColor: '#B5502E',
                        backgroundColor: 'rgba(181, 80, 46, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#7A3418',
                        pointRadius: 5,
                        pointHoverRadius: 7,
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
