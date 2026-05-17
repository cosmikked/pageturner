<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs(
            'profile.edit',
            'profile.update',
            'password.update',
            'logout',
            'verification.notice',
            'verification.send',
            'verification.verify'
        )) {
            return $next($request);
        }

        return redirect()
            ->route('profile.edit')
            ->with('warning', 'Please change your password before continuing.');
    }
}
