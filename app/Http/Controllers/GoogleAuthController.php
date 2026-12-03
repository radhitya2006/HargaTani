<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

final class GoogleAuthController extends Controller
{
    public static function available(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    public function redirect(Request $request): RedirectResponse
    {
        return $this->start($request, 'login');
    }

    public function link(Request $request): RedirectResponse
    {
        return $this->start($request, 'link');
    }

    private function start(Request $request, string $mode): RedirectResponse
    {
        if (! self::available()) {
            return back()->withErrors(['google' => 'Login Google belum diaktifkan. Gunakan email dan kata sandi terlebih dahulu.']);
        }
        $request->session()->forget('google.signup');
        $request->session()->put('google.flow', ['mode' => $mode, 'user_id' => $request->user()?->id]);

        $provider = Socialite::driver('google');
        if (! $provider instanceof GoogleProvider) {
            abort(503, 'Login Google belum tersedia.');
        }

        return $provider->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $flow = $request->session()->pull('google.flow');
        $return = Auth::check() ? 'profile.edit' : 'login';
        if (! self::available() || ! is_array($flow) || $request->has('error')) {
            $request->session()->forget('state');

            return redirect()->route($return)->withErrors(['google' => 'Login Google dibatalkan atau sesi sudah berakhir. Silakan coba lagi.']);
        }
        try {
            // Keep Socialite's session-bound state validation enabled.
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException|GuzzleException) {
            return redirect()->route($return)->withErrors(['google' => 'Google belum dapat dihubungi atau sesi tidak sesuai. Mulai lagi dari tombol Google.']);
        }
        if (! $google instanceof GoogleUser) {
            return redirect()->route($return)->withErrors(['google' => 'Identitas Google tidak dapat diperiksa. Silakan coba lagi.']);
        }
        $email = Str::lower(trim((string) $google->getEmail()));
        $raw = $google->getRaw();
        $id = $raw['sub'] ?? null;
        if (! is_string($id) || $id === '' || strlen($id) > 255 || strlen($email) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ($raw['email_verified'] ?? false) !== true) {
            return redirect()->route($return)->withErrors(['google' => 'Google belum memberikan alamat email yang terverifikasi. Pilih akun Google lain.']);
        }
        $authoritative = Str::endsWith($email, '@gmail.com')
            || (is_string($raw['hd'] ?? null) && Str::endsWith($email, '@'.Str::lower($raw['hd'])));
        $linked = User::query()->where('google_id', $id)->first();
        if (($flow['mode'] ?? null) === 'link') {
            /** @var User|null $user */
            $user = $request->user();
            if (! $user || $user->id !== ($flow['user_id'] ?? null) || $email !== $user->email
                || ($linked && $linked->id !== $user->id) || ($user->google_id && $user->google_id !== $id)) {
                return redirect()->route($return)->withErrors(['google' => 'Gunakan akun Google dengan email yang sama dan belum terhubung ke akun lain.']);
            }
            try {
                $user->google_id = $id;
                if ($authoritative && $user->email_verified_at === null) {
                    $user->email_verified_at = now();
                }
                $user->save();
            } catch (QueryException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }

                return redirect()->route($return)->withErrors(['google' => 'Akun Google sudah terhubung. Silakan muat ulang halaman.']);
            }

            return redirect()->route('profile.edit')->with('status', 'Akun Google berhasil dihubungkan.');
        }
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        if ($linked) {
            if (! $linked->is_active) {
                return redirect()->route('login')->withErrors(['google' => 'Akun Anda dinonaktifkan. Hubungi admin.']);
            }

            return $this->login($request, $linked);
        }
        // Never silently merge a password account on the basis of a matching email.
        if (User::query()->where('email', $email)->exists()) {
            return redirect()->route('login')->withErrors(['google' => 'Email ini sudah terdaftar. Masuk dengan kata sandi, lalu hubungkan Google di Pengaturan profil.']);
        }
        $request->session()->regenerate();
        $request->session()->put('google.signup', [
            'id' => $id, 'email' => $email, 'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 255, ''),
            'verified' => $authoritative, 'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('google.complete');
    }

    public function complete(Request $request): View|RedirectResponse
    {
        $profile = $request->session()->get('google.signup');
        if (! is_array($profile) || ($profile['expires_at'] ?? 0) <= now()->timestamp) {
            $request->session()->forget('google.signup');

            return redirect()->route('login')->withErrors(['google' => 'Sesi pendaftaran Google berakhir. Silakan masuk dengan Google lagi.']);
        }

        return view('pages::auth.google-complete', ['profile' => $profile]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->session()->get('google.signup');
        if (! is_array($profile) || ($profile['expires_at'] ?? 0) <= now()->timestamp) {
            return redirect()->route('login')->withErrors(['google' => 'Sesi pendaftaran berakhir. Silakan ulangi login Google.']);
        }
        $validated = $request->validate(['role' => ['required', Rule::in([Role::Pembeli->value, Role::Petani->value])]]);
        try {
            $user = DB::transaction(function () use ($profile, $validated): User {
                $user = new User(['name' => $profile['name'], 'email' => $profile['email'], 'password' => Str::random(64)]);
                $user->google_id = $profile['id'];
                $user->role = Role::from($validated['role']);
                $user->email_verified_at = $profile['verified'] ? now() : null;
                $user->save();

                return $user;
            });
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $request->session()->forget('google.signup');

            return redirect()->route('login')->withErrors(['google' => 'Email atau akun Google sudah terdaftar. Silakan masuk kembali.']);
        }
        $request->session()->forget('google.signup');
        event(new Registered($user));

        return $this->login($request, $user);
    }

    private function login(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
