@props(['title', 'description' => null, 'icon' => 'archive-box'])

<div {{ $attributes->class('ui-empty-state') }}>
    <span class="ui-empty-icon"><flux:icon :name="$icon" aria-hidden="true" /></span>
    <div class="ui-empty-copy">
        <h2>{{ $title }}</h2>
        @if ($description)<p>{{ $description }}</p>@endif
        @if ($slot->isNotEmpty())<div class="ui-empty-actions">{{ $slot }}</div>@endif
    </div>
</div>
