<?php

use App\Concerns\ProfileValidationRules;
use App\Enums\Role;
use App\Support\BaliDistricts;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';
    public ?string $district = null;
    public ?string $address = null;
    public ?string $transaction_contact = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        if ($user->role !== Role::Admin) {
            $this->district = $user->district;
            $this->address = $user->address;
            $this->transaction_contact = $user->transaction_contact;
        }
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $this->authorize('update', $user);

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $rules = $this->profileRules($user->id);
        if ($user->role !== Role::Admin) {
            $rules['district'] = ['nullable', Rule::in(BaliDistricts::ALL)];
            $rules['address'] = ['nullable', 'string', 'max:250'];
            $rules['transaction_contact'] = ['nullable', 'string', 'max:120'];
        }

        $validated = $this->validate($rules);

        $user->fill($validated);
        if ($user->role !== Role::Admin) {
            $user->district = filled($this->district) ? $this->district : null;
            $user->address = filled($this->address) ? trim($this->address) : null;
            $user->transaction_contact = filled($this->transaction_contact) ? trim($this->transaction_contact) : null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

            </div>

            @if (auth()->user()->role !== \App\Enums\Role::Admin)
                <flux:select wire:model="district" label="Kabupaten/kota">
                    <option value="">Pilih kabupaten/kota</option>
                    @foreach (\App\Support\BaliDistricts::ALL as $districtOption)
                        <option value="{{ $districtOption }}">{{ $districtOption }}</option>
                    @endforeach
                </flux:select>

                <flux:textarea wire:model="address" label="Alamat lengkap" rows="2" maxlength="250"
                    :description="auth()->user()->role === \App\Enums\Role::Petani
                        ? 'Alamat default lokasi pengambilan hasil panen (desa/banjar, jalan, patokan).'
                        : 'Alamat pengiriman default saat Anda memilih pengantaran pesanan.'" />

                <flux:input wire:model="transaction_contact" label="Kontak transaksi" type="text" maxlength="120"
                    description="Nomor WhatsApp/telepon atau alamat email yang dibagikan kepada pihak terkait saat pesanan berstatus Diterima." />
            @endif

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full" data-test="update-profile-button">
                        {{ __('Save') }}
                    </flux:button>
                </div>

            </div>
        </form>

        <section class="my-8 border-t border-line pt-6" aria-labelledby="google-account-heading">
            <flux:heading id="google-account-heading">Akun Google</flux:heading>
            @error('google')<p class="mt-3 text-sm text-danger" role="alert">{{ $message }}</p>@enderror
            @if (session('status'))<p class="mt-3 text-sm" role="status">{{ session('status') }}</p>@endif
            @if (auth()->user()->google_id)
                <p class="mt-2 text-sm text-ink-muted">Akun sudah terhubung. Anda dapat masuk menggunakan Google.</p>
            @elseif (\App\Http\Controllers\GoogleAuthController::available())
                <p class="mt-2 mb-3 text-sm text-ink-muted">Hubungkan Google dengan alamat email yang sama. Anda akan diminta mengonfirmasi kata sandi.</p>
                <flux:button :href="route('google.link')">Hubungkan akun Google</flux:button>
            @else
                <p class="mt-2 text-sm text-ink-muted">Login Google belum diaktifkan.</p>
            @endif
        </section>
        <livewire:pages::settings.delete-user-form />
    </x-pages::settings.layout>
</section>
