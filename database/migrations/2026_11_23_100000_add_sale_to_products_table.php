<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // قیمت پس از تخفیف (تومان). خالی = بدون تخفیف. قیمت اصلی همان ستون price می‌ماند.
            $table->unsignedBigInteger('sale_price')->nullable()->after('price');
            // پایان تخفیف، به وقت UTC (نمایش و ورودی در پنل به وقت ایران است). خالی = تا وقتی ادمین بردارد.
            $table->dateTime('sale_ends_at')->nullable()->after('sale_price');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sale_price', 'sale_ends_at']);
        });
    }
};
