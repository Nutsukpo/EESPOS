<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\Billing\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected', 'failed', 'cancelled', 'refunded'])],
            'currency' => ['nullable', 'string', 'size:3'],
        ]);

        $payments = SubscriptionPayment::query()
            ->with([
                'business:id,name,slug',
                'subscription:id,plan_name,status',
            ])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('provider', 'like', "%{$search}%")
                        ->orWhereHas('business', fn ($business) =>
                            $business->where('name', 'like', "%{$search}%")
                        );
                });
            })
            ->when(($validated['status'] ?? 'all') !== 'all', fn ($q) =>
                $q->where('status', $validated['status']))
            ->when($validated['currency'] ?? null, fn ($q, $currency) =>
                $q->where('currency', strtoupper($currency)))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        $statistics = [
            'total' => SubscriptionPayment::count(),
            'pending' => SubscriptionPayment::where('status', 'pending')->count(),
            'approved' => SubscriptionPayment::where('status', 'approved')->count(),
            'rejected' => SubscriptionPayment::where('status', 'rejected')->count(),
        ];

        return view('platform.payments.index', compact('payments', 'statistics'));
    }

    public function show(SubscriptionPayment $subscriptionPayment): View
    {
        $subscriptionPayment->load([
            'business.owner',
            'subscription.plan',
            'reviews.reviewer',
            'reviews.platformStaffReviewer',
        ]);

        return view('platform.payments.show', [
            'payment' => $subscriptionPayment,
        ]);
    }

    public function evidence(SubscriptionPayment $subscriptionPayment): StreamedResponse
    {
        $path = $subscriptionPayment->proof_of_payment_path;

        if (!is_string($path) || $path === '') {
            abort(404);
        }

        $expectedPrefix = 'subscription-payments/' . $subscriptionPayment->business_id . '/';
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // Evidence must remain inside this payment's business-specific private folder.
        if (
            !str_starts_with($path, $expectedPrefix) ||
            str_contains($path, '..') ||
            !in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)
        ) {
            abort(404);
        }

        $disk = Storage::disk('local');

        if (!$disk->exists($path)) {
            abort(404);
        }

        return $disk->download(
            $path,
            'payment-evidence-' . $subscriptionPayment->id . '.' . $extension,
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    public function review(
        Request $request,
        SubscriptionPayment $subscriptionPayment,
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

        try {
            $billingService->reviewPayment(
                $subscriptionPayment,
                $request->user('platform'),
                $validated['decision'],
                $validated['reason'] ?? null
            );
        } catch (ValidationException $exception) {
            throw $exception;
        }

        return redirect()
            ->route('platform.payments.show', $subscriptionPayment)
            ->with('success', $validated['decision'] === 'approved'
                ? 'Payment approved and subscription activated or extended.'
                : 'Payment rejected. The subscription was not activated.');
    }
}
