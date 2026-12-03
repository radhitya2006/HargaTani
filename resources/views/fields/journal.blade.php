<x-layouts::app :title="'Jurnal '.$field->name">
    <div class="space-y-6 field-work-page">
        <x-ui.page-heading :title="'Jurnal '.$field->name" description="Catat kegiatan, foto lapangan, dan biaya yang benar-benar dikeluarkan." />
        <x-field-tabs :$field />
        <x-field-messages />
        <div class="field-work-layout">
            <x-ui.panel class="space-y-5">
                <h2 class="text-xl font-semibold">Catat kegiatan</h2>
                <form action="{{ route('petani.fields.journal.store', $field) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <flux:input type="date" name="occurred_on" label="Tanggal kegiatan" :value="old('occurred_on', today()->toDateString())" :max="today()->toDateString()" required />
                    <flux:select name="category" label="Jenis kegiatan / biaya" required>
                        @foreach($categories as $key => $label)<option value="{{ $key }}" @selected(old('category', 'pengamatan') === $key)>{{ $label }}</option>@endforeach
                    </flux:select>
                    <flux:textarea name="notes" label="Apa yang dilakukan atau ditemukan?" rows="4" maxlength="2000" required placeholder="Contoh: Membersihkan saluran air di sisi barat. Daun terlihat lebih hijau.">{{ old('notes') }}</flux:textarea>
                    <flux:input name="cost_rupiah" label="Biaya kegiatan (Rp)" inputmode="numeric" :value="old('cost_rupiah', '0')" required maxlength="10" description="Isi 0 jika tidak ada biaya. Gunakan rupiah bulat tanpa titik atau koma." />
                    <div class="grid gap-2"><label for="journal-photo" class="text-sm font-medium">Foto lapangan (opsional)</label><input id="journal-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="field-photo-input"><p class="text-xs text-ink-muted">JPG, PNG, atau WebP maksimal 5 MB. Foto hanya dapat dibuka pemilik lahan dan tidak dianalisis AI.</p></div>
                    <flux:button type="submit" variant="primary" class="min-h-11">Simpan catatan</flux:button>
                </form>
            </x-ui.panel>
            <div class="min-w-0 space-y-6">
                <x-ui.panel class="space-y-4">
                    <div class="flex flex-wrap justify-between gap-3"><div><h2 class="text-xl font-semibold">Biaya tercatat</h2><p class="mt-1 text-xs text-ink-muted">{{ $costs['count'] }} catatan pada rentang pilihan. Tidak termasuk biaya yang belum dicatat.</p></div><p class="text-2xl font-semibold tabular-nums">Rp{{ number_format($costs['total'], 0, ',', '.') }}</p></div>
                    <form method="GET" action="{{ route('petani.fields.journal', $field) }}" class="field-date-filter">
                        <flux:input type="date" name="mulai" label="Dari tanggal" :value="$dates['from']" :max="today()->toDateString()" />
                        <flux:input type="date" name="sampai" label="Sampai tanggal" :value="$dates['to']" :max="today()->toDateString()" />
                        <flux:button type="submit" class="min-h-11">Terapkan</flux:button>
                    </form>
                    @if ($costs['total'] > 0)
                        <dl class="field-cost-list">@foreach($costs['items'] as $key => $amount)@if($amount > 0)<div><dt>{{ \App\Support\HarvestCalculator::COST_ITEMS[$key] }}</dt><dd>Rp{{ number_format($amount, 0, ',', '.') }}</dd></div>@endif @endforeach</dl>
                        @if($costs['total'] <= 9999999999)
                            <flux:button variant="primary" :href="route('calculator.show', ['lahan' => $field->id, 'mulai' => $dates['from'], 'sampai' => $dates['to']])" icon="calculator" class="min-h-11">Periksa biaya di kalkulator</flux:button>
                            <p class="text-xs text-ink-muted">Rincian biaya akan terisi untuk diperiksa. Berat panen dan pilihan harga tetap Anda tentukan.</p>
                        @else<p class="text-sm text-warning">Persempit rentang tanggal agar total biaya tidak melebihi Rp9.999.999.999.</p>@endif
                    @else<p class="text-sm text-ink-muted">Belum ada biaya pada rentang ini. Catatan tanpa biaya tetap tampil di riwayat.</p>@endif
                </x-ui.panel>
                <section aria-labelledby="journal-history-title" class="space-y-3">
                    <h2 id="journal-history-title" class="text-xl font-semibold">Riwayat kegiatan</h2>
                    @forelse($entries as $entry)
                        <article class="field-journal-entry">
                            @if($entry->photo_path)<a href="{{ route('petani.fields.journal.photo', [$field, $entry]) }}" target="_blank" rel="noopener" aria-label="Buka foto catatan {{ $entry->occurred_on->translatedFormat('j F Y') }}"><img src="{{ route('petani.fields.journal.photo', [$field, $entry]) }}" loading="lazy" alt="Foto catatan lapangan {{ $entry->occurred_on->translatedFormat('j F Y') }}" width="320" height="240"></a>@endif
                            <div class="min-w-0 flex-1 space-y-2"><p class="text-xs text-ink-muted"><time datetime="{{ $entry->occurred_on->toDateString() }}">{{ $entry->occurred_on->translatedFormat('j F Y') }}</time> · {{ $categories[$entry->category] ?? 'Kegiatan lain' }}</p><p class="whitespace-pre-line break-words text-sm">{{ $entry->notes }}</p><p class="text-sm font-semibold tabular-nums">Biaya Rp{{ number_format($entry->cost_rupiah, 0, ',', '.') }}</p>
                            <form action="{{ route('petani.fields.journal.delete', [$field, $entry]) }}" method="POST" onsubmit="return confirm('Hapus catatan dan fotonya? Total biaya akan dihitung ulang.')">@csrf @method('DELETE')<flux:button type="submit" size="sm" class="min-h-11">Hapus catatan</flux:button></form></div>
                        </article>
                    @empty
                        <x-ui.empty-state icon="book-open" title="Belum ada catatan pada rentang ini" description="Tambahkan kegiatan pertama atau ubah rentang tanggal untuk melihat catatan lainnya." />
                    @endforelse
                    {{ $entries->links() }}
                </section>
            </div>
        </div>
    </div>
</x-layouts::app>
