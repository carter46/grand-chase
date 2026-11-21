<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\LoginOtpController;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Completes email verification from the signed link in the registration email.
 * Does not require the user to already be logged in — the signature + hash are the proof.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, $id, $hash)
    {
        $user = User::find($id);

        if (!$user || !hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            return redirect()->route('login')
                ->with('status', 'This verification link is invalid or has expired. Please log in and request a new one.');
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // Always reload so the session auth model is not stale (null email_verified_at).
        $user = $user->fresh();

        if (Auth::guard('web')->check() && (int) Auth::guard('web')->id() === (int) $user->id) {
            Auth::guard('web')->setUser($user);

            // Email is done. If a login OTP was pending from an earlier login attempt,
            // finish that next — do not send them back to "verify your email".
            if ($request->session()->get(LoginOtpController::PENDING_KEY)
                && (int) ($user->login_otp_required ?? 1) === 1) {
                return redirect()->route('pin')
                    ->with('success', 'Your email address has been verified. Enter the login code sent to your email to continue.');
            }

            $request->session()->forget([LoginOtpController::PENDING_KEY, 'login_otp']);

            return redirect()->route('dashboard')
                ->with('success', 'Your email address has been verified.');
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')
            ->with('success', 'Your email address has been verified. Please log in to continue.');
    }
}
