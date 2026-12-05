@use('App\Services\GeminiAssistant')
@php
    $formatPrice = fn ($amount) => $amount === null ? '—' : 'Rp'.number_format($amount, 0, ',', '.');
    $commodity = is_string($inputs['komoditas'] ?? null) ? $inputs['komoditas'] : '';
    $region = is_string($inputs['daerah'] ?? null) && isset($regions[$inputs['daerah']]) ? $inputs['daerah'] : 'bali';
    $value = fn ($key, $default = '') => is_scalar($inputs[$key] ?? null) ? $inputs[$key] : $default;
    $latest = $reference['latest'] ?? null;
    $base = $analysis['base'] ?? null;
    $scenario = $analysis['scenario'] ?? null;
    $mode = $value('mode', 'sederhana');
@endphp
<x-layouts::browse title="Kalkulator Usaha Tani">
    <div class="ht-wrap monitor-page calculator-page" data-calculator-page>
        <x-ui.page-heading title="Kalkulator usaha tani" description="Hitung biaya, harga jual, dan selisih pendapatan. Coba skenario sebelum menentukan pilihan.">
            <x-slot:actions>
                @auth
                    <a class="ht-button" href="{{ route('calculator.history') }}"><flux:icon.clock class="size-4" /> Riwayat perhitungan</a>
                @endauth
            </x-slot:actions>
        </x-ui.page-heading>
        <x-market-tabs :$commodity :$region />
        @if($journalSource ?? null)
            <section class="monitor-notice" aria-label="Biaya dari jurnal lahan"><h2 class="font-semibold">Biaya dari jurnal {{ $journalSource['field']->name }}</h2><p class="mt-2">{{ $journalSource['costs']['count'] }} catatan, {{ $journalSource['dates']['from'] }} sampai {{ $journalSource['dates']['to'] }}. Total Rp{{ number_format($journalSource['costs']['total'], 0, ',', '.') }}. Periksa rincian, pilih komoditas yang sesuai, lalu isi berat panen. Biaya belum tercatat tetap perlu ditambahkan.</p><a class="home-text-action" href="{{ route('petani.fields.journal', ['field' => $journalSource['field'], 'mulai' => $journalSource['dates']['from'], 'sampai' => $journalSource['dates']['to']]) }}">Kembali ke jurnal biaya</a></section>
        @endif
        <div class="calculator-layout">
            <form action="{{ route('calculator.calculate') }}" method="POST" class="calculator-form" data-calculator-form novalidate>
                @csrf
                <div class="calculator-form-section">
                    <h2>Rincian panen</h2><p>Biaya dalam rupiah bulat tanpa pemisah ribuan. Berat dan persentase menerima koma desimal.</p>
                    <div class="calculator-field-pair">
                        <div class="calc-field"><label for="komoditas">Komoditas</label><select id="komoditas" name="komoditas" required><option value="" disabled @selected(!isset($commodities[$commodity]))>Pilih komoditas</option>@foreach($commodities as $slug => $item)<option value="{{ $slug }}" @selected($commodity === $slug)>{{ $item['name'] }}</option>@endforeach</select></div>
                        <div class="calc-field"><label for="daerah">Wilayah harga acuan</label><select id="daerah" name="daerah">@foreach($regions as $slug => $item)<option value="{{ $slug }}" @selected($region === $slug)>{{ $item['name'] }}</option>@endforeach</select></div>
                    </div>
                    <fieldset><legend>Masukkan biaya sebagai</legend><div class="calculator-mode">@foreach(['sederhana' => 'Total biaya', 'terperinci' => 'Rincian biaya'] as $key => $label)<label><input type="radio" name="mode" value="{{ $key }}" @checked($mode === $key)> {{ $label }}</label>@endforeach</div></fieldset>
                    <div class="calc-field" data-cost-mode="sederhana" @if($mode !== 'sederhana') hidden @endif><label for="biaya_panen">Total biaya satu panen (Rp)</label><input id="biaya_panen" name="biaya_panen" type="text" inputmode="numeric" value="{{ $value('biaya_panen') }}" placeholder="Contoh: 2000000" maxlength="10"><small>Sertakan biaya produksi dan penjualan yang ingin diperhitungkan.</small></div>
                    <div data-cost-mode="terperinci" @if($mode !== 'terperinci') hidden @endif><div class="calculator-cost-grid">@foreach($costItems as $key => $label)<div class="calc-field"><label for="biaya-{{ $key }}">{{ $label }} (Rp)</label><input id="biaya-{{ $key }}" name="rincian[{{ $key }}]" type="text" inputmode="numeric" maxlength="10" value="{{ is_scalar($inputs['rincian'][$key] ?? null) ? $inputs['rincian'][$key] : '' }}" placeholder="0"></div>@endforeach</div><p class="monitor-help">Mode rincian memakai jumlah biaya di atas. Isian kosong dianggap nol.</p></div>
                    <div class="calculator-field-pair">
                        <div class="calc-field"><label for="jumlah_kg">Berat panen sebelum susut (kg)</label><input id="jumlah_kg" name="jumlah_kg" type="text" inputmode="decimal" value="{{ $value('jumlah_kg') }}" placeholder="Contoh: 250" required><small>Jika sudah memakai berat layak jual, isi susut 0%.</small></div>
                        <div class="calc-field"><label for="susut_persen">Susut / hasil tidak layak jual (%)</label><input id="susut_persen" name="susut_persen" type="text" inputmode="decimal" value="{{ $value('susut_persen', '0') }}"><small>Hasil dibulatkan sampai 0,01 kg.</small></div>
                    </div>
                    <details class="calculator-details" @if($value('bentuk_hasil') === 'gabah') open @endif><summary>Konversi gabah menjadi beras (khusus beras)</summary><p>Gunakan jika berat awal masih berupa gabah. Isi rendemen penggilingan Anda dan sertakan biaya pengolahan.</p><div class="calculator-field-pair">
                        <div class="calc-field"><label for="bentuk_hasil">Bentuk hasil</label><select id="bentuk_hasil" name="bentuk_hasil"><option value="langsung" @selected($value('bentuk_hasil', 'langsung') === 'langsung')>Sudah sesuai komoditas</option><option value="gabah" @selected($value('bentuk_hasil') === 'gabah')>Gabah → beras</option></select></div>
                        <div class="calc-field"><label for="rendemen_persen">Rendemen beras (%)</label><input id="rendemen_persen" name="rendemen_persen" type="text" inputmode="decimal" value="{{ $value('rendemen_persen') }}" placeholder="Isi hasil pengukuran Anda"><small>Wajib diisi saat konversi gabah dipilih. Persentase beras terhadap gabah setelah susut.</small></div>
                    </div></details>
                </div>
                <div class="calculator-form-section"><h2>Harga jual pilihan Anda</h2><div class="calculator-field-pair">
                    <div class="calc-field"><label for="tambahan_keuntungan">Tambahan terhadap biaya (%)</label><input id="tambahan_keuntungan" name="tambahan_keuntungan" type="text" inputmode="decimal" value="{{ $value('tambahan_keuntungan', '0') }}" required><small>Markup terhadap biaya, berbeda dari margin terhadap pendapatan.</small></div>
                    <div class="calc-field"><label for="harga-pilihan">Harga jual pilihan (Rp/kg)</label><input id="harga-pilihan" name="harga_jual" type="text" inputmode="numeric" maxlength="10" value="{{ $value('harga_jual') }}" placeholder="Otomatis memakai harga usulan"><small>Kosongkan untuk memakai harga usulan dari biaya dan tambahan di samping.</small></div>
                </div></div>
                <div class="calculator-form-section"><h2>Coba skenario</h2><p>Perubahan dihitung terhadap kondisi awal. Ini asumsi Anda, bukan prediksi.</p>
                    <div class="calculator-presets"><button type="button" class="ht-button" data-scenario-preset="harga">Harga turun 10%</button><button type="button" class="ht-button" data-scenario-preset="hasil">Hasil turun 10%</button><button type="button" class="ht-button" data-scenario-preset="biaya">Biaya naik 10%</button><button type="button" class="ht-button" data-scenario-preset="reset">Reset skenario</button></div>
                    <div class="calculator-field-pair">@foreach(['ubah_harga_persen' => 'Perubahan harga (%)', 'ubah_biaya_persen' => 'Perubahan biaya (%)', 'ubah_hasil_persen' => 'Perubahan hasil layak jual (%)', 'biaya_tambahan' => 'Biaya tambahan (Rp)'] as $key => $label)<div class="calc-field"><label for="{{ $key }}">{{ $label }}</label><input id="{{ $key }}" name="{{ $key }}" type="text" inputmode="{{ $key === 'biaya_tambahan' ? 'numeric' : 'decimal' }}" value="{{ $value($key, '0') }}"></div>@endforeach</div>
                    <p class="monitor-help">-10 berarti turun 10%. Biaya tambahan ditambahkan setelah persentase perubahan biaya.</p>
                </div>
                <div class="calculator-errors" role="alert" data-calculator-errors @if(!$validationErrors) hidden @endif>@if($validationErrors)<ul>@foreach($validationErrors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>@endif</div>
                <button class="ht-button ht-primary" type="submit" data-calculate-button>Hitung harga jual</button><p class="monitor-help" role="status" data-calculator-status></p>
                <noscript><style>[data-cost-mode][hidden]{display:block!important}[data-scenario-preset]{display:none}</style><p>Klik Hitung harga jual setelah mengubah isian. Total biaya atau rincian dipakai sesuai mode.</p></noscript>
            </form>
            <div class="calculator-results-column">
                <section class="calculator-results" aria-labelledby="calculator-result-title" data-calculator-results>
                    <h2 id="calculator-result-title">Hasil perhitungan</h2><p data-calculator-empty @if($analysis) hidden @endif>Isi rincian panen untuk melihat biaya dan harga usulan per kilogram.</p>
                    <div data-calculator-output @if(!$analysis) hidden @endif>
                        <dl class="calculator-result-summary"><div><dt>Biaya per kg</dt><dd data-result="costPerKg">{{ $formatPrice($result['costPerKg'] ?? null) }} <small>/kg</small></dd></div><div><dt>Harga usulan dari biaya</dt><dd data-result="suggestedPrice">{{ $formatPrice($result['suggestedPrice'] ?? null) }} <small>/kg</small></dd></div></dl>
                        <div class="monitor-table-scroll" tabindex="0" role="region" aria-label="Perbandingan hasil kondisi awal dan skenario"><table class="calculator-comparison"><caption class="sr-only">Hasil kondisi awal dan skenario</caption><thead><tr><th scope="col">Ukuran</th><th scope="col">Kondisi awal</th><th scope="col">Skenario</th></tr></thead><tbody>
                            @foreach(['cost' => 'Total biaya', 'weight' => 'Hasil layak jual', 'price' => 'Harga jual /kg', 'revenue' => 'Pendapatan', 'profit' => 'Selisih pendapatan dan biaya', 'breakEvenPrice' => 'Harga impas /kg', 'breakEvenKg' => 'Minimum terjual untuk impas', 'margin' => 'Margin penjualan'] as $key => $label)<tr @class(['calculator-profit' => $key === 'profit'])><th scope="row">{{ $label }}</th>@foreach(['base' => $base, 'scenario' => $scenario] as $prefix => $values)<td data-result="{{ $prefix.'.'.$key }}">@if(($values[$key] ?? null) === null) — @elseif(in_array($key, ['weight', 'breakEvenKg'])){{ str_replace('.', ',', $values[$key]) }} kg @elseif($key === 'margin'){{ str_replace('.', ',', $values[$key]) }}% @else{{ $formatPrice($values[$key]) }}@endif</td>@endforeach</tr>@endforeach
                        </tbody></table></div>
                        <p class="monitor-help">Seluruh hasil layak jual diasumsikan terjual. Hanya biaya yang diisi yang dihitung. Harga impas dibulatkan ke atas; minimum terjual dibulatkan ke atas sampai 0,01 kg.</p>
                        <div class="calculator-reference"><h3>Harga eceran pasar tradisional Bali</h3><p data-reference-name>{{ $regions[$region]['name'] }} · {{ $commodities[$commodity]['name'] ?? 'Pilih komoditas' }}</p><p data-reference-price>{{ $latest ? $formatPrice($latest['price']).' /kg' : 'Belum ada harga referensi untuk komoditas ini.' }}</p><p data-reference-date>@if($latest)<time datetime="{{ $latest['date']->toDateString() }}">{{ $latest['date']->translatedFormat('j F Y') }}</time>@endif</p>
                            <p data-reference-stale class="text-warning" @if(!($reference['isStale'] ?? false)) hidden @endif>Data terakhir berusia lebih dari tujuh hari kalender.</p>
                            <p data-reference-difference>@if($latest && $result)@php($difference = $result['suggestedPrice'] - $latest['price'])@if($difference === 0)Harga usulan sama dengan harga referensi.@else Harga usulan {{ $formatPrice(abs($difference)) }}/kg lebih {{ $difference > 0 ? 'tinggi' : 'rendah' }} dari harga referensi.@endif @endif</p>
                            <p class="monitor-help">Acuan eceran berbeda dari harga yang diterima petani. <a class="ht-link underline" href="{{ $sourceUrl }}">PIHPS Bank Indonesia</a></p>
                        </div>
                        @auth<form class="calculator-save" action="{{ route('calculator.save') }}" method="POST" data-calculation-save>@csrf<input type="hidden" name="calculation" value="{{ json_encode($inputs, JSON_UNESCAPED_UNICODE) }}"><label for="calculation-title">Nama perhitungan</label><input id="calculation-title" name="title" maxlength="100" required placeholder="Contoh: Panen cabai Desember"><button type="submit" class="ht-button">Simpan perhitungan</button></form>@else<p class="monitor-help"><a class="ht-link underline" href="{{ route('login') }}">Masuk</a> untuk menyimpan riwayat dan mengekspor perhitungan. Kalkulator tetap bisa digunakan tanpa akun.</p>@endauth
                    </div>
                </section>
                <section class="calculator-assistant" data-calculator-assistant data-url="{{ route('calculator.assistant') }}" aria-labelledby="calculator-ai-title">
                    <h2 id="calculator-ai-title"><flux:icon.sparkles class="size-5" /> Pendamping AI</h2><p>Minta penjelasan atau susun skenario dengan bahasa sehari-hari. Angka dihitung oleh kalkulator HargaTani.</p>
                    @if(GeminiAssistant::available())<form data-calculator-ai-form hidden><label for="calculator-question">Pertanyaan atau rincian biaya</label><textarea id="calculator-question" name="question" rows="3" maxlength="500" placeholder="Contoh: Kalau harga turun 10% dan transportasi bertambah Rp100.000?"></textarea><div class="ui-page-actions"><button class="ht-button" type="submit" name="task" value="explain">Jelaskan hasil</button><button class="ht-button" type="submit" name="task" value="scenario">Coba skenario</button><button class="ht-button" type="submit" name="task" value="fill">Susun isian</button></div></form>
                        <p class="monitor-help">Untuk Susun isian, sebutkan total biaya dan berat panen. Skenario menerima perubahan persentase dan biaya tambahan rupiah. Rincian ini dikirim ke Gemini hanya saat Anda meminta bantuan; periksa usulan sebelum menerapkannya.</p><p role="status" data-calculator-ai-status></p><div class="calculator-ai-answer" data-calculator-ai-answer hidden></div><button class="ht-button ht-primary" type="button" data-calculator-ai-apply hidden>Terapkan isian usulan</button><noscript><p>Pendamping AI membutuhkan JavaScript. Perhitungan manual tetap tersedia.</p></noscript>
                    @else<p class="monitor-notice">AI belum dikonfigurasi. Perhitungan dan simulasi manual tetap tersedia.</p>@endif
                </section>
            </div>
        </div>
    </div>
</x-layouts::browse>
