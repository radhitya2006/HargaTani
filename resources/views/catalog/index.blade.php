<x-layouts::browse title="Hasil Panen">
    <div class="ht-wrap catalog-page">
        <header class="mb-8 space-y-2">
            <x-ui.page-heading title="Hasil Panen" description="Temukan hasil panen segar dan kenali petani yang menanamnya." />
        </header>

        <form method="GET" action="{{ route('catalog.index') }}" aria-label="Cari dan filter hasil panen"
            class="catalog-filters">
            <flux:input name="q" label="Cari hasil panen" type="search" icon="magnifying-glass" aria-label="Cari hasil panen" :value="$search"
                maxlength="120" placeholder="Cari hasil panen..." class="min-w-0 sm:col-span-2 lg:col-span-1" class:input="h-12 shadow-none!" />

            <x-market-select name="komoditas" label="Komoditas" :options="['' => 'Semua komoditas'] + array_map(fn ($item) => $item['name'], $commodities)" :value="$commodity" searchable />
            <x-market-select name="lokasi" label="Lokasi" :options="['' => 'Semua lokasi'] + array_combine($districts, $districts)" :value="$district" searchable />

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
                @if ($products->total() > 0)
                    <x-ui.empty-state title="Halaman ini kosong"><flux:button :href="$products->url(1)">Kembali ke halaman pertama</flux:button></x-ui.empty-state>
                @elseif ($hasFilters)
                    <x-ui.empty-state title="Produk tidak ditemukan" description="Coba ubah nama produk, komoditas, atau lokasi."><flux:button :href="route('catalog.index')">Reset filter</flux:button></x-ui.empty-state>
                @else
                    <x-ui.empty-state title="Belum ada hasil panen" description="Produk yang diterbitkan petani akan ditampilkan di sini." />
                @endif
            @else
                <div class="catalog-grid">
                    @foreach ($products as $product)
                        <x-catalog.product-card :$product catalog />
                    @endforeach
                </div>
            @endif

            {{ $products->onEachSide(1)->links('catalog.pagination') }}
        </section>
    </div>
</x-layouts::browse>
