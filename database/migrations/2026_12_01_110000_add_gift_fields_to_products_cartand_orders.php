<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // نمایش در صفحه‌ی «هدیه»
            $table->boolean('is_gift')->default(false)->index();
            // اگر خاموش شود، باکس‌ها در صفحه‌ی همین محصول نشان داده نمی‌شوند (بدون پاک‌کردن انتخاب‌ها)
            $table->boolean('gift_boxes_enabled')->default(true);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            // باکس انتخاب‌شده برای این ردیف (بدون کلید خارجی: اگر باکس پاک شد، سبد خودش را ترمیم می‌کند)
            $table->unsignedBigInteger('gift_box_id')->nullable();
            // = gift_box_id یا ۰؛ چون در یکتایی ایندکس، NULLها با هم برابر حساب نمی‌شوند
            $table->unsignedBigInteger('box_key')->default(0);
        });

        // اول ایندکس یکتای جدید، بعد حذف قدیمی (ایندکس قدیمی هم‌زمان پشتیبان کلید خارجی cart_id است)
        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_id', 'box_key'], 'cart_items_line_unique');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_cart_id_product_id_unique');
        });

        Schema::table('order_items', function (Blueprint $table) {
            // اسنپ‌شات باکس: بعداً با تغییر یا حذف باکس، فاکتورهای قدیمی همان‌طور که بودند می‌مانند
            $table->unsignedBigInteger('gift_box_id')->nullable();
            $table->string('gift_box_name', 120)->nullable();
            $table->unsignedBigInteger('gift_box_price')->default(0);
            $table->unsignedBigInteger('gift_box_cost')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['gift_box_id', 'gift_box_name', 'gift_box_price', 'gift_box_cost']);
        });

        // ردیف‌های هم‌محصول با باکس‌های متفاوت قبل از برگرداندن ایندکس یکتای قدیمی ادغام می‌شوند
        $dups = \Illuminate\Support\Facades\DB::table('cart_items')
            ->select('cart_id', 'product_id', \Illuminate\Support\Facades\DB::raw('MIN(id) as keep_id'), \Illuminate\Support\Facades\DB::raw('SUM(quantity) as qty'))
            ->groupBy('cart_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($dups as $d) {
            \Illuminate\Support\Facades\DB::table('cart_items')->where('cart_id', $d->cart_id)->where('product_id', $d->product_id)->where('id', '!=', $d->keep_id)->delete();
            \Illuminate\Support\Facades\DB::table('cart_items')->where('id', $d->keep_id)->update(['quantity' => min(65000, (int) $d->qty)]);
        }

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unique(['cart_id', 'product_id']);
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_line_unique');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn(['gift_box_id', 'box_key']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_is_gift_index');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_gift', 'gift_boxes_enabled']);
        });
    }
};
