<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\BusinessSubscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'in:all,pending,trialing,active,overdue,expired,cancelled,suspended'],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $subscriptions = BusinessSubscription::query()
            ->with(['business:id,name,slug', 'plan:id,name'])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('plan_name', 'like', "%{$search}%")
                        ->orWhereHas('business', fn ($business) =>
                            $business->where('name', 'like', "%{$search}%")
                        );
                });
            })
            ->when(($validated['status'] ?? 'all') !== 'all', fn ($q) =>
                $q->where('status', $validated['status']))
            ->when($validated['currency'] ?? null, fn ($q, $currency) =>
                $q->where('currency', strtoupper($currency)))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statistics = [
            'total' => BusinessSubscription::count(),
            'active' => BusinessSubscription::where('status', 'active')->count(),
            'pending' => BusinessSubscription::where('status', 'pending')->count(),
            'overdue' => BusinessSubscription::where('status', 'overdue')->count(),
        ];

        return view('platform.subscriptions.index', compact('subscriptions', 'statistics'));
    }

    public function show(BusinessSubscription $businessSubscription): View
    {
        $businessSubscription->load([
            'business.owner',
            'plan',
            'payments.reviews.reviewer',
        ]);

        return view('platform.subscriptions.show', [
            'subscription' => $businessSubscription,
        ]);
    }
}
