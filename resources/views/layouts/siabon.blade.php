<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — SiAbon UD. Abon Ibu Karwati</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    @php
        $activeAlerts = \App\Models\StockAlert::with(['rawMaterial', 'productVariant', 'productionBatch'])
            ->where('sudah_ditangani', false)
            ->orderBy('waktu_alert', 'desc')
            ->get();
        $pendingAlertCount = $activeAlerts->count();
    @endphp

    <div class="d-flex min-vh-100" id="wrapper">
        <!-- Responsive Sidebar (Permanent >= 992px, Offcanvas < 992px) -->
        <aside id="siabonSidebar" class="offcanvas-lg offcanvas-start siabon-sidebar d-flex flex-column" tabindex="-1" aria-labelledby="siabonSidebarLabel">
            <div class="offcanvas-header border-bottom d-lg-none px-3 py-3">
                <a href="{{ route('dashboard') }}" class="siabon-brand-mark" id="siabonSidebarLabel">
                    <span class="siabon-brand-icon"><i class="bi bi-box-seam-fill"></i></span>
                    <span>SiAbon</span>
                </a>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#siabonSidebar" aria-label="Tutup menu"></button>
            </div>

            <div class="d-none d-lg-block px-3 pt-4 pb-3 border-bottom">
                <a href="{{ route('dashboard') }}" class="siabon-brand-mark fs-5">
                    <span class="siabon-brand-icon"><i class="bi bi-box-seam-fill"></i></span>
                    <span>SiAbon</span>
                </a>
                <div class="text-muted mt-1" style="font-size: 0.75rem;">
                    UD. Abon Ibu Karwati — Cianjur
                </div>
            </div>

            <div class="offcanvas-body d-flex flex-column flex-grow-1 p-0 py-2 overflow-y-auto">
                <ul class="nav nav-pills flex-column mb-auto">
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>

                    {{-- Logistik & Gudang --}}
                    @if(Auth::user()->can('viewAny', \App\Models\RawMaterial::class) || Auth::user()->can('viewAny', \App\Models\Supplier::class) || Auth::user()->can('viewAny', \App\Models\ProductionBatch::class) || Auth::user()->can('viewAny', \App\Models\Product::class))
                        <li class="siabon-nav-group">Logistik &amp; Gudang</li>
                    @endif

                    @can('viewAny', \App\Models\RawMaterial::class)
                        <li class="nav-item">
                            <a href="{{ route('raw-materials.index') }}" class="nav-link {{ request()->routeIs('raw-materials*') ? 'active' : '' }}">
                                <i class="bi bi-boxes"></i>
                                <span>Bahan Baku</span>
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', \App\Models\Supplier::class)
                        <li class="nav-item">
                            <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers*') ? 'active' : '' }}">
                                <i class="bi bi-building"></i>
                                <span>Pemasok</span>
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', \App\Models\ProductionBatch::class)
                        <li class="nav-item">
                            <a href="{{ route('production.index') }}" class="nav-link {{ request()->routeIs('production*') ? 'active' : '' }}">
                                <i class="bi bi-gear-wide-connected"></i>
                                <span>Produksi &amp; QC</span>
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', \App\Models\Product::class)
                        <li class="nav-item">
                            <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products*') ? 'active' : '' }}">
                                <i class="bi bi-tags"></i>
                                <span>Produk &amp; Varian</span>
                            </a>
                        </li>
                    @endcan

                    {{-- Penjualan & Distribusi --}}
                    @if(Auth::user()->can('viewAny', \App\Models\Customer::class) || Auth::user()->can('viewAny', \App\Models\Order::class) || Auth::user()->can('viewAny', \App\Models\Shipment::class))
                        <li class="siabon-nav-group">Penjualan &amp; Distribusi</li>
                    @endif

                    @can('viewAny', \App\Models\Customer::class)
                        <li class="nav-item">
                            <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers*') ? 'active' : '' }}">
                                <i class="bi bi-people"></i>
                                <span>Pelanggan</span>
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', \App\Models\Order::class)
                        <li class="nav-item">
                            <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders*') ? 'active' : '' }}">
                                <i class="bi bi-receipt"></i>
                                <span>Pesanan</span>
                            </a>
                        </li>
                    @endcan

                    @can('viewAny', \App\Models\Shipment::class)
                        <li class="nav-item">
                            <a href="{{ route('shipments.index') }}" class="nav-link {{ request()->routeIs('shipments*') ? 'active' : '' }}">
                                <i class="bi bi-truck"></i>
                                <span>Surat Jalan &amp; Kirim</span>
                            </a>
                        </li>
                    @endcan

                    {{-- Analitik & Audit --}}
                    @if(Auth::user()->isAdmin() || Auth::user()->isManajer())
                        <li class="siabon-nav-group">Analitik &amp; Audit</li>
                        <li class="nav-item">
                            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports*') ? 'active' : '' }}">
                                <i class="bi bi-bar-chart-line"></i>
                                <span>Laporan &amp; Analitik</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs*') ? 'active' : '' }}">
                                <i class="bi bi-clock-history"></i>
                                <span>Audit Trail Log</span>
                            </a>
                        </li>
                    @endif

                    @can('viewAny', \App\Models\User::class)
                        <li class="siabon-nav-group">Administrasi</li>
                        <li class="nav-item">
                            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users*') ? 'active' : '' }}">
                                <i class="bi bi-person-gear"></i>
                                <span>Manajemen Pengguna</span>
                            </a>
                        </li>
                    @endcan
                </ul>

                <div class="border-top p-3 mt-auto d-lg-none">
                    <div class="small fw-semibold text-dark">{{ Auth::user()->nama }}</div>
                    <div class="small text-muted mb-2">{{ Auth::user()->roleLabel() }}</div>
                    <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-secondary w-100">
                        <i class="bi bi-person-circle me-1"></i> Profil Saya
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-grow-1 d-flex flex-column min-vh-100" style="min-width: 0;">
            <!-- Topbar -->
            <header class="bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#siabonSidebar" aria-controls="siabonSidebar" aria-label="Buka menu navigasi">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <span class="fw-bold text-dark text-truncate fs-6">{{ $title ?? 'Dashboard' }}</span>
                </div>

                <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
                    <!-- Lonceng Peringatan Stok -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary position-relative d-inline-flex align-items-center gap-1"
                                type="button"
                                id="alertBellDropdown"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false"
                                aria-label="Daftar peringatan stok">
                            <i class="bi bi-bell"></i>
                            @if($pendingAlertCount > 0)
                                <span class="badge rounded-pill bg-danger tabular-nums">{{ $pendingAlertCount }}</span>
                            @endif
                        </button>

                        <div class="dropdown-menu dropdown-menu-end p-0 border shadow-sm" aria-labelledby="alertBellDropdown" style="width: 340px; max-width: 92vw;">
                            <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                                <span class="fw-bold small text-dark">Peringatan Stok Aktif</span>
                                <span class="badge bg-secondary tabular-nums">{{ $pendingAlertCount }}</span>
                            </div>
                            <div style="max-height: 320px; overflow-y: auto;">
                                @forelse($activeAlerts as $alert)
                                    @php
                                        $alertItemName = $alert->tipe_item === 'bahan_baku'
                                            ? ($alert->rawMaterial->nama_bahan ?? '-')
                                            : ($alert->productVariant->sku ?? '-');
                                        $alertLabel = match($alert->tipe_alert) {
                                            'stok_minimum' => 'Stok Kritis',
                                            'stok_maksimum' => 'Overstock',
                                            'akan_kedaluwarsa' => 'H-30 Kedaluwarsa',
                                            'kedaluwarsa' => 'Kedaluwarsa',
                                            default => $alert->tipe_alert,
                                        };
                                        $alertBadgeClass = in_array($alert->tipe_alert, ['stok_minimum', 'kedaluwarsa'], true)
                                            ? 'text-bg-danger'
                                            : 'text-bg-warning';
                                    @endphp
                                    <div class="p-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="fw-semibold small text-dark">
                                                {{ $alertItemName }}
                                                @if($alert->productionBatch)
                                                    <span class="text-muted fw-normal">({{ $alert->productionBatch->kode_batch }})</span>
                                                @endif
                                            </div>
                                            <span class="badge {{ $alertBadgeClass }}" style="font-size: 0.7rem;">{{ $alertLabel }}</span>
                                        </div>
                                        <div class="small text-muted mb-2 tabular-nums">
                                            @if(in_array($alert->tipe_alert, ['akan_kedaluwarsa', 'kedaluwarsa'], true) && $alert->productionBatch)
                                                Kedaluwarsa: {{ \Carbon\Carbon::parse($alert->productionBatch->tanggal_kedaluwarsa)->translatedFormat('d M Y') }} · Sisa {{ number_format($alert->stok_saat_alert, 0, ',', '.') }} pcs
                                            @else
                                                Stok saat alert: {{ number_format($alert->stok_saat_alert, 2, ',', '.') }}
                                            @endif
                                        </div>
                                        @can('resolve', $alert)
                                            <form method="POST" action="{{ route('stock-alerts.resolve', $alert) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary w-100" data-keep-label="true">
                                                    <i class="bi bi-check2 me-1"></i>Tandai Ditangani
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-muted small">
                                        <i class="bi bi-check-circle d-block fs-4 mb-1 text-success"></i>
                                        Tidak ada peringatan aktif.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <!-- User Identity & Role Badge -->
                    <div class="d-none d-sm-flex align-items-center gap-2 border-start ps-3">
                        <a href="{{ route('profile.edit') }}" class="text-decoration-none text-end">
                            <div class="fw-semibold text-dark small lh-sm">{{ Auth::user()->nama }}</div>
                            <span class="badge text-bg-light border text-secondary" style="font-size: 0.68rem;">
                                {{ Auth::user()->roleLabel() }}
                            </span>
                        </a>
                    </div>

                    <!-- Logout -->
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" title="Keluar" aria-label="Keluar dari sistem" data-keep-label="true">
                            <i class="bi bi-box-arrow-right"></i>
                            <span class="d-none d-md-inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-grow-1 p-3 p-lg-4">
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Periksa kembali input Anda:</div>
                        <ul class="mb-0 small ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="bg-white border-top py-2 px-4 text-center text-muted small">
                SiAbon &copy; {{ date('Y') }} UD. Abon Ibu Karwati — Cianjur, Jawa Barat.
            </footer>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
        @if(session('success'))
            <div class="toast siabon-toast align-items-center text-bg-success border-0" role="status" aria-live="polite" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="toast siabon-toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
                </div>
            </div>
        @endif
    </div>
</body>
</html>
