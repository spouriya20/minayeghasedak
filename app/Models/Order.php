<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\Payments\PaymentManager;
use App\Support\ShopSettings;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'coupon_id', 'status', 'total_price', 'discount_amount', 'shipping_cost',
        'shipping_name', 'shipping_province', 'shipping_city', 'shipping_address', 'shipping_postal_code', 'shipping_phone',
        'payment_gateway', 'payment_status', 'paid_at', 'transaction_id', 'tracking_code',
        // فیلدهای سیستم پرداخت
        'order_number', 'payment_authority', 'payment_card_pan',
        'expires_at', 'stock_released_at', 'terms_accepted_at', 'ip_address',
        'invoice_token', 'shipping_method', 'shipping_postpaid',
    ];

    protected $casts = [
        'shipping_postpaid' => 'boolean',
        'paid_at'           => 'datetime',
        'expires_at'        => 'datetime',
        'stock_released_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class);
    }

    /** شماره‌ی سفارش برای نمایش به مشتری: پیشوند (از تنظیمات تسویه‌حساب) + عدد، مثل MQ-12345678 */
    public function getDisplayNumberAttribute(): string
    {
        return ShopSettings::orderPrefix() . ($this->order_number ?: $this->id);
    }

    /** نام فارسی روش پرداخت (پرداخت آنلاین / اسنپ‌پی / ترب‌پی) */
    public function getPaymentMethodLabelAttribute(): string
    {
        return PaymentManager::label($this->payment_gateway);
    }

    /** نام فارسی روش ارسال */
    public function getShippingMethodLabelAttribute(): string
    {
        return ShopSettings::methodLabel($this->shipping_method);
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->payment_status === 'paid';
    }

    /**
     * لینک کوتاه و بدون‌نیاز-به-ورود فاکتور (مثلاً برای پیامک). توکن تصادفی ۲۴ کاراکتری، اولین بار ساخته می‌شود.
     * فقط برای سفارش پرداخت‌شده کار می‌کند.
     */
    public function publicInvoiceUrl(): string
    {
        if (! $this->invoice_token) {
            $this->forceFill(['invoice_token' => Str::random(24)])->save();
        }

        return route('invoice.public', $this->invoice_token);
    }
}