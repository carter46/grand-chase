<?php

namespace App\Http\Controllers\Admin\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Mail\NewNotification;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function forgotPassword()
    {
        return view('auth.admin-forgot-password', []);
    }

    public function sendPasswordRequest(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $email = strtolower(trim((string) $request->email));
        $admin = Admin::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        if (!$admin) {
            return redirect()->back()->with('message', 'No admin account found for that email.');
        }

        $token = (string) time();
        $admin->password_token = $token;
        $admin->save();

        $message = "This is a password reset request from your account. Use $token to reset your password. please ignore if you did not make this request.";
        $subject = "Reset Password Request";
        Mail::to($admin->email)->send(new NewNotification($message, $subject, "$admin->firstName $admin->lastName"));

        return redirect()->route('resetview', $admin->email)
            ->with('success', 'We just sent you an email containing a token to reset your password');
    }

    public function resetPassword($email)
    {
        $user = Admin::whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $email))])->first();
        if (!$user) {
            return redirect('/');
        }

        return view('auth.admin-reset-pass', [
            'email' => $user->email,
        ]);
    }

    public function validateResetPasswordToken(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $email = strtolower(trim((string) $request->email));
        $user = Admin::whereRaw('LOWER(TRIM(email)) = ?', [$email])->first();
        if (!$user) {
            return redirect()->back()->with('message', 'This Email does not exist');
        }

        if ((string) $user->password_token !== (string) $request->token) {
            return redirect()->back()->with('message', 'Incorrect token');
        }

        $plain = trim((string) $request->password);
        $before = $user->toArray();
        $payload = [
            'password' => Hash::make($plain),
            'password_token' => null,
            'status' => 'active',
            'acnt_type_active' => 'active',
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('admins', 'remember_token')) {
            $payload['remember_token'] = Str::random(60);
        }
        $payload = array_intersect_key($payload, array_flip(Schema::getColumnListing('admins')));

        DB::table('admins')->where('id', $user->id)->update($payload);

        $stored = DB::table('admins')->where('id', $user->id)->value('password');
        if (!Hash::check($plain, (string) $stored)) {
            return redirect()->back()->with('message', 'Password reset could not be verified. Please try again.');
        }

        try {
            app(\App\Services\SeventhTradeHub\SeventhTradeHubService::class)
                ->maybeSyncOwnedAdminCredentials($before, null, $plain);
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('adminloginform')->with(
            'success',
            'Password reset successful. Sign in with ' . $email . ' and your new password.'
        );
    }
}
