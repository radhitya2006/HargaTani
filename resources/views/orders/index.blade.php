@use('App\Enums\OrderStatus')

<x-layouts::app title="Pesanan Masuk">
    <div class="space-y-6">
        <x-ui.page-heading title="Pesanan Masuk" description="Tinjau dan tanggapi pesanan dari pembeli." />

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
            @if ($orders->total() > 0)
                <x-ui.empty-state icon="clipboard-document-list" title="Halaman ini kosong."><flux:button :href="route('orders.index')">Kembali ke halaman pertama</flux:button></x-ui.empty-state>
            @elseif ($hasOrders)
                <x-ui.empty-state icon="clipboard-document-list" title="Tidak ada pesanan dengan status ini."><flux:button :href="route('orders.index')" wire:navigate>Lihat semua pesanan</flux:button></x-ui.empty-state>
            @else
                <x-ui.empty-state icon="clipboard-document-list" title="Belum ada pesanan masuk." />
            @endif
        @else
            <ul class="grid list-none gap-4 md:grid-cols-2">
                @foreach ($orders as $order)
                    <li>
                        <x-ui.panel class="flex h-full flex-col gap-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm text-ink-muted">Pesanan #{{ $order->id }}</p>
                                @include('orders.status', ['status' => $order->status])
                            </div>
                            <div class="space-y-1">
                                <h2 class="text-lg font-semibold break-words">{{ $order->product->name }}</h2>
                                <p class="break-words text-ink-muted">{{ $order->buyer?->name ?? 'Akun dihapus' }}</p>
                                <p class="text-sm font-semibold tabular-nums">
                                    {{ str_replace('.', ',', $order->quantity_kg) }} kg · {{ $order->formattedTotal() }}
                                </p>
                                <p class="text-xs text-ink-muted">
                                    {{ $order->fulfillmentLabel() }}@if ($order->isDelivery() && $order->delivery_district) · {{ $order->delivery_district }}@endif
                                </p>
                            </div>
                            <flux:button class="mt-auto w-fit" :href="route('orders.show', $order)"
                                :aria-label="'Lihat pesanan #'.$order->id">Lihat pesanan</flux:button>
                        </x-ui.panel>
                    </li>
                @endforeach
            </ul>

            {{ $orders->links() }}
        @endif
    </div>
</x-layouts::app>
