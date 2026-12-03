@props(['title' => null])

@auth
    <x-layouts::app :$title>{{ $slot }}</x-layouts::app>
@else
    <x-layouts::public :$title>{{ $slot }}</x-layouts::public>
@endauth
