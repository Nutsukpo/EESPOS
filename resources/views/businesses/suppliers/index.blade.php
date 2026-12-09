@extends('layouts.app')

@section('title', 'Suppliers')

@section('styles')
<style>
    .suppliers-page { max-width:1500px; margin:auto; }
    .suppliers-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .suppliers-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .suppliers-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .supplier-btn { display:inline-flex; align-items:center; gap:8px; padding:11px 17px; border-radius:10px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
    .supplier-btn:hover { background:#28634a; color:#fff; }
    .supplier-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:17px; height:100%; }
    .supplier-stat small { color:var(--muted); font-size:.7rem; font-weight:600; }
    .supplier-stat strong { display:block; font-size:1.5rem; margin-top:7px; color:var(--text); }
    .supplier-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; }
    .supplier-filters { padding:17px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid var(--border); }
    .supplier-filters input,.supplier-filters select { min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.77rem; background:#fff; color:#263b30; }
    .supplier-search { flex:1; min-width:190px; }
    .filter-btn { border:0; border-radius:9px; background:#173b2d; color:#fff; padding:9px 16px; font-size:.76rem; font-weight:700; }
    .supplier-table-wrap { width:100%; overflow-x:auto; }
    .supplier-table { width:100%; min-width:950px; border-collapse:collapse; }
    .supplier-table th { background:#f7faf8; color:#718078; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; padding:13px 15px; white-space:nowrap; }
    .supplier-table td { padding:13px 15px; border-top:1px solid #edf1ee; font-size:.76rem; vertical-align:middle; color:#34483c; }
    .supplier-name { font-weight:750; color:#1b3326; }
    .supplier-muted { color:#89968e; font-size:.68rem; margin-top:3px; }
    .supplier-avatar { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f6ed; color:#28634a; font-weight:800; font-size:.9rem; flex-shrink:0; }
    .status-pill { display:inline-block; border-radius:20px; padding:5px 9px; font-size:.65rem; font-weight:700; }
    .status-active { background:#e8f6ed; color:#19834a; }
    .status-inactive { background:#fff0ed; color:#bd4536; }
    .empty-suppliers { padding:55px 20px; text-align:center; color:#718078; }
    .empty-suppliers i { font-size:2rem; color:#b5c5ba; margin-bottom:13px; }
    .pagination-wrap { padding:15px; }
    .supplier-table td form { display:inline-flex; margin:0; }
    body.dark-mode .supplier-stat, body.dark-mode .supplier-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .supplier-table th { background:#172033; }
    body.dark-mode .supplier-table td { border-color:#26344a; color:#d5e0d8; }
    body.dark-mode .supplier-name { color:#f1f5f2; }
    body.dark-mode .supplier-filters { border-color:#26344a; }
    body.dark-mode .supplier-avatar { background:#203b32; color:#a8dfbd; }
    @media(max-width:767px) { .supplier-table-wrap { overflow-x:auto; } .supplier-table { min-width:950px; } }
</style>
@endsection

@section('content')
<div class="suppliers-page">

    <div class="suppliers-heading">
        <div>
            <h2><i class="fas fa-truck me-2" style="color:#28634a"></i>Suppliers</h2>
            <p>Manage supplier details, contact information and payment terms.</p>
        </div>

        @can('suppliers.create')
        <a href="{{ route('business.suppliers.create', ['business' => $business->slug]) }}" class="supplier-btn">
            <i class="fas fa-plus"></i> Add Supplier
        </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show small" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <div class="supplier-stat">
                <small>Total Suppliers</small>
                <strong>{{ number_format($statistics['total']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="supplier-stat">
                <small>Active Suppliers</small>
                <strong>{{ number_format($statistics['active']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="supplier-stat">
                <small>Inactive Suppliers</small>
                <strong>{{ number_format($statistics['inactive']) }}</strong>
            </div>
        </div>
    </div>

    <div class="supplier-panel">
        <form method="GET" action="{{ route('business.suppliers.index', ['business' => $business->slug]) }}" class="supplier-filters">
            <input class="supplier-search" type="text" name="search" value="{{ $search }}" placeholder="Search supplier, contact person, phone or email...">

            <select name="status">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>

            <button type="submit" class="filter-btn"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="{{ route('business.suppliers.index', ['business' => $business->slug]) }}" class="btn btn-light btn-sm d-flex align-items-center">Reset</a>
        </form>

        <div class="supplier-table-wrap">
            <table class="supplier-table">
                <thead>
                    <tr>
                        <th>Supplier</th>
                        <th>Contact Person</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Payment Terms</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="supplier-avatar">
                                        {{ strtoupper(substr($supplier->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="supplier-name">{{ $supplier->name }}</div>
                                        <div class="supplier-muted">Supplier #{{ $supplier->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $supplier->contact_person ?: '—' }}</td>
                            <td>{{ $supplier->phone ?: '—' }}</td>
                            <td>{{ $supplier->email ?: '—' }}</td>
                            <td>{{ $supplier->payment_terms ?: '—' }}</td>
                            <td>
                                <span class="status-pill {{ $supplier->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    @can('suppliers.view')
                                        <a href="{{ route('business.suppliers.show', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
                                           class="btn btn-sm btn-outline-success" title="View Supplier">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('suppliers.edit')
                                        <a href="{{ route('business.suppliers.edit', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit Supplier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('suppliers.delete')
                                        <form method="POST"
                                              action="{{ route('business.suppliers.destroy', ['business' => $business->slug, 'supplier' => $supplier->id]) }}"
                                              onsubmit="return confirm('Are you sure you want to archive this supplier?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Archive Supplier">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-suppliers">
                                    <i class="fas fa-truck d-block"></i>
                                    <strong>No suppliers found</strong>
                                    <p class="small mb-3">Add your first supplier to start building your supplier records.</p>
                                    @can('suppliers.create')
                                    <a href="{{ route('business.suppliers.create', ['business' => $business->slug]) }}" class="supplier-btn">
                                        <i class="fas fa-plus"></i> Add First Supplier
                                    </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suppliers->hasPages())
            <div class="pagination-wrap">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
