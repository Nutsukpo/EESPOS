<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessApproval
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->attributes->get('current_business');
        $user = $request->user();

        if (!$business || !$user) {
            abort(403, 'Business context is unavailable.');
        }

        // Existing businesses are preserved by the migration's approved default.
        if ($business->approval_status === 'approved') {
            return $next($request);
        }

        // Owners can always view their application status and resubmit a rejection.
        if ($request->routeIs('business.approval.*')) {
            return $next($request);
        }

        // Only the owner may correct business details after a rejection.
        $isOwner = (int) $business->owner_id === (int) $user->id;

        if (
            $business->approval_status === 'rejected'
            && $isOwner
            && $request->routeIs(
                'business.profile.edit',
                'business.profile.update'
            )
        ) {
            return $next($request);
        }

        return redirect()->route('business.approval.show', [
            'business' => $business->slug,
        ]);
    }
}
