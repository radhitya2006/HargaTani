@props(['value' => 'pembeli'])

<fieldset class="auth-role-picker" @error('role') aria-describedby="role-error" @enderror>
    <legend>Daftar sebagai</legend>
    <div class="auth-role-options">
        <label for="role-pembeli">
            <input class="sr-only" id="role-pembeli" type="radio" name="role" value="pembeli" @checked($value === 'pembeli') required>
            <flux:icon.shopping-bag class="size-5" aria-hidden="true" />
            <span><strong>Pembeli</strong><small>Temukan hasil panen</small></span>
            <flux:icon.check-circle class="auth-role-check size-5" aria-hidden="true" />
        </label>
        <label for="role-petani">
            <input class="sr-only" id="role-petani" type="radio" name="role" value="petani" @checked($value === 'petani') required>
            <flux:icon.sun class="size-5" aria-hidden="true" />
            <span><strong>Petani</strong><small>Tawarkan hasil panen</small></span>
            <flux:icon.check-circle class="auth-role-check size-5" aria-hidden="true" />
        </label>
    </div>
    @error('role')<p id="role-error" class="auth-role-error" role="alert">{{ $message }}</p>@enderror
</fieldset>
