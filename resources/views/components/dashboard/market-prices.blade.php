@props(['cards'])

<section aria-labelledby="dashboard-market-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="dashboard-market-heading" class="text-xl font-semibold">Harga Pasar Bali</h2>
        <a class="inline-flex min-h-11 items-center text-sm font-semibold text-primary hover:underline" href="{{ route('market.monitor') }}">Semua harga <flux:icon.arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
    </div>
    <p class="mt-1 text-sm text-ink-muted">Harga eceran pasar tradisional dari PIHPS Bank Indonesia.</p>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($cards as $slug => $card)
            <x-ui.panel class="flex min-w-0 flex-col">
                <div class="flex items-center gap-3">
                    <img class="size-11 shrink-0 rounded-lg object-cover" src="{{ asset('images/remake/'.$card['image']) }}" alt="" width="44" height="44" loading="lazy">
                    <h3 class="font-semibold leading-relaxed">{{ $card['name'] }}</h3>
                </div>
                @if ($card['latest'])
                    <p class="mt-3 text-2xl font-bold tracking-tight text-primary tabular-nums">
                        Rp{{ number_format($card['latest']['price'], 0, ',', '.') }}<span class="ml-1 text-sm font-normal text-ink-muted">/kg</span>
                    </p>
                    <p class="mt-1 text-sm text-ink-muted">
                        <time datetime="{{ $card['latest']['date']->toDateString() }}">{{ $card['latest']['date']->translatedFormat('j F Y') }}</time>
                    </p>
                    @if ($card['change'] === null)
                        <p class="mt-3 text-sm text-ink-muted">Belum ada pengamatan pembanding.</p>
                    @elseif ($card['change'] === 0)
                        <p class="mt-3 text-sm text-ink-muted">Tetap dibanding pengamatan sebelumnya.</p>
                    @else
                        <p class="mt-3 text-sm text-ink-muted">
                            <span class="font-semibold text-ink">{{ $card['change'] > 0 ? 'Naik' : 'Turun' }} Rp{{ number_format(abs($card['change']), 0, ',', '.') }}</span>
                            dari pengamatan sebelumnya.
                        </p>
                    @endif
                    @if ($card['isStale'])
                        <p class="mt-2 text-sm text-warning">Data terakhir berusia lebih dari tujuh hari.</p>
                    @endif
                @else
                    <p class="mt-3 text-sm text-ink-muted">Belum ada harga dari PIHPS.</p>
                @endif

                <div class="mt-auto pt-4">
                    <flux:button size="sm" :href="route('prices.index', ['komoditas' => $slug])" :aria-label="'Lihat grafik '.$card['name']">
                        Lihat grafik
                    </flux:button>
                </div>
            </x-ui.panel>
        @endforeach
    </div>
</section>
