<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\VisitorNetwork;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site-wide switches from Admin > Site settings, plus suspended accounts:
 *  - a suspended user is logged out on their next request;
 *  - registration can be closed, and new accounts are capped per address and per day;
 *  - maintenance mode shows everyone but the owner a holding page (logging in still works).
 */
class SiteGuards
{
    /** Routes that stay reachable during maintenance so the owner can still log in. */
    private const MAINTENANCE_EXEMPT = [
        'login', 'login.store', 'logout', 'two-factor.*', 'passkey.*', 'password.*', 'verification.*', 'user-password.*',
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

        if ($request->routeIs('register.store') && $request->isMethod('post')) {
            return $this->throttleRegistration($request, $next);
        }

        return $next($request);
    }

    /**
     * Caps new accounts per address per hour and site-wide per day, so bots can't mass-create
     * accounts. Only successful sign-ups count, so typos in the form don't lock anyone out.
     */
    private function throttleRegistration(Request $request, Closure $next): Response
    {
        $perIp = 'register:'.VisitorNetwork::key($request);
        $site = 'register:site';

        if (RateLimiter::tooManyAttempts($perIp, config('site.limits.registrations_per_ip_per_hour'))
            || RateLimiter::tooManyAttempts($site, config('site.limits.registrations_per_day'))) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => __('Too many new accounts right now. Please try again later.')]);
        }

        $response = $next($request);

        if (Auth::check()) {
            RateLimiter::hit($perIp, 3600);
            RateLimiter::hit($site, 86400);
        }

        return $response;
    }
}
