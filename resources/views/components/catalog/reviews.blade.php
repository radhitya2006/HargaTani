@props(['stats', 'reviews'])

<section id="ulasan-pembeli" class="ht-card product-detail-reviews scroll-mt-28 p-4 sm:p-6" aria-labelledby="catalog-reviews-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="catalog-reviews-heading" class="text-lg font-bold sm:text-xl">Ulasan pembeli</h2>
        <x-reviews.rating :$stats />
    </div>
    @if ($reviews->isNotEmpty())
        <ul class="mt-4 divide-y divide-line" aria-label="Ulasan pembelian terverifikasi">
            @foreach ($reviews as $review)
                <x-reviews.entry :$review public />
            @endforeach
        </ul>
        @if ($reviews->hasPages())
            <div class="mt-4 pr-24 sm:pr-0">{{ $reviews->onEachSide(1)->links() }}</div>
        @endif
    @elseif ($stats['count'] > 0)
        <p class="mt-4 text-sm text-ink-muted">Halaman ini kosong. <a href="{{ $reviews->url(1) }}" class="text-primary underline">Lihat ulasan</a></p>
    @else
        <p class="mt-3 text-sm text-ink-muted">Belum ada ulasan.</p>
    @endif
</section>
