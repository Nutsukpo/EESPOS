@extends('layouts.app')

@section('title', 'Supplier Details')
@section('page-heading', 'Supplier Details')

@section('content')
<div class="container-fluid py-4 supplier-detail-page">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">{{ $supplier->name }}</h2>
            <p class="text-muted mb-0">Supplier profile and contact information</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('business.suppliers.index', ['business' => $business->slug]) }}"
               class="btn btn-outline-secondary">Back to Suppliers</a>
            @can('suppliers.edit')
                <a href="{{ route('business.suppliers.edit', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
                   class="btn btn-success">Edit Supplier</a>
            @endcan
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="supplier-stat">
                <span>Supplier ID</span>
                <strong>#{{ $supplier->id }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="supplier-stat">
                <span>Contact Person</span>
                <strong>{{ $supplier->contact_person ?: '—' }}</strong>
            </div>
        </div>
        <div class="col-md-4">
            <div class="supplier-stat">
                <span>Supplier Status</span>
                <strong>
                    <span class="supplier-status {{ $supplier->is_active ? 'active' : 'inactive' }}">
                        {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </strong>
            </div>
        </div>
    </div>

    <div class="supplier-panel mb-4">
        <div class="supplier-panel-heading">
            <h5>Supplier Information</h5>
        </div>
        <div class="supplier-info-grid">
            <div>
                <div class="supplier-label">Supplier Name</div>
                <div class="supplier-value">{{ $supplier->name }}</div>
            </div>
            <div>
                <div class="supplier-label">Contact Person</div>
                <div class="supplier-value">{{ $supplier->contact_person ?: '—' }}</div>
            </div>
            <div>
                <div class="supplier-label">Phone Number</div>
                <div class="supplier-value">{{ $supplier->phone ?: '—' }}</div>
            </div>
            <div>
                <div class="supplier-label">Email Address</div>
                <div class="supplier-value">{{ $supplier->email ?: '—' }}</div>
            </div>
            <div>
                <div class="supplier-label">Tax Number</div>
                <div class="supplier-value">{{ $supplier->tax_number ?: '—' }}</div>
            </div>
            <div>
                <div class="supplier-label">Payment Terms</div>
                <div class="supplier-value">{{ $supplier->payment_terms ?: '—' }}</div>
            </div>
            <div class="supplier-info-full">
                <div class="supplier-label">Address</div>
                <div class="supplier-value">{{ $supplier->address ?: '—' }}</div>
            </div>
            <div class="supplier-info-full">
                <div class="supplier-label">Notes</div>
                <div class="supplier-value">{{ $supplier->notes ?: '—' }}</div>
            </div>
        </div>
    </div>
</div>

<style>
    .supplier-detail-page { max-width: 1600px; margin: 0 auto; color: #14261c; }
    .supplier-panel, .supplier-stat {
        background: #fff;
        border: 1px solid #e2e9e4;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(16,43,32,.04);
    }
    .supplier-stat { padding: 18px 20px; height: 100%; }
    .supplier-stat > span:first-child {
        display: block; color: #718078; font-size: .85rem; margin-bottom: 7px;
    }
    .supplier-stat > strong { font-size: 1.2rem; color: #1a5c3f; }
    .supplier-panel { overflow: hidden; }
    .supplier-panel-heading {
        padding: 18px 20px; border-bottom: 1px solid #edf1ee;
    }
    .supplier-panel-heading h5 { margin: 0; font-weight: 800; }
    .supplier-info-grid {
        padding: 22px; display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px;
    }
    .supplier-info-full { grid-column: 1 / -1; }
    .supplier-label { color: #718078; font-size: .78rem; margin-bottom: 5px; }
    .supplier-value { font-weight: 600; overflow-wrap: anywhere; white-space: pre-line; }
    .supplier-status {
        display: inline-block; padding: 5px 9px; border-radius: 20px;
        font-size: .75rem; font-weight: 700; white-space: nowrap;
    }
    .supplier-status.active { background: #e5f5eb; color: #187344; }
    .supplier-status.inactive { background: #fdeaea; color: #a52d2d; }

    @media (max-width: 767px) {
        .supplier-info-grid { grid-template-columns: 1fr; }
        .supplier-info-full { grid-column: auto; }
    }

    [data-bs-theme="dark"] .supplier-panel,
    [data-bs-theme="dark"] .supplier-stat {
        background: #1e2923; border-color: #35443b; color: #e7eee9;
    }
    [data-bs-theme="dark"] .supplier-panel-heading {
        border-color: #35443b;
    }
    [data-bs-theme="dark"] .supplier-stat > strong { color: #8bd3a8; }
</style>
@endsection
