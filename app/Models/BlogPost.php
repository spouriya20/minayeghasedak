<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
 
class BlogPost extends Model
{
    use HasFactory;
 
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'image',
        'category',
        'is_published',
        'published_at',
    ];
 
    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];
 
    /**
     * فقط پست‌هایی که منتشر شدن و تاریخ انتشارشون رسیده رو برمی‌گردونه
     */
    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at');
    }
 
    /**
     * زمان تقریبی مطالعه (دقیقه) - بر اساس تعداد کلمات محتوا، سرعت خواندن ~200 کلمه در دقیقه
     */
    public function getReadingTimeAttribute(): int
    {
        $plainText = strip_tags($this->content ?? '');
        $wordCount = str_word_count($plainText) ?: count(preg_split('/\s+/u', trim($plainText)) ?: []);
 
        return max(1, (int) ceil($wordCount / 200));
    }
}