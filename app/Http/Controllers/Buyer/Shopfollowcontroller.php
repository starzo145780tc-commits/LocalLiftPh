<?php
 
namespace App\Http\Controllers\Buyer;
 
use App\Http\Controllers\Controller;
use App\Models\ShopFollow;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
 
class ShopFollowController extends Controller
{
    
    public function toggle(Request $request, User $user): RedirectResponse
    {
        
        $buyer = $request->user();
 
    
        if ($buyer->id === $user->id) {
            return back()->with('error', 'You cannot follow your own shop.');
        }
 
        
        $seller = $user->sellerProfile;
        if (! $seller || $seller->application_status !== 'approved') {
            return back()->with('error', 'This shop is not available.');
        }
 
        $existing = ShopFollow::where('user_id', $buyer->id)
            ->where('seller_id', $user->id)
            ->first();
 
        if ($existing) {
            $existing->delete();
            $message = 'You have unfollowed ' . ($seller->store_name ?? $user->name) . '.';
        } else {
            ShopFollow::create([
                'user_id'   => $buyer->id,
                'seller_id' => $user->id,
            ]);
            $message = 'You are now following ' . ($seller->store_name ?? $user->name) . '!';
        }
 
        return back()->with('success', $message);
    }
 
   
    public function index(Request $request)
    {
        $follows = ShopFollow::where('user_id', $request->user()->id)
            ->with([
                'seller.sellerProfile',
                'seller.products' => fn ($q) => $q->visibleToBuyers()->latest()->limit(4),
            ])
            ->latest()
            ->paginate(12);
 
        return view('buyer.follows.index', compact('follows'));
    }
}