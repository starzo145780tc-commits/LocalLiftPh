<?php
 
namespace App\Http\Controllers\Buyer;
 
use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
 
class VoucherController extends Controller
{
   
    public function apply(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'code'     => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);
 
        $buyer    = $request->user();
        $code     = strtoupper(trim($request->input('code')));
        $subtotal = (float) $request->input('subtotal');
 
        $voucher = Voucher::where('code', $code)->first();
 
        if (! $voucher || ! $voucher->isValid()) {
            return $this->fail('Invalid or expired voucher code.');
        }
 
        if ($voucher->usedByUser($buyer->id)) {
            return $this->fail('You have already used this voucher.');
        }
 
        if ($subtotal < (float) $voucher->minimum_order) {
            return $this->fail(
                'Minimum order of ₱' . number_format($voucher->minimum_order, 2) . ' required for this voucher.'
            );
        }
 
        $discount = $voucher->calculateDiscount($subtotal);
 
        // Store in session for the checkout page
        session([
            'voucher_code'     => $voucher->code,
            'voucher_id'       => $voucher->id,
            'voucher_discount' => $discount,
        ]);
 
        $label = $voucher->type === Voucher::TYPE_PERCENT
            ? $voucher->value . '% off'
            : '₱' . number_format($voucher->value, 2) . ' off';
 
        if ($request->expectsJson()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Voucher applied! ' . $label,
                'discount' => $discount,
                'label'    => $label,
            ]);
        }
 
        return back()->with('success', 'Voucher applied! ' . $label);
    }
 
   
    public function remove(Request $request): JsonResponse|RedirectResponse
    {
        session()->forget(['voucher_code', 'voucher_id', 'voucher_discount']);
 
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Voucher removed.']);
        }
 
        return back()->with('success', 'Voucher removed.');
    }
 
    
    private function fail(string $message): JsonResponse|RedirectResponse
    {
        if (request()->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }
 
        return back()->withErrors(['code' => $message]);
    }
}