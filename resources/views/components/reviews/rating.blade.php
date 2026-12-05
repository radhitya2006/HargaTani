@props(['stats'])

@if ($stats['count'] > 0)
    <p class="flex items-center gap-2" aria-label="Rating {{ $stats['average'] }} dari 5, dari {{ $stats['count'] }} ulasan">
        <flux:icon.star variant="solid" class="size-6 text-primary" aria-hidden="true" />
        <strong class="text-2xl">{{ number_format($stats['average'], 1, ',', '.') }}<span class="text-sm font-normal text-ink-muted">/5</span></strong>
        <span class="text-sm text-ink-muted">· {{ $stats['count'] }} ulasan</span>
    </p>
@endif
