@props(['title', 'description'])

<x-layouts::app :$title>
    <div class="space-y-8">
        <header>
            <x-ui.page-heading :title="'Halo, '.str(auth()->user()->name)->trim()->before(' ').'.'" :$description>
                <x-slot:actions>{{ $actions }}</x-slot:actions>
            </x-ui.page-heading>
        </header>

        {{ $slot }}
    </div>
</x-layouts::app>
