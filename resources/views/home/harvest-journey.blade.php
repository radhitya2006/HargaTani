<section class="ht-wrap home-section home-journey" id="cara-kerja" aria-labelledby="journey-title" tabindex="-1" data-home-scene="journey">
    <span id="perjalanan-panen" class="home-journey-anchor" aria-hidden="true"></span>
    <header class="home-journey-heading">
        <h2 id="journey-title">Dari yang ditanam,<br>ke langkah yang terarah.</h2>
        <p>Kenali acuannya, pahami hitungannya, lalu temukan hasil panen pilihan. Mulai dari informasi yang bisa Anda periksa.</p>
    </header>
    <ol class="home-step-deck">
        @foreach ($steps as [$label, $description, $href])
            @php
                $stepPhoto = match ($loop->index) { 0 => ['shallot.webp', 2170, 725], 1 => ['auth.webp', 1122, 1402], default => ['garden.webp', 1651, 953] };
                $stepNotes = match ($loop->index) {
                    0 => ['Tanggal pengamatan selalu terlihat', 'Sumber harga: PIHPS Bank Indonesia'],
                    1 => $canCalculatePrice ? ['Biaya, susut, dan hasil panen Anda', 'Skenario untuk bahan pertimbangan'] : ['Harga jual dan ketersediaan dari petani', 'Periksa detail sebelum memesan'],
                    default => ['Periksa harga per kilogram dan stok', 'Kenali lokasi serta petani penjual'],
                };
            @endphp
            <li class="home-step-slot" style="--step-index: {{ $loop->index }}" data-step-slot>
                <article class="home-step-card" aria-labelledby="home-step-title-{{ $loop->index }}" data-step-card>
                    <div class="home-step-photograph">
                        @if($loop->first)
                            @foreach($marketCards as $slug => $item)
                                @php([$photo, $photoWidth, $photoHeight] = $commodityPhotos[$slug])
                                <img class="home-context-image {{ str_ends_with($photo, '.png') ? 'home-context-cutout' : '' }}" data-context-commodity="{{ $slug }}" src="{{ asset('images/remake/'.$photo) }}" width="{{ $photoWidth }}" height="{{ $photoHeight }}" loading="lazy" alt="Ilustrasi {{ strtolower($item['name']) }}">
                            @endforeach
                        @else
                            <img src="{{ asset('images/remake/'.$stepPhoto[0]) }}" width="{{ $stepPhoto[1] }}" height="{{ $stepPhoto[2] }}" loading="lazy" alt="{{ $loop->index === 1 ? 'Ilustrasi terasering sawah Bali' : 'Ilustrasi komoditas pertanian Bali' }}">
                        @endif
                        @if ($loop->first)
                            <div class="home-step-reference ht-glass">
                                @foreach ($marketCards as $slug => $item)
                                    <div class="home-context-reference" data-context-commodity="{{ $slug }}">
                                        <span>{{ $item['name'] }}</span>
                                        @if ($item['latest'])
                                            <p class="harvest-reference-price">Rp{{ number_format($item['latest']['price'], 0, ',', '.') }}<small>/kg</small></p>
                                            <p>Harga eceran Bali · <time datetime="{{ $item['latest']['date']->toDateString() }}">{{ $item['latest']['date']->translatedFormat('j F Y') }}</time></p>
                                            <p>PIHPS Bank Indonesia</p>
                                            @if ($item['isStale'])<p class="harvest-reference-warning">Data lebih dari tujuh hari. Periksa tanggal acuan.</p>@endif
                                        @else<p>Referensi harga belum tersedia dari PIHPS Bank Indonesia.</p>@endif
                                        <a class="home-text-action" href="{{ route('prices.index', ['komoditas' => $slug]) }}">Periksa acuan harga <flux:icon.arrow-up-right class="size-4" /></a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="home-step-copy">
                        <span class="home-step-order" aria-label="Langkah {{ $loop->iteration }}">{{ $loop->iteration }}</span>
                        <h3 id="home-step-title-{{ $loop->index }}">{{ $label }}</h3>
                        <p>{{ $description }}</p>
                        <ul>@foreach ($stepNotes as $note)<li><flux:icon.check class="size-4" aria-hidden="true" /><span>{{ $note }}</span></li>@endforeach</ul>
                        <a class="home-text-action" href="{{ $href }}">{{ $loop->first ? 'Pantau harga pasar' : ($loop->index === 1 && $canCalculatePrice ? 'Buka kalkulator' : 'Jelajahi hasil panen') }} <flux:icon.arrow-up-right class="size-5" /></a>
                    </div>
                </article>
            </li>
        @endforeach
    </ol>
    <p class="home-journey-note">Harga pasar adalah acuan eceran. Harga jual dan stok hasil panen ditentukan petani. Untuk memesan, masuk sebagai pembeli dan periksa rincian produk.</p>
</section>
