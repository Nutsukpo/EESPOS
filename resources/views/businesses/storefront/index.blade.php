@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold mb-1">Storefront Management</h2>
            <p class="text-muted mb-0">
                Choose what the public can see in your online shop.
            </p>
        </div>

        <a href="{{ route('business.products.gallery', ['business' => $business->slug]) }}"
           class="btn btn-outline-secondary">
            <i class="fas fa-images me-1"></i> Product Gallery
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(!$business->is_active || $business->approval_status !== 'approved')
        <div class="alert alert-warning">
            Your business must be active and approved before its public storefront can be enabled.
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="fw-semibold mb-2">Your public shop link</h5>
            <p class="text-muted small">
                Copy this link and share it on WhatsApp Status, Facebook or other social media.
            </p>

            <div class="input-group">
                <input type="text"
                       id="storefront-url"
                       class="form-control"
                       value="{{ $storeUrl }}"
                       readonly>
                <button type="button"
                        class="btn btn-outline-primary"
                        onclick="copyStorefrontLink()">
                    <i class="fas fa-copy me-1"></i> Copy Link
                </button>
            </div>

            @if($business->storefront_enabled)
                <a href="{{ $storeUrl }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-sm btn-outline-success mt-3">
                    <i class="fas fa-external-link-alt me-1"></i> Preview Public Shop
                </a>
            @else
                <p class="small text-muted mt-3 mb-0">
                    Your shop link will become accessible after you enable the storefront and save.
                </p>
            @endif
        </div>
    </div>

    <form method="POST"
          action="{{ route('business.storefront.update', ['business' => $business->slug]) }}">
        @csrf
        @method('PATCH')

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="form-check form-switch">
                    <input type="hidden" name="storefront_enabled" value="0">
                    <input class="form-check-input"
                           type="checkbox"
                           role="switch"
                           id="storefront_enabled"
                           name="storefront_enabled"
                           value="1"
                           @checked(old('storefront_enabled', $business->storefront_enabled))>
                    <label class="form-check-label fw-semibold" for="storefront_enabled">
                        Enable public storefront
                    </label>
                </div>
                <p class="text-muted small mb-0 mt-2">
                    When enabled, visitors can browse the products and variations you publish below.
                    There is no shopping cart, checkout or online payment yet.
                </p>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-semibold mb-1">Products and variations</h5>
                <p class="text-muted small mb-0">
                    Select products and individual variations to display publicly.
                </p>
            </div>
            <span class="badge bg-light text-dark">
                {{ $products->count() }} product(s)
            </span>
        </div>

        @forelse($products as $product)
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="public_products[]"
                                       value="{{ $product->id }}"
                                       id="product-{{ $product->id }}"
                                       @checked(in_array(
                                           (int) $product->id,
                                           array_map('intval', old('public_products', $products->where('is_public', true)->pluck('id')->all()))
                                       ))>
                                <label class="form-check-label fw-semibold"
                                       for="product-{{ $product->id }}">
                                    {{ $product->name }}
                                </label>
                            </div>
                            <div class="small text-muted ms-4">
                                {{ $product->category?->name ?? 'Uncategorized' }}
                                @if(!$product->is_active)
                                    · Inactive product (not displayed publicly)
                                @endif
                            </div>
                        </div>

                        <span class="badge {{ $product->is_public ? 'bg-success' : 'bg-secondary' }}">
                            {{ $product->is_public ? 'Selected for public' : 'Private' }}
                        </span>
                    </div>

                    @if($product->variations->isNotEmpty())
                        <div class="border-top mt-3 pt-3 ms-2">
                            <div class="small fw-semibold text-muted mb-2">
                                PUBLIC VARIATIONS
                            </div>

                            <div class="row g-2">
                                @foreach($product->variations as $variation)
                                    <div class="col-md-6 col-lg-4">
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="public_variations[]"
                                                   value="{{ $variation->id }}"
                                                   id="variation-{{ $variation->id }}"
                                                   @checked(in_array(
                                                       (int) $variation->id,
                                                       array_map('intval', old('public_variations', $product->variations->where('is_public', true)->pluck('id')->all()))
                                                   ))>
                                            <label class="form-check-label"
                                                   for="variation-{{ $variation->id }}">
                                                {{ $variation->name }}
                                                <span class="text-muted small">
                                                    · {{ $business->currency }}
                                                    {{ number_format((float) $variation->selling_price, 2) }}
                                                    @if(!$variation->is_active)
                                                        · Inactive
                                                    @endif
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p class="small text-muted border-top mt-3 pt-3 mb-0">
                            This product has no variations to publish.
                        </p>
                    @endif
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="fas fa-box-open fa-2x text-muted mb-3"></i>
                    <h5>No products found</h5>
                    <p class="text-muted mb-0">
                        Add products and variations before publishing your storefront.
                    </p>
                </div>
            </div>
        @endforelse

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save me-1"></i> Save Storefront Settings
            </button>
        </div>
    </form>
</div>

<script>
function copyStorefrontLink() {
    const field = document.getElementById('storefront-url');

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(field.value).then(() => {
            alert('Store link copied. You can now share it.');
        }).catch(() => {
            field.select();
            document.execCommand('copy');
            alert('Store link copied. You can now share it.');
        });
    } else {
        field.select();
        document.execCommand('copy');
        alert('Store link copied. You can now share it.');
    }
}
</script>
@endsection
