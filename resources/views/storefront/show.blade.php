@extends('layouts.storefront')

@section('title', $business->name)

@section('meta')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($business->description ?: 'Browse products from '.$business->name), 155) }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $business->name }} | Online Store">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($business->description ?: 'Browse products from '.$business->name), 200) }}">
@endsection

@section('content')
    <section class="shop-hero">
        <div class="shop-hero-copy">
            <span class="eyebrow">WELCOME TO OUR STORE</span>
            <h1>{{ $business->name }}</h1>
            <p>{{ $business->description ?: 'Explore our collection and discover something you love.' }}</p>
            <div class="hero-meta">
                <span><i class="store-dot"></i> Official product catalogue</span>
                <span>{{ $products->total() }} products</span>
            </div>
        </div>
        <div class="hero-decoration" aria-hidden="true">
            <span></span><span></span><span></span>
        </div>
    </section>

    <section class="catalogue-section">
        <div class="section-heading">
            <div>
                <span class="eyebrow">THE COLLECTION</span>
                <h2>Explore our products</h2>
            </div>
            <span class="result-count">{{ $products->total() }} items</span>
        </div>

        <form method="GET" action="{{ route('storefront.show', $business->slug) }}" class="shop-filters">
            <div class="search-wrap">
                <span aria-hidden="true">⌕</span>
                <input class="shop-input" type="search" name="search"
                       value="{{ request('search') }}"
                       placeholder="Search products, brands or styles..."
                       aria-label="Search products">
            </div>
            <select class="shop-input category-select" name="category" aria-label="Filter by category">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <button class="shop-search-button" type="submit">Search</button>
            @if(request()->filled('search') || request()->filled('category'))
                <a class="clear-filters" href="{{ route('storefront.show', $business->slug) }}">Clear</a>
            @endif
        </form>

        @if($products->isEmpty())
            <div class="shop-empty">
                <div class="empty-icon">⌕</div>
                <h2>No products found</h2>
                <p>Try another search term or browse all categories.</p>
                <a class="shop-search-button empty-button" href="{{ route('storefront.show', $business->slug) }}">View all products</a>
            </div>
        @else
            <div class="shop-grid">
                @foreach($products as $product)
                    @php
                        $firstVariation = $product->variations->first();
                        $image = $firstVariation?->image ?: $product->image;
                        $lowestPrice = $product->variations->min('selling_price');
                        $allOutOfStock = $product->variations->every(fn ($variation) => (float) ($variation->public_stock_total ?? 0) <= 0);
                    @endphp
                    <a class="shop-card" href="{{ route('storefront.product', [$business->slug, $product->id]) }}">
                        <div class="shop-card-image-wrap">
                            @if($image)
                                <img class="shop-card-image"
                                     src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}"
                                     alt="{{ $product->name }}" loading="lazy">
                            @else
                                <div class="shop-image-placeholder"><span>Image coming soon</span></div>
                            @endif
                            <span class="card-action">View details <span>↗</span></span>
                        </div>
                        <div class="shop-card-content">
                            @if($product->category)
                                <span class="shop-card-category">{{ $product->category->name }}</span>
                            @endif
                            <h3>{{ $product->name }}</h3>
                            @if($product->brand)
                                <p class="shop-card-brand">{{ $product->brand }}</p>
                            @endif
                            <p class="shop-card-brand">
                                {{ $product->variations->pluck('name')->filter()->implode(' · ') }}
                            </p>
                            <div class="shop-card-bottom">
                                <div>
                                    <span class="price-caption">PRICE</span>
                                    <strong>{{ $business->currency }} {{ number_format((float) $lowestPrice, 2) }}</strong>
                                </div>
                                <span class="availability {{ $allOutOfStock ? 'unavailable' : '' }}">
                                    <i></i>{{ $allOutOfStock ? 'Out of stock' : 'In stock' }}
                                </span>
                            </div>
                            @if($product->variations->count() > 1)
                                <span class="variation-count">{{ $product->variations->count() }} options available</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <nav class="shop-pagination" aria-label="Product pages">
                <div class="pagination-summary">
                    Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} products
                </div>
                <div class="pagination-controls">
                    @if($products->onFirstPage())
                        <span class="page-control disabled">← Previous</span>
                    @else
                        <a class="page-control" href="{{ $products->previousPageUrl() }}">← Previous</a>
                    @endif

                    @foreach($products->getUrlRange(max(1, $products->currentPage() - 2), min($products->lastPage(), $products->currentPage() + 2)) as $page => $url)
                        <a class="page-number {{ $products->currentPage() === $page ? 'active' : '' }}"
                           href="{{ $url }}" @if($products->currentPage() === $page) aria-current="page" @endif>{{ $page }}</a>
                    @endforeach

                    @if($products->hasMorePages())
                        <a class="page-control" href="{{ $products->nextPageUrl() }}">Next →</a>
                    @else
                        <span class="page-control disabled">Next →</span>
                    @endif
                </div>
            </nav>
        @endif
    </section>
@endsection
