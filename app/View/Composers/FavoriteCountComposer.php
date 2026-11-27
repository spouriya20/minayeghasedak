<?php

namespace App\View\Composers;

use App\Models\CustomerProductList;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FavoriteCountComposer
{
    public function compose(View $view): void
    {
        $customerId = Auth::guard('web')->id();
        $sessionId  = session()->getId();

        $favoriteCount = CustomerProductList::favorites()
            ->forOwner($customerId, $sessionId)
            ->count();

        $view->with('favoriteCount', $favoriteCount);
    }
}