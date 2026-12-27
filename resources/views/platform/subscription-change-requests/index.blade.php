@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Plan Change Requests</h1>
        <p class="text-muted mb-0">Review customer requests to change their subscription plan.</p>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            'total' => 'All Requests',
            'pending_review' => 'Awaiting Review',
            'approved' => 'Approved',
            'payment_pending' => 'Awaiting Payment Review',
            'completed' => 'Completed',
        ] as $key => $label)
            <div class="col-6 col-lg">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted">{{ $label }}</div>
                        <div class="h3 mb-0">{{ $statistics[$key] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input name="search" class="form-control" value="{{ request('search') }}"
                           placeholder="Business, owner or requested plan">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all">All statuses</option>
                        @foreach([
                            'pending_review', 'approved', 'rejected',
                            'payment_pending', 'completed', 'cancelled',
                        ] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucwords(str_replace('_', ' ', $status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-outline-primary flex-grow-1">Filter</button>
                    <a href="{{ route('platform.subscription-change-requests.index') }}"
                       class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Requested</th>
                        <th>Business</th>
                        <th>Current Plan</th>
                        <th>Requested Plan</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $changeRequest)
                        <tr>
                            <td class="text-nowrap">{{ $changeRequest->created_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $changeRequest->business?->name ?? 'Deleted business' }}</div>
                                <div class="small text-muted">{{ $changeRequest->business?->owner?->email ?? '—' }}</div>
                            </td>
                            <td>{{ $changeRequest->currentSubscription?->plan_name ?? '—' }}</td>
                            <td>{{ $changeRequest->plan_name }}</td>
                            <td class="text-nowrap">
                                {{ $changeRequest->currency }} {{ number_format((float) $changeRequest->price, 2) }}
                                <span class="small text-muted">/ {{ $changeRequest->billing_interval }}</span>
                            </td>
                            <td>
                                @php
                                    $statusClass = match($changeRequest->status) {
                                        'pending_review' => 'warning text-dark',
                                        'approved' => 'success',
                                        'payment_pending' => 'info text-dark',
                                        'completed' => 'primary',
                                        'rejected' => 'danger',
                                        default => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-{{ $statusClass }}">
                                    {{ ucwords(str_replace('_', ' ', $changeRequest->status)) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('platform.subscription-change-requests.show', $changeRequest) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    {{ $changeRequest->status === 'pending_review' ? 'Review' : 'View' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No plan-change requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
