@php($rupiah = fn ($price) => $price === null ? '—' : 'Rp'.number_format($price, 0, ',', '.'))
<x-layouts::browse title="Pantauan Harga">
    <div class="ht-wrap monitor-page">
        <x-ui.page-heading title="Pantauan harga" description="Referensi harga eceran pertanian Bali, beserta perubahan dan tanggal pengamatan.">
            <x-slot:actions><a class="ht-button" href="#tanya-harga-pasar"><flux:icon.chat-bubble-left-right class="size-4" /> Tanya harga</a><a class="ht-button" href="{{ route('market.export', ['daerah' => $daerah, 'tanggal' => $tanggal]) }}"><flux:icon.arrow-down-tray class="size-4" /> Ekspor CSV</a></x-slot:actions>
        </x-ui.page-heading>
        <x-market-tabs :$daerah />
        <form method="GET" class="monitor-filters" action="{{ route('market.monitor') }}">
            <x-market-select name="daerah" label="Wilayah pantauan" :options="array_map(fn ($item) => $item['name'], $regions)" :value="$daerah" hint="Wilayah yang tersedia pada sumber PIHPS" />
            <label>Cari komoditas<input type="search" name="cari" value="{{ request()->string('cari') }}" placeholder="Beras, cabai, bawang…" maxlength="100"></label>
            <details class="monitor-advanced" @if($tanggal !== now('Asia/Makassar')->toDateString() || request('urut', 'nama') !== 'nama') open @endif><summary>Tanggal dan urutan</summary><div class="monitor-advanced-fields"><label>Pengamatan hingga<input type="date" name="tanggal" value="{{ $tanggal }}" max="{{ now('Asia/Makassar')->toDateString() }}"></label><label>Urutkan<select name="urut">@foreach(['nama' => 'Nama komoditas', 'naik' => 'Kenaikan terbesar', 'turun' => 'Penurunan terbesar', 'harga' => 'Harga tertinggi'] as $key => $label)<option value="{{ $key }}" @selected(request('urut', 'nama') === $key)>{{ $label }}</option>@endforeach</select></label></div></details>
            <button class="ht-button ht-primary" type="submit">Terapkan</button>
            <label class="monitor-favorite-filter"><input type="checkbox" name="favorit" value="1" @checked(request()->boolean('favorit')) @guest disabled @endguest data-favorite-filter> Hanya favorit saya</label>
        </form>
        <div class="monitor-attribution">
            <p><a class="ht-link underline" href="{{ $sourceUrl }}">PIHPS Bank Indonesia</a> · Harga eceran pasar tradisional · Rp/kg.</p>
            <p>Pemeriksaan berhasil terakhir: {{ $lastSync ? \Carbon\CarbonImmutable::parse($lastSync)->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i').' WITA' : 'belum tercatat' }}.</p>
            @if($tanggal < now('Asia/Makassar')->toDateString())<p>Tampilan historis hingga {{ $tanggal }}. Status pengamatan mengikuti tanggal yang dipilih.</p>@endif
            <details class="monitor-source-details"><summary>Memahami tanggal, sumber, dan favorit</summary><p>Tanggal harga adalah tanggal pengamatan, bukan waktu pengambilan data. Libur atau keterlambatan sumber dapat memengaruhi ketersediaan.</p><p>Ekspor CSV memuat seluruh komoditas untuk wilayah dan batas tanggal yang dipilih.</p>@guest<p>Favorit disimpan di perangkat ini. <a href="{{ route('login') }}" class="ht-link underline">Masuk</a> untuk menyimpan favorit di akun.</p>@endguest</details>
        </div>
        @if(session('status'))<p class="monitor-notice" role="status">{{ session('status') }}</p>@endif
        <div data-monitor-board data-region="{{ $daerah }}" data-authenticated="{{ auth()->check() ? 'true' : 'false' }}" class="monitor-board">
            <div class="monitor-table-scroll" tabindex="0" role="region" aria-label="Tabel pantauan harga, geser mendatar pada layar kecil">
                <table class="monitor-table">
                    <caption class="sr-only">Harga eceran {{ $regions[$daerah]['name'] }}, pengamatan hingga {{ $tanggal }}. Perubahan dibandingkan pengamatan sebelumnya yang tersedia.</caption>
                    <thead><tr><th scope="col">Komoditas</th><th scope="col">Harga terakhir</th><th scope="col">Perubahan</th><th scope="col">Tanggal pengamatan</th><th scope="col">Ketersediaan</th><th scope="col"><span class="sr-only">Favorit</span></th></tr></thead>
                    <tbody>
                        @foreach($rows as $row)
                            @php($favorite = in_array($row['commodity'], $favorites, true))
                            <tr data-commodity-row="{{ $row['commodity'] }}" data-favorite="{{ $favorite ? 'true' : 'false' }}">
                                <th scope="row"><a href="{{ route('prices.index', ['komoditas' => $row['commodity'], 'daerah' => $daerah]) }}" class="monitor-commodity"><img src="{{ asset('images/remake/'.$row['image']) }}" alt="" width="48" height="48" loading="lazy"><span>{{ $row['name'] }}<small>Lihat grafik <span aria-hidden="true">→</span></small></span></a></th>
                                <td class="monitor-price">{{ $rupiah($row['price']) }}@if($row['price'] !== null)<small>/kg</small>@endif</td>
                                <td>@if($row['change'] === null)<span class="text-ink-muted">Belum ada pembanding</span>@else<span class="monitor-change">{{ $row['change'] === 0 ? 'Tetap' : ($row['change'] > 0 ? 'Naik ' : 'Turun ').$rupiah(abs($row['change'])) }}</span><small>{{ number_format(abs($row['percent']), 2, ',', '.') }}% · dibanding {{ \Carbon\CarbonImmutable::parse($row['previous_on'])->translatedFormat('j M') }}</small>@endif</td>
                                <td>@if($row['observed_on'])<time datetime="{{ $row['observed_on'] }}">{{ \Carbon\CarbonImmutable::parse($row['observed_on'])->translatedFormat('j M Y') }}</time>@else — @endif</td>
                                <td><span class="monitor-status" data-state="{{ $row['status']['code'] }}">{{ $row['status']['label'] }}</span></td>
                                <td>@auth<form action="{{ route('market.favorite') }}" method="POST" data-favorite-form>@csrf<input type="hidden" name="commodity" value="{{ $row['commodity'] }}"><input type="hidden" name="region" value="{{ $daerah }}"><input type="hidden" name="favorite" value="{{ $favorite ? '0' : '1' }}">@endauth
                                    <button class="monitor-favorite" type="{{ auth()->check() ? 'submit' : 'button' }}" data-favorite-button @guest hidden @endguest aria-pressed="{{ $favorite ? 'true' : 'false' }}" aria-label="Favorit {{ $row['name'] }}"><flux:icon.star class="size-5" /></button>
                                @auth</form>@endauth</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="monitor-notice" data-favorites-empty @if(count($rows)) hidden @endif role="status">Belum ada komoditas yang cocok. Ubah pencarian atau pilihan favorit.</p>
            <p class="monitor-help" data-monitor-status role="status"></p>
            @guest<noscript><p class="monitor-notice">Favorit perangkat membutuhkan JavaScript. Harga dan ekspor tetap tersedia.</p></noscript>@endguest
        </div>
        <p class="monitor-help">Harga eceran merupakan acuan pasar, berbeda dari harga jual petani. “Tetap” membandingkan dua pengamatan asli; tanggal tanpa pengamatan tidak dihitung sebagai perubahan baru.</p>
        @include('home.market-chat', ['chatCommodity' => 'all', 'chatRegion' => $daerah, 'chatPeriod' => 14])
    </div>
</x-layouts::browse>
