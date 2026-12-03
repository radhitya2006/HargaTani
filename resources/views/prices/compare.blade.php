@php($rupiah = fn ($price) => $price === null ? '—' : 'Rp'.number_format($price, 0, ',', '.'))
<x-layouts::browse title="Bandingkan Harga Wilayah">
    <div class="ht-wrap monitor-page">
        <x-ui.page-heading title="Bandingkan harga wilayah" description="Bandingkan komoditas yang sama pada tanggal pengamatan yang sama. Data kosong tetap ditampilkan apa adanya." />
        <x-market-tabs />
        <form action="{{ route('market.compare') }}" method="GET" class="monitor-compare-filters">
            <label>Tanggal pengamatan<input type="date" name="tanggal" value="{{ $tanggal }}" max="{{ now('Asia/Makassar')->toDateString() }}" required></label>
            <button class="ht-button ht-primary" type="submit">Bandingkan</button>
            <p>Tanggal awal memakai pengamatan terbaru yang tersedia di wilayah pantauan. Setiap sel adalah harga eceran dalam Rp/kg.</p>
        </form>
        <div class="monitor-board monitor-table-scroll" tabindex="0" role="region" aria-label="Perbandingan harga per wilayah, geser mendatar pada layar kecil">
            <table class="monitor-table monitor-comparison">
                <caption class="sr-only">Perbandingan harga pada {{ $tanggal }}. Nilai terendah ditandai di antara wilayah yang mempunyai data.</caption>
                <thead><tr><th scope="col">Komoditas</th>@foreach($regions as $item)<th scope="col">{{ $item['name'] }}</th>@endforeach<th scope="col">Cakupan</th></tr></thead>
                <tbody>@foreach($rows as $row)<tr>
                    <th scope="row"><span class="monitor-commodity"><img src="{{ asset('images/remake/'.$row['image']) }}" alt="" width="44" height="44" loading="lazy"><span>{{ $row['name'] }}</span></span></th>
                    @foreach($regions as $key => $item)
                        @php($price = $row['prices'][$key] ?? null)
                        <td @if($price !== null && $price === $row['minimum'] && $row['coverage'] > 1) class="monitor-lowest" @endif>
                            @if($price !== null)<a class="ht-link" href="{{ route('prices.index', ['komoditas' => $row['commodity'], 'daerah' => $key]) }}">{{ $rupiah($price) }}</a>@if($price === $row['minimum'] && $row['coverage'] > 1)<small>Terendah dari data tersedia</small>@endif
                            @else<span class="text-ink-muted">Belum tersedia</span>@endif
                        </td>
                    @endforeach
                    <td>{{ $row['coverage'] }}/{{ count($regions) }} wilayah</td>
                </tr>@endforeach</tbody>
            </table>
        </div>
        <p class="monitor-help">Sumber <a class="ht-link underline" href="{{ $sourceUrl }}">PIHPS Bank Indonesia</a>. Harga tertinggi atau terendah hanya berlaku untuk data yang tersedia pada tanggal ini. Perbandingan harga belum memperhitungkan ongkos transportasi, mutu, atau biaya penjualan.</p>
        @can('use-selling-price-calculator')<a class="ht-button ht-primary justify-self-start" href="{{ route('calculator.show') }}">Hitung biaya dan harga jual <flux:icon.arrow-right class="size-4" /></a>@endcan
        @include('home.market-chat', ['chatCommodity' => 'all', 'chatPeriod' => 14])
    </div>
</x-layouts::browse>
