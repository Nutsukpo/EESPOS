<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\SubscriptionChangeRequest;
use App\Models\SubscriptionPlan;
use App\Services\Billing\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BusinessSubscriptionController extends Controller
{
    private function ensureOwner(Business $business, Request $request): void
    {
        abort_unless(
            (int) $business->owner_id === (int) $request->user()->id,
            403,
            'Only the business owner can manage subscriptions and billing.'
        );
    }

    public function index(Request $request, Business $business)
    {
        $this->ensureOwner($business, $request);

        $subscription = $business->subscriptions()
            ->with('plan')
            ->latest()
            ->first();

        $payments = $business->subscriptionPayments()
            ->with('subscription')
            ->latest()
            ->paginate(10);

        $changeRequest = $business->subscriptionChangeRequests()
            ->latest('id')
            ->first();

        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->whereRaw('UPPER(currency) = ?', [strtoupper($business->currency)])
            ->orderBy('sort_order')
            ->orderBy('price')
            ->get();

        return view('businesses.subscription.index', compact(
            'business',
            'subscription',
            'plans',
            'payments',
            'changeRequest'
        ));
    }

    public function requestPlanChange(
        Request $request,
        Business $business,
        SubscriptionPlan $subscriptionPlan,
        BillingService $billing
    ) {
        $this->ensureOwner($business, $request);

        $currentSubscription = $business->subscriptions()
            ->latest('id')
            ->first();

        abort_unless($currentSubscription, 403, 'There is no current subscription to change.');

        abort_unless(
            $subscriptionPlan->is_active &&
            strtoupper($subscriptionPlan->currency) === strtoupper($business->currency),
            404
        );

        $billing->requestPlanChange(
            $business,
            $currentSubscription,
            $subscriptionPlan,
            $request->user()
        );

        return redirect()
            ->route('business.subscription.index', ['business' => $business->slug])
            ->with('success', 'Your plan-change request has been submitted for EES Tech GH review. Your current subscription remains unchanged.');
    }

    public function selectPlan(
        Request $request,
        Business $business,
        SubscriptionPlan $subscriptionPlan,
        BillingService $billing
    ) {
        $this->ensureOwner($business, $request);

        abort_unless(
            $subscriptionPlan->is_active &&
            strtoupper($subscriptionPlan->currency) === strtoupper($business->currency),
            404
        );

        $subscription = $billing->createSubscription(
            $business,
            $subscriptionPlan,
            $request->user()
        );

        return redirect()
            ->route('business.subscription.index', ['business' => $business->slug])
            ->with('success', 'Your subscription has been created. Submit your payment details to continue.');
    }


    public function createChangeRequestPayment(
        Request $request,
        Business $business,
        SubscriptionChangeRequest $changeRequest
    ) {
        $this->ensureOwner($business, $request);

        abort_unless(
            (int) $changeRequest->business_id === (int) $business->id,
            404
        );

        abort_unless(
            $changeRequest->status === SubscriptionChangeRequest::STATUS_APPROVED,
            403,
            'This plan-change request is not currently ready for payment.'
        );

        return view('businesses.subscription.payment', [
            'business' => $business,
            'changeRequest' => $changeRequest,
            'businessSubscription' => null,
        ]);
    }

    public function storeChangeRequestPayment(
        Request $request,
        Business $business,
        SubscriptionChangeRequest $changeRequest,
        BillingService $billing
    ) {
        $this->ensureOwner($business, $request);

        abort_unless(
            (int) $changeRequest->business_id === (int) $business->id,
            404
        );

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:40'],
            'provider' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof_of_payment' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $path = null;

        if ($request->hasFile('proof_of_payment')) {
            $path = $request->file('proof_of_payment')
                ->store("subscription-payments/{$business->id}", 'local');

            if (!$path) {
                throw ValidationException::withMessages([
                    'proof_of_payment' => 'The payment evidence could not be saved. Please try again.',
                ]);
            }
        }

        try {
            $billing->submitPlanChangePayment(
                $business,
                $changeRequest,
                $request->user(),
                [
                    'payment_method' => $validated['payment_method'],
                    'provider' => $validated['provider'] ?? null,
                    'reference' => $validated['reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'proof_of_payment_path' => $path,
                ]
            );
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('business.subscription.index', ['business' => $business->slug])
            ->with('success', 'Plan-change payment submitted. Your current subscription remains unchanged until the payment is approved.');
    }

    public function createPayment(
        Request $request,
        Business $business,
        BusinessSubscription $businessSubscription
    ) {
        $this->ensureOwner($business, $request);

        abort_unless(
            (int) $businessSubscription->business_id === (int) $business->id,
            404
        );

        abort_unless(
            in_array($businessSubscription->status, [
                BusinessSubscription::STATUS_PENDING,
                BusinessSubscription::STATUS_ACTIVE,
                BusinessSubscription::STATUS_OVERDUE,
                BusinessSubscription::STATUS_EXPIRED,
            ], true),
            403,
            'Payment cannot be submitted for this subscription at its current status.'
        );

        return view('businesses.subscription.payment', compact(
            'business',
            'businessSubscription'
        ));
    }

    public function storePayment(
        Request $request,
        Business $business,
        BusinessSubscription $businessSubscription,
        BillingService $billing
    ) {
        $this->ensureOwner($business, $request);

        abort_unless(
            (int) $businessSubscription->business_id === (int) $business->id,
            404
        );

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:40'],
            'provider' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'proof_of_payment' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ]);

        $path = null;

        if ($request->hasFile('proof_of_payment')) {
            $path = $request->file('proof_of_payment')
                ->store("subscription-payments/{$business->id}", 'local');

            if (!$path) {
                throw ValidationException::withMessages([
                    'proof_of_payment' => 'The payment evidence could not be saved. Please try again.',
                ]);
            }
        }

        try {
            $billing->submitPayment(
                $business,
                $businessSubscription,
                $request->user(),
                [
                    // Always charge the price saved on this subscription.
                    // Never trust an amount submitted by the browser.
                    'amount' => $businessSubscription->price,
                    'currency' => $businessSubscription->currency,
                    'payment_method' => $validated['payment_method'],
                    'provider' => $validated['provider'] ?? null,
                    'reference' => $validated['reference'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'proof_of_payment_path' => $path,
                ]
            );
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('business.subscription.index', ['business' => $business->slug])
            ->with('success', 'Payment submitted successfully. Your subscription will remain pending until the platform team reviews it.');
    }
}
