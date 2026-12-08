@props(['empty' => false, 'emptyMessage' => 'Belum ada data tersedia.'])

<div class="card card-siabon overflow-hidden">
    <div class="table-responsive table-responsive-sticky">
        <table class="table table-hover align-middle mb-0">
            {{ $slot }}
        </table>
    </div>

    @if($empty)
        <div class="text-center py-5 text-muted">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="mx-auto mb-3 text-secondary opacity-50">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
            </svg>
            <p class="mb-0 fw-medium">{{ $emptyMessage }}</p>
        </div>
    @endif

    @isset($footer)
        <div class="card-footer bg-white border-top px-3 py-2">
            {{ $footer }}
        </div>
    @endisset
</div>
