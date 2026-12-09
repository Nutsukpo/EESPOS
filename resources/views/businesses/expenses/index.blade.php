@extends('layouts.app')

@section('title', 'Expenses')

@section('styles')
<style>
    .expenses-page { max-width:1500px; margin:auto; }
    .expenses-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .expenses-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .expenses-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .expense-btn { display:inline-flex; align-items:center; gap:8px; padding:11px 17px; border-radius:10px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
    .expense-btn:hover { background:#28634a; color:#fff; }
    .expense-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:17px; height:100%; }
    .expense-stat small { color:var(--muted); font-size:.7rem; font-weight:600; }
    .expense-stat strong { display:block; font-size:1.4rem; margin-top:7px; color:var(--text); }
    .expense-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; }
    .expense-filters { padding:17px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid var(--border); }
    .expense-filters input,.expense-filters select { min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.75rem; background:#fff; color:#263b30; }
    .expense-search { flex:1; min-width:190px; }
    .filter-btn { border:0; border-radius:9px; background:#173b2d; color:#fff; padding:9px 16px; font-size:.76rem; font-weight:700; }
    .expense-table-wrap { width:100%; overflow-x:auto; }
    .expense-table { width:100%; min-width:950px; border-collapse:collapse; }
    .expense-table th { background:#f7faf8; color:#718078; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; padding:13px 15px; white-space:nowrap; }
    .expense-table td { padding:13px 15px; border-top:1px solid #edf1ee; font-size:.76rem; vertical-align:middle; color:#34483c; }
    .expense-name { font-weight:750; color:#1b3326; }
    .expense-muted { color:#89968e; font-size:.68rem; margin-top:3px; }
    .expense-avatar { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f6ed; color:#28634a; font-weight:800; flex-shrink:0; }
    .expense-status { display:inline-block; border-radius:20px; padding:5px 9px; font-size:.65rem; font-weight:700; text-transform:capitalize; }
    .expense-pending { background:#fff5df; color:#9a6700; }
    .expense-approved { background:#e8f6ed; color:#19834a; }
    .expense-rejected { background:#fff0ed; color:#bd4536; }
    .empty-expenses { padding:55px 20px; text-align:center; color:#718078; }
    .empty-expenses i { font-size:2rem; color:#b5c5ba; margin-bottom:13px; }
    .expense-pagination { padding:15px; }
    body.dark-mode .expense-stat, body.dark-mode .expense-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .expense-table th { background:#172033; }
    body.dark-mode .expense-table td { border-color:#26344a; color:#d5e0d8; }
    body.dark-mode .expense-name { color:#f1f5f2; }
    body.dark-mode .expense-filters { border-color:#26344a; }
    body.dark-mode .expense-avatar { background:#203b32; color:#a8dfbd; }
    @media(max-width:767px) { .expense-table { min-width:950px; } }
</style>
@endsection

@section('content')
<div class="expenses-page">
    <div class="expenses-heading">
        <div>
            <h2><i class="fas fa-money-bill-transfer me-2" style="color:#28634a"></i>Expenses</h2>
            <p>Record business spending, track approvals and monitor operating costs.</p>
        </div>

        @can('expenses.create')
            <a href="{{ route('business.expenses.create', ['business' => $business->slug]) }}" class="expense-btn">
                <i class="fas fa-plus"></i> Record Expense
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="expense-stat">
                <small>Matching Expenses</small>
                <strong>{{ number_format($statistics['count']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="expense-stat">
                <small>Pending Approval</small>
                <strong>{{ number_format($statistics['pending']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="expense-stat">
                <small>Approved Amount</small>
                <strong>{{ number_format((float) $statistics['approved_total'], 2) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="expense-stat">
                <small>Rejected</small>
                <strong>{{ number_format($statistics['rejected']) }}</strong>
            </div>
        </div>
    </div>

    <div class="expense-panel">
        <form method="GET" action="{{ route('business.expenses.index', ['business' => $business->slug]) }}" class="expense-filters">
            <input class="expense-search" type="text" name="search" value="{{ $search }}" placeholder="Search title, category, payee or reference...">

            <select name="status">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="approved" @selected($status === 'approved')>Approved</option>
                <option value="rejected" @selected($status === 'rejected')>Rejected</option>
            </select>

            <select name="branch_id">
                <option value="all" @selected($branchId === 'all')>All Accessible Branches</option>
                <option value="" @selected($branchId === '')>Head Office / Business-wide</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ $dateFrom }}" title="From date">
            <input type="date" name="date_to" value="{{ $dateTo }}" title="To date">

            <button type="submit" class="filter-btn"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="{{ route('business.expenses.index', ['business' => $business->slug]) }}" class="btn btn-light btn-sm d-flex align-items-center">Reset</a>
        </form>

        <div class="expense-table-wrap">
            <table class="expense-table">
                <thead>
                    <tr>
                        <th>Expense</th>
                        <th>Category</th>
                        <th>Branch</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Recorded By</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="expense-avatar"><i class="fas fa-receipt"></i></div>
                                    <div>
                                        <div class="expense-name">{{ $expense->title }}</div>
                                        <div class="expense-muted">
                                            {{ $expense->paid_to ? 'Paid to '.$expense->paid_to : 'Expense #'.$expense->id }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $expense->category }}</td>
                            <td>{{ $expense->branch?->name ?? 'Head Office' }}</td>
                            <td>{{ $expense->expense_date?->format('d M Y') }}</td>
                            <td><strong>{{ number_format((float) $expense->amount, 2) }}</strong></td>
                            <td>{{ $expense->creator?->name ?? '—' }}</td>
                            <td>
                                <span class="expense-status expense-{{ $expense->status }}">
                                    {{ ucfirst($expense->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    @can('expenses.view')
                                        <a href="{{ route('business.expenses.show', ['business' => $business->slug, 'expense' => $expense->id]) }}"
                                           class="btn btn-sm btn-outline-success" title="View Expense">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('expenses.edit')
                                        <a href="{{ route('business.expenses.edit', ['business' => $business->slug, 'expense' => $expense->id]) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit Expense">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-expenses">
                                    <i class="fas fa-receipt d-block"></i>
                                    <strong>No expenses found</strong>
                                    <p class="small mb-3">Record your first business expense or adjust your filters.</p>
                                    @can('expenses.create')
                                        <a href="{{ route('business.expenses.create', ['business' => $business->slug]) }}" class="expense-btn">
                                            <i class="fas fa-plus"></i> Record First Expense
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
            <div class="expense-pagination">{{ $expenses->links() }}</div>
        @endif
    </div>
</div>
@endsection
