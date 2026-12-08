<div class="card card-siabon p-4 h-100">
    <h5 class="fw-bold text-dark mb-1">Ubah Kata Sandi</h5>
    <p class="text-muted small mb-4">Gunakan kata sandi minimal 8 karakter dengan kombinasi huruf dan angka.</p>

    @if(session('status') === 'password-updated')
        <div class="alert alert-success small py-2 mb-3">
            <i class="bi bi-check-circle me-1"></i>Kata sandi berhasil diperbarui.
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label fw-semibold">Kata Sandi Saat Ini</label>
            <input id="update_password_current_password"
                   name="current_password"
                   type="password"
                   class="form-control @if($errors->updatePassword->has('current_password')) is-invalid @endif"
                   autocomplete="current-password">
            @if($errors->updatePassword->has('current_password'))
                <div class="invalid-feedback">{{ $errors->updatePassword->first('current_password') }}</div>
            @endif
        </div>

        <div class="mb-3">
            <label for="update_password_password" class="form-label fw-semibold">Kata Sandi Baru</label>
            <input id="update_password_password"
                   name="password"
                   type="password"
                   class="form-control @if($errors->updatePassword->has('password')) is-invalid @endif"
                   autocomplete="new-password">
            @if($errors->updatePassword->has('password'))
                <div class="invalid-feedback">{{ $errors->updatePassword->first('password') }}</div>
            @endif
        </div>

        <div class="mb-4">
            <label for="update_password_password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
            <input id="update_password_password_confirmation"
                   name="password_confirmation"
                   type="password"
                   class="form-control @if($errors->updatePassword->has('password_confirmation')) is-invalid @endif"
                   autocomplete="new-password">
            @if($errors->updatePassword->has('password_confirmation'))
                <div class="invalid-feedback">{{ $errors->updatePassword->first('password_confirmation') }}</div>
            @endif
        </div>

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-key me-1"></i>Simpan Kata Sandi
        </button>
    </form>
</div>
