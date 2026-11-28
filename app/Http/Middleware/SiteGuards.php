<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site-wide switches from Admin > Site settings, plus suspended accounts:
 *  - a suspended user is logged out on their next request;
 *  - registration can be closed;
 *  - maintenance mode shows everyone but the owner a holding page (logging in still works).
 */
class SiteGuards
{
    /** Routes that stay reachable during maintenance so the owner can still log in. */
    private const MAINTENANCE_EXEMPT = [
        'login', 'login.store', 'logout', 'two-factor.*', 'password.*', 'verification.*', 'user-password.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isBanned()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => __('This account has been suspended.')]);
        }

        if ($request->routeIs('register', 'register.store') && ! Setting::get('registration.enabled')) {
            return to_route('login')->with('status', __('Registration is closed at the moment.'));
        }

        if (Setting::get('maintenance.enabled')
            && ! $user?->isOwner()
            && ! $request->routeIs(...self::MAINTENANCE_EXEMPT)
            && ! $request->is('up')) {
            return response()->view('maintenance', ['message' => Setting::get('maintenance.message')], 503);
        }

        return $next($request);
    }
}
