@php
    $role = auth()->user()->role;
    $roleDashboard = $role->value.'.dashboard';
    $isPetani = $role === \App\Enums\Role::Petani;
    $isAdmin = $role === \App\Enums\Role::Admin;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="ht-app min-h-svh" x-data="{ menuOpen: false, wide: window.innerWidth >= 1024 }"
        x-on:resize.window="wide = window.innerWidth >= 1024; if (wide) menuOpen = false"
        x-on:keydown.escape.window="if (menuOpen) { menuOpen = false; $nextTick(() => $refs.navTrigger.focus()) }">
        <x-skip-link />
        <button type="button" class="workspace-backdrop" x-cloak x-show="menuOpen && !wide"
            x-on:click="menuOpen = false; $nextTick(() => $refs.navTrigger.focus())" aria-label="Tutup menu navigasi"></button>
        <aside class="workspace-sidebar" aria-label="Navigasi ruang {{ $role->label() }}" id="ht-sidebar"
            x-ref="workspaceNav"
            x-bind:data-open="menuOpen ? 'true' : null" x-bind:inert="!wide && !menuOpen"
            x-on:keydown.tab="if (!wide && menuOpen) { const nodes = [...$el.querySelectorAll('a[href],button:not([disabled])')].filter(el => el.getClientRects().length); const first = nodes[0]; const last = nodes[nodes.length - 1]; if ($event.shiftKey && document.activeElement === first) { $event.preventDefault(); last.focus() } else if (!$event.shiftKey && document.activeElement === last) { $event.preventDefault(); first.focus() } }"
            x-on:click="if ($event.target.closest('a[href]')) menuOpen = false">
            <div class="workspace-brand-row">
                <a class="workspace-brand" href="{{ route($roleDashboard) }}" aria-label="HargaTani, dashboard" wire:navigate>
                    <img src="{{ asset('brand/remake-logo.png') }}" alt="HargaTani" width="2172" height="724">
                </a>
                <button type="button" class="ht-button workspace-close" x-on:click="menuOpen = false; $nextTick(() => $refs.navTrigger.focus())" aria-label="Tutup menu">
                    <flux:icon.x-mark class="size-5" />
                </button>
            </div>
            <p class="workspace-role">Ruang {{ $role->label() }}</p>

                <flux:sidebar.nav aria-label="Navigasi utama">
                    <flux:sidebar.group class="grid">
                        <flux:sidebar.item icon="layout-grid" class="min-h-11" :href="route($roleDashboard)"
                            :current="request()->routeIs($roleDashboard) || ($isAdmin && request()->routeIs('dashboard'))" wire:navigate>
                            Dashboard {{ $role->label() }}
                        </flux:sidebar.item>
                        @if ($isPetani)
                            <flux:sidebar.item icon="cube" class="min-h-11" :href="route('petani.products.index')" :current="request()->routeIs('petani.products.*')" wire:navigate>
                                Produk Saya
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="map" class="min-h-11" :href="route('petani.fields.index')" :current="request()->routeIs('petani.fields.*')">
                                Pantau Lahan
                            </flux:sidebar.item>
                        @endif
                        @if ($isAdmin)
                            <flux:sidebar.item icon="users" class="min-h-11" :href="route('admin.team.index')" :current="request()->routeIs('admin.team.*')">Anggota Tim</flux:sidebar.item>
                        @endif
                        <flux:sidebar.item icon="shopping-bag" class="min-h-11" :href="route('catalog.index')" :current="request()->routeIs('catalog.*')">
                            Hasil Panen
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" class="min-h-11" :href="route('market.monitor')" :current="request()->routeIs('prices.*', 'market.monitor')">
                            Harga Pasar
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="newspaper" class="min-h-11" :href="route('news.index')" :current="request()->routeIs('news.*')">Berita Pertanian</flux:sidebar.item>
                        <flux:sidebar.item icon="arrows-right-left" class="min-h-11" :href="route('market.compare')" :current="request()->routeIs('market.compare')">Bandingkan Wilayah</flux:sidebar.item>
                        @can('use-selling-price-calculator')
                            <flux:sidebar.item icon="calculator" class="min-h-11" :href="route('calculator.show')" :current="request()->routeIs('calculator.*')">
                                Kalkulator Harga Jual
                            </flux:sidebar.item>
                        @endcan
                        @unless ($isAdmin)
                            <flux:sidebar.item icon="clipboard-document-list" class="min-h-11" :href="route('orders.index')" :current="request()->routeIs('orders.*')" wire:navigate>
                                {{ $isPetani ? 'Pesanan Masuk' : 'Pesanan Saya' }}
                            </flux:sidebar.item>
                        @endunless
                        <flux:sidebar.item icon="cog" class="min-h-11" :href="route('profile.edit')" :current="request()->routeIs('profile.*', 'security.*')" wire:navigate>
                            Pengaturan akun
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                </flux:sidebar.nav>

            <nav class="workspace-public-links" aria-label="Jelajahi HargaTani">
                <a href="{{ route('home') }}"><flux:icon.arrow-up-right class="size-4" /> Kembali ke Beranda</a>
            </nav>
        </aside>
        <flux:header class="ht-site-header workspace-header ht-glass" x-bind:inert="menuOpen && !wide">
            <button type="button" class="ht-button workspace-menu-trigger" aria-label="Buka menu navigasi"
                aria-controls="ht-sidebar" x-bind:aria-expanded="menuOpen.toString()" x-ref="navTrigger"
                x-on:click="menuOpen = !menuOpen; if (menuOpen) $nextTick(() => $refs.workspaceNav.querySelector('a').focus())">
                <flux:icon.bars-3 class="size-5" />
            </button>
            <a class="workspace-home" href="{{ route('home') }}" aria-label="HargaTani, beranda"><img src="{{ asset('brand/remake-logo.png') }}" alt="HargaTani" width="2172" height="724"></a>
            <span class="workspace-header-context">{{ $title ?? 'Ruang '.$role->label() }}</span>
            <flux:spacer />

            <x-theme-toggle compact />
            <x-account-menu />
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-farm-chat-widget x-bind:inert="menuOpen && !wide" />
        @fluxScripts
    </body>
</html>
