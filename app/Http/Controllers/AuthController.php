<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAKS_PERCOBAAN = 5;

    private const JEDA_DETIK = 60;

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required'],
        ], [
            'login.required' => 'Isi username atau email Anda.',
            'password.required' => 'Isi password Anda.',
        ]);

        $kunci = Str::transliterate(Str::lower($data['login']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PERCOBAAN)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()
                ->withErrors(['login' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.$detik.' detik.'])
                ->onlyInput('login');
        }

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'login_aktif' => true], $request->boolean('ingat'))) {
            RateLimiter::clear($kunci);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($kunci, self::JEDA_DETIK);

        return back()
            ->withErrors(['login' => 'Username/email atau password tidak cocok.'])
            ->onlyInput('login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash:ascii', 'min:4', 'max:30', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'no_telp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Isi nama lengkap Anda.',
            'username.required' => 'Buat username terlebih dahulu.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, strip, dan garis bawah.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.unique' => 'Username sudah dipakai, coba yang lain.',
            'email.required' => 'Isi email Anda.',
            'email.email' => 'Format email belum benar.',
            'email.unique' => 'Email sudah tercatat. Silakan masuk atau hubungi kantor jika belum memiliki akses.',
            'password.required' => 'Buat kata sandi terlebih dahulu.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi dengan isi yang sama.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'no_telp' => $data['no_telp'] ?? null,
            'password' => $data['password'],
            'role' => 'klien',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
