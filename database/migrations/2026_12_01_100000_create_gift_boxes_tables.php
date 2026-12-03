<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // کاتالوگ باکس‌های هدیه: هر باکس یک بار تعریف می‌شود و به هر تعداد محصول وصل می‌شود
        Schema::create('gift_boxes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->unsignedBigInteger('price')->default(0);      // تومان؛ روی قیمت هر عدد محصول اضافه می‌شود
            $table->unsignedBigInteger('cost_price')->default(0); // قیمت تمام‌شده‌ی باکس برای محاسبه‌ی سود (اختیاری)
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // چند عکس برای هر باکس (مرتب‌شده با sort_order)
        Schema::create('gift_box_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_box_id')->constrained('gift_boxes')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('thumb_path', 255)->nullable(); // نسخه‌ی کوچک (مربع) برای انتخابگر و لیست ادمین
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // کدام باکس برای کدام محصول در دسترس است (+ قیمت اختصاصی اختیاری برای همان محصول)
        Schema::create('gift_box_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_box_id')->constrained('gift_boxes')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedBigInteger('price_override')->nullable();
            $table->timestamps();

            $table->unique(['gift_box_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_box_product');
        Schema::dropIfExists('gift_box_images');
        Schema::dropIfExists('gift_boxes');
    }
};
