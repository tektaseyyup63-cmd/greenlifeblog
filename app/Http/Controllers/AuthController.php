<?php

namespace App\Http\Controllers;

use App\Models\SecurityEvent;
use App\Models\SocialIdentity;
use App\Models\User;
use App\Notifications\SecurityLoginAlert;
use App\Services\TwoFactorService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $account = User::where('email', $credentials['email'])->first();
            SecurityEvent::create(['user_id' => $account?->id, 'email' => $credentials['email'], 'event' => 'login_failed', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);

            return back()->withErrors(['email' => 'E-posta veya şifre hatalı.'])->onlyInput('email');
        }
        $user = $request->user();
        RateLimiter::clear('greenlife-login:'.$request->ip().':'.mb_strtolower($credentials['email']));
        if ($user->two_factor_confirmed_at) {
            $request->session()->put(['two_factor_pending_user' => $user->id, 'two_factor_remember' => $request->boolean('remember')]);
            Auth::logout();
            $request->session()->regenerate();

            return redirect()->route('login.two-factor');
        }
        $this->recordSuccessfulLogin($request, $user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'Tekrar hoş geldiniz.');
    }

    public function twoFactorForm(Request $request): View|RedirectResponse
    {
        abort_unless($request->session()->has('two_factor_pending_user'), 403);

        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request, TwoFactorService $totp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'min:6', 'max:30']]);
        $user = User::find($request->session()->get('two_factor_pending_user'));
        abort_unless($user && $user->two_factor_confirmed_at, 403);
        $valid = $totp->verify($user->two_factor_secret, $data['code']);
        if (! $valid) {
            foreach ($user->two_factor_recovery_codes ?? [] as $index => $hash) {
                if (Hash::check(strtoupper($data['code']), $hash)) {
                    $codes = $user->two_factor_recovery_codes;
                    unset($codes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                    $valid = true;
                    break;
                }
            }
        }
        if (! $valid) {
            $failures = SecurityEvent::where('user_id', $user->id)->where('event', 'two_factor_failed')->where('created_at', '>=', now()->subMinutes(15))->count() + 1;
            SecurityEvent::create(['user_id' => $user->id, 'email' => $user->email, 'event' => 'two_factor_failed', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);
            if ($failures >= 3 && ($user->notification_preferences['security'] ?? true)) {
                $user->notify(new SecurityLoginAlert($failures, (string) $request->ip()));
            }

            return back()->withErrors(['code' => 'Doğrulama kodu veya yedek kod geçersiz.']);
        }
        $remember = (bool) $request->session()->pull('two_factor_remember', false);
        $request->session()->forget('two_factor_pending_user');
        Auth::login($user, $remember);
        $this->recordSuccessfulLogin($request, $user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'İki aşamalı doğrulama tamamlandı.');
    }

    private function recordSuccessfulLogin(Request $request, User $user): void
    {
        $failures = SecurityEvent::where('email', $user->email)->where('event', 'login_failed')->where('created_at', '>=', now()->subMinutes(15))->count();
        SecurityEvent::create(['user_id' => $user->id, 'email' => $user->email, 'event' => 'login_success', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);
        if ($failures >= 3 && ($user->notification_preferences['security'] ?? true)) {
            $user->notify(new SecurityLoginAlert($failures, (string) $request->ip()));
        }
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function forgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        Password::sendResetLink($request->only('email'));

        return redirect()->route('password.request')->with('success', 'E-posta adresi kayıtlıysa şifre yenileme bağlantısı gönderildi.');
    }

    public function resetPasswordForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Şifreniz yenilendi. Yeni şifrenizle giriş yapabilirsiniz.')
            : back()->withErrors(['email' => 'Bağlantı geçersiz veya süresi dolmuş. Yeni bağlantı isteyin.']);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $base = Str::slug($validated['name']) ?: 'yesil-yasam';
        $username = $base;
        for ($i = 2; User::where('username', $username)->exists(); $i++) {
            $username = $base.'-'.$i;
        }
        $user = User::create([...$validated, 'username' => $username, 'password' => Hash::make($validated['password']), 'role' => 'reader']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Hesabınız oluşturuldu.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Güvenli şekilde çıkış yaptınız.');
    }

    public function redirectProvider(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'github'], true), 404);
        $config = config('services.'.$provider, []);
        if (blank($config['client_id'] ?? null) || blank($config['client_secret'] ?? null) || blank($config['redirect'] ?? null)) {
            return redirect()->route('login')->withErrors(['social' => ucfirst($provider).' ile giriş ayarları henüz yapılandırılmadı. E-posta ile giriş yapabilirsiniz.']);
        }
        try {
            return Socialite::driver($provider)->redirect();
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors(['social' => 'Giriş sağlayıcısına şu anda ulaşılamıyor.']);
        }
    }

    public function providerCallback(string $provider, Request $request): RedirectResponse
    {
        abort_unless(in_array($provider, ['google', 'github'], true), 404);
        try {
            $remote = Socialite::driver($provider)->user();
            $identity = SocialIdentity::where('provider', $provider)->where('provider_user_id', (string) $remote->getId())->first();
            if ($identity) {
                $user = $identity->user;
            } else {
                $email = $remote->getEmail();
                if (! $email || User::where('email', $email)->exists()) {
                    return redirect()->route('login')->withErrors(['social' => 'Bu e-posta zaten kayıtlı. Önce e-posta ve şifrenizle giriş yapın.']);
                }
                $name = $remote->getName() ?: $remote->getNickname() ?: 'GreenLife okuru';
                $base = Str::slug($remote->getNickname() ?: $name) ?: 'okur';
                $username = $base;
                $suffix = 2;
                while (User::where('username', $username)->exists()) {
                    $username = $base.'-'.$suffix++;
                }
                $user = User::create(['name' => $name, 'username' => $username, 'email' => $email, 'password' => Str::random(40), 'role' => 'reader', 'email_verified_at' => now()]);
                $user->socialIdentities()->create(['provider' => $provider, 'provider_user_id' => (string) $remote->getId(), 'email' => $email]);
            }
            if ($user->two_factor_confirmed_at) {
                $request->session()->put(['two_factor_pending_user' => $user->id, 'two_factor_remember' => true]);
                $request->session()->regenerate();

                return redirect()->route('login.two-factor');
            }
            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('home'))->with('success', 'GreenLife hesabınıza giriş yaptınız.');
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors(['social' => 'Sosyal hesapla giriş tamamlanamadı. Lütfen yeniden deneyin.']);
        }
    }
}
