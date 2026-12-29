<?php

namespace App\Http\Middleware;

use App\Models\MaintenanceWindow;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $window = MaintenanceWindow::where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->latest('starts_at')->first();
        $isAuthenticationRoute = $request->routeIs('login', 'login.store', 'login.two-factor', 'login.two-factor.verify', 'oauth.redirect', 'oauth.callback');

        if (($window || Storage::disk('local')->exists('maintenance.flag')) && ! $request->user()?->hasRole('admin') && ! $isAuthenticationRoute) {
            if ($window) {
                return response()->view('errors.scheduled-maintenance', compact('window'), status: 503);
            }

            return response()->view('errors.maintenance', status: 503);
        }

        return $next($request);
    }
}
