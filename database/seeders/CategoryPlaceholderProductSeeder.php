<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoryPlaceholderProductSeeder extends Seeder
{
    public function run(): void
    {
        // دسته‌های سطح ۳ همون دسته‌هایی هستن که هیچ زیردسته‌ای ندارن (برگ‌های درخت)
        $leafCategories = Category::whereDoesntHave('children')->get();

        foreach ($leafCategories as $leaf) {
            // اگه این دسته از قبل یه محصول واقعی داره (مثل محصولاتی که دستی ساختیم)، ردش کن
            if (Product::where('category_id', $leaf->id)->exists()) {
                continue;
            }

            $sku = 'CAT-' . $leaf->id;

            Product::firstOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $leaf->id,
                    'name' => $leaf->name,
                    'slug' => Str::slug($sku),
                    'description' => null,
                    'price' => 0,
                    'cost_price' => 0,
                    'quantity' => 0,
                    'in_stock' => false,
                    'status' => 'inactive',
                ]
            );
        }

        $this->command->info($leafCategories->count() . ' دسته‌بندی سطح ۳ بررسی شد.');
    }
}
