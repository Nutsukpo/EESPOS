@extends('layouts.app')

@section('title', 'Business Product Gallery - Platform')
@section('page-heading', 'Business Product Gallery')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Business Product Gallery</h2>
        <p class="text-muted mb-0">
            Select a business to browse its product catalogue.
        </p>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-9">
                    <input type="search" name="search" class="form-control"
                           value="{{ request('search') }}"
                           placeholder="Search business, owner or email">
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-primary">
                        <i class="fas fa-search me-1"></i> Search Businesses
                    </button>
                </div>
            </div>
        </div>
    </form>

    <div class="row g-3">
        @forelse($businesses as $business)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between gap-2 mb-3">
                            <h5 class="fw-bold mb-0">{{ $business->name }}</h5>
                            <span class="badge {{ $business->is_active ? 'bg-success' : 'bg-secondary' }}">
                                {{ $business->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </div>

                        <div class="small text-muted mb-2">
                            <i class="fas fa-user me-1"></i>
                            {{ $business->owner?->name ?? 'Owner unavailable' }}
                        </div>
                        <div class="small text-muted mb-3">
                            <i class="fas fa-envelope me-1"></i>
                            {{ $business->owner?->email ?? '—' }}
                        </div>

                        <div class="d-flex justify-content-between border-top pt-3 mb-3">
                            <span class="text-muted small">Products</span>
                            <strong>{{ number_format($business->products_count) }}</strong>
                        </div>

                        <a href="{{ route('platform.product-gallery.show', $business) }}"
                           class="btn btn-outline-primary w-100">
                            <i class="fas fa-images me-1"></i> View Product Gallery
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-store fa-2x text-muted mb-3"></i>
                        <h5>No businesses found</h5>
                        <p class="text-muted mb-0">Try another search term.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $businesses->links() }}</div>
</div>
@endsection
