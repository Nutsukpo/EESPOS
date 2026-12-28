@extends('layouts.app')

@section('content')
<div class="container-fluid py-4 storefront-manager">
    <style>
        .storefront-manager { color: #172b25; }
        .storefront-hero {
            background: linear-gradient(120deg, #123d30, #1c6048);
            color: #fff;
            border-radius: 18px;
            padding: 28px;
        }
        .storefront-panel {
            background: #fff;
            border: 1px solid #e8eeeb;
            border-radius: 15px;
            box-shadow: 0 4px 18px rgba(20, 50, 38, .045);
        }
        .storefront-stat {
            border: 1px solid #e8eeeb;
            border-radius: 13px;
            padding: 16px;
            height: 100%;
            background: #fff;
        }
        .storefront-stat-value { font-size: 1.65rem; font-weight: 750; }
        .storefront-product {
            border: 1px solid #e8eeeb;
            border-radius: 13px;
            background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }
        .storefront-product:hover {
            border-color: #b8d3c6;
            box-shadow: 0 5px 18px rgba(20, 50, 38, .06);
        }
        .storefront-product.is-selected { border-color: #6eae8e; }
        .storefront-product-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }
        .storefront-variation {
            background: #f8faf9;
            border: 1px solid #edf1ef;
            border-radius: 10px;
            padding: 10px 12px;
            height: 100%;
        }
        .storefront-variation.is-inactive { opacity: .55; }
        .storefront-toolbar {
            position: sticky;
            top: 10px;
            z-index: 20;
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(10px);
        }
        .storefront-savebar {
            position: sticky;
            bottom: 12px;
            z-index: 25;
            background: rgba(255,255,255,.97);
            backdrop-filter: blur(10px);
            border: 1px solid #dfe9e3;
            border-radius: 14px;
            box-shadow: 0 8px 28px rgba(15, 45, 30, .14);
        }
        .storefront-manager .form-check-input:checked {
            background-color: #16734e;
            border-color: #16734e;
        }
        .storefront-manager .form-check-input { cursor: pointer; }
        .storefront-manager .form-check-label { cursor: pointer; }
        .storefront-muted { color: #718078; }
        .storefront-empty { border: 1px dashed #cbd8d0; border-radius: 14px; }
        @media (max-width: 767px) {
            .storefront-hero { padding: 21px; }
            .storefront-toolbar { position: static; }
            .storefront-savebar { bottom: 6px; }
        }
    </style>

    @php
        $publishedProductCount = $products->where('is_public', true)->count();
        $publishedVariationCount = $products->sum(fn ($product) => $product->variations->where('is_public', true)->count());
        $activeProductCount = $products->where('is_active', true)->count();
        $categoryNames = $products->map(fn ($product) => $product->category?->name)
            ->filter()->unique()->sort()->values();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <div class="small text-uppercase fw-bold storefront-muted mb-1">Online selling channel</div>
            <h2 class="fw-bold mb-1">Storefront Management</h2>
            <p class="storefront-muted mb-0">Control what customers can discover in your public shop.</p>
        </div>
        <a href="{{ route('business.products.gallery', ['business' => $business->slug]) }}"
           class="btn btn-outline-secondary">
            <i class="fas fa-images me-2"></i>Product Gallery
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please review the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$business->is_active || $business->approval_status !== 'approved')
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Your business must be active and approved before its public storefront can be enabled.
        </div>
    @endif

    <div class="storefront-hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="small text-uppercase fw-semibold mb-2" style="opacity:.75; letter-spacing:.08em">
                    Your online shop
                </div>
                <h3 class="fw-bold mb-2">Your products, ready to be discovered.</h3>
                <p class="mb-0" style="opacity:.82">
                    Share your shop link with customers on WhatsApp, Facebook and other social platforms.
                </p>
            </div>
            <span class="badge rounded-pill {{ $business->storefront_enabled ? 'bg-success' : 'bg-light text-dark' }} px-3 py-2">
                <i class="fas {{ $business->storefront_enabled ? 'fa-check-circle' : 'fa-pause-circle' }} me-1"></i>
                {{ $business->storefront_enabled ? 'Store is enabled' : 'Store is disabled' }}
            </span>
        </div>

        <div class="mt-4 p-3 rounded-3" style="background:rgba(255,255,255,.11)">
            <label for="storefront-url" class="form-label small fw-semibold mb-2">Your public shop link</label>
            <div class="input-group">
                <input type="text" id="storefront-url" class="form-control"
                       value="{{ $storeUrl }}" readonly>
                <button type="button" class="btn btn-light fw-semibold" onclick="copyStorefrontLink()">
                    <i class="fas fa-copy me-1"></i>Copy link
                </button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                @if($business->storefront_enabled)
                    <a href="{{ $storeUrl }}" target="_blank" rel="noopener"
                       class="btn btn-sm btn-outline-light">
                        <i class="fas fa-external-link-alt me-1"></i>Preview public shop
                    </a>
                @else
                    <span class="small" style="opacity:.8">
                        Enable your storefront and save to make this link accessible.
                    </span>
                @endif
                <span class="small" style="opacity:.8">
                    <i class="fas fa-shield-alt me-1"></i>Only products you publish are visible.
                </span>
            </div>
        </div>
    </div>

    <form id="storefront-form" method="POST"
          action="{{ route('business.storefront.update', ['business' => $business->slug]) }}">
        @csrf
        @method('PATCH')

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="storefront-stat">
                    <div class="small storefront-muted mb-1">Total products</div>
                    <div class="storefront-stat-value">{{ number_format($products->count()) }}</div>
                    <div class="small storefront-muted">In your catalogue</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="storefront-stat">
                    <div class="small storefront-muted mb-1">Active products</div>
                    <div class="storefront-stat-value">{{ number_format($activeProductCount) }}</div>
                    <div class="small storefront-muted">Eligible for publishing</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="storefront-stat">
                    <div class="small storefront-muted mb-1">Published products</div>
                    <div class="storefront-stat-value text-success">{{ number_format($publishedProductCount) }}</div>
                    <div class="small storefront-muted">Selected for your shop</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="storefront-stat">
                    <div class="small storefront-muted mb-1">Public variations</div>
                    <div class="storefront-stat-value">{{ number_format($publishedVariationCount) }}</div>
                    <div class="small storefront-muted">Individual options published</div>
                </div>
            </div>
        </div>

        <div class="storefront-panel p-3 p-lg-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Store visibility</h5>
                    <p class="small storefront-muted mb-0">
                        Turn your public shop on or off without deleting your selections.
                    </p>
                </div>
                <div class="form-check form-switch fs-5">
                    <input type="hidden" name="storefront_enabled" value="0">
                    <input class="form-check-input" type="checkbox" role="switch"
                           id="storefront_enabled" name="storefront_enabled" value="1"
                           @checked(old('storefront_enabled', $business->storefront_enabled))>
                    <label class="form-check-label fs-6 fw-semibold" for="storefront_enabled">
                        Enable public store
                    </label>
                </div>
            </div>
            <div class="small storefront-muted mt-3">
                <i class="fas fa-info-circle me-1"></i>
                This is a read-only shop for now. Shopping cart, checkout and online payments are not yet available.
            </div>
        </div>

        <input type="hidden" name="public_selection" id="public-selection" value="">

        <div class="storefront-panel p-3 p-lg-4 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Product catalogue</h5>
                    <p class="small storefront-muted mb-0">
                        Select products and their individual variations to publish.
                    </p>
                </div>
                <span class="badge bg-light text-dark border">{{ number_format($products->count()) }} products</span>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-lg-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-search storefront-muted"></i></span>
                        <input type="search" id="product-search" class="form-control"
                               placeholder="Search product, brand or category...">
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <select id="category-filter" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categoryNames as $categoryName)
                            <option value="{{ mb_strtolower($categoryName) }}">{{ $categoryName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <select id="status-filter" class="form-select">
                        <option value="all">All products</option>
                        <option value="published">Published</option>
                        <option value="private">Not published</option>
                        <option value="inactive">Inactive products</option>
                    </select>
                </div>
            </div>

            <div class="storefront-toolbar rounded-3 border p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">Bulk selection</div>
                        <div class="small storefront-muted">
                            <span id="visible-count">{{ $products->count() }}</span> visible
                            · <span id="selected-count">0</span> selected
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="select-visible">
                            <i class="fas fa-check-square me-1"></i>Select visible
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="select-all">
                            Select all
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="deselect-all">
                            Deselect all
                        </button>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-success" id="bulk-publish">
                        <i class="fas fa-globe me-1"></i>Publish selected
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="bulk-unpublish">
                        <i class="fas fa-eye-slash me-1"></i>Unpublish selected
                    </button>
                </div>
            </div>

            <div id="product-list">
                @forelse($products as $product)
                    @php
                        $productSelected = in_array(
                            (int) $product->id,
                            array_map('intval', old('public_products', $products->where('is_public', true)->pluck('id')->all()))
                        );
                        $searchText = mb_strtolower(
                            $product->name . ' ' .
                            ($product->brand?->name ?? '') . ' ' .
                            ($product->category?->name ?? '')
                        );
                    @endphp

                    <div class="storefront-product p-3 mb-3 {{ $productSelected ? 'is-selected' : '' }}"
                         data-product-card
                         data-search="{{ e($searchText) }}"
                         data-category="{{ mb_strtolower($product->category?->name ?? '') }}"
                         data-active="{{ $product->is_active ? '1' : '0' }}"
                         data-published="{{ $productSelected ? '1' : '0' }}">

                        <div class="storefront-product-heading">
                            <div class="d-flex align-items-start gap-2">
                                <div class="form-check pt-1">
                                    <input class="form-check-input product-toggle" type="checkbox"
                                           name="public_products[]" value="{{ $product->id }}"
                                           id="product-{{ $product->id }}"
                                           @checked($productSelected)
                                           @disabled(!$product->is_active)>
                                </div>
                                <div>
                                    <label for="product-{{ $product->id }}" class="fw-bold mb-1">
                                        {{ $product->name }}
                                    </label>
                                    <div class="small storefront-muted">
                                        {{ $product->category?->name ?? 'Uncategorized' }}
                                        @if($product->brand)
                                            · {{ $product->brand }}
                                        @endif
                                    </div>
                                    @unless($product->is_active)
                                        <span class="badge bg-warning text-dark mt-2">Inactive · Cannot publish</span>
                                    @endunless
                                </div>
                            </div>
                            <span class="badge product-status-badge {{ $productSelected ? 'bg-success' : 'bg-light text-dark border' }}">
                                {{ $productSelected ? 'Published' : 'Private' }}
                            </span>
                        </div>

                        @if($product->variations->isNotEmpty())
                            <div class="border-top mt-3 pt-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold storefront-muted text-uppercase">Product variations</span>
                                    <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 select-product-variations"
                                            data-product-id="{{ $product->id }}" @disabled(!$product->is_active)>
                                        Select active variations
                                    </button>
                                </div>
                                <div class="row g-2">
                                    @foreach($product->variations as $variation)
                                        @php
                                            $variationSelected = in_array(
                                                (int) $variation->id,
                                                array_map('intval', old(
                                                    'public_variations',
                                                    $product->variations->where('is_public', true)->pluck('id')->all()
                                                ))
                                            );
                                        @endphp
                                        <div class="col-md-6 col-xl-4">
                                            <div class="storefront-variation {{ !$variation->is_active ? 'is-inactive' : '' }}">
                                                <div class="d-flex align-items-start gap-2">
                                                    <input class="form-check-input variation-toggle mt-1"
                                                           type="checkbox" name="public_variations[]"
                                                           value="{{ $variation->id }}"
                                                           id="variation-{{ $variation->id }}"
                                                           data-product-id="{{ $product->id }}"
                                                           @checked($variationSelected)
                                                           @disabled(!$product->is_active || !$variation->is_active)>
                                                    <label for="variation-{{ $variation->id }}" class="flex-grow-1 mb-0">
                                                        <span class="fw-semibold d-block">{{ $variation->name }}</span>
                                                        <span class="small storefront-muted">
                                                            {{ $business->currency }}
                                                            {{ number_format((float) $variation->selling_price, 2) }}
                                                        </span>
                                                        @unless($variation->is_active)
                                                            <span class="small text-danger d-block">Inactive</span>
                                                        @endunless
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="small storefront-muted border-top mt-3 pt-3">
                                This product has no variations to publish.
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="storefront-empty text-center py-5">
                        <i class="fas fa-box-open fa-2x storefront-muted mb-3"></i>
                        <h5 class="fw-bold">No products found</h5>
                        <p class="storefront-muted mb-0">Add products and variations before publishing your shop.</p>
                    </div>
                @endforelse
            </div>

            <div id="no-filter-results" class="storefront-empty text-center py-5 d-none">
                <i class="fas fa-search fa-2x storefront-muted mb-3"></i>
                <h6 class="fw-bold">No matching products</h6>
                <p class="small storefront-muted mb-0">Try changing your search or filters.</p>
            </div>
        </div>

        <div class="storefront-savebar p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="fw-bold">Storefront changes</div>
                    <div class="small storefront-muted">
                        <span id="save-product-count">0</span> products and
                        <span id="save-variation-count">0</span> variations selected for publishing
                    </div>
                </div>
                <button type="submit" class="btn btn-success btn-lg px-4" id="save-storefront">
                    <i class="fas fa-save me-2"></i>Save changes
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const form = document.getElementById('storefront-form');
    if (!form) return;

    const cards = Array.from(document.querySelectorAll('[data-product-card]'));
    const searchInput = document.getElementById('product-search');
    const categoryFilter = document.getElementById('category-filter');
    const statusFilter = document.getElementById('status-filter');
    const selectionField = document.getElementById('public-selection');

    const productChecks = () => Array.from(document.querySelectorAll('.product-toggle'));
    const variationChecks = () => Array.from(document.querySelectorAll('.variation-toggle'));

    function visibleCards() {
        return cards.filter(card => !card.classList.contains('d-none'));
    }

    function updateCard(card) {
        const product = card.querySelector('.product-toggle');
        const badge = card.querySelector('.product-status-badge');
        const selected = !!product?.checked;

        card.classList.toggle('is-selected', selected);
        card.dataset.published = selected ? '1' : '0';

        if (badge) {
            badge.textContent = selected ? 'Published' : 'Private';
            badge.className = 'badge product-status-badge ' +
                (selected ? 'bg-success' : 'bg-light text-dark border');
        }
    }

    function updateCounts() {
        const products = productChecks();
        const variations = variationChecks();
        const selectedProducts = products.filter(check => check.checked).length;
        const selectedVariations = variations.filter(check => check.checked).length;

        document.getElementById('selected-count').textContent =
            selectedProducts + selectedVariations;
        document.getElementById('save-product-count').textContent = selectedProducts;
        document.getElementById('save-variation-count').textContent = selectedVariations;
        document.getElementById('visible-count').textContent = visibleCards().length;

        cards.forEach(updateCard);
    }

    function applyFilters() {
        const term = (searchInput.value || '').trim().toLowerCase();
        const category = (categoryFilter.value || '').toLowerCase();
        const status = statusFilter.value;

        cards.forEach(card => {
            const matchesSearch = !term || card.dataset.search.includes(term);
            const matchesCategory = !category || card.dataset.category === category;
            const isActive = card.dataset.active === '1';
            const isPublished = card.dataset.published === '1';

            let matchesStatus = true;
            if (status === 'published') matchesStatus = isPublished;
            if (status === 'private') matchesStatus = !isPublished && isActive;
            if (status === 'inactive') matchesStatus = !isActive;

            card.classList.toggle('d-none',
                !(matchesSearch && matchesCategory && matchesStatus));
        });

        document.getElementById('no-filter-results').classList.toggle(
            'd-none', visibleCards().length !== 0
        );
        updateCounts();
    }

    function setCardSelection(card, checked) {
        const product = card.querySelector('.product-toggle');
        if (product && !product.disabled) product.checked = checked;

        card.querySelectorAll('.variation-toggle').forEach(variation => {
            if (!variation.disabled) variation.checked = checked;
        });
    }

    document.getElementById('select-visible').addEventListener('click', () => {
        visibleCards().forEach(card => setCardSelection(card, true));
        applyFilters();
    });

    document.getElementById('select-all').addEventListener('click', () => {
        cards.forEach(card => setCardSelection(card, true));
        applyFilters();
    });

    document.getElementById('deselect-all').addEventListener('click', () => {
        productChecks().forEach(check => {
            if (!check.disabled) check.checked = false;
        });
        variationChecks().forEach(check => {
            if (!check.disabled) check.checked = false;
        });
        applyFilters();
    });

    document.getElementById('bulk-publish').addEventListener('click', () => {
        const selectedCards = cards.filter(card =>
            card.querySelector('.product-toggle')?.checked
        );
        selectedCards.forEach(card => {
            card.querySelectorAll('.variation-toggle').forEach(check => {
                if (!check.disabled) check.checked = true;
            });
        });
        applyFilters();
    });

    document.getElementById('bulk-unpublish').addEventListener('click', () => {
        const selectedCards = cards.filter(card =>
            card.querySelector('.product-toggle')?.checked
        );
        selectedCards.forEach(card => {
            const product = card.querySelector('.product-toggle');
            if (product && !product.disabled) product.checked = false;
            card.querySelectorAll('.variation-toggle').forEach(check => {
                if (!check.disabled) check.checked = false;
            });
        });
        applyFilters();
    });

    document.querySelectorAll('.select-product-variations').forEach(button => {
        button.addEventListener('click', () => {
            const productId = button.dataset.productId;
            document.querySelectorAll(
                '.variation-toggle[data-product-id="' + productId + '"]'
            ).forEach(check => {
                if (!check.disabled) check.checked = true;
            });
            updateCounts();
        });
    });

    productChecks().forEach(check => check.addEventListener('change', () => {
        const card = check.closest('[data-product-card]');
        if (!check.checked) {
            card.querySelectorAll('.variation-toggle').forEach(variation => {
                if (!variation.disabled) variation.checked = false;
            });
        }
        updateCounts();
    }));

    variationChecks().forEach(check => check.addEventListener('change', () => {
        if (check.checked) {
            const parent = document.getElementById('product-' + check.dataset.productId);
            if (parent && !parent.disabled) parent.checked = true;
        }
        updateCounts();
    }));

    searchInput.addEventListener('input', applyFilters);
    categoryFilter.addEventListener('change', applyFilters);
    statusFilter.addEventListener('change', applyFilters);

    form.addEventListener('submit', function () {
        const products = productChecks()
            .filter(check => check.checked)
            .map(check => Number(check.value));
        const variations = variationChecks()
            .filter(check => check.checked)
            .map(check => Number(check.value));

        selectionField.value = JSON.stringify({
            products: products,
            variations: variations
        });

        // Submit only the compact JSON selection, not hundreds of individual inputs.
        productChecks().forEach(check => check.disabled = true);
        variationChecks().forEach(check => check.disabled = true);
    });

    updateCounts();
    applyFilters();
})();

function copyStorefrontLink() {
    const field = document.getElementById('storefront-url');
    const value = field.value;

    function fallbackCopy() {
        field.focus();
        field.select();
        field.setSelectionRange(0, value.length);
        const copied = document.execCommand('copy');
        if (copied) {
            alert('Store link copied. You can now share it.');
        } else {
            alert('Please copy the store link manually.');
        }
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(value)
            .then(() => alert('Store link copied. You can now share it.'))
            .catch(fallbackCopy);
    } else {
        fallbackCopy();
    }
}
</script>
@endsection
