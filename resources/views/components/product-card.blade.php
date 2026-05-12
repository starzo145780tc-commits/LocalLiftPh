@props([
    'product',
    'href' => null,
    'subtitle' => null,
    'fallbackImage' => null,
    'cardClass' => '',
]) 
 
@php
    $resolvedHref = $href ?: route('products.show', $product->id);
    $resolvedSubtitle = $subtitle ?? ($product->user->sellerProfile?->store_name ?? 'LocalLift Seller');
    $resolvedFallbackImage = $fallbackImage ?: asset('assets/images/default-product.png');
    $resolvedImage = $product->image ? asset('storage/' . $product->image) : $resolvedFallbackImage;
    $averageRating = round((float) ($product->reviews_avg_rating ?? 0), 1);
@endphp
 
<a href="{{ $resolvedHref }}" class="market-product-card product-card-link skeleton-shell is-loading {{ $cardClass }}" data-skeleton-item data-skeleton-kind="product-card">
    <div class="market-product-card__image skeleton skeleton-image">
        @if($product->hasDiscount())
            <span style="position:absolute; top:8px; left:8px; background:#ef4444; color:#fff; font-size:0.7rem; font-weight:700; padding:2px 7px; border-radius:6px; z-index:1;">
                -{{ $product->discountPercent() }}%
            </span>
        @endif
        <img src="{{ $resolvedImage }}" alt="{{ $product->name }}">
    </div>
    <div class="market-product-card__body">
        <span class="market-product-card__badge skeleton skeleton-text">{{ $product->category?->name ?? 'Uncategorized' }}</span>
        <h4 class="market-product-card__title skeleton skeleton-text" title="{{ $product->name }}">{{ $product->name }}</h4>
 
        <div class="ratings skeleton skeleton-text">
            <div class="review-stars-display" aria-label="Average rating: {{ $averageRating }} out of 5">
                @for($star = 1; $star <= 5; $star++)
                    <i class="fa-{{ $averageRating >= $star ? 'solid' : 'regular' }} fa-star"></i>
                @endfor
            </div>
            <div class="review-summary-chip">
                <strong>{{ $averageRating > 0 ? number_format($averageRating, 1) : '0.0' }}</strong>
            </div>
        </div>
 
        @if(filled($resolvedSubtitle))
            <p class="market-product-card__subtitle skeleton skeleton-text"><i class="fa-solid fa-store"></i>&nbsp;{{ $resolvedSubtitle }}</p>
        @endif
 
        @isset($meta)
            <div class="market-product-card__meta skeleton skeleton-text">{{ $meta }}</div>
        @endisset
 
        {{-- Price with discount support --}}
        @if($product->hasDiscount())
            <div class="market-product-card__price skeleton skeleton-text">
                &#8369; {{ number_format($product->effectivePrice(), 2) }}
                <span style="text-decoration:line-through; opacity:0.5; font-size:0.8em; margin-left:4px;">
                    &#8369; {{ number_format($product->price, 2) }}
                </span>
            </div>
        @else
            <div class="market-product-card__price skeleton skeleton-text">&#8369; {{ number_format($product->price, 2) }}</div>
        @endif
    </div>
</a>