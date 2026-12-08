<x-app-layout>
    <x-slot name="title">Profil Pengguna</x-slot>

    <div class="mb-4">
        <h2 class="h4 fw-bold text-dark mb-1">Pengaturan Profil Akun</h2>
        <p class="text-muted mb-0">Perbarui informasi identitas akun dan kata sandi Anda.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            @include('profile.partials.update-profile-information-form')
        </div>
        <div class="col-lg-6">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
