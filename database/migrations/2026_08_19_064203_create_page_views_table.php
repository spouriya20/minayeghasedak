<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
 
            // اگر بازدید مربوط به یک محصول خاص باشه پر می‌شه، وگرنه null (بازدید کلی سایت)
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
 
            // شناسه‌ی session کاربر - برای جلوگیری از ثبت بازدید تکراری و تشخیص "آنلاین الان"
            $table->string('session_id');
 
            // زمان دقیق بازدید
            $table->timestamp('visited_at');
 
            $table->timestamps();
 
            // ایندکس‌ها برای کوئری‌های پرتکرار داشبورد (بازدید امروز، آنلاین الان، بازدید هر محصول)
            $table->index('visited_at');
            $table->index(['session_id', 'visited_at']);
            $table->index(['product_id', 'visited_at']);
        });
    }
 
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};