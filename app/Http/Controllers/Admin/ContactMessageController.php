<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
 
class ContactMessageController extends Controller
{
    public function index()
    {
        $messages = ContactMessage::latest()->paginate(15);
 
        // پیام‌های «جدید» همین صفحه: آن‌هایی که تا این لحظه خوانده نشده بودند.
        // شناسه‌شان را نگه می‌داریم تا در همین بازدید با نشان «جدید» دیده شوند،
        // و بعد خوانده‌شده علامت می‌خورند تا عدد کنار منو پاک شود.
        $newIds = $messages->getCollection()
            ->whereNull('read_at')
            ->pluck('id')
            ->all();
 
        // فقط پیام‌هایی که الان روی صفحه دیده می‌شوند خوانده‌شده می‌شوند؛
        // اگر پیام جدیدِ بیشتری از یک صفحه باشد، بقیه تا دیده شدن در شمارنده می‌مانند.
        if ($newIds) {
            ContactMessage::whereIn('id', $newIds)->update(['read_at' => now()]);
        }
 
        return view('admin.apps.app-ecommerce-contact-messages', [
            'messages' => $messages,
            'newIds'   => $newIds,
        ]);
    }
 
    public function destroy(ContactMessage $message)
    {
        $message->delete();
 
        return back()->with('success', 'پیام حذف شد.');
    }
}
 