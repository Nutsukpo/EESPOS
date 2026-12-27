@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Billing Reports</h1>
        <p class="text-muted mb-0">Subscription payment activity and approved revenue. Revenue is reported separately by currency.</p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('platform.billing-reports.index') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Currency</label>
                    <select name="currency" class="form-select">
                        <option value="">All currencies</option>
                        @foreach($currencies as $code)
                            <option value="{{ $code }}" @selected($currency === $code)>{{ $code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Payment status</label>
                    <select name="status" class="form-select">
                        @foreach(['all' => 'All statuses', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'failed' => 'Failed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'] as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary">Apply</button>
                    <a href="{{ route('platform.billing-reports.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Payments in period</div><div class="h3 mb-0">{{ number_format($totalPayments) }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Approved payments</div><div class="h3 mb-0">{{ number_format($approvedCount) }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Pending payments</div><div class="h3 mb-0">{{ number_format($pendingCount) }}</div></div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><div class="text-muted small">Rejected payments</div><div class="h3 mb-0">{{ number_format($rejectedCount) }}</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="mb-3">Approved subscription revenue by currency</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Currency</th><th>Approved payments</th><th class="text-end">Revenue</th></tr></thead>
                    <tbody>
                    @forelse($revenueByCurrency as $row)
                        <tr>
                            <td>{{ $row->currency }}</td>
                            <td>{{ number_format($row->payment_count) }}</td>
                            <td class="text-end fw-semibold">{{ $row->currency }} {{ number_format((float) $row->revenue, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No approved subscription revenue for this period.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <p class="small text-muted mb-0">Revenue uses approved payments with a recorded paid date within the selected period. Pending, rejected, failed, cancelled and refunded payments are not counted as revenue.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="mb-3">Subscription payment transactions</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Date submitted</th><th>Business</th><th>Plan</th><th>Reference</th><th>Status</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td>{{ $payment->business?->name ?? 'Deleted business' }}</td>
                            <td>{{ $payment->subscription?->plan_name ?? '—' }}</td>
                            <td>{{ $payment->reference ?? '—' }}</td>
                            <td>{{ ucfirst($payment->status) }}</td>
                            <td class="text-end">{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('platform.payments.show', $payment) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No subscription payments match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $payments->links() }}
        </div>
    </div>
</div>
@endsection
