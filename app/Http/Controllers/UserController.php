<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query();

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->aktif === '1');
        }

        $users = $query->orderBy('nama')->paginate(10)->withQueryString();
        $roles = User::ROLES;

        return view('users.index', compact('users', 'roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'aktif' => (bool) ($validated['aktif'] ?? true),
        ]);

        return redirect()->route('users.index')
            ->with('success', "Pengguna [{$validated['nama']}] berhasil ditambahkan.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();

        if ($user->id === $request->user()->id && $validated['role'] !== 'administrator') {
            return back()->with('error', 'Administrator tidak dapat mengubah peran dirinya sendiri.');
        }

        $user->update([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        return redirect()->route('users.index')
            ->with('success', "Data pengguna [{$user->nama}] berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->aktif = ! $user->aktif;
        $user->save();

        $statusText = $user->aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('users.index')
            ->with('success', "Akun pengguna [{$user->nama}] berhasil {$statusText}.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('resetPassword', $user);

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()->route('users.index')
            ->with('success', "Kata sandi pengguna [{$user->nama}] berhasil diatur ulang.");
    }
}
