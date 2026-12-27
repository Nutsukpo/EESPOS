@extends('layouts.app')

@section('title', 'Subscription & Billing')

@section('styles')
<style>
    .billing-page { max-width: 1250px; margin: auto; }
    .billing-heading { margin-bottom: 22px; }
    .billing-heading h2 { font-size: 1.35rem; font-weight: 800; margin: 0; }
    .billing-heading p { color: var(--muted); font-size: .8rem; margin: 5px 0 0; }
    .billing-panel { background: #fff; border: 1px solid var(--border); border-radius: 15px; padding: 20px; height: 100%; }
    .billing-panel h5 { font-size: .95rem; font-weight: 800; margin-bottom: 15px; }
    .billing-muted { color: var(--muted); font-size: .76rem; }
    .billing-price { font-size: 1.55rem; font-weight: 850; color: var(--brand); }
    .billing-plan { border: 1px solid var(--border); border-radius: 14px; padding: 19px; height: 100%; }
    .billing-plan h6 { font-weight: 800; font-size: .95rem; }
    .billing-plan ul { padding-left: 18px; color: var(--muted); font-size: .76rem; }
    .billing-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; border: 0; border-radius: 9px; padding: 10px 15px; background: var(--brand); color: #fff; font-size: .76rem; font-weight: 750; }
    .billing-btn:hover { background: var(--brand-light); color: #fff; }
    .billing-status { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: .68rem; font-weight: 800; text-transform: capitalize; background: #eef3f0; color: #52645a; }
    .billing-status.active, .billing-status.trialing, .billing-status.approved { background: #e8f6ed; color: #19834a; }
    .billing-status.pending, .billing-status.overdue { background: #fff5df; color: #946500; }
    .billing-status.expired, .billing-status.cancelled, .billing-status.rejected, .billing-status.suspended { background: #fff0ed; color: #bd4536; }
    .billing-table { width: 100%; border-collapse: collapse; min-width: 650px; }
    .billing-table th { background: #f7faf8; color: #718078; font-size: .66rem; text-transform: uppercase; padding: 12px; text-align: left; }
    .billing-table td { padding: 13px 12px; border-top: 1px solid #edf1ee; font-size: .76rem; }
    .billing-table-wrap { overflow-x: auto; }
    body.dark-mode .billing-panel, body.dark-mode .billing-plan { background: #111b2d; border-color: #26344a; }
    body.dark-mode .billing-table th { background: #172033; }
    body.dark-mode .billing-table td { border-color: #26344a; color: #d5e0d8; }

    .billing-interval-switch {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 4px; border: 1px solid var(--border);
        border-radius: 12px; background: #f4f7f5;
    }
    .billing-interval-btn {
        border: 0; border-radius: 9px; padding: 9px 14px;
        background: transparent; color: #52645a;
        font-size: .76rem; font-weight: 750;
    }
    .billing-interval-btn.active { background: var(--brand); color: #fff; }
    .billing-save {
        display: inline-block; margin-left: 4px; padding: 3px 6px;
        border-radius: 6px; background: #e2f4e8; color: #197346;
        font-size: .62rem; white-space: nowrap;
    }
    .billing-yearly-note {
        padding: 12px 15px; border: 1px solid #cce8d5;
        border-radius: 10px; background: #eff9f2;
        color: #286b45; font-size: .78rem; font-weight: 650;
    }
    .billing-plan {
        position: relative; display: flex; flex-direction: column;
        padding: 21px; transition: transform .18s ease, box-shadow .18s ease;
    }
    .billing-plan:hover {
        transform: translateY(-3px);
        box-shadow: 0 9px 24px rgba(24,55,38,.08);
    }
    .billing-plan-top { min-height: 90px; }
    .billing-plan-top p { margin-top: 7px; }
    .billing-plan-tag {
        display: inline-block; align-self: flex-start; margin-bottom: 12px;
        padding: 5px 9px; border-radius: 20px;
        background: #e8f6ed; color: #19834a;
        font-size: .63rem; font-weight: 800;
    }
    .billing-plan-enterprise {
        border-color: var(--brand); box-shadow: 0 0 0 1px var(--brand);
    }
    .billing-annual-saving {
        margin: 0 0 5px; color: #19834a;
        font-size: .72rem; font-weight: 800;
    }
    .billing-limit {
        display: flex; align-items: center; gap: 10px;
        margin-bottom: 13px; color: var(--muted); font-size: .78rem;
    }
    .billing-limit i { width: 18px; color: var(--brand); text-align: center; }
    .billing-limit strong { color: var(--text, #26352c); }
    .billing-feature-list {
        flex: 1; margin: 8px 0 18px; padding: 0; list-style: none;
    }
    .billing-feature-list li {
        margin-bottom: 8px; color: var(--muted); font-size: .74rem;
    }
    .billing-feature-list i { margin-right: 7px; color: #19834a; }
    .billing-plan form { margin-top: auto; }
    .billing-plan-column[hidden],
    [data-yearly-note][hidden] { display: none !important; }

    body.dark-mode .billing-interval-switch {
        background: #172033; border-color: #26344a;
    }
    body.dark-mode .billing-interval-btn { color: #cbd6cf; }
    body.dark-mode .billing-interval-btn.active { color: #fff; }
    body.dark-mode .billing-yearly-note {
        background: #142c22; border-color: #285b3d; color: #a8dfba;
    }
    body.dark-mode .billing-save { background: #183b29; color: #a8dfba; }
    body.dark-mode .billing-limit strong { color: #e2ebe5; }
    body.dark-mode .billing-plan-tag { background: #183b29; color: #a8dfba; }

    @media(max-width:767px) {
        .billing-panel { padding: 15px; }
        .billing-plan-top { min-height: auto; }
        .billing-interval-switch { width: 100%; }
        .billing-interval-btn { flex: 1; }
    }

    @media(max-width:767px) { .billing-panel { padding: 15px; } }
</style>
@endsection

@section('content')
<div class="billing-page">
    <div class="billing-heading">
        <h2><i class="fas fa-credit-card me-2" style="color:#28634a"></i>Subscription & Billing</h2>
        <p>Manage your EES POS subscription, review available plans and track payments.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small">
            <strong>Please check the following:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="billing-panel">
                <h5>Current Subscription</h5>

                @if($subscription)
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <div class="billing-muted">Selected plan</div>
                            <strong>{{ $subscription->plan_name }}</strong>
                        </div>
                        <span class="billing-status {{ $subscription->status }}">{{ $subscription->status }}</span>
                    </div>

                    <div class="billing-price">
                        {{ $subscription->currency }} {{ number_format((float) $subscription->price, 2) }}
                        <small class="billing-muted">/ {{ $subscription->billing_interval }}</small>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="billing-muted">Current period ends</span>
                        <strong class="small">{{ $subscription->current_period_ends_at?->format('d M Y') ?? 'Not started' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="billing-muted">Next billing date</span>
                        <strong class="small">{{ $subscription->next_billing_at?->format('d M Y') ?? 'Pending review' }}</strong>
                    </div>

                    @if(in_array($subscription->status, ['pending', 'active', 'overdue', 'expired'], true))
                        <a class="billing-btn mt-3"
                           href="{{ route('business.subscription.payment.create', ['business' => $business->slug, 'businessSubscription' => $subscription->id]) }}">
                            <i class="fas fa-upload"></i> Submit Payment
                        </a>
                    @endif
                @else
                    <p class="billing-muted mb-0">No subscription has been selected for this business yet.</p>
                @endif
            </div>
        </div>

        <div class="col-lg-7">
            <div class="billing-panel">
                <h5>How manual payments work</h5>
                <ol class="billing-muted mb-0 ps-3">
                    <li class="mb-2">Choose an available subscription plan.</li>
                    <li class="mb-2">Make payment using the payment method provided by the platform.</li>
                    <li class="mb-2">Submit your transaction reference and optional proof of payment. The amount is fixed by your selected plan.</li>
                    <li>The platform team reviews the submission. Your subscription is activated only after approval.</li>
                </ol>
                <div class="alert alert-info small mt-3 mb-0">
                    Submitting payment details does not activate your subscription.
                </div>
            </div>
        </div>
    </div>

    @php
        $hasCurrentSubscription = $subscription && in_array($subscription->status, [
            'pending', 'trialing', 'active', 'overdue', 'suspended'
        ], true);

        $canRequestPlanChange = $subscription && in_array($subscription->status, [
            'active', 'trialing', 'overdue', 'expired'
        ], true);

        $hasOpenChangeRequest = $changeRequest && in_array($changeRequest->status, [
            'pending_review', 'approved', 'payment_pending'
        ], true);
    @endphp

    @if(!$hasCurrentSubscription || $canRequestPlanChange)
        <section class="mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">
                        {{ $canRequestPlanChange ? 'Explore Subscription Plans' : 'Choose Your Subscription' }}
                    </h5>
                    <p class="billing-muted mb-0">
                        @if($canRequestPlanChange)
                            Compare plans and request an upgrade, downgrade or billing-interval change.
                            Your current subscription stays in place while EES Tech GH reviews your request.
                        @else
                            Select the plan that fits your business. Compare features and billing options below.
                        @endif
                    </p>
                </div>
                <div class="billing-interval-switch" role="group" aria-label="Billing interval">
                    <button type="button" class="billing-interval-btn active"
                            data-interval-button="monthly" aria-pressed="true">Monthly</button>
                    <button type="button" class="billing-interval-btn"
                            data-interval-button="yearly" aria-pressed="false">
                        Yearly <span class="billing-save">2 months free</span>
                    </button>
                </div>
            </div>

            @if($changeRequest)
                <div class="billing-panel mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>Latest plan-change request</strong>
                            <div class="billing-muted">
                                {{ $changeRequest->plan_name }} —
                                {{ $changeRequest->currency }}
                                {{ number_format((float) $changeRequest->price, 2) }}
                                / {{ $changeRequest->billing_interval }}
                            </div>
                        </div>
                        <span class="billing-status {{ $changeRequest->status }}">
                            {{ str_replace('_', ' ', $changeRequest->status) }}
                        </span>
                    </div>

                    @if($changeRequest->review_reason)
                        <p class="billing-muted mt-2 mb-0">
                            <strong>Platform review:</strong> {{ $changeRequest->review_reason }}
                        </p>
                    @endif

                    @if($changeRequest->status === 'pending_review')
                        <p class="billing-muted mt-2 mb-0">
                            Your request is awaiting review. You cannot submit another plan-change request until this one is resolved.
                        </p>
                    @elseif($changeRequest->status === 'approved')
                        <p class="billing-muted mt-2 mb-2">
                            Your plan-change request has been approved. Submit payment for the approved plan below.
                            Your current subscription remains active until payment approval.
                        </p>
                        <a class="billing-btn mt-2"
                           href="{{ route('business.subscription.change-payment.create', ['business' => $business->slug, 'changeRequest' => $changeRequest->id]) }}">
                            <i class="fas fa-upload me-1"></i>
                            Pay for approved plan change
                        </a>
                    @elseif($changeRequest->status === 'payment_pending')
                        <p class="billing-muted mt-2 mb-0">
                            Your plan-change payment has been submitted and is awaiting EES Tech GH review.
                            Your current subscription remains unchanged.
                        </p>
                    @elseif($changeRequest->status === 'rejected')
                        <p class="billing-muted mt-2 mb-0">
                            This request was rejected. You may submit a new request for a plan that suits your business.
                        </p>
                    @elseif($changeRequest->status === 'completed')
                        <p class="billing-muted mt-2 mb-0">
                            This plan change was completed.
                        </p>
                    @endif
                </div>
            @endif

            @if($plans->isEmpty())
                <div class="billing-panel text-center">
                    <p class="billing-muted mb-0">
                        No active subscription plans are currently available in your business currency.
                    </p>
                </div>
            @else
                <div class="billing-yearly-note mb-3" data-yearly-note hidden>
                    <i class="fas fa-gift me-2"></i>
                    Pay for 10 months and enjoy 12 months of service with annual billing.
                </div>

                <div class="row g-3">
                    @foreach($plans as $plan)
                        @php
                            $branchLimit = data_get($plan->limits, 'branches');
                            $staffLimit = data_get($plan->limits, 'staff');
                            $isEnterprise = strtolower($plan->slug) === 'enterprise';
                        @endphp

                        <div class="col-sm-6 col-xl-3 billing-plan-column"
                             data-plan-interval="{{ $plan->billing_interval }}"
                             @if($plan->billing_interval !== 'monthly') hidden @endif>
                            <div class="billing-plan h-100 {{ $isEnterprise ? 'billing-plan-enterprise' : '' }}">
                                @if($isEnterprise)
                                    <div class="billing-plan-tag">For growing businesses</div>
                                @endif

                                <div class="billing-plan-top">
                                    <h6>{{ $plan->name }}</h6>
                                    @if($plan->description)
                                        <p class="billing-muted">{{ $plan->description }}</p>
                                    @endif
                                </div>

                                <div class="billing-price mb-1">
                                    {{ strtoupper($plan->currency) }}
                                    {{ number_format((float) $plan->price, 2) }}
                                </div>
                                <div class="billing-muted mb-3">
                                    per {{ $plan->billing_interval === 'yearly' ? 'year' : 'month' }}
                                </div>

                                @if($plan->billing_interval === 'yearly')
                                    <div class="billing-annual-saving">
                                        <i class="fas fa-check-circle me-1"></i>2 months free
                                    </div>
                                @endif

                                <hr>

                                <div class="billing-limit">
                                    <i class="fas fa-store"></i>
                                    <span>
                                        <strong>{{ $branchLimit === null ? 'Unlimited' : $branchLimit }}</strong>
                                        {{ $branchLimit === 1 ? 'branch' : 'branches' }}
                                    </span>
                                </div>
                                <div class="billing-limit">
                                    <i class="fas fa-users"></i>
                                    <span>
                                        <strong>{{ $staffLimit === null ? 'Unlimited' : $staffLimit }}</strong>
                                        staff accounts
                                    </span>
                                </div>

                                @if(is_array($plan->features) && count($plan->features))
                                    <ul class="billing-feature-list">
                                        @foreach($plan->features as $key => $feature)
                                            @if(!in_array($key, ['branches', 'staff'], true))
                                                <li>
                                                    <i class="fas fa-check"></i>
                                                    {{ is_array($feature) ? ($feature['name'] ?? json_encode($feature)) : $feature }}
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                @endif

                                @if($canRequestPlanChange)
                                    @if(!$hasOpenChangeRequest)
                                        <form method="POST"
                                              action="{{ route('business.subscription.change.request', ['business' => $business->slug, 'subscriptionPlan' => $plan->id]) }}"
                                              onsubmit="return confirm('Request the {{ addslashes($plan->name) }} {{ $plan->billing_interval }} plan? Your current subscription will remain unchanged until the new payment is approved.');">
                                            @csrf
                                            <button type="submit" class="billing-btn w-100">
                                                Request {{ $plan->name }}
                                                <i class="fas fa-arrow-right ms-1"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="billing-btn w-100" disabled style="opacity:.55;cursor:not-allowed;">
                                            Request already in progress
                                        </button>
                                    @endif
                                @else
                                    <form method="POST"
                                          action="{{ route('business.subscription.select-plan', ['business' => $business->slug, 'subscriptionPlan' => $plan->id]) }}"
                                          onsubmit="return confirm('Select the {{ addslashes($plan->name) }} {{ $plan->billing_interval }} plan?');">
                                        @csrf
                                        <button type="submit" class="billing-btn w-100">
                                            Choose {{ $plan->name }}
                                            <i class="fas fa-arrow-right ms-1"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const buttons = document.querySelectorAll('[data-interval-button]');
            const cards = document.querySelectorAll('[data-plan-interval]');
            const yearlyNote = document.querySelector('[data-yearly-note]');

            function setBillingInterval(interval) {
                buttons.forEach(function (button) {
                    const selected = button.dataset.intervalButton === interval;
                    button.classList.toggle('active', selected);
                    button.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });

                cards.forEach(function (card) {
                    card.hidden = card.dataset.planInterval !== interval;
                });

                if (yearlyNote) yearlyNote.hidden = interval !== 'yearly';
            }

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    setBillingInterval(button.dataset.intervalButton);
                });
            });

            setBillingInterval('monthly');
        });
    </script>

    <div class="billing-panel">
        <h5>Payment History</h5>
        @if($payments->isEmpty())
            <p class="billing-muted mb-0">No payment submissions have been recorded yet.</p>
        @else
            <div class="billing-table-wrap">
                <table class="billing-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Reference</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            <tr>
                                <td>{{ $payment->submitted_at?->format('d M Y, H:i') ?? $payment->created_at->format('d M Y') }}</td>
                                <td>{{ $payment->subscription?->plan_name ?? 'Subscription' }}</td>
                                <td class="fw-bold">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>{{ $payment->reference ?: '—' }}</td>
                                <td><span class="billing-status {{ $payment->status }}">{{ $payment->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
@endsection
