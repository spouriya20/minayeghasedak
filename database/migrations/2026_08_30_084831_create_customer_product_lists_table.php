<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_product_lists', function (Blueprint $table) {
            $table->id();
 
            // یا مربوط به یک مشتری لاگین‌کرده‌ست، یا یک مهمان (بر اساس session)
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('session_id')->nullable();
 
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
 
            // 'favorite' یا 'compare'
            $table->enum('type', ['favorite', 'compare']);
 
            $table->timestamps();
 
            // جلوگیری از تکراری شدن آیتم برای مشتری لاگین‌کرده
            $table->unique(['customer_id', 'product_id', 'type'], 'unique_customer_product_type');
 
            // جلوگیری از تکراری شدن آیتم برای مهمان (بر اساس session)
            $table->unique(['session_id', 'product_id', 'type'], 'unique_session_product_type');
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('customer_product_lists');
    }
};