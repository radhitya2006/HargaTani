<x-layouts::auth.split title="Daftar" heading="Tumbuh bersama HargaTani." description="Bergabung sebagai pembeli atau petani. Mulai dari hasil panen di sekitar Anda.">
    <x-google-auth-button label="Daftar dengan Google" />
    <div class="auth-method-divider"><span>atau daftar dengan email</span></div>
    <form method="POST" action="{{ route('register.store') }}" class="ht-auth-form auth-registration-form">
        @csrf

        <flux:input
            name="name"
            label="Nama lengkap"
            :value="old('name')"
            type="text"
            required
            autocomplete="name"
            placeholder="Masukkan nama lengkap"
        />

        <flux:input
            name="email"
            label="Alamat email"
            :value="old('email')"
            type="email"
            required
            autocomplete="email"
            placeholder="nama@email.com"
        />

        <x-auth-role-picker :value="old('role', 'pembeli')" />

        <div class="auth-password-grid">
        <flux:input
            name="password"
            label="Kata sandi"
            type="password"
            required
            autocomplete="new-password"
            placeholder="Buat kata sandi"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />
        <flux:input
            name="password_confirmation"
            label="Konfirmasi kata sandi"
            type="password"
            required
            autocomplete="new-password"
            placeholder="Ulangi kata sandi"
            passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
            viewable
        />
        </div>

        <p class="auth-service-note">Setelah mendaftar, akun langsung dapat digunakan.</p>

        <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="ht-auth-submit" data-test="register-user-button">
            Buat akun
        </flux:button>
    </form>

    <x-slot:switch>
        Sudah punya akun? <a class="ht-auth-link" href="{{ route('login') }}">Masuk</a>
    </x-slot:switch>
</x-layouts::auth.split>
