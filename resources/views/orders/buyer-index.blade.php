@use('App\Enums\OrderStatus')

<x-layouts::app title="Pesanan Saya">
    <div class="space-y-6">
        <x-ui.page-heading title="Pesanan Saya" description="Pantau perjalanan pesanan hasil panen Anda." />

        <nav aria-label="Filter status pesanan" class="-mx-1.5 flex gap-2 overflow-x-auto p-1.5 md:mx-0 md:flex-wrap md:overflow-visible md:p-0">
            @foreach ([null, OrderStatus::Pending, OrderStatus::Accepted, OrderStatus::Completed, OrderStatus::Rejected, OrderStatus::Cancelled] as $filter)
                <a href="{{ route('orders.index', $filter ? ['status' => $filter->value] : []) }}" wire:navigate
                    @if ($status === $filter) aria-current="page" @endif
                    @class([
                        'inline-flex min-h-11 shrink-0 items-center rounded-lg border px-1.5 text-xs font-medium whitespace-nowrap transition-colors max-[420px]:px-1 md:px-4 md:text-sm',
                        'border-primary/25 bg-primary-soft text-primary' => $status === $filter,
                        'border-line bg-surface text-ink-muted hover:border-primary hover:text-primary' => $status !== $filter,
                    ])>
                    @if ($filter)
                        {{ $filter->label() }}
                    @else
                        <span class="sm:hidden" aria-hidden="true">Semua</span>
                        <span class="sr-only sm:not-sr-only">Semua pesanan</span>
                    @endif
                </a>
            @endforeach
        </nav>

        @if ($orders->isEmpty())
            <x-ui.panel class="border-dashed py-12! text-center shadow-none!">
                <flux:icon.shopping-bag class="mx-auto mb-3 size-8 text-primary" aria-hidden="true" />
                @if ($orders->total() > 0)
                    <h2 class="font-semibold">Halaman ini kosong</h2>
                    <flux:button class="mt-4" :href="$orders->url(1)" wire:navigate>Kembali ke halaman pertama</flux:button>
                @elseif ($hasOrders)
                    <h2 class="font-semibold">Tidak ada pesanan dengan status ini</h2>
                    <p class="mt-2 text-sm text-ink-muted">Pilih status lain untuk melihat pesanan Anda.</p>
                    <flux:button class="mt-4" :href="route('orders.index')" wire:navigate>Lihat semua pesanan</flux:button>
                @else
                    <h2 class="font-semibold">Belum ada pesanan</h2>
                    <p class="mt-2 text-sm text-ink-muted">Anda belum membuat pesanan.</p>
                    <flux:button class="mt-4" :href="route('catalog.index')">Jelajahi Hasil Panen</flux:button>
                @endif
            </x-ui.panel>
        @else
            <h2 id="buyer-orders-heading" class="sr-only">Daftar pesanan</h2>
            <ul class="space-y-4" aria-labelledby="buyer-orders-heading">
                @foreach ($orders as $order)
                    <li><x-orders.buyer-card :$order :has-photo="in_array($order->product_id, $publicPhotoIds, true)" /></li>
                @endforeach
            </ul>
        @endif

        {{ $orders->onEachSide(1)->links() }}
    </div>
</x-layouts::app>
