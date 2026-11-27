<?php
 
namespace App\Providers;
 
use App\Models\ContactMessage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
 
class AdminMenuServiceProvider extends ServiceProvider
{
  /**
   * Register services.
   */
  public function register(): void
  {
    //
  }
 
  /**
   * Bootstrap services.
   *
   * Simplified from the original template's MenuServiceProvider: we only ever
   * use the vertical sidebar layout in this project, so we don't bother
   * loading horizontalMenu.json at all (one less file to maintain).
   */
  public function boot(): void
  {
    $verticalMenuJson = file_get_contents(base_path('resources/menu/adminVerticalMenu.json'));
    $verticalMenuData = json_decode($verticalMenuJson);
 
    // Share menuData to all views, same shape the theme's blade files expect
    // ([0] = vertical menu data). Index [1] (horizontal) is left null since
    // it's never used.
    View::share('menuData', [$verticalMenuData, null]);
 
    // عدد پیام‌های تماسِ خوانده‌نشده کنار منو (روی «فروشگاه» و «پیام‌های تماس»).
    // عمداً داخل composer است و نه مستقیم توی boot():
    //   - فقط وقتی لایه‌ی ادمین رسم می‌شود یک query می‌زند، نه روی هر صفحه‌ی سایت
    //   - boot() توی دستورهای artisan (مثل migrate) هم اجرا می‌شود و جدول هنوز ممکن است نباشد
    // آیتم‌های منو شیء هستند، پس تغییرشان همان‌جا روی داده‌ی اشتراکی اثر می‌گذارد.
    View::composer('admin.layouts.layoutMaster', function () use ($verticalMenuData) {
      try {
        $unread = ContactMessage::unreadCount();
      } catch (\Throwable $e) {
        // جدول هنوز ساخته نشده (migrate نشده)؛ منو نباید به‌خاطر یک عدد خراب شود
        $unread = 0;
      }
 
      $badge = $unread > 0
        ? ['danger', $unread > 99 ? '99+' : (string) $unread]
        : null;
 
      foreach (['admin.ecommerce', 'admin.ecommerce.contact.messages'] as $slug) {
        $this->setBadge($verticalMenuData->menu, $slug, $badge);
      }
    });
  }
 
  /**
   * نشان (badge) را روی آیتم منو با این slug می‌گذارد؛ $badge خالی باشد، نشان را برمی‌دارد.
   * قالب منو نشان را به شکل ['رنگ', 'متن'] می‌خواند.
   */
  private function setBadge(array $items, string $slug, ?array $badge): void
  {
    foreach ($items as $item) {
      if (isset($item->slug) && $item->slug === $slug) {
        if ($badge) {
          $item->badge = $badge;
        } else {
          unset($item->badge);
        }
      }
 
      if (isset($item->submenu)) {
        $this->setBadge($item->submenu, $slug, $badge);
      }
    }
  }
}
 