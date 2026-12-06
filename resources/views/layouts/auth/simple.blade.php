@props(['title' => null])

<x-layouts::auth.split :$title>
    {{ $slot }}
</x-layouts::auth.split>
