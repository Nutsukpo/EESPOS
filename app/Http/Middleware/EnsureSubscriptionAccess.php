<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\BusinessSubscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $business = $request->attributes->get('current_business');

        if (!$business instanceof Business) {
            abort(403, 'Business context is unavailable.');
        }

        // Application status and resubmission remain available before subscription.
        if ($request->routeIs('business.approval.*')) {
            return $next($request);
        }

        // A rejected business owner may correct details before resubmitting.
        // EnsureBusinessApproval separately blocks staff from these routes.
        if (
            $business->approval_status === 'rejected'
            && (int) $business->owner_id === (int) $request->user()->id
            && $request->routeIs(
                'business.profile.edit',
                'business.profile.update'
            )
        ) {
            return $next($request);
        }

        // Existing businesses are explicitly exempt from subscription enforcement.
        if (!$business->subscription_required) {
            return $next($request);
        }

        // Owners must always be able to access billing and submit payments.
        if ($request->routeIs('business.subscription.*')) {
            return $next($request);
        }

        $subscription = $business->subscriptions()
            ->latest('id')
            ->first();

        if (!$subscription) {
            abort(403, 'A subscription is required to access this workspace. Please visit Subscription & Billing.');
        }

        $access = $this->accessLevel($subscription);

        if ($access === 'restricted') {
            abort(403, 'Your subscription does not currently allow workspace access. Please visit Subscription & Billing.');
        }

        if ($access === 'read_only' && !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            abort(403, 'This workspace is read-only because its subscription is no longer current. Renew your subscription to make changes.');
        }

        return $next($request);
    }

    private function accessLevel(BusinessSubscription $subscription): string
    {
        return match ($subscription->status) {
            BusinessSubscription::STATUS_ACTIVE,
            BusinessSubscription::STATUS_TRIALING => 'full',

            BusinessSubscription::STATUS_OVERDUE =>
                $subscription->grace_ends_at &&
                $subscription->grace_ends_at->greaterThanOrEqualTo(now())
                    ? 'full'
                    : 'read_only',

            BusinessSubscription::STATUS_EXPIRED => 'read_only',

            BusinessSubscription::STATUS_CANCELLED =>
                $subscription->current_period_ends_at &&
                $subscription->current_period_ends_at->isFuture()
                    ? 'full'
                    : 'read_only',

            default => 'restricted',
        };
    }
}
