@extends('layouts.app')

@section('title', 'Platform Dashboard')
@section('page-heading', 'Platform Dashboard')

@section('content')
<div class="container-fluid py-4 platform-dashboard">

    <style>
        .platform-dashboard {
            --platform-green: #145b43;
            --platform-dark: #103b30;
            --platform-muted: #738078;
            --platform-border: #e8eee9;
        }

        .platform-hero {
            background: linear-gradient(120deg, #103b30 0%, #17684c 65%, #23845d 100%);
            border-radius: 18px;
            color: #fff;
            padding: 30px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 12px 28px rgba(16,59,48,.13);
        }

        .platform-hero::after {
            content: "";
            position: absolute;
            width: 280px;
            height: 280px;
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 50%;
            right: -65px;
            top: -125px;
            box-shadow: 0 0 0 35px rgba(255,255,255,.035),
                        0 0 0 75px rgba(255,255,255,.025);
        }

        .platform-hero-content {
            position: relative;
            z-index: 1;
        }

        .platform-eyebrow {
            color: #bce5cf;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        .platform-hero h1 {
            font-size: clamp(1.55rem, 3vw, 2.15rem);
            font-weight: 800;
            letter-spacing: -.04em;
        }

        .platform-hero p {
            color: rgba(255,255,255,.78);
            max-width: 620px;
        }

        .platform-hero .admin-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,.13);
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 30px;
            padding: 10px 15px;
            font-size: .82rem;
            font-weight: 700;
            color: #fff;
        }

        .platform-stat-card {
            height: 100%;
            background: #fff;
            border: 1px solid var(--platform-border);
            border-radius: 15px;
            padding: 21px;
            box-shadow: 0 3px 12px rgba(25,55,40,.035);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .platform-stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(25,55,40,.08);
        }

        .platform-stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .platform-stat-icon {
            width: 43px;
            height: 43px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            font-size: 1.05rem;
        }

        .stat-green { background: #e7f5ed; color: #16804e; }
        .stat-blue { background: #eaf1ff; color: #3869bd; }
        .stat-purple { background: #f1edff; color: #7552bc; }
        .stat-orange { background: #fff2e5; color: #c57928; }

        .platform-stat-label {
            color: var(--platform-muted);
            font-size: .84rem;
            font-weight: 600;
        }

        .platform-stat-value {
            color: #17251e;
            font-size: 2rem;
            line-height: 1.1;
            font-weight: 800;
            letter-spacing: -.045em;
        }

        .platform-stat-note {
            color: var(--platform-muted);
            font-size: .77rem;
            margin-top: 7px;
        }

        .platform-section-card {
            background: #fff;
            border: 1px solid var(--platform-border);
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(25,55,40,.035);
            overflow: hidden;
            height: 100%;
        }

        .platform-section-header {
            padding: 19px 21px;
            border-bottom: 1px solid var(--platform-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .platform-section-header h2 {
            font-size: 1rem;
            font-weight: 800;
            color: #1b2c23;
            margin: 0;
        }

        .platform-section-subtitle {
            color: var(--platform-muted);
            font-size: .78rem;
            margin-top: 4px;
        }

        .platform-shortcut {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px 16px;
            border: 1px solid var(--platform-border);
            border-radius: 12px;
            color: #24372c;
            text-decoration: none;
            background: #fff;
            transition: all .18s ease;
            height: 100%;
        }

        .platform-shortcut:hover {
            border-color: #b6d9c4;
            background: #f5faf6;
            color: var(--platform-green);
            transform: translateY(-2px);
        }

        .platform-shortcut-icon {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            background: #edf5ef;
            color: var(--platform-green);
        }

        .platform-shortcut strong {
            display: block;
            font-size: .85rem;
        }

        .platform-shortcut small {
            display: block;
            color: var(--platform-muted);
            font-size: .73rem;
            margin-top: 3px;
        }

        .platform-dashboard .table {
            font-size: .86rem;
        }

        .platform-dashboard .table thead th {
            background: #f7f9f7;
            color: #69766e;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .045em;
            text-transform: uppercase;
            border-bottom: 1px solid var(--platform-border);
            padding: 13px 16px;
            white-space: nowrap;
        }

        .platform-dashboard .table tbody td {
            padding: 15px 16px;
            border-color: #edf1ed;
            vertical-align: middle;
        }

        .platform-dashboard .table tbody tr:last-child td {
            border-bottom: 0;
        }

        .platform-business-name {
            color: #176647;
            font-weight: 750;
            text-decoration: none;
        }

        .platform-business-name:hover {
            text-decoration: underline;
        }

        .platform-empty {
            padding: 35px 20px;
            text-align: center;
            color: var(--platform-muted);
        }

        .platform-empty i {
            display: block;
            font-size: 1.6rem;
            margin-bottom: 10px;
            color: #a9b8ad;
        }

        @media (max-width: 767px) {
            .platform-hero { padding: 23px; }
            .platform-stat-card { padding: 17px; }
            .platform-stat-value { font-size: 1.7rem; }
        }
    </style>

    {{-- Executive welcome panel --}}
    <section class="platform-hero mb-4">
        <div class="platform-hero-content">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-4">
                <div>
                    <div class="platform-eyebrow mb-2">EES Tech GH · Management Console</div>
                    <h1 class="mb-2">Platform Overview</h1>
                    <p class="mb-0">
                        Monitor business registrations, platform activity and sales
                        across the EES POS ecosystem.
                    </p>
                </div>
                <div class="admin-pill">
                    <i class="fas fa-shield-halved"></i>
                    Platform Administrator
                </div>
            </div>
        </div>
    </section>

    {{-- Key performance indicators --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="platform-stat-card">
                <div class="platform-stat-top">
                    <span class="platform-stat-label">Total Businesses</span>
                    <span class="platform-stat-icon stat-green"><i class="fas fa-building"></i></span>
                </div>
                <div class="platform-stat-value">{{ number_format($totalBusinesses) }}</div>
                <div class="platform-stat-note">Registered on the platform</div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="platform-stat-card">
                <div class="platform-stat-top">
                    <span class="platform-stat-label">Active Businesses</span>
                    <span class="platform-stat-icon stat-blue"><i class="fas fa-store"></i></span>
                </div>
                <div class="platform-stat-value">{{ number_format($activeBusinesses) }}</div>
                <div class="platform-stat-note">
                    {{ number_format($inactiveBusinesses) }} inactive or suspended
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="platform-stat-card">
                <div class="platform-stat-top">
                    <span class="platform-stat-label">Registered Users</span>
                    <span class="platform-stat-icon stat-purple"><i class="fas fa-users"></i></span>
                </div>
                <div class="platform-stat-value">{{ number_format($totalUsers) }}</div>
                <div class="platform-stat-note">
                    {{ number_format($businessOwners) }} business owners
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="platform-stat-card">
                <div class="platform-stat-top">
                    <span class="platform-stat-label">Completed Sales</span>
                    <span class="platform-stat-icon stat-orange"><i class="fas fa-receipt"></i></span>
                </div>
                <div class="platform-stat-value">{{ number_format($completedSales) }}</div>
                <div class="platform-stat-note">Across registered businesses</div>
            </div>
        </div>
    </div>

    {{-- Quick administration links --}}
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1">Administration shortcuts</h2>
                <div class="small text-muted">Quick access to key platform operations.</div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('platform.businesses.index') }}" class="platform-shortcut">
                    <span class="platform-shortcut-icon"><i class="fas fa-building"></i></span>
                    <span><strong>Businesses</strong><small>Manage registrations and access</small></span>
                    <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted"></i>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('platform.subscriptions.index') }}" class="platform-shortcut">
                    <span class="platform-shortcut-icon"><i class="fas fa-credit-card"></i></span>
                    <span><strong>Subscriptions</strong><small>View subscription accounts</small></span>
                    <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted"></i>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('platform.payments.index') }}" class="platform-shortcut">
                    <span class="platform-shortcut-icon"><i class="fas fa-money-bill-transfer"></i></span>
                    <span><strong>Payment Reviews</strong><small>Review submitted payments</small></span>
                    <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted"></i>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('platform.audit-logs.index') }}" class="platform-shortcut">
                    <span class="platform-shortcut-icon"><i class="fas fa-clipboard-list"></i></span>
                    <span><strong>Audit Logs</strong><small>Review platform activity</small></span>
                    <i class="fas fa-arrow-up-right-from-square ms-auto small text-muted"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Business approvals, subscription health and payment monitoring --}}
    <div class="row g-3 mb-4">

        {{-- Business approval monitoring --}}
        <div class="col-12 col-xl-4">
            <section class="platform-section-card">
                <div class="platform-section-header">
                    <div>
                        <h2>Business Approvals</h2>
                        <div class="platform-section-subtitle">Application review status</div>
                    </div>
                    <span class="platform-stat-icon stat-orange"><i class="fas fa-clipboard-check"></i></span>
                </div>

                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small">Awaiting review</span>
                        <span class="h3 fw-bold mb-0 text-warning">{{ number_format($pendingBusinessApprovals) }}</span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#edf7f0;">
                                <div class="small text-muted">Approved</div>
                                <div class="h4 fw-bold text-success mb-0">{{ number_format($approvedBusinessApplications) }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#fff1f0;">
                                <div class="small text-muted">Rejected</div>
                                <div class="h4 fw-bold text-danger mb-0">{{ number_format($rejectedBusinessApplications) }}</div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('platform.businesses.index', ['approval_status' => 'pending']) }}"
                       class="btn btn-sm btn-outline-success w-100">
                        Review pending applications
                        <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </section>
        </div>

        {{-- Subscription health --}}
        <div class="col-12 col-xl-4">
            <section class="platform-section-card">
                <div class="platform-section-header">
                    <div>
                        <h2>Subscription Health</h2>
                        <div class="platform-section-subtitle">Current subscription statuses</div>
                    </div>
                    <span class="platform-stat-icon stat-blue"><i class="fas fa-credit-card"></i></span>
                </div>

                <div class="p-4">
                    @php
                        $subscriptionRows = [
                            ['Active', 'active', 'success'],
                            ['Trialing', 'trialing', 'info'],
                            ['Pending', 'pending', 'warning'],
                            ['Overdue', 'overdue', 'danger'],
                            ['Expired', 'expired', 'secondary'],
                            ['Cancelled', 'cancelled', 'secondary'],
                            ['Suspended', 'suspended', 'dark'],
                        ];
                    @endphp

                    @foreach($subscriptionRows as [$label, $key, $color])
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="small text-muted">{{ $label }}</span>
                            <span class="badge bg-{{ $color }}-subtle text-{{ $color }} px-3 py-2">
                                {{ number_format($subscriptionHealth[$key]) }}
                            </span>
                        </div>
                    @endforeach

                    <a href="{{ route('platform.subscriptions.index') }}"
                       class="btn btn-sm btn-outline-primary w-100 mt-3">
                        Manage subscriptions
                        <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </section>
        </div>

        {{-- Payment monitoring --}}
        <div class="col-12 col-xl-4">
            <section class="platform-section-card">
                <div class="platform-section-header">
                    <div>
                        <h2>Payment Monitoring</h2>
                        <div class="platform-section-subtitle">Payment review activity</div>
                    </div>
                    <span class="platform-stat-icon stat-purple"><i class="fas fa-money-bill-transfer"></i></span>
                </div>

                <div class="p-4">
                    <div class="rounded-3 p-3 mb-3" style="background:#fff8e9;">
                        <div class="small text-muted mb-1">Pending payment reviews</div>
                        <div class="h3 fw-bold text-warning mb-0">{{ number_format($pendingPaymentReviews) }}</div>
                    </div>

                    <div class="small fw-bold text-muted text-uppercase mb-2">Recently approved</div>

                    @forelse($recentApprovedPayments as $payment)
                        <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom">
                            <div class="min-w-0">
                                <div class="small fw-semibold text-truncate">
                                    {{ $payment->business?->name ?? 'Business unavailable' }}
                                </div>
                                <div class="small text-muted">
                                    {{ $payment->updated_at?->format('d M Y') ?? '—' }}
                                </div>
                            </div>
                            <div class="small fw-bold text-success text-nowrap">
                                {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                            </div>
                        </div>
                    @empty
                        <div class="small text-muted py-3">No approved payments yet.</div>
                    @endforelse

                    <a href="{{ route('platform.payments.index', ['status' => 'pending']) }}"
                       class="btn btn-sm btn-outline-success w-100 mt-3">
                        Open payment review queue
                        <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
            </section>
        </div>
    </div>

    {{-- Sales overview and business activity --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-5">
            <section class="platform-section-card">
                <div class="platform-section-header">
                    <div>
                        <h2>Sales Overview</h2>
                        <div class="platform-section-subtitle">Completed transactions grouped by currency</div>
                    </div>
                    <span class="platform-stat-icon stat-green"><i class="fas fa-chart-column"></i></span>
                </div>

                @if($salesByCurrency->isEmpty())
                    <div class="platform-empty">
                        <i class="fas fa-chart-line"></i>
                        No completed sales have been recorded yet.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Currency</th>
                                    <th>Transactions</th>
                                    <th class="text-end">Sales Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($salesByCurrency as $currencySales)
                                    <tr>
                                        <td class="fw-bold">{{ $currencySales->currency }}</td>
                                        <td>{{ number_format($currencySales->sales_count) }}</td>
                                        <td class="text-end fw-bold">
                                            {{ $currencySales->currency }}
                                            {{ number_format((float) $currencySales->sales_value, 2) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-xl-7">
            <section class="platform-section-card">
                <div class="platform-section-header">
                    <div>
                        <h2>Platform at a glance</h2>
                        <div class="platform-section-subtitle">Current registration and user totals</div>
                    </div>
                    <span class="platform-stat-icon stat-purple"><i class="fas fa-chart-pie"></i></span>
                </div>

                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold text-muted">Active businesses</span>
                        <strong>{{ number_format($activeBusinesses) }} / {{ number_format($totalBusinesses) }}</strong>
                    </div>
                    <div class="progress mb-4" style="height:9px;background:#edf2ee;border-radius:20px;">
                        <div class="progress-bar" role="progressbar"
                             style="width: {{ $totalBusinesses > 0 ? min(100, ($activeBusinesses / $totalBusinesses) * 100) : 0 }}%;background:#198754;border-radius:20px;"
                             aria-valuenow="{{ $activeBusinesses }}"
                             aria-valuemin="0"
                             aria-valuemax="{{ max(1, $totalBusinesses) }}">
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#f5f8f5;">
                                <div class="small text-muted mb-1">Business owners</div>
                                <div class="h4 fw-bold mb-0">{{ number_format($businessOwners) }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3" style="background:#f5f8f5;">
                                <div class="small text-muted mb-1">Other registered users</div>
                                <div class="h4 fw-bold mb-0">{{ number_format(max(0, $totalUsers - $businessOwners)) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Recently registered businesses --}}
    <section class="platform-section-card">
        <div class="platform-section-header">
            <div>
                <h2>Recently Registered Businesses</h2>
                <div class="platform-section-subtitle">The latest eight business registrations</div>
            </div>
            <a href="{{ route('platform.businesses.index') }}"
               class="btn btn-sm btn-outline-success">
                View all businesses <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>

        @if($recentBusinesses->isEmpty())
            <div class="platform-empty">
                <i class="fas fa-building"></i>
                No businesses have been registered yet.
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Business</th>
                            <th>Owner</th>
                            <th>Business Type</th>
                            <th>Status</th>
                            <th class="text-end">Registered</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBusinesses as $business)
                            <tr>
                                <td>
                                    <a href="{{ route('platform.businesses.show', $business) }}"
                                       class="platform-business-name">
                                        {{ $business->name }}
                                    </a>
                                    <div class="small text-muted">{{ $business->slug }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $business->owner?->name ?? 'Owner unavailable' }}</div>
                                    @if($business->owner?->email)
                                        <div class="small text-muted">{{ $business->owner->email }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-capitalize">{{ $business->business_type ?: '—' }}</span>
                                </td>
                                <td>
                                    @if($business->is_active)
                                        <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2">Active</span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary px-3 py-2">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end text-muted">
                                    {{ $business->created_at?->format('d M Y') ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="text-center text-muted small mt-4">
        EES Tech GH · Platform Administration
    </div>
</div>
@endsection
