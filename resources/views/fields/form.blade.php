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
            method="POST" class="field-flow space-y-5" data-field-flow data-initial-step="{{ $errors->hasAny(['name', 'crop_type', 'planted_on', 'district', 'notes', 'bmkg_adm4']) ? 1 : 0 }}">
            @csrf
            @if ($field)
                @method('PATCH')
            @endif

            <ol class="field-flow-steps" data-field-step-nav hidden aria-label="Tahap penambahan lahan">
                @foreach(['Lokasi & batas', 'Informasi tanaman', 'Periksa & simpan'] as $step)
                    <li><button type="button" data-field-step-link="{{ $loop->index }}"><span aria-hidden="true">{{ $loop->iteration }}</span>{{ $step }}</button></li>
                @endforeach
            </ol>
            <x-field-messages />

            @include('fields.map-editor')

            <x-ui.panel class="space-y-5" data-field-step="1" aria-labelledby="field-details-title">
                <h2 class="text-xl font-semibold" id="field-details-title" tabindex="-1">Informasi tanaman dan lahan</h2>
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

            </x-ui.panel>

            <x-ui.panel class="space-y-5" data-field-step="2" hidden aria-labelledby="field-review-title">
                <h2 class="text-xl font-semibold" id="field-review-title" tabindex="-1">Periksa sebelum disimpan</h2>
                <dl class="field-review-list" data-field-review></dl>
                <p class="text-sm text-ink-muted">Pastikan batas pada peta sesuai lahan Anda. Luas merupakan perkiraan dari titik batas, bukan pengukuran sertifikat tanah.</p>
            </x-ui.panel>
            <p data-field-flow-status class="text-sm text-danger" role="status" aria-live="polite"></p>
            <div class="field-flow-controls">
                <flux:button type="button" data-field-previous hidden class="min-h-11">Kembali</flux:button>
                <flux:button type="button" variant="primary" data-field-next hidden class="min-h-11">Lanjut ke informasi tanaman</flux:button>
                <flux:button type="submit" variant="primary" data-field-save class="min-h-11">{{ $field ? 'Simpan perubahan' : 'Simpan & pantau lahan' }}</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
