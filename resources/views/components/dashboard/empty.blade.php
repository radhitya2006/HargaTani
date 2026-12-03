@props(['icon', 'title'])

<div class="workspace-empty">
    <flux:icon :name="$icon" aria-hidden="true" />
    <div>
        <p class="font-semibold">{{ $title }}</p>
        <p>{{ $slot }}</p>
    </div>
</div>
