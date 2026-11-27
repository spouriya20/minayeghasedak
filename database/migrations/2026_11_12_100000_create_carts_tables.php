<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // سبد خرید: برای کاربر واردشده با customer_id، برای مهمان با یک توکن تصادفی (داخل session) شناخته می‌شود
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->unique()->constrained('customers')->cascadeOnDelete();
            $table->string('token', 64)->nullable()->unique();
            $table->timestamps();
        });

        // فقط شناسه‌ی محصول و تعداد ذخیره می‌شود؛ قیمت هرگز در سبد ذخیره نمی‌شود (همیشه از جدول محصولات خوانده می‌شود)
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
