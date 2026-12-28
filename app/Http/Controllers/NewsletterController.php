<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmNewsletterSubscription;
use App\Models\NewsletterSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email:rfc', 'max:254']]);
        $email = Str::lower(trim($validated['email']));
        $subscription = NewsletterSubscription::firstOrNew(['email' => $email]);

        if ($subscription->status === 'subscribed') {
            return back()->with('success', 'Bu e-posta adresi bülten listemizde kayıtlı.');
        }

        $verificationToken = Str::random(64);
        $unsubscribeToken = Str::random(64);
        $subscription->fill([
            'status' => 'pending',
            'verification_token_hash' => hash('sha256', $verificationToken),
            'verification_sent_at' => now(),
            'verified_at' => null,
            'unsubscribe_token_hash' => hash('sha256', $unsubscribeToken),
            'unsubscribed_at' => null,
        ])->save();

        try {
            Mail::to($subscription->email)->send(new ConfirmNewsletterSubscription($subscription, $verificationToken, $unsubscribeToken));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['email' => 'Doğrulama e-postası gönderilemedi. Biraz sonra yeniden deneyin.']);
        }

        return back()->with('success', 'Doğrulama bağlantısını e-posta adresinize gönderdik. Bağlantı 24 saat geçerlidir.');
    }

    public function confirmForm(NewsletterSubscription $subscription, string $token): View
    {
        abort_unless($subscription->matchesVerificationToken($token), 404);

        return view('newsletter.verify', compact('subscription', 'token'));
    }

    public function confirm(NewsletterSubscription $subscription, string $token): View
    {
        abort_unless($subscription->matchesVerificationToken($token), 404);
        $subscription->forceFill([
            'status' => 'subscribed',
            'verified_at' => now(),
            'verification_token_hash' => null,
        ])->save();

        return view('newsletter.confirmed');
    }

    public function unsubscribeForm(NewsletterSubscription $subscription, string $token): View
    {
        abort_unless($subscription->matchesUnsubscribeToken($token), 404);

        return view('newsletter.unsubscribe', compact('subscription', 'token'));
    }

    public function unsubscribe(NewsletterSubscription $subscription, string $token): RedirectResponse
    {
        abort_unless($subscription->matchesUnsubscribeToken($token), 404);
        $subscription->forceFill([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
            'verification_token_hash' => null,
        ])->save();

        return redirect()->route('home')->with('success', 'Bülten aboneliğiniz sonlandırıldı.');
    }

    public function index(): View
    {
        $subscriptions = NewsletterSubscription::query()
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('admin.newsletter', compact('subscriptions'));
    }
}
