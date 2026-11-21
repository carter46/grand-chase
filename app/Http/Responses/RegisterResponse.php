<?php

namespace App\Http\Responses;

use App\Models\Settings;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * After registration, always show a confirmation page (not a bare login redirect).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function toResponse($request)
    {
        $verificationEnabled = true;

        try {
            $settings = Settings::find(1);
            if ($settings && $settings->enable_verification === 'false') {
                $verificationEnabled = false;
            }
        } catch (\Throwable $exception) {
            // Keep verification on if settings cannot be read
        }

        $user = $request->user() ?: Auth::user();
        $email = $user ? $user->email : $request->input('email');

        return redirect()
            ->route('register.success')
            ->with('success', $verificationEnabled
                ? 'Registration successful. Please check your email for the verification link.'
                : 'Registration successful. You can now sign in.')
            ->with('registered_email', $email)
            ->with('needs_email_verification', $verificationEnabled);
    }
}
