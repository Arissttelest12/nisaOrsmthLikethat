@props(['item', 'title' => null, 'unit' => 'kg'])

@php
    $displayTitle = $title ?? ($item->nama_bahan ?? ($item->sku . ' (' . $item->ukuran_kemasan . ')'));
    $current = (float) $item->stok_saat_ini;
    $min = (float) $item->stok_minimum;
    $max = (float) $item->stok_maksimum;
    $percent = $max > 0 ? min(100, round(($current / $max) * 100)) : 50;

    $barColor = match($item->status_stok) {
        'kritis' => '#991B1B',
        'overstock' => '#B45309',
        default => '#166534'
    };
@endphp

<div class="card card-siabon h-100 p-3">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div class="min-w-0">
            <div class="text-muted text-uppercase mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em; font-weight: 700;">
                {{ $item instanceof \App\Models\RawMaterial ? 'Bahan Baku' : 'Produk Varian' }}
            </div>
            <h5 class="fw-bold mb-0 text-dark fs-6 text-truncate">{{ $displayTitle }}</h5>
        </div>
        <x-badge-status :status="$item->status_stok" />
    </div>

    <div class="my-3">
        <div class="d-flex align-items-baseline gap-2">
            <span class="fs-3 fw-bold text-dark tabular-nums">
                {{ number_format($current, 2, ',', '.') }}
            </span>
            <span class="text-muted fw-semibold small">{{ $unit }}</span>
        </div>
    </div>

    <div class="mt-auto">
        <div class="d-flex justify-content-between text-muted small mb-1 tabular-nums" style="font-size: 0.75rem;">
            <span>Min: <strong>{{ number_format($min, 0, ',', '.') }}</strong></span>
            <span>Maks: <strong>{{ number_format($max, 0, ',', '.') }}</strong></span>
        </div>
        <div class="stock-progress">
            <div class="stock-progress-bar" style="width: {{ $percent }}%; background-color: {{ $barColor }};"></div>
        </div>
    </div>
</div>
