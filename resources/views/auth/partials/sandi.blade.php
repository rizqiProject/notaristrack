{{-- Kolom kata sandi dengan ikon mata.
     $id, $nama, $placeholder, $autocomplete; opsional: $minimal, $kekuatan (id meter), $petunjuk (id keterangan), $fokus. --}}
@php($salah = $errors->has($nama))
<div class="lp-sandi">
  <input id="{{ $id }}" name="{{ $nama }}" type="password" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" required
         @isset($minimal) minlength="{{ $minimal }}" @endisset
         @isset($kekuatan) data-la-kekuatan="{{ $kekuatan }}" @endisset
         @if(isset($fokus) && $fokus) autofocus @endif
         aria-describedby="{{ trim(($petunjuk ?? '').' '.($kekuatan ?? '').' '.($salah ? $id.'-error' : '')) }}"
         @if($salah) aria-invalid="true" @endif>
  <button type="button" class="lp-mata" data-la-mata="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi">
    <svg class="lp-mata-tutup" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c5 0 8.5 4.3 9.6 6.2a1.6 1.6 0 0 1 0 1.6 17 17 0 0 1-2.3 3M6.6 6.6A16.6 16.6 0 0 0 2.4 11.2a1.6 1.6 0 0 0 0 1.6C3.5 14.7 7 19 12 19a9.8 9.8 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/><path d="m3 3 18 18"/></svg>
    <svg class="lp-mata-buka" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.4 12.8a1.6 1.6 0 0 1 0-1.6C3.5 9.3 7 5 12 5s8.5 4.3 9.6 6.2a1.6 1.6 0 0 1 0 1.6C20.5 14.7 17 19 12 19s-8.5-4.3-9.6-6.2Z"/><circle cx="12" cy="12" r="3"/></svg>
  </button>
</div>
@isset($kekuatan)
  <div class="la-kekuatan" id="{{ $kekuatan }}" aria-live="polite">
    <span class="la-kekuatan-batang" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
    <span class="la-kekuatan-teks"></span>
  </div>
@endisset
@error($nama)<p class="field-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>@enderror
