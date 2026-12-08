@props(['empty' => false, 'emptyMessage' => 'Belum ada data tersedia.'])

<div class="card card-siabon overflow-hidden">
    <div class="table-responsive table-responsive-sticky">
        <table class="table table-hover align-middle mb-0">
            {{ $slot }}
        </table>
    </div>

    @if($empty)
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
            <p class="mb-0 fw-medium small">{{ $emptyMessage }}</p>
        </div>
    @endif

    @isset($footer)
        <div class="card-footer bg-white border-top px-3 py-2">
            {{ $footer }}
        </div>
    @endisset
</div>
