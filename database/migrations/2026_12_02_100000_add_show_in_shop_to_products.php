<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // فقط برای «محصول هدیه»: آیا در فروشگاه هم نمایش داده شود؟ (محصول عادی همیشه true است)
            $table->boolean('show_in_shop')->default(true);
        });

        // محصول هدیه همراه باکس خودش فروخته می‌شود و باکس جداگانه ندارد؛ اتصال‌های قبلی باکس به این محصولات پاک می‌شود
        $giftIds = DB::table('products')->where('is_gift', true)->pluck('id');

        if ($giftIds->isNotEmpty()) {
            DB::table('gift_box_product')->whereIn('product_id', $giftIds)->delete();
            DB::table('products')->whereIn('id', $giftIds)->update(['gift_boxes_enabled' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('show_in_shop');
        });
    }
};
