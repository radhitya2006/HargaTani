@props(['label' => 'Lanjut dengan Google'])
@php($available = \App\Http\Controllers\GoogleAuthController::available())
<form method="GET" action="{{ route('google.redirect') }}" class="auth-google-form">
    <button type="submit" class="auth-google-button" @disabled(!$available) @if(!$available) aria-describedby="google-unavailable" @endif>
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
            <path fill="#4285F4" d="M21.8 12.2c0-.7-.1-1.5-.2-2.2H12v4.2h5.5a4.7 4.7 0 0 1-2 3.1v2.6h3.3c1.9-1.8 3-4.4 3-7.7Z"/>
            <path fill="#34A853" d="M12 22c2.7 0 5-1 6.8-2.5l-3.3-2.6c-.9.6-2 1-3.5 1a6 6 0 0 1-5.6-4.1H3v2.7A10 10 0 0 0 12 22Z"/>
            <path fill="#FBBC05" d="M6.4 13.8a6 6 0 0 1 0-3.6V7.5H3a10 10 0 0 0 0 9l3.4-2.7Z"/>
            <path fill="#EA4335" d="M12 6.1c1.5 0 2.8.5 3.8 1.5l2.9-2.9A9.6 9.6 0 0 0 12 2a10 10 0 0 0-9 5.5l3.4 2.7A6 6 0 0 1 12 6.1Z"/>
        </svg>
        {{ $label }}
    </button>
    @if(!$available)<p id="google-unavailable" class="auth-service-note">Login Google belum diaktifkan.</p>@endif
</form>
