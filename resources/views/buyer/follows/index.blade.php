{{-- resources/views/buyer/follows/index.blade.php --}}
@extends('layouts.app') {{-- change to your buyer layout --}}
 
@section('title', 'Shops I Follow')
 
@section('content')
<div class="max-w-5xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Shops I Follow</h1>
 
    @if($follows->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <svg class="mx-auto w-12 h-12 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016 2.993 2.993 0 002.25-1.016 3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/>
            </svg>
            <p class="text-lg">You're not following any shops yet.</p>
            <a href="{{ route('shops.index') }}" class="mt-3 inline-block text-indigo-600 hover:underline">Browse Shops</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($follows as $follow)
                @php $seller = $follow->seller; $profile = $seller->sellerProfile; @endphp
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition">
                    <a href="{{ route('shops.show', $seller) }}" class="block p-5">
                        <div class="flex items-center gap-3 mb-4">
                            @if($profile?->shop_logo)
                                <img src="{{ asset('storage/' . $profile->shop_logo) }}"
                                     alt="{{ $profile->store_name }}"
                                     class="w-12 h-12 rounded-full object-cover border">
                            @else
                                <div class="w-12 h-12 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold text-lg">
                                    {{ strtoupper(substr($profile?->store_name ?? $seller->name, 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <p class="font-semibold text-gray-800">{{ $profile?->store_name ?? $seller->name }}</p>
                                <p class="text-xs text-gray-400">{{ $seller->products->count() }} product(s)</p>
                            </div>
                        </div>
 
                        {{-- Mini product preview --}}
                        @if($seller->products->isNotEmpty())
                            <div class="grid grid-cols-4 gap-1">
                                @foreach($seller->products->take(4) as $product)
                                    <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/placeholder.png') }}"
                                         alt="{{ $product->name }}"
                                         class="w-full aspect-square object-cover rounded">
                                @endforeach
                            </div>
                        @endif
                    </a>
 
                    <div class="px-5 pb-4">
                        @include('buyer.follows._follow_button', ['seller' => $seller])
                    </div>
                </div>
            @endforeach
        </div>
 
        <div class="mt-6">
            {{ $follows->links() }}
        </div>
    @endif
</div>
@endsection