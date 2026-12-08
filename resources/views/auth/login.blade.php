<x-guest-layout>
    <x-slot name="title">Masuk ke Sistem</x-slot>

    <h5 class="fw-bold text-dark mb-3 text-center brand-font fs-4">Masuk ke Portal SiAbon</h5>

    <!-- Session Status -->
    @if(session('status'))
        <div class="alert alert-success small mb-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div class="mb-3">
            <label for="email" class="form-label fw-semibold text-dark">Alamat Email Pengguna</label>
            <input id="email" class="form-control form-control-lg @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email', 'admin@siabon.id') }}" required autofocus autocomplete="username">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label for="password" class="form-label fw-semibold text-dark">Kata Sandi</label>
            <input id="password" class="form-control form-control-lg @error('password') is-invalid @enderror" type="password" name="password" value="password" required autocomplete="current-password">
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <!-- Remember Me -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
                <label for="remember_me" class="form-check-label text-muted small">Ingat sesi saya</label>
            </div>
        </div>

        <div class="d-grid mb-4">
            <button type="submit" class="btn btn-primary btn-mobile-touch fw-bold shadow-sm">
                Masuk ke Aplikasi
            </button>
        </div>
    </form>

    <!-- Quick Demo Accounts Switcher for KP Presentation -->
    <div class="border-top pt-3 mt-2">
        <span class="text-muted small fw-bold text-uppercase d-block text-center mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">
            Akses Cepat Demo Akun (Seminar KP):
        </span>
        <div class="d-grid gap-1">
            <button type="button" class="btn btn-sm btn-outline-dark text-start py-1.5 px-2.5" onclick="fillLogin('admin@siabon.id')">
                👑 <strong>Administrator</strong> (admin@siabon.id)
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark text-start py-1.5 px-2.5" onclick="fillLogin('manajer@siabon.id')">
                📊 <strong>Manajer Operasional</strong> (manajer@siabon.id)
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark text-start py-1.5 px-2.5" onclick="fillLogin('gudang@siabon.id')">
                📦 <strong>Admin Gudang</strong> (gudang@siabon.id)
            </button>
            <button type="button" class="btn btn-sm btn-outline-dark text-start py-1.5 px-2.5" onclick="fillLogin('distribusi@siabon.id')">
                🚚 <strong>Staf Distribusi</strong> (distribusi@siabon.id)
            </button>
        </div>
        <small class="text-muted text-center d-block mt-2" style="font-size: 0.72rem;">Kata sandi default semua akun: <code>password</code></small>
    </div>

    <script>
        function fillLogin(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
        }
    </script>
</x-guest-layout>
