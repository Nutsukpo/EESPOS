@extends('layouts.app')

@section('title', 'Expense Details')

@section('styles')
<style>
    .expense-detail-page { max-width:1100px; margin:auto; }
    .expense-detail-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .expense-detail-heading h2 { font-size:1.3rem; font-weight:800; color:var(--text); margin:0; }
    .expense-detail-heading p { color:var(--muted); font-size:.78rem; margin:5px 0 0; }
    .expense-detail-panel { background:#fff; border:1px solid var(--border); border-radius:15px; padding:22px; margin-bottom:18px; }
    .expense-detail-panel h5 { font-size:.88rem; font-weight:800; color:#1b3326; padding-bottom:12px; border-bottom:1px solid #edf1ee; margin-bottom:18px; }
    .detail-label { color:#829087; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
    .detail-value { color:#263b30; font-size:.85rem; font-weight:650; margin-top:5px; overflow-wrap:anywhere; }
    .detail-item { margin-bottom:19px; }
    .expense-status { display:inline-block; border-radius:20px; padding:6px 11px; font-size:.68rem; font-weight:800; text-transform:capitalize; }
    .expense-pending { background:#fff5df; color:#9a6700; }
    .expense-approved { background:#e8f6ed; color:#19834a; }
    .expense-rejected { background:#fff0ed; color:#bd4536; }
    .expense-action { border:0; border-radius:9px; padding:10px 15px; font-size:.75rem; font-weight:750; }
    .expense-action-primary { background:#173b2d; color:#fff; }
    .expense-action-success { background:#19834a; color:#fff; }
    .expense-action-danger { background:#bd4536; color:#fff; }
    .expense-action-muted { background:#eef2ef; color:#43564a; text-decoration:none; }
    .expense-receipt { display:inline-flex; align-items:center; gap:8px; padding:10px 13px; border:1px solid #dfe8e2; border-radius:9px; color:#28634a; font-size:.76rem; font-weight:700; text-decoration:none; }
    body.dark-mode .expense-detail-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .expense-detail-panel h5 { color:#e1eae4; border-color:#26344a; }
    body.dark-mode .detail-value { color:#e1eae4; }
    body.dark-mode .expense-receipt { border-color:#34445b; }
</style>
@endsection

@section('content')
<div class="expense-detail-page">
    <div class="expense-detail-heading">
        <div>
            <h2><i class="fas fa-receipt me-2" style="color:#28634a"></i>Expense #{{ $expense->id }}</h2>
            <p>Review the expense record, supporting documents and approval status.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('business.expenses.index', ['business' => $business->slug]) }}" class="expense-action expense-action-muted">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
            @can('expenses.edit')
                <a href="{{ route('business.expenses.edit', ['business' => $business->slug, 'expense' => $expense->id]) }}" class="expense-action expense-action-primary text-decoration-none">
                    <i class="fas fa-edit me-1"></i> Edit
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger small">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="expense-detail-panel">
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
            <div>
                <div class="detail-label">Expense title</div>
                <div class="detail-value fs-5">{{ $expense->title }}</div>
                <div class="text-muted small mt-1">{{ $expense->category }}</div>
            </div>
            <span class="expense-status expense-{{ $expense->status }}">{{ ucfirst($expense->status) }}</span>
        </div>

        <div class="row">
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Amount</div>
                <div class="detail-value fs-5">{{ number_format((float) $expense->amount, 2) }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Expense date</div>
                <div class="detail-value">{{ $expense->expense_date?->format('d M Y') }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Branch</div>
                <div class="detail-value">{{ $expense->branch?->name ?? 'Head Office / Business-wide' }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Payment method</div>
                <div class="detail-value">{{ $expense->payment_method ?: '—' }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Paid to</div>
                <div class="detail-value">{{ $expense->paid_to ?: '—' }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Reference</div>
                <div class="detail-value">{{ $expense->reference ?: '—' }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Recorded by</div>
                <div class="detail-value">{{ $expense->creator?->name ?? '—' }}</div>
            </div>
            <div class="col-6 col-md-3 detail-item">
                <div class="detail-label">Created</div>
                <div class="detail-value">{{ $expense->created_at?->format('d M Y, h:i A') }}</div>
            </div>
        </div>
    </div>

    <div class="expense-detail-panel">
        <h5><i class="fas fa-paperclip me-2"></i>Supporting Information</h5>

        <div class="detail-label mb-2">Description / Notes</div>
        <div class="detail-value mb-4" style="font-weight:400; white-space:pre-line">{{ $expense->description ?: 'No additional description provided.' }}</div>

        @if($expense->receipt_path)
            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($expense->receipt_path) }}"
               target="_blank" rel="noopener" class="expense-receipt">
                <i class="fas fa-file-arrow-up"></i> View / Download Receipt
            </a>
        @else
            <div class="text-muted small">No receipt attached.</div>
        @endif
    </div>

    @if($expense->status === 'approved')
        <div class="expense-detail-panel">
            <h5><i class="fas fa-check-circle me-2 text-success"></i>Approval Information</h5>
            <div class="row">
                <div class="col-md-6 detail-item">
                    <div class="detail-label">Approved by</div>
                    <div class="detail-value">{{ $expense->approver?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6 detail-item">
                    <div class="detail-label">Approved at</div>
                    <div class="detail-value">{{ $expense->approved_at?->format('d M Y, h:i A') ?? '—' }}</div>
                </div>
            </div>
        </div>
    @endif

    @if($expense->status === 'rejected')
        <div class="alert alert-danger small">
            <strong>Rejection reason</strong>
            <p class="mb-0 mt-1">{{ $expense->rejection_reason ?: 'No reason provided.' }}</p>
        </div>
    @endif

    @if($expense->status === 'pending' && auth()->user()?->can('expenses.approve'))
        <div class="expense-detail-panel">
            <h5><i class="fas fa-clipboard-check me-2"></i>Review Expense</h5>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <form method="POST" action="{{ route('business.expenses.approve', ['business' => $business->slug, 'expense' => $expense->id]) }}"
                      onsubmit="return confirm('Approve this expense? It will be included in financial reports.');">
                    @csrf
                    <button type="submit" class="expense-action expense-action-success">
                        <i class="fas fa-check me-1"></i> Approve Expense
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('business.expenses.reject', ['business' => $business->slug, 'expense' => $expense->id]) }}">
                @csrf
                <label for="rejection_reason" class="form-label small fw-bold">Rejection reason</label>
                <textarea id="rejection_reason" name="rejection_reason" class="form-control mb-2" rows="3"
                          maxlength="2000" required placeholder="Explain why this expense is being rejected...">{{ old('rejection_reason') }}</textarea>
                <button type="submit" class="expense-action expense-action-danger"
                        onclick="return confirm('Reject this expense?');">
                    <i class="fas fa-times me-1"></i> Reject Expense
                </button>
            </form>
        </div>
    @endif

    @if($expense->status !== 'approved' && auth()->user()?->can('expenses.delete'))
        <div class="expense-detail-panel">
            <h5><i class="fas fa-box-archive me-2"></i>Archive Expense</h5>
            <p class="text-muted small">Archiving hides this expense from normal lists. Approved expenses cannot be archived to protect financial records.</p>
            <form method="POST" action="{{ route('business.expenses.destroy', ['business' => $business->slug, 'expense' => $expense->id]) }}"
                  onsubmit="return confirm('Archive this expense?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="expense-action expense-action-danger">
                    <i class="fas fa-archive me-1"></i> Archive Expense
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
