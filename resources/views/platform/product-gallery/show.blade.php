@extends('layouts.app')

@section('title', $business->name . ' Product Gallery - Platform')
@section('page-heading', 'Business Product Gallery')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('platform.product-gallery.index') }}"
               class="small text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> All Businesses
            </a>
            <h2 class="fw-bold mt-2 mb-1">{{ $business->name }}</h2>
            <p class="text-muted mb-0">
                Read-only product catalogue · {{ $business->currency }}
            </p>
        </div>
        <a href="{{ route('platform.businesses.show', $business) }}"
           class="btn btn-outline-secondary">
            <i class="fas fa-building me-1"></i> Business Details
        </a>
    </div>

    <div class="row g-3 mb-4">
        @foreach([
            'Products' => $statistics['products'],
            'Variations' => $statistics['variations'],
            'Categories' => $statistics['categories'],
            'Branches' => $statistics['branches'],
        ] as $label => $value)
            <div class="col-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted">{{ $label }}</div>
                        <div class="h3 fw-bold mb-0">{{ number_format($value) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label">Search products</label>
                    <input type="search" name="search" class="form-control"
                           value="{{ request('search') }}"
                           placeholder="Product, variation, brand or SKU">
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) request('category') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="form-select">
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}"
                                @selected($selectedBranch?->id === $branch->id)>
                                {{ $branch->name }}
                                {{ $branch->is_main ? '(Main)' : '' }}
                                {{ !$branch->is_active ? '(Inactive)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="form-label">Stock</label>
                    <select name="stock" class="form-select">
                        <option value="">All</option>
                        <option value="in_stock" @selected($stockFilter === 'in_stock')>In stock</option>
                        <option value="out_of_stock" @selected($stockFilter === 'out_of_stock')>Out of stock</option>
                    </select>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary">
                        <i class="fas fa-filter me-1"></i> Apply Filters
                    </button>
                    <a href="{{ route('platform.product-gallery.show', $business) }}"
                       class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-semibold mb-0">Product Variations</h5>
        <span class="small text-muted">
            {{ number_format($variations->total()) }} variation(s)
            @if($selectedBranch) · {{ $selectedBranch->name }} @endif
        </span>
    </div>

    <div class="row g-4">
        @forelse($variations as $variation)
            @php
                $product = $variation->product;
                $image = $variation->image ?: $product->image;
                $inventory = $inventories->get($variation->id);
                $quantity = (float) ($inventory?->quantity ?? 0);
            @endphp

            <div class="col-6 col-md-4 col-xl-3 col-xxl-2">
                <div class="card h-100 border-0 shadow-sm gallery-card">
                    <div class="gallery-image-wrap">
                        @if($image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}"
                                 alt="{{ $variation->name }}"
                                 class="gallery-image" loading="lazy">
                        @else
                            <div class="gallery-placeholder">
                                <i class="fas fa-box-open"></i>
                                <span>No image</span>
                            </div>
                        @endif
                    </div>

                    <div class="card-body">
                        <div class="small text-muted mb-1">
                            {{ $product->brand ?: 'Unbranded' }}
                        </div>
                        <h6 class="fw-bold mb-1 gallery-product-name">{{ $product->name }}</h6>
                        <div class="small text-muted mb-2">{{ $variation->name }}</div>
                        <div class="small text-muted mb-2">
                            {{ $product->category?->name ?? 'Uncategorized' }}
                        </div>
                        <div class="small text-muted mb-2">
                            SKU: {{ $variation->sku ?: '—' }}
                        </div>
                        <div class="fw-bold text-primary mb-2">
                            {{ $business->currency }}
                            {{ number_format((float) $variation->selling_price, 2) }}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-muted">Stock</span>
                            <span class="badge {{ $quantity > 0 ? 'bg-success' : 'bg-secondary' }}">
                                {{ number_format($quantity, 2) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h5>No product variations found</h5>
                        <p class="text-muted mb-0">
                            This business has no matching active products or variations.
                        </p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $variations->links() }}</div>
</div>

<style>
    .gallery-card {
        overflow: hidden;
        border-radius: 12px;
    }
    .gallery-image-wrap {
        height: 190px;
        background: #f8f9fa;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .gallery-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 10px;
    }
    .gallery-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        color: #adb5bd;
    }
    .gallery-placeholder i { font-size: 2.5rem; }
    .gallery-product-name {
        min-height: 2.5rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    @media (max-width: 575.98px) {
        .gallery-image-wrap { height: 145px; }
        .gallery-card .card-body { padding: .75rem; }
    }
</style>
@endsection
