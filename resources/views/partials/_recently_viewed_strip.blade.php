@auth('web')
    @if(!auth('web')->user()->is_seller && !auth('web')->user()->is_admin)
        @php
            $recentlyViewed = \App\Models\RecentlyViewedProduct::where('user_id', auth('web')->id())
                ->with(['product' => fn($q) => $q->visibleToBuyers()->withRatings()->with('user.sellerProfile')])
                ->orderByDesc('viewed_at')
                ->limit(10)
                ->get()
                ->pluck('product')
                ->filter();
        @endphp

        @if($recentlyViewed->isNotEmpty())
            <section class="py-6">
                <div class="max-w-7xl mx-auto px-4">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-gray-800">Recently Viewed</h2>
                        <a href="{{ route('buyer.recently-viewed') }}"
                           class="text-sm text-indigo-600 hover:underline">See all</a>
                    </div>

                    <div class="flex gap-4 overflow-x-auto pb-2">
                        @foreach($recentlyViewed as $product)
                            <a href="{{ route('products.show', $product) }}"
                               class="flex-none w-40 bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md transition overflow-hidden group">
                                <div class="aspect-square overflow-hidden">
                                    <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('assets/images/default-product.png') }}"
                                         alt="{{ $product->name }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                </div>
                                <div class="p-2">
                                    <p class="text-xs font-medium text-gray-800 truncate">{{ $product->name }}</p>
                                    <div class="mt-1">
                                        @include('partials._product_price', ['product' => $product])
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endif
@endauth