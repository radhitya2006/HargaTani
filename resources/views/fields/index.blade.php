@use('App\Support\NdviCalculator')

<x-layouts::app title="Pantau Lahan">
    <div class="space-y-6">
        <x-ui.page-heading title="Pantau Lahan"
            description="Pantau kehijauan tanaman, prakiraan cuaca, dan kegiatan untuk setiap sawah atau kebun Anda.">
            <x-slot:actions>
                <flux:button variant="primary" icon="plus" :href="route('petani.fields.create')">Tambah Lahan</flux:button>
            </x-slot:actions>
        </x-ui.page-heading>

        @if (session('status'))
            <p role="status" class="rounded-control bg-primary-soft px-4 py-3 text-sm font-medium text-success">{{ session('status') }}</p>
        @endif

        @if ($fields->isEmpty())
            <x-ui.empty-state icon="map" title="Belum ada lahan yang dipantau"
                description="Tandai lokasi sawah atau kebun Anda di peta, pilih tanaman dan tanggal tanam, lalu pantau kehijauan tanaman serta cuacanya.">
                <flux:button variant="primary" :href="route('petani.fields.create')">Tambah lahan pertama</flux:button>
            </x-ui.empty-state>
        @else
            <ul class="grid list-none gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($fields as $field)
                    @php
                        $obs = $field->latestObservation;
                        $weather = $field->latestWeather;
                        $rec = $field->latestRecommendation;
                        $ndviClass = $obs ? NdviCalculator::classify((float) $obs->ndvi) : null;
                        $freshness = NdviCalculator::freshness($obs?->observed_on);
                    @endphp
                    <li>
                        <x-ui.panel class="flex h-full flex-col gap-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-medium text-ink-muted">{{ $field->district }}, Bali · {{ number_format((float) $field->area_hectares, 2, ',', '.') }} ha</p>
                                    <h2 class="mt-1 text-lg font-semibold break-words">{{ $field->name }}</h2>
                                </div>
                                @if ($rec)
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-primary-soft text-success' => $rec->condition_level === 'baik',
                                        'bg-warning-soft text-warning' => $rec->condition_level === 'perlu_pantauan',
                                        'bg-warning-soft text-danger' => $rec->condition_level === 'waspada',
                                    ])>{{ $rec->conditionLabel() }}</span>
                                @endif
                            </div>

                            <dl class="grid grid-cols-2 gap-3 border-t border-line pt-3 text-sm">
                                <div>
                                    <dt class="text-ink-muted">Tanaman</dt>
                                    <dd class="mt-0.5 font-semibold">{{ $field->cropLabel() }}</dd>
                                    <dd class="text-xs text-ink-muted">Umur {{ $field->ageDays() }} hari</dd>
                                </div>
                                <div>
                                    <dt class="text-ink-muted">Kehijauan Tanaman</dt>
                                    @if ($obs)
                                        <dd class="mt-0.5 font-semibold tabular-nums">{{ number_format((float) $obs->ndvi, 3, ',', '.') }}</dd>
                                        <dd class="text-xs text-ink-muted">{{ $ndviClass['label'] }}</dd>
                                    @else
                                        <dd class="mt-0.5 text-ink-muted">Belum ada</dd>
                                    @endif
                                </div>
                                <div>
                                    <dt class="text-ink-muted">Prakiraan Cuaca</dt>
                                    @if ($weather)
                                        <dd class="mt-0.5 font-semibold">{{ $weather->weather_desc ?? '—' }}</dd>
                                        <dd class="text-xs text-ink-muted tabular-nums">{{ $weather->temperature_c }}°C · Lembap {{ $weather->humidity_pct }}%</dd>
                                    @else
                                        <dd class="mt-0.5 text-ink-muted">Belum diperbarui</dd>
                                    @endif
                                </div>
                                <div>
                                    <dt class="text-ink-muted">Pembaruan Citra</dt>
                                    <dd class="mt-0.5 text-xs text-ink-muted">{{ $freshness['label'] }}</dd>
                                </div>
                            </dl>

                            @if ($field->recommendation_stale)
                                <p class="rounded-control bg-warning-soft px-3 py-2 text-xs text-warning">
                                    Ada data baru. Buka lahan untuk memperbarui saran perawatan AI.
                                </p>
                            @endif

                            <flux:button class="mt-auto w-fit" :href="route('petani.fields.show', $field)">
                                Lihat Kondisi Lahan
                            </flux:button>
                            @if($field->pending_tasks_count > 0)<a class="ht-link inline-flex min-h-11 items-center text-sm underline" href="{{ route('petani.fields.tasks', $field) }}">{{ $field->pending_tasks_count }} tindakan belum selesai</a>@endif
                        </x-ui.panel>
                    </li>
                @endforeach
            </ul>

            {{ $fields->links() }}
        @endif
    </div>
</x-layouts::app>
