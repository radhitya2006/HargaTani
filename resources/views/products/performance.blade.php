<x-layouts::app title="Performa Produk">
    <div class="space-y-6">
        <a href="{{ route('petani.products.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary" wire:navigate>
            <flux:icon.arrow-left class="size-4" aria-hidden="true" /> Kembali ke Produk Saya
        </a>
        <x-ui.page-heading :title="$product->name">
            <x-slot:actions>
                <flux:button icon="pencil-square" :href="route('petani.products.edit', $product)" wire:navigate>Kelola produk</flux:button>
            </x-slot:actions>
        </x-ui.page-heading>
        <div class="sales-panel flex flex-wrap items-center gap-5">
            <img src="{{ route('petani.products.photo', $product) }}" alt="" class="size-16 rounded-control object-cover" width="64" height="64">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold">{{ \App\Support\PriceCommodities::ALL[$product->commodity]['name'] ?? $product->commodity }}</p>
                <div class="mt-2">@include('products.status', ['product' => $product])</div>
            </div>
            <dl class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                <div><dt class="text-ink-muted">Harga saat ini</dt><dd class="mt-1 font-semibold">{{ \App\Support\FarmerSales::money($product->price_per_kg) }}/kg</dd></div>
                <div><dt class="text-ink-muted">Stok saat ini</dt><dd class="mt-1 font-semibold">{{ number_format((float) $product->stock_kg, 2, ',', '.') }} kg</dd></div>
            </dl>
        </div>
        <nav class="flex gap-2" aria-label="Performa produk">
            @foreach (['sales' => 'Penjualan', 'reviews' => 'Ulasan pembeli'] as $key => $label)
                <a href="{{ route('petani.products.performance', ['product' => $product->id, 'tab' => $key] + request()->only(['period', 'from', 'to', 'comparison'])) }}"
                    wire:navigate @if ($tab === $key) aria-current="page" @endif
                    @class(['inline-flex min-h-11 items-center rounded-control border px-4 text-sm font-semibold',
                        'border-primary bg-primary-soft text-primary' => $tab === $key,
                        'border-line bg-surface text-ink-muted' => $tab !== $key])>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($tab === 'reviews')
            <x-products.reviews :$product :stats="$reviewStats" :$reviews />
        @else
            <x-sales-report :sales="$sales" :product="$product" />
        @endif
    </div>
</x-layouts::app>
