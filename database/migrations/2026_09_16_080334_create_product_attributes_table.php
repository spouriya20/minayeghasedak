<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
 
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
 
            // مثلاً "جنس بدنه" یا "قطر" - همون متنی که ادمین به‌عنوان اسم ویژگی وارد می‌کنه
            $table->string('label');
 
            // مثلاً "مس و برنج" یا "۲۵ سانتی‌متر"
            $table->string('value');
 
            // ترتیب نمایش (همون ترتیبی که ادمین ردیف‌ها رو وارد کرده)
            $table->integer('sort_order')->default(0);
 
            $table->timestamps();
        });
    }
 
    public function down(): void
    {
        Schema::dropIfExists('product_attributes');
    }
};
 