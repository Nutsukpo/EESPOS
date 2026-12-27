<?php

namespace App\Services\Billing;

use App\Models\BillingAuditLog;
use App\Models\Business;
use App\Models\BusinessSubscription;
use App\Models\PlatformStaff;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionChangeRequest;
use App\Models\SubscriptionPaymentReview;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingService
{
    /**
     * Create a pending subscription using a snapshot of the selected plan.
     *
     * Existing businesses without subscriptions remain unaffected.
     */
    public function createSubscription(
        Business $business,
        SubscriptionPlan $plan,
        ?User $actor = null
    ): BusinessSubscription {
        return DB::transaction(function () use ($business, $plan, $actor) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPlan = SubscriptionPlan::query()
                ->whereKey($plan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$lockedPlan->is_active) {
                $this->fail('plan', 'This subscription plan is not currently available.');
            }

            if (strtoupper($lockedBusiness->currency) !== strtoupper($lockedPlan->currency)) {
                $this->fail('plan', 'The plan currency must match the business currency.');
            }

            $existing = BusinessSubscription::query()
                ->where('business_id', $lockedBusiness->id)
                ->whereIn('status', [
                    BusinessSubscription::STATUS_PENDING,
                    BusinessSubscription::STATUS_TRIALING,
                    BusinessSubscription::STATUS_ACTIVE,
                    BusinessSubscription::STATUS_OVERDUE,
                    BusinessSubscription::STATUS_SUSPENDED,
                ])
                ->lockForUpdate()
                ->exists();

            if ($existing) {
                $this->fail('subscription', 'This business already has a current subscription. Manage or end it before creating another.');
            }

            $subscription = BusinessSubscription::create([
                'business_id' => $lockedBusiness->id,
                'subscription_plan_id' => $lockedPlan->id,
                'plan_name' => $lockedPlan->name,
                'status' => BusinessSubscription::STATUS_PENDING,
                'price' => $lockedPlan->price,
                'currency' => strtoupper($lockedPlan->currency),
                'billing_interval' => $lockedPlan->billing_interval,
                'features_snapshot' => $lockedPlan->features,
                'limits_snapshot' => $lockedPlan->limits,
            ]);

            $this->audit(
                $actor,
                $lockedBusiness,
                'subscription.created',
                $subscription,
                null,
                $subscription->only([
                    'plan_name',
                    'status',
                    'price',
                    'currency',
                    'billing_interval',
                ])
            );

            return $subscription;
        });
    }

    /**
     * Record a manual payment submission.
     * Submission never activates or extends a subscription.
     */
    public function submitPayment(
        Business $business,
        BusinessSubscription $subscription,
        User $actor,
        array $details
    ): SubscriptionPayment {
        return DB::transaction(function () use ($business, $subscription, $actor, $details) {
            $lockedSubscription = BusinessSubscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedSubscription->business_id !== (int) $business->id) {
                $this->fail('subscription', 'The subscription does not belong to this business.');
            }

            if (!in_array($lockedSubscription->status, [
                BusinessSubscription::STATUS_PENDING,
                BusinessSubscription::STATUS_ACTIVE,
                BusinessSubscription::STATUS_OVERDUE,
                BusinessSubscription::STATUS_EXPIRED,
            ], true)) {
                $this->fail('subscription', 'A payment cannot be submitted for this subscription in its current status.');
            }

            $amount = $this->decimalUnits($details['amount'] ?? '');
            $currency = strtoupper(trim((string) ($details['currency'] ?? '')));

            if ($amount === null || $amount === '0') {
                $this->fail('amount', 'Enter a valid payment amount greater than zero.');
            }

            if ($currency !== strtoupper($lockedSubscription->currency)) {
                $this->fail('currency', 'The payment currency must match the subscription currency.');
            }

            $paymentMethod = trim((string) ($details['payment_method'] ?? ''));

            if ($paymentMethod === '' || strlen($paymentMethod) > 40) {
                $this->fail('payment_method', 'A valid payment method is required.');
            }

            $reference = isset($details['reference'])
                ? trim((string) $details['reference'])
                : null;

            if ($reference !== null && $reference !== '') {
                $duplicate = SubscriptionPayment::query()
                    ->where('business_id', $business->id)
                    ->where('reference', $reference)
                    ->exists();

                if ($duplicate) {
                    $this->fail('reference', 'This payment reference has already been submitted.');
                }
            }

            $payment = SubscriptionPayment::create([
                'business_id' => $business->id,
                'business_subscription_id' => $lockedSubscription->id,
                'amount' => $details['amount'],
                'currency' => $currency,
                'payment_method' => $paymentMethod,
                'provider' => $details['provider'] ?? null,
                'reference' => $reference ?: null,
                'status' => SubscriptionPayment::STATUS_PENDING,
                'proof_of_payment_path' => $details['proof_of_payment_path'] ?? null,
                'submitted_at' => now(),
                'notes' => $details['notes'] ?? null,
            ]);

            $this->audit(
                $actor,
                $business,
                'payment.submitted',
                $payment,
                null,
                $payment->only([
                    'amount',
                    'currency',
                    'payment_method',
                    'reference',
                    'status',
                ])
            );

            return $payment;
        });
    }


    /**
     * Create a plan-change request without altering the current subscription.
     */
    public function requestPlanChange(
        Business $business,
        BusinessSubscription $currentSubscription,
        SubscriptionPlan $plan,
        User $actor
    ): SubscriptionChangeRequest {
        return DB::transaction(function () use ($business, $currentSubscription, $plan, $actor) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedSubscription = BusinessSubscription::query()
                ->whereKey($currentSubscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPlan = SubscriptionPlan::query()
                ->whereKey($plan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedSubscription->business_id !== (int) $lockedBusiness->id) {
                $this->fail('subscription', 'The current subscription does not belong to this business.');
            }

            if (!in_array($lockedSubscription->status, [
                BusinessSubscription::STATUS_ACTIVE,
                BusinessSubscription::STATUS_TRIALING,
                BusinessSubscription::STATUS_OVERDUE,
                BusinessSubscription::STATUS_EXPIRED,
            ], true)) {
                $this->fail('subscription', 'A plan change cannot be requested for this subscription in its current status.');
            }

            if (!$lockedPlan->is_active) {
                $this->fail('plan', 'This subscription plan is not currently available.');
            }

            if (strtoupper($lockedBusiness->currency) !== strtoupper($lockedPlan->currency)) {
                $this->fail('plan', 'The plan currency must match the business currency.');
            }

            $openRequest = SubscriptionChangeRequest::query()
                ->where('business_id', $lockedBusiness->id)
                ->whereIn('status', [
                    SubscriptionChangeRequest::STATUS_PENDING_REVIEW,
                    SubscriptionChangeRequest::STATUS_APPROVED,
                    SubscriptionChangeRequest::STATUS_PAYMENT_PENDING,
                ])
                ->lockForUpdate()
                ->exists();

            if ($openRequest) {
                $this->fail('plan', 'Your business already has an unresolved plan-change request.');
            }

            $request = SubscriptionChangeRequest::create([
                'business_id' => $lockedBusiness->id,
                'current_subscription_id' => $lockedSubscription->id,
                'requested_plan_id' => $lockedPlan->id,
                'plan_name' => $lockedPlan->name,
                'price' => $lockedPlan->price,
                'currency' => strtoupper($lockedPlan->currency),
                'billing_interval' => $lockedPlan->billing_interval,
                'features_snapshot' => $lockedPlan->features,
                'limits_snapshot' => $lockedPlan->limits,
                'status' => SubscriptionChangeRequest::STATUS_PENDING_REVIEW,
            ]);

            $this->audit(
                $actor,
                $lockedBusiness,
                'subscription_change.requested',
                $request,
                null,
                [
                    'plan_name' => $request->plan_name,
                    'price' => $request->price,
                    'currency' => $request->currency,
                    'billing_interval' => $request->billing_interval,
                    'status' => $request->status,
                ]
            );

            return $request;
        });
    }

    /**
     * Approve or reject a customer's plan-change request.
     */
    public function reviewPlanChangeRequest(
        SubscriptionChangeRequest $changeRequest,
        PlatformStaff $reviewer,
        string $decision,
        ?string $reason = null
    ): SubscriptionChangeRequest {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            $this->fail('decision', 'The review decision must be approved or rejected.');
        }

        if ($decision === 'rejected' && trim((string) $reason) === '') {
            $this->fail('reason', 'A reason is required when rejecting a plan-change request.');
        }

        return DB::transaction(function () use ($changeRequest, $reviewer, $decision, $reason) {
            $authorized = PlatformStaff::query()
                ->whereKey($reviewer->id)
                ->where('is_active', true)
                ->exists();

            if (!$authorized) {
                $this->fail('reviewer', 'Only an active EES Tech GH administrator can review plan-change requests.');
            }

            $lockedRequest = SubscriptionChangeRequest::query()
                ->whereKey($changeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== SubscriptionChangeRequest::STATUS_PENDING_REVIEW) {
                $this->fail('request', 'Only requests awaiting review can be approved or rejected.');
            }

            $lockedRequest->status = $decision === 'approved'
                ? SubscriptionChangeRequest::STATUS_APPROVED
                : SubscriptionChangeRequest::STATUS_REJECTED;

            $lockedRequest->reviewed_by_platform_staff_id = $reviewer->id;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->review_reason = $reason;
            $lockedRequest->save();

            BillingAuditLog::create([
                'actor_id' => null,
                'platform_staff_id' => $reviewer->id,
                'business_id' => $lockedRequest->business_id,
                'action' => 'subscription_change.' . $decision,
                'target_type' => $lockedRequest::class,
                'target_id' => $lockedRequest->getKey(),
                'before_values' => [
                    'status' => SubscriptionChangeRequest::STATUS_PENDING_REVIEW,
                ],
                'after_values' => [
                    'status' => $lockedRequest->status,
                    'reason' => $reason,
                    'plan_name' => $lockedRequest->plan_name,
                    'price' => $lockedRequest->price,
                    'currency' => $lockedRequest->currency,
                    'billing_interval' => $lockedRequest->billing_interval,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $lockedRequest->fresh(['business', 'reviewer']);
        });
    }


    /**
     * Submit payment for an approved plan-change request.
     * The amount and currency always come from the saved request snapshot.
     */
    public function submitPlanChangePayment(
        Business $business,
        SubscriptionChangeRequest $changeRequest,
        User $actor,
        array $details
    ): SubscriptionPayment {
        return DB::transaction(function () use ($business, $changeRequest, $actor, $details) {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedRequest = SubscriptionChangeRequest::query()
                ->whereKey($changeRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $lockedRequest->business_id !== (int) $lockedBusiness->id) {
                $this->fail('request', 'This plan-change request does not belong to this business.');
            }

            if ($lockedRequest->status !== SubscriptionChangeRequest::STATUS_APPROVED) {
                $this->fail('request', 'Only an approved plan-change request can receive payment.');
            }

            $currentSubscription = BusinessSubscription::query()
                ->whereKey($lockedRequest->current_subscription_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $currentSubscription->business_id !== (int) $lockedBusiness->id ||
                !in_array($currentSubscription->status, [
                    BusinessSubscription::STATUS_ACTIVE,
                    BusinessSubscription::STATUS_TRIALING,
                    BusinessSubscription::STATUS_OVERDUE,
                    BusinessSubscription::STATUS_EXPIRED,
                ], true)) {
                $this->fail('subscription', 'The current subscription is no longer eligible for this plan change.');
            }

            $pendingPaymentExists = SubscriptionPayment::query()
                ->where('subscription_change_request_id', $lockedRequest->id)
                ->where('status', SubscriptionPayment::STATUS_PENDING)
                ->exists();

            if ($pendingPaymentExists) {
                $this->fail('payment', 'A payment for this plan-change request is already awaiting review.');
            }

            $paymentMethod = trim((string) ($details['payment_method'] ?? ''));

            if ($paymentMethod === '' || strlen($paymentMethod) > 40) {
                $this->fail('payment_method', 'A valid payment method is required.');
            }

            $reference = isset($details['reference'])
                ? trim((string) $details['reference'])
                : null;

            if ($reference !== null && $reference !== '') {
                $duplicate = SubscriptionPayment::query()
                    ->where('business_id', $lockedBusiness->id)
                    ->where('reference', $reference)
                    ->exists();

                if ($duplicate) {
                    $this->fail('reference', 'This payment reference has already been submitted.');
                }
            }

            $payment = SubscriptionPayment::create([
                'business_id' => $lockedBusiness->id,
                'business_subscription_id' => $currentSubscription->id,
                'subscription_change_request_id' => $lockedRequest->id,
                'amount' => $lockedRequest->price,
                'currency' => strtoupper($lockedRequest->currency),
                'payment_method' => $paymentMethod,
                'provider' => $details['provider'] ?? null,
                'reference' => $reference ?: null,
                'status' => SubscriptionPayment::STATUS_PENDING,
                'proof_of_payment_path' => $details['proof_of_payment_path'] ?? null,
                'submitted_at' => now(),
                'notes' => $details['notes'] ?? null,
            ]);

            $lockedRequest->status = SubscriptionChangeRequest::STATUS_PAYMENT_PENDING;
            $lockedRequest->save();

            $this->audit(
                $actor,
                $lockedBusiness,
                'subscription_change.payment_submitted',
                $payment,
                null,
                [
                    'subscription_change_request_id' => $lockedRequest->id,
                    'plan_name' => $lockedRequest->plan_name,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'status' => $payment->status,
                ]
            );

            return $payment;
        });
    }

    /**
     * Approve or reject a pending payment.
     * Only an active, non-revoked platform administrator may review it.
     */
    public function reviewPayment(
        SubscriptionPayment $payment,
        PlatformStaff $reviewer,
        string $decision,
        ?string $reason = null
    ): SubscriptionPayment {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            $this->fail('decision', 'The review decision must be approved or rejected.');
        }

        if (!PlatformStaff::query()
            ->whereKey($reviewer->id)
            ->where('is_active', true)
            ->exists()) {
            $this->fail('reviewer', 'Only an active EES Tech GH administrator can review subscription payments.');
        }

        if ($payment->subscription_change_request_id) {
            return $this->reviewPlanChangePayment($payment, $reviewer, $decision, $reason);
        }

        return DB::transaction(function () use ($payment, $reviewer, $decision, $reason) {
            $lockedPayment = SubscriptionPayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Recheck authorization inside the transaction to prevent
            // a revoked or deactivated administrator from completing a review.
            $stillAuthorized = PlatformStaff::query()
                ->whereKey($reviewer->id)
                ->where('is_active', true)
                ->exists();

            if (!$stillAuthorized) {
                $this->fail('reviewer', 'Only an active EES Tech GH administrator can review subscription payments.');
            }

            if ($lockedPayment->status !== SubscriptionPayment::STATUS_PENDING) {
                $this->fail('payment', 'Only pending payments can be reviewed. This payment has already been processed.');
            }

            $subscription = BusinessSubscription::query()
                ->whereKey($lockedPayment->business_subscription_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $subscription->business_id !== (int) $lockedPayment->business_id) {
                $this->fail('payment', 'The payment and subscription business records do not match.');
            }

            $business = Business::query()
                ->whereKey($lockedPayment->business_id)
                ->firstOrFail();

            $previousPaymentStatus = $lockedPayment->status;
            $previousSubscriptionStatus = $subscription->status;

            if ($decision === 'approved') {
                $paymentAmount = $this->decimalUnits($lockedPayment->amount);
                $subscriptionAmount = $this->decimalUnits($subscription->price);

                if ($paymentAmount === null || $paymentAmount !== $subscriptionAmount) {
                    $this->fail('amount', 'The payment amount does not match the subscription amount. It cannot be approved.');
                }

                if (strtoupper($lockedPayment->currency) !== strtoupper($subscription->currency)) {
                    $this->fail('currency', 'The payment currency does not match the subscription currency.');
                }

                $now = now();

                $periodStart = $subscription->current_period_ends_at
                    && $subscription->current_period_ends_at->greaterThan($now)
                    ? $subscription->current_period_ends_at->copy()
                    : $now->copy();

                if ($subscription->billing_interval === 'monthly') {
                    $periodEnd = $periodStart->copy()->addMonthNoOverflow();
                } elseif ($subscription->billing_interval === 'yearly') {
                    $periodEnd = $periodStart->copy()->addYearNoOverflow();
                } else {
                    $this->fail('billing_interval', 'The subscription has an unsupported billing interval.');
                }

                $lockedPayment->status = SubscriptionPayment::STATUS_APPROVED;
                $lockedPayment->paid_at = $now;
                $lockedPayment->save();

                $subscription->status = BusinessSubscription::STATUS_ACTIVE;
                $subscription->starts_at = $subscription->starts_at ?? $now;
                $subscription->current_period_starts_at = $periodStart;
                $subscription->current_period_ends_at = $periodEnd;
                $subscription->next_billing_at = $periodEnd;
                $subscription->grace_ends_at = null;
                $subscription->cancelled_at = null;
                $subscription->ended_at = null;
                $subscription->save();
            } else {
                $lockedPayment->status = SubscriptionPayment::STATUS_REJECTED;
                $lockedPayment->save();
            }

            $lockedPayment->reviews()->create([
                'reviewed_by' => null,
                'reviewed_by_platform_staff_id' => $reviewer->id,
                'decision' => $decision,
                'reason' => $reason,
                'previous_status' => $previousPaymentStatus,
                'new_status' => $lockedPayment->status,
                'reviewed_at' => now(),
            ]);

            BillingAuditLog::create([
                'actor_id' => null,
                'platform_staff_id' => $reviewer->id,
                'business_id' => $business->id,
                'action' => 'payment.' . $decision,
                'target_type' => $lockedPayment::class,
                'target_id' => $lockedPayment->getKey(),
                'before_values' => [
                    'payment_status' => $previousPaymentStatus,
                    'subscription_status' => $previousSubscriptionStatus,
                ],
                'after_values' => [
                    'payment_status' => $lockedPayment->status,
                    'subscription_status' => $subscription->status,
                    'reason' => $reason,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $lockedPayment->fresh(['reviews', 'subscription']);
        });
    }


    /**
     * Review payment for a plan change. The current subscription is replaced
     * only after the new payment has been approved.
     */
    private function reviewPlanChangePayment(
        SubscriptionPayment $payment,
        PlatformStaff $reviewer,
        string $decision,
        ?string $reason
    ): SubscriptionPayment {
        return DB::transaction(function () use ($payment, $reviewer, $decision, $reason) {
            $lockedPayment = SubscriptionPayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $authorized = PlatformStaff::query()
                ->whereKey($reviewer->id)
                ->where('is_active', true)
                ->exists();

            if (!$authorized) {
                $this->fail('reviewer', 'Only an active EES Tech GH administrator can review subscription payments.');
            }

            if ($lockedPayment->status !== SubscriptionPayment::STATUS_PENDING) {
                $this->fail('payment', 'Only pending payments can be reviewed.');
            }

            $lockedRequest = SubscriptionChangeRequest::query()
                ->whereKey($lockedPayment->subscription_change_request_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== SubscriptionChangeRequest::STATUS_PAYMENT_PENDING) {
                $this->fail('request', 'This plan-change request is not awaiting payment review.');
            }

            if ((int) $lockedRequest->business_id !== (int) $lockedPayment->business_id) {
                $this->fail('payment', 'The payment and plan-change request do not belong to the same business.');
            }

            $business = Business::query()
                ->whereKey($lockedPayment->business_id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldSubscription = BusinessSubscription::query()
                ->whereKey($lockedRequest->current_subscription_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $oldSubscription->business_id !== (int) $business->id ||
                (int) $lockedPayment->business_subscription_id !== (int) $oldSubscription->id) {
                $this->fail('payment', 'The payment is not linked to the current subscription for this request.');
            }

            $previousPaymentStatus = $lockedPayment->status;
            $previousRequestStatus = $lockedRequest->status;
            $previousSubscriptionStatus = $oldSubscription->status;
            $now = now();

            if ($decision === 'approved') {
                $paymentAmount = $this->decimalUnits($lockedPayment->amount);
                $requestAmount = $this->decimalUnits($lockedRequest->price);

                if ($paymentAmount === null || $paymentAmount !== $requestAmount) {
                    $this->fail('amount', 'The payment amount does not match the approved plan-change amount.');
                }

                if (strtoupper($lockedPayment->currency) !== strtoupper($lockedRequest->currency)) {
                    $this->fail('currency', 'The payment currency does not match the approved plan-change currency.');
                }

                if (!in_array($oldSubscription->status, [
                    BusinessSubscription::STATUS_ACTIVE,
                    BusinessSubscription::STATUS_TRIALING,
                    BusinessSubscription::STATUS_OVERDUE,
                    BusinessSubscription::STATUS_EXPIRED,
                ], true)) {
                    $this->fail('subscription', 'The existing subscription is no longer eligible to be replaced.');
                }

                if ($lockedRequest->billing_interval === 'monthly') {
                    $periodEnd = $now->copy()->addMonthNoOverflow();
                } elseif ($lockedRequest->billing_interval === 'yearly') {
                    $periodEnd = $now->copy()->addYearNoOverflow();
                } else {
                    $this->fail('billing_interval', 'The approved plan has an unsupported billing interval.');
                }

                $newSubscription = BusinessSubscription::create([
                    'business_id' => $business->id,
                    'subscription_plan_id' => $lockedRequest->requested_plan_id,
                    'plan_name' => $lockedRequest->plan_name,
                    'status' => BusinessSubscription::STATUS_ACTIVE,
                    'price' => $lockedRequest->price,
                    'currency' => strtoupper($lockedRequest->currency),
                    'billing_interval' => $lockedRequest->billing_interval,
                    'starts_at' => $now,
                    'current_period_starts_at' => $now,
                    'current_period_ends_at' => $periodEnd,
                    'next_billing_at' => $periodEnd,
                    'grace_ends_at' => null,
                    'features_snapshot' => $lockedRequest->features_snapshot,
                    'limits_snapshot' => $lockedRequest->limits_snapshot,
                ]);

                $oldSubscription->status = BusinessSubscription::STATUS_CANCELLED;
                $oldSubscription->cancelled_at = $now;
                $oldSubscription->ended_at = $now;
                $oldSubscription->save();

                $lockedPayment->status = SubscriptionPayment::STATUS_APPROVED;
                $lockedPayment->paid_at = $now;

                // Reassign only this plan-change payment. Historical payments
                // remain attached to their original subscriptions.
                $lockedPayment->business_subscription_id = $newSubscription->id;
                $lockedPayment->save();

                $lockedRequest->status = SubscriptionChangeRequest::STATUS_COMPLETED;
                $lockedRequest->resulting_subscription_id = $newSubscription->id;
                $lockedRequest->completed_at = $now;
                $lockedRequest->save();

                BillingAuditLog::create([
                    'actor_id' => null,
                    'platform_staff_id' => $reviewer->id,
                    'business_id' => $business->id,
                    'action' => 'subscription_change.completed',
                    'target_type' => $lockedRequest::class,
                    'target_id' => $lockedRequest->id,
                    'before_values' => [
                        'old_subscription_id' => $oldSubscription->id,
                        'old_subscription_status' => $previousSubscriptionStatus,
                        'request_status' => $previousRequestStatus,
                    ],
                    'after_values' => [
                        'old_subscription_status' => $oldSubscription->status,
                        'new_subscription_id' => $newSubscription->id,
                        'new_subscription_status' => $newSubscription->status,
                        'request_status' => $lockedRequest->status,
                    ],
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            } else {
                $lockedPayment->status = SubscriptionPayment::STATUS_REJECTED;
                $lockedPayment->save();

                // The approved request remains valid; the owner may submit
                // another payment with a corrected reference or evidence.
                $lockedRequest->status = SubscriptionChangeRequest::STATUS_APPROVED;
                $lockedRequest->save();
            }

            $lockedPayment->reviews()->create([
                'reviewed_by' => null,
                'reviewed_by_platform_staff_id' => $reviewer->id,
                'decision' => $decision,
                'reason' => $reason,
                'previous_status' => $previousPaymentStatus,
                'new_status' => $lockedPayment->status,
                'reviewed_at' => $now,
            ]);

            BillingAuditLog::create([
                'actor_id' => null,
                'platform_staff_id' => $reviewer->id,
                'business_id' => $business->id,
                'action' => 'payment.' . $decision,
                'target_type' => $lockedPayment::class,
                'target_id' => $lockedPayment->id,
                'before_values' => [
                    'payment_status' => $previousPaymentStatus,
                    'request_status' => $previousRequestStatus,
                    'subscription_status' => $previousSubscriptionStatus,
                ],
                'after_values' => [
                    'payment_status' => $lockedPayment->status,
                    'request_status' => $lockedRequest->status,
                    'subscription_status' => $decision === 'approved'
                        ? BusinessSubscription::STATUS_ACTIVE
                        : $oldSubscription->status,
                    'reason' => $reason,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $lockedPayment->fresh(['reviews', 'subscription', 'changeRequest']);
        });
    }

    /**
     * Store a billing audit event.
     */
    private function audit(
        ?User $actor,
        ?Business $business,
        string $action,
        object $target,
        ?array $before,
        ?array $after
    ): BillingAuditLog {
        return BillingAuditLog::create([
            'actor_id' => $actor?->id,
            'business_id' => $business?->id,
            'action' => $action,
            'target_type' => $target::class,
            'target_id' => $target->getKey(),
            'before_values' => $before,
            'after_values' => $after,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Convert a decimal monetary value to four-decimal integer units
     * without relying on floating-point comparisons or BCMath.
     */
    private function decimalUnits(mixed $value): ?string
    {
        $value = trim((string) $value);

        if (!preg_match('/^\d+(?:\.\d{1,4})?$/', $value)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = str_pad($fraction, 4, '0');

        $units = ltrim($whole . $fraction, '0');

        return $units === '' ? '0' : $units;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
