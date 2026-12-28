<?php

namespace App\Http\Controllers;

use App\Models\ApiToken;
use App\Models\ReadingEvent;
use App\Models\SecurityEvent;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function settings(Request $request): View
    {
        $user = $request->user();
        $today = ReadingEvent::where('user_id', $user->id)->whereDate('viewed_at', today())->count();
        $week = ReadingEvent::where('user_id', $user->id)->where('viewed_at', '>=', now()->startOfWeek())->count();

        return view('account.settings', ['user' => $user, 'todayReads' => $today, 'weekReads' => $week, 'recentSecurity' => SecurityEvent::where('user_id', $user->id)->latest('created_at')->take(8)->get(), 'apiTokens' => $user->apiTokens()->latest()->get()]);
    }

    public function createApiToken(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'expires_in_days' => ['nullable', 'integer', 'in:30,90,365'],
        ]);
        $plainTextToken = Str::random(64);
        ApiToken::query()->create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'token_hash' => hash('sha256', $plainTextToken),
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
        ]);

        return back()->with('created_api_token', $plainTextToken)->with('success', 'API anahtarı oluşturuldu. Bu anahtarı yalnızca şimdi görüntüleyebilirsiniz.');
    }

    public function revokeApiToken(Request $request, ApiToken $token): RedirectResponse
    {
        abort_unless($token->user_id === $request->user()->id, 404);
        $token->delete();

        return back()->with('success', 'API anahtarı iptal edildi.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'alpha_dash', 'min:2', 'max:40', 'unique:users,username,'.$request->user()->id],
            'bio' => ['nullable', 'string', 'max:800'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'url', 'max:2048'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'daily_reading_goal' => ['required', 'integer', 'between:1,300'],
            'weekly_reading_goal' => ['required', 'integer', 'between:1,100'],
            'notification_preferences' => ['nullable', 'array'],
        ]);
        $user = $request->user();
        $before = $user->only(['name', 'username', 'bio', 'social_links', 'notification_preferences', 'daily_reading_goal', 'weekly_reading_goal']);
        $links = collect($data['social_links'] ?? [])->filter()->all();
        $preferences = ['author_posts' => false, 'mentions' => false, 'security' => true];
        foreach (array_keys($preferences) as $key) {
            $preferences[$key] = in_array($key, $data['notification_preferences'] ?? [], true);
        }
        $user->fill([...collect($data)->only(['name', 'username', 'bio', 'daily_reading_goal', 'weekly_reading_goal'])->all(), 'social_links' => $links, 'notification_preferences' => $preferences]);
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }
        $user->save();
        app(AuditLogger::class)->record($user->id, 'account.updated', $user, $before, $user->only(['name', 'username', 'bio', 'social_links', 'notification_preferences', 'daily_reading_goal', 'weekly_reading_goal']), $request);

        return back()->with('success', 'Profiliniz ve tercihleriniz güncellendi.');
    }

    public function twoFactorSetup(Request $request, TwoFactorService $totp): View
    {
        $user = $request->user();
        if (! $user->two_factor_secret) {
            $user->two_factor_secret = $totp->secret();
            $user->two_factor_confirmed_at = null;
            $user->save();
        }
        $label = rawurlencode('GreenLife:'.$user->email);
        $issuer = rawurlencode('GreenLife');
        $otpauth = 'otpauth://totp/'.$label.'?secret='.$user->two_factor_secret.'&issuer='.$issuer.'&digits=6&period=30';

        return view('account.two-factor', ['secret' => $user->two_factor_secret, 'otpauth' => $otpauth, 'enabled' => (bool) $user->two_factor_confirmed_at]);
    }

    public function enableTwoFactor(Request $request, TwoFactorService $totp): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        if (! $user->two_factor_secret || ! $totp->verify($user->two_factor_secret, $data['code'])) {
            return back()->withErrors(['code' => 'Doğrulama kodu geçersiz veya süresi dolmuş.'])->withInput();
        }
        $rawCodes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)));
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $rawCodes->map(fn (string $code) => Hash::make($code))->all()])->save();
        app(AuditLogger::class)->record($user->id, 'account.2fa_enabled', $user, null, ['enabled' => true], $request);

        return back()->with('recovery_codes', $rawCodes->all())->with('success', 'İki faktörlü doğrulama açıldı. Yedek kodları hemen kaydedin.');
    }

    public function disableTwoFactor(Request $request, TwoFactorService $totp): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string'], 'code' => ['required', 'digits:6']]);
        $user = $request->user();
        if (! Hash::check($data['password'], $user->password) || ! $user->two_factor_secret || ! $totp->verify($user->two_factor_secret, $data['code'])) {
            return back()->withErrors(['two_factor' => 'Şifre veya doğrulama kodu geçersiz.']);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        app(AuditLogger::class)->record($user->id, 'account.2fa_disabled', $user, ['enabled' => true], ['enabled' => false], $request);

        return back()->with('success', 'İki faktörlü doğrulama kapatıldı.');
    }

    public function exportJson(Request $request): StreamedResponse
    {
        $user = $request->user();
        $data = ['profile' => $user->only(['name', 'username', 'email', 'avatar_path', 'bio', 'social_links', 'notification_preferences', 'daily_reading_goal', 'weekly_reading_goal', 'created_at']), 'social_identities' => $user->socialIdentities()->get(['provider', 'provider_user_id', 'email', 'created_at']), 'posts' => $user->posts()->get(['title', 'slug', 'excerpt', 'body', 'status', 'created_at']), 'comments' => $user->comments()->get(['post_id', 'body', 'created_at']), 'reading_events' => ReadingEvent::where('user_id', $user->id)->get(['post_id', 'viewed_at']), 'security_events' => SecurityEvent::where('user_id', $user->id)->get(['event', 'ip_address', 'created_at']), 'notifications' => $user->notifications()->get(['type', 'data', 'read_at', 'created_at'])];

        return response()->streamDownload(fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'greenlife-verilerim.json', ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();

        return response()->streamDownload(function () use ($user): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['tür', 'kayıt', 'içerik', 'tarih']);
            foreach ($user->posts as $post) {
                fputcsv($output, ['yazı', $post->id, $post->title.' | '.$post->body, $post->created_at]);
            }
            foreach ($user->comments as $comment) {
                fputcsv($output, ['yorum', $comment->id, $comment->body, $comment->created_at]);
            }
            foreach (ReadingEvent::where('user_id', $user->id)->get() as $event) {
                fputcsv($output, ['okuma', $event->post_id, '', $event->viewed_at]);
            }
            fclose($output);
        }, 'greenlife-verilerim.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Şifre doğrulanamadı.']);
        }
        app(AuditLogger::class)->record($user->id, 'account.deleted', $user, ['email' => $user->email], null, $request);
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Hesabınız ve kişisel profil bilgileriniz silindi.');
    }
}
