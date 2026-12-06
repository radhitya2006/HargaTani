@php
    $cards = [
        ['Tayang dengan stok', $metrics['Tayang dengan stok'], 'Produk siap dipesan', 'cube', '#produk-terbaru'],
        ['Draf', $metrics['Draf'], 'Produk yang belum tayang', 'document-text', route('petani.products.index')],
        ['Tayang, stok habis', $metrics['Tayang, stok habis'], 'Perbarui stok produk', 'archive-box', route('petani.products.index')],
    ];
@endphp

<x-dashboard.shell title="Dashboard Petani"
    description="Kelola hasil panen, stok, dan pesanan dari pembeli.">
    <x-slot:actions>
        <flux:button variant="primary" icon="plus" :href="route('petani.products.create')" wire:navigate>Tambah Produk</flux:button>
        <flux:button icon="map" :href="route('petani.fields.index')">Pantau Lahan</flux:button>
        <flux:button :href="route('orders.index')" wire:navigate>Pesanan Masuk</flux:button>
    </x-slot:actions>

    <x-sales-report :sales="$sales" />

    <x-dashboard.metrics :metrics="$cards" aria-label="Jumlah produk saya" />

    @if (blank(auth()->user()->transaction_contact) || blank(auth()->user()->district))
        <aside class="flex flex-wrap items-center justify-between gap-3 rounded-panel border border-line bg-surface p-4 text-sm sm:p-5" aria-label="Kelengkapan profil jual beli">
            <p class="text-ink-muted">
                Lengkapi kabupaten/kota, alamat pengambilan default, dan kontak transaksi agar pembeli dapat menghubungi Anda setelah pesanan diterima.
            </p>
            <flux:button size="sm" :href="route('profile.edit')" wire:navigate>Lengkapi profil</flux:button>
        </aside>
    @endif

    <x-dashboard.section id="produk-terbaru" heading-id="recent-products-heading" title="Produk terakhir diperbarui"
        :href="route('petani.products.index')" link-label="Kelola Produk" class="scroll-mt-24" tabindex="-1">
        @if ($products->isEmpty())
            <x-dashboard.empty icon="cube" title="Belum ada produk aktif atau draf.">
                Gunakan Tambah Produk untuk membuat penawaran hasil panen.
            </x-dashboard.empty>
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($products as $product)
                    <article class="ht-card grid min-w-0 bg-surface! hover:border-control-line! hover:shadow-md motion-safe:transition motion-safe:hover:-translate-y-1">
                        <a href="{{ route('petani.products.edit', $product) }}" class="group flex h-full flex-col rounded-panel" wire:navigate>
                            <div class="relative overflow-hidden rounded-t-panel bg-primary-soft">
                                <img src="{{ route('petani.products.photo', $product) }}" alt="" loading="lazy"
                                    class="aspect-[4/3] w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105">
                                <div class="absolute start-3 top-3">
                                    @include('products.status', ['product' => $product])
                                </div>
                            </div>
                            <div class="ht-product-info flex flex-1 flex-col break-words">
                                <small>{{ $product->district }}, Bali</small>
                                <h3 class="group-hover:underline group-hover:underline-offset-4">{{ $product->name }}</h3>
                                <div class="ht-between mt-auto flex-wrap gap-x-3 gap-y-1">
                                    <p class="ht-offer">Rp{{ number_format($product->price_per_kg, 0, ',', '.') }} <small>/kg</small></p>
                                    <small>Stok {{ str_replace('.', ',', $product->stock_kg) }} kg</small>
                                </div>
                                <p class="ht-farmer flex items-center justify-between">
                                    <span>Edit produk</span><flux:icon.arrow-up-right class="size-4 shrink-0" aria-hidden="true" />
                                </p>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </x-dashboard.section>

    <x-dashboard.market-prices :cards="$marketCards" />
</x-dashboard.shell>
