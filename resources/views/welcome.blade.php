@use('Illuminate\Support\Facades\Gate')

@php
    $accountUrl = auth()->check() ? route('dashboard') : route('register');
    $canCalculatePrice = Gate::allows('use-selling-price-calculator');
    $marketStep = ['Kenali harga pasar', 'Lihat referensi harga dan pergerakan komoditas sebelum mengambil keputusan.', route('market.monitor')];
    $catalogStep = ['Temukan peluang panen', 'Kenali hasil panen dan petani lokal di sekitar Anda.', route('catalog.index')];
    $steps = $canCalculatePrice
        ? [$marketStep, ['Hitung harga yang sesuai', 'Pahami biaya dan tentukan tambahan keuntungan untuk hasil kerja Anda.', route('calculator.show')], $catalogStep]
        : [$marketStep, $catalogStep, ['Periksa detail produk', 'Lihat harga per kg, stok, dan lokasi pengambilan.', route('catalog.index')]];
    $commodityPhotos = [
        'bawang-merah' => ['shallot.webp', 2170, 725],
        'cabai-merah-besar' => ['garden.webp', 1651, 953],
        'cabai-rawit-merah' => ['cabai-rawit-merah.png', 1254, 1254],
    ];
@endphp

<x-layouts::public title="Beranda">
    <div class="home-scroll-progress" aria-hidden="true"></div>
    <section class="home-opening" aria-labelledby="hero-title" data-home-scene="opening">
        <img class="home-backdrop" src="{{ asset('images/remake/hero.webp') }}" width="2400" height="800"
            alt="Ilustrasi petani memanen cabai di kebun Bali" fetchpriority="high">
        <div class="ht-wrap home-hero-content">
            <div class="home-hero-copy">
                <h1 id="hero-title"><span class="home-hero-line">Yang ditanam baik,</span> <span class="home-hero-line"><em>layak dihargai.</em></span></h1>
                <p>Pantau harga pasar dan pahami biaya panen.<br class="home-desktop-break"> Pertimbangkan langkah berikutnya untuk usaha tani Anda.</p>
                <div class="home-hero-actions">
                    <a class="ht-button home-button-citron" href="{{ route('market.monitor') }}">Pantau harga pasar <flux:icon.arrow-up-right class="size-5" /></a>
                    @can('use-selling-price-calculator')<a class="home-text-action" href="{{ route('calculator.show') }}">Hitung biaya panen <flux:icon.arrow-right class="size-4" /></a>@else<a class="home-text-action" href="{{ route('catalog.index') }}">Jelajahi hasil panen <flux:icon.arrow-right class="size-4" /></a>@endcan
                </div>
            </div>
        </div>

        <section class="ht-wrap home-market-board ht-glass" id="harga-pasar" tabindex="-1" aria-labelledby="market-title">
            <div class="home-board-heading">
                <h2 id="market-title">Harga pasar Bali</h2>
                <a href="{{ route('prices.index') }}">Lihat pergerakan harga <flux:icon.arrow-up-right class="size-4" /></a>
            </div>
            <div class="home-price-columns">
                @foreach ($marketCards as $slug => $item)
                    <article>
                        <h3><a href="{{ route('prices.index', ['komoditas' => $slug]) }}">{{ $item['name'] }}</a></h3>
                        @if ($item['latest'])
                            <p class="home-price-value">Rp{{ number_format($item['latest']['price'], 0, ',', '.') }}<span>/kg</span></p>
                            <p class="home-price-date"><time datetime="{{ $item['latest']['date']->toDateString() }}">{{ $item['latest']['date']->translatedFormat('j F Y') }}</time></p>
                            @if ($item['isStale'])
                                <p class="home-price-warning">Data lebih dari tujuh hari; cek tanggal acuan.</p>
                            @endif
                        @else
                            <p class="home-price-unavailable">Belum ada harga dari PIHPS Bank Indonesia.</p>
                        @endif
                    </article>
                @endforeach
            </div>
            <p class="home-board-source">Referensi harga eceran per kilogram · Sumber: PIHPS Bank Indonesia. Harga jual dan stok diisi oleh petani.</p>
        </section>
    </section>

    <section class="ht-wrap home-section home-commodity-section" aria-labelledby="commodity-title" data-home-scene="commodity">
        <header class="home-section-heading">
            <h2 id="commodity-title">Kenali panen.<br>Pahami harganya.</h2>
            <p>Dari kebun hingga pasar, setiap komoditas punya cerita harga. Pilih panennya untuk melihat acuan terakhir.</p>
        </header>
        <fieldset class="home-commodity">
            <legend class="sr-only">Pilih komoditas untuk melihat referensi harga</legend>
            <div class="home-commodity-choices">
                @foreach ($marketCards as $slug => $item)
                    <label id="choice-{{ $slug }}" class="home-commodity-choice">
                        <input type="radio" name="panen-preview" id="commodity-{{ $slug }}" value="{{ $slug }}" @checked($loop->first) aria-controls="panel-{{ $slug }}">
                        <span>{{ $item['name'] }}</span>
                        <flux:icon.arrow-up-right class="size-5" aria-hidden="true" />
                    </label>
                @endforeach
            </div>
            <div class="home-commodity-panels">
                @foreach ($marketCards as $slug => $item)
                    @php([$photo, $photoWidth, $photoHeight] = $commodityPhotos[$slug])
                    <article id="panel-{{ $slug }}" class="home-commodity-panel" aria-labelledby="choice-{{ $slug }}" tabindex="0">
                        <div class="home-commodity-photo {{ str_ends_with($photo, '.png') ? 'home-commodity-cutout' : '' }}">
                            <img src="{{ asset('images/remake/'.$photo) }}" width="{{ $photoWidth }}" height="{{ $photoHeight }}" loading="lazy" alt="Ilustrasi {{ strtolower($item['name']) }}">
                        </div>
                        <div class="home-commodity-data">
                            <h3>{{ $item['name'] }}</h3>
                            @if ($item['latest'])
                                <p class="home-commodity-value">Rp{{ number_format($item['latest']['price'], 0, ',', '.') }}<span>/kg</span></p>
                                <p>Harga eceran Bali · <time datetime="{{ $item['latest']['date']->toDateString() }}">{{ $item['latest']['date']->translatedFormat('j F Y') }}</time></p>
                                <p>Sumber: PIHPS Bank Indonesia</p>
                                @if ($item['previous'])
                                    <p>Pengamatan sebelumnya: Rp{{ number_format($item['previous']['price'], 0, ',', '.') }}/kg · <time datetime="{{ $item['previous']['date']->toDateString() }}">{{ $item['previous']['date']->translatedFormat('j F Y') }}</time></p>
                                @endif
                                @if ($item['isStale'])
                                    <p class="text-warning">Data terakhir berusia lebih dari tujuh hari.</p>
                                @elseif ($item['change'] !== null)
                                    <p class="home-commodity-change">{{ $item['change'] === 0 ? 'Tetap' : ($item['change'] > 0 ? 'Naik ' : 'Turun ').'Rp'.number_format(abs($item['change']), 0, ',', '.') }} dibanding pengamatan sebelumnya.</p>
                                @endif
                            @else
                                <p>Belum ada harga dari PIHPS Bank Indonesia.</p>
                            @endif
                            <a class="home-text-action" href="{{ route('prices.index', ['komoditas' => $slug]) }}">Lihat grafik harga <flux:icon.arrow-up-right class="size-4" /></a>
                        </div>
                    </article>
                @endforeach
            </div>
        </fieldset>
    </section>

    @include('home.harvest-journey')

    <section class="home-tools" aria-labelledby="tools-title" data-home-scene="tools">
        <div class="ht-wrap home-tools-grid">
            <div>
                <h2 id="tools-title">Ada pertanyaan<br>tentang harga?</h2>
                <p>Mulai dari data yang bisa diperiksa. Bandingkan komoditas, lihat tanggalnya, lalu tentukan langkah Anda.</p>
                @if ($canCalculatePrice)
                    <div class="home-calculator">
                        <flux:icon.calculator class="size-6" aria-hidden="true" />
                        <div><h3>Panen siap. Harga jualnya sudah tepat?</h3><p>Hitung biaya dan tambahan keuntungan per kilogram.</p>
                        <a class="home-text-action" href="{{ route('calculator.show') }}">Buka kalkulator <flux:icon.arrow-up-right class="size-4" /></a></div>
                    </div>
                @endif
            </div>
            <div class="home-chat-wrap">@include('home.market-chat')</div>
        </div>
    </section>

    <section class="ht-wrap home-section home-harvest-section" id="hasil-panen" tabindex="-1" aria-labelledby="product-title" data-home-scene="catalogue">
        <header class="home-section-heading">
            <div><h2 id="product-title">Dari kebun,<br>langsung untuk Anda.</h2><p>Hasil Panen Terbaru · Harga jual dan ketersediaan dari petani.</p></div>
            <a class="ht-button" href="{{ route('catalog.index') }}">Lihat semua hasil panen <flux:icon.arrow-up-right class="size-4" /></a>
        </header>
        @if ($featuredProducts->isEmpty())
            <div class="home-harvest-empty">
                <img src="{{ asset('images/remake/cabai-merah-besar.png') }}" width="1254" height="1254" loading="lazy" alt="">
                <div><h3>Panen berikutnya sedang dinantikan.</h3><p>Belum ada hasil panen yang diterbitkan.</p><p>Penawaran petani akan tampil di sini setelah diterbitkan. Anda tetap bisa mengecek referensi harga pasar.</p>
                <a class="home-text-action" href="{{ route('prices.index') }}">Periksa harga pasar <flux:icon.arrow-right class="size-4" /></a></div>
            </div>
        @else
            <div class="ht-grid ht-market-grid home-products">
                @foreach ($featuredProducts as $product)
                    <x-catalog.product-card :$product />
                @endforeach
            </div>
        @endif
    </section>

    @include('home.price-guide')
    @if($latestNews->isNotEmpty())
        <section class="ht-wrap home-section home-news" id="kabar-pertanian" aria-labelledby="home-news-title" data-news-carousel aria-roledescription="karusel">
            <header class="home-section-heading"><div><h2 id="home-news-title">Kabar baru.<br>Konteks untuk panen Anda.</h2><p>Baca berita pertanian, lalu pahami kemungkinan dampaknya terhadap harga.</p></div><a class="ht-button" href="{{ route('news.index') }}">Semua berita <flux:icon.arrow-up-right class="size-4" /></a></header>
            <div class="news-carousel-controls" hidden data-carousel-controls>
                <button class="ht-button" type="button" data-carousel-toggle aria-pressed="false">Jeda pergantian otomatis</button>
                <div><button class="ht-button" type="button" data-carousel-previous aria-label="Berita sebelumnya"><flux:icon.arrow-left class="size-5" /></button><button class="ht-button" type="button" data-carousel-next aria-label="Berita berikutnya"><flux:icon.arrow-right class="size-5" /></button></div>
                <p data-carousel-status role="status" aria-live="polite">Geser untuk menjelajahi berita.</p>
            </div>
            <div class="home-news-list" data-carousel-track aria-label="Berita pertanian terbaru" tabindex="0">@foreach($latestNews as $newsArticle)<x-news.story :article="$newsArticle" />@endforeach</div>
        </section>
    @endif

    <section class="home-closing" aria-labelledby="closing-title" data-home-scene="closing">
        <figure class="home-closing-photo" aria-hidden="true"><img src="{{ asset('images/remake/auth.webp') }}" width="1122" height="1402" loading="lazy" alt=""></figure>
        <div class="ht-wrap">
            <h2 id="closing-title"><span>Harga lebih terbuka.</span><span>Panen lebih bermakna.</span></h2>
            <div><p>Temukan hasil panen dan mulailah dari informasi yang lebih jelas.</p>
            <a class="ht-button home-button-citron" href="{{ $accountUrl }}">{{ auth()->check() ? 'Buka dashboard' : 'Mulai langkah Anda' }} <flux:icon.arrow-up-right class="size-5" /></a></div>
        </div>
    </section>
    @include('home.team')
</x-layouts::public>
