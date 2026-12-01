<x-layouts::app title="Dashboard Petani">
    <div class="space-y-8">
        <x-ui.page-heading title="Dashboard Petani" :description="'Selamat datang, '.auth()->user()->name.'.'">
            <x-slot:actions>
                <flux:button variant="primary" icon="plus" :href="route('petani.products.create')" wire:navigate>Tambah Produk</flux:button>
                <flux:button :href="route('petani.products.index')" wire:navigate>Kelola Produk</flux:button>
                <flux:button :href="route('calculator.show')">Kalkulator Harga Jual</flux:button>
                <flux:button :href="route('orders.index')" wire:navigate>Pesanan Masuk</flux:button>
            </x-slot:actions>
        </x-ui.page-heading>

        <x-dashboard.metrics :metrics="$metrics" aria-label="Jumlah produk saya" />

        <x-ui.panel>
            <section aria-labelledby="recent-products-heading">
                <h2 id="recent-products-heading" class="text-xl font-semibold">Produk terakhir diperbarui</h2>
                @if ($products->isEmpty())
                    <p class="mt-3 text-ink-muted">Belum ada produk aktif atau draf. Gunakan Tambah Produk untuk membuat penawaran hasil panen.</p>
                @else
                    <ul class="mt-4 divide-y divide-line border-t border-line">
                        @foreach ($products as $product)
                            <li class="grid gap-3 py-3 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center">
                                <div class="min-w-0">
                                    <h3 class="font-semibold break-words">{{ $product->name }}</h3>
                                    <p class="mt-1 text-sm text-ink-muted">Stok {{ str_replace('.', ',', $product->stock_kg) }} kg</p>
                                </div>
                                <div>@include('products.status', ['product' => $product])</div>
                                <flux:button class="w-fit" size="sm" :href="route('petani.products.edit', $product)"
                                    :aria-label="'Edit '.$product->name" wire:navigate>Edit produk</flux:button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </x-ui.panel>

        <x-dashboard.market-prices :cards="$marketCards" />
    </div>
</x-layouts::app>
