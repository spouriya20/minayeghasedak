<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            // سقف مبلغ تخفیف برای کدهای درصدی (مثلاً ۲۰٪ تا حداکثر ۵۰۰٬۰۰۰ تومان)
            $table->unsignedBigInteger('max_discount_amount')->nullable();
            // توضیح داخلی برای ادمین (مشتری نمی‌بیند)
            $table->string('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['max_discount_amount', 'description']);
        });
    }
};
