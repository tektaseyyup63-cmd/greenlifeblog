<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if (! is_string($plainTextToken) || strlen($plainTextToken) < 40) {
            return response()->json(['message' => 'Geçerli bir API anahtarı gerekli.'], 401);
        }

        $token = ApiToken::query()->with('user')->where('token_hash', hash('sha256', $plainTextToken))->first();

        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            return response()->json(['message' => 'API anahtarı geçersiz veya süresi dolmuş.'], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}
