<?php
 
namespace App\Http\Controllers;
 
use App\Models\BlogPost;
 
class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::published()->paginate(8);
 
        return view('blogs', [
            'posts' => $posts,
        ]);
    }
 
    public function show(string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();
 
        $latestPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->limit(3)
            ->get();
 
        return view('blog-detail', [
            'post'        => $post,
            'latestPosts' => $latestPosts,
        ]);
    }
}