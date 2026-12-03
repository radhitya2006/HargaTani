@php
    $firstName = str(auth()->user()->name)->trim()->before(' ');
    $metrics = [
        ['Pesanan aktif', $activeOrderCount, 'Menunggu dan diterima', 'shopping-bag', '#pesanan-aktif'],
        ['Pesanan selesai', $completedOrderCount, 'Lihat riwayat pesanan', 'check-circle', route('orders.index')],
        ['Hasil panen tersedia', $availableProductCount, 'Temukan langsung dari petani lokal', 'cube', route('catalog.index')],
    ];
@endphp

<x-layouts::app title="Dashboard Pembeli">
    <div class="space-y-8">
        <header>
            <x-ui.page-heading :title="'Halo, '.$firstName.'.'" description="Temukan hasil panen lokal untuk kebutuhan Anda hari ini.">
                <x-slot:actions>
                    <flux:button variant="primary" icon-trailing="arrow-right" :href="route('catalog.index')">Jelajahi Hasil Panen</flux:button>
                </x-slot:actions>
            </x-ui.page-heading>
        </header>

        <section aria-label="Ringkasan pesanan dan hasil panen" class="buyer-summary">
            @foreach ($metrics as [$label, $value, $description, $icon, $href])
                <a href="{{ $href }}">
                    <h2>{{ $label }}</h2>
                    <strong>{{ number_format($value, 0, ',', '.') }}</strong>
                    <p>
                        {{ $description }}
                        <flux:icon.arrow-up-right class="size-3.5 shrink-0" aria-hidden="true" />
                    </p>
                </a>
            @endforeach
        </section>

        <section id="pesanan-aktif" aria-labelledby="active-orders-heading" class="scroll-mt-24" tabindex="-1">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-x-4">
                <h2 id="active-orders-heading" class="text-xl font-semibold tracking-tight">Pesanan aktif Anda</h2>
                <a href="{{ route('orders.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary hover:underline" wire:navigate>
                    Semua pesanan <flux:icon.arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>

            @if ($orders->isEmpty())
                <div class="workspace-empty">
                    <flux:icon.shopping-bag aria-hidden="true" />
                    <div>
                        <p class="font-semibold">Belum ada pesanan aktif.</p>
                        <p>Pesanan yang menunggu atau sudah diterima petani akan tampil di sini.</p>
                    </div>
                </div>
            @else
                <ul class="space-y-4">
                    @foreach ($orders as $order)
                        <li><x-orders.buyer-card :$order :has-photo="in_array($order->product_id, $publicPhotoIds, true)" /></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="recent-harvest-heading">
            <h2 id="recent-harvest-heading" class="mb-5 text-xl font-semibold tracking-tight">Terbaru dari kebun lokal</h2>
            @if ($products->isEmpty())
                <x-ui.panel>
                    <p class="text-ink-muted">Belum ada hasil panen dengan stok tersedia.</p>
                </x-ui.panel>
            @else
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                        <x-catalog.product-card :$product catalog />
                    @endforeach
                </div>
            @endif
        </section>

        <x-dashboard.market-prices :cards="$marketCards" />
    </div>
</x-layouts::app>
