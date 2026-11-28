<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            // قیمت واحد قبل از تخفیف در لحظه‌ی خرید (فقط وقتی محصول تخفیف داشته)؛ برای نمایش «سود شما از این خرید» در فاکتور.
            // برای سفارش‌های قدیمی خالی می‌ماند و در فاکتورشان سودی از تخفیف محصول نشان داده نمی‌شود.
            $table->unsignedBigInteger('original_price')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('original_price');
        });
    }
};
