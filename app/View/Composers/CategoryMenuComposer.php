<?php

namespace App\View\Composers;

use App\Models\Category;
use Illuminate\View\View;

class CategoryMenuComposer
{
    public function compose(View $view): void
    {
        $menuCategories = Category::whereNull('parent_id')
            ->orderBy('id')
            ->with(['children' => function ($query) {
                $query->orderBy('id');
            }, 'children.children' => function ($query) {
                $query->orderBy('id');
            }])
            ->get();

        $view->with('menuCategories', $menuCategories);
    }
}