@php
    $metrics = [
        ['Pesanan aktif', $activeOrderCount, 'Menunggu dan diterima', 'shopping-bag', '#pesanan-aktif'],
        ['Pesanan selesai', $completedOrderCount, 'Lihat riwayat pesanan', 'check-circle', route('orders.index')],
        ['Hasil panen tersedia', $availableProductCount, 'Temukan langsung dari petani lokal', 'cube', route('catalog.index')],
    ];
@endphp

<x-dashboard.shell title="Dashboard Pembeli"
    description="Temukan hasil panen lokal untuk kebutuhan Anda hari ini.">
    <x-slot:actions>
        <flux:button variant="primary" icon-trailing="arrow-right" :href="route('catalog.index')">Jelajahi Hasil Panen</flux:button>
    </x-slot:actions>

    <x-dashboard.metrics :$metrics aria-label="Ringkasan pesanan dan hasil panen" />

    <x-dashboard.section id="pesanan-aktif" heading-id="active-orders-heading" title="Pesanan aktif Anda"
        :href="route('orders.index')" link-label="Semua pesanan" class="scroll-mt-24" tabindex="-1">
        @if ($orders->isEmpty())
            <x-ui.empty-state icon="shopping-bag" title="Belum ada pesanan aktif." description="Pesanan yang menunggu atau sudah diterima petani akan tampil di sini.">
                <flux:button :href="route('catalog.index')">Jelajahi Hasil Panen</flux:button>
            </x-ui.empty-state>
        @else
            <ul class="space-y-4">
                @foreach ($orders as $order)
                    <li><x-orders.buyer-card :$order :has-photo="in_array($order->product_id, $publicPhotoIds, true)" /></li>
                @endforeach
            </ul>
        @endif
    </x-dashboard.section>

    <x-dashboard.section heading-id="recent-harvest-heading" title="Terbaru dari kebun lokal">
        @if ($products->isEmpty())
            <x-ui.empty-state icon="cube" title="Belum ada hasil panen dengan stok tersedia." />
        @else
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($products as $product)
                    <x-catalog.product-card :$product catalog />
                @endforeach
            </div>
        @endif
    </x-dashboard.section>

    <x-dashboard.market-prices :cards="$marketCards" />
</x-dashboard.shell>
