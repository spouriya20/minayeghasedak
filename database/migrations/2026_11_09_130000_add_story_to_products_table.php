<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
 
return new class extends Migration
{
    /**
     * «روایت این اثر» مخصوص هر محصول.
     * هر دو ستون اختیاری (nullable) هستند: محصولی که این‌ها را خالی داشته باشد،
     * همان متن عمومی تنظیمات فروشگاه را نشان می‌دهد، پس محصولات فعلی هیچ تغییری نمی‌کنند.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('story_title')->nullable()->after('description');
            $table->text('story_text')->nullable()->after('story_title');
        });
    }
 
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['story_title', 'story_text']);
        });
    }
};
 