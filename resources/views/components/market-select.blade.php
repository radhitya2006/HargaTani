@props(['name', 'label', 'options', 'value', 'searchable' => false, 'images' => [], 'hint' => null])

<div class="market-select" data-market-select @if($searchable) data-searchable @endif>
    <label for="{{ $name }}">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}">
        @foreach ($options as $key => $option)
            <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $option }}</option>
        @endforeach
    </select>
    <div class="market-select-enhanced {{ $images ? 'market-select-with-images' : '' }}" hidden>
        <div class="market-select-control">
            @if ($images)
                <img class="market-select-current-image" src="{{ $images[$value] }}" alt="" width="36" height="36">
            @endif
            <input id="{{ $name }}-input" type="text" role="combobox" aria-autocomplete="{{ $searchable ? 'list' : 'none' }}"
                aria-expanded="false" aria-controls="{{ $name }}-options" autocomplete="off" spellcheck="false"
                @if(!$searchable) readonly @endif placeholder="{{ ($searchable ? 'Cari ' : 'Pilih ').strtolower($label) }}…">
            <flux:icon.chevron-down aria-hidden="true" class="market-select-chevron" />
        </div>
        <div class="market-select-popup" hidden>
            <p class="market-select-hint">{{ $hint ?? ($searchable ? 'Ketik untuk mencari '.strtolower($label) : 'Rentang riwayat harga') }}</p>
            <ul id="{{ $name }}-options" role="listbox" aria-label="{{ $label }}">
                @foreach ($options as $key => $option)
                    <li id="{{ $name }}-option-{{ $loop->index }}" role="option" data-value="{{ $key }}" aria-selected="{{ (string) $value === (string) $key ? 'true' : 'false' }}">
                        @isset($images[$key])
                            <img src="{{ $images[$key] }}" alt="" width="40" height="40" loading="lazy">
                        @endisset
                        <span>{{ $option }}</span>
                        <flux:icon.check aria-hidden="true" class="market-select-check" />
                    </li>
                @endforeach
            </ul>
            <p class="market-select-empty" role="status" hidden>Tidak ditemukan. Coba nama lain.</p>
        </div>
    </div>
</div>
