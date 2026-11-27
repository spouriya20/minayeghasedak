<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class CustomerProductList extends Model
{
    use HasFactory;
 
    protected $fillable = [
        'customer_id',
        'session_id',
        'product_id',
        'type',
    ];
 
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
 
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
 
    public function scopeFavorites($query)
    {
        return $query->where('type', 'favorite');
    }
 
    public function scopeCompares($query)
    {
        return $query->where('type', 'compare');
    }
 
    /**
     * محدود کردن کوئری به مالک فعلی: یا مشتری لاگین‌کرده، یا مهمان بر اساس session.
     */
    public function scopeForOwner($query, ?int $customerId, ?string $sessionId)
    {
        if ($customerId) {
            return $query->where('customer_id', $customerId);
        }
 
        return $query->where('session_id', $sessionId)->whereNull('customer_id');
    }
}