<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // پس‌کرایه: اگر درست باشد، هزینه‌ی ارسال (shipping_cost) هنگام تحویل پرداخت می‌شود و در مبلغ پرداخت‌شده (total_price) نیست
            $table->boolean('shipping_postpaid')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('shipping_postpaid');
        });
    }
};
