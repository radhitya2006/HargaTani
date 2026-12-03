@props(['icon', 'title'])

<x-ui.empty-state :$icon :$title :description="trim((string) $slot)" {{ $attributes }} />
