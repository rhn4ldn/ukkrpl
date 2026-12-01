<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create($data);
        ActivityLog::record('CREATE', 'Pengguna', "Menambah pengguna {$user->name} ({$user->role})");

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user) + [
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === auth()->id() && $data['role'] !== User::ROLE_ADMIN) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // Password kosong = tidak diganti.
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        ActivityLog::record('UPDATE', 'Pengguna', "Mengubah pengguna {$user->name}");

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->loans()->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat peminjaman dan tidak dapat dihapus.');
        }

        $user->delete();
        ActivityLog::record('DELETE', 'Pengguna', "Menghapus pengguna {$user->name}");

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
