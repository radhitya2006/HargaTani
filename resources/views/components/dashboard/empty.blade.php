@props(['icon', 'title'])

<x-ui.panel class="border-dashed py-10! text-center shadow-none!">
    <flux:icon :name="$icon" class="mx-auto mb-3 size-8 text-primary" aria-hidden="true" />
    <p class="font-semibold">{{ $title }}</p>
    <p class="mt-2 text-sm text-ink-muted">{{ $slot }}</p>
</x-ui.panel>
