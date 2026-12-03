<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\GiftBox;
use App\Models\GiftBoxImage;
use App\Models\Product;
use App\Support\Clean;
use App\Support\Digits;
use App\Support\SafeImage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * مدیریت باکس‌های هدیه.
 *
 * هر باکس یک بار اینجا تعریف می‌شود (نام، قیمت، عکس‌ها) و بعد از دو راه به محصولات وصل می‌شود:
 *   ۱) از صفحه‌ی ویرایش هر محصول (تیک باکس‌ها + قیمت اختصاصی اختیاری)
 *   ۲) از همین صفحه، «اتصال به همه‌ی محصولات این دسته‌ها» (برای وقتی محصول زیاد است)
 * باکس هیچ‌وقت جدا فروخته نمی‌شود؛ منطق آن در CartService/GiftBoxService است نه اینجا.
 */
class GiftBoxController extends Controller
{
    private const IMAGE_DIR  = 'images/gift-boxes';
    private const MAX_IMAGES = 8;

    public function index()
    {
        $boxes = GiftBox::query()
            ->with('images')
            ->withCount('products')
            ->ordered()
            ->get();

        return view('admin.apps.app-ecommerce-gift-box-list', ['boxes' => $boxes]);
    }

    public function create()
    {
        return view('admin.apps.app-ecommerce-gift-box-form', [
            'box'        => null,
            'categories' => collect(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);

        $box = GiftBox::create($data);

        $error = $this->handleImages($request, $box);

        return redirect()
            ->route('admin.ecommerce.gift-box.edit', $box)
            ->with($error ? 'warning' : 'success', $error ?: 'باکس هدیه ساخته شد. حالا آن را به محصولات وصل کنید.');
    }

    public function edit(GiftBox $giftBox)
    {
        $giftBox->load('images')->loadCount('products');

        return view('admin.apps.app-ecommerce-gift-box-form', [
            'box'        => $giftBox,
            'categories' => Category::subcategories()->with('parent')->orderBy('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, GiftBox $giftBox)
    {
        $data = $this->validated($request, $giftBox);

        $giftBox->update($data);

        $error = $this->handleImages($request, $giftBox);

        return redirect()
            ->route('admin.ecommerce.gift-box.edit', $giftBox)
            ->with($error ? 'warning' : 'success', $error ?: 'باکس هدیه ذخیره شد.');
    }

    /** روشن/خاموش‌کردن سریع (باکس خاموش در هیچ صفحه‌ای نشان داده نمی‌شود و از سبدها هم برداشته می‌شود) */
    public function toggle(GiftBox $giftBox)
    {
        $giftBox->update(['is_active' => ! $giftBox->is_active]);

        return back()->with('success', $giftBox->is_active ? 'باکس فعال شد.' : 'باکس غیرفعال شد و دیگر نمایش داده نمی‌شود.');
    }

    public function destroy(GiftBox $giftBox)
    {
        foreach ($giftBox->images as $image) {
            $this->deleteImageFiles($image);
        }

        // رابطه‌ی محصولات (pivot) و ردیف عکس‌ها با کلید خارجی پاک می‌شوند. فاکتورهای قبلی اسنپ‌شات دارند و دست‌نخورده می‌مانند؛
        // اگر باکس داخل سبد کسی باشد، سبد خودش در اولین بازشدن آن را برمی‌دارد و به مشتری خبر می‌دهد.
        $giftBox->delete();

        return redirect()->route('admin.ecommerce.gift-box.list')->with('success', 'باکس هدیه حذف شد.');
    }

    /** وصل‌کردن باکس به همه‌ی محصولات دسته‌های انتخاب‌شده (فقط محصولات فروشگاه؛ محصولاتی که قبلاً وصل‌اند و قیمت اختصاصی‌شان دست‌نخورده می‌ماند) */
    public function attach(Request $request, GiftBox $giftBox)
    {
        $data = $request->validate([
            'categories'   => 'required|array|min:1',
            'categories.*' => ['integer', Rule::exists('categories', 'id')->whereNotNull('parent_id')],
        ], [
            'categories.required' => 'حداقل یک دسته را انتخاب کنید.',
        ]);

        // محصول هدیه باکس جداگانه ندارد؛ فقط محصولات فروشگاه وصل می‌شوند
        $ids = Product::whereIn('category_id', $data['categories'])->where('is_gift', false)->pluck('id')->all();

        $before = $giftBox->products()->count();
        $giftBox->products()->syncWithoutDetaching($ids);
        $added = $giftBox->products()->count() - $before;

        return back()->with('success', $added > 0
            ? "باکس به {$added} محصول دیگر وصل شد."
            : 'همه‌ی محصولات این دسته‌ها از قبل به این باکس وصل بودند.');
    }

    public function detachAll(GiftBox $giftBox)
    {
        $count = $giftBox->products()->count();
        $giftBox->products()->detach();

        return back()->with('success', "باکس از {$count} محصول جدا شد.");
    }

    /* ----------------------------------------------------------------- */

    private function validated(Request $request, ?GiftBox $box): array
    {
        $request->merge([
            'name'        => Clean::text($request->input('name'), 120),
            'description' => Clean::text($request->input('description'), 500),
            'price'       => $this->number($request->input('price')),
            'cost_price'  => $this->number($request->input('cost_price')),
            'sort_order'  => $this->number($request->input('sort_order')),
        ]);

        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'price'       => 'required|integer|min:0|max:100000000000',
            'cost_price'  => 'nullable|integer|min:0|max:100000000000',
            'sort_order'  => 'nullable|integer|min:0|max:9999',
            'images'      => 'nullable|array|max:' . self::MAX_IMAGES,
            'images.*'    => 'image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=8000,max_height=8000',
            'delete_images'   => 'nullable|array',
            'delete_images.*' => 'integer',
            'main_image'  => 'nullable|integer',
        ], [
            'name.required'   => 'نام باکس را بنویسید.',
            'price.required'  => 'قیمت باکس را وارد کنید (برای باکس رایگان عدد ۰ بگذارید).',
            'price.integer'   => 'قیمت را فقط با عدد (تومان) وارد کنید.',
            'images.max'      => 'حداکثر ' . self::MAX_IMAGES . ' عکس برای هر باکس.',
            'images.*.image'  => 'یکی از فایل‌ها عکس نیست.',
            'images.*.mimes'  => 'عکس‌ها باید jpg، png یا webp باشند.',
            'images.*.max'    => 'حجم هر عکس نباید بیشتر از ۴ مگابایت باشد.',
        ]);

        return [
            'name'        => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'price'       => (int) $data['price'],
            'cost_price'  => (int) ($data['cost_price'] ?? 0),
            'sort_order'  => (int) ($data['sort_order'] ?? 0),
            'is_active'   => $request->boolean('is_active'),
        ];
    }

    /** «۱٬۲۵۰٬۰۰۰» یا «1,250,000» → "1250000" (رشته‌ی خالی می‌ماند خالی) */
    private function number($value): string
    {
        return preg_replace('/[^0-9]/', '', Digits::toLatin($value)) ?? '';
    }

    /**
     * ذخیره‌ی عکس‌های جدید و حذف عکس‌های انتخاب‌شده؛ عکس اصلی (اولین عکس) را هم تنظیم می‌کند.
     * مقدار برگشتی: متن خطا اگر بعضی عکس‌ها پردازش نشدند، وگرنه null.
     */
    private function handleImages(Request $request, GiftBox $box): ?string
    {
        $problem = null;

        // حذف
        $deleteIds = array_map('intval', (array) $request->input('delete_images', []));
        if ($deleteIds) {
            foreach ($box->images()->whereIn('id', $deleteIds)->get() as $image) {
                $this->deleteImageFiles($image);
                $image->delete();
            }
        }

        // افزودن (سقف تعداد کل)
        $room = self::MAX_IMAGES - $box->images()->count();
        $files = $request->hasFile('images') ? array_values((array) $request->file('images')) : [];
        $next = (int) $box->images()->max('sort_order') + 1;
        $skipped = 0;

        foreach ($files as $file) {
            if ($room < 1) {
                $skipped++;
                continue;
            }

            $path = SafeImage::store($file, self::IMAGE_DIR, 'box-' . $box->id, [
                'width' => 1600, 'height' => 1600, 'fit' => 'inside', 'quality' => 82,
            ]);

            if (! $path) {
                $problem = 'یکی از عکس‌ها معتبر نبود یا پردازش نشد؛ بقیه ذخیره شدند.';
                continue;
            }

            $thumb = SafeImage::store($file, self::IMAGE_DIR, 'box-' . $box->id . '-t', [
                'width' => 240, 'height' => 240, 'fit' => 'cover', 'quality' => 80,
            ]);

            GiftBoxImage::create([
                'gift_box_id' => $box->id,
                'path'        => $path,
                'thumb_path'  => $thumb,
                'sort_order'  => $next++,
            ]);
            $room--;
        }

        if ($skipped) {
            $problem = 'حداکثر ' . self::MAX_IMAGES . ' عکس برای هر باکس مجاز است؛ ' . $skipped . ' عکس اضافه ذخیره نشد.';
        }

        // عکس اصلی: انتخاب‌شده بیاید اول، بقیه با ترتیب قبلی؛ سپس شماره‌ها از ۱ پشت‌سرهم می‌شوند
        $images = $box->images()->get();
        $mainId = (int) $request->input('main_image', 0);
        $ordered = $images->sortBy(fn ($image) => [$image->id === $mainId ? 0 : 1, $image->sort_order, $image->id])->values();

        foreach ($ordered as $position => $image) {
            if ((int) $image->sort_order !== $position + 1) {
                $image->update(['sort_order' => $position + 1]);
            }
        }

        return $problem;
    }

    private function deleteImageFiles(GiftBoxImage $image): void
    {
        SafeImage::delete($image->path, self::IMAGE_DIR);
        SafeImage::delete($image->thumb_path, self::IMAGE_DIR);
    }
}
