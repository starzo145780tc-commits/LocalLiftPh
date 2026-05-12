<?php
 
namespace App\Http\Controllers\Buyer;
 
use App\Http\Controllers\Controller;
use App\Models\RecentlyViewedProduct;
use Illuminate\Http\Request;
 
class RecentlyViewedController extends Controller
{
    /**
     * Display the buyer's recently viewed products.
     * Route: GET /recently-viewed
     */
    public function index(Request $request)
    {
        $products = RecentlyViewedProduct::where('user_id', $request->user()->id)
            ->with([
                'product' => fn ($q) => $q->visibleToBuyers()
                    ->withRatings()
                    ->with('category', 'user.sellerProfile'),
            ])
            ->orderByDesc('viewed_at')
            ->limit(30)
            ->get()
            ->pluck('product')
            ->filter(); // remove nulls (product deleted/hidden)
 
        return view('buyer.recently-viewed.index', compact('products'));
    }
}