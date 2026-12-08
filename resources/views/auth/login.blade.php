<x-guest-layout>
    <x-slot name="title">Masuk ke Sistem</x-slot>

    <div class="mb-4">
        <h2 class="h4 fw-bold text-dark mb-1">Masuk ke Portal SiAbon</h2>
        <p class="text-muted small mb-0">Gunakan akun resmi yang terdaftar pada sistem.</p>
    </div>

    @if(session('status'))
        <div class="alert alert-success small mb-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold text-dark">Alamat Email</label>
            <input id="email"
                   class="form-control @error('email') is-invalid @enderror"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   placeholder="nama@siabon.id"
                   required
                   autofocus
                   autocomplete="username">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-semibold text-dark">Kata Sandi</label>
            <input id="password"
                   class="form-control @error('password') is-invalid @enderror"
                   type="password"
                   name="password"
                   value=""
                   required
                   autocomplete="current-password">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4 form-check">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label for="remember_me" class="form-check-label text-muted small">Ingat sesi saya</label>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary btn-mobile-touch">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Aplikasi
            </button>
        </div>
    </form>
</x-guest-layout>
