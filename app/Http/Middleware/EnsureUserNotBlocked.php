<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin "Block" sets users.status = 'blocked'. A blocked customer must not be able to
 * do anything, including in a session that was opened before the block.
 *
 * Admin impersonation may still view a blocked account (GET only) but cannot submit anything.
 */
class EnsureUserNotBlocked
{
    public const MESSAGE = 'Your account has been blocked. Please contact support for assistance.';

    public static function isBlocked($user): bool
    {
        return $user && strtolower(trim((string) ($user->status ?? ''))) === 'blocked';
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user();

        if (!self::isBlocked($user)) {
            return $next($request);
        }

        if (Impersonation::active()) {
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return $next($request);
            }

            $msg = 'This account is blocked. Transactions and changes are disabled until it is unblocked.';
            if ($request->expectsJson() || $request->is('livewire/*')) {
                return response()->json(['message' => $msg], 403);
            }

            return redirect()->back()->with('message', $msg);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->is('livewire/*')) {
            return response()->json(['message' => self::MESSAGE], 403);
        }

        return redirect()->route('login')->withErrors(['email' => self::MESSAGE]);
    }
}
