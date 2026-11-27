<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_product_picks', function (Blueprint $table) {
            $table->id();
 
            // 'newest', 'bestseller', یا 'special_offer'
            $table->string('section');
 
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
 
            // ترتیب نمایش (ساده: هر محصول جدید، آخر لیست اضافه می‌شه)
            $table->integer('sort_order')->default(0);
 
            $table->timestamps();
 
            $table->unique(['section', 'product_id']);
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('homepage_product_picks');
    }
};