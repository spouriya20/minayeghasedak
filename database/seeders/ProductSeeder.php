<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category_name' => 'قندان',
                'category_parent_name' => 'شکلات خوری و قندان فیروزه کوبی',
                'name' => 'قندان فیروزه‌کوبی',
                'description' => 'قندان دست‌ساز فیروزه‌کوبی با بدنه‌ی مسی، مناسب سرویس پذیرایی و هدیه.',
                'price' => 1650000,
                'cost_price' => 1000000,
                'quantity' => 6,
                'sku' => 'FIROOZE-SUGAR-001',
                'image_path' => 'images/products/ghandan-firoozeh-001.webp',
            ],
            [
                'category_name' => 'بشقاب چشم و نظر',
                'name' => 'بشقاب میناکاری چشم و نظر',
                'description' => 'بشقاب دست‌ساز میناکاری با طرح چشم و نظر، مناسب دکوراسیون و هدیه.',
                'price' => 1250000,
                'cost_price' => 750000,
                'quantity' => 10,
                'sku' => 'MINA-PLATE-001',
            ],
            [
                'category_name' => 'سنبلدان',
                'name' => 'سنبلدان فیروزه‌کوبی',
                'description' => 'سنبلدان فیروزه‌کوبی دست‌ساز، مناسب کاشت سنبل در نوروز.',
                'price' => 980000,
                'cost_price' => 600000,
                'quantity' => 8,
                'sku' => 'FIROOZE-HYAC-001',
            ],
            [
                'category_name' => 'شمعدان',
                'name' => 'شمعدان میناکاری کلاسیک',
                'description' => 'شمعدان میناکاری با طرح سنتی، مناسب میز پذیرایی.',
                'price' => 1500000,
                'cost_price' => 900000,
                'quantity' => 5,
                'sku' => 'MINA-CANDLE-001',
            ],
        ];

        foreach ($products as $data) {
            $categoryQuery = Category::where('name', $data['category_name']);

            // اگه اسم دسته‌ی والد هم مشخص شده بود (برای دسته‌های تکراری مثل «قندان»)،
            // فقط دسته‌ای که زیر همون والد خاصه رو پیدا کن.
            if (! empty($data['category_parent_name'])) {
                $parent = Category::where('name', $data['category_parent_name'])->first();
                $categoryQuery->where('parent_id', $parent ? $parent->id : null);
            }

            $category = $categoryQuery->first();

            if (! $category) {
                $this->command->warn("دسته‌بندی «{$data['category_name']}» پیدا نشد، این محصول رد شد.");
                continue;
            }

            $product = Product::firstOrCreate(
                ['sku' => $data['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $data['name'],
                    'slug' => Str::slug($data['sku']),
                    'description' => $data['description'],
                    'price' => $data['price'],
                    'cost_price' => $data['cost_price'],
                    'quantity' => $data['quantity'],
                    'in_stock' => true,
                    'status' => 'active',
                ]
            );

            // اگه عکس واقعی مشخص شده بود از همون استفاده کن، وگرنه placeholder بساز
            $imagePath = $data['image_path']
                ?? ('https://placehold.co/600x600?text=' . urlencode($data['name']));

            ProductImage::firstOrCreate(
                ['product_id' => $product->id, 'order' => 0],
                [
                    'image_path' => $imagePath,
                    'is_primary' => true,
                ]
            );
        }
    }
}
