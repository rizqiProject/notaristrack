<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class LupaPasswordController extends Controller
{
    public function formMinta()
    {
        return view('auth.lupa-password');
    }

    public function kirimLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Hasil sengaja tidak dibedakan, supaya orang luar tidak bisa menebak email mana yang terdaftar
        Password::sendResetLink($request->only('email'));

        return back()
            ->with('status', 'Jika email terdaftar, tautan untuk membuat kata sandi baru sudah dikirim. Periksa kotak masuk dan folder spam.')
            ->with('email_dikirim', $this->samarkanEmail($request->string('email')->toString()))
            ->with('email_tujuan', $request->string('email')->toString());
    }

    /**
     * Menampilkan email yang diketik pengguna secara tersamar, misalnya r•••••@gmail.com.
     */
    private function samarkanEmail(string $email): string
    {
        [$nama, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return Str::substr($nama, 0, 1).str_repeat('•', max(3, min(6, Str::length($nama) - 1))).'@'.$domain;
    }

    public function formReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function simpan(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Ulangi kata sandi baru dengan isi yang sama.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();
                // Keluarkan semua sesi lama akun ini
                DB::table('sessions')->where('user_id', $user->id)->delete();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan tidak berlaku atau sudah kedaluwarsa. Minta tautan baru dari halaman Lupa kata sandi.']);
    }
}
