@props(['metrics'])

<section {{ $attributes->class('grid gap-4 sm:grid-cols-2 xl:grid-cols-3') }}>
    @foreach ($metrics as [$label, $value, $description, $icon, $href])
        @php
            $tag = $href ? 'a' : 'div';
        @endphp
        <{{ $tag }} @if ($href) href="{{ $href }}" @endif
            class="dashboard-card-hover flex min-w-0 flex-col rounded-panel border border-line bg-surface p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-medium text-ink-muted">{{ $label }}</h2>
                <span class="grid size-9 shrink-0 place-items-center rounded-control bg-primary-soft text-primary">
                    <flux:icon :name="$icon" class="size-5" aria-hidden="true" />
                </span>
            </div>
            <p class="mt-4 text-[2.125rem] leading-none font-bold tracking-tight text-primary tabular-nums">{{ number_format($value, 0, ',', '.') }}</p>
            <p class="mt-2 flex items-center justify-between gap-2 text-xs text-ink-muted">
                {{ $description }}
                @if ($href)
                    <flux:icon.arrow-up-right class="size-3.5 shrink-0" aria-hidden="true" />
                @endif
            </p>
        </{{ $tag }}>
    @endforeach
</section>
