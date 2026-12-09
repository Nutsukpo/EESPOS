@extends('layouts.app')

@section('title', 'Revenue')

@section('styles')
<style>
    .revenue-page { max-width:1500px; margin:auto; }
    .revenue-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .revenue-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .revenue-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .revenue-btn { display:inline-flex; align-items:center; gap:8px; padding:11px 17px; border-radius:10px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
    .revenue-btn:hover { background:#28634a; color:#fff; }
    .revenue-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:17px; height:100%; }
    .revenue-stat small { color:var(--muted); font-size:.7rem; font-weight:600; }
    .revenue-stat strong { display:block; font-size:1.35rem; margin-top:7px; color:var(--text); }
    .revenue-stat .stat-note { display:block; color:var(--muted); font-size:.66rem; margin-top:5px; }
    .revenue-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; margin-bottom:20px; }
    .revenue-panel-heading { padding:16px 18px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
    .revenue-panel-heading h5 { font-size:.9rem; font-weight:800; margin:0; color:var(--text); }
    .revenue-filters { padding:17px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid var(--border); }
    .revenue-filters input,.revenue-filters select { min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.75rem; background:#fff; color:#263b30; }
    .revenue-filters select { min-width:190px; }
    .filter-btn { border:0; border-radius:9px; background:#173b2d; color:#fff; padding:9px 16px; font-size:.76rem; font-weight:700; }
    .revenue-table-wrap { width:100%; overflow-x:auto; }
    .revenue-table { width:100%; min-width:850px; border-collapse:collapse; }
    .revenue-table th { background:#f7faf8; color:#718078; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; padding:13px 15px; white-space:nowrap; }
    .revenue-table td { padding:13px 15px; border-top:1px solid #edf1ee; font-size:.76rem; vertical-align:middle; color:#34483c; }
    .revenue-name { font-weight:750; color:#1b3326; }
    .revenue-muted { color:#89968e; font-size:.68rem; margin-top:3px; }
    .revenue-avatar { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f6ed; color:#28634a; font-weight:800; flex-shrink:0; }
    .revenue-status { display:inline-block; border-radius:20px; padding:5px 9px; font-size:.65rem; font-weight:700; text-transform:capitalize; }
    .revenue-pending { background:#fff5df; color:#9a6700; }
    .revenue-approved { background:#e8f6ed; color:#19834a; }
    .revenue-rejected { background:#fff0ed; color:#bd4536; }
    .revenue-breakdown { padding:17px 18px; }
    .revenue-breakdown-row { display:flex; justify-content:space-between; gap:15px; padding:10px 0; border-bottom:1px solid #edf1ee; font-size:.78rem; }
    .revenue-breakdown-row:last-child { border-bottom:0; }
    .revenue-breakdown-row strong { color:var(--text); }
    .revenue-total { font-weight:800; color:#19834a !important; }
    .empty-revenue { padding:45px 20px; text-align:center; color:#718078; }
    .empty-revenue i { font-size:2rem; color:#b5c5ba; margin-bottom:13px; }
    .revenue-pagination { padding:15px; }
    .revenue-notice { border:1px solid #f0d99e; background:#fff9e9; color:#765515; border-radius:11px; padding:12px 15px; font-size:.75rem; margin-bottom:18px; }
    body.dark-mode .revenue-stat, body.dark-mode .revenue-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .revenue-table th { background:#172033; }
    body.dark-mode .revenue-table td { border-color:#26344a; color:#d5e0d8; }
    body.dark-mode .revenue-name { color:#f1f5f2; }
    body.dark-mode .revenue-filters { border-color:#26344a; }
    body.dark-mode .revenue-avatar { background:#203b32; color:#a8dfbd; }
    body.dark-mode .revenue-breakdown-row { border-color:#26344a; }
    body.dark-mode .revenue-notice { background:#352d1c; border-color:#685326; color:#f4d98d; }
    @media(max-width:767px) { .revenue-table { min-width:850px; } }
</style>
@endsection

@section('content')
<div class="revenue-page">
    <div class="revenue-heading">
        <div>
            <h2><i class="fas fa-chart-line me-2" style="color:#28634a"></i>Revenue</h2>
            <p>Monitor POS sales, other business income, collections and profitability.</p>
        </div>

        @can('revenue.create')
            <a href="{{ route('business.revenue.create', ['business' => $business->slug]) }}" class="revenue-btn">
                <i class="fas fa-plus"></i> Record Other Income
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

    <div class="revenue-notice">
        <i class="fas fa-info-circle me-1"></i>
        POS sales are included automatically. Only approved Other Income is added to profit.
        Do not record POS sales again as Other Income.
    </div>

    <div class="revenue-panel">
        <form method="GET" action="{{ route('business.revenue.index', ['business' => $business->slug]) }}" class="revenue-filters">
            <select name="branch_id">
                <option value="all" @selected($branchFilter === 'all')>All Accessible Branches</option>
                <option value="" @selected($branchFilter === '')>Head Office / Business-wide</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $branchFilter === (string) $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ request('date_from') }}" title="From date">
            <input type="date" name="date_to" value="{{ request('date_to') }}" title="To date">

            <button type="submit" class="filter-btn"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="{{ route('business.revenue.index', ['business' => $business->slug]) }}" class="btn btn-light btn-sm d-flex align-items-center">Reset</a>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Gross POS Sales</small>
                <strong>{{ number_format($grossSales, 2) }}</strong>
                <span class="stat-note">{{ number_format($salesSummary->sales_count ?? 0) }} completed sales</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Net Sales (Before Tax)</small>
                <strong>{{ number_format($netSales, 2) }}</strong>
                <span class="stat-note">After discounts</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Gross Profit</small>
                <strong>{{ number_format($grossProfit, 2) }}</strong>
                <span class="stat-note">Net sales less cost of goods sold</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Net Operating Profit</small>
                <strong>{{ number_format($netOperatingProfit, 2) }}</strong>
                <span class="stat-note">After other income and approved expenses</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Payment Collections</small>
                <strong>{{ number_format($collections, 2) }}</strong>
                <span class="stat-note">Completed payments, by payment date</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Approved Other Income</small>
                <strong>{{ number_format($otherIncome, 2) }}</strong>
                <span class="stat-note">Additional income, excluding POS sales</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Cost of Goods Sold</small>
                <strong>{{ number_format((float) $costOfGoodsSold, 2) }}</strong>
                <span class="stat-note">Quantity multiplied by recorded cost</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="revenue-stat">
                <small>Approved Expenses</small>
                <strong>{{ number_format((float) $approvedExpenses, 2) }}</strong>
                <span class="stat-note">Approved expense entries only</span>
            </div>
        </div>
    </div>

    @if($refundedSales > 0)
        <div class="revenue-notice">
            <i class="fas fa-exclamation-triangle me-1"></i>
            There are {{ number_format($refundedSales) }} refunded or partially refunded sale records in this period.
            They are excluded from the completed-sales totals. Refund amounts are not yet calculated by this report.
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="revenue-panel h-100 mb-0">
                <div class="revenue-panel-heading">
                    <h5><i class="fas fa-calculator me-2"></i>Profit Summary</h5>
                </div>
                <div class="revenue-breakdown">
                    <div class="revenue-breakdown-row">
                        <span>Gross POS Sales</span>
                        <strong>{{ number_format($grossSales, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Less: Discounts</span>
                        <strong>{{ number_format($discounts, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Net Sales Before Tax</span>
                        <strong>{{ number_format($netSales, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Less: Cost of Goods Sold</span>
                        <strong>{{ number_format((float) $costOfGoodsSold, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Gross Profit</span>
                        <strong>{{ number_format($grossProfit, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Add: Approved Other Income</span>
                        <strong>{{ number_format($otherIncome, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span>Less: Approved Expenses</span>
                        <strong>{{ number_format((float) $approvedExpenses, 2) }}</strong>
                    </div>
                    <div class="revenue-breakdown-row">
                        <span class="revenue-total">Net Operating Profit</span>
                        <strong class="revenue-total">{{ number_format($netOperatingProfit, 2) }}</strong>
                    </div>
                    <div class="revenue-muted mt-2">Sales tax is displayed separately and is not treated as profit.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="revenue-panel h-100 mb-0">
                <div class="revenue-panel-heading">
                    <h5><i class="fas fa-wallet me-2"></i>Payment Collections</h5>
                    <span class="revenue-muted">By payment date</span>
                </div>
                <div class="revenue-breakdown">
                    @forelse($paymentBreakdown as $payment)
                        <div class="revenue-breakdown-row">
                            <span>{{ ucwords(str_replace('_', ' ', $payment->payment_method ?? 'Other')) }}</span>
                            <strong>{{ number_format((float) $payment->total, 2) }}</strong>
                        </div>
                    @empty
                        <div class="empty-revenue">
                            <i class="fas fa-wallet d-block"></i>
                            <strong>No completed payments found</strong>
                        </div>
                    @endforelse
                    <div class="revenue-breakdown-row">
                        <strong>Total Collections</strong>
                        <strong>{{ number_format($collections, 2) }}</strong>
                    </div>
                    <div class="revenue-muted mt-2">Collections may differ from sales because customers can pay later or make partial payments.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="revenue-stat">
                <small>Pending Other Income</small>
                <strong>{{ number_format((float) $pendingIncomeTotal, 2) }}</strong>
            </div>
        </div>
        <div class="col-4">
            <div class="revenue-stat">
                <small>Rejected Other Income</small>
                <strong>{{ number_format((float) $rejectedIncomeTotal, 2) }}</strong>
            </div>
        </div>
        <div class="col-4">
            <div class="revenue-stat">
                <small>Sales Tax Collected</small>
                <strong>{{ number_format((float) ($salesSummary->tax_collected ?? 0), 2) }}</strong>
            </div>
        </div>
    </div>

    <div class="revenue-panel">
        <div class="revenue-panel-heading">
            <h5><i class="fas fa-hand-holding-dollar me-2"></i>Other Income Entries</h5>
            @can('revenue.create')
                <a href="{{ route('business.revenue.create', ['business' => $business->slug]) }}" class="btn btn-sm btn-outline-success">
                    <i class="fas fa-plus me-1"></i> Add Income
                </a>
            @endcan
        </div>

        <div class="revenue-table-wrap">
            <table class="revenue-table">
                <thead>
                    <tr>
                        <th>Income</th>
                        <th>Category</th>
                        <th>Branch</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Recorded By</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentIncome as $income)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="revenue-avatar"><i class="fas fa-coins"></i></div>
                                    <div>
                                        <div class="revenue-name">{{ $income->title }}</div>
                                        <div class="revenue-muted">
                                            {{ $income->received_from ? 'From '.$income->received_from : 'Income #'.$income->id }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $income->category }}</td>
                            <td>{{ $income->branch?->name ?? 'Head Office' }}</td>
                            <td>{{ $income->income_date?->format('d M Y') }}</td>
                            <td><strong>{{ number_format((float) $income->amount, 2) }}</strong></td>
                            <td>{{ $income->creator?->name ?? '—' }}</td>
                            <td>
                                <span class="revenue-status revenue-{{ $income->status }}">
                                    {{ ucfirst($income->status) }}
                                </span>
                            </td>
                            <td>
                                @can('revenue.view')
                                    <a href="{{ route('business.revenue.show', ['business' => $business->slug, 'income' => $income->id]) }}"
                                       class="btn btn-sm btn-outline-success" title="View Income">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-revenue">
                                    <i class="fas fa-coins d-block"></i>
                                    <strong>No other income entries found</strong>
                                    <p class="small mb-3">POS sales are already included above. You can record additional business income here.</p>
                                    @can('revenue.create')
                                        <a href="{{ route('business.revenue.create', ['business' => $business->slug]) }}" class="revenue-btn">
                                            <i class="fas fa-plus"></i> Record Other Income
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recentIncome->hasPages())
            <div class="revenue-pagination">{{ $recentIncome->links() }}</div>
        @endif
    </div>
</div>
@endsection
