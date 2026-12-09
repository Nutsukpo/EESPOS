@extends('layouts.app')

@section('title', 'Customer Details')
@section('page-heading', 'Customer Details')

@php
    $currency = $business->currency ?? 'GHS';
    $currencySymbols = ['GHS' => '₵', 'USD' => '$', 'GBP' => '£', 'EUR' => '€'];
    $currencySymbol = $currencySymbols[$currency] ?? $currency;
    $totalSpent = (float) $customer->sales()->where('status', 'completed')->sum('total_amount');
@endphp

@section('content')
<div class="container-fluid py-4 customer-detail-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">{{ $customer->name }}</h2>
            <p class="text-muted mb-0">Customer profile and sales history</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('business.customers.index', ['business' => $business->slug]) }}"
               class="btn btn-outline-secondary">Back to Customers</a>
            @can('customers.edit')
                <a href="{{ route('business.customers.edit', ['business' => $business->slug, 'customer' => $customer->id]) }}"
                   class="btn btn-success">Edit Customer</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="customer-stat">
                <span>Total Sales</span>
                <strong>{{ number_format($customer->sales_count) }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="customer-stat">
                <span>Total Completed Sales</span>
                <strong>{{ $currencySymbol }}{{ number_format($totalSpent, 2) }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="customer-stat">
                <span>Customer Status</span>
                <strong>
                    <span class="customer-status {{ $customer->is_active ? 'active' : 'inactive' }}">
                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </strong>
            </div>
        </div>
    </div>

    <div class="customer-panel mb-4">
        <div class="customer-panel-heading">
            <h5>Customer Information</h5>
        </div>
        <div class="customer-info-grid">
            <div>
                <div class="customer-label">Full Name</div>
                <div class="customer-value">{{ $customer->name }}</div>
            </div>
            <div>
                <div class="customer-label">Phone Number</div>
                <div class="customer-value">{{ $customer->phone ?: '—' }}</div>
            </div>
            <div>
                <div class="customer-label">Email Address</div>
                <div class="customer-value">{{ $customer->email ?: '—' }}</div>
            </div>
            <div>
                <div class="customer-label">Address</div>
                <div class="customer-value">{{ $customer->address ?: '—' }}</div>
            </div>
            <div class="customer-info-full">
                <div class="customer-label">Notes</div>
                <div class="customer-value">{{ $customer->notes ?: '—' }}</div>
            </div>
        </div>
    </div>

    <div class="customer-panel">
        <div class="customer-panel-heading">
            <div>
                <h5>Sales History</h5>
                <p class="text-muted mb-0 small">Sales recorded against this customer.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table customer-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Receipt</th>
                        <th>Date</th>
                        <th>Branch</th>
                        <th>Cashier</th>
                        <th>Total</th>
                        <th>Amount Paid</th>
                        <th>Payment</th>
                        <th>Sale Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sales as $sale)
                        <tr>
                            <td class="fw-semibold">{{ $sale->receipt_number }}</td>
                            <td>{{ $sale->sold_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            <td>{{ $sale->branch?->name ?? '—' }}</td>
                            <td>{{ $sale->cashier?->name ?? '—' }}</td>
                            <td class="fw-semibold">{{ $currencySymbol }}{{ number_format((float) $sale->total_amount, 2) }}</td>
                            <td>{{ $currencySymbol }}{{ number_format((float) $sale->amount_paid, 2) }}</td>
                            <td>
                                <span class="customer-status {{ $sale->payment_status === 'paid' ? 'active' : 'neutral' }}">
                                    {{ ucwords(str_replace('_', ' ', $sale->payment_status)) }}
                                </span>
                            </td>
                            <td>
                                <span class="customer-status {{ $sale->status === 'completed' ? 'active' : 'neutral' }}">
                                    {{ ucwords(str_replace('_', ' ', $sale->status)) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <div class="mb-2"><i class="fas fa-receipt fa-2x"></i></div>
                                <strong>No sales found</strong>
                                <div class="small mt-1">Sales associated with this customer will appear here.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sales->hasPages())
            <div class="p-3">
                {{ $sales->links() }}
            </div>
        @endif
    </div>
</div>

<style>
    .customer-detail-page { max-width: 1600px; margin: 0 auto; color: #14261c; }
    .customer-panel, .customer-stat {
        background: #fff;
        border: 1px solid #e2e9e4;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(16,43,32,.04);
    }
    .customer-stat { padding: 18px 20px; height: 100%; }
    .customer-stat > span:first-child {
        display: block; color: #718078; font-size: .85rem; margin-bottom: 7px;
    }
    .customer-stat > strong { font-size: 1.35rem; color: #1a5c3f; }
    .customer-panel { overflow: hidden; }
    .customer-panel-heading {
        padding: 18px 20px; border-bottom: 1px solid #edf1ee;
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
    }
    .customer-panel-heading h5 { margin: 0; font-weight: 800; }
    .customer-info-grid {
        padding: 22px; display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px;
    }
    .customer-info-full { grid-column: 1 / -1; }
    .customer-label { color: #718078; font-size: .78rem; margin-bottom: 5px; }
    .customer-value { font-weight: 600; overflow-wrap: anywhere; }
    .customer-table { min-width: 950px; }
    .customer-table thead th {
        background: #f7faf8; color: #718078; font-size: .76rem;
        text-transform: uppercase; white-space: nowrap; padding: 13px 14px;
    }
    .customer-table tbody td {
        padding: 14px; border-color: #edf1ee; font-size: .87rem;
    }
    .customer-status {
        display: inline-block; padding: 5px 9px; border-radius: 20px;
        font-size: .75rem; font-weight: 700; white-space: nowrap;
    }
    .customer-status.active { background: #e5f5eb; color: #187344; }
    .customer-status.inactive { background: #fdeaea; color: #a52d2d; }
    .customer-status.neutral { background: #eef1ef; color: #59665f; }

    @media (max-width: 767px) {
        .customer-info-grid { grid-template-columns: 1fr; }
        .customer-info-full { grid-column: auto; }
    }

    [data-bs-theme="dark"] .customer-panel,
    [data-bs-theme="dark"] .customer-stat {
        background: #1e2923; border-color: #35443b; color: #e7eee9;
    }
    [data-bs-theme="dark"] .customer-panel-heading,
    [data-bs-theme="dark"] .customer-table td { border-color: #35443b; }
    [data-bs-theme="dark"] .customer-table thead th { background: #26352c; color: #b8c8bd; }
    [data-bs-theme="dark"] .customer-stat > strong { color: #8bd3a8; }
</style>
@endsection
