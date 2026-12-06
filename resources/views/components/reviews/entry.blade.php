@props(['review', 'public' => false])

@php
    $comment = $public ? \App\Support\ProductReviews::publicComment($review->comment ?? '') : $review->comment;
@endphp
<li class="py-4 first:pt-0 last:pb-0">
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <p class="flex items-center gap-2 font-semibold">
            <flux:icon.star variant="solid" class="size-4 text-primary" aria-hidden="true" /> {{ $review->rating }}/5
            @unless ($public)
                <a href="{{ route('orders.show', $review->order_id) }}#ulasan" class="font-normal text-primary underline underline-offset-4">Pesanan #{{ $review->order_id }}</a>
            @endunless
        </p>
        <time datetime="{{ $review->created_at->toIso8601String() }}" class="text-xs text-ink-muted">{{ $review->created_at->translatedFormat('j M Y') }}</time>
    </div>
    @if ($comment)
        <p class="mt-2 break-words whitespace-pre-line text-sm leading-relaxed">{{ $comment }}</p>
    @else
        <p class="mt-2 text-sm text-ink-muted">Tanpa komentar.</p>
    @endif
    <p class="mt-2 flex items-center gap-1 text-xs text-primary"><flux:icon.check-badge class="size-4" aria-hidden="true" /> Pembelian terverifikasi</p>
</li>
