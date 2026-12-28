<?php

namespace App\Http\Middleware;

use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityLoginAlert;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoginRateLimit
{
    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next): Response
    {
        $email = mb_substr(mb_strtolower(trim((string) $request->input('email'))), 0, 255);
        $key = 'greenlife-login:'.$request->ip().':'.$email;
        if ($this->limiter->tooManyAttempts($key, 8)) {
            $user = User::where('email', $email)->first();
            SecurityEvent::create(['user_id' => $user?->id, 'email' => $email, 'event' => 'rate_limited', 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(), 'created_at' => now()]);
            if ($user && ($user->notification_preferences['security'] ?? true) && ! $this->limiter->tooManyAttempts($key.':alert', 1)) {
                $user->notify(new SecurityLoginAlert(8, (string) $request->ip()));
                $this->limiter->hit($key.':alert', 60);
            }

            return back()->withErrors(['email' => 'Çok sayıda giriş denemesi yapıldı. Bir dakika sonra yeniden deneyin.'])->setStatusCode(429);
        }
        $this->limiter->hit($key, 60);

        return $next($request);
    }
}
