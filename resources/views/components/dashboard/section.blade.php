@props(['headingId', 'title', 'href' => null, 'linkLabel' => null])

<section aria-labelledby="{{ $headingId }}" data-scroll-reveal {{ $attributes }}>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-x-4">
        <h2 id="{{ $headingId }}" class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
        @if ($href)
            <a href="{{ $href }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-primary hover:underline" wire:navigate>
                {{ $linkLabel }} <flux:icon.arrow-right class="size-4" aria-hidden="true" />
            </a>
        @endif
    </div>
    {{ $slot }}
</section>
