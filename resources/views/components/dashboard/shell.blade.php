@props(['title', 'eyebrow', 'description'])

<x-layouts::app :$title>
    <div class="space-y-8">
        <header>
            <p class="mb-2 text-xs font-bold tracking-[.16em] text-primary uppercase">{{ $eyebrow }}</p>
            <x-ui.page-heading :title="'Halo, '.str(auth()->user()->name)->trim()->before(' ').'.'" :$description>
                <x-slot:actions>{{ $actions }}</x-slot:actions>
            </x-ui.page-heading>
        </header>

        {{ $slot }}
    </div>
</x-layouts::app>
