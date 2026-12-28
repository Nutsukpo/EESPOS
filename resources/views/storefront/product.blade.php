@extends('layouts.storefront')

@section('title', $product->name)

@section('meta')
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: 'View '.$product->name.' at '.$business->name), 155) }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product->name }} | {{ $business->name }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?: 'Available at '.$business->name), 200) }}">
    @php($socialImage = $product->variations->first()?->image ?: $product->image)
    @if($socialImage)
        <meta property="og:image" content="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($socialImage) }}">
    @endif
@endsection

@section('content')
    <div class="detail-breadcrumb">
        <a href="{{ route('storefront.show', $business->slug) }}">← Back to shop</a>
        <span>/</span>
        @if($product->category)
            <span>{{ $product->category->name }}</span>
            <span>/</span>
        @endif
        <span>{{ $product->name }}</span>
    </div>

    <section class="product-detail">
        <div class="detail-gallery">
            @php($initialVariation = $product->variations->first())
            @php($initialImage = $initialVariation?->image ?: $product->image)
            <div class="detail-main-image" id="detailMainImage">
                @if($initialImage)
                    <img id="selectedProductImage"
                         src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($initialImage) }}"
                         alt="{{ $product->name }}">
                @else
                    <div class="detail-no-image">Product image coming soon</div>
                @endif
                <span class="gallery-label">PRODUCT VIEW</span>
            </div>

            <div class="detail-thumbnails">
                @if($product->image)
                    <button type="button" class="detail-thumb {{ !$initialVariation?->image ? 'selected' : '' }}"
                            data-image="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}"
                            aria-label="View main product image">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="">
                    </button>
                @endif
                @foreach($product->variations as $variation)
                    @if($variation->image)
                        <button type="button"
                                class="detail-thumb {{ $initialVariation?->id === $variation->id ? 'selected' : '' }}"
                                data-image="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($variation->image) }}"
                                aria-label="View {{ $variation->name }} image">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($variation->image) }}" alt="">
                        </button>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="detail-information">
            <span class="eyebrow">PRODUCT DETAILS</span>
            @if($product->category)
                <div class="detail-category">{{ $product->category->name }}</div>
            @endif
            <h1>{{ $product->name }}</h1>
            @if($product->brand)
                <p class="detail-brand">{{ $product->brand }}</p>
            @endif

            @if($product->description)
                <div class="detail-description">{{ $product->description }}</div>
            @else
                <p class="detail-description muted">Contact the store for more information about this product.</p>
            @endif

            <div class="detail-divider"></div>
            <h2 class="option-heading">Choose an option</h2>

            <div class="variation-options">
                @foreach($product->variations as $index => $variation)
                    <button type="button"
                            class="variation-option {{ $index === 0 ? 'selected' : '' }}"
                            data-price="{{ number_format((float) $variation->selling_price, 2, '.', '') }}"
                            data-name="{{ $variation->name }}"
                            data-available="{{ (float) ($variation->public_stock_total ?? 0) > 0 ? '1' : '0' }}"
                            data-image="{{ ($variation->image ?: $product->image) ? \Illuminate\Support\Facades\Storage::disk('public')->url($variation->image ?: $product->image) : '' }}"
                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
                        <span class="option-radio"></span>
                        <span class="option-copy">
                            <strong>{{ $variation->name ?: 'Standard' }}</strong>
                            <small>{{ (float) ($variation->public_stock_total ?? 0) > 0 ? 'Available' : 'Currently unavailable' }}</small>
                        </span>
                        <strong class="option-price">{{ $business->currency }} {{ number_format((float) $variation->selling_price, 2) }}</strong>
                    </button>
                @endforeach
            </div>

            <div class="detail-price-panel">
                <span>Selected price</span>
                <strong id="selectedPrice">{{ $business->currency }} {{ number_format((float) $initialVariation->selling_price, 2) }}</strong>
                <span id="selectedAvailability" class="availability {{ (float) ($initialVariation->public_stock_total ?? 0) > 0 ? '' : 'unavailable' }}">
                    <i></i><span>{{ (float) ($initialVariation->public_stock_total ?? 0) > 0 ? 'In stock' : 'Out of stock' }}</span>
                </span>
            </div>

            <p class="detail-note">For enquiries or purchases, please contact {{ $business->name }} directly.</p>
            <a class="back-to-shop" href="{{ route('storefront.show', $business->slug) }}">Continue browsing <span>→</span></a>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const image = document.getElementById('selectedProductImage');
    const price = document.getElementById('selectedPrice');
    const availability = document.getElementById('selectedAvailability');
    const options = document.querySelectorAll('.variation-option');
    const thumbnails = document.querySelectorAll('.detail-thumb');

    function showImage(url) {
        if (!url) return;
        if (image) {
            image.src = url;
            image.closest('.detail-main-image').classList.remove('no-image');
        } else {
            const wrapper = document.getElementById('detailMainImage');
            if (wrapper) {
                wrapper.innerHTML = '<img id="selectedProductImage" alt="{{ addslashes($product->name) }}"> <span class="gallery-label">PRODUCT VIEW</span>';
                wrapper.querySelector('img').src = url;
            }
        }
        thumbnails.forEach(thumb => thumb.classList.toggle('selected', thumb.dataset.image === url));
    }

    options.forEach(option => {
        option.addEventListener('click', function () {
            options.forEach(item => {
                item.classList.remove('selected');
                item.setAttribute('aria-pressed', 'false');
            });
            this.classList.add('selected');
            this.setAttribute('aria-pressed', 'true');

            price.textContent = '{{ $business->currency }} ' + this.dataset.price;
            const available = this.dataset.available === '1';
            availability.classList.toggle('unavailable', !available);
            availability.querySelector('span').textContent = available ? 'In stock' : 'Out of stock';

            if (this.dataset.image) showImage(this.dataset.image);
        });
    });

    thumbnails.forEach(thumb => {
        thumb.addEventListener('click', () => showImage(thumb.dataset.image));
    });
});
</script>
@endpush
