<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Masuk Sistem' }} — SiAbon UD. Abon Ibu Karwati</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="min-vh-100 d-flex flex-column">
    <div class="container-fluid flex-grow-1 d-flex p-0">
        <div class="row g-0 flex-grow-1 w-100">
            <!-- Left Identity Panel -->
            <div class="col-lg-6 siabon-login-brand d-flex flex-column justify-content-between p-4 p-lg-5">
                <div>
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded bg-white text-dark fw-bold mb-4">
                        <i class="bi bi-box-seam-fill text-primary"></i>
                        <span>SiAbon</span>
                    </div>
                    <h1 class="h2 fw-bold text-white mb-2">UD. Abon Ibu Karwati</h1>
                    <p class="mb-0 opacity-75">Cianjur, Jawa Barat — Sejak 1991</p>
                </div>

                <div class="my-4 my-lg-0">
                    <h2 class="h4 fw-bold text-white mb-3">Sistem Informasi Manajemen Produksi, Stok &amp; Distribusi</h2>
                    <ul class="list-unstyled small mb-0 opacity-90 d-grid gap-2">
                        <li><i class="bi bi-check2-circle me-2"></i>Pengawasan bahan baku &amp; buku besar mutasi terintegrasi</li>
                        <li><i class="bi bi-check2-circle me-2"></i>Pelacakan batch produksi, QC, dan kedaluwarsa FEFO</li>
                        <li><i class="bi bi-check2-circle me-2"></i>Pengelolaan pesanan pelanggan &amp; cetak surat jalan</li>
                    </ul>
                </div>

                <div class="small opacity-75 d-none d-lg-block">
                    &copy; {{ date('Y') }} UD. Abon Ibu Karwati. Akses terbatas untuk personel internal.
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 p-lg-5 bg-light">
                <div class="w-100" style="max-width: 420px;">
                    <div class="card card-siabon p-4 p-md-5">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
