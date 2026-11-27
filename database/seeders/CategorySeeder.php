<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * برای جلوگیری از تکراری شدن slug، هر اسلاگی که ساخته می‌شه اینجا نگه داشته می‌شه.
     */
    protected array $usedSlugs = [];

    public function run(): void
    {
        $tree = [
            'میناکاری' => [
                'بشقاب میناکاری' => [
                    'بشقاب 30 سانتی', 'بشقاب 25 سانتی', 'بشقاب 20 سانتی',
                    'بشقاب پایه دار', 'بشقاب چشم و نظر', 'بشقاب وان یکاد', 'بشقاب پرداز نقطه ای',
                ],
                'سرویس / ست میناکاری' => [
                    'ست پروانه', 'ست هفت سین', 'ست کاسه بشقاب', 'سرویس چای خوری',
                    'سرویس تنگ و جام', 'ست گلدان و بشقاب پایه دار', 'ست گلدان و کاسه بشقاب',
                ],
                'گلدان میناکاری و شیرینی خوری' => [
                    'گلدان', 'گلدان پاپیونی', 'شیرینی خوری',
                ],
                'اکسسوری میناکاری' => [
                    'فندک', 'ساعت', 'چراغ نفتی', 'جا عودی', 'آینه جیبی', 'جا کلیدی', 'پیپ و فندک',
                ],
                'سایر ظروف میناکاری' => [
                    'کاسه پایه دار', 'قندان', 'قندان پایه دار', 'نمکدان', 'آیینه',
                    'آیینه و شمعدان', 'شمعدان', 'جام', 'پارچ', 'گلاب پاش',
                ],
            ],
            'فیروزه‌کوبی' => [
                'سرویس فیروزه کوبی' => [
                    'سرویس چایی خوری', 'ست آیینه و شمعدان',
                ],
                'گلدان و سنبلدان فیروزه کوبی' => [
                    'گلدان', 'سنبلدان',
                ],
                'شکلات خوری و قندان فیروزه کوبی' => [
                    'شکلات خوری', 'قندان',
                ],
                'اکسسوری فیروزه کوبی' => [
                    'لوازم سیگار', 'سرمه دان', 'عسل و لوبیای تونکا', 'شرقی بالزامیک',
                ],
                'سایر ظروف فیروزه کوبی' => [
                    'بشقاب پایه دار', 'کشکول', 'گلدان', 'آیینه', 'تنگ', 'نمکدان',
                ],
            ],
        ];

        foreach ($tree as $level1Name => $level2Group) {
            $level1 = Category::firstOrCreate(
                ['name' => $level1Name, 'parent_id' => null],
                ['slug' => $this->makeSlug($level1Name)]
            );

            foreach ($level2Group as $level2Name => $level3Items) {
                $level2 = Category::firstOrCreate(
                    ['name' => $level2Name, 'parent_id' => $level1->id],
                    ['slug' => $this->makeSlug($level2Name)]
                );

                foreach ($level3Items as $level3Name) {
                    Category::firstOrCreate(
                        ['name' => $level3Name, 'parent_id' => $level2->id],
                        ['slug' => $this->makeSlug($level3Name)]
                    );
                }
            }
        }
    }

    /**
     * یه اسلاگ فارسی از روی اسم می‌سازه (فاصله‌ها به خط‌تیره تبدیل می‌شن)
     * و اگه تکراری بود، یه عدد بهش اضافه می‌کنه تا یکتا بشه.
     * نکته: این تابع فقط وقتی صدا زده می‌شه که firstOrCreate بخواد یه ردیف
     * جدید بسازه (چون اسم+parent_id تکراری نبوده)، پس مشکلی با اجرای چندباره‌ی
     * Seeder نداره.
     */
    protected function makeSlug(string $name): string
    {
        $base = trim(preg_replace('/\s+/u', '-', trim($name)));
        $base = preg_replace('/[^\p{L}\p{N}\-]+/u', '', $base);

        $slug = $base;
        $counter = 2;

        while (in_array($slug, $this->usedSlugs) || Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        $this->usedSlugs[] = $slug;

        return $slug;
    }
}
