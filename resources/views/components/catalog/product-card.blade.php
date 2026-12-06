@props(['product', 'catalog' => false, 'animateHover' => false])

@php
    $soldOut = $product->isSoldOut();
    $hover = $catalog || $animateHover;
@endphp

<article @class([
    'ht-card catalog-product grid min-w-0',
    'bg-surface!' => $catalog,
    'hover:border-control-line! hover:shadow-md motion-safe:transition motion-safe:hover:-translate-y-1' => $hover,
])>
    <a href="{{ route('catalog.show', $product) }}" class="group flex h-full flex-col rounded-panel">
        <div class="relative overflow-hidden rounded-t-panel bg-primary-soft">
            <img src="{{ route('catalog.photo', $product) }}" alt="" loading="lazy"
                @class([
                    'w-full object-cover',
                    $catalog ? 'aspect-[4/3]' : 'aspect-[16/10]',
                    'motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105' => $hover,
                ])>
            @if ($catalog && $soldOut)
                <span class="absolute start-3 top-3 rounded-md bg-warning-soft px-2.5 py-1.5 text-xs font-semibold text-warning">Habis</span>
            @endif
        </div>

        <div class="ht-product-info flex flex-1 flex-col break-words">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <small class="flex items-center gap-1">
                    @if ($catalog)
                        <flux:icon.map-pin class="size-3 shrink-0" />
                    @endif
                    {{ $product->district }}, Bali
                </small>
                @if (! $catalog && $soldOut)
                    <span class="rounded-full bg-warning-soft px-2.5 py-1 text-xs font-semibold text-warning">Habis</span>
                @endif
            </div>

            <h3 class="group-hover:underline group-hover:underline-offset-4">{{ $product->name }}</h3>
            <div class="ht-between mt-auto flex-wrap gap-x-3 gap-y-1">
                <p class="ht-offer break-all">Rp{{ number_format($product->price_per_kg, 0, ',', '.') }} <small>/kg</small></p>
                @unless ($soldOut)
                    <small>Stok {{ str_replace('.', ',', $product->stock_kg) }} kg</small>
                @endunless
            </div>
            <p class="ht-farmer">
                <flux:icon.user-circle class="size-4 shrink-0" />
                <span class="min-w-0 wrap-anywhere">{{ $product->farmer->name }}</span>
                @if ($catalog)
                    <flux:icon.arrow-up-right class="ms-auto size-3.5 shrink-0" />
                @endif
            </p>
        </div>
    </a>
</article>
