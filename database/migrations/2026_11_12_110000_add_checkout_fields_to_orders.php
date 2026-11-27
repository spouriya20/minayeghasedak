<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // شماره‌ی سفارشِ غیرقابل‌حدس (تصادفی). در آدرس‌ها به‌جای id استفاده می‌شود تا کسی با عوض‌کردن عدد، سفارش دیگران را نبیند
            $table->string('order_number', 20)->nullable()->unique();
            // شناسه‌ی یکتای تراکنش در زرین‌پال (Authority)
            $table->string('payment_authority', 64)->nullable()->unique();
            // شماره کارتِ ماسک‌شده‌ی پرداخت‌کننده (مثل 6037******1234) که زرین‌پال برمی‌گرداند
            $table->string('payment_card_pan', 32)->nullable();
            // تا این زمان موجودی برای این سفارش رزرو است
            $table->timestamp('expires_at')->nullable()->index();
            // اگر پر باشد یعنی موجودیِ این سفارش به انبار برگشته (سفارش لغو/منقضی شده)
            $table->timestamp('stock_released_at')->nullable();
            // زمان تأیید قوانین توسط مشتری (مدرک حقوقی)
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('ip_address', 45)->nullable();
        });

        // عکس لحظه‌ی خرید: اگر بعداً نام محصول عوض یا محصول حذف شد، فاکتور قدیمی درست بماند
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name')->nullable();
            $table->string('product_sku', 64)->nullable();
        });

        // دفتر رویدادهای سفارش (برای پیگیری اختلاف پرداخت و عیب‌یابی)
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('message')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'product_sku']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'order_number', 'payment_authority', 'payment_card_pan',
                'expires_at', 'stock_released_at', 'terms_accepted_at', 'ip_address',
            ]);
        });
    }
};
