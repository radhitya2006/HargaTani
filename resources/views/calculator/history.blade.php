<x-layouts::app title="Riwayat Perhitungan">
    <div class="monitor-page">
        <x-ui.page-heading title="Riwayat perhitungan" description="Perhitungan disimpan bersama asumsi dan acuan harga pada saat disimpan."><x-slot:actions><a class="ht-button ht-primary" href="{{ route('calculator.show') }}">Perhitungan baru <flux:icon.plus class="size-4" /></a></x-slot:actions></x-ui.page-heading>
        <x-market-tabs />
        @if(session('status'))<p class="monitor-notice" role="status">{{ session('status') }}</p>@endif
        @forelse($calculations as $calculation)
            <article class="calculation-history">
                <div><h2>{{ $calculation->title }}</h2><p>{{ \App\Support\PriceCommodities::ALL[$calculation->inputs['komoditas']]['name'] }} · {{ \App\Services\PihpsBaliPrices::REGIONS[$calculation->inputs['daerah']]['name'] }}</p><time datetime="{{ $calculation->created_at->toIso8601String() }}">Disimpan {{ $calculation->created_at->timezone('Asia/Makassar')->translatedFormat('j F Y, H.i') }} WITA</time></div>
                <dl><div><dt>Biaya</dt><dd>Rp{{ number_format($calculation->result['base']['cost'], 0, ',', '.') }}</dd></div><div><dt>Hasil layak jual</dt><dd>{{ str_replace('.', ',', $calculation->result['base']['weight']) }} kg</dd></div><div><dt>Selisih pendapatan dan biaya</dt><dd>Rp{{ number_format($calculation->result['base']['profit'], 0, ',', '.') }}</dd></div></dl>
                <p class="monitor-help">Acuan saat disimpan: @if($calculation->reference)Rp{{ number_format($calculation->reference['price'], 0, ',', '.') }}/kg · {{ $calculation->reference['date'] }}@else belum tersedia @endif. Buka ulang untuk menghitung dengan acuan terbaru.</p>
                <div class="ui-page-actions"><a class="ht-button ht-primary" href="{{ route('calculator.show', ['tersimpan' => $calculation->id]) }}">Buka ulang</a><a class="ht-button" href="{{ route('calculator.export', $calculation->id) }}">Ekspor CSV</a><form action="{{ route('calculator.delete', $calculation->id) }}" method="POST" data-confirm-delete>@csrf @method('DELETE')<button class="ht-button" type="submit">Hapus</button></form></div>
            </article>
        @empty
            <x-ui.empty-state icon="calculator" title="Belum ada perhitungan tersimpan" description="Hitung biaya panen, lalu beri nama dan simpan hasilnya dari kalkulator." />
        @endforelse
        {{ $calculations->links() }}
    </div>
</x-layouts::app>
