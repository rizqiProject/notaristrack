<?php

namespace App\Providers;

use App\Support\MenuLayanan;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function ($notifiable, $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
            $menit = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Buat kata sandi baru')
                ->greeting('Halo, '.$notifiable->name.',')
                ->line('Kami menerima permintaan untuk membuat kata sandi baru bagi akun Anda di portal '.config('app.name').'.')
                ->action('Buat kata sandi baru', $url)
                ->line('Tautan ini berlaku selama '.$menit.' menit.')
                ->line('Jika Anda tidak meminta ini, abaikan email ini. Kata sandi Anda tidak berubah.')
                ->salutation('Hormat kami,'.PHP_EOL.config('app.name'));
        });

        View::composer('layouts.publik', function ($view) {
            $view->with('menuKategori', MenuLayanan::kategori())
                ->with('menuBidang', MenuLayanan::jumlahBidang());
        });
    }
}
