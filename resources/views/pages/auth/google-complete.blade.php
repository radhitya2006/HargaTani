<x-layouts::auth.split title="Lengkapi akun" heading="Selamat bergabung." description="Akun Google sudah dikenali. Pilih peran Anda untuk melanjutkan.">
    <div class="auth-email-recipient"><flux:icon.user-circle class="size-5" aria-hidden="true" /><span>{{ $profile['name'] }}<small>{{ $profile['email'] }}</small></span></div>
    <form method="POST" action="{{ route('google.store') }}" class="ht-auth-form">
        @csrf
        <x-auth-role-picker :value="old('role', 'pembeli')" />
        <flux:button type="submit" variant="primary" class="ht-auth-submit" icon:trailing="arrow-right">Mulai menggunakan HargaTani</flux:button>
    </form>
    <x-slot:switch><a class="ht-auth-link" href="{{ route('login') }}">Kembali ke halaman masuk</a></x-slot:switch>
</x-layouts::auth.split>
