<x-guest-layout>
    <x-slot name="title">Konfirmasi Kata Sandi</x-slot>

    <h2 class="h5 fw-bold text-dark mb-2">Konfirmasi Kata Sandi</h2>
    <p class="text-muted small mb-4">
        Ini adalah area aman aplikasi. Harap konfirmasi kata sandi Anda sebelum melanjutkan.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold text-dark">Kata Sandi</label>
            <input id="password"
                   class="form-control @error('password') is-invalid @enderror"
                   type="password"
                   name="password"
                   required
                   autocomplete="current-password">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary btn-mobile-touch">
                Konfirmasi
            </button>
        </div>
    </form>
</x-guest-layout>
