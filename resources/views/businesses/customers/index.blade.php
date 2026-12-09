@extends('layouts.app')

@section('title', 'Customers')

@section('styles')
<style>
    .customers-page { max-width:1500px; margin:auto; }
    .customers-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .customers-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .customers-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .customer-btn { display:inline-flex; align-items:center; gap:8px; padding:11px 17px; border-radius:10px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
    .customer-btn:hover { background:#28634a; color:#fff; }
    .customer-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:17px; height:100%; }
    .customer-stat small { color:var(--muted); font-size:.7rem; font-weight:600; }
    .customer-stat strong { display:block; font-size:1.5rem; margin-top:7px; color:var(--text); }
    .customer-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; }
    .customer-filters { padding:17px; display:flex; gap:10px; flex-wrap:wrap; border-bottom:1px solid var(--border); }
    .customer-filters input,.customer-filters select { min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.77rem; background:#fff; color:#263b30; }
    .customer-search { flex:1; min-width:190px; }
    .filter-btn { border:0; border-radius:9px; background:#173b2d; color:#fff; padding:9px 16px; font-size:.76rem; font-weight:700; }
    .customer-table-wrap { width:100%; overflow-x:auto; }
    .customer-table { width:100%; min-width:850px; border-collapse:collapse; }
    .customer-table th { background:#f7faf8; color:#718078; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; padding:13px 15px; white-space:nowrap; }
    .customer-table td { padding:13px 15px; border-top:1px solid #edf1ee; font-size:.76rem; vertical-align:middle; color:#34483c; }
    .customer-name { font-weight:750; color:#1b3326; }
    .customer-muted { color:#89968e; font-size:.68rem; margin-top:3px; }
    .customer-avatar { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#e8f6ed; color:#28634a; font-weight:800; font-size:.9rem; flex-shrink:0; }
    .status-pill { display:inline-block; border-radius:20px; padding:5px 9px; font-size:.65rem; font-weight:700; }
    .status-active { background:#e8f6ed; color:#19834a; }
    .status-inactive { background:#fff0ed; color:#bd4536; }
    .empty-customers { padding:55px 20px; text-align:center; color:#718078; }
    .empty-customers i { font-size:2rem; color:#b5c5ba; margin-bottom:13px; }
    .pagination-wrap { padding:15px; }
    .customer-table td form { display:inline-flex; margin:0; }
    body.dark-mode .customer-stat, body.dark-mode .customer-panel { background:#111b2d; border-color:#26344a; }
    body.dark-mode .customer-table th { background:#172033; }
    body.dark-mode .customer-table td { border-color:#26344a; color:#d5e0d8; }
    body.dark-mode .customer-name { color:#f1f5f2; }
    body.dark-mode .customer-filters { border-color:#26344a; }
    body.dark-mode .customer-avatar { background:#203b32; color:#a8dfbd; }
    @media(max-width:767px) { .customer-table-wrap { overflow-x:auto; } .customer-table { min-width:850px; } }
</style>
@endsection

@section('content')
<div class="customers-page">

    <div class="customers-heading">
        <div>
            <h2><i class="fas fa-users me-2" style="color:#28634a"></i>Customers</h2>
            <p>Manage customer details, contact information and sales history.</p>
        </div>

        @can('customers.create')
        <a href="{{ route('business.customers.create', ['business' => $business->slug]) }}" class="customer-btn">
            <i class="fas fa-plus"></i> Add Customer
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
        <div class="col-6 col-lg-3">
            <div class="customer-stat">
                <small>Total Customers</small>
                <strong>{{ number_format($statistics['total']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="customer-stat">
                <small>Active Customers</small>
                <strong>{{ number_format($statistics['active']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="customer-stat">
                <small>Inactive Customers</small>
                <strong>{{ number_format($statistics['inactive']) }}</strong>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="customer-stat">
                <small>Customers With Sales</small>
                <strong>{{ number_format($statistics['with_sales']) }}</strong>
            </div>
        </div>
    </div>

    <div class="customer-panel">
        <form method="GET" action="{{ route('business.customers.index', ['business' => $business->slug]) }}" class="customer-filters">
            <input class="customer-search" type="text" name="search" value="{{ $search }}" placeholder="Search customer name, phone or email...">

            <select name="status">
                <option value="all" @selected($status === 'all')>All Statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>

            <button type="submit" class="filter-btn"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="{{ route('business.customers.index', ['business' => $business->slug]) }}" class="btn btn-light btn-sm d-flex align-items-center">Reset</a>
        </form>

        <div class="customer-table-wrap">
            <table class="customer-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th>Sales</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($customer->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="customer-name">{{ $customer->name }}</div>
                                        <div class="customer-muted">Customer #{{ $customer->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>{{ $customer->email ?: '—' }}</td>
                            <td>{{ $customer->address ? \Illuminate\Support\Str::limit($customer->address, 35) : '—' }}</td>
                            <td><strong>{{ number_format($customer->sales_count) }}</strong></td>
                            <td>
                                <span class="status-pill {{ $customer->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    @can('customers.view')
                                        <a href="{{ route('business.customers.show', ['business' => $business->slug, 'customer' => $customer->id]) }}"
                                           class="btn btn-sm btn-outline-success" title="View Customer">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    @endcan

                                    @can('customers.edit')
                                        <a href="{{ route('business.customers.edit', ['business' => $business->slug, 'customer' => $customer->id]) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit Customer">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan

                                    @can('customers.delete')
                                        <form method="POST"
                                              action="{{ route('business.customers.destroy', ['business' => $business->slug, 'customer' => $customer->id]) }}"
                                              onsubmit="return confirm('Are you sure you want to archive this customer? Existing sales history will be preserved.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Archive Customer">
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
                                <div class="empty-customers">
                                    <i class="fas fa-users d-block"></i>
                                    <strong>No customers found</strong>
                                    <p class="small mb-3">Add your first customer to start building your customer records.</p>
                                    @can('customers.create')
                                    <a href="{{ route('business.customers.create', ['business' => $business->slug]) }}" class="customer-btn">
                                        <i class="fas fa-plus"></i> Add First Customer
                                    </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="pagination-wrap">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
