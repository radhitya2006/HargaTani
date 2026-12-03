@use('App\Services\BmkgWeatherService')
@use('App\Support\NdviCalculator')

@php
    $ndviData = $context['ndvi'];
    $latestObs = $ndviData['latest'];
    $freshness = $ndviData['freshness'];
    $delta = $ndviData['delta'];
    $fieldInfo = $context['field'];
@endphp

<x-layouts::app :title="$field->name">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('petani.fields.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary">
                <flux:icon.arrow-left class="size-4" /> Pantau Lahan
            </a>
            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('petani.fields.edit', $field)">Edit Lahan</flux:button>
                <form action="{{ route('petani.fields.destroy', $field) }}" method="POST"
                    onsubmit="return confirm('Hapus lahan ini beserta seluruh riwayat pantauannya?')">
                    @csrf
                    @method('DELETE')
                    <flux:button type="submit" variant="danger">Hapus</flux:button>
                </form>
            </div>
        </div>

        <x-ui.page-heading :title="$field->name"
            :description="$fieldInfo['crop_name'].' · '.$field->district.', Bali · Luas '.number_format($fieldInfo['area_hectares'], 2, ',', '.').' ha'" />
        <x-field-tabs :$field />
        <div class="flex flex-wrap items-center gap-3 text-sm"><a class="ht-link inline-flex min-h-11 items-center underline" href="{{ route('petani.fields.journal', $field) }}">Catat kegiatan dan biaya</a><a class="ht-link inline-flex min-h-11 items-center underline" href="{{ route('petani.fields.tasks', $field) }}">{{ $pendingTasks }} tindakan belum selesai</a></div>

        @if (session('status'))
            <p role="status" class="rounded-control bg-primary-soft px-4 py-3 text-sm font-medium text-success">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-control bg-warning-soft px-4 py-3 text-sm text-danger">
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan kondisi lahan">
            <x-ui.panel>
                <p class="text-xs font-medium text-ink-muted">Umur Tanaman</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">{{ $fieldInfo['crop_age_days'] }} hari</p>
                <p class="mt-1 text-xs text-ink-muted">
                    Tanam {{ $field->planted_on->translatedFormat('j F Y') }}
                    @if ($fieldInfo['typical_cycle_days'])
                        · Panen ±{{ $fieldInfo['typical_cycle_days'] }} hari
                    @endif
                </p>
            </x-ui.panel>

            <x-ui.panel>
                <p class="text-xs font-medium text-ink-muted">Indikator Kehijauan (NDVI)</p>
                @if ($latestObs)
                    <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($latestObs['ndvi'], 3, ',', '.') }}</p>
                    <p class="mt-1 text-xs font-medium text-primary">{{ $latestObs['classification']['label'] }}</p>
                @else
                    <p class="mt-1 text-lg font-semibold text-ink-muted">Belum ada data</p>
                    <p class="mt-1 text-xs text-ink-muted">Catat atau cek citra satelit di bawah</p>
                @endif
            </x-ui.panel>

            <x-ui.panel>
                <p class="text-xs font-medium text-ink-muted">Perubahan Kondisi</p>
                @if ($delta !== null)
                    <p class="mt-1 text-2xl font-bold tabular-nums">
                        {{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 3, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">Dibanding {{ \Carbon\CarbonImmutable::parse($ndviData['previous']['observed_on'])->translatedFormat('j M Y') }}</p>
                @else
                    <p class="mt-1 text-lg font-semibold text-ink-muted">Belum ada pembanding</p>
                    <p class="mt-1 text-xs text-ink-muted">Perlu minimal 2 tanggal data</p>
                @endif
            </x-ui.panel>

            <x-ui.panel>
                <p class="text-xs font-medium text-ink-muted">Pembaruan Data Satelit</p>
                <p class="mt-1 text-sm font-semibold">{{ $freshness['label'] }}</p>
                <p class="mt-1 text-xs text-ink-muted">
                    @if ($latestObs)
                        Foto {{ \Carbon\CarbonImmutable::parse($latestObs['observed_on'])->translatedFormat('j M Y') }} · Bukan pemantauan langsung
                    @else
                        Foto satelit diperbarui tiap ±5 hari (bukan realtime).
                    @endif
                </p>
            </x-ui.panel>
        </section>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <x-ui.panel class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Peta Lokasi Lahan</h2>
                    <span class="text-xs text-ink-muted tabular-nums">
                        {{ $fieldInfo['centroid_lat'] }}, {{ $fieldInfo['centroid_lng'] }}
                    </span>
                </div>
                <div class="relative z-0 h-72 w-full overflow-hidden rounded-control border border-line bg-background"
                    data-field-map-view
                    data-geojson='@json($field->polygon_geojson)'
                    data-centroid-lat="{{ $field->centroid_lat }}"
                    data-centroid-lng="{{ $field->centroid_lng }}"
                    data-field-label="{{ $field->name }} ({{ number_format($fieldInfo['area_hectares'], 2, ',', '.') }} ha)"></div>
                @if (filled($field->notes))
                    <p class="text-sm text-ink-muted">{{ $field->notes }}</p>
                @endif
            </x-ui.panel>

            <x-ui.panel class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold">Prakiraan Cuaca (BMKG)</h2>
                        <p class="text-xs text-ink-muted">
                            {{ $latestWeather?->location_label ?? $field->district }}
                        </p>
                    </div>
                    <form action="{{ route('petani.fields.weather.sync', $field) }}" method="POST">
                        @csrf
                        <flux:button type="submit" size="sm" icon="arrow-path">Perbarui Cuaca</flux:button>
                    </form>
                </div>

                @if ($latestWeather)
                    <dl class="grid grid-cols-2 gap-3 rounded-control border border-line bg-background p-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-ink-muted">Cuaca</dt>
                            <dd class="font-semibold">{{ $latestWeather->weather_desc ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Suhu</dt>
                            <dd class="font-semibold tabular-nums">{{ $latestWeather->temperature_c ?? '—' }} °C</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Kelembapan</dt>
                            <dd class="font-semibold tabular-nums">{{ $latestWeather->humidity_pct ?? '—' }}%</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Curah Hujan</dt>
                            <dd class="font-semibold tabular-nums">{{ $latestWeather->precipitation_mm ?? '0' }} mm</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Awan</dt>
                            <dd class="font-semibold tabular-nums">{{ $latestWeather->cloud_cover_pct ?? '—' }}%</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-ink-muted">Angin</dt>
                            <dd class="font-semibold tabular-nums">{{ $latestWeather->wind_speed_kmh ?? '—' }} km/jam</dd>
                        </div>
                    </dl>

                    @if (! empty($latestWeather->forecast_summary))
                        <div class="space-y-2">
                            <h3 class="text-xs font-semibold tracking-wide text-ink-muted uppercase">Prakiraan Terdekat</h3>
                            <div class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                @foreach (array_slice($latestWeather->forecast_summary, 0, 4) as $slot)
                                    <div class="rounded-control border border-line p-2">
                                        <p class="font-semibold tabular-nums">
                                            {{ \Carbon\CarbonImmutable::parse($slot['local_datetime'])->translatedFormat('d M H.i') }}
                                        </p>
                                        <p class="mt-0.5 text-ink-muted">{{ $slot['weather_desc'] ?? '—' }}</p>
                                        <p class="mt-0.5 tabular-nums">{{ $slot['t'] ?? '—' }}°C · Hujan {{ $slot['tp'] ?? 0 }} mm</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <p class="text-xs text-ink-muted">
                        Sumber: <a href="{{ BmkgWeatherService::SOURCE_URL }}" class="ht-link underline">BMKG Open Data</a>
                        · Diperbarui {{ $latestWeather->fetched_at->setTimezone('Asia/Makassar')->translatedFormat('j M Y, H.i') }} WITA
                    </p>
                @else
                    <p class="text-sm text-ink-muted">Belum ada data cuaca. Klik "Perbarui Cuaca" untuk mengambil info cuaca BMKG.</p>
                @endif
            </x-ui.panel>
        </div>

        <x-ui.panel class="space-y-5" id="saran-ai">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Saran Perawatan Tanaman (Gemini AI)</h2>
                    <p class="text-xs text-ink-muted">
                        Ringkasan dan saran tindakan berdasarkan kehijauan tanaman, umur tanaman, cuaca, dan lima catatan teks terbaru. Foto jurnal tidak dikirim ke AI.
                    </p>
                </div>
                <form action="{{ route('petani.fields.recommendations.generate', $field) }}" method="POST">
                    @csrf
                    <flux:button type="submit" variant="primary" icon="sparkles" :disabled="! $geminiAvailable">
                        {{ $latestRecommendation ? 'Perbarui Saran AI' : 'Minta Saran AI' }}
                    </flux:button>
                </form>
            </div>

            @if (! $geminiAvailable)
                <p class="rounded-control bg-warning-soft px-4 py-3 text-sm text-warning">
                    Saran AI belum aktif karena <code>GEMINI_API_KEY</code> di file <code>.env</code> belum diisi.
                </p>
            @endif

            @if ($field->recommendation_stale)
                <p role="status" class="rounded-control bg-warning-soft px-4 py-3 text-sm text-warning">
                    Ada pembaruan data ({{ match ($field->recommendation_stale_reason) {
                        'significant_ndvi_change' => 'perubahan kondisi daun cukup besar',
                        'relevant_weather_change' => 'perubahan cuaca signifikan',
                        'journal_update' => 'catatan lapangan berubah',
                        default => 'data satelit terbaru',
                    } }}). Klik "Perbarui Saran AI" untuk melihat saran terbaru.
                </p>
            @endif

            @if ($latestRecommendation)
                <div class="space-y-4 rounded-control border border-line bg-background p-4 sm:p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-primary-soft px-2.5 py-1 text-xs font-semibold text-primary">Dibuat oleh Gemini AI</span>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-primary-soft text-success' => $latestRecommendation->condition_level === 'baik',
                            'bg-warning-soft text-warning' => $latestRecommendation->condition_level === 'perlu_pantauan',
                            'bg-warning-soft text-danger' => $latestRecommendation->condition_level === 'waspada',
                        ])>Kondisi: {{ $latestRecommendation->conditionLabel() }}</span>
                        <span class="rounded-full border border-line bg-surface px-2.5 py-1 text-xs font-semibold">
                            Keyakinan: {{ $latestRecommendation->confidenceLabel() }}
                        </span>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-warning-soft text-warning' => $latestRecommendation->field_inspection_needed,
                            'bg-surface text-ink-muted border border-line' => ! $latestRecommendation->field_inspection_needed,
                        ])>
                            {{ $latestRecommendation->field_inspection_needed ? 'Perlu cek langsung ke lahan' : 'Belum perlu cek mendadak' }}
                        </span>
                    </div>

                    <p class="text-sm leading-relaxed">{{ $latestRecommendation->summary }}</p>

                    @if ($latestRecommendation->confidence_note || $latestRecommendation->inspection_reason)
                        <div class="grid gap-2 text-xs text-ink-muted sm:grid-cols-2">
                            @if ($latestRecommendation->confidence_note)
                                <p><strong>Catatan:</strong> {{ $latestRecommendation->confidence_note }}</p>
                            @endif
                            @if ($latestRecommendation->inspection_reason)
                                <p><strong>Alasan cek lahan:</strong> {{ $latestRecommendation->inspection_reason }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                        <div>
                            <h3 class="text-sm font-semibold">Kemungkinan Penyebab</h3>
                            <ul class="mt-2 list-disc space-y-1 ps-5 text-sm text-ink-muted">
                                @foreach ($latestRecommendation->possible_factors as $factor)
                                    <li>{{ $factor }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold">Langkah yang Disarankan</h3>
                            <ul class="mt-2 space-y-4 text-sm">
                                @foreach ($latestRecommendation->recommended_actions as $action)
                                    <li class="space-y-2"><p>{{ $action }}</p>
                                        @if(in_array($loop->index, $adoptedActions, true))<a class="ht-link inline-flex min-h-11 items-center underline" href="{{ route('petani.fields.tasks', $field) }}">Sudah di daftar tindakan</a>
                                        @else<form action="{{ route('petani.fields.tasks.adopt', $field) }}" method="POST">@csrf<input type="hidden" name="recommendation_id" value="{{ $latestRecommendation->id }}"><input type="hidden" name="action_index" value="{{ $loop->index }}"><flux:button type="submit" size="sm" class="min-h-11">Masukkan ke daftar tindakan</flux:button></form>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <p class="border-t border-line pt-3 text-xs text-ink-muted">
                        Diperbarui {{ $latestRecommendation->generated_at->setTimezone('Asia/Makassar')->translatedFormat('j M Y, H.i') }} WITA
                        · Saran ini sebagai bahan pertimbangan; tetap sesuaikan dengan kondisi nyata di kebun.
                    </p>
                </div>
            @else
                <p class="text-sm text-ink-muted">
                    Belum ada saran perawatan. Perbarui cuaca dan catat data kondisi tanaman terlebih dahulu, lalu klik "Minta Saran AI".
                </p>
            @endif
        </x-ui.panel>

        <x-ui.panel class="space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Indikator Kehijauan dari Satelit</h2>
                    <p class="text-xs text-ink-muted">
                        NDVI menunjukkan kehijauan vegetasi, bukan pengukuran kesuburan tanah atau diagnosis penyakit. Ketersediaan citra bergantung pada tanggal perekaman dan awan; bukan siaran langsung.
                    </p>
                </div>
                <form action="{{ route('petani.fields.observations.sync', $field) }}" method="POST">
                    @csrf
                    <flux:button type="submit" variant="primary" icon="arrow-path">
                        Ambil Data Satelit Terbaru
                    </flux:button>
                </form>
            </div>

            @if (! empty($stacScenes))
                <div class="space-y-2 rounded-control border border-line bg-background p-4">
                    <h3 class="text-sm font-semibold">Foto Satelit Terbaru di Lokasi Lahan Anda</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-line text-ink-muted">
                                    <th class="py-2 pe-3">Tanggal Foto</th>
                                    <th class="py-2 pe-3">Kode Citra</th>
                                    <th class="py-2 pe-3">Awan</th>
                                    <th class="py-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($stacScenes as $scene)
                                    <tr>
                                        <td class="py-2 pe-3 tabular-nums">{{ $scene['observed_on'] }}</td>
                                        <td class="py-2 pe-3 font-mono">{{ $scene['scene_id'] }}</td>
                                        <td class="py-2 pe-3 tabular-nums">{{ $scene['cloud_cover_pct'] !== null ? $scene['cloud_cover_pct'].'%' : '—' }}</td>
                                        <td class="py-2">
                                            <button type="button" class="font-semibold text-primary underline"
                                                onclick="document.getElementById('obs-date').value='{{ $scene['observed_on'] }}';document.getElementById('obs-scene').value='{{ $scene['scene_id'] }}';document.getElementById('obs-cloud').value='{{ $scene['cloud_cover_pct'] ?? '' }}';document.getElementById('obs-b08').focus();">
                                                Pilih tanggal ini
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($chartSeries !== [])
                <div class="space-y-2">
                    <h3 class="text-sm font-semibold">Grafik Perkembangan Kehijauan Tanaman</h3>
                    <div class="h-64 w-full">
                        <canvas data-field-ndvi-chart='@json($chartSeries)' role="img"
                            aria-label="Grafik perkembangan kehijauan tanaman lahan {{ $field->name }}"></canvas>
                    </div>
                </div>
            @else
                <p class="rounded-control border border-line bg-background p-4 text-sm text-ink-muted">
                    Belum ada catatan kondisi tanaman. Klik <strong>Ambil Data Satelit Terbaru</strong> di atas untuk mengambil kondisi tanaman secara otomatis dari citra satelit.
                </p>
            @endif

            <details @if ($errors->hasAny(['observed_on', 'b08_nir', 'b04_red', 'cloud_cover_pct', 'scene_id'])) open @endif>
                <summary class="cursor-pointer text-xs text-ink-muted">Catat data satelit secara manual (opsional)</summary>
                <form action="{{ route('petani.fields.observations.store', $field) }}" method="POST"
                    class="mt-3 space-y-4 rounded-control border border-line bg-background p-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div class="grid gap-1">
                            <label for="obs-date" class="text-xs font-medium">Tanggal foto</label>
                            <input id="obs-date" name="observed_on" type="date" required max="{{ today()->toDateString() }}"
                                value="{{ old('observed_on', today()->toDateString()) }}"
                                class="min-h-11 rounded-control border border-control-line bg-surface px-3 text-sm">
                        </div>
                        <div class="grid gap-1">
                            <label for="obs-b08" class="text-xs font-medium">Nilai B08 (Inframerah)</label>
                            <input id="obs-b08" name="b08_nir" type="number" step="0.0001" min="0" max="10000" required
                                value="{{ old('b08_nir') }}" placeholder="Mis. 0.42"
                                class="min-h-11 rounded-control border border-control-line bg-surface px-3 text-sm tabular-nums">
                        </div>
                        <div class="grid gap-1">
                            <label for="obs-b04" class="text-xs font-medium">Nilai B04 (Merah)</label>
                            <input id="obs-b04" name="b04_red" type="number" step="0.0001" min="0" max="10000" required
                                value="{{ old('b04_red') }}" placeholder="Mis. 0.11"
                                class="min-h-11 rounded-control border border-control-line bg-surface px-3 text-sm tabular-nums">
                        </div>
                        <div class="grid gap-1">
                            <label for="obs-cloud" class="text-xs font-medium">Tutupan awan (%)</label>
                            <input id="obs-cloud" name="cloud_cover_pct" type="number" step="0.01" min="0" max="100"
                                value="{{ old('cloud_cover_pct') }}" placeholder="Opsional"
                                class="min-h-11 rounded-control border border-control-line bg-surface px-3 text-sm tabular-nums">
                        </div>
                        <div class="grid gap-1">
                            <label for="obs-scene" class="text-xs font-medium">Kode citra (opsional)</label>
                            <input id="obs-scene" name="scene_id" type="text" maxlength="120"
                                value="{{ old('scene_id') }}" placeholder="Opsional"
                                class="min-h-11 rounded-control border border-control-line bg-surface px-3 text-sm">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        @if ($geminiAvailable)
                            <label class="inline-flex items-center gap-2 text-xs text-ink-muted">
                                <input type="checkbox" name="auto_recommend" value="1" class="accent-[var(--forest)]">
                                Perbarui saran AI otomatis setelah disimpan
                            </label>
                        @else
                            <span></span>
                        @endif
                        <flux:button type="submit" variant="primary">Simpan &amp; Hitung Kondisi</flux:button>
                    </div>
                </form>
            </details>

            @if ($observations->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" aria-label="Riwayat kondisi kehijauan tanaman">
                        <thead>
                            <tr class="border-b border-line text-xs text-ink-muted">
                                <th class="py-2.5 pe-4">Tanggal</th>
                                <th class="py-2.5 pe-4">Skor Kehijauan (NDVI)</th>
                                <th class="py-2.5 pe-4">Kondisi Tanaman</th>
                                <th class="py-2.5 pe-4">Awan</th>
                                <th class="py-2.5">Sumber</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line tabular-nums">
                            @foreach ($observations as $obs)
                                @php($obsClass = NdviCalculator::classify((float) $obs->ndvi))
                                <tr>
                                    <td class="py-2.5 pe-4">{{ $obs->observed_on->translatedFormat('j M Y') }}</td>
                                    <td class="py-2.5 pe-4 font-semibold">{{ number_format((float) $obs->ndvi, 3, ',', '.') }}</td>
                                    <td class="py-2.5 pe-4">{{ $obsClass['label'] }}</td>
                                    <td class="py-2.5 pe-4">{{ $obs->cloud_cover_pct !== null ? number_format((float) $obs->cloud_cover_pct, 1, ',', '.').'%' : '—' }}</td>
                                    <td class="py-2.5 text-xs text-ink-muted">{{ $obs->sourceLabel() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.panel>
    </div>
</x-layouts::app>
