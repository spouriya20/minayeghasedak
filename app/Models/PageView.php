<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class PageView extends Model
{
    use HasFactory;
 
    protected $fillable = [
        'product_id',
        'session_id',
        'visited_at',
    ];
 
    protected $casts = [
        'visited_at' => 'datetime',
    ];
 
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
 
    /**
     * بازدیدهایی که در N دقیقه‌ی اخیر ثبت شدن (برای "بازدیدکنندگان آنلاین الان")
     */
    public function scopeOnlineNow($query, int $minutes = 5)
    {
        return $query->where('visited_at', '>=', now()->subMinutes($minutes));
    }
}