<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;

/**
 * Laravel verified middleware with Hub SSO + admin impersonation bypass.
 */
class EnsureEmailIsVerifiedOrHubSso
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        if ($request->session()->get('hub_sso_login') || Impersonation::active()) {
            return $next($request);
        }

        $user = $request->user();

        if (
            !$user
            || ($user instanceof MustVerifyEmail && !$user->hasVerifiedEmail())
        ) {
            return $request->expectsJson()
                ? abort(403, 'Your email address is not verified.')
                : Redirect::guest(URL::route($redirectToRoute ?: 'verification.notice'));
        }

        return $next($request);
    }
}
