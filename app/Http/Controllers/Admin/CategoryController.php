<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Clean;
use App\Support\SafeImage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.apps.app-ecommerce-category-list');
    }

    public function data()
    {
        $categories = Category::withCount('products')
            ->with('parent')
            ->orderBy('id')
            ->get();

        $data = $categories->map(function ($category) {
            return [
                'id'             => $category->id,
                'name'           => $category->name,
                'image'          => $category->image ? asset($category->image) : null,
                'parent_name'    => $category->parent->name ?? '—',
                'products_count' => $category->products_count,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function create()
    {
        return view('admin.apps.app-ecommerce-category-add', [
            'category'        => null,
            'categoryOptions' => $this->buildCategoryOptions(),
        ]);
    }

    public function edit(Category $category)
    {
        return view('admin.apps.app-ecommerce-category-add', [
            'category'        => $category,
            'categoryOptions' => $this->buildCategoryOptions($category->id),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRequest($request);

        $category = new Category();
        $this->fillCategory($category, $validated);
        $category->slug = $this->generateUniqueSlug($validated['name']);
        $category->save();

        if (! $this->handleImageUpload($request, $category)) {
            return redirect()
                ->route('admin.ecommerce.category.edit', $category->id)
                ->withErrors(['image' => 'دسته ساخته شد، ولی فایل انتخاب‌شده عکس معتبری نبود. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
        }

        return redirect()
            ->route('admin.ecommerce.category.list')
            ->with('success', 'دسته‌بندی با موفقیت اضافه شد.');
    }

    public function update(Request $request, Category $category)
    {
        $validated = $this->validateRequest($request, $category);

        $this->fillCategory($category, $validated);
        // سئو: اسلاگ دسته بعد از ساخته‌شدن عوض نمی‌شود تا آدرس صفحه‌ی دسته از کار نیفتد
        $category->save();

        if (! $this->handleImageUpload($request, $category)) {
            return back()->withInput()->withErrors(['image' => 'فایل انتخاب‌شده عکس معتبری نبود. یک عکس jpg، png یا webp دیگر انتخاب کنید.']);
        }

        return redirect()
            ->route('admin.ecommerce.category.list')
            ->with('success', 'دسته‌بندی با موفقیت ویرایش شد.');
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return response()->json(['message' => 'این دسته‌بندی زیرمجموعه دارد و قابل حذف نیست.'], 422);
        }

        if ($category->products()->exists()) {
            return response()->json(['message' => 'این دسته‌بندی محصول دارد و قابل حذف نیست.'], 422);
        }

        SafeImage::delete($category->image, 'images/categories');
        $category->delete();

        return response()->json(['message' => 'دسته‌بندی حذف شد.']);
    }

    /**
     * سیستم فقط دو سطح دارد:
     *   سطح ۱ = دسته‌ی اصلی (بدون والد)، سطح ۲ = زیردسته (والدش یک دسته‌ی اصلی است).
     * پس والد فقط می‌تواند یک دسته‌ی اصلی باشد و چند حالت خطرناک هم بررسی می‌شود.
     */
    private function validateRequest(Request $request, ?Category $category = null): array
    {
        $request->merge(['name' => Clean::text($request->input('name'), 120)]);

        $data = $request->validate([
            'name'      => 'required|string|min:2|max:120',
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
        ], [
            'parent_id.exists' => 'دسته‌ی والد باید یکی از دسته‌های اصلی باشد (بیش از دو سطح دسته‌بندی پشتیبانی نمی‌شود).',
            'image.mimes'      => 'عکس باید با فرمت jpg، png یا webp باشد.',
            'image.max'        => 'حجم عکس نباید بیشتر از ۲ مگابایت باشد.',
        ]);

        $parentId = $data['parent_id'] ?? null;

        if ($category && $parentId) {
            // یک دسته نمی‌تواند والد خودش باشد
            if ((int) $parentId === $category->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'یک دسته‌بندی نمی‌تواند والد خودش باشد.',
                ]);
            }

            // دسته‌ای که خودش زیردسته دارد، اگر زیر دسته‌ی دیگری برود سطح ۳ ساخته می‌شود
            if ($category->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'این دسته‌بندی زیرمجموعه دارد و نمی‌تواند زیرمجموعه‌ی دسته‌ی دیگری شود.',
                ]);
            }
        }

        // زیردسته‌ای که محصول دارد، اگر به دسته‌ی اصلی تبدیل شود محصولاتش مستقیم روی دسته‌ی اصلی می‌مانند
        if ($category && ! $parentId && $category->parent_id && $category->products()->exists()) {
            throw ValidationException::withMessages([
                'parent_id' => 'این دسته‌بندی محصول دارد و باید زیرمجموعه‌ی یک دسته‌ی اصلی بماند.',
            ]);
        }

        return $data;
    }

    private function fillCategory(Category $category, array $data)
    {
        $category->name      = $data['name'];
        $category->parent_id = $data['parent_id'] ?: null;
    }

    private function toPersianSlug(string $name): string
    {
        $slug = trim($name);
        $slug = preg_replace('/\s+/u', '-', $slug);
        $slug = preg_replace('/[^\p{L}\p{N}\-]/u', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        return trim($slug, '-');
    }

    private function generateUniqueSlug(string $name, $ignoreId = null): string
    {
        $slug = $this->toPersianSlug($name) ?: 'category';
        $original = $slug;
        $i = 2;

        while (Category::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }

    /**
     * عکس دسته: با GD بازسازی می‌شود و با نام تصادفی و پسوند webp ذخیره می‌شود (نه با پسوند کاربر).
     * هر عکسی با هر اندازه‌ای قبول است؛ خودکار به نسبت ۴ به ۵ (کادر کاشی دسته) تبدیل می‌شود، بدون کشیدگی و بدون بریدن.
     * @return bool false یعنی فایل عکس معتبر نبود
     */
    private function handleImageUpload(Request $request, Category $category): bool
    {
        if (! $request->hasFile('image')) {
            return true;
        }

        $path = SafeImage::store($request->file('image'), 'images/categories', 'category-' . $category->id, [
            // کادر کاشی دسته در صفحه‌ی اصلی ۴ به ۵ است؛ فایل دقیقاً همین نسبت ساخته می‌شود
            'width'  => 960,
            'height' => 1200,
            'fit'    => 'pad',
        ]);

        if (! $path) {
            return false;
        }

        SafeImage::delete($category->image, 'images/categories');

        $category->image = $path;
        $category->save();

        return true;
    }

    /**
     * گزینه‌های «دسته‌ی والد»: فقط دسته‌های اصلی (سطح ۱)، بدون تورفتگی،
     * چون زیردسته‌ها نمی‌توانند والد باشند. خروجی همان شکل قبلی (id => نام) را دارد.
     */
    private function buildCategoryOptions($excludeId = null): array
    {
        return Category::whereNull('parent_id')
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('id')
            ->pluck('name', 'id')
            ->all();
    }
}