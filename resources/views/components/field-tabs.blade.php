@props(['field'])
<nav class="field-tabs" aria-label="Bagian pemantauan lahan">
    @foreach (['petani.fields.show' => 'Ringkasan', 'petani.fields.journal' => 'Jurnal & biaya', 'petani.fields.tasks' => 'Daftar tindakan'] as $route => $label)
        <a href="{{ route($route, $field) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
