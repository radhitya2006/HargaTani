<section id="tim" class="home-team" aria-labelledby="team-title" data-home-scene="team">
    <div class="ht-wrap home-team-layout">
        <header class="home-team-intro">
            <h2 id="team-title">Di balik layar,<br><em>kita bertumbuh.</em></h2>
            <p>Kenali empat anggota tim di balik pengembangan HargaTani.</p>
            <nav class="home-team-nav" aria-label="Anggota tim HargaTani">
                @for ($slot = 1; $slot <= 4; $slot++)
                    <a href="#tim-anggota-{{ $slot }}" data-team-link="{{ $slot }}"><span class="home-team-dot" aria-hidden="true"></span><span class="home-team-nav-name">{{ $teamMembers->get($slot)?->name ?? 'Anggota '.$slot }}</span></a>
                @endfor
            </nav>
            @if (auth()->user()?->role === \App\Enums\Role::Admin)
                <a class="home-text-action" href="{{ route('admin.team.index') }}">Kelola profil tim <flux:icon.arrow-up-right class="size-4" /></a>
            @endif
        </header>
        <ol class="home-team-members">
            @for ($slot = 1; $slot <= 4; $slot++)
                @php($member = $teamMembers->get($slot))
                <li id="tim-anggota-{{ $slot }}" class="home-team-member" data-team-member="{{ $slot }}" tabindex="-1" aria-labelledby="member-name-{{ $slot }}">
                    <figure class="home-team-portrait">
                        @if ($member?->photo_path)
                            <img src="{{ route('team.photo', ['slot' => $slot, 'v' => md5($member->photo_path)]) }}" width="900" height="1125" loading="lazy" alt="Foto {{ $member->name }}">
                        @else
                            <div class="home-team-photo-empty"><flux:icon.user class="size-20" aria-hidden="true" /><p>Foto anggota {{ $slot }}<span>Belum ditambahkan</span></p></div>
                        @endif
                    </figure>
                    <div class="home-team-profile ht-glass">
                        <h3 id="member-name-{{ $slot }}">{{ $member?->name ?? 'Anggota '.$slot }}</h3>
                        @if ($member)
                            <p class="home-team-nim">NIM {{ $member->nim }}</p>
                            <p class="home-team-role">{{ $member->role }}</p>
                        @else
                            <p class="home-team-nim">Profil belum dilengkapi.</p>
                            <p class="home-team-role">Nama, NIM, dan peran akan tampil setelah diisi oleh admin.</p>
                        @endif
                    </div>
                </li>
            @endfor
        </ol>
    </div>
</section>
