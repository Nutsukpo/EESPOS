@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Subscriptions</h1>
        <p class="text-muted mb-0">Review business subscription status and billing periods.</p>
    </div>

    <div class="row g-3 mb-4">
        @foreach(['total' => 'All Subscriptions', 'active' => 'Active', 'pending' => 'Pending', 'overdue' => 'Overdue'] as $key => $label)
            <div class="col-md-3">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <div class="small text-muted">{{ $label }}</div>
                    <div class="h3 mb-0">{{ $statistics[$key] }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search business or plan</label>
                <input name="search" class="form-control" value="{{ request('search') }}" placeholder="Business or plan name">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all">All statuses</option>
                    @foreach(\App\Models\BusinessSubscription::STATUSES as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Currency</label>
                <input name="currency" maxlength="3" class="form-control text-uppercase" value="{{ request('currency') }}" placeholder="GHS">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-outline-primary flex-grow-1">Filter</button>
                <a href="{{ route('platform.subscriptions.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Business</th><th>Plan</th><th>Price</th><th>Status</th><th>Current period ends</th><th>Next billing</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($subscriptions as $subscription)
                    <tr>
                        <td>
                            <strong>{{ $subscription->business?->name ?? 'Deleted business' }}</strong>
                            <div class="small text-muted">{{ $subscription->business?->slug }}</div>
                        </td>
                        <td>{{ $subscription->plan_name }}<div class="small text-muted">{{ ucfirst($subscription->billing_interval) }}</div></td>
                        <td class="text-nowrap">{{ $subscription->currency }} {{ number_format((float) $subscription->price, 2) }}</td>
                        <td><span class="badge bg-{{ $subscription->status === 'active' ? 'success' : ($subscription->status === 'pending' ? 'warning text-dark' : 'secondary') }}">{{ ucfirst($subscription->status) }}</span></td>
                        <td>{{ $subscription->current_period_ends_at?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $subscription->next_billing_at?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('platform.subscriptions.show', $subscription) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No subscriptions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $subscriptions->links() }}</div>
    </div>
</div>
@endsection
