<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
 
return new class extends Migration
{
    /**
     * دسته‌بندی‌ها را از سه سطح به دو سطح تبدیل می‌کند:
     *   ۱) هر محصولی که در دسته‌ی سطح ۳ بود، به والدش (سطح ۲) منتقل می‌شود
     *   ۲) بعد دسته‌های سطح ۳ حذف می‌شوند
     * ترتیب مهم است: اول محصول‌ها منتقل می‌شوند، بعد دسته پاک می‌شود،
     * وگرنه محصول‌ها بدون دسته می‌مانند.
     */
    public function up(): void
    {
        DB::transaction(function () {
            // حلقه برای این است که اگر (بر خلاف انتظار) سطح ۴ هم وجود داشت،
            // از عمیق‌ترین سطح شروع کنیم و لایه‌به‌لایه بالا بیاییم.
            // سقف ۱۰ دور هم برای جلوگیری از حلقه‌ی بی‌پایان است.
            for ($round = 0; $round < 10; $round++) {
                // دسته‌هایی که والدشان خودش والد دارد (یعنی سطح ۳ یا پایین‌تر)
                // و خودشان زیرمجموعه ندارند (یعنی عمیق‌ترین لایه‌ی فعلی)
                $deepest = DB::table('categories as c')
                    ->join('categories as p', 'c.parent_id', '=', 'p.id')
                    ->whereNotNull('p.parent_id')
                    ->whereNotExists(function ($q) {
                        $q->select(DB::raw(1))
                          ->from('categories as child')
                          ->whereColumn('child.parent_id', 'c.id');
                    })
                    ->select('c.id', 'c.parent_id')
                    ->get();
 
                if ($deepest->isEmpty()) {
                    break;
                }
 
                foreach ($deepest as $category) {
                    DB::table('products')
                        ->where('category_id', $category->id)
                        ->update(['category_id' => $category->parent_id]);
                }
 
                DB::table('categories')->whereIn('id', $deepest->pluck('id')->all())->delete();
            }
        });
    }
 
    /**
     * این تغییر برگشت‌پذیر نیست (دسته‌های حذف‌شده و اینکه هر محصول قبلاً
     * در کدام دسته بود، از بین می‌رود). برای همین از دیتابیس بک‌آپ میگیرم.
     */
    public function down(): void
    {
        //
    }
};
 