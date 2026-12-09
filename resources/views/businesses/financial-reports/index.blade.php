@extends('layouts.app')

@section('title', 'Financial Reports')

@section('styles')
<style>
    .financial-page { max-width:1500px; margin:auto; }
    .financial-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .financial-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .financial-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .financial-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:17px; height:100%; }
    .financial-stat small { color:var(--muted); font-size:.7rem; font-weight:600; }
    .financial-stat strong { display:block; font-size:1.3rem; margin-top:7px; color:var(--text); overflow-wrap:anywhere; }
    .financial-stat .stat-note { display:block; color:var(--muted); font-size:.66rem; margin-top:5px; }
    .financial-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; margin-bottom:20px; }
    .financial-panel-heading { padding:16px 18px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
    .financial-panel-heading h5 { font-size:.9rem; font-weight:800; margin:0; color:var(--text); }
    .financial-filters { padding:17px; display:flex; gap:10px; flex-wrap:wrap; }
    .financial-filters input,.financial-filters select { min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.75rem; background:#fff; color:#263b30; }
    .financial-filters select { min-width:190px; }
    .financial-filter-btn { border:0; border-radius:9px; background:#173b2d; color:#fff; padding:9px 16px; font-size:.76rem; font-weight:700; }
    .financial-breakdown { padding:17px 18px; }
    .financial-breakdown-row { display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #edf1ee; font-size:.78rem; }
    .financial-breakdown-row:last-child { border-bottom:0; }
    .financial-breakdown-row strong { color:var(--text); text-align:right; }
    .financial-muted { color:#89968e; font-size:.68rem; }
    .financial-total { font-weight:800; color:#19834a !important; }
    .financial-negative { color:#bd4536 !important; }
    .financial-notice { border:1px solid #f0d99e; background:#fff9e9; color:#765515; border-radius:11px; padding:12px 15px; font-size:.75rem; margin-bottom:18px; }
    .financial-section-note { color:var(--muted); font-size:.7rem; padding:0 18px 14px; }
    .financial-empty { padding:25px 15px; text-align:center; color:#89968e; font-size:.75rem; }
    body.dark-mode .financial-stat, body.dark-mode .financial-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .financial-filters { border-color:#26344a; }
    body.dark-mode .financial-filters input, body.dark-mode .financial-filters select { background:#172033; border-color:#35445b; color:#e2e8e4; }
    body.dark-mode .financial-breakdown-row { border-color:#26344a; }
    body.dark-mode .financial-notice { background:#352d1c; border-color:#685326; color:#f4d98d; }
    @media(max-width:767px) {
        .financial-stat strong { font-size:1.05rem; }
        .financial-filters > * { width:100%; }
        .financial-filters select { min-width:0; }
    }
</style>
@endsection

@section('content')
<div class="financial-page">
    <div class="financial-heading">
        <div>
            <h2><i class="fas fa-file-invoice-dollar me-2" style="color:#28634a"></i>Financial Reports</h2>
            <p>Review business income, costs, expenses, collections and operating profitability.</p>
        </div>
    </div>

    <div class="financial-notice">
        <i class="fas fa-info-circle me-1"></i>
        This report uses completed POS sales, approved Other Income and approved Expenses.
        Sales tax is shown separately and is not counted as profit. Payment collections are
        also reported separately from sales.
    </div>

    <div class="financial-panel">
        <form method="GET" action="{{ route('business.financial-reports.index', ['business' => $business->slug]) }}" class="financial-filters">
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

            <button type="submit" class="financial-filter-btn">
                <i class="fas fa-filter me-1"></i> Filter Report
            </button>

            <a href="{{ route('business.financial-reports.index', ['business' => $business->slug]) }}"
               class="btn btn-light btn-sm d-flex align-items-center">Reset</a>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Gross POS Sales</small>
                <strong>{{ number_format($grossSales, 2) }}</strong>
                <span class="stat-note">{{ number_format($salesSummary->sales_count ?? 0) }} completed sales</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Net Sales Before Tax</small>
                <strong>{{ number_format($netSales, 2) }}</strong>
                <span class="stat-note">After discounts</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Cost of Goods Sold</small>
                <strong>{{ number_format($costOfGoodsSold, 2) }}</strong>
                <span class="stat-note">Quantity multiplied by recorded cost</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Gross Profit</small>
                <strong>{{ number_format($grossProfit, 2) }}</strong>
                <span class="stat-note">Net sales less cost of goods sold</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Approved Other Income</small>
                <strong>{{ number_format($approvedOtherIncome, 2) }}</strong>
                <span class="stat-note">Additional approved business income</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Approved Expenses</small>
                <strong>{{ number_format($approvedExpenses, 2) }}</strong>
                <span class="stat-note">Approved expense entries only</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Net Operating Profit</small>
                <strong class="{{ $netOperatingProfit < 0 ? 'financial-negative' : '' }}">{{ number_format($netOperatingProfit, 2) }}</strong>
                <span class="stat-note">After other income and approved expenses</span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="financial-stat">
                <small>Payment Collections</small>
                <strong>{{ number_format($collections, 2) }}</strong>
                <span class="stat-note">Completed payments, by payment date</span>
            </div>
        </div>
    </div>

    @if($refundedSales > 0)
        <div class="financial-notice">
            <i class="fas fa-exclamation-triangle me-1"></i>
            There are {{ number_format($refundedSales) }} refunded or partially refunded sale records
            in this period. They are excluded from completed-sales totals. Refund amounts are not
            calculated by this report.
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="financial-panel h-100 mb-0">
                <div class="financial-panel-heading">
                    <h5><i class="fas fa-calculator me-2"></i>Income Statement</h5>
                </div>
                <div class="financial-breakdown">
                    <div class="financial-breakdown-row">
                        <span>Gross POS Sales</span>
                        <strong>{{ number_format($grossSales, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Less: Discounts</span>
                        <strong>{{ number_format($discounts, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Net Sales Before Tax</span>
                        <strong>{{ number_format($netSales, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Sales Tax (shown separately)</span>
                        <strong>{{ number_format((float) ($salesSummary->tax_collected ?? 0), 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Less: Cost of Goods Sold</span>
                        <strong>{{ number_format($costOfGoodsSold, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Gross Profit</span>
                        <strong>{{ number_format($grossProfit, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Add: Approved Other Income</span>
                        <strong>{{ number_format($approvedOtherIncome, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span>Less: Approved Expenses</span>
                        <strong>{{ number_format($approvedExpenses, 2) }}</strong>
                    </div>
                    <div class="financial-breakdown-row">
                        <span class="financial-total">Net Operating Profit</span>
                        <strong class="financial-total {{ $netOperatingProfit < 0 ? 'financial-negative' : '' }}">{{ number_format($netOperatingProfit, 2) }}</strong>
                    </div>
                </div>
                <div class="financial-section-note">
                    Sales tax is excluded from profit calculations. Pending and rejected entries are excluded.
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="financial-panel h-100 mb-0">
                <div class="financial-panel-heading">
                    <h5><i class="fas fa-wallet me-2"></i>Payment Collections</h5>
                    <span class="financial-muted">By payment date</span>
                </div>
                <div class="financial-breakdown">
                    @forelse($paymentBreakdown as $payment)
                        <div class="financial-breakdown-row">
                            <span>{{ ucwords(str_replace('_', ' ', $payment->payment_method ?? 'Other')) }}</span>
                            <strong>{{ number_format((float) $payment->total, 2) }}</strong>
                        </div>
                    @empty
                        <div class="financial-empty">
                            <i class="fas fa-wallet d-block mb-2" style="font-size:1.5rem"></i>
                            No completed payments found for this period.
                        </div>
                    @endforelse
                    <div class="financial-breakdown-row">
                        <strong>Total Collections</strong>
                        <strong>{{ number_format($collections, 2) }}</strong>
                    </div>
                </div>
                <div class="financial-section-note">
                    Collections may differ from sales because customers can pay later or make partial payments.
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="financial-panel h-100 mb-0">
                <div class="financial-panel-heading">
                    <h5><i class="fas fa-hand-holding-dollar me-2"></i>Other Income by Category</h5>
                </div>
                <div class="financial-breakdown">
                    @forelse($otherIncomeByCategory as $income)
                        <div class="financial-breakdown-row">
                            <span>{{ ucwords(str_replace('_', ' ', $income->category ?? 'Other')) }}</span>
                            <strong>{{ number_format((float) $income->total, 2) }}</strong>
                        </div>
                    @empty
                        <div class="financial-empty">No approved other income found for this period.</div>
                    @endforelse
                    <div class="financial-breakdown-row">
                        <strong>Total Approved Other Income</strong>
                        <strong>{{ number_format($approvedOtherIncome, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="financial-panel h-100 mb-0">
                <div class="financial-panel-heading">
                    <h5><i class="fas fa-receipt me-2"></i>Expenses by Category</h5>
                </div>
                <div class="financial-breakdown">
                    @forelse($expensesByCategory as $expense)
                        <div class="financial-breakdown-row">
                            <span>{{ ucwords(str_replace('_', ' ', $expense->category ?? 'Other')) }}</span>
                            <strong>{{ number_format((float) $expense->total, 2) }}</strong>
                        </div>
                    @empty
                        <div class="financial-empty">No approved expenses found for this period.</div>
                    @endforelse
                    <div class="financial-breakdown-row">
                        <strong>Total Approved Expenses</strong>
                        <strong>{{ number_format($approvedExpenses, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="financial-muted text-center mb-3">
        Report figures are based on the selected branch and date range. All amounts are displayed in the business currency.
    </div>
</div>
@endsection
