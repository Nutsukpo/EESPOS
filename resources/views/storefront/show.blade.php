@extends('layouts.storefront')

@section('title', $business->name)

@section('meta')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($business->description ?: 'Browse products from '.$business->name), 155) }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $business->name }} | Online Store">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($business->description ?: 'Browse products from '.$business->name), 200) }}">
@endsection

@section('content')
    <section class="store-intro">
        <h1>{{ $business->name }}</h1>
        @if($business->description)
            <p>{{ $business->description }}</p>
        @else
            <p>Browse our available products below.</p>
        @endif
    </section>

    <form method="GET" action="{{ route('storefront.show', $business->slug) }}" class="store-toolbar">
        <input
            class="store-control"
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search products..."
            aria-label="Search products"
        >

        <select class="store-control" name="category" aria-label="Filter by category">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <button class="store-button" type="submit">Search</button>
    </form>

    @if($products->isEmpty())
        <div class="store-empty">
            <h2 style="color:#172033; margin-top:0;">No products found</h2>
            <p>There are no products matching your search.</p>
        </div>
    @else
        <section class="store-grid" aria-label="Products">
            @foreach($products as $product)
                <article class="store-card">
                    @php
                        $firstVariation = $product->variations->first();
                        $image = $firstVariation?->image ?: $product->image;
                    @endphp

                    @if($image)
                        <img
                            class="store-image"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image) }}"
                            alt="{{ $product->name }}"
                            loading="lazy"
                        >
                    @else
                        <div class="store-image-placeholder">No image available</div>
                    @endif

                    <div class="store-card-body">
                        @if($product->category)
                            <div class="store-category">{{ $product->category->name }}</div>
                        @endif

                        <h2 class="store-product-name">{{ $product->name }}</h2>

                        @if($product->brand)
                            <div class="store-brand-name">{{ $product->brand }}</div>
                        @endif

                        @foreach($product->variations as $variation)
                            <div class="store-variation">
                                @if($variation->name)
                                    <div class="store-variation-name">{{ $variation->name }}</div>
                                @endif

                                <div class="store-price">
                                    {{ $business->currency }} {{ number_format((float) $variation->selling_price, 2) }}
                                </div>

                                @if((float) ($variation->public_stock_total ?? 0) > 0)
                                    <span class="store-stock in">In stock</span>
                                @else
                                    <span class="store-stock out">Out of stock</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </section>

        <div class="store-pagination">
            {{ $products->links() }}
        </div>
    @endif
@endsection
