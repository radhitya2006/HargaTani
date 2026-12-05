<x-layouts::app title="Anggota Tim">
    <div class="space-y-6">
        <x-ui.page-heading title="Anggota Tim" description="Isi empat profil untuk bagian pengenalan tim di paling bawah beranda.">
            <x-slot:actions><a class="ht-button" href="{{ route('home') }}#tim">Lihat di beranda <flux:icon.arrow-up-right class="size-4" /></a></x-slot:actions>
        </x-ui.page-heading>
        @if (session('status'))<div role="status" class="rounded-xl bg-primary/10 p-4 text-sm">{{ session('status') }}</div>@endif
        <p class="text-sm text-ink-muted">Foto dan informasi yang disimpan dapat dilihat semua pengunjung. Gunakan foto yang sudah disetujui anggota. Urutan tampil mengikuti anggota 1 sampai 4.</p>
        <div class="team-editor-grid">
            @for ($slot = 1; $slot <= 4; $slot++)
                @php($member = $members->get($slot))
                @php($bag = $errors->getBag('member'.$slot))
                @php($editing = (int) old('slot') === $slot)
                <x-ui.panel id="anggota-{{ $slot }}" class="space-y-5 scroll-mt-28">
                    <h2 class="text-xl font-semibold">Anggota {{ $slot }}</h2>
                    <form action="{{ route('admin.team.update', $slot) }}" method="POST" enctype="multipart/form-data" class="space-y-4" x-data="{ preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }">
                        @csrf @method('PUT')<input type="hidden" name="slot" value="{{ $slot }}">
                        <div class="team-editor-photo">
                            @if ($member?->photo_path)<img x-show="!preview" src="{{ route('team.photo', ['slot' => $slot, 'v' => md5($member->photo_path)]) }}" alt="Foto {{ $member->name }}" width="240" height="300">@else<div x-show="!preview" class="team-editor-placeholder"><flux:icon.user class="size-12" /><span>Belum ada foto</span></div>@endif
                            <template x-if="preview"><img x-bind:src="preview" alt="Pratinjau foto baru" width="240" height="300"></template>
                        </div>
                        <div class="space-y-2"><label for="photo-{{ $slot }}" class="text-sm font-medium">Foto anggota (opsional)</label><input id="photo-{{ $slot }}" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="team-photo-input" aria-describedby="photo-help-{{ $slot }}{{ $bag->has('photo') ? ' photo-error-'.$slot : '' }}" @if($bag->has('photo')) aria-invalid="true" @endif x-on:change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"><p id="photo-help-{{ $slot }}" class="text-xs text-ink-muted">JPG, PNG, atau WebP · maksimal 5 MB. Foto tegak paling sesuai.</p>@if ($bag->has('photo'))<p id="photo-error-{{ $slot }}" role="alert" class="text-sm text-danger">{{ $bag->first('photo') }}</p>@endif</div>
                        @if ($member?->photo_path)<flux:checkbox name="remove_photo" value="1" label="Hapus foto yang tersimpan" description="Jika mengunggah foto baru, foto baru yang digunakan." />@endif
                        @foreach (['name' => ['Nama lengkap', 120], 'nim' => ['NIM', 40], 'role' => ['Peran dalam pembuatan website', 200]] as $key => [$label, $max])
                            <div class="space-y-2"><label for="{{ $key }}-{{ $slot }}" class="text-sm font-medium">{{ $label }}</label><input id="{{ $key }}-{{ $slot }}" class="team-text-input" name="{{ $key }}" value="{{ $editing ? old($key) : $member?->$key }}" maxlength="{{ $max }}" autocomplete="off" required @if($bag->has($key)) aria-invalid="true" aria-describedby="{{ $key }}-error-{{ $slot }}" @endif>@if($bag->has($key))<p id="{{ $key }}-error-{{ $slot }}" role="alert" class="text-sm text-danger">{{ $bag->first($key) }}</p>@endif</div>
                        @endforeach
                        <flux:button type="submit" variant="primary" class="min-h-11">Simpan anggota {{ $slot }}</flux:button>
                    </form>
                    @if ($member)<form action="{{ route('admin.team.destroy', $slot) }}" method="POST" onsubmit="return confirm('Kosongkan profil anggota ini beserta fotonya?')">@csrf @method('DELETE')<flux:button type="submit" class="min-h-11">Kosongkan profil</flux:button></form>@endif
                </x-ui.panel>
            @endfor
        </div>
    </div>
</x-layouts::app>
