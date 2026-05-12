{{-- resources/views/buyer/recently-viewed/index.blade.php --}}
@extends('layouts.app') {{-- change to your buyer layout --}}
 
@section('title', 'Recently Viewed')
 
@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Recently Viewed</h1>
 
    @if($products->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <svg class="mx-auto w-12 h-12 mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <p class="text-lg">No recently viewed products yet.</p>
            <a href="{{ route('products.index') }}" class="mt-3 inline-block text-indigo-600 hover:underline">Start Browsing</a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            @foreach($products as $product)
                <a href="{{ route('products.show', $product) }}"
                   class="bg-white rounded-xl border border-gray-100 shadow-sm hover:shadow-md transition overflow-hidden group">
                    <div class="aspect-square overflow-hidden">
                        <img src="{{ $product->image ? asset('storage/' . $product->image) : asset('images/placeholder.png') }}"
                             alt="{{ $product->name }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    </div>
                    <div class="p-3">
                        <p class="text-sm font-medium text-gray-800 truncate">{{ $product->name }}</p>
                        <p class="text-sm text-indigo-600 font-semibold mt-0.5">₱{{ number_format($product->price, 2) }}</p>
 
                        @if($product->reviews_count > 0)
                            <div class="flex items-center gap-1 mt-1">
                                <svg class="w-3.5 h-3.5 text-yellow-400 fill-current" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span class="text-xs text-gray-500">
                                    {{ number_format($product->reviews_avg_rating, 1) }}
                                    ({{ $product->reviews_count }})
                                </span>
                            </div>
                        @endif
 
                        <p class="text-xs text-gray-400 mt-1 truncate">
                            {{ $product->user->sellerProfile?->store_name ?? $product->user->name }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection