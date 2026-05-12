{{-- resources/views/buyer/vouchers/_voucher_input.blade.php --}}
{{-- 
    Include this in your checkout blade view where the order summary is.
    Usage: @include('buyer.vouchers._voucher_input', ['subtotal' => $subtotal])
--}}
 
<div class="mt-4 border-t border-gray-100 pt-4" x-data="voucherWidget({{ $subtotal ?? 0 }})">
    <p class="text-sm font-semibold text-gray-700 mb-2">Voucher / Coupon</p>
 
    @if(session('voucher_code'))
        {{-- Voucher already applied --}}
        <div class="flex items-center justify-between bg-green-50 border border-green-200 rounded-lg px-4 py-3">
            <div>
                <span class="text-sm font-medium text-green-700">
                    ✓ {{ session('voucher_code') }} applied
                </span>
                <p class="text-xs text-green-600">
                    − ₱{{ number_format(session('voucher_discount', 0), 2) }} discount
                </p>
            </div>
            <form action="{{ route('voucher.remove') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs text-red-500 hover:underline">Remove</button>
            </form>
        </div>
    @else
        {{-- Voucher input --}}
        <form action="{{ route('voucher.apply') }}" method="POST" class="flex gap-2">
            @csrf
            <input type="hidden" name="subtotal" value="{{ $subtotal ?? 0 }}">
            <input type="text"
                   name="code"
                   placeholder="Enter voucher code"
                   value="{{ old('code') }}"
                   class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 uppercase"
                   maxlength="50">
            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-4 py-2 rounded-lg transition">
                Apply
            </button>
        </form>
 
        @error('code')
            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
        @enderror
    @endif
</div>