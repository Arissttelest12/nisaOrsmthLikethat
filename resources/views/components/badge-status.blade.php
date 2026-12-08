@props(['status'])

@php
    $statusLower = strtolower(trim((string) $status));
    $config = match($statusLower) {
        // Status Stok
        'aman' => ['bg' => '#EAF3E7', 'text' => '#1e4514', 'border' => '#4E7A3D', 'label' => 'Aman', 'icon' => '✓'],
        'kritis' => ['bg' => '#FDEDEC', 'text' => '#781c13', 'border' => '#B23A2E', 'label' => 'Kritis (Min)', 'icon' => '⚠'],
        'overstock' => ['bg' => '#FEF5E7', 'text' => '#875402', 'border' => '#D99B2B', 'label' => 'Overstock', 'icon' => '▲'],
        'akan_kedaluwarsa' => ['bg' => '#FEF5E7', 'text' => '#92400E', 'border' => '#F59E0B', 'label' => 'H-30 Kedaluwarsa', 'icon' => '⏳'],
        'kedaluwarsa' => ['bg' => '#FEF2F2', 'text' => '#991B1B', 'border' => '#EF4444', 'label' => 'Kedaluwarsa', 'icon' => '✕'],
        
        // Status Order
        'baru' => ['bg' => '#EFF6FF', 'text' => '#1E40AF', 'border' => '#3B82F6', 'label' => 'Baru', 'icon' => '●'],
        'diverifikasi' => ['bg' => '#F5F3FF', 'text' => '#5B21B6', 'border' => '#8B5CF6', 'label' => 'Diverifikasi', 'icon' => '✓'],
        'diproses' => ['bg' => '#FFFBEB', 'text' => '#92400E', 'border' => '#F59E0B', 'label' => 'Diproses', 'icon' => '⚙'],
        'dikirim' => ['bg' => '#E0F2FE', 'text' => '#075985', 'border' => '#0284C7', 'label' => 'Dikirim', 'icon' => '🚚'],
        'selesai' => ['bg' => '#ECFDF5', 'text' => '#065F46', 'border' => '#10B981', 'label' => 'Selesai', 'icon' => '★'],
        'dibatalkan' => ['bg' => '#F3F4F6', 'text' => '#4B5563', 'border' => '#9CA3AF', 'label' => 'Dibatalkan', 'icon' => '✕'],

        // Status QC
        'lolos' => ['bg' => '#ECFDF5', 'text' => '#065F46', 'border' => '#10B981', 'label' => 'Lolos QC', 'icon' => '✓'],
        'ditolak' => ['bg' => '#FEF2F2', 'text' => '#991B1B', 'border' => '#EF4444', 'label' => 'Ditolak QC', 'icon' => '✕'],
        'menunggu' => ['bg' => '#FFFBEB', 'text' => '#92400E', 'border' => '#F59E0B', 'label' => 'Menunggu QC', 'icon' => '⏳'],

        // Status Pengiriman
        'dijadwalkan' => ['bg' => '#F3F4F6', 'text' => '#374151', 'border' => '#9CA3AF', 'label' => 'Dijadwalkan', 'icon' => '📅'],
        'diterima' => ['bg' => '#ECFDF5', 'text' => '#065F46', 'border' => '#10B981', 'label' => 'Diterima', 'icon' => '✓'],
        'gagal' => ['bg' => '#FEF2F2', 'text' => '#991B1B', 'border' => '#EF4444', 'label' => 'Gagal', 'icon' => '✕'],

        default => ['bg' => '#F3F4F6', 'text' => '#374151', 'border' => '#D1D5DB', 'label' => ucfirst($status), 'icon' => '•']
    };
@endphp

<span class="badge d-inline-flex align-items-center gap-1 px-2.5 py-1.5" 
      style="background-color: {{ $config['bg'] }}; color: {{ $config['text'] }}; border: 1px solid {{ $config['border'] }}; font-weight: 600; font-size: 0.8rem; border-radius: 6px;">
    <span>{{ $config['icon'] }}</span>
    <span>{{ $config['label'] }}</span>
</span>
