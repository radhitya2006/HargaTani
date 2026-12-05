@props(['sales', 'product' => null])

@php
    $money = fn ($value) => \App\Support\FarmerSales::money($value);
    $number = fn ($value, $decimals = 0) => number_format($value, $decimals, ',', '.');
    $today = now('Asia/Makassar')->toDateString();
    $dateParams = ['from' => $sales['from'], 'to' => $sales['to'], 'comparison' => $sales['comparison']];
    $filterUrl = $product ? route('petani.products.performance', $product) : route('petani.dashboard');
    $exportUrl = $product
        ? route('petani.products.performance.export', ['product' => $product->id] + $dateParams)
        : route('petani.sales.export', $dateParams);
    $assistantUrl = $product ? route('petani.products.performance.assistant', $product) : route('petani.sales.assistant');
    $metrics = [
        ['Total penjualan', $money($sales['current']['revenue']), $money($sales['previous']['revenue'])],
        ['Terjual', $number($sales['current']['quantity_units'] / 100, 2).' kg', $number($sales['previous']['quantity_units'] / 100, 2).' kg'],
        ['Pesanan selesai', $number($sales['current']['orders']), $number($sales['previous']['orders'])],
    ];
    $metrics[] = $product
        ? ['Kontribusi penjualan', $sales['share_percent'] === null ? 'Belum tersedia' : $number($sales['share_percent'], 1).'%', $sales['previous_share_percent'] === null ? 'belum tersedia' : $number($sales['previous_share_percent'], 1).'%']
        : ['Rata-rata pesanan', $money($sales['current']['average']), $money($sales['previous']['average'])];
@endphp

    <section class="sales-dashboard" aria-labelledby="sales-heading" data-sales-dashboard>
        @php
            $preset = request('period', request()->hasAny(['from', 'to']) ? 'custom' : 'this_month');
            $dateLabel = fn ($date) => $date ? \Carbon\CarbonImmutable::parse($date)->locale('id')->translatedFormat('j M Y') : '—';
            $hasSales = $sales['current']['orders'] + $sales['previous']['orders'] > 0;
        @endphp
        <div class="sales-heading">
            <h2 id="sales-heading" class="text-2xl font-semibold">{{ $product ? 'Performa penjualan' : 'Analisis Penjualan' }}</h2>
            <flux:button icon="arrow-down-tray" size="sm" :href="$exportUrl">Ekspor CSV</flux:button>
        </div>
        <div class="sales-panel sales-period">
            <form method="GET" action="{{ $filterUrl }}" data-sales-period-form>
                <div class="sales-period-controls">
                    <div>
                        <label for="sales-period">Periode</label>
                        <select id="sales-period" name="period" data-sales-period>
                            @foreach (['this_month' => 'Bulan ini', 'last_month' => 'Bulan lalu', 'last30' => '30 hari terakhir', 'custom' => 'Pilih tanggal'] as $value => $label)
                                <option value="{{ $value }}" @selected($preset === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sales-custom-dates" data-sales-custom @if ($preset !== 'custom') hidden @endif>
                        <div><label for="sales-from">Dari</label><input id="sales-from" name="from" type="date" value="{{ $sales['from'] }}" max="{{ $today }}" required @disabled($preset !== 'custom')></div>
                        <div><label for="sales-to">Sampai</label><input id="sales-to" name="to" type="date" value="{{ $sales['to'] }}" max="{{ $today }}" required @disabled($preset !== 'custom')></div>
                    </div>
                    <flux:button type="submit" variant="primary">Terapkan</flux:button>
                </div>
                @if ($errors->has('period') || $errors->has('from') || $errors->has('to'))
                    <p role="alert" class="mt-3 text-sm text-danger">{{ $errors->first('period') ?: ($errors->first('from') ?: $errors->first('to')) }}</p>
                @endif
            </form>
            <p class="sales-date-note">
                <strong>{{ $dateLabel($sales['from']) }} – {{ $dateLabel($sales['to']) }} ({{ $sales['days'] }} hari)</strong>
                <span>Dibandingkan {{ $dateLabel($sales['previous_from']) }} – {{ $dateLabel($sales['previous_to']) }} ({{ $sales['previous_days'] }} hari)</span>
            </p>
            <p class="sales-caption">{{ match ($sales['comparison']) { 'calendar' => 'Pembanding: tanggal sepadan bulan lalu.', 'full_month' => 'Pembanding: satu bulan kalender sebelumnya.', default => 'Pembanding: '.$sales['days'].' hari sebelumnya, menurut urutan hari.' } }}</p>
        </div>
        <div class="sales-stats">
            @foreach ($metrics as [$label, $value, $comparison])
                <article class="sales-panel sales-stat">
                    <h3>{{ $label }}</h3><p>{{ $value }}</p><small>Sebelumnya {{ $comparison }}</small>
                </article>
            @endforeach
        </div>
        <section class="sales-panel" aria-labelledby="sales-trend-heading">
            <div class="sales-heading">
                <div>
                    <h3 id="sales-trend-heading" class="text-lg font-semibold">Tren penjualan</h3>
                    <p class="sales-trend-note">
                        @if ($sales['delta'] === 0)
                            Sama dengan periode sebelumnya
                        @else
                            <span @class(['sales-change', 'sales-change-down' => $sales['delta'] < 0, 'sales-change-up' => $sales['delta'] > 0])>
                                Total {{ $sales['delta'] < 0 ? 'turun' : 'naik' }} {{ $money(abs($sales['delta'])) }}
                                @if ($sales['change_percent'] !== null) ({{ $number(abs($sales['change_percent']), 1) }}%) @endif
                            </span>
                            <span>dari periode sebelumnya</span>
                        @endif
                    </p>
                    @if ($sales['days'] !== $sales['previous_days'])
                        <p class="sales-caption">Jumlah hari berbeda. Rata-rata per hari: {{ $money($sales['current']['daily_average']) }}; sebelumnya {{ $money($sales['previous']['daily_average']) }}.</p>
                    @endif
                </div>
                <div class="sales-tabs" role="tablist" aria-label="Tampilan penjualan" data-sales-tabs hidden>
                    <button type="button" id="sales-chart-tab" role="tab" aria-controls="sales-chart-panel" aria-selected="true" data-sales-tab="chart">Grafik</button>
                    <button type="button" id="sales-table-tab" role="tab" aria-controls="sales-table-panel" aria-selected="false" tabindex="-1" data-sales-tab="table">Data harian</button>
                </div>
            </div>
            @if ($sales['current']['orders'] === 0)<p class="sales-empty">Belum ada pesanan selesai pada periode terpilih.</p>@endif
            <div id="sales-chart-panel" role="tabpanel" aria-labelledby="sales-chart-tab" data-sales-chart-wrap hidden>
                <canvas data-sales-chart='@json($sales["daily"])' role="img" aria-label="Grafik penjualan. Pilih tab Data harian untuk membaca angka."></canvas>
            </div>
            <div id="sales-table-panel" role="tabpanel" aria-labelledby="sales-table-tab" data-sales-table>
                <div class="sales-daily-scroll" tabindex="0" aria-label="Tabel penjualan harian">
                    <table class="sales-table">
                        <caption class="sr-only">Penjualan harian dan periode pembanding</caption>
                        <thead><tr><th scope="col">Hari ke</th><th scope="col">Tanggal</th><th scope="col">Penjualan</th><th scope="col">Pembanding</th><th scope="col">Penjualan</th></tr></thead>
                        <tbody>
                            @foreach ($sales['daily'] as $day)
                                <tr data-sales-day>
                                    <td>{{ $day['day'] }}</td><td>{{ $dateLabel($day['date']) }}</td><td>{{ $day['date'] ? $money($day['revenue']) : '—' }}</td>
                                    <td>{{ $dateLabel($day['previous_date']) }}</td><td>{{ $day['previous_date'] ? $money($day['previous_revenue']) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <nav class="sales-pagination" aria-label="Halaman data harian" data-sales-pagination hidden>
                    <p data-sales-page-status role="status" aria-live="polite"></p>
                    <div><button type="button" data-sales-page="-1" aria-label="Data harian sebelumnya">Sebelumnya</button><button type="button" data-sales-page="1" aria-label="Data harian berikutnya">Berikutnya</button></div>
                </nav>
            </div>
        </section>
        <div @class(['sales-analysis-grid', 'sales-analysis-grid-single' => $product !== null])>
            @if (! $product)
            <section class="sales-panel" aria-labelledby="sales-products-heading">
                <div class="sales-heading">
                    <h3 id="sales-products-heading" class="text-lg font-semibold">Kontribusi produk</h3>
                    <a href="{{ route('petani.products.index') }}" class="text-sm font-semibold text-primary underline underline-offset-4">Produk Saya</a>
                </div>
                <p class="sales-caption">Diurutkan berdasarkan nilai penjualan.</p>
                @if ($sales['products'] === [])
                    <p class="sales-empty">Belum ada produk terjual pada kedua periode.</p>
                @else
                    <div class="sales-products-scroll">
                        <table class="sales-table sales-products-table">
                            <thead><tr><th scope="col">Produk</th><th scope="col">Penjualan</th><th scope="col">Perubahan</th></tr></thead>
                            <tbody>
                                @foreach (array_slice($sales['products'], 0, 5) as $item)
                                    <tr>
                                        <th scope="row">
                                            <a href="{{ route('petani.products.performance', ['product' => $item['id'], 'period' => $preset] + $dateParams) }}">{{ $item['name'] }}</a>
                                            @if ($sales['share_percent'] !== null)
                                                <small>{{ $number($item['share'], 1) }}% dari total</small>
                                                <div class="sales-share" aria-hidden="true"><span style="width: {{ $item['share'] }}%"></span></div>
                                            @else
                                                <small>Kontribusi belum tersedia</small>
                                            @endif
                                        </th>
                                        <td><strong>{{ $money($item['revenue']) }}</strong><small>{{ $number($item['quantity_units'] / 100, 2) }} kg</small></td>
                                        <td><span @class(['sales-change', 'sales-change-down' => $item['delta'] < 0, 'sales-change-up' => $item['delta'] > 0])>{{ $item['delta'] < 0 ? '−' : ($item['delta'] > 0 ? '+' : '') }}{{ $money(abs($item['delta'])) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($sales['products']) > 5)<p class="sales-caption">5 dari {{ count($sales['products']) }} produk. Rincian lengkap tersedia di ekspor CSV.</p>@endif
                @endif
            </section>
            @endif
            <section class="sales-panel sales-assistant" aria-labelledby="sales-ai-heading" data-sales-ai>
                <div class="sales-heading">
                    <div class="flex items-center gap-2"><flux:icon.sparkles class="size-5 text-primary" aria-hidden="true" /><h3 id="sales-ai-heading" class="text-lg font-semibold">{{ $product ? 'Tanya performa produk' : 'Tanya laporan penjualan' }}</h3></div>
                    <button type="button" data-sales-clear class="sales-reset" hidden disabled>Mulai baru</button>
                </div>
                <p class="sales-caption">Tulis pertanyaan tentang laporan periode ini.</p>
                <div data-sales-ai-messages class="sales-ai-output" role="log" aria-live="polite" aria-atomic="false" aria-label="Percakapan analisis penjualan" tabindex="0">
                    <p class="sales-ai-placeholder">{{ $hasSales ? 'Pilih pertanyaan atau tulis pertanyaan Anda.' : 'Belum ada pesanan selesai pada periode ini. Coba pilih periode lain.' }}</p>
                </div>
                <div class="sales-prompts" data-sales-prompts hidden>
                    @foreach (($product ? [
                        'Ringkas produk' => 'Jelaskan performa penjualan produk ini.',
                        'Kontribusi' => 'Berapa kontribusi produk ini terhadap penjualan saya?',
                        'Apa yang berubah?' => 'Bandingkan penjualan produk ini dengan periode pembanding.',
                    ] : [
                        'Ringkas laporan' => 'Jelaskan perkembangan penjualan saya.',
                        'Produk utama' => 'Produk mana yang paling berpengaruh pada perubahan penjualan?',
                        'Apa yang berubah?' => 'Bandingkan jumlah pesanan dan rata-rata nilai pesanannya.',
                    ]) as $label => $question)
                        <button type="button" data-sales-question="{{ $question }}">{{ $label }}</button>
                    @endforeach
                </div>
                <form method="POST" action="{{ $assistantUrl }}" data-sales-ai-form class="sales-ai-form">
                    @csrf
                    <input type="hidden" name="from" value="{{ $sales['from'] }}"><input type="hidden" name="to" value="{{ $sales['to'] }}">
                    <input type="hidden" name="comparison" value="{{ $sales['comparison'] }}">
                    <label for="sales-question" class="sr-only">Pertanyaan tentang laporan</label>
                    <textarea id="sales-question" name="question" rows="2" maxlength="600" required placeholder="{{ $product ? 'Tanyakan tentang produk ini…' : 'Tanyakan tentang penjualan Anda…' }}"></textarea>
                    <flux:button type="submit" variant="primary" disabled>Kirim</flux:button>
                </form>
                <p data-sales-ai-status class="sales-caption" role="status" aria-live="polite"></p>
                <noscript><p class="sales-caption">Aktifkan JavaScript untuk menggunakan AI.</p></noscript>
            </section>
        </div>
        @if ($product)<p class="sales-caption">Kontribusi adalah bagian nilai penjualan produk ini dari total penjualan semua produk Anda pada periode yang sama.</p>@endif
        <p class="sales-caption">{{ $sales['facts']['limits'] }}</p>
        @if (isset($sales['facts']['limited']) && $hasSales)<p class="sales-caption">Data transaksi masih terbatas.</p>@endif
        @if ($sales['missing_history'] > 0)<p class="sales-caption">{{ $sales['missing_history'] }} pesanan tanpa tanggal selesai tidak dihitung.</p>@endif
    </section>
