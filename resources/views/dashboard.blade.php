@use('App\Services\PihpsBaliPrices')
@use('Carbon\CarbonImmutable')

@php
    $cards = [
        ['Petani aktif', $metrics['Petani aktif'], 'Akun petani yang aktif', 'users', null],
        ['Pembeli aktif', $metrics['Pembeli aktif'], 'Akun pembeli yang aktif', 'shopping-bag', null],
        ['Produk tayang', $metrics['Produk tayang'], 'Lihat produk di katalog', 'cube', route('catalog.index')],
    ];
@endphp

<x-dashboard.shell title="Dashboard Admin" eyebrow="Ringkasan Admin"
    description="Pantau akun, produk yang tayang, dan pembaruan harga pasar.">
    <x-slot:actions>
        <flux:button variant="primary" icon-trailing="arrow-right" :href="route('prices.index')">Lihat Harga Pasar</flux:button>
    </x-slot:actions>

    <x-dashboard.metrics :metrics="$cards" aria-label="Jumlah pengguna aktif dan produk tayang" />

    <x-dashboard.section heading-id="dashboard-sync-heading" title="Sinkronisasi PIHPS">
        @if ($lastSuccessfulSync)
            @php
                $lastSuccessfulSyncAt = CarbonImmutable::parse($lastSuccessfulSync)->settings(['locale' => 'id']);
            @endphp
            <p class="mb-4 text-sm text-ink-muted">
                Sinkronisasi terakhir yang berhasil pada
                <time datetime="{{ $lastSuccessfulSyncAt->toIso8601String() }}">{{ $lastSuccessfulSyncAt->translatedFormat('j F Y, H.i') }} WITA</time>.
            </p>
        @endif

        @if ($syncRuns->isEmpty())
            <x-dashboard.empty icon="arrow-path" title="Belum ada riwayat sinkronisasi.">
                Belum ada sinkronisasi yang berhasil.
            </x-dashboard.empty>
        @else
            @unless ($lastSuccessfulSync)
                <p class="mb-4 text-sm text-ink-muted">Belum ada sinkronisasi yang berhasil.</p>
            @endunless

            <ul class="space-y-4">
                @foreach ($syncRuns as $run)
                    @php
                        $startedAt = CarbonImmutable::parse($run->started_at)->settings(['locale' => 'id']);
                        $statusLabel = match ($run->status) {
                            'success' => 'Berhasil',
                            'failed' => 'Gagal',
                            'running' => 'Sedang berjalan',
                            default => 'Status tidak diketahui',
                        };
                    @endphp
                    <li class="dashboard-card-hover rounded-panel border border-line bg-surface p-4 sm:p-5">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <time class="text-xs text-ink-muted" datetime="{{ $startedAt->toIso8601String() }}">{{ $startedAt->translatedFormat('j F Y, H.i') }} WITA</time>
                            <span @class([
                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-primary-soft text-success' => $run->status === 'success',
                                'bg-warning-soft text-danger' => $run->status === 'failed',
                                'bg-background text-ink-muted' => ! in_array($run->status, ['success', 'failed'], true),
                            ])>{{ $statusLabel }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-control bg-primary-soft text-primary">
                                    <flux:icon.arrow-path class="size-5" aria-hidden="true" />
                                </span>
                                <h3 class="font-semibold">{{ PihpsBaliPrices::REGIONS[$run->region]['name'] ?? $run->region }}</h3>
                            </div>
                            <dl class="flex flex-wrap gap-x-4 gap-y-1 text-sm tabular-nums">
                                <div class="flex gap-1">
                                    <dt class="text-ink-muted">Harga baru</dt>
                                    <dd class="font-semibold">{{ $run->inserted }}</dd>
                                </div>
                                <div class="flex gap-1">
                                    <dt class="text-ink-muted">Direvisi</dt>
                                    <dd class="font-semibold">{{ $run->updated }}</dd>
                                </div>
                            </dl>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-dashboard.section>
</x-dashboard.shell>
