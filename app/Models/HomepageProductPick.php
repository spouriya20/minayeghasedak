<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class HomepageProductPick extends Model
{
    use HasFactory;
 
    protected $fillable = [
        'section',
        'product_id',
        'sort_order',
    ];
 
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
 
    public function scopeForSection($query, string $section)
    {
        return $query->where('section', $section)->orderBy('sort_order');
    }
}