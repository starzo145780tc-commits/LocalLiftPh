<?php
 
namespace App\Http\Controllers;
 
use App\Models\Category;
use App\Models\ShopFollow;
use App\Models\User;
use Illuminate\Http\Request;
 
class ShopController extends Controller
{
    public function index(Request $request)
    {
        $categorySlug = trim((string) $request->get('category'));
        $sort = $request->get('sort', 'newest');
 
        $categories = Category::withCount([
            'products' => function ($query) {
                $query->visibleToBuyers();
            },
        ])
            ->whereHas('products', function ($query) {
                $query->visibleToBuyers();
            })
            ->orderBy('name')
            ->get();
 
        $shopsQuery = User::with(['sellerProfile'])
            ->withCount([
                'products' => function ($query) {
                    $query->visibleToBuyers();
                }
            ])
            ->where('is_seller', 1)
            ->whereHas('sellerProfile', function ($query) {
                $query->where('application_status', \App\Models\Seller::STATUS_APPROVED)
                    ->whereNull('suspended_at')
                    ->where(function ($statusQuery) {
                        $statusQuery
                            ->where('shop_status', \App\Models\Seller::SHOP_STATUS_OPEN)
                            ->orWhereNull('shop_status')
                            ->orWhere(function ($temporaryQuery) {
                                $temporaryQuery
                                    ->whereIn('shop_status', ['paused', \App\Models\Seller::SHOP_STATUS_TEMPORARILY_CLOSED])
                                    ->whereDate('shop_status_until', '<', now()->toDateString());
                            });
                    });
            })
            ->whereHas('products', function ($query) use ($categorySlug) {
                $query->visibleToBuyers()
                    ->when($categorySlug, function ($categoryQuery) use ($categorySlug) {
                        $categoryQuery->whereHas('category', function ($nestedCategoryQuery) use ($categorySlug) {
                            $nestedCategoryQuery->where('slug', $categorySlug);
                        });
                    });
            });
 
        $shops = match ($sort) {
            'most_products' => $shopsQuery->orderByDesc('products_count')->get(),
            'name_asc'      => $shopsQuery->orderBy('name')->get(),
            'name_desc'     => $shopsQuery->orderByDesc('name')->get(),
            default         => $shopsQuery->latest()->get(),
        };
 
        return view('shops.index', compact('shops', 'categories', 'categorySlug', 'sort'));
    }
 
    public function show(User $user)
    {
        if (! $user->isSeller()
            || $user->sellerProfile?->application_status !== \App\Models\Seller::STATUS_APPROVED
            || $user->sellerProfile?->suspended_at
            || ! $user->sellerProfile?->isVisibleToBuyers()) {
            abort(404);
        }
 
        $products = $user->products()
            ->with('category')
            ->withRatings()
            ->visibleToBuyers()
            ->latest()
            ->get();
 
        $followerCount = ShopFollow::where('seller_id', $user->id)->count();
 
        return view('shops.show', compact('user', 'products', 'followerCount'));
    }
}