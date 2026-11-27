<?php
 
namespace App\View\Composers;
 
use App\Models\CustomerProductList;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
 
class FavoriteStatusComposer
{
    public function compose(View $view): void
    {
        $customerId = Auth::guard('web')->id();
        $sessionId  = session()->getId();
 
        $favoriteProductIds = CustomerProductList::favorites()
            ->forOwner($customerId, $sessionId)
            ->pluck('product_id')
            ->toArray();
 
        $view->with('favoriteProductIds', $favoriteProductIds);
    }
}
 