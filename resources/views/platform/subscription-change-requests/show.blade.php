@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Plan Change Request #{{ $changeRequest->id }}</h1>
            <p class="text-muted mb-0">{{ $changeRequest->business?->name ?? 'Deleted business' }}</p>
        </div>
        <a href="{{ route('platform.subscription-change-requests.index') }}"
           class="btn btn-outline-secondary">Back to Requests</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5>Business details</h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Business</dt>
                        <dd class="col-sm-7">{{ $changeRequest->business?->name ?? 'Deleted business' }}</dd>
                        <dt class="col-sm-5">Owner</dt>
                        <dd class="col-sm-7">{{ $changeRequest->business?->owner?->name ?? '—' }}</dd>
                        <dt class="col-sm-5">Owner email</dt>
                        <dd class="col-sm-7">{{ $changeRequest->business?->owner?->email ?? '—' }}</dd>
                        <dt class="col-sm-5">Requested</dt>
                        <dd class="col-sm-7">{{ $changeRequest->created_at?->format('d M Y H:i') ?? '—' }}</dd>
                        <dt class="col-sm-5">Status</dt>
                        <dd class="col-sm-7">{{ ucwords(str_replace('_', ' ', $changeRequest->status)) }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5>Subscription change</h5>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Current plan</dt>
                        <dd class="col-sm-7">{{ $changeRequest->currentSubscription?->plan_name ?? '—' }}</dd>
                        <dt class="col-sm-5">Current status</dt>
                        <dd class="col-sm-7">{{ ucfirst($changeRequest->currentSubscription?->status ?? '—') }}</dd>
                        <dt class="col-sm-5">Requested plan</dt>
                        <dd class="col-sm-7 fw-semibold">{{ $changeRequest->plan_name }}</dd>
                        <dt class="col-sm-5">Requested price</dt>
                        <dd class="col-sm-7">{{ $changeRequest->currency }} {{ number_format((float) $changeRequest->price, 2) }}</dd>
                        <dt class="col-sm-5">Billing interval</dt>
                        <dd class="col-sm-7">{{ ucfirst($changeRequest->billing_interval) }}</dd>
                    </dl>

                    @if(is_array($changeRequest->limits_snapshot) && count($changeRequest->limits_snapshot))
                        <hr>
                        <h6>Requested plan limits</h6>
                        <ul class="mb-0">
                            @foreach($changeRequest->limits_snapshot as $key => $value)
                                <li>{{ ucwords(str_replace('_', ' ', $key)) }}:
                                    {{ is_null($value) ? 'Unlimited' : $value }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if(is_array($changeRequest->features_snapshot) && count($changeRequest->features_snapshot))
                        <hr>
                        <h6>Requested plan features</h6>
                        <ul class="mb-0">
                            @foreach($changeRequest->features_snapshot as $feature)
                                <li>{{ is_array($feature) ? ($feature['name'] ?? json_encode($feature)) : $feature }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($changeRequest->status === 'pending_review')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5>Review request</h5>
                <p class="text-muted">
                    Approval allows the customer to submit payment for the requested plan.
                    The current subscription remains unchanged until that payment is approved.
                </p>
                <form method="POST" action="{{ route('platform.subscription-change-requests.review', $changeRequest) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Review reason / notes</label>
                        <textarea name="reason" rows="3" maxlength="2000" class="form-control"
                                  placeholder="Required when rejecting; optional when approving.">{{ old('reason') }}</textarea>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button name="decision" value="approved" class="btn btn-success"
                                onclick="return confirm('Approve this plan-change request?')">
                            Approve Request
                        </button>
                        <button name="decision" value="rejected" class="btn btn-outline-danger"
                                onclick="return confirm('Reject this plan-change request?')">
                            Reject Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($changeRequest->status === 'approved')
        <div class="alert alert-success">
            This request is approved. The customer can submit payment for the requested plan.
            The current subscription remains active until payment approval.
        </div>
    @elseif($changeRequest->status === 'payment_pending')
        <div class="alert alert-info">
            The customer has submitted payment. Review it in the Payments section.
            The current subscription remains unchanged until payment approval.
        </div>
    @elseif($changeRequest->status === 'rejected')
        <div class="alert alert-danger">
            <strong>Request rejected.</strong>
            {{ $changeRequest->review_reason ?: 'No reason recorded.' }}
        </div>
    @elseif($changeRequest->status === 'completed')
        <div class="alert alert-success">
            This plan change has been completed.
            @if($changeRequest->resultingSubscription)
                New subscription:
                <a href="{{ route('platform.subscriptions.show', $changeRequest->resultingSubscription) }}">
                    #{{ $changeRequest->resultingSubscription->id }}
                </a>
            @endif
        </div>
    @endif

    @if($changeRequest->reviewed_at)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h5>Review history</h5>
                <p class="mb-1">
                    <strong>Reviewed by:</strong> {{ $changeRequest->reviewer?->name ?? 'Former administrator' }}
                </p>
                <p class="mb-1">
                    <strong>Reviewed at:</strong> {{ $changeRequest->reviewed_at->format('d M Y H:i') }}
                </p>
                <p class="mb-0">
                    <strong>Reason / notes:</strong> {{ $changeRequest->review_reason ?: 'No reason recorded.' }}
                </p>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="mb-3">Payments for this request</h5>
            @forelse($changeRequest->payments as $payment)
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</strong>
                        <span class="badge bg-{{ $payment->status === 'approved' ? 'success' : ($payment->status === 'pending' ? 'warning text-dark' : 'secondary') }}">
                            {{ ucfirst($payment->status) }}
                        </span>
                    </div>
                    <div class="small text-muted">
                        {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}
                        · {{ $payment->reference ?: 'No reference' }}
                        · {{ $payment->submitted_at?->format('d M Y H:i') ?? '—' }}
                    </div>
                    <a class="btn btn-sm btn-outline-primary mt-2"
                       href="{{ route('platform.payments.show', $payment) }}">View payment</a>
                </div>
            @empty
                <p class="text-muted mb-0">No payment has been submitted for this request yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
