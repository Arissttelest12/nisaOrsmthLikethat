<x-app-layout>
    <x-slot name="title">Manajemen Pengguna</x-slot>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="brand-font fw-bold mb-1" style="color: #7A3418;">Manajemen Pengguna</h2>
            <p class="text-muted mb-0">Kelola akun pengguna, peran akses sistem, status aktif, dan pengaturan ulang kata sandi.</p>
        </div>
        <div>
            @can('create', \App\Models\User::class)
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddUser">
                    <span>+ Tambah Pengguna</span>
                </button>
            @endcan
        </div>
    </div>

    <div class="card card-siabon p-3">
        <div class="row g-3 align-items-center mb-3">
            <div class="col-md-10">
                <form method="GET" action="{{ route('users.index') }}" class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau email...">
                    </div>
                    <div class="col-md-3">
                        <select name="role" class="form-select">
                            <option value="">Semua Peran</option>
                            @foreach($roles as $roleKey => $roleLabel)
                                <option value="{{ $roleKey }}" {{ request('role') === $roleKey ? 'selected' : '' }}>{{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="aktif" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="1" {{ request('aktif') === '1' ? 'selected' : '' }}>Aktif</option>
                            <option value="0" {{ request('aktif') === '0' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-secondary">Filter</button>
                        @if(request('q') || request('role') || request()->filled('aktif'))
                            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <x-data-table :empty="$users->isEmpty()" emptyMessage="Belum ada pengguna yang sesuai dengan filter.">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 22%;">Nama</th>
                    <th style="width: 23%;">Email</th>
                    <th style="width: 18%;">Peran</th>
                    <th style="width: 10%;" class="text-center">Status</th>
                    <th style="width: 22%;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $index => $u)
                    <tr>
                        <td>{{ $users->firstItem() + $index }}</td>
                        <td>
                            <strong class="text-dark">{{ $u->nama }}</strong>
                            @if($u->id === Auth::id())
                                <span class="badge bg-info text-dark ms-1">Anda</span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td>
                            <span class="badge bg-secondary">{{ $u->roleLabel() }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $u->aktif ? 'bg-success' : 'bg-danger' }}">
                                {{ $u->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditUser{{ $u->id }}">
                                    Ubah
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalResetPwd{{ $u->id }}">
                                    Reset Sandi
                                </button>
                                @if($u->id !== Auth::id())
                                    <form method="POST" action="{{ route('users.toggle-active', $u) }}" class="d-inline" onsubmit="return confirm('Yakin ingin {{ $u->aktif ? 'menonaktifkan' : 'mengaktifkan' }} akun {{ $u->nama }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $u->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Tidak dapat menonaktifkan akun sendiri">
                                        Aktif
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <!-- Modal Edit User -->
                    <div class="modal fade" id="modalEditUser{{ $u->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('users.update', $u) }}" class="modal-content">
                                @csrf
                                @method('PATCH')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Ubah Pengguna</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Nama Lengkap</label>
                                        <input type="text" name="nama" value="{{ $u->nama }}" class="form-control" required maxlength="100">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Email</label>
                                        <input type="email" name="email" value="{{ $u->email }}" class="form-control" required maxlength="150">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Peran</label>
                                        <select name="role" class="form-select" required>
                                            @foreach($roles as $roleKey => $roleLabel)
                                                <option value="{{ $roleKey }}" {{ $u->role === $roleKey ? 'selected' : '' }}>{{ $roleLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Modal Reset Password -->
                    <div class="modal fade" id="modalResetPwd{{ $u->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('users.reset-password', $u) }}" class="modal-content">
                                @csrf
                                @method('PATCH')
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Atur Ulang Kata Sandi: {{ $u->nama }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Kata Sandi Baru</label>
                                        <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                                        <div class="form-text">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                                        <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-warning">Simpan Kata Sandi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </tbody>

            <x-slot name="footer">
                {{ $users->links() }}
            </x-slot>
        </x-data-table>
    </div>

    <!-- Modal Add User -->
    <div class="modal fade" id="modalAddUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('users.store') }}" class="modal-content">
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" value="{{ old('nama') }}" class="form-control" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Peran <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            @foreach($roles as $roleKey => $roleLabel)
                                <option value="{{ $roleKey }}" {{ old('role') === $roleKey ? 'selected' : '' }}>{{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                        <div class="form-text">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
