<x-app-layout>
    <x-slot name="title">Laporan &amp; Analisis Data</x-slot>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">Pusat Analisis Data &amp; Pelaporan</h2>
            <p class="text-muted small mb-0">Visualisasi tren inventaris, performa penjualan harian, serta ekspor Excel &amp; PDF.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('reports.export-stock-excel') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Excel Stok</span>
            </a>
            <a href="{{ route('reports.export-sales-excel') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Excel Penjualan</span>
            </a>
            <a href="{{ route('reports.export-stock-pdf') }}" target="_blank" class="btn btn-primary d-inline-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Cetak PDF Laporan</span>
            </a>
        </div>
    </div>

    <div class="card card-siabon p-3 mb-4">
        <div class="mb-2">
            <h6 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                <span class="badge text-bg-secondary">JSON API</span>
                <span>Endpoint Integrasi Analis Data</span>
            </h6>
            <p class="text-muted small mb-0">Endpoint terproteksi untuk menarik data laporan dalam format JSON:</p>
        </div>
        <div class="row g-2 mt-1">
            <div class="col-md-4">
                <a href="/api/reports/stock-status" target="_blank" class="p-2 bg-light rounded border d-block text-decoration-none text-dark">
                    <code class="fw-bold">GET /api/reports/stock-status</code>
                    <small class="text-muted d-block mt-1">Status stok bahan baku &amp; produk jadi</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="/api/reports/sales-summary?days=30" target="_blank" class="p-2 bg-light rounded border d-block text-decoration-none text-dark">
                    <code class="fw-bold">GET /api/reports/sales-summary</code>
                    <small class="text-muted d-block mt-1">Ringkasan penjualan harian 30 hari</small>
                </a>
            </div>
            <div class="col-md-4">
                <a href="/api/reports/stock-trend?days=30" target="_blank" class="p-2 bg-light rounded border d-block text-decoration-none text-dark">
                    <code class="fw-bold">GET /api/reports/stock-trend</code>
                    <small class="text-muted d-block mt-1">Snapshot historis harian stok</small>
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card card-siabon p-4 h-100">
                <h5 class="fw-bold mb-3 text-dark fs-6">Tren Penjualan Harian</h5>
                <div style="height: 280px;">
                    <canvas id="reportsSalesChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card card-siabon p-4 h-100">
                <h5 class="fw-bold mb-3 text-dark fs-6">Distribusi Omset per Produk</h5>
                <div style="height: 280px;">
                    <canvas id="topProductsPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-siabon p-4 mb-4">
        <h5 class="fw-bold mb-3 text-dark fs-6">Tren Historis Stok Harian</h5>
        <div style="height: 300px;">
            <canvas id="stockTrendChart"></canvas>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <h6 class="fw-bold mb-2 text-dark">Posisi Stok Bahan Baku</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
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
                                    <td class="text-end fw-bold tabular-nums">{{ number_format($rms->stok_saat_ini, 2, ',', '.') }}</td>
                                    <td class="text-end text-muted tabular-nums">{{ number_format($rms->stok_minimum, 0, ',', '.') }} - {{ number_format($rms->stok_maksimum, 0, ',', '.') }}</td>
                                    <td class="text-center"><x-badge-status :status="$rms->status_stok" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-siabon p-3 h-100">
                <h6 class="fw-bold mb-2 text-dark">Posisi Stok Produk Jadi</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 small">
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
                                    <td class="text-end fw-bold tabular-nums">{{ number_format($ps->stok_saat_ini, 0, ',', '.') }}</td>
                                    <td class="text-end text-muted tabular-nums">{{ number_format($ps->stok_minimum, 0, ',', '.') }} - {{ number_format($ps->stok_maksimum, 0, ',', '.') }}</td>
                                    <td class="text-center"><x-badge-status :status="$ps->status_stok" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const formatShortDate = (raw) => {
                const iso = String(raw).slice(0, 10);
                const [y, m, d] = iso.split('-');
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                return `${parseInt(d, 10)} ${months[parseInt(m, 10) - 1] || m} ${y}`;
            };

            fetch('/api/reports/sales-summary?days=30')
                .then(res => res.json())
                .then(res => {
                    const salesData = res.data || [];
                    const labels = salesData.map(d => formatShortDate(d.tanggal_order));
                    const totals = salesData.map(d => parseFloat(d.total_penjualan));

                    new Chart(document.getElementById('reportsSalesChart').getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: labels.length ? labels : ['{{ now()->translatedFormat("d M Y") }}'],
                            datasets: [{
                                label: 'Omset Penjualan (Rp)',
                                data: totals.length ? totals : [0],
                                backgroundColor: '#9A3412',
                                borderRadius: 4,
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

            const topProducts = @json($metrics['top_products']);
            const topLabels = topProducts.map(p => p.product_variant ? p.product_variant.sku : 'SKU');
            const topValues = topProducts.map(p => parseFloat(p.total_omset));

            new Chart(document.getElementById('topProductsPieChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: topLabels.length ? topLabels : ['Belum Ada Penjualan'],
                    datasets: [{
                        data: topValues.length ? topValues : [1],
                        backgroundColor: ['#9A3412', '#1E40AF', '#166534', '#B45309', '#475569'],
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

            fetch('/api/reports/stock-trend?days=30')
                .then(res => res.json())
                .then(res => {
                    const snapshots = res.data || [];
                    const dates = [...new Set(snapshots.map(s => String(s.snapshot_date).slice(0, 10)))].sort();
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

                    const colors = ['#9A3412', '#166534', '#B45309', '#075985', '#475569', '#6D28D9'];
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
                            labels: dates.length ? dates.map(formatShortDate) : ['{{ now()->translatedFormat("d M Y") }}'],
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
