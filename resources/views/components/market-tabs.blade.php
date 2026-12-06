@props(['commodity' => null, 'region' => null, 'daerah' => null])
<nav class="market-tabs" aria-label="Alat pemantauan harga">
    <a href="{{ route('market.monitor') }}" @if(request()->routeIs('market.monitor')) aria-current="page" @endif>Pantauan harga</a>
    <a href="{{ route('prices.index', array_filter(['komoditas' => $commodity ?? null, 'daerah' => $region ?? $daerah ?? null])) }}" @if(request()->routeIs('prices.index')) aria-current="page" @endif>Grafik dan riwayat</a>
    <a href="{{ route('market.compare') }}" @if(request()->routeIs('market.compare')) aria-current="page" @endif>Bandingkan wilayah</a>
    @can('use-selling-price-calculator')
        <a href="{{ route('calculator.show', array_filter(['komoditas' => $commodity ?? null, 'daerah' => $region ?? $daerah ?? null])) }}" @if(request()->routeIs('calculator.*')) aria-current="page" @endif>Kalkulator usaha tani</a>
    @endcan
</nav>
