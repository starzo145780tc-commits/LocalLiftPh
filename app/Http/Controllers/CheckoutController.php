<?php
 
namespace App\Http\Controllers;
 
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
 
class CheckoutController extends Controller
{
    protected function containsOwnedProducts($cartItems): bool
    {
        return $cartItems->contains(function ($item) {
            return (int) ($item->product->user_id ?? 0) === (int) Auth::id();
        });
    }
 
    protected function unavailableProducts($cartItems)
    {
        return $cartItems->filter(function ($item) {
            $product = $item->product;
 
            return !$product
                || $product->status !== \App\Models\Product::STATUS_APPROVED
                || !$product->is_active
                || $product->user?->sellerProfile?->application_status !== \App\Models\Seller::STATUS_APPROVED
                || (int) $product->stock < (int) $item->quantity;
        });
    }
 
    protected function calculateCartTotals($cartItems): array
    {
        $subtotal = 0;
        $shippingFee = 0;
 
        foreach ($cartItems as $item) {
            $price = $item->product->effectivePrice();
            $itemShipping = (float) ($item->product->shipping_fee ?? 0);
            $quantity = (int) $item->quantity;
 
            $subtotal += $price * $quantity;
            $shippingFee += $itemShipping * $quantity;
        }
 
        return [
            'subtotal'    => $subtotal,
            'shippingFee' => $shippingFee,
            'total'       => $subtotal + $shippingFee,
        ];
    }
 
    protected function groupedCartItemsBySeller(Collection $cartItems): Collection
    {
        return $cartItems
            ->filter(fn($item) => $item->product && $item->product->user_id)
            ->groupBy(fn($item) => (int) $item->product->user_id)
            ->sortKeys();
    }
 
    public function index(Request $request)
    {
        $validated = $request->validate([
            'selected_cart_items'   => ['nullable', 'array'],
            'selected_cart_items.*' => ['integer'],
        ]);
 
        $selectedCartItemIds = collect($validated['selected_cart_items'] ?? [])
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();
 
        $cartQuery = Cart::with(['product.user.sellerProfile'])
            ->where('user_id', Auth::id())
            ->when($selectedCartItemIds->isNotEmpty(), function ($query) use ($selectedCartItemIds) {
                $query->whereIn('id', $selectedCartItemIds);
            });
 
        $cartItems = $cartQuery->get();
 
        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Select at least one cart item before checkout.')
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        if ($this->containsOwnedProducts($cartItems)) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'You cannot checkout your own products.')
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        $totals              = $this->calculateCartTotals($cartItems);
        $groupedCartItems    = $this->groupedCartItemsBySeller($cartItems);
        $selectedCartItemIds = $cartItems->pluck('id')->values();
 
        $defaultAddress = Auth::user()->addresses()
            ->where('is_default', 1)
            ->first();
 
        // Voucher from session
        $voucherCode     = session('voucher_code');
        $voucherDiscount = (float) session('voucher_discount', 0);
 
        // Re-validate session voucher against current subtotal
        if ($voucherCode) {
            $voucher = Voucher::where('code', $voucherCode)->first();
            if (! $voucher || ! $voucher->isValid() || $voucher->usedByUser(Auth::id())) {
                session()->forget(['voucher_code', 'voucher_id', 'voucher_discount']);
                $voucherCode     = null;
                $voucherDiscount = 0;
            } else {
                $voucherDiscount = $voucher->calculateDiscount($totals['subtotal']);
            }
        }
 
        $total = max(0, $totals['subtotal'] + $totals['shippingFee'] - $voucherDiscount);
 
        return view('checkout.index', [
            'cartItems'           => $cartItems,
            'groupedCartItems'    => $groupedCartItems,
            'subtotal'            => $totals['subtotal'],
            'shippingFee'         => $totals['shippingFee'],
            'total'               => $total,
            'defaultAddress'      => $defaultAddress,
            'selectedCartItemIds' => $selectedCartItemIds,
            'voucherCode'         => $voucherCode,
            'voucherDiscount'     => $voucherDiscount,
        ]);
    }
 
    public function store(Request $request)
    {
        $validated = $request->validate([
            'selected_cart_items'   => ['nullable', 'array'],
            'selected_cart_items.*' => ['integer'],
        ]);
 
        $selectedCartItemIds = collect($validated['selected_cart_items'] ?? [])
            ->map(fn($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();
 
        $cartItems = Cart::with('product.user')
            ->where('user_id', Auth::id())
            ->when($selectedCartItemIds->isNotEmpty(), function ($query) use ($selectedCartItemIds) {
                $query->whereIn('id', $selectedCartItemIds);
            })
            ->get();
 
        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Select at least one cart item to place an order.')
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        if ($this->containsOwnedProducts($cartItems)) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'You cannot order your own products.')
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        if ($this->unavailableProducts($cartItems)->isNotEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'One or more selected products are no longer available in the requested quantity.')
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        // ── Voucher resolution (server-side re-validation) ────────
        $voucherId       = session('voucher_id');
        $voucherDiscount = 0.0;
        $voucher         = null;
 
        if ($voucherId) {
            $voucher = Voucher::find($voucherId);
 
            if ($voucher && $voucher->isValid() && ! $voucher->usedByUser(Auth::id())) {
                $totalsForVoucher = $this->calculateCartTotals($cartItems);
                $voucherDiscount  = $voucher->calculateDiscount($totalsForVoucher['subtotal']);
            } else {
                // Voucher became invalid — ignore silently
                $voucherId = null;
                $voucher   = null;
                session()->forget(['voucher_code', 'voucher_id', 'voucher_discount']);
            }
        }
        // ──────────────────────────────────────────────────────────
 
        $groupedCartItems = $this->groupedCartItemsBySeller($cartItems);
        $checkoutGroup    = (string) Str::uuid();
        $createdOrders    = collect();
 
        // Spread discount evenly across orders (proportional by subtotal)
        $overallTotals      = $this->calculateCartTotals($cartItems);
        $overallSubtotal    = $overallTotals['subtotal'];
        $remainingDiscount  = $voucherDiscount;
 
        try {
            DB::transaction(function () use (
                $cartItems,
                $groupedCartItems,
                $checkoutGroup,
                &$createdOrders,
                $overallSubtotal,
                &$remainingDiscount,
                $voucherDiscount
            ) {
                $lockedProducts = Product::query()
                    ->with('user.sellerProfile')
                    ->whereIn('id', $cartItems->pluck('product_id')->filter()->unique()->values())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
 
                $sellerGroups = $groupedCartItems->values();
                $lastIndex    = $sellerGroups->count() - 1;
 
                foreach ($sellerGroups as $index => $sellerCartItems) {
                    $totals = $this->calculateCartTotals($sellerCartItems);
 
                    // Apportion discount proportionally per seller order
                    if ($overallSubtotal > 0 && $voucherDiscount > 0) {
                        if ($index === $lastIndex) {
                            $orderDiscount = $remainingDiscount;
                        } else {
                            $orderDiscount    = round(($totals['subtotal'] / $overallSubtotal) * $voucherDiscount, 2);
                            $remainingDiscount -= $orderDiscount;
                        }
                    } else {
                        $orderDiscount = 0;
                    }
 
                    $orderTotal = max(0, $totals['subtotal'] + $totals['shippingFee'] - $orderDiscount);
 
                    $order = Order::create([
                        'user_id'               => Auth::id(),
                        'seller_id'             => (int) $sellerCartItems->first()->product->user_id,
                        'checkout_group'        => $checkoutGroup,
                        'shipping_fee'          => $totals['shippingFee'],
                        'total_price'           => $orderTotal,
                        'status'                => Order::STATUS_PENDING,
                        'shipping_status'       => Order::SHIPPING_PENDING,
                        'payment_method'        => Order::PAYMENT_METHOD_COD,
                        'payment_status'        => Order::PAYMENT_PENDING,
                        'seller_earning_status' => Order::EARNING_PENDING,
                    ]);
 
                    foreach ($sellerCartItems as $item) {
                        $product = $lockedProducts->get($item->product_id);
 
                        if (
                            ! $product
                            || $product->status !== Product::STATUS_APPROVED
                            || ! $product->is_active
                            || $product->user?->sellerProfile?->application_status !== Seller::STATUS_APPROVED
                            || (int) $product->stock < (int) $item->quantity
                        ) {
                            throw new \RuntimeException('One or more selected products are no longer available in the requested quantity.');
                        }
 
                        $order->items()->create([
                            'product_id'   => $product->id,
                            'quantity'     => $item->quantity,
                            'price'        => $product->effectivePrice(),
                            'shipping_fee' => $product->shipping_fee ?? 0,
                        ]);
 
                        $product->decrement('stock', (int) $item->quantity);
                    }
 
                    $createdOrders->push($order);
                }
 
                Cart::query()
                    ->where('user_id', Auth::id())
                    ->whereIn('id', $cartItems->pluck('id'))
                    ->delete();
            });
 
            // Record voucher usage after successful transaction
            if ($voucherId && $voucherDiscount > 0) {
                $primaryOrder = $createdOrders->sortBy('id')->first();
 
                VoucherUsage::create([
                    'voucher_id'       => $voucherId,
                    'user_id'          => Auth::id(),
                    'order_id'         => $primaryOrder->id,
                    'discount_applied' => $voucherDiscount,
                ]);
 
                Voucher::where('id', $voucherId)->increment('used_count');
 
                session()->forget(['voucher_code', 'voucher_id', 'voucher_discount']);
            }
 
        } catch (\RuntimeException $exception) {
            return redirect()
                ->route('cart.index')
                ->with('error', $exception->getMessage())
                ->with('selected_cart_item_ids', $selectedCartItemIds->all());
        }
 
        $primaryOrder = $createdOrders->sortBy('id')->first();
 
        return redirect()
            ->route('buyer.orders.show', $primaryOrder)
            ->with('success', 'Order placed successfully!');
    }
}