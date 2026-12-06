@if ($paginator->hasPages())
    @php
        $controlClass = 'inline-flex h-11 min-w-11 items-center justify-center rounded-lg border px-2 text-sm font-semibold';
        $linkClass = $controlClass.' border-line bg-surface hover:border-primary hover:text-primary';
    @endphp

    <nav aria-label="Halaman hasil panen" class="mt-9 flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="{{ $controlClass }} border-line opacity-40" aria-hidden="true"><flux:icon.chevron-left class="size-4" /></span>
        @else
            <a class="{{ $linkClass }}" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                <flux:icon.chevron-left class="size-4" />
            </a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-ink-muted" aria-hidden="true">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span class="{{ $controlClass }} border-primary bg-primary text-accent-foreground" aria-current="page" aria-label="Halaman {{ $page }}">{{ $page }}</span>
                    @else
                        <a class="{{ $linkClass }}" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="{{ $linkClass }}" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                <flux:icon.chevron-right class="size-4" />
            </a>
        @else
            <span class="{{ $controlClass }} border-line opacity-40" aria-hidden="true"><flux:icon.chevron-right class="size-4" /></span>
        @endif
    </nav>
@endif
