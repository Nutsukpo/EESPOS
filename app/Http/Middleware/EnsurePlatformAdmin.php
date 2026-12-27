<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('platform')->user();

        if (!$staff) {
            if (Auth::guard('web')->check()) {
                abort(403, 'EES POS accounts do not grant EES Tech GH administrator access.');
            }

            return redirect()->route('platform.login');
        }

        abort_unless(
            $staff->is_active,
            403,
            'Active EES Tech GH administrator access required.'
        );

        return $next($request);
    }
}
