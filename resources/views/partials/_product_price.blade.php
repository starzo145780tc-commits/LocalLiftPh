@if($product->hasDiscount())
    <div class="flex items-baseline gap-2 flex-wrap">
        <span class="text-indigo-600 font-bold text-base">
            ₱{{ number_format($product->effectivePrice(), 2) }}
        </span>
        <span class="text-gray-400 line-through text-sm">
            ₱{{ number_format($product->price, 2) }}
        </span>
        <span class="bg-red-100 text-red-600 text-xs font-semibold px-1.5 py-0.5 rounded">
            -{{ $product->discountPercent() }}%
        </span>
    </div>
@else
    <span class="text-indigo-600 font-bold text-base">
        ₱{{ number_format($product->price, 2) }}
    </span>
@endif