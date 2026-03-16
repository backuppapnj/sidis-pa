<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'code' => 'UNAUTHENTICATED',
                ], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = auth()->user();

        // Check if user is locked
        if ($user->isLocked()) {
            auth()->logout();

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda terkunci. Silakan hubungi administrator.',
                    'code' => 'ACCOUNT_LOCKED',
                    'locked_until' => $user->locked_until,
                ], 403);
            }

            return redirect()->route('login')->with('error', 'Akun Anda terkunci. Silakan hubungi administrator.');
        }

        // Check if account is active
        if (! in_array($user->status, ['active', 'pending'])) {
            auth()->logout();

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
                    'code' => 'ACCOUNT_INACTIVE',
                ], 403);
            }

            return redirect()->route('login')->with('error', 'Akun Anda tidak aktif. Silakan hubungi administrator.');
        }

        // Check if password has expired
        if ($user->isPasswordExpired() || $user->force_password_change) {
            // Allow access to password change endpoints only
            if (! $request->is('*/password*') && ! $request->is('*/logout*') && ! $request->is('api/auth/password*')) {

                if ($request->wantsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Password Anda telah kedaluwarsa. Silakan ubah password Anda.',
                        'code' => 'PASSWORD_EXPIRED',
                        'password_expires_at' => $user->password_expires_at,
                    ], 403);
                }

                return redirect()->route('password.change')->with('warning', 'Password Anda telah kedaluwarsa. Silakan ubah password Anda.');
            }
        }

        return $next($request);
    }
}
