{{-- resources/views/buyer/follows/_follow_button.blade.php --}}
{{-- Usage: @include('buyer.follows._follow_button', ['seller' => $sellerUser]) --}}
 
@auth('web')
    @if(!auth('web')->user()->is_seller && !auth('web')->user()->is_admin)
        @php
            $isFollowing = \App\Models\ShopFollow::where('user_id', auth('web')->id())
                ->where('seller_id', $seller->id)
                ->exists();
        @endphp
 
        <form action="{{ route('shops.follow', $seller) }}" method="POST" style="display:inline;">
            @csrf
            <button type="submit" class="action-btn {{ $isFollowing ? 'secondary-btn' : 'primary-btn' }}"
                style="display:inline-flex; align-items:center; gap:6px; font-size:0.85rem; padding:8px 16px;">
                @if($isFollowing)
                    <i class="fa-solid fa-heart"></i> Following
                @else
                    <i class="fa-regular fa-heart"></i> Follow Shop
                @endif
            </button>
        </form>
    @endif
@endauth