<?php
 
namespace App\Providers;
 
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\View\Composers\CategoryMenuComposer;
 
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }
 
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', CategoryMenuComposer::class);
        View::composer('layouts.app', \App\View\Composers\StoreSettingsComposer::class);
        View::composer('layouts.app', \App\View\Composers\FavoriteCountComposer::class);
 
        // فقط توی صفحات فروشگاه و جزئیات محصول لازمه بدونیم کدوم محصولات از قبل علاقه‌مندی شدن
        View::composer(['shop', 'product-detail'], \App\View\Composers\FavoriteStatusComposer::class);
 
        // فقط توی صفحه اصلی، آخرین مقالات بلاگ رو نیاز داریم
        View::composer('index', \App\View\Composers\HomeBlogComposer::class);
    }
}
 