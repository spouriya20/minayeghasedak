<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class ContactMessage extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'subject', 'message', 'read_at'];
 
    protected $casts = [
        'read_at' => 'datetime',
    ];
 
    /**
     * تعداد پیام‌های خوانده‌نشده (read_at خالی)؛ عددی که کنار منوی ادمین نشان داده می‌شود
     */
    public static function unreadCount(): int
    {
        return static::whereNull('read_at')->count();
    }
}
 