@props(['order', 'hasPhoto'])
@use('App\Enums\OrderStatus')

<a href="{{ route('orders.show', $order).($order->status === OrderStatus::Completed ? '#ulasan' : '') }}" class="block rounded-panel border border-line bg-surface p-4 transition-colors hover:border-primary sm:p-5" wire:navigate>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-ink-muted">
            Pesanan #{{ $order->id }}
            @if ($order->created_at)
                <span aria-hidden="true">&middot;</span>
                <time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->translatedFormat('j F Y, H.i') }} WITA</time>
            @endif
        </p>
        @include('orders.status', ['status' => $order->status])
    </div>
    <div class="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-3 sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:gap-4">
        @if ($hasPhoto)
            <img src="{{ route('catalog.photo', $order->product_id) }}" alt="" loading="lazy" class="h-16 w-20 rounded-lg bg-primary-soft object-cover">
        @else
            <span class="grid h-16 w-20 place-items-center rounded-lg bg-primary-soft text-primary">
                <flux:icon.cube class="size-6" aria-hidden="true" />
            </span>
        @endif
        <div class="min-w-0">
            <h3 class="font-semibold wrap-anywhere">{{ $order->product->name }}</h3>
            <p class="mt-1 text-sm wrap-anywhere text-ink-muted">
                {{ str_replace('.', ',', $order->quantity_kg) }} kg &times; Rp{{ number_format($order->price_per_kg, 0, ',', '.') }}
                &middot; {{ $order->farmer?->name ?? 'Akun dihapus' }}
            </p>
            <p class="mt-0.5 text-xs text-ink-muted">
                {{ $order->fulfillmentLabel() }}@if ($order->isDelivery() && $order->delivery_district) &middot; {{ $order->delivery_district }}@endif
            </p>
        </div>
        <div class="col-span-2 flex min-w-0 flex-wrap items-center justify-between gap-x-3 gap-y-1 border-t border-line pt-3 sm:col-span-1 sm:block sm:border-0 sm:pt-0 sm:text-end">
            <p class="font-bold text-primary tabular-nums">{{ $order->formattedTotal() }}</p>
            <span class="inline-flex items-center gap-1 text-xs text-ink-muted sm:mt-1">
                @if ($order->status === OrderStatus::Completed)
                    @if ($order->review)
                        <flux:icon.star variant="solid" class="size-3 text-primary" aria-hidden="true" /> {{ $order->review->rating }}/5 · Sudah diulas
                    @else
                        Beri ulasan <flux:icon.arrow-right class="size-3" aria-hidden="true" />
                    @endif
                @else
                    Lihat detail <flux:icon.arrow-right class="size-3" aria-hidden="true" />
                @endif
            </span>
        </div>
    </div>
</a>
