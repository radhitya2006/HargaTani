@use('App\Support\MarketPriceEstimate')

@php
    $name = $commodities[$commodity]['name'];
    $formatPrice = fn (int $amount) => 'Rp'.number_format($amount, 0, ',', '.');
    $pricesByDate = [];
    foreach ($observations as $observation) {
        $pricesByDate[$observation['date']->toDateString()] = $observation['price'];
    }
    $series = [];
    for ($date = $latest ? $latest['date']->subDays($days - 1) : null; $date !== null && $date <= $latest['date']; $date = $date->addDay()) {
        $series[] = ['date' => $date->translatedFormat('j M'), 'price' => $pricesByDate[$date->toDateString()] ?? null];
    }
@endphp

<x-layouts::browse title="Harga Pasar">
    <div class="ht-wrap market-page">
        <header class="market-header">
            <div class="market-title">
                <span class="ht-icon"><flux:icon.chart-bar /></span>
                <div>
                    <h1>Harga Pasar</h1>
                    <p>Harga eceran pasar tradisional Bali</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="market-demo" href="{{ $sourceUrl }}"><span aria-hidden="true"></span> PIHPS Bank Indonesia</a>
                <a class="ht-button" href="#tanya-harga-pasar">
                    <flux:icon.chat-bubble-left-right class="size-4" /> Tanya Harga Pasar
                </a>
                @can('use-selling-price-calculator')
                    <a class="ht-button" href="{{ route('calculator.show', ['komoditas' => $commodity] + ($region === 'bali' ? [] : ['daerah' => $region])) }}"><flux:icon.calculator class="size-4" /> Hitung harga jual</a>
                @endcan
            </div>
        </header>
        <x-market-tabs :$commodity :$region />

        @if ($isStale)
            <p class="market-note" role="status">Data terakhir berusia lebih dari tujuh hari kalender.</p>
        @elseif ($dataStatus['code'] !== 'current')
            <p class="market-note" role="status">{{ $dataStatus['label'] }}. Tanggal pengamatan tersedia pada ringkasan harga.</p>
        @endif

        <form action="{{ route('prices.index') }}" method="GET" class="ht-card market-filters" aria-label="Filter harga pasar">
            <x-market-select name="komoditas" label="Komoditas" :options="array_map(fn ($item) => $item['name'], $commodities)" :images="array_map(fn ($item) => asset('images/remake/'.$item['image']), $commodities)" :value="$commodity" searchable />
            <x-market-select name="daerah" label="Daerah" :options="array_map(fn ($area) => $area['name'], $regions)" :value="$region" hint="Wilayah pantauan PIHPS" />
            <x-market-select name="periode" label="Periode" :options="array_combine($periods, array_map(fn ($period) => $period.' hari', $periods))" :value="$days" />
            <button class="ht-button ht-primary market-filter-submit" type="submit"><flux:icon.adjustments-horizontal class="size-4" /> Terapkan filter</button>
            <p class="market-filter-note">{{ count($commodities) }} komoditas &amp; varian · Harga per kg</p>
        </form>

        <section class="market-commodity-heading" aria-labelledby="market-commodity-title">
            <img src="{{ asset('images/remake/'.$commodities[$commodity]['image']) }}" alt="Ilustrasi {{ strtolower($name) }}" width="160" height="120">
            <div>
                <h2 id="market-commodity-title">{{ $name }}</h2>
                <p>Referensi harga eceran {{ $regions[$region]['name'] }} per kilogram. Harga jual petani dapat berbeda.</p>
            </div>
        </section>

        @if ($latest === null)
            <section class="ht-card market-history" role="status">
                <h2>Belum ada harga untuk {{ $name }} di {{ $regions[$region]['name'] }}</h2>
                <p>Harga akan tampil setelah pengamatan PIHPS tersedia. Anda dapat memilih komoditas lain.</p>
                @if ($region !== 'bali')
                    <a class="ht-link" href="{{ route('prices.index', ['komoditas' => $commodity, 'periode' => $days]) }}">Lihat harga Provinsi Bali</a>
                @endif
            </section>
        @else
        <h2 class="text-lg font-semibold">{{ $name }} · {{ $regions[$region]['name'] }}</h2>
        <dl class="market-summary" aria-label="Ringkasan harga {{ $name }}">
            <div class="ht-card">
                <dt>Harga terakhir</dt>
                <dd>{{ $formatPrice($latest['price']) }} <small>/kg</small></dd>
                <dd class="market-note"><time datetime="{{ $latest['date']->toDateString() }}">{{ $latest['date']->translatedFormat('j F Y') }}</time></dd>
            </div>
            <div class="ht-card">
                <dt>Perubahan harga</dt>
                <dd class="market-change {{ $change > 0 ? 'market-rise' : '' }}">
                    {{ $change === null ? 'Belum tersedia' : ($change === 0 ? 'Stabil' : ($change > 0 ? 'Naik ' : 'Turun ').$formatPrice(abs($change))) }}
                </dd>
                @if ($previous)
                    <dd class="market-note">Dibanding {{ $previous['date']->translatedFormat('j F Y') }} ({{ $formatPrice($previous['price']) }}/kg)</dd>
                @else
                    <dd class="market-note">Belum ada pengamatan pembanding pada periode ini.</dd>
                @endif
            </div>
            <div class="ht-card">
                <dt>Rentang harga {{ $days }} hari</dt>
                <dd>{{ $formatPrice($minimum) }}–{{ $formatPrice($maximum) }}</dd>
                <dd class="market-note">Terendah hingga tertinggi per kg</dd>
            </div>
        </dl>
        @endif

        @if ($latest !== null)
        <section class="ht-card market-history" aria-labelledby="market-history-title">
            <header class="market-history-heading">
                <div>
                    <h2 id="market-history-title">Tren harga {{ $name }} · {{ $regions[$region]['name'] }}</h2>
                    <p>{{ $latest['date']->subDays($days - 1)->translatedFormat('j F Y') }} – {{ $latest['date']->translatedFormat('j F Y') }}</p>
                </div>
                <span class="market-unit">Rp/kg</span>
            </header>

            <div class="market-chart">
                <canvas data-market-chart='@json($series)' role="img" aria-labelledby="market-history-title" aria-describedby="market-history-source">
                    Harga per tanggal tersedia pada tabel riwayat di bawah.
                </canvas>
                <p id="market-chart-fallback" hidden>Grafik tidak dapat dimuat. Buka tabel riwayat untuk melihat harga per tanggal.</p>
                <noscript><p>Aktifkan JavaScript untuk menampilkan grafik. Harga per tanggal tersedia pada tabel riwayat.</p></noscript>
            </div>
            <div class="market-chart-key" aria-label="Keterangan grafik">
                <span class="market-chart-observed">Pengamatan PIHPS</span>
                <span class="market-chart-carried">Harga terakhir diteruskan</span>
            </div>
            <p id="market-history-source" class="market-note">
                Sumber <a href="{{ $sourceUrl }}" class="ht-link">PIHPS Bank Indonesia</a> · {{ count($observations) }} pengamatan. Garis putus-putus meneruskan harga terakhir pada tanggal tanpa pengamatan, bukan data harga baru.
            </p>

            <details class="market-table">
                <summary>Lihat tabel riwayat harga</summary>
                <div class="market-table-scroll">
                    <table aria-label="Riwayat harga {{ $name }}">
                        <thead><tr><th scope="col">Tanggal pengamatan</th><th scope="col">Harga per kg</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse($observations) as $observation)
                                <tr>
                                    <td><time datetime="{{ $observation['date']->toDateString() }}">{{ $observation['date']->translatedFormat('j F Y') }}</time></td>
                                    <td>{{ $formatPrice($observation['price']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>
        @endif

        <section class="ht-card market-history space-y-2" aria-labelledby="market-estimate-title">
            <h2 id="market-estimate-title" class="font-semibold">Rata-rata 7 pengamatan terakhir</h2>
            @if ($estimate->pricePerKg !== null)
                <p class="text-2xl font-bold text-estimate tabular-nums">{{ $formatPrice($estimate->pricePerKg) }} <small class="text-sm font-medium">/kg</small></p>
                <p class="market-note">Rata-rata {{ MarketPriceEstimate::OBSERVATIONS }} pengamatan PIHPS terbaru dalam {{ MarketPriceEstimate::WINDOW_DAYS }} hari kalender terakhir.</p>
            @elseif ($estimate->isStale)
                <p class="text-sm text-warning">Data belum mutakhir. Pengamatan terakhir berusia lebih dari {{ MarketPriceEstimate::MAX_AGE_DAYS }} hari kalender.</p>
            @else
                <p class="market-note">Data belum cukup. Tersedia {{ $estimate->observationCount }} dari {{ MarketPriceEstimate::OBSERVATIONS }} pengamatan yang dibutuhkan dalam {{ MarketPriceEstimate::WINDOW_DAYS }} hari kalender terakhir.</p>
            @endif
            @if ($estimate->referenceDate !== null)
                <p class="market-note">Tanggal acuan <time datetime="{{ $estimate->referenceDate->toDateString() }}">{{ $estimate->referenceDate->translatedFormat('j F Y') }}</time></p>
            @endif
        </section>

        @if ($aiTrend)
            <section class="ht-card market-history space-y-3" aria-labelledby="ai-trend-title">
                <h2 id="ai-trend-title" class="text-lg font-semibold">Ringkasan tren {{ $days }} hari terakhir</h2>
                <p class="text-sm text-ink-muted">
                    <time datetime="{{ $aiTrend['start'] }}">{{ \Carbon\CarbonImmutable::parse($aiTrend['start'])->translatedFormat('j F Y') }}</time>
                    –
                    <time datetime="{{ $aiTrend['end'] }}">{{ \Carbon\CarbonImmutable::parse($aiTrend['end'])->translatedFormat('j F Y') }}</time>
                    · {{ $aiTrend['count'] }} pengamatan · <a href="{{ $aiTrend['source_url'] }}" class="ht-link underline">PIHPS Bank Indonesia</a>
                </p>
                @if ($aiTrend['count'] < 2)
                    <p class="text-sm text-ink-muted" role="status">Data belum cukup untuk membuat ringkasan.</p>
                    @if ($aiTrend['average'] !== null)
                        <p class="text-sm">Harga pengamatan yang tersedia <strong>{{ $formatPrice($aiTrend['average']) }}/kg</strong>.</p>
                    @endif
                @else
                    <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                        <div><dt class="text-ink-muted">Rata-rata</dt><dd class="font-semibold">{{ $formatPrice($aiTrend['average']) }}/kg</dd></div>
                        <div><dt class="text-ink-muted">Terendah</dt><dd class="font-semibold">{{ $formatPrice($aiTrend['minimum']) }}/kg</dd></div>
                        <div><dt class="text-ink-muted">Tertinggi</dt><dd class="font-semibold">{{ $formatPrice($aiTrend['maximum']) }}/kg</dd></div>
                        <div>
                            <dt class="text-ink-muted">Perubahan</dt>
                            <dd class="font-semibold">
                                {{ $aiTrend['change'] === 0 ? 'Stabil' : ($aiTrend['change'] > 0 ? 'Naik ' : 'Turun ').$formatPrice(abs($aiTrend['change'])).'/kg' }}
                            </dd>
                        </div>
                    </dl>
                @endif

            </section>
        @endif

        <p class="market-note">Rata-rata merupakan ringkasan historis, bukan prediksi harga berikutnya.</p>
        @include('home.market-chat', ['chatCommodity' => $commodity, 'chatRegion' => $region, 'chatPeriod' => $days])
    </div>
</x-layouts::browse>
