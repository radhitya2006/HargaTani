<section class="ht-wrap home-section harvest-story" id="cara-kerja" aria-labelledby="journey-title" tabindex="-1" data-home-scene="journey">
    <div id="perjalanan-panen" class="harvest-story-anchor" aria-hidden="true"></div>
    <figure class="harvest-story-media">
        <div class="harvest-story-landscape">
            <img src="{{ asset('images/remake/auth.webp') }}" width="1122" height="1402" loading="lazy" alt="Ilustrasi terasering sawah Bali dalam cahaya pagi">
        </div>
        <div class="harvest-story-detail">
            @foreach ($marketCards as $slug => $item)
                @php([$photo, $photoWidth, $photoHeight] = $commodityPhotos[$slug])
                <img class="home-context-image {{ str_ends_with($photo, '.png') ? 'home-context-cutout' : '' }}" data-context-commodity="{{ $slug }}" src="{{ asset('images/remake/'.$photo) }}" width="{{ $photoWidth }}" height="{{ $photoHeight }}" loading="lazy" alt="Ilustrasi {{ strtolower($item['name']) }}">
            @endforeach
        </div>
        <figcaption class="harvest-story-caption ht-glass">
            @foreach ($marketCards as $slug => $item)
                <div class="home-context-reference" data-context-commodity="{{ $slug }}">
                    <span>{{ $item['name'] }}</span>
                    @if ($item['latest'])
                        <p class="harvest-reference-price">Rp{{ number_format($item['latest']['price'], 0, ',', '.') }}<small>/kg</small></p>
                        <p>Harga eceran Bali<br><time datetime="{{ $item['latest']['date']->toDateString() }}">{{ $item['latest']['date']->translatedFormat('j F Y') }}</time> · PIHPS Bank Indonesia</p>
                        @if ($item['isStale'])<p class="harvest-reference-warning">Data lebih dari tujuh hari. Periksa tanggal acuan.</p>@endif
                    @else
                        <p>Referensi harga belum tersedia dari PIHPS Bank Indonesia.</p>
                    @endif
                    <a href="{{ route('prices.index', ['komoditas' => $slug]) }}" class="home-text-action">Periksa acuan harga <flux:icon.arrow-up-right class="size-4" /></a>
                </div>
            @endforeach
        </figcaption>
    </figure>
    <div class="harvest-story-copy">
        <h2 id="journey-title">Dari tanah yang subur,<br>ke pilihan yang terukur.</h2>
        <p class="harvest-story-intro">Seperti aliran subak yang menghubungkan sawah, hubungkan setiap langkah dengan informasi yang bisa Anda periksa.</p>
        <div class="harvest-story-route">
            <svg class="harvest-irrigation" viewBox="0 0 40 360" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <path class="harvest-irrigation-bed" d="M14 14 C14 70 34 70 14 120 S-6 220 14 240 S34 300 14 346" />
                <path class="harvest-irrigation-water" pathLength="1" d="M14 14 C14 70 34 70 14 120 S-6 220 14 240 S34 300 14 346" />
                <circle class="harvest-route-seed" cx="14" cy="346" r="5" />
            </svg>
            <ol>
                @foreach ($steps as [$label, $description, $href])
                    <li>
                        <span class="harvest-story-number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div><h3>{{ $label }}</h3><p>{{ $description }}</p></div>
                        <a href="{{ $href }}" aria-label="{{ $label }}" class="harvest-story-action"><flux:icon.arrow-up-right class="size-5" /></a>
                    </li>
                @endforeach
            </ol>
        </div>
        <p class="harvest-story-note">Untuk memesan, masuk sebagai pembeli dan periksa jumlah serta rincian produk. Kontak transaksi tersedia setelah pesanan diterima.</p>
        <a class="home-text-action" href="{{ route('catalog.index') }}">Temukan hasil panen <flux:icon.arrow-right class="size-4" /></a>
    </div>
</section>
