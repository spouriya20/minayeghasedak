<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posters', function (Blueprint $table) {
            $table->id();
            // هر جایگاه (slot) فقط یک پوستر دارد؛ فهرست جایگاه‌ها در App\Support\PosterSlots است
            $table->string('slot', 60)->unique();
            $table->string('title', 120)->nullable(); // متن جایگزین عکس (alt) برای سئو و دسترسی‌پذیری
            $table->string('image');
            $table->string('link', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posters');
    }
};
