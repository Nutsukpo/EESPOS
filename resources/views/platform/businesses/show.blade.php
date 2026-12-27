@extends('layouts.app')

@section('title', $business->name . ' - Platform')
@section('page-heading', 'Business Details')

@section('content')
<div class="container-fluid py-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('platform.businesses.index') }}"
               class="small text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> All Businesses
            </a>
            <h1 class="h3 fw-bold mt-2 mb-1">{{ $business->name }}</h1>
            <p class="text-muted mb-0">
                {{ strtoupper($business->business_type ?? 'Business') }}
                · {{ $business->currency }}
                · Registered {{ $business->created_at?->format('d M Y') }}
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('platform.product-gallery.show', $business) }}"
               class="btn btn-outline-primary">
                <i class="fas fa-images me-1"></i> View Product Gallery
            </a>
        </div>

        <div class="text-end">
            @if($business->is_active)
                <span class="badge bg-success-subtle text-success px-3 py-2">Active</span>
            @else
                <span class="badge bg-danger-subtle text-danger px-3 py-2">Suspended</span>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Business Application Approval</h2>
        </div>
        <div class="card-body">
            <p class="mb-2">
                Approval status:
                @if($business->approval_status === 'approved')
                    <span class="badge bg-success-subtle text-success">Approved</span>
                @elseif($business->approval_status === 'rejected')
                    <span class="badge bg-danger-subtle text-danger">Rejected</span>
                @else
                    <span class="badge bg-warning-subtle text-warning">Pending review</span>
                @endif
            </p>

            @if($business->approval_status === 'rejected' && $business->approval_rejection_reason)
                <div class="alert alert-danger small">
                    <strong>Previous rejection reason:</strong>
                    {{ $business->approval_rejection_reason }}
                    <div class="mt-1">The owner must correct the details and resubmit before another review.</div>
                </div>
            @endif

            @if($business->approval_status === 'pending')
                <div class="row g-3">
                    <div class="col-12 col-lg-5">
                        <form method="POST"
                              action="{{ route('platform.businesses.approve', $business) }}"
                              onsubmit="return confirm('Approve this business application?');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-check me-1"></i> Approve Application
                            </button>
                        </form>
                    </div>
                    <div class="col-12 col-lg-7">
                        <form method="POST"
                              action="{{ route('platform.businesses.reject', $business) }}"
                              onsubmit="return confirm('Reject this application and send the reason to the owner?');">
                            @csrf
                            <label for="approval_rejection_reason" class="form-label small fw-semibold">
                                Reason for rejection (required)
                            </label>
                            <textarea id="approval_rejection_reason"
                                      name="reason"
                                      class="form-control mb-2"
                                      rows="3"
                                      minlength="10"
                                      maxlength="1000"
                                      required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="text-danger small mb-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fas fa-times me-1"></i> Reject Application
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($business->approval_status === 'rejected')
                <p class="small text-muted mb-0">
                    Waiting for the owner to correct the requested details and explicitly resubmit.
                </p>
            @else
                <p class="small text-muted mb-0">
                    This business has passed the registration review. Subscription activation remains a separate process.
                </p>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Branches</div>
                    <div class="h3 fw-bold">{{ number_format($business->branches->count()) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Registered Members</div>
                    <div class="h3 fw-bold">{{ number_format($business->users->count()) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="small text-muted">Completed Sales</div>
                    <div class="h3 fw-bold">{{ number_format($salesByCurrency->sales_count ?? 0) }}</div>
                    <div class="small text-muted">
                        {{ $business->currency }}
                        {{ number_format((float) ($salesByCurrency->sales_value ?? 0), 2) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Business Information</h2>
                </div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted">Business Name</dt>
                        <dd class="col-sm-8">{{ $business->name }}</dd>

                        <dt class="col-sm-4 text-muted">Owner</dt>
                        <dd class="col-sm-8">{{ $business->owner?->name ?? 'Unavailable' }}</dd>

                        <dt class="col-sm-4 text-muted">Owner Email</dt>
                        <dd class="col-sm-8">{{ $business->owner?->email ?? '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Phone</dt>
                        <dd class="col-sm-8">{{ $business->phone ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Email</dt>
                        <dd class="col-sm-8">{{ $business->email ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Address</dt>
                        <dd class="col-sm-8">{{ $business->address ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Currency</dt>
                        <dd class="col-sm-8">{{ $business->currency }}</dd>

                        <dt class="col-sm-4 text-muted">Tax Number</dt>
                        <dd class="col-sm-8">{{ $business->tax_number ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Account Access</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Suspending a business blocks its owners and members from accessing
                        its workspace. Business records and transaction history are retained.
                    </p>

                    @if($business->is_active)
                        <form method="POST"
                              action="{{ route('platform.businesses.status', $business) }}"
                              onsubmit="return confirm('Suspend this business? Its owners and members will lose workspace access.');">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="0">

                            <div class="mb-3">
                                <label for="suspend_reason" class="form-label small fw-semibold">
                                    Reason for suspension (optional)
                                </label>
                                <textarea id="suspend_reason" name="reason" class="form-control"
                                          rows="2" maxlength="1000"></textarea>
                            </div>

                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fas fa-ban me-1"></i> Suspend Business
                            </button>
                        </form>
                    @else
                        <form method="POST"
                              action="{{ route('platform.businesses.status', $business) }}"
                              onsubmit="return confirm('Reactivate this business?');">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="1">

                            <div class="mb-3">
                                <label for="activate_reason" class="form-label small fw-semibold">
                                    Reason for reactivation (optional)
                                </label>
                                <textarea id="activate_reason" name="reason" class="form-control"
                                          rows="2" maxlength="1000"></textarea>
                            </div>

                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-check me-1"></i> Reactivate Business
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Branches</h2>
        </div>
        <div class="card-body p-0">
            @forelse($business->branches as $branch)
                <div class="d-flex justify-content-between align-items-center border-bottom p-3">
                    <div>
                        <div class="fw-semibold">{{ $branch->name }}</div>
                        <div class="small text-muted">{{ $branch->code }} · {{ $branch->address ?: 'No address' }}</div>
                    </div>
                    <span class="badge {{ $branch->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                        {{ $branch->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            @empty
                <div class="p-4 text-muted small">No branches registered.</div>
            @endforelse
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Business Members</h2>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Name</th>
                        <th>Email</th>
                        <th>Membership Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($business->users as $member)
                        <tr>
                            <td class="ps-3">{{ $member->name }}</td>
                            <td>{{ $member->email }}</td>
                            <td>{{ ucfirst($member->pivot->status ?? '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="p-4 text-muted">No members registered.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Recent Sales</h2>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Receipt</th>
                        <th>Cashier</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-end pe-3">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSales as $sale)
                        <tr>
                            <td class="ps-3">{{ $sale->receipt_number }}</td>
                            <td>{{ $sale->cashier?->name ?? '—' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</td>
                            <td>{{ $sale->sold_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="text-end pe-3">
                                {{ $business->currency }} {{ number_format((float) $sale->total_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-4 text-muted">No sales recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Platform Audit History</h2>
        </div>
        <div class="card-body p-0">
            @forelse($auditLogs as $log)
                <div class="border-bottom p-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <strong class="small">{{ ucfirst(str_replace('.', ' ', $log->action)) }}</strong>
                        <span class="small text-muted">{{ $log->created_at->format('d M Y H:i:s') }}</span>
                    </div>
                    <div class="small text-muted">
                        By {{ $log->actor?->name ?? 'Former administrator' }}
                    </div>
                    @if(data_get($log->after_values, 'reason'))
                        <div class="small mt-1">Reason: {{ data_get($log->after_values, 'reason') }}</div>
                    @endif
                </div>
            @empty
                <div class="p-4 text-muted small">No platform actions recorded for this business.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
