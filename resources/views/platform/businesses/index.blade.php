@extends('layouts.app')

@section('title', 'Platform Businesses')
@section('page-heading', 'Business Management')

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Business Management</h1>
            <p class="text-muted mb-0">View and manage businesses registered on EES POS.</p>
        </div>
        <a href="{{ route('platform.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Platform Overview
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Businesses</div>
                    <div class="h3 fw-bold mb-0">{{ number_format($statistics['total']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active</div>
                    <div class="h3 fw-bold text-success mb-0">{{ number_format($statistics['active']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Suspended</div>
                    <div class="h3 fw-bold text-danger mb-0">{{ number_format($statistics['suspended']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('platform.businesses.index') }}"
                  class="d-flex flex-wrap gap-2">
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control form-control-sm"
                    style="max-width:360px"
                    placeholder="Search business, owner or email..."
                >

                <select name="status" class="form-select form-select-sm" style="max-width:170px">
                    <option value="all" @selected(request('status', 'all') === 'all')>All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                </select>

                <select name="approval" class="form-select form-select-sm" style="max-width:190px">
                    <option value="all" @selected(request('approval', 'all') === 'all')>All approval states</option>
                    <option value="pending" @selected(request('approval') === 'pending')>Pending approval</option>
                    <option value="approved" @selected(request('approval') === 'approved')>Approved</option>
                    <option value="rejected" @selected(request('approval') === 'rejected')>Rejected</option>
                </select>

                <button class="btn btn-success btn-sm" type="submit">
                    <i class="fas fa-search me-1"></i> Search
                </button>

                <a href="{{ route('platform.businesses.index') }}"
                   class="btn btn-outline-secondary btn-sm">Reset</a>
            </form>
        </div>

        <div class="card-body p-0">
            @if($businesses->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="fas fa-building fa-2x mb-3 d-block"></i>
                    No businesses match your search.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Business</th>
                                <th>Owner</th>
                                <th>Branches</th>
                                <th>Users</th>
                                <th>Completed Sales</th>
                                <th>Access</th>
                                <th>Approval</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($businesses as $business)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $business->name }}</div>
                                        <div class="small text-muted">
                                            {{ strtoupper($business->business_type ?? 'Business') }}
                                            · {{ $business->currency }}
                                        </div>
                                    </td>
                                    <td>
                                        {{ $business->owner?->name ?? 'Owner unavailable' }}
                                        <div class="small text-muted">{{ $business->owner?->email }}</div>
                                    </td>
                                    <td>{{ number_format($business->branches_count) }}</td>
                                    <td>{{ number_format($business->users_count) }}</td>
                                    <td>{{ number_format($business->completed_sales_count) }}</td>
                                    <td>
                                        @if($business->is_active)
                                            <span class="badge bg-success-subtle text-success">Active</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger">Suspended</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($business->approval_status === 'approved')
                                            <span class="badge bg-success-subtle text-success">Approved</span>
                                        @elseif($business->approval_status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger">Rejected</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning">Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('platform.businesses.show', $business) }}"
                                           class="btn btn-sm btn-outline-success">
                                            View Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3">
                    {{ $businesses->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
