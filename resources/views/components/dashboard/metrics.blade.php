@props(['metrics'])

<section {{ $attributes->class('buyer-summary') }}>
    @foreach ($metrics as [$label, $value, $description, $icon, $href])
        @php
            $tag = $href ? 'a' : 'div';
        @endphp
        <{{ $tag }} @if ($href) href="{{ $href }}" @endif>
            <h2>{{ $label }}</h2>
            <strong>{{ number_format($value, 0, ',', '.') }}</strong>
            <p>
                {{ $description }}
                @if ($href)
                    <flux:icon.arrow-up-right class="size-3.5 shrink-0" aria-hidden="true" />
                @endif
            </p>
        </{{ $tag }}>
    @endforeach
</section>
