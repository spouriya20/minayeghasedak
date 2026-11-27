<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
 
class Category extends Model
{
    use HasFactory;
 
    protected $fillable = ['parent_id', 'name', 'slug', 'image'];
 
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }
 
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
 
    public function products()
    {
        return $this->hasMany(Product::class);
    }
 
    /**
     * دسته‌های اصلی (سطح ۱): میناکاری، فیروزه‌کوبی
     */
    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }
 
    /**
     * زیردسته‌ها (سطح ۲): دسته‌هایی که محصول فقط به آن‌ها وصل می‌شود
     */
    public function scopeSubcategories($query)
    {
        return $query->whereNotNull('parent_id');
    }
 
    /**
     * نام کامل برای انتخاب در پنل ادمین، مثل «بشقاب (میناکاری)».
     * برای اینکه query اضافه نخورد، رابطه‌ی parent را با with('parent') بارگذاری کنید.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->parent
            ? $this->name . ' (' . $this->parent->name . ')'
            : $this->name;
    }
}
 