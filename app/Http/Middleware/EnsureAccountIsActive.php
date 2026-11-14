<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * Log out a user whose account was deactivated, or whose company's
     * subscription lapsed, after they signed in, so it takes effect on their
     * next request instead of when their session expires.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $reason = $request->user()?->accessBlockedReason();

        if ($reason === null) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // 401, not 403: they are now logged out, and the layout's /auth-check
        // poll redirects to the login page on a 401.
        if ($request->expectsJson()) {
            abort(401, $reason);
        }

        return redirect()->route('login')->withErrors(['email' => $reason]);
    }
}
