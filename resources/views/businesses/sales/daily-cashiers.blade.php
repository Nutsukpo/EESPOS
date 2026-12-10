@extends('layouts.app')

@section('title', 'Daily Cashier Sales')
@section('page-heading', 'Daily Cashier Sales')

@php
    $currency = $business->currency ?? 'GHS';
    $currencySymbols = ['GHS' => '₵', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];
    $currencySymbol = $currencySymbols[$currency] ?? $currency;
@endphp

@push('styles')
<style>
    .daily-report { max-width:1500px; margin:0 auto; padding:20px; color:#14261c; }
    .daily-panel, .daily-stat { background:#fff; border:1px solid #e2e9e4; border-radius:14px; padding:20px; margin-bottom:18px; box-shadow:0 2px 8px rgba(16,43,32,.04); }
    .daily-header { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:18px; }
    .daily-header h2 { margin:0 0 5px; font-size:1.3rem; font-weight:800; }
    .daily-muted { color:#718078; font-size:.88rem; }
    .daily-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-bottom:18px; }
    .daily-stat span { display:block; color:#718078; font-size:.85rem; margin-bottom:8px; }
    .daily-stat strong { font-size:1.45rem; color:#1a5c3f; }
    .daily-filters { display:flex; align-items:end; gap:12px; flex-wrap:wrap; }
    .daily-field { min-width:180px; flex:1; }
    .daily-field label { display:block; font-size:.8rem; font-weight:700; color:#46594e; margin-bottom:6px; }
    .daily-field input, .daily-field select { width:100%; min-height:42px; border:1px solid #dce5df; border-radius:8px; padding:8px 10px; background:#fff; }
    .daily-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:42px; padding:9px 15px; border:0; border-radius:8px; background:#1a5c3f; color:#fff; font-weight:700; text-decoration:none; cursor:pointer; }
    .daily-button:hover { background:#237a54; color:#fff; }
    .daily-table-wrap { overflow-x:auto; }
    .daily-table { width:100%; border-collapse:collapse; min-width:750px; }
    .daily-table th { background:#f7faf8; color:#718078; text-align:left; font-size:.76rem; text-transform:uppercase; padding:13px 12px; }
    .daily-table td { padding:13px 12px; border-bottom:1px solid #edf1ee; font-size:.88rem; }
    .daily-table tr:last-child td { border-bottom:0; }
    .daily-money { font-weight:800; color:#1a5c3f; white-space:nowrap; }
    .daily-badge { display:inline-block; padding:5px 9px; border-radius:20px; background:#e6f5ed; color:#187044; font-size:.76rem; font-weight:700; }
    .daily-link { color:#1a5c3f; font-weight:700; text-decoration:none; }
    .daily-link:hover { text-decoration:underline; }
    .daily-empty { text-align:center; color:#718078; padding:28px!important; }
    .daily-section-title { margin:0 0 15px; font-size:1.05rem; font-weight:800; }
    .daily-pagination { margin-top:18px; }
    @media(max-width:700px) { .daily-report{padding:12px}.daily-stats{grid-template-columns:1fr}.daily-panel{padding:14px} }
    @media print { .daily-no-print { display:none!important; } .daily-report{padding:0}.daily-panel,.daily-stat{box-shadow:none} }
</style>
@endpush

@section('content')
<div class="daily-report">
    <div class="daily-header">
        <div>
            <h2><i class="fas fa-chart-bar" style="color:#1a5c3f"></i> Daily Cashier Sales</h2>
            <p class="daily-muted">Sales performance by cashier for {{ $business->name }}.</p>
        </div>
        <button type="button" class="daily-button daily-no-print" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>

    <div class="daily-panel daily-no-print">
        <form method="GET" action="{{ route('business.sales.daily-cashiers', ['business' => $business->slug]) }}" class="daily-filters">
            <div class="daily-field">
                <label for="date">Report date</label>
                <input type="date" id="date" name="date" value="{{ $reportDate }}" required>
            </div>
            <div class="daily-field">
                <label for="branch_id">Branch</label>
                <select id="branch_id" name="branch_id">
                    <option value="">All branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $branchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="daily-field">
                <label for="cashier_id">Cashier</label>
                <select id="cashier_id" name="cashier_id">
                    <option value="">All cashiers</option>
                    @foreach($cashiers as $cashier)
                        <option value="{{ $cashier->id }}" @selected((string) $cashierId === (string) $cashier->id)>
                            {{ $cashier->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="daily-button"><i class="fas fa-filter"></i> View Report</button>
            <a class="daily-link" href="{{ route('business.sales.daily-cashiers', ['business' => $business->slug]) }}">Today</a>
        </form>
    </div>

    <div class="daily-stats">
        <div class="daily-stat">
            <span>Total completed sales</span>
            <strong>{{ number_format((int) ($summary->sales_count ?? 0)) }}</strong>
        </div>
        <div class="daily-stat">
            <span>Total sales value</span>
            <strong>{{ $currencySymbol }}{{ number_format((float) ($summary->sales_total ?? 0), 2) }}</strong>
        </div>
        <div class="daily-stat">
            <span>Total discounts</span>
            <strong>{{ $currencySymbol }}{{ number_format((float) ($summary->discounts_total ?? 0), 2) }}</strong>
        </div>
    </div>

    <div class="daily-panel">
        <h3 class="daily-section-title">Cashier performance · {{ \Carbon\Carbon::parse($reportDate)->format('d M Y') }}</h3>
        <div class="daily-table-wrap">
            <table class="daily-table">
                <thead>
                    <tr>
                        <th>Cashier</th>
                        <th>Transactions</th>
                        <th>Items sold</th>
                        <th>Discounts</th>
                        <th>Total sales</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cashierTotals as $cashier)
                        <tr>
                            <td><strong>{{ $cashier->cashier_name }}</strong></td>
                            <td>{{ number_format((int) $cashier->sales_count) }}</td>
                            <td>{{ number_format((float) $cashier->items_sold, 2) }}</td>
                            <td>{{ $currencySymbol }}{{ number_format((float) $cashier->discounts_total, 2) }}</td>
                            <td class="daily-money">{{ $currencySymbol }}{{ number_format((float) $cashier->sales_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="daily-empty">No completed sales were recorded for this date and branch.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="daily-panel">
        <h3 class="daily-section-title">
            Items Sold · {{ \Carbon\Carbon::parse($reportDate)->format('d M Y') }}
        </h3>
        <p class="daily-muted">Individual items sold during the selected date and filters.</p>

        <div class="daily-table-wrap">
            <table class="daily-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Cashier</th>
                        <th>Receipt</th>
                        <th>Item</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Unit price</th>
                        <th>Line total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($soldItems as $item)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($item->sold_at)->format('h:i A') }}</td>
                            <td>{{ $item->cashier_name }}</td>
                            <td>{{ $item->receipt_number }}</td>
                            <td>
                                <strong>{{ $item->product_name }}</strong>
                                @if($item->variation_name)
                                    <div class="daily-muted">{{ $item->variation_name }}</div>
                                @endif
                            </td>
                            <td>{{ $item->sku ?? '—' }}</td>
                            <td>{{ number_format((float) $item->quantity, 2) }}</td>
                            <td>{{ $currencySymbol }}{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="daily-money">{{ $currencySymbol }}{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="daily-empty">No sold items found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($soldItems->isNotEmpty())
                    <tfoot>
                        <tr>
                            <th colspan="5">GRAND TOTAL</th>
                            <th>{{ number_format($itemsSummary['quantity'], 2) }}</th>
                            <th></th>
                            <th class="daily-money">{{ $currencySymbol }}{{ number_format($itemsSummary['total'], 2) }}</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="daily-panel">
        <h3 class="daily-section-title">Individual sales and receipts</h3>
        <div class="daily-table-wrap">
            <table class="daily-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Receipt</th>
                        <th>Cashier</th>
                        <th>Branch</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th class="daily-no-print">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sales as $sale)
                        <tr>
                            <td>{{ $sale->sold_at?->format('h:i A') ?? '—' }}</td>
                            <td><strong>{{ $sale->receipt_number }}</strong></td>
                            <td>{{ $sale->cashier?->name ?? '—' }}</td>
                            <td>{{ $sale->branch?->name ?? '—' }}</td>
                            <td>{{ $sale->customer?->name ?? 'Walk-in' }}</td>
                            <td>{{ number_format((float) ($sale->items_sold ?? 0), 2) }}</td>
                            <td class="daily-money">{{ $currencySymbol }}{{ number_format((float) $sale->total_amount, 2) }}</td>
                            <td class="daily-no-print">
                                <a class="daily-link" href="{{ route('business.sales.show', ['business' => $business->slug, 'sale' => $sale->id]) }}">View receipt</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="daily-empty">No completed sales found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="daily-pagination daily-no-print">{{ $sales->links() }}</div>
    </div>
</div>
@endsection
