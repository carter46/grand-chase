<?php

namespace App\Http\Middleware;

use App\Http\Controllers\User\LoginOtpController;
use App\Models\Settings;
use App\Support\Impersonation;
use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureKycIsCompleted
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Hub SSO / admin impersonation must bypass KYC / pin onboarding gates.
        if ($request->session()->get('hub_sso_login') || Impersonation::active()) {
            return $next($request);
        }

        $user = Auth::user();

        if ($request->session()->get(LoginOtpController::PENDING_KEY)) {
            // Do not send unverified users to login OTP — email verification first.
            if (!($user instanceof MustVerifyEmail) || $user->hasVerifiedEmail()) {
                return redirect()->route('pin');
            }
        }

        $settings = Settings::find(1);

        // Preference "KYC on Registration" blocks the whole dashboard until verified.
        // Preference "KYC" alone only gates withdrawals (see WithdrawalController).
        if ($settings && $settings->enable_kyc_registration == 'yes' && $user && $user->account_verify != 'Verified') {
            return redirect()->route('account.verify');
        }

        return $next($request);
    }
}
