@if(session('success'))
    <div class="success-banner flash-banner" role="status"><x-icon name="circlecheck" /><div>{{ session('success') }}</div></div>
@endif
@if($errors->any())
    <div class="error-banner flash-banner" role="alert" tabindex="-1" data-validation-summary>
        <x-icon name="alert" /><div><strong>Periksa kembali isianmu.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    </div>
@endif
