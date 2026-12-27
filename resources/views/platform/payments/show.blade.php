@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1">Payment Review</h1><p class="text-muted mb-0">{{ $payment->business?->name ?? 'Deleted business' }}</p></div>
        <a href="{{ route('platform.payments.index') }}" class="btn btn-outline-secondary">Back to Payments</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h5>Payment details</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5">Status</dt><dd class="col-sm-7">{{ ucfirst($payment->status) }}</dd>
                <dt class="col-sm-5">Amount</dt><dd class="col-sm-7">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</dd>
                <dt class="col-sm-5">Method</dt><dd class="col-sm-7">{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</dd>
                <dt class="col-sm-5">Provider</dt><dd class="col-sm-7">{{ $payment->provider ?? '—' }}</dd>
                <dt class="col-sm-5">Reference</dt><dd class="col-sm-7">{{ $payment->reference ?? '—' }}</dd>
                <dt class="col-sm-5">Submitted</dt><dd class="col-sm-7">{{ $payment->submitted_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt class="col-sm-5">Paid</dt><dd class="col-sm-7">{{ $payment->paid_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt class="col-sm-5">Evidence</dt>
                <dd class="col-sm-7">
                    @if($payment->proof_of_payment_path)
                        <a href="{{ route('platform.payments.evidence', $payment) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-download me-1"></i> Download private evidence
                        </a>
                    @else
                        No evidence file recorded
                    @endif
                </dd>
                <dt class="col-sm-5">Notes</dt><dd class="col-sm-7">{{ $payment->notes ?: '—' }}</dd>
            </dl>
        </div></div></div>

        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h5>Business and subscription</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5">Business</dt><dd class="col-sm-7">{{ $payment->business?->name ?? 'Deleted business' }}</dd>
                <dt class="col-sm-5">Owner</dt><dd class="col-sm-7">{{ $payment->business?->owner?->name ?? '—' }}</dd>
                <dt class="col-sm-5">Owner email</dt><dd class="col-sm-7">{{ $payment->business?->owner?->email ?? '—' }}</dd>
                <dt class="col-sm-5">Plan</dt><dd class="col-sm-7">{{ $payment->subscription?->plan_name ?? '—' }}</dd>
                <dt class="col-sm-5">Subscription status</dt><dd class="col-sm-7">{{ ucfirst($payment->subscription?->status ?? '—') }}</dd>
                <dt class="col-sm-5">Subscription price</dt><dd class="col-sm-7">{{ $payment->subscription?->currency }} {{ $payment->subscription ? number_format((float) $payment->subscription->price, 2) : '—' }}</dd>
            </dl>
            @if($payment->subscription)
                <a href="{{ route('platform.subscriptions.show', $payment->subscription) }}" class="btn btn-sm btn-outline-primary mt-2">View subscription</a>
            @endif
        </div></div></div>
    </div>

    @if($payment->status === 'pending')
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <h5>Review submission</h5>
            <p class="text-muted small">Verify the transfer independently before approving. Approval marks the payment as paid and activates or extends the subscription.</p>
            <form method="POST" action="{{ route('platform.payments.review', $payment) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Review reason / notes</label>
                    <textarea name="reason" rows="3" maxlength="2000" class="form-control" placeholder="Required when rejecting; optional when approving.">{{ old('reason') }}</textarea>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button name="decision" value="approved" class="btn btn-success" onclick="return confirm('Confirm that you verified this payment and want to approve it?')">Approve Payment</button>
                    <button name="decision" value="rejected" class="btn btn-outline-danger" onclick="return confirm('Reject this payment submission?')">Reject Payment</button>
                </div>
            </form>
        </div></div>
    @endif

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h5 class="mb-3">Review history</h5>
        @forelse($payment->reviews as $review)
            <div class="border rounded p-3 mb-2">
                <div class="d-flex justify-content-between flex-wrap">
                    <strong>{{ ucfirst($review->decision) }}</strong>
                    <span class="small text-muted">{{ $review->reviewed_at?->format('d M Y H:i') }}</span>
                </div>
                <div class="small text-muted">Reviewed by {{ $review->platformStaffReviewer?->name ?? $review->reviewer?->name ?? 'Former administrator' }}</div>
                <p class="mb-0 mt-2">{{ $review->reason ?: 'No reason recorded.' }}</p>
            </div>
        @empty
            <p class="text-muted mb-0">No review has been recorded.</p>
        @endforelse
    </div></div>
</div>
@endsection
