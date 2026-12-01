<x-layouts::public title="Hasil Panen">
    <div class="mx-auto min-h-[65vh] max-w-page px-4 py-9 md:px-8 md:py-12">
        <header class="mb-8 space-y-2">
            <p class="ht-eyebrow">Dari kebun lokal, langsung untuk Anda</p>
            <x-ui.page-heading title="Hasil Panen" description="Temukan hasil panen segar dan kenali petani yang menanamnya." />
        </header>

        <form method="GET" action="{{ route('catalog.index') }}" aria-label="Cari dan filter hasil panen"
            class="mb-6 grid items-center gap-3 rounded-panel border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
            <flux:input name="q" type="search" icon="magnifying-glass" aria-label="Cari hasil panen" :value="$search"
                maxlength="120" placeholder="Cari hasil panen..." class="min-w-0 sm:col-span-2 lg:col-span-1" class:input="h-12 shadow-none!" />

            <flux:select name="komoditas" aria-label="Filter komoditas" class="h-12 min-w-0 truncate shadow-none!">
                <option value="">Semua komoditas</option>
                @foreach ($commodities as $slug => $item)
                    <option value="{{ $slug }}" @selected($commodity === $slug)>{{ $item['name'] }}</option>
                @endforeach
            </flux:select>

            <flux:select name="lokasi" aria-label="Filter lokasi" class="h-12 min-w-0 truncate shadow-none!">
                <option value="">Semua lokasi</option>
                @foreach ($districts as $option)
                    <option value="{{ $option }}" @selected($district === $option)>{{ $option }}</option>
                @endforeach
            </flux:select>

            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-1">
                <flux:button type="submit" variant="primary" class="h-12">Cari</flux:button>
                @if ($hasFilters)
                    <flux:button :href="route('catalog.index')" class="h-12">Reset filter</flux:button>
                @endif
            </div>
        </form>

        <section aria-labelledby="catalog-results">
            <h2 id="catalog-results" class="sr-only">Hasil pencarian</h2>
            <p class="mb-5 text-sm text-ink-muted"><strong class="font-semibold text-(--forest)">{{ $products->total() }} produk</strong> ditemukan</p>

            @if ($products->isEmpty())
                <div class="rounded-panel border border-dashed border-control-line bg-surface px-6 py-14 text-center">
                    <flux:icon.archive-box class="mx-auto mb-3 size-9 text-primary" />
                    @if ($products->total() > 0)
                        <h3>Halaman ini kosong</h3>
                        <a class="ht-link mt-2 inline-block underline" href="{{ $products->url(1) }}">Kembali ke halaman pertama</a>
                    @elseif ($hasFilters)
                        <h3>Produk tidak ditemukan</h3>
                        <p class="ht-intro">Coba ubah nama produk, komoditas, atau lokasi.</p>
                    @else
                        <h3>Belum ada hasil panen</h3>
                        <p class="ht-intro">Produk yang diterbitkan petani akan ditampilkan di sini.</p>
                    @endif
                </div>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <x-catalog.product-card :$product catalog />
                    @endforeach
                </div>
            @endif

            {{ $products->onEachSide(1)->links('catalog.pagination') }}
        </section>
    </div>
</x-layouts::public>
