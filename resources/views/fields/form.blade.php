@php
    $title = $field ? 'Edit Lahan' : 'Tambah Lahan';
    $fieldValue = static function (string $key, mixed $default = null): string {
        $val = old($key, $default);

        return is_scalar($val) ? (string) $val : '';
    };
    $selectedCrop = $fieldValue('crop_type', $field?->crop_type);
    $selectedDistrict = $fieldValue('district', $field?->district ?? $defaultDistrict);
    $geojsonValue = old('polygon_geojson', $field ? json_encode($field->polygon_geojson) : '');
@endphp

<x-layouts::app :title="$title">
    <div class="space-y-6">
        <a href="{{ $field ? route('petani.fields.show', $field) : route('petani.fields.index') }}"
            class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary">
            <flux:icon.arrow-left class="size-4" /> {{ $field ? 'Kembali ke detail lahan' : 'Pantau Lahan' }}
        </a>

        <x-ui.page-heading :title="$title"
            description="Tandai batas sawah atau kebun Anda di peta, lalu isi jenis tanaman dan tanggal tanam." />

        <form action="{{ $field ? route('petani.fields.update', $field) : route('petani.fields.store') }}"
            method="POST" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
            @csrf
            @if ($field)
                @method('PATCH')
            @endif

            <x-ui.panel class="space-y-5">
                <flux:input name="name" label="Nama lahan" :value="$fieldValue('name', $field?->name)"
                    placeholder="Contoh: Sawah Subak Munggu Blok A" required maxlength="120" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select name="crop_type" label="Jenis tanaman" required>
                        <option value="" disabled @selected(! $selectedCrop)>Pilih tanaman</option>
                        @foreach ($crops as $slug => $crop)
                            <option value="{{ $slug }}" @selected($selectedCrop === $slug)>{{ $crop['name'] }}</option>
                        @endforeach
                    </flux:select>

                    <flux:input name="planted_on" label="Tanggal tanam" type="date" required
                        :max="today()->toDateString()"
                        :value="$fieldValue('planted_on', $field?->planted_on->toDateString())" />
                </div>

                <flux:select name="district" label="Kabupaten/kota (Bali)" required>
                    @foreach ($districts as $option)
                        <option value="{{ $option }}" @selected($selectedDistrict === $option)>{{ $option }}</option>
                    @endforeach
                </flux:select>

                <flux:textarea name="notes" label="Catatan lahan (opsional)" rows="3" maxlength="500"
                    placeholder="Misal: irigasi teknis, jenis bibit, atau kondisi saluran air.">{{ $fieldValue('notes', $field?->notes) }}</flux:textarea>

                <details @if (old('bmkg_adm4') || $errors->has('bmkg_adm4')) open @endif>
                    <summary class="cursor-pointer text-xs text-ink-muted">Pengaturan kode wilayah cuaca BMKG (opsional)</summary>
                    <div class="mt-3">
                        <flux:input name="bmkg_adm4" label="Kode wilayah BMKG ADM4"
                            :value="$fieldValue('bmkg_adm4', $field?->bmkg_adm4)"
                            placeholder="Otomatis dari kabupaten"
                            description="Kosongkan untuk memakai wilayah default kabupaten." />
                    </div>
                </details>

                <input type="hidden" id="polygon-geojson-input" name="polygon_geojson"
                    value="{{ is_string($geojsonValue) ? $geojsonValue : '' }}">

                @error('polygon_geojson')
                    <p class="rounded-control bg-warning-soft px-3 py-2 text-sm text-danger" role="alert">{{ $message }}</p>
                @enderror

                <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                    {{ $field ? 'Simpan perubahan' : 'Simpan & pantau lahan' }}
                </flux:button>
            </x-ui.panel>

            <x-ui.panel class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold">Peta Lokasi &amp; Batas Lahan</h2>
                        <p class="text-sm text-ink-muted" id="polygon-summary">
                            Klik minimal 3 titik di sekeliling lahan pada peta.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <flux:button type="button" size="sm" data-field-map-center>Pusat kabupaten</flux:button>
                        <flux:button type="button" size="sm" data-field-map-undo>Hapus titik</flux:button>
                        <flux:button type="button" size="sm" data-field-map-clear>Reset</flux:button>
                    </div>
                </div>

                <div class="relative z-0 h-80 w-full overflow-hidden rounded-control border border-line bg-background sm:h-[26rem]"
                    data-field-map-editor
                    data-geojson-target="#polygon-geojson-input"
                    data-summary-target="#polygon-summary"
                    data-district-centers='@json($districtCenters)'
                    aria-label="Peta interaktif untuk menandai batas lahan"></div>

                <p class="text-xs text-ink-muted">
                    Luas lahan dihitung otomatis dari titik batas yang Anda tandai di peta.
                </p>
            </x-ui.panel>
        </form>
    </div>
</x-layouts::app>
