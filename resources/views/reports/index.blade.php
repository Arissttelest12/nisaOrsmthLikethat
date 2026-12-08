<x-app-layout>
    <x-slot name="title">Laporan & Analisis Data</x-slot>

    <!-- Header & Export Action Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Pusat Analisis Data & Pelaporan (BI)</h2>
            <p class="text-muted mb-0">Visualisasi tren inventaris, performa omset harian, dan integrasi data analyst (Excel & Power BI).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('reports.export-stock-excel') }}" class="btn btn-outline-success d-inline-flex align-items-center gap-1 shadow-sm">
                <span>📊 Export Excel Stok</span>
            </a>
            <a href="{{ route('reports.export-sales-excel') }}" class="btn btn-outline-success d-inline-flex align-items-center gap-1 shadow-sm">
                <span>📈 Export Excel Penjualan</span>
            </a>
            <a href="{{ route('reports.export-stock-pdf') }}" target="_blank" class="btn btn-outline-danger d-inline-flex align-items-center gap-1 shadow-sm">
                <span>📑 Cetak PDF Laporan</span>
            </a>
        </div>
    </div>

    <!-- Data Analyst API Endpoints Box -->
    <div class="card card-siabon p-3 mb-4 bg-light">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                    <span class="badge bg-primary">JSON API</span>
                    <span>Endpoint Integrasi Analis Data (Power Query / BI / Python)</span>
                </h6>
                <p class="text-muted small mb-0">Endpoint terproteksi untuk menarik data langsung tanpa akses ke database MySQL produksi:</p>
            </div>
        </div>
        <div class="row g-2 mt-2">
            <div class="col-md-4">
                <a href="/api/reports/stock-status" target="_blank" class="p-2 bg-white rounded border d-block text-decoration-none text-dark hover-shadow">
                    <code class="text-primary fw-bold">GET /api/reports/stock-status</code>
                    <small class="text-muted d-block mt-1">Status stok bahan baku & produk jadi</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="/api/reports/sales-summary?days=30" target="_blank" class="p-2 bg-white rounded border d-block text-decoration-none text-dark hover-shadow">
                    <code class="text-primary fw-bold">GET /api/reports/sales-summary</code>
                    <small class="text-muted d-block mt-1">Ringkasan penjualan harian 30 hari</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="/api/reports/stock-trend?days=30" target="_blank" class="p-2 bg-white rounded border d-block text-decoration-none text-dark hover-shadow">
                    <code class="text-primary fw-bold">GET /api/reports/stock-trend</code>
                    <small class="text-muted d-block mt-1">Snapshot historis harian untuk tren/forecasting</small>
                </a>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card card-siabon p-4 h-100">
                <h5 class="fw-bold mb-3 text-dark">Tren Penjualan Harian (v_ringkasan_penjualan_harian)</h5>
                <div style="height: 280px;">
                    <canvas id="reportsSalesChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card card-siabon p-4 h-100">
                <h5 class="fw-bold mb-3 text-dark">Distribusi Omset per Produk</h5>
                <div style="height: 280px;">
                    <canvas id="topProductsPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Historical Stock Snapshot Trends Chart -->
    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark">Tren Historis Stok Harian (daily_stock_snapshots)</h5>
        <div style="height: 300px;">
            <canvas id="stockTrendChart"></canvas>
        </div>
    </div>

    <!-- Tables of Status Stock -->
    <div class="row g-4">
        <!-- Raw Materials Status -->
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <h6 class="fw-bold mb-2 text-dark">Posisi Stok Bahan Baku (View: v_status_stok_bahan_baku)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Bahan</th>
                                <th>Satuan</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Min - Max</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($metrics['raw_materials_status'] as $rms)
                                <tr>
                                    <td class="fw-semibold">{{ $rms->nama_bahan }}</td>
                                    <td>{{ $rms->satuan }}</td>
                                    <td class="text-end fw-bold">{{ number_format($rms->stok_saat_ini, 2) }}</td>
                                    <td class="text-end text-muted small">{{ number_format($rms->stok_minimum, 0) }} - {{ number_format($rms->stok_maksimum, 0) }}</td>
                                    <td class="text-center"><x-badge-status :status="$rms->status_stok" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Products Status -->
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <h6 class="fw-bold mb-2 text-dark">Posisi Stok Produk Jadi (View: v_status_stok_produk)</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>SKU</th>
                                <th>Produk</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Min - Max</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($metrics['products_status'] as $ps)
                                <tr>
                                    <td><code>{{ $ps->sku }}</code></td>
                                    <td>{{ $ps->nama_produk }} ({{ $ps->ukuran_kemasan }})</td>
                                    <td class="text-end fw-bold">{{ number_format($ps->stok_saat_ini, 0) }}</td>
                                    <td class="text-end text-muted small">{{ number_format($ps->stok_minimum, 0) }} - {{ number_format($ps->stok_maksimum, 0) }}</td>
                                    <td class="text-center"><x-badge-status :status="$ps->status_stok" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Sales Trend Line Chart
            fetch('/api/reports/sales-summary?days=30')
                .then(res => res.json())
                .then(res => {
                    const salesData = res.data || [];
                    const labels = salesData.map(d => d.tanggal_order);
                    const totals = salesData.map(d => parseFloat(d.total_penjualan));

                    new Chart(document.getElementById('reportsSalesChart').getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: labels.length ? labels : ['Hari Ini'],
                            datasets: [{
                                label: 'Omset Penjualan (Rp)',
                                data: totals.length ? totals : [0],
                                backgroundColor: '#B5502E',
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: val => 'Rp ' + val.toLocaleString('id-ID')
                                    }
                                }
                            }
                        }
                    });
                });

            // 2. Top Products Doughnut Chart
            const topProducts = @json($metrics['top_products']);
            const topLabels = topProducts.map(p => p.product_variant ? p.product_variant.sku : 'SKU');
            const topValues = topProducts.map(p => parseFloat(p.total_omset));

            new Chart(document.getElementById('topProductsPieChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: topLabels.length ? topLabels : ['Belum Ada Penjualan'],
                    datasets: [{
                        data: topValues.length ? topValues : [1],
                        backgroundColor: ['#B5502E', '#7A3418', '#D99B2B', '#4E7A3D', '#2A6F97'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });

            // 3. Stock Trend Multi-Line Chart
            fetch('/api/reports/stock-trend?days=30')
                .then(res => res.json())
                .then(res => {
                    const snapshots = res.data || [];
                    const formatShortDate = (raw) => {
                        const iso = String(raw).slice(0, 10);
                        const [y, m, d] = iso.split('-');
                        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                        return `${parseInt(d, 10)} ${months[parseInt(m, 10) - 1] || m} ${y}`;
                    };

                    // Group by normalized YYYY-MM-DD date
                    const dates = [...new Set(snapshots.map(s => String(s.snapshot_date).slice(0, 10)))].sort();

                    // Group unique items
                    const datasets = [];
                    const rawItems = {};

                    snapshots.forEach(s => {
                        const name = s.raw_material ? s.raw_material.nama_bahan : (s.product_variant ? s.product_variant.sku : 'Item');
                        const dateKey = String(s.snapshot_date).slice(0, 10);
                        if (!rawItems[name]) {
                            rawItems[name] = {};
                        }
                        rawItems[name][dateKey] = parseFloat(s.stok_saat_ini);
                    });

                    const colors = ['#B5502E', '#4E7A3D', '#D99B2B', '#2A6F97', '#7A3418', '#8B5CF6'];
                    let colorIdx = 0;

                    for (const [itemName, dateMap] of Object.entries(rawItems)) {
                        const dataPoints = dates.map(d => dateMap[d] !== undefined ? dateMap[d] : null);
                        const c = colors[colorIdx % colors.length];
                        datasets.push({
                            label: itemName,
                            data: dataPoints,
                            borderColor: c,
                            backgroundColor: c,
                            fill: false,
                            tension: 0.2,
                            borderWidth: 2
                        });
                        colorIdx++;
                    }

                    new Chart(document.getElementById('stockTrendChart').getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: dates.length ? dates.map(formatShortDate) : ['Hari Ini'],
                            datasets: datasets.length ? datasets : [{ label: 'Belum Ada Data', data: [0] }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: { beginAtZero: true }
                            }
                        }
                    });
                });
        });
    </script>
</x-app-layout>
