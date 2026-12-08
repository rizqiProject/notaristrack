<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    private function klien(): User
    {
        $key = bin2hex(random_bytes(6));

        return User::create([
            'name' => 'Klien uji '.$key,
            'username' => 'lks_'.$key,
            'email' => $key.'@example.test',
            'password' => 'sandi-lama-uji',
            'role' => 'klien',
        ]);
    }

    public function test_tautan_dikirim_ke_email_pemilik_akun_dengan_nama_kantor(): void
    {
        Notification::fake();
        $klien = $this->klien();

        $this->post(route('password.email'), ['email' => $klien->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($klien, ResetPassword::class, function (ResetPassword $notifikasi) use ($klien): bool {
            $pesan = $notifikasi->toMail($klien);

            return $pesan->subject === 'Buat kata sandi baru'
                && str_contains($pesan->actionUrl, '/reset-password/')
                && str_contains($pesan->salutation, config('app.name'));
        });
    }

    public function test_halaman_menampilkan_email_tujuan_secara_tersamar(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'rizqi.uji@gmail.com'])
            ->assertSessionHas('email_dikirim', 'r••••••@gmail.com');

        $this->get(route('password.request'))
            ->assertSee('Tautan sudah dikirim')
            ->assertSee('r••••••@gmail.com')
            ->assertDontSee('rizqi.uji@gmail.com</span>', false);
    }

    public function test_email_tidak_terdaftar_mendapat_pesan_yang_sama(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak-ada@example.test'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_kata_sandi_baru_delapan_karakter_diterima(): void
    {
        $klien = $this->klien();
        $token = Password::createToken($klien);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $klien->email,
            'password' => 'sandiBr8',
            'password_confirmation' => 'sandiBr8',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('sandiBr8', $klien->fresh()->password));
    }

    public function test_kata_sandi_kurang_dari_delapan_karakter_ditolak(): void
    {
        $klien = $this->klien();
        $token = Password::createToken($klien);

        $this->from(route('password.reset', $token))->post(route('password.update'), [
            'token' => $token,
            'email' => $klien->email,
            'password' => 'pendek7',
            'password_confirmation' => 'pendek7',
        ])->assertSessionHasErrors(['password' => 'Kata sandi baru minimal 8 karakter.']);

        $this->assertTrue(Hash::check('sandi-lama-uji', $klien->fresh()->password));
    }

    public function test_tautan_tidak_berlaku_ditolak_dengan_petunjuk(): void
    {
        $klien = $this->klien();

        $this->post(route('password.update'), [
            'token' => 'token-palsu',
            'email' => $klien->email,
            'password' => 'sandiBr8',
            'password_confirmation' => 'sandiBr8',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('sandi-lama-uji', $klien->fresh()->password));
    }
}
