<select name="bidang" aria-label="Bidang layanan">
  <option value="">Semua bidang</option>
  @foreach (\App\Enums\BidangLayanan::pilihanFilter() as $nilai => $label)
    <option value="{{ $nilai }}" @selected(($bidang ?? '') === $nilai)>{{ $label }}</option>
  @endforeach
</select>
