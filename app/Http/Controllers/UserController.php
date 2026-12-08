<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role');

        $items = User::query()
            ->when($q !== '', function ($s) use ($q) {
                $s->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%$q%")
                        ->orWhere('username', 'like', "%$q%")
                        ->orWhere('email', 'like', "%$q%");
                });
            })
            ->when(in_array($role, ['notaris', 'staf', 'klien'], true), fn ($s) => $s->where('role', $role))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('kantor.pengguna.index', ['items' => $items, 'q' => $q, 'role' => $role]);
    }

    public function create()
    {
        return view('kantor.pengguna.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        User::create($this->validasi($request));

        return redirect()->route('kantor.pengguna.index')->with('sukses', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('kantor.pengguna.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validasi($request, $user);

        if ($user->id === auth()->id()) {
            unset($data['role']);
            $data['login_aktif'] = true;
        }
        if (! $user->login_aktif && ($data['login_aktif'] ?? false) && empty($data['password'])) {
            throw ValidationException::withMessages(['password' => 'Tetapkan kata sandi awal sebelum mengaktifkan akses portal.']);
        }
        if ($user->isNotaris() && ($data['role'] ?? 'notaris') !== 'notaris' && User::where('role', 'notaris')->count() <= 1) {
            throw ValidationException::withMessages(['role' => 'Kantor harus memiliki setidaknya satu akun Notaris/PPAT.']);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('kantor.pengguna.index')->with('sukses', 'Pengguna berhasil diubah.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('gagal', 'Anda tidak bisa menghapus akun Anda sendiri.');
        }

        if (Berkas::where('klien_id', $user->id)->orWhere('staf_id', $user->id)->exists()) {
            return back()->with('gagal', 'Pengguna ini terkait dengan berkas, tidak bisa dihapus.');
        }

        try {
            $user->delete();
        } catch (QueryException $e) {
            return back()->with('gagal', 'Pengguna tidak bisa dihapus karena masih terkait data lain.');
        }

        return redirect()->route('kantor.pengguna.index')->with('sukses', 'Pengguna berhasil dihapus.');
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash:ascii', 'min:4', 'max:30', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'login_aktif' => ['sometimes', 'boolean'],
            'role' => [($user !== null && $user->id === auth()->id()) ? 'nullable' : 'required', Rule::in(['notaris', 'staf', 'klien'])],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => $user === null ? ['required', 'string', 'min:8'] : ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, strip, dan garis bawah.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.unique' => 'Username sudah dipakai.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'email.unique' => 'Email sudah dipakai.',
            'role.required' => 'Pilih peran.',
            'role.in' => 'Peran tidak valid.',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
    }
}
