<section class="ht-wrap home-section harvest-story" id="cara-kerja" aria-labelledby="journey-title" tabindex="-1">
    <div id="perjalanan-panen" class="harvest-story-anchor" aria-hidden="true"></div>
    <figure class="harvest-story-media">
        <div class="harvest-story-landscape">
            <img src="{{ asset('images/remake/auth.webp') }}" width="1122" height="1402" loading="lazy" alt="Ilustrasi terasering sawah Bali dalam cahaya pagi">
        </div>
        <div class="harvest-story-detail">
            <img src="{{ asset('images/remake/garden.webp') }}" width="1651" height="953" loading="lazy" alt="Ilustrasi cabai merah yang tumbuh di kebun">
        </div>
        <div class="harvest-story-caption ht-glass">
            <span>Kenali acuannya.<br>Hargai panennya.</span>
        </div>
        <figcaption>Ilustrasi visual dibuat dengan AI. Foto produk asli tersedia pada penawaran petani.</figcaption>
    </figure>
    <div class="harvest-story-copy">
        <h2 id="journey-title">Langkah sederhana.<br>Pilihan yang lebih jelas.</h2>
        <p class="harvest-story-intro">Dari informasi harga hingga hasil panen pilihan, mulai dengan hal yang bisa Anda periksa.</p>
        <ol>
            @foreach ($steps as [$label, $description, $href])
                <li>
                    <span class="harvest-story-number" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div><h3>{{ $label }}</h3><p>{{ $description }}</p></div>
                    <a href="{{ $href }}" aria-label="{{ $label }}" class="harvest-story-action"><flux:icon.arrow-up-right class="size-5" /></a>
                </li>
            @endforeach
        </ol>
        <p class="harvest-story-note">Untuk memesan, masuk sebagai pembeli dan periksa jumlah serta rincian produk. Kontak transaksi tersedia setelah pesanan diterima.</p>
        <a class="home-text-action" href="{{ route('catalog.index') }}">Temukan hasil panen <flux:icon.arrow-right class="size-4" /></a>
    </div>
</section>

