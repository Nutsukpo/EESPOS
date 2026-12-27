@extends('layouts.app')

@section('title', 'Submit Subscription Payment')

@section('styles')
<style>
    .payment-page { max-width: 850px; margin: auto; }
    .payment-panel { background: #fff; border: 1px solid var(--border); border-radius: 15px; padding: 23px; }
    .payment-heading h2 { font-size: 1.3rem; font-weight: 800; }
    .payment-heading p { color: var(--muted); font-size: .8rem; }
    .payment-label { font-size: .74rem; font-weight: 750; margin-bottom: 6px; }
    .payment-control { width: 100%; min-height: 43px; border: 1px solid #dfe8e2; border-radius: 9px; padding: 9px 11px; font-size: .8rem; }
    .payment-help { color: var(--muted); font-size: .7rem; }
    .payment-btn { display: inline-flex; align-items: center; gap: 8px; border: 0; border-radius: 9px; padding: 11px 17px; background: var(--brand); color: #fff; font-size: .78rem; font-weight: 750; }
    .payment-btn:hover { background: var(--brand-light); color: #fff; }
    body.dark-mode .payment-panel { background: #111b2d; border-color: #26344a; }
    body.dark-mode .payment-control { background: #172033; border-color: #34435a; color: #f1f5f2; }
</style>
@endsection

@section('content')
@php
    $isChangeRequestPayment = isset($changeRequest) && $changeRequest;
    $paymentPlanName = $isChangeRequestPayment
        ? $changeRequest->plan_name
        : $businessSubscription->plan_name;
    $paymentCurrency = $isChangeRequestPayment
        ? $changeRequest->currency
        : $businessSubscription->currency;
    $paymentPrice = $isChangeRequestPayment
        ? $changeRequest->price
        : $businessSubscription->price;
    $paymentInterval = $isChangeRequestPayment
        ? $changeRequest->billing_interval
        : $businessSubscription->billing_interval;
@endphp
<div class="payment-page">
    <div class="payment-heading mb-3">
        <h2><i class="fas fa-money-bill-transfer me-2" style="color:#28634a"></i>{{ $isChangeRequestPayment ? 'Submit Plan-Change Payment' : 'Submit Subscription Payment' }}</h2>
        <p>Provide your payment details for platform review. Your current subscription remains unchanged until approval.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="payment-panel mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <div class="payment-help">Subscription plan</div>
                <strong>{{ $paymentPlanName }}</strong>
            </div>
            <div class="text-md-end">
                <div class="payment-help">Plan price</div>
                <strong>{{ $paymentCurrency }} {{ number_format((float) $paymentPrice, 2) }} / {{ $paymentInterval }}</strong>
            </div>
        </div>
    </div>

    <div class="payment-panel">
        <form method="POST"
              action="{{ $isChangeRequestPayment
                    ? route('business.subscription.change-payment.store', ['business' => $business->slug, 'changeRequest' => $changeRequest->id])
                    : route('business.subscription.payment.store', ['business' => $business->slug, 'businessSubscription' => $businessSubscription->id]) }}"
              enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="payment-label">Payment method *</label>
                    <select class="payment-control" name="payment_method" required>
                        <option value="">Select payment method</option>
                        @foreach(['Mobile Money', 'Bank Transfer', 'Cash Deposit', 'Other'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="payment-label">Provider / Network</label>
                    <input class="payment-control" type="text" name="provider" maxlength="100"
                           value="{{ old('provider') }}" placeholder="e.g. MTN, Telecel, Bank name">
                </div>

                <div class="col-md-6">
                    <label class="payment-label">Transaction reference</label>
                    <input class="payment-control" type="text" name="reference" maxlength="150"
                           value="{{ old('reference') }}" placeholder="Enter transaction ID or reference">
                </div>

                <div class="col-12">
                    <label class="payment-label">Proof of payment</label>
                    <input class="payment-control" type="file" name="proof_of_payment" accept=".jpg,.jpeg,.png,.pdf">
                    <div class="payment-help mt-1">Optional. JPG, PNG or PDF. Maximum file size: 5 MB.</div>
                </div>

                <div class="col-12">
                    <label class="payment-label">Additional notes</label>
                    <textarea class="payment-control" name="notes" rows="3" maxlength="2000"
                              placeholder="Any additional information about this payment...">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="alert alert-info small mt-4">
                The amount due is fixed at
                <strong>{{ $paymentCurrency }} {{ number_format((float) $paymentPrice, 2) }}</strong>.
                It is taken directly from your selected subscription. Your submission remains pending until the platform team verifies and approves the payment.
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="payment-btn">
                    <i class="fas fa-paper-plane"></i> Submit Payment
                </button>
                <a href="{{ route('business.subscription.index', ['business' => $business->slug]) }}"
                   class="btn btn-light btn-sm d-flex align-items-center">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
