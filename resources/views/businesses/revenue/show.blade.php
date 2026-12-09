@extends('layouts.app')

@section('content')
<style>
    .income-detail-wrap { max-width: 1100px; margin: 0 auto; }
    .income-detail-card {
        background: var(--bs-card-bg, #fff);
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: 14px;
        padding: 24px;
        margin-bottom: 20px;
    }
    .income-detail-label {
        color: var(--bs-secondary-color, #6c757d);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-bottom: 5px;
    }
    .income-detail-value { font-weight: 600; overflow-wrap: anywhere; }
    .income-detail-actions { display: flex; flex-wrap: wrap; gap: 10px; }
    .income-detail-actions form { display: inline; }
    .income-action {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 9px 15px; border-radius: 8px; text-decoration: none;
        border: 1px solid var(--bs-border-color, #dee2e6);
        background: transparent; color: var(--bs-body-color, #212529);
    }
    .income-action.primary { background: #2563eb; color: #fff; border-color: #2563eb; }
    .income-action.success { background: #15803d; color: #fff; border-color: #15803d; }
    .income-action.danger { background: #dc2626; color: #fff; border-color: #dc2626; }
    .income-status {
        display: inline-block; padding: 6px 11px; border-radius: 20px;
        font-size: 12px; font-weight: 700; text-transform: capitalize;
    }
    .income-status.pending { background: #fef3c7; color: #92400e; }
    .income-status.approved { background: #dcfce7; color: #166534; }
    .income-status.rejected { background: #fee2e2; color: #991b1b; }
    [data-bs-theme="dark"] .income-detail-card { background: #1f2937; border-color: #374151; }
    [data-bs-theme="dark"] .income-detail-label { color: #9ca3af; }
</style>

<div class="container-fluid income-detail-wrap py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="mb-1">Other Income Details</h3>
            <div class="text-muted">Review the income record and its approval status.</div>
        </div>
        <a href="{{ route('business.revenue.index', ['business' => $business->slug]) }}" class="income-action">
            <i class="fas fa-arrow-left"></i> Back to Revenue
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="income-detail-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
            <div>
                <div class="income-detail-label">Income title</div>
                <h4 class="mb-1">{{ $income->title }}</h4>
                <div class="text-muted">{{ $income->category }}</div>
            </div>
            <span class="income-status {{ $income->status }}">{{ ucfirst($income->status) }}</span>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="income-detail-label">Amount</div>
                <div class="income-detail-value fs-3">{{ number_format((float) $income->amount, 2) }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Income date</div>
                <div class="income-detail-value">{{ $income->income_date?->format('d M Y') ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Branch</div>
                <div class="income-detail-value">{{ $income->branch?->name ?? 'Head Office' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Payment method</div>
                <div class="income-detail-value">{{ $income->payment_method ?: '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Received from</div>
                <div class="income-detail-value">{{ $income->received_from ?: '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Reference</div>
                <div class="income-detail-value">{{ $income->reference ?: '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Recorded by</div>
                <div class="income-detail-value">{{ $income->creator?->name ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Approved by</div>
                <div class="income-detail-value">{{ $income->approver?->name ?? '—' }}</div>
            </div>
            <div class="col-md-4">
                <div class="income-detail-label">Approval date</div>
                <div class="income-detail-value">{{ $income->approved_at?->format('d M Y, h:i A') ?? '—' }}</div>
            </div>
            <div class="col-12">
                <div class="income-detail-label">Description / Notes</div>
                <div class="income-detail-value">{{ $income->description ?: 'No additional notes.' }}</div>
            </div>
            @if($income->rejection_reason)
                <div class="col-12">
                    <div class="income-detail-label text-danger">Rejection reason</div>
                    <div class="income-detail-value">{{ $income->rejection_reason }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="income-detail-card">
        <h5 class="mb-3">Actions</h5>
        <div class="income-detail-actions">
            @can('revenue.edit')
                @if($income->status !== 'approved')
                    <a href="{{ route('business.revenue.edit', ['business' => $business->slug, 'income' => $income->id]) }}"
                       class="income-action primary">
                        <i class="fas fa-edit"></i> Edit Income
                    </a>
                @endif
            @endcan

            @can('revenue.approve')
                @if($income->status === 'pending')
                    <form method="POST" action="{{ route('business.revenue.approve', ['business' => $business->slug, 'income' => $income->id]) }}"
                          onsubmit="return confirm('Approve this income entry?')">
                        @csrf
                        <button type="submit" class="income-action success">
                            <i class="fas fa-check"></i> Approve
                        </button>
                    </form>

                    <button type="button" class="income-action danger" data-bs-toggle="modal" data-bs-target="#rejectIncomeModal">
                        <i class="fas fa-times"></i> Reject
                    </button>
                @endif
            @endcan

            @can('revenue.delete')
                @if($income->status !== 'approved')
                    <form method="POST" action="{{ route('business.revenue.destroy', ['business' => $business->slug, 'income' => $income->id]) }}"
                          onsubmit="return confirm('Archive this income entry?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="income-action danger">
                            <i class="fas fa-archive"></i> Archive
                        </button>
                    </form>
                @endif
            @endcan
        </div>
        @if($income->status === 'approved')
            <div class="text-muted small mt-3">Approved income entries cannot be edited or archived.</div>
        @endif
    </div>
</div>

@can('revenue.approve')
    @if($income->status === 'pending')
        <div class="modal fade" id="rejectIncomeModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('business.revenue.reject', ['business' => $business->slug, 'income' => $income->id]) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Reject Income Entry</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <label for="rejection_reason" class="form-label">Reason for rejection</label>
                            <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3"
                                      required maxlength="1000" placeholder="Explain why this income entry is being rejected."></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Confirm Rejection</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endcan
@endsection
