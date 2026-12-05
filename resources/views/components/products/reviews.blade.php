@props(['product', 'stats', 'reviews'])

<section class="space-y-4" aria-labelledby="product-reviews-heading">
    <x-ui.panel>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="product-reviews-heading" class="text-lg font-semibold">Ulasan pembeli</h2>
                <p class="mt-1 text-sm text-ink-muted">Semua ulasan dari pesanan selesai.</p>
            </div>
            <x-reviews.rating :$stats />
        </div>
        @if ($stats['count'] === 0)
            <p class="mt-5 text-sm text-ink-muted">Belum ada ulasan. Pembeli dapat mengulas setelah pesanan selesai.</p>
        @endif
    </x-ui.panel>

    @if ($stats['comments'] > 0)
        <x-ui.panel data-review-summary>
            <form method="POST" action="{{ route('petani.products.reviews.summary', $product) }}"
                class="m-0 flex flex-wrap items-center gap-x-4 gap-y-3" data-review-summary-form>
                @csrf
                <h3 class="m-0 inline-flex items-center gap-2 font-semibold"><flux:icon.sparkles class="size-5 text-primary" aria-hidden="true" /> Ringkasan masukan</h3>
                <flux:button type="submit" variant="primary" size="sm" class="shrink-0"><span data-review-summary-label>Ringkas dengan AI</span></flux:button>
            </form>
            <div data-review-summary-result class="mt-4 space-y-3 text-sm leading-relaxed" aria-live="polite" hidden></div>
            <p data-review-summary-status class="mt-2 text-sm text-ink-muted" role="status" aria-live="polite"></p>
            <noscript><p class="mt-2 text-sm text-ink-muted">Aktifkan JavaScript untuk meminta ringkasan AI.</p></noscript>
        </x-ui.panel>
    @elseif ($stats['count'] > 0)
        <p class="text-sm text-ink-muted">Belum ada komentar untuk dirangkum AI.</p>
    @endif

    @if ($reviews->isNotEmpty())
        <x-ui.panel>
            <ul class="divide-y divide-line" aria-label="Daftar ulasan pembeli">
                @foreach ($reviews as $review)
                    <x-reviews.entry :$review />
                @endforeach
            </ul>
        </x-ui.panel>
        <div class="pr-24 sm:pr-0">{{ $reviews->onEachSide(1)->links() }}</div>
    @endif
</section>
