@props(['item', 'title' => null, 'unit' => 'kg'])

@php
    $displayTitle = $title ?? ($item->nama_bahan ?? ($item->sku . ' (' . $item->ukuran_kemasan . ')'));
    $current = (float) $item->stok_saat_ini;
    $min = (float) $item->stok_minimum;
    $max = (float) $item->stok_maksimum;
    $percent = $max > 0 ? min(100, round(($current / $max) * 100)) : 50;

    $barColor = match($item->status_stok) {
        'kritis' => '#B23A2E',
        'overstock' => '#D99B2B',
        default => '#4E7A3D'
    };
@endphp

<div class="card card-siabon h-100 p-3">
    <div class="d-flex justify-content-between align-items-start mb-2">
        <div>
            <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px; font-weight: 600;">
                {{ $item instanceof \App\Models\RawMaterial ? 'Bahan Baku' : 'Produk Varian' }}
            </h6>
            <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">{{ $displayTitle }}</h5>
        </div>
        <x-badge-status :status="$item->status_stok" />
    </div>

    <div class="my-3">
        <div class="d-flex align-items-baseline gap-2">
            <span class="fs-2 fw-bold" style="color: #2C2523; font-family: 'Fraunces', serif;">
                {{ number_format($current, 2, ',', '.') }}
            </span>
            <span class="text-muted fw-semibold">{{ $unit }}</span>
        </div>
    </div>

    <div class="mt-auto">
        <div class="d-flex justify-content-between text-muted small mb-1" style="font-size: 0.75rem;">
            <span>Min: <strong>{{ number_format($min, 0, ',', '.') }}</strong></span>
            <span>Maks: <strong>{{ number_format($max, 0, ',', '.') }}</strong></span>
        </div>
        <div class="stock-progress">
            <div class="stock-progress-bar" style="width: {{ $percent }}%; background-color: {{ $barColor }};"></div>
        </div>
    </div>
</div>
