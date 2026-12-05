<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionPasswordValid
{
    /**
     * Pastikan sesi tidak lagi berlaku apabila kata sandi pengguna telah diubah atau di-reset.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->user()) {
            $user = $request->user();
            $sessionKey = 'password_hash_user_'.$user->getAuthIdentifier();
            $currentHash = hash('sha256', (string) $user->getAuthPassword());

            if (! $request->session()->has($sessionKey)) {
                $request->session()->put($sessionKey, $currentHash);
            } elseif (! hash_equals((string) $request->session()->get($sessionKey), $currentHash)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Sesi Anda telah berakhir karena kata sandi diubah. Silakan masuk kembali.',
                ]);
            }
        }

        return $next($request);
    }
}
