@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Subscription Plans</h1>
            <p class="text-muted mb-0">Manage the plans available to EES POS businesses.</p>
        </div>
        <a href="{{ route('platform.subscription-plans.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> Create Plan
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        @foreach(['total' => 'Total Plans', 'active' => 'Active Plans', 'inactive' => 'Inactive Plans'] as $key => $label)
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="h3 mb-0">{{ $statistics[$key] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input name="search" class="form-control" value="{{ request('search') }}" placeholder="Plan name or slug">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Currency</label>
                    <input name="currency" class="form-control text-uppercase" maxlength="3" value="{{ request('currency') }}" placeholder="GHS">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Billing interval</label>
                    <select name="interval" class="form-select">
                        <option value="">All</option>
                        <option value="monthly" @selected(request('interval') === 'monthly')>Monthly</option>
                        <option value="yearly" @selected(request('interval') === 'yearly')>Yearly</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" @selected(request('status', 'all') === 'all')>All</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-outline-primary flex-grow-1">Filter</button>
                    <a href="{{ route('platform.subscription-plans.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Plan</th><th>Price</th><th>Trial</th><th>Features / Limits</th><th>Status</th><th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td>
                            <strong>{{ $plan->name }}</strong>
                            <div class="small text-muted">{{ $plan->slug }}</div>
                            <div class="small text-muted">{{ ucfirst($plan->billing_interval) }}</div>
                        </td>
                        <td class="text-nowrap">{{ $plan->currency }} {{ number_format((float) $plan->price, 2) }}</td>
                        <td>{{ $plan->trial_days }} days</td>
                        <td>
                            <div class="small">{{ count($plan->features ?? []) }} feature entries</div>
                            <div class="small text-muted">{{ count($plan->limits ?? []) }} limits</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $plan->is_active ? 'success' : 'secondary' }}">
                                {{ $plan->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('platform.subscription-plans.edit', $plan) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('platform.subscription-plans.status', $plan) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $plan->is_active ? 0 : 1 }}">
                                <button class="btn btn-sm btn-outline-{{ $plan->is_active ? 'danger' : 'success' }}">
                                    {{ $plan->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No subscription plans found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $plans->links() }}</div>
    </div>
</div>
@endsection
