<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class AiService
{
    public function tersedia(): bool
    {
        return trim((string) config('ai.gemini_key')) !== '';
    }

    // Samarkan email dan deretan angka panjang (telepon, NIK) sebelum teks dikirim ke API
    public function bersihkan(string $teks): string
    {
        $teks = (string) preg_replace('/[\w.+\-]+@[\w\-]+\.[\w.\-]+/u', '[disamarkan]', $teks);
        $teks = (string) preg_replace('/\+?\d[\d\s\-().]{5,}\d/', '[disamarkan]', $teks);

        return trim($teks);
    }

    public function tanya(string $sistem, string $pertanyaan): ?string
    {
        $hasil = $this->kirim($sistem, $pertanyaan);

        return $hasil['ok'] ? $hasil['teks'] : null;
    }

    // Mengembalikan ['ok' => bool, 'teks' => ?string, 'galat' => ?string]. Tidak pernah melempar error.
    public function kirim(string $sistem, string $pertanyaan, bool $pakaiCache = true): array
    {
        if ($this->tersedia() === false) {
            return ['ok' => false, 'teks' => null, 'galat' => 'GEMINI_API_KEY belum diisi di .env'];
        }

        $sistem .= "\n\n".config('ai.aturan');

        $kunciCache = 'ai:'.md5($sistem.'|'.$pertanyaan);

        if ($pakaiCache) {
            $ada = Cache::get($kunciCache);
            if (is_string($ada) && $ada !== '') {
                return ['ok' => true, 'teks' => $ada, 'galat' => null];
            }
        }

        if (RateLimiter::tooManyAttempts('gemini-global', 5)) {
            return ['ok' => false, 'teks' => null, 'galat' => 'Batas permintaan internal tercapai, coba lagi sebentar'];
        }
        RateLimiter::hit('gemini-global', 60);

        try {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.config('ai.gemini_model').':generateContent';

            $res = Http::withHeaders(['x-goog-api-key' => config('ai.gemini_key')])
                ->timeout(20)
                ->acceptJson()
                ->asJson()
                ->post($url, [
                    'systemInstruction' => ['parts' => [['text' => $sistem]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $pertanyaan]]]],
                    'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 900],
                ]);
        } catch (\Throwable $e) {
            Log::warning('Gemini: koneksi gagal ('.get_class($e).')');

            return ['ok' => false, 'teks' => null, 'galat' => 'Koneksi ke layanan AI gagal'];
        }

        if ($res->failed()) {
            Log::warning('Gemini: HTTP '.$res->status());
            $pesan = (string) $res->json('error.message', '');

            return ['ok' => false, 'teks' => null, 'galat' => 'HTTP '.$res->status().' '.mb_substr($pesan, 0, 200)];
        }

        $teks = trim((string) $res->json('candidates.0.content.parts.0.text', ''));

        if ($teks === '') {
            return ['ok' => false, 'teks' => null, 'galat' => 'Jawaban AI kosong atau diblokir'];
        }

        Cache::put($kunciCache, $teks, now()->addHours(6));

        return ['ok' => true, 'teks' => $teks, 'galat' => null];
    }
}
