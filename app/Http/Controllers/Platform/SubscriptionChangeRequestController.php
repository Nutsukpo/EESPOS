<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionChangeRequest;
use App\Services\Billing\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionChangeRequestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in([
                'all', 'pending_review', 'approved', 'rejected',
                'payment_pending', 'completed', 'cancelled',
            ])],
        ]);

        $requests = SubscriptionChangeRequest::query()
            ->with([
                'business:id,name,slug,owner_id',
                'business.owner:id,name,email',
                'currentSubscription:id,plan_name,status',
                'requestedPlan:id,name',
                'reviewer:id,name',
            ])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('plan_name', 'like', "%{$search}%")
                        ->orWhereHas('business', fn ($business) =>
                            $business->where('name', 'like', "%{$search}%")
                        )
                        ->orWhereHas('business.owner', fn ($owner) =>
                            $owner->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                        );
                });
            })
            ->when(($validated['status'] ?? 'all') !== 'all', fn ($q) =>
                $q->where('status', $validated['status']))
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 WHEN status = 'payment_pending' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statistics = [
            'total' => SubscriptionChangeRequest::count(),
            'pending_review' => SubscriptionChangeRequest::where('status', 'pending_review')->count(),
            'approved' => SubscriptionChangeRequest::where('status', 'approved')->count(),
            'payment_pending' => SubscriptionChangeRequest::where('status', 'payment_pending')->count(),
            'completed' => SubscriptionChangeRequest::where('status', 'completed')->count(),
        ];

        return view('platform.subscription-change-requests.index', compact('requests', 'statistics'));
    }

    public function show(SubscriptionChangeRequest $subscriptionChangeRequest): View
    {
        $subscriptionChangeRequest->load([
            'business.owner',
            'currentSubscription',
            'requestedPlan',
            'reviewer',
            'resultingSubscription',
            'payments.subscription',
            'payments.reviews.reviewer',
            'payments.reviews.platformStaffReviewer',
        ]);

        return view('platform.subscription-change-requests.show', [
            'changeRequest' => $subscriptionChangeRequest,
        ]);
    }

    public function review(
        Request $request,
        SubscriptionChangeRequest $subscriptionChangeRequest,
        BillingService $billingService
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => [
                Rule::requiredIf(fn () => $request->input('decision') === 'rejected'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $billingService->reviewPlanChangeRequest(
            $subscriptionChangeRequest,
            $request->user('platform'),
            $validated['decision'],
            $validated['reason'] ?? null
        );

        return redirect()
            ->route('platform.subscription-change-requests.show', $subscriptionChangeRequest)
            ->with('success', $validated['decision'] === 'approved'
                ? 'Plan-change request approved. The customer can now submit payment.'
                : 'Plan-change request rejected. The customer can review the reason and submit a new request.');
    }
}
