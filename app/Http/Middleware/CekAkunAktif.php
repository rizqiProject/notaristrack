<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CekAkunAktif
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->login_aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('gagal', 'Akses akun belum aktif. Silakan hubungi kantor.');
        }

        return $next($request);
    }
}
