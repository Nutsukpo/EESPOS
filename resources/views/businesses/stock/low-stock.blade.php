@extends('layouts.app')

@section('title', 'Low Stock')

@section('styles')
<style>
    .stock-page { max-width:1500px; margin:auto; }
    .stock-heading { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-bottom:22px; }
    .stock-heading h2 { font-size:1.35rem; font-weight:800; margin:0; color:var(--text); }
    .stock-heading p { color:var(--muted); font-size:.8rem; margin:5px 0 0; }
    .stock-panel { background:#fff; border:1px solid var(--border); border-radius:15px; overflow:hidden; margin-bottom:20px; }
    .stock-panel-header { padding:16px 18px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
    .stock-panel-header h3 { margin:0; font-size:.95rem; font-weight:800; color:#1b3326; }
    .stock-panel-body { padding:18px; }
    .stock-stat { height:100%; padding:17px; border:1px solid var(--border); border-radius:13px; background:#fff; }
    .stock-stat small { display:block; color:var(--muted); font-size:.7rem; font-weight:700; }
    .stock-stat strong { display:block; font-size:1.55rem; font-weight:800; margin-top:7px; color:#1b3326; }
    .stock-stat .stat-note { color:#89968e; font-size:.68rem; margin-top:4px; }
    .stock-filters { display:flex; gap:10px; flex-wrap:wrap; align-items:end; }
    .stock-field { flex:1 1 180px; }
    .stock-field label { display:block; font-size:.7rem; font-weight:700; color:#52645a; margin-bottom:6px; }
    .stock-field input,.stock-field select { width:100%; min-height:41px; border:1px solid #dfe8e2; border-radius:9px; padding:8px 11px; font-size:.77rem; background:#fff; color:#263b30; }
    .stock-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:41px; padding:10px 16px; border:0; border-radius:10px; background:#173b2d; color:#fff; font-size:.78rem; font-weight:700; text-decoration:none; }
    .stock-btn:hover { background:#28634a; color:#fff; }
    .stock-btn-light { background:#eef3f0; color:#34483c; }
    .stock-btn-light:hover { background:#dfe9e2; color:#173b2d; }
    .stock-table-wrap { overflow-x:auto; }
    .stock-table { width:100%; border-collapse:collapse; }
    .stock-table th { background:#f7faf8; color:#718078; font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; padding:13px 15px; white-space:nowrap; text-align:left; }
    .stock-table td { padding:13px 15px; border-top:1px solid #edf1ee; font-size:.76rem; vertical-align:middle; color:#34483c; }
    .stock-name { font-weight:750; color:#1b3326; }
    .stock-muted { color:#89968e; font-size:.68rem; margin-top:3px; }
    .stock-pill { display:inline-block; border-radius:20px; padding:5px 9px; font-size:.65rem; font-weight:700; white-space:nowrap; }
    .stock-warning { background:#fff6df; color:#9a6a00; }
    .stock-danger { background:#fff0ed; color:#bd4536; }
    .stock-neutral { background:#eef3f0; color:#52645a; }
    .stock-empty { padding:38px 20px; text-align:center; color:#718078; }
    .stock-empty i { font-size:1.8rem; color:#b5c5ba; margin-bottom:10px; }
    .stock-pagination { padding:15px; }
    body.dark-mode .stock-panel, body.dark-mode .stock-stat { background:#111b2d; border-color:#26344a; }
    body.dark-mode .stock-panel-header { border-color:#26344a; }
    body.dark-mode .stock-panel-header h3, body.dark-mode .stock-name, body.dark-mode .stock-stat strong { color:#f1f5f2; }
    body.dark-mode .stock-table th { background:#172033; }
    body.dark-mode .stock-table td { border-color:#26344a; color:#d5e0d8; }
    body.dark-mode .stock-field input, body.dark-mode .stock-field select { background:#172033; border-color:#34445c; color:#e2e8f0; }
    body.dark-mode .stock-btn-light { background:#26344a; color:#e2e8f0; }
    @media(max-width:767px) {
        .stock-table { min-width:950px; }
        .stock-filters .stock-btn { width:100%; }
    }
</style>
@endsection

@section('content')
<div class="stock-page">
    <div class="stock-heading">
        <div>
            <h2><i class="fas fa-triangle-exclamation me-2" style="color:#bd4536"></i>Low Stock</h2>
            <p>Monitor products that need replenishment across your branches.</p>
        </div>

        @if($branches->isNotEmpty())
            <form method="GET" action="{{ route('business.stock.low', ['business' => $business->slug]) }}">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <select name="branch_id" class="form-select" onchange="this.form.submit()" aria-label="Select branch">
                    <option value="">All accessible branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected($selectedBranch?->id === $branch->id)>
                            {{ $branch->name }}{{ $branch->is_main ? ' (Main Branch)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <div class="stock-stat">
                <small><i class="fas fa-arrow-trend-down me-1"></i>Low Stock Items</small>
                <strong style="color:#b7791f">{{ number_format($lowStockCount) }}</strong>
                <div class="stat-note">Items with stock above zero but at or below their threshold</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="stock-stat">
                <small><i class="fas fa-circle-exclamation me-1"></i>Out of Stock</small>
                <strong style="color:#bd4536">{{ number_format($outOfStockCount) }}</strong>
                <div class="stat-note">Items with no available stock</div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="stock-stat">
                <small><i class="fas fa-boxes-stacked me-1"></i>Units to Reorder</small>
                <strong>{{ number_format((float) $unitsToReorder, 2) }}</strong>
                <div class="stat-note">Estimated quantity needed to reach stock thresholds</div>
            </div>
        </div>
    </div>

    <div class="stock-panel">
        <div class="stock-panel-header">
            <h3><i class="fas fa-filter me-2" style="color:#28634a"></i>Find Stock Alerts</h3>
        </div>
        <div class="stock-panel-body">
            <form method="GET" action="{{ route('business.stock.low', ['business' => $business->slug]) }}" class="stock-filters">
                @if($selectedBranch)
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">
                @endif

                <div class="stock-field">
                    <label for="stock-search">Search product</label>
                    <input id="stock-search" type="search" name="search" value="{{ $search }}" placeholder="Product, variation or SKU...">
                </div>

                <div class="stock-field">
                    <label for="stock-status">Stock status</label>
                    <select id="stock-status" name="status">
                        <option value="all" @selected($status === 'all')>All alerts</option>
                        <option value="low" @selected($status === 'low')>Low stock</option>
                        <option value="out" @selected($status === 'out')>Out of stock</option>
                    </select>
                </div>

                <button type="submit" class="stock-btn">
                    <i class="fas fa-search"></i> Apply Filters
                </button>

                <a href="{{ route('business.stock.low', ['business' => $business->slug, 'branch_id' => $selectedBranch?->id]) }}" class="stock-btn stock-btn-light">
                    <i class="fas fa-rotate-left"></i> Reset
                </a>
            </form>
        </div>
    </div>

    <div class="stock-panel">
        <div class="stock-panel-header">
            <h3><i class="fas fa-list me-2" style="color:#28634a"></i>Stock Requiring Attention</h3>
            <span class="stock-pill stock-neutral">{{ number_format($inventories->total()) }} items</span>
        </div>

        @if($inventories->isEmpty())
            <div class="stock-empty">
                <i class="fas fa-circle-check d-block"></i>
                <strong>No stock alerts found</strong>
                <div class="stock-muted">There are no matching low-stock or out-of-stock items for these filters.</div>
            </div>
        @else
            <div class="stock-table-wrap">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Variation / SKU</th>
                            <th>Branch</th>
                            <th>Available</th>
                            <th>Stock Threshold</th>
                            <th>Shortage</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($inventories as $inventory)
                            @php
                                $threshold = max(
                                    (float) $inventory->minimum_stock,
                                    (float) $inventory->reorder_level
                                );
                                $quantity = (float) $inventory->quantity;
                                $shortage = max(0, $threshold - $quantity);
                                $variation = $inventory->productVariation;
                                $product = $variation?->product;
                                $isOut = $quantity <= 0;
                            @endphp
                            <tr>
                                <td>
                                    <div class="stock-name">{{ $product?->name ?? 'Unknown product' }}</div>
                                    @if($product?->category)
                                        <div class="stock-muted">{{ $product->category->name }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="stock-name">{{ $variation?->name ?? 'Default' }}</div>
                                    <div class="stock-muted">{{ $variation?->sku ?: 'No SKU' }}</div>
                                </td>
                                <td>{{ $inventory->branch?->name ?? 'Unknown branch' }}</td>
                                <td>
                                    <strong>{{ number_format($quantity, 2) }}</strong>
                                </td>
                                <td>{{ number_format($threshold, 2) }}</td>
                                <td>
                                    <strong style="color:#bd4536">{{ number_format($shortage, 2) }}</strong>
                                </td>
                                <td>
                                    @if($isOut)
                                        <span class="stock-pill stock-danger">Out of stock</span>
                                    @else
                                        <span class="stock-pill stock-warning">Low stock</span>
                                    @endif
                                </td>
                                <td>
                                    @if($product)
                                        <a href="{{ route('business.products.edit', ['business' => $business->slug, 'product' => $product->id]) }}" class="stock-btn stock-btn-light">
                                            <i class="fas fa-pen"></i> View Product
                                        </a>
                                    @else
                                        <span class="stock-muted">Unavailable</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="stock-pagination">
                {{ $inventories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
