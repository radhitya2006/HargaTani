@use('App\Support\NewsTopics')
<x-layouts::browse title="Berita Pertanian">
    <div class="ht-wrap news-page">
        <header class="news-page-heading"><div><h1>Berita pertanian</h1><p>Kabar dari kebun hingga pasar. Baca sumbernya, lalu pahami kemungkinan dampaknya.</p></div><a class="ht-button" href="{{ route('market.monitor') }}"><flux:icon.chart-bar class="size-4" /> Pantau harga pasar</a></header>
        @if(session('news_status'))<p class="news-notice" role="status">{{ session('news_status') }}</p>@endif
        <details class="news-filter-panel" open x-data="{ wide: window.innerWidth >= 768, expanded: window.innerWidth >= 768 }" x-bind:open="expanded" x-on:resize.window="const next = window.innerWidth >= 768; if (next !== wide) { wide = next; expanded = next }">
        <summary x-on:click.prevent="expanded = !expanded"><span>Cari &amp; filter berita</span><flux:icon.adjustments-horizontal class="size-5" /></summary>
        <form action="{{ route('news.index') }}" method="GET" class="news-filters" aria-label="Filter berita">
            <div class="news-search"><label for="news-search">Cari berita</label><input id="news-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" placeholder="Cari judul atau cuplikan berita"></div>
            <x-market-select name="kategori" label="Topik" :options="['' => 'Semua topik'] + NewsTopics::CATEGORIES" :value="$filters['kategori'] ?? ''" hint="Pilih topik berita pertanian" />
            <x-market-select name="komoditas" label="Komoditas" :options="['' => 'Semua komoditas'] + NewsTopics::COMMODITIES" :value="$filters['komoditas'] ?? ''" searchable />
            <x-market-select name="sumber" label="Sumber" :options="['' => 'Semua sumber'] + array_map(fn ($source) => $source['name'], $sources)" :value="$filters['sumber'] ?? ''" hint="Pilih penerbit berita" />
            <button class="ht-button ht-primary" type="submit">Terapkan filter</button>
        </form>
        </details>
        <div class="news-results-heading"><p>{{ $articles->total() }} berita sesuai pilihan · Terbaru menurut tanggal terbit</p>@if(array_filter($filters))<a class="news-read" href="{{ route('news.index') }}">Hapus filter <flux:icon.x-mark class="size-4" /></a>@endif</div>
        <div class="news-reading-layout">
            <section aria-label="Daftar berita" class="news-stories">
                @forelse($articles as $article)
                    <x-news.story :$article :featured="$loop->first" />
                @empty
                    <div class="news-empty"><flux:icon.newspaper class="size-10" /><h2>Belum ada berita sesuai pilihan.</h2><p>Ubah pencarian atau filter. Jika sumber belum diperbarui, berita akan tampil setelah sinkronisasi berhasil.</p><a class="ht-button" href="{{ route('news.index') }}">Lihat semua berita</a></div>
                @endforelse
                {{ $articles->links() }}
            </section>
            <aside class="news-sidebar">
                <section class="news-reading-note"><flux:icon.sparkles class="size-6" aria-hidden="true" /><h2>Apa artinya<br>bagi harga panen?</h2><p>AI membantu membaca kemungkinan pengaruh berita pada pasokan, permintaan, biaya, dan distribusi.</p><p>Analisis memakai judul dan cuplikan RSS. Acuan harga asli ditampilkan terpisah. Berita nasional belum tentu berdampak langsung di Bali.</p><a class="news-read" href="{{ route('market.monitor') }}">Bandingkan dengan data harga <flux:icon.arrow-up-right class="size-4" /></a></section>
                <section class="news-source-status" aria-labelledby="source-status-title"><h2 id="source-status-title">Sumber &amp; pembaruan</h2><p>Feed diminta ulang setiap 5 menit saat penjadwal aktif, serta saat halaman dibuka jika pemeriksaan sudah lama. Waktu terbit mengikuti penerbit.</p>
                    @foreach($sources as $key => $source)
                        @php($status = $statuses->get($key))
                        <div><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['name'] }} <flux:icon.arrow-up-right class="size-3" /></a>
                            @if($status?->succeeded_at)<p>Berhasil diperiksa {{ $status->succeeded_at->timezone('Asia/Makassar')->translatedFormat('j M, H:i') }} WITA</p>@else<p>Belum berhasil diperiksa.</p>@endif
                            @if($status?->error)<p class="news-warning">Sumber belum terbarui; berita tersimpan tetap ditampilkan.</p>@elseif($status?->checked_at?->isBefore(now()->subHours(2)))<p class="news-warning">Pemeriksaan sudah lebih dari dua jam. Penjadwal mungkin belum aktif.</p>@endif
                        </div>
                    @endforeach
                    @if(auth()->user()?->role === \App\Enums\Role::Admin)<form action="{{ route('admin.news.sync') }}" method="POST" x-data="{ sending: false }" x-on:submit="sending=true">@csrf<button class="ht-button" type="submit" x-bind:disabled="sending"><span x-show="!sending">Perbarui sumber berita</span><span x-cloak x-show="sending">Memeriksa sumber…</span></button></form>@endif
                </section>
            </aside>
        </div>
    </div>
</x-layouts::browse>
