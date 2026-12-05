<x-ui.panel class="space-y-4" data-field-step="0" aria-labelledby="field-map-title">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-xl font-semibold" id="field-map-title" tabindex="-1">Temukan lahan, tandai batasnya</h2><p class="mt-1 text-sm text-ink-muted" id="polygon-summary" aria-live="polite">Tandai minimal 3 sudut lahan pada peta.</p></div>
    </div>
    <div class="field-search">
        <flux:input id="field-place-search" label="Cari desa, tempat, atau koordinat di Bali" placeholder="Munggu, Badung atau -8.54, 115.12" data-field-place-input autocomplete="off" maxlength="120" />
        <flux:button type="button" icon="magnifying-glass" class="min-h-11" data-field-place-search disabled>Cari</flux:button>
    </div>
    <p data-field-search-status class="text-sm text-ink-muted" role="status" aria-live="polite"></p>
    <div data-field-search-results class="field-search-results" aria-label="Hasil pencarian lokasi"></div>
    <div class="flex flex-wrap items-center gap-3">
        <flux:button type="button" variant="primary" icon="map-pin" class="min-h-11" disabled data-field-map-locate aria-describedby="field-location-status"><span data-field-map-locate-label>Gunakan lokasi saya</span></flux:button>
        <p class="min-w-0 flex-[1_1_14rem] text-sm text-ink-muted" id="field-location-status" role="status" aria-live="polite" aria-atomic="true" data-field-map-location-status>Gunakan lokasi perangkat jika sedang berada di lahan.</p>
    </div>
    <input type="hidden" id="polygon-geojson-input" name="polygon_geojson" value="{{ is_string($geojsonValue) ? $geojsonValue : '' }}">
    <div class="relative z-0 h-80 w-full overflow-hidden rounded-control border border-line bg-background sm:h-[28rem]" data-field-map-editor data-geojson-target="#polygon-geojson-input" data-summary-target="#polygon-summary" data-district-centers='@json($districtCenters)' data-search-url="{{ route('petani.fields.location.search') }}" aria-label="Peta interaktif untuk menandai batas lahan"></div>
    <div class="flex flex-wrap gap-2"><flux:button type="button" class="min-h-11" data-field-map-center>Pusat kabupaten</flux:button><flux:button type="button" class="min-h-11" data-field-map-undo>Urungkan titik terakhir</flux:button><flux:button type="button" class="min-h-11" data-field-map-clear>Reset batas</flux:button></div>
    <div class="flex flex-wrap items-end gap-3"><flux:select label="Pilih titik batas" data-field-vertex-list><option value="">Belum ada titik</option></flux:select><flux:button type="button" class="min-h-11" data-field-vertex-remove disabled>Hapus titik dipilih</flux:button></div>
    <p class="text-sm text-ink-muted">Ketuk peta untuk menambah sudut. Tarik titik untuk memperbaiki batas, atau pilih titik lalu hapus.</p>
    <details><summary class="min-h-11 cursor-pointer text-xs text-ink-muted">Panduan keyboard</summary><p class="text-sm text-ink-muted">Fokuskan titik batas dengan Tab. Gunakan tombol panah untuk menggeser titik; Shift untuk perpindahan lebih besar.</p></details>
    <p class="text-xs text-ink-muted">Luas dihitung dari batas yang Anda tandai. Pencarian tempat: <a class="underline" href="https://photon.komoot.io/" target="_blank" rel="noopener">Photon</a> · © <a class="underline" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>. Nama tempat belum tentu menunjukkan batas lahan.</p>
    <noscript><p class="text-sm text-warning">Aktifkan JavaScript untuk mencari lokasi dan menandai peta.</p></noscript>
</x-ui.panel>
