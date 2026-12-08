@props(['status'])

@php
    $statusLower = strtolower(trim((string) $status));
    $config = match($statusLower) {
        'aman' => ['bg' => '#DCFCE7', 'text' => '#166534', 'border' => '#86EFAC', 'label' => 'Aman', 'icon' => 'bi-check-circle'],
        'kritis' => ['bg' => '#FEE2E2', 'text' => '#991B1B', 'border' => '#FCA5A5', 'label' => 'Kritis', 'icon' => 'bi-exclamation-triangle'],
        'overstock' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'border' => '#FCD34D', 'label' => 'Overstock', 'icon' => 'bi-arrow-up-circle'],
        'akan_kedaluwarsa' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'border' => '#FCD34D', 'label' => 'H-30 Kedaluwarsa', 'icon' => 'bi-hourglass-split'],
        'kedaluwarsa' => ['bg' => '#FEE2E2', 'text' => '#991B1B', 'border' => '#FCA5A5', 'label' => 'Kedaluwarsa', 'icon' => 'bi-x-octagon'],

        'baru' => ['bg' => '#DBEAFE', 'text' => '#1E40AF', 'border' => '#93C5FD', 'label' => 'Baru', 'icon' => 'bi-circle-fill'],
        'diverifikasi' => ['bg' => '#EDE9FE', 'text' => '#5B21B6', 'border' => '#C4B5FD', 'label' => 'Diverifikasi', 'icon' => 'bi-check2-circle'],
        'diproses' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'border' => '#FCD34D', 'label' => 'Diproses', 'icon' => 'bi-gear'],
        'dikirim' => ['bg' => '#E0F2FE', 'text' => '#075985', 'border' => '#7DD3FC', 'label' => 'Dikirim', 'icon' => 'bi-truck'],
        'selesai' => ['bg' => '#DCFCE7', 'text' => '#166534', 'border' => '#86EFAC', 'label' => 'Selesai', 'icon' => 'bi-check-all'],
        'dibatalkan' => ['bg' => '#F1F5F9', 'text' => '#475569', 'border' => '#CBD5E1', 'label' => 'Dibatalkan', 'icon' => 'bi-x-circle'],

        'lolos' => ['bg' => '#DCFCE7', 'text' => '#166534', 'border' => '#86EFAC', 'label' => 'Lolos QC', 'icon' => 'bi-check-circle'],
        'ditolak' => ['bg' => '#FEE2E2', 'text' => '#991B1B', 'border' => '#FCA5A5', 'label' => 'Ditolak QC', 'icon' => 'bi-x-circle'],
        'menunggu' => ['bg' => '#FEF3C7', 'text' => '#92400E', 'border' => '#FCD34D', 'label' => 'Menunggu QC', 'icon' => 'bi-clock'],

        'dijadwalkan' => ['bg' => '#F1F5F9', 'text' => '#334155', 'border' => '#CBD5E1', 'label' => 'Dijadwalkan', 'icon' => 'bi-calendar-event'],
        'diterima' => ['bg' => '#DCFCE7', 'text' => '#166534', 'border' => '#86EFAC', 'label' => 'Diterima', 'icon' => 'bi-check-circle'],
        'gagal' => ['bg' => '#FEE2E2', 'text' => '#991B1B', 'border' => '#FCA5A5', 'label' => 'Gagal', 'icon' => 'bi-x-circle'],

        default => ['bg' => '#F1F5F9', 'text' => '#334155', 'border' => '#CBD5E1', 'label' => ucfirst($status), 'icon' => 'bi-dot']
    };
@endphp

<span class="badge d-inline-flex align-items-center gap-1 px-2 py-1"
      style="background-color: {{ $config['bg'] }}; color: {{ $config['text'] }}; border: 1px solid {{ $config['border'] }}; font-weight: 600; font-size: 0.75rem; border-radius: 6px;">
    <i class="bi {{ $config['icon'] }}"></i>
    <span>{{ $config['label'] }}</span>
</span>
