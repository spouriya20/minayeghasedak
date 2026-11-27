<?php
 
namespace App\View\Composers;
 
use App\Models\BlogPost;
use Illuminate\View\View;
 
class HomeBlogComposer
{
    public function compose(View $view): void
    {
        $latestBlogPosts = BlogPost::published()->limit(4)->get();
 
        $view->with('latestBlogPosts', $latestBlogPosts);
    }
}
 