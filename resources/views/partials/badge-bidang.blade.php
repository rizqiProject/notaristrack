{{-- Label bidang layanan. Parameter: $layanan (Layanan|null). --}}
<span class="record-tag" data-bidang="{{ $layanan?->bidang?->value ?? 'belum' }}">{{ $layanan?->labelBidang() ?? 'Bidang belum ditentukan' }}</span>
