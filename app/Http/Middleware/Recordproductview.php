<?php
 
namespace App\Http\Middleware;
 
use App\Models\RecentlyViewedProduct;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
 

class RecordProductView
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
 
        
        if (
            $request->isMethod('GET')
            && auth('web')->check()
            && ! auth('web')->user()->is_seller
            && ! auth('web')->user()->is_admin
            && $response->isSuccessful()
        ) {
            $product = $request->route('product');
 
            if ($product) {
                $productId = $product instanceof \App\Models\Product
                    ? $product->getKey()
                    : (int) $product;
 
                if ($productId) {
                    $userId = auth('web')->id();
 
                    $existing = RecentlyViewedProduct::where('user_id', $userId)
                        ->where('product_id', $productId)
                        ->first();
 
                    if ($existing) {
                        $existing->viewed_at = now();
                        $existing->save();
                    } else {
                        RecentlyViewedProduct::create([
                            'user_id'    => $userId,
                            'product_id' => $productId,
                            'viewed_at'  => now(),
                        ]);
                    }
                }
            }
        }
 
        return $response;
    }
}