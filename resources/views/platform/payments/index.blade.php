@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4"><h1 class="h3 mb-1">Subscription Payments</h1><p class="text-muted mb-0">Review manual payment submissions and payment history.</p></div>

    <div class="row g-3 mb-4">
        @foreach(['total' => 'All Payments', 'pending' => 'Awaiting Review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
            <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
                <div class="small text-muted">{{ $label }}</div><div class="h3 mb-0">{{ $statistics[$key] }}</div>
            </div></div></div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5"><label class="form-label">Search</label><input name="search" class="form-control" value="{{ request('search') }}" placeholder="Business, reference or provider"></div>
            <div class="col-md-3"><label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all">All statuses</option>
                    @foreach(\App\Models\SubscriptionPayment::STATUSES as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">Currency</label><input name="currency" maxlength="3" class="form-control text-uppercase" value="{{ request('currency') }}" placeholder="GHS"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary flex-grow-1">Filter</button><a href="{{ route('platform.payments.index') }}" class="btn btn-outline-secondary">Reset</a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Submitted</th><th>Business</th><th>Subscription</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td>{{ $payment->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td>{{ $payment->business?->name ?? 'Deleted business' }}</td>
                    <td>{{ $payment->subscription?->plan_name ?? '—' }}</td>
                    <td class="text-nowrap">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}</td>
                    <td>{{ $payment->reference ?? '—' }}</td>
                    <td><span class="badge bg-{{ $payment->status === 'approved' ? 'success' : ($payment->status === 'pending' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($payment->status) }}</span></td>
                    <td class="text-end"><a href="{{ route('platform.payments.show', $payment) }}" class="btn btn-sm btn-outline-primary">{{ $payment->status === 'pending' ? 'Review' : 'View' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No payments found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div><div class="card-body">{{ $payments->links() }}</div></div>
</div>
@endsection
