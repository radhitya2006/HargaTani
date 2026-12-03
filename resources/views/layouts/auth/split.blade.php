@props(['title' => null, 'heading' => null, 'description' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="ht-auth">
        <x-skip-link />

        <div class="auth-landscape" aria-hidden="true">
            <img class="ht-auth-photo" src="{{ asset('images/remake/auth.webp') }}" width="1122" height="1402" alt="">
        </div>

        <header class="auth-topbar">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="HargaTani, beranda">
                <img src="{{ asset('brand/remake-logo.png') }}" alt="HargaTani" width="2172" height="724">
            </a>
            <div class="auth-toolbar ht-glass">
                <a href="{{ route('home') }}" class="ht-auth-back" aria-label="Kembali ke beranda">
                    <flux:icon.arrow-left class="size-4" />
                    <span>Kembali ke beranda</span>
                </a>
                <x-theme-toggle compact />
            </div>
        </header>

        <div class="ht-auth-story">
            <div class="ht-auth-story-copy">
                <p class="ht-auth-tagline">Dari tanah Bali,<br><em>untuk hari esok.</em></p>
                <p class="ht-auth-story-description">
                    Kenali harga, temukan peluang, dan bangun hubungan yang lebih dekat dengan hasil panen lokal.
                </p>
            </div>
        </div>

        <main id="main-content" tabindex="-1" class="ht-auth-main">
            <div class="ht-auth-content ht-glass">
                @if ($heading)
                    <header class="ht-auth-heading">
                        <h1>{{ $heading }}</h1>
                        <div>{{ $description }}</div>
                    </header>
                    <x-auth-session-status :status="session('status')" />
                    @error('google')<p class="auth-info auth-info-error" role="alert">{{ $message }}</p>@enderror
                @endif

                {{ $slot }}

                @isset($switch)
                    <div class="ht-auth-switch">{{ $switch }}</div>
                @endisset
            </div>
        </main>


        @fluxScripts
    </body>
</html>
