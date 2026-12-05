<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="ht-landing ht-public {{ request()->routeIs('home') ? 'ht-home-page' : '' }}" id="beranda"
    x-data="{ navOpen: false, wide: window.innerWidth >= 1100 }"
    x-on:resize.window="wide = window.innerWidth >= 1100; if (wide) navOpen = false"
    x-on:keydown.escape.window="if (navOpen) { navOpen = false; $refs.publicMenu.focus() }">
    <x-skip-link />
    <header class="ht-site-header public-header ht-glass" x-on:click.outside="navOpen = false">
        <x-landing-brand />
        <nav class="public-nav" id="public-navigation" aria-label="Navigasi utama" x-ref="publicNav"
            x-bind:data-open="navOpen ? 'true' : null" x-bind:inert="!wide && !navOpen"
            x-on:click="if ($event.target.closest('a[href]')) navOpen = false"
            x-on:focusout="if (!$el.contains($event.relatedTarget) && !$refs.publicMenu.contains($event.relatedTarget)) navOpen = false">
            <a href="{{ route('market.monitor') }}" @if(request()->routeIs('prices.*', 'market.monitor')) aria-current="page" @endif>Harga Pasar</a>
            <a href="{{ route('market.compare') }}" @if(request()->routeIs('market.compare')) aria-current="page" @endif>Bandingkan Wilayah</a>
            @can('use-selling-price-calculator')
                <a href="{{ route('calculator.show') }}" @if(request()->routeIs('calculator.*')) aria-current="page" @endif>Kalkulator Harga</a>
            @endcan
            <a href="{{ route('catalog.index') }}" @if(request()->routeIs('catalog.*')) aria-current="page" @endif>Hasil Panen</a>
            <a href="{{ route('news.index') }}" @if(request()->routeIs('news.*')) aria-current="page" @endif>Berita Pertanian</a>
        </nav>
        <div class="public-header-actions">
            <x-theme-toggle compact />
            @auth
                <x-account-menu show-dashboard />
            @else
                <a class="public-sign-in" href="{{ route('login') }}" aria-label="Masuk">
                    <flux:icon.user-circle class="size-5" /><span>Masuk</span>
                </a>
            @endauth
            <button type="button" class="ht-button public-menu-trigger" aria-label="Menu navigasi"
                aria-controls="public-navigation" x-bind:aria-expanded="navOpen.toString()" x-ref="publicMenu"
                x-on:click="navOpen = !navOpen; if (navOpen && $event.detail === 0) $nextTick(() => $refs.publicNav.querySelector('a').focus())">
                <flux:icon.bars-3 class="size-5" x-show="!navOpen" />
                <flux:icon.x-mark class="size-5" x-show="navOpen" x-cloak />
            </button>
        </div>
    </header>

    <div class="ht-landing-content">
        <main id="main-content" tabindex="-1">{{ $slot }}</main>
        <footer class="ht-footer">
            <div class="ht-wrap">
                <div class="ht-footer-grid">
                    <div><x-landing-brand class="ht-brand--on-dark" /><p>Harga lebih terbuka.<br>Panen lebih bermakna.</p></div>
                    <nav aria-label="Jelajahi">
                        <strong>Jelajahi</strong>
                        <a href="{{ route('market.monitor') }}">Harga Pasar</a>
                        <a href="{{ route('market.compare') }}">Bandingkan Wilayah</a>
                        <a href="{{ route('catalog.index') }}">Hasil Panen</a>
                        <a href="{{ route('news.index') }}">Berita Pertanian</a>
                        <a href="{{ route('home') }}#cara-kerja">Cara kerja</a>
                        <a href="{{ route('home') }}#tim">Tim HargaTani</a>
                    </nav>
                    <nav aria-label="Akun"><strong>Akun</strong>
                        @auth
                            <a href="{{ route('dashboard') }}">Dashboard</a>
                            <a href="{{ route('profile.edit') }}">Pengaturan</a>
                        @else
                            <a href="{{ route('login') }}">Masuk</a><a href="{{ route('register') }}">Daftar</a>
                        @endauth
                    </nav>
                    <aside class="ht-demo-note"><strong>Sumber data</strong><p>Harga pasar bersumber dari PIHPS. Harga jual dan stok diisi oleh petani.</p></aside>
                </div>
                <small class="ht-copyright">© {{ now()->year }} HargaTani. Tumbuh bersama, dari Bali.</small>
            </div>
        </footer>
    </div>
    <x-farm-chat-widget x-bind:inert="navOpen && !wide" />
    @fluxScripts
</body>
</html>
