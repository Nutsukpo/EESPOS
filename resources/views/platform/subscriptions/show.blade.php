@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h1 class="h3 mb-1">Subscription Details</h1><p class="text-muted mb-0">{{ $subscription->business?->name ?? 'Deleted business' }}</p></div>
        <a href="{{ route('platform.subscriptions.index') }}" class="btn btn-outline-secondary">Back to Subscriptions</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h5>Subscription</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5">Plan</dt><dd class="col-sm-7">{{ $subscription->plan_name }}</dd>
                <dt class="col-sm-5">Status</dt><dd class="col-sm-7">{{ ucfirst($subscription->status) }}</dd>
                <dt class="col-sm-5">Price</dt><dd class="col-sm-7">{{ $subscription->currency }} {{ number_format((float) $subscription->price, 2) }} / {{ $subscription->billing_interval }}</dd>
                <dt class="col-sm-5">Started</dt><dd class="col-sm-7">{{ $subscription->starts_at?->format('d M Y H:i') ?? '—' }}</dd>
                <dt class="col-sm-5">Current period</dt><dd class="col-sm-7">{{ $subscription->current_period_starts_at?->format('d M Y') ?? '—' }} – {{ $subscription->current_period_ends_at?->format('d M Y') ?? '—' }}</dd>
                <dt class="col-sm-5">Next billing</dt><dd class="col-sm-7">{{ $subscription->next_billing_at?->format('d M Y') ?? '—' }}</dd>
                <dt class="col-sm-5">Grace ends</dt><dd class="col-sm-7">{{ $subscription->grace_ends_at?->format('d M Y') ?? '—' }}</dd>
            </dl>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <h5>Business</h5>
            <dl class="row mb-0">
                <dt class="col-sm-5">Name</dt><dd class="col-sm-7">{{ $subscription->business?->name ?? 'Deleted business' }}</dd>
                <dt class="col-sm-5">Owner</dt><dd class="col-sm-7">{{ $subscription->business?->owner?->name ?? '—' }}</dd>
                <dt class="col-sm-5">Email</dt><dd class="col-sm-7">{{ $subscription->business?->owner?->email ?? '—' }}</dd>
                <dt class="col-sm-5">Business currency</dt><dd class="col-sm-7">{{ $subscription->business?->currency ?? '—' }}</dd>
                <dt class="col-sm-5">Trial ends</dt><dd class="col-sm-7">{{ $subscription->trial_ends_at?->format('d M Y') ?? '—' }}</dd>
            </dl>
        </div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <h5>Plan snapshot</h5>
        <p class="text-muted small">These are the features and limits captured when this subscription was created.</p>
        <div class="row">
            <div class="col-md-6"><strong>Features</strong><pre class="bg-light rounded p-3 mt-2 small">{{ json_encode($subscription->features_snapshot ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div>
            <div class="col-md-6"><strong>Limits</strong><pre class="bg-light rounded p-3 mt-2 small">{{ json_encode($subscription->limits_snapshot ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></div>
        </div>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <h5 class="mb-3">Payment history</h5>
        <div class="table-responsive"><table class="table table-hover align-middle">
            <thead><tr><th>Submitted</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($subscription->payments as $payment)
                <tr>
                    <td>{{ $payment->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td>{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                    <td>{{ $payment->reference ?? '—' }}</td>
                    <td>{{ ucfirst($payment->status) }}</td>
                    <td class="text-end"><a href="{{ route('platform.payments.show', $payment) }}" class="btn btn-sm btn-outline-primary">View payment</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">No payments submitted.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div></div>
</div>
@endsection
