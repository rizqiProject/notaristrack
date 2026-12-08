@if($errors->any())
  <div class="error-summary" role="alert" tabindex="-1">
    <strong>Data belum dapat disimpan.</strong>
    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
  </div>
@endif
