<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\GiftBox;
use App\Support\Digits;
use App\Support\ImageProcessor;
use App\Support\ImageThumbnail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
 
class ProductController extends Controller
{
    // این متد فقط صفحه‌ی HTML رو نشون می‌ده (خالی، بدون داده)
    public function index()
    {
        // آمار واقعی بالای لیست (از خود دیتابیس)؛ هر کارت با کلیک جدول را فیلتر می‌کند
        $lowStockLimit = 3; // موجودی ۱ تا این عدد = «کم‌موجود»
        $products = Product::all();

        $stats = [
            'total'      => $products->count(),
            'on_sale'    => $products->filter(fn ($p) => $p->is_on_sale)->count(),
            'low_stock'  => $products->filter(fn ($p) => $p->in_stock && (int) $p->quantity >= 1 && (int) $p->quantity <= $lowStockLimit)->count(),
            'out_of_stock' => $products->filter(fn ($p) => ! $p->in_stock)->count(),
        ];

        return view('admin.apps.app-ecommerce-product-list', compact('stats', 'lowStockLimit'));
    }
 
    // این متد داده‌ی واقعی محصولات رو به فرمت JSON برمی‌گردونه
    // DataTables با AJAX این آدرس رو صدا می‌زنه و جدول رو خودش می‌سازه
    public function data()
    {
        $products = Product::with(['category', 'images' => function ($query) {
            $query->where('is_primary', true);
        }])->get();
 
        $data = $products->map(function ($product) {
            $hasSale = (int) $product->sale_price > 0;
            $end = $product->sale_ends_at_utc;
 
            return [
                'id'           => $product->id,
                'product_name' => $product->name,
                'is_gift'      => (bool) $product->is_gift,
                // نسخه‌ی کوچک‌شده: جدول ادمین فقط یه عکس ریز نشون می‌ده، نیازی به فایل اصلی نیست
                'image'        => $product->images->first()->thumb_url ?? null,
                'category'     => $product->category->name ?? 'بدون دسته‌بندی',
                'stock'        => (bool) $product->in_stock,
                'sku'          => $product->sku,
                'price'        => number_format($product->price) . ' تومان',
                'qty'          => $product->quantity,
                'status'       => $product->status, // 'active' یا 'inactive'
 
                // تخفیف: active = همین الان فعال، expired = قیمت تخفیف ثبت شده ولی زمانش تمام شده، none = بدون تخفیف
                'sale_state'       => $product->is_on_sale ? 'active' : ($hasSale ? 'expired' : 'none'),
                'sale_price'       => $product->is_on_sale ? number_format($product->final_price) . ' تومان' : null,
                'discount_percent' => $product->discount_percent,
                'sale_ends_fa'     => $product->sale_ends_at_fa,
                // مقدارهای خام برای پنجره‌ی «تخفیف» در لیست
                'price_value'      => (int) round($product->price),
                'sale_price_value' => $hasSale ? (int) $product->sale_price : null,
                'sale_ends_input'  => $end ? $end->copy()->setTimezone('Asia/Tehran')->format('Y-m-d\TH:i') : '',
            ];
        });
 
        return response()->json(['data' => $data]);
    }
 
    public function create()
    {
        return view('admin.apps.app-ecommerce-product-add', [
            'categories'   => $this->subcategoryOptions(),
            'product'      => null,
            'productType'  => request('type') === 'gift' ? 'gift' : 'shop',
            'giftBoxes'    => GiftBox::ordered()->get(),
            'attachedBoxes' => collect(),
        ]);
    }
 
    public function edit(Product $product)
    {
        $product->load('images', 'attributes', 'giftBoxes');
        return view('admin.apps.app-ecommerce-product-add', [
            'categories'   => $this->subcategoryOptions(),
            'product'      => $product,
            'productType'  => $product->is_gift ? 'gift' : 'shop',
            'giftBoxes'    => GiftBox::ordered()->get(),
            'attachedBoxes' => $product->giftBoxes->keyBy('id'),
        ]);
    }
 
    /**
     * فقط زیردسته‌ها (سطح ۲) قابل انتخاب‌اند، چون محصول مستقیم روی دسته‌ی اصلی
     * (میناکاری / فیروزه‌کوبی) قرار نمی‌گیرد. والد هر زیردسته همراهش لود می‌شود
     * و بر اساس والد مرتب است تا فرم بتواند نشان بدهد زیردسته مال کدام هنر است
     * ($category->parent->name یا $category->display_name).
     */
    private function subcategoryOptions()
    {
        return Category::subcategories()
            ->with('parent')
            ->orderBy('parent_id')
            ->orderBy('name')
            ->get();
    }
 
    public function store(Request $request)
    {
        $validated = $this->validateRequest($request, false);
 
        $product = new Product();
        $this->fillProduct($product, $validated);
        $this->applyGiftFields($request, $product, true);
        $product->slug = $this->generateUniqueSlug($validated['name']);
        $product->save();
 
        // کد کالا رو بعد از ساخته‌شدن محصول (وقتی id داره) خودکار می‌سازیم
        $product->sku = 'PRD-' . str_pad($product->id, 4, '0', STR_PAD_LEFT);
        $product->save();
 
        $this->handleImageUpload($request, $product);
        $this->syncAttributes($request, $product);
        $this->syncGiftBoxes($request, $product);
 
        return redirect()
            ->route('admin.ecommerce.product.list')
            ->with('success', 'محصول با موفقیت اضافه شد.');
    }
 
    public function update(Request $request, Product $product)
    {
        $validated = $this->validateRequest($request, true);
 
        $this->fillProduct($product, $validated);
        $this->applyGiftFields($request, $product);
        // سئو: اسلاگ (آدرس صفحه) بعد از ساخته‌شدن محصول عوض نمی‌شود، حتی اگر اسم محصول
        // ویرایش شود. آدرسی که گوگل ایندکس کرده یا کسی ذخیره/اشتراک گذاشته نباید از کار بیفتد.
        $product->save();
 
        $this->handleImageUpload($request, $product);
        $this->syncAttributes($request, $product);
        $this->syncGiftBoxes($request, $product);
 
        return redirect()
            ->route('admin.ecommerce.product.list')
            ->with('success', 'محصول با موفقیت ویرایش شد.');
    }
 
    /**
     * تنظیم یا برداشتن تخفیف از «پنجره‌ی تخفیف» لیست محصولات (AJAX).
     * ورودی: sale_price یا discount_percent، و sale_ends_at اختیاری؛ هر دو خالی = برداشتن تخفیف.
     */
    public function discount(Request $request, Product $product)
    {
        $this->normalizeSaleInput($request);
 
        $data = $request->validate([
            'sale_price'       => 'nullable|integer|min:1|max:100000000000',
            'discount_percent' => 'nullable|numeric|min:0|max:95',
            'sale_ends_at'     => 'nullable|date',
        ], [
            'sale_price.integer'     => 'قیمت تخفیف‌خورده را فقط با عدد (تومان) وارد کنید.',
            'discount_percent.max'   => 'درصد تخفیف نمی‌تواند بیشتر از ۹۵ باشد.',
            'sale_ends_at.date'      => 'تاریخ پایان معتبر نیست.',
        ]);
 
        $this->applySale($product, $data);
        $product->save();
 
        return response()->json([
            'message' => $product->sale_price ? 'تخفیف ثبت شد.' : 'تخفیف برداشته شد.',
        ]);
    }
 
    /** ارقام فارسی/عربی را لاتین می‌کند و فاصله و جداکننده‌ی هزارگان را برمی‌دارد */
    private function normalizeSaleInput(Request $request): void
    {
        $request->merge([
            'sale_price'       => Digits::onlyDigits($request->input('sale_price')) ?: null,
            'discount_percent' => preg_replace('/[^0-9.]/', '', Digits::text($request->input('discount_percent'), 6)) ?: null,
            'sale_ends_at'     => trim((string) $request->input('sale_ends_at')) ?: null,
        ]);
    }
 
    private function validateRequest(Request $request, bool $isUpdate)
    {
        $this->normalizeSaleInput($request);
 
        return $request->validate([
            'name'               => 'required|string|max:255',
            'price'              => 'required|numeric|min:0',
            'sale_price'         => 'nullable|integer|min:1|max:100000000000',
            'discount_percent'   => 'nullable|numeric|min:0|max:95',
            'sale_ends_at'       => 'nullable|date',
            'quantity'           => 'required|integer|min:0',
            // فقط زیردسته (دسته‌ای که والد دارد)؛ دسته‌ی اصلی مثل «میناکاری» قبول نمی‌شود
            'category_id'        => ['required', Rule::exists('categories', 'id')->whereNotNull('parent_id')],
            'status'             => 'required|in:active,inactive',
            'description'        => 'nullable|string',
            // «روایت این اثر» مخصوص همین محصول (اختیاری؛ خالی = متن عمومی تنظیمات فروشگاه)
            'story_title'        => 'nullable|string|max:150',
            'story_text'         => 'nullable|string|max:5000',
            // موقع ساخت محصول جدید عکس اصلی اجباریه؛ موقع ویرایش نه
            // (چون احتمالاً از قبل عکس اصلی داره)
            'primary_image'      => ($isUpdate ? 'nullable' : 'required') . '|image|max:2048',
            'secondary_image'    => 'nullable|image|max:2048',
            'other_images'       => 'nullable|array',
            'other_images.*'     => 'image|max:2048',
            'delete_images'      => 'nullable|array',
            'delete_images.*'    => 'integer',
            'attributes'         => 'nullable|array',
            'attributes.*.label' => 'nullable|string|max:255',
            'attributes.*.value' => 'nullable|string|max:255',
        ], [
            'category_id.exists' => 'محصول باید در یکی از زیردسته‌ها قرار بگیرد، نه مستقیم در دسته‌ی اصلی.',
            'sale_price.integer' => 'قیمت تخفیف‌خورده را فقط با عدد (تومان) وارد کنید.',
            'discount_percent.max' => 'درصد تخفیف نمی‌تواند بیشتر از ۹۵ باشد.',
        ]);
    }
 
    /**
     * نوع محصول و تنظیمات هدیه.
     *  - «محصول هدیه» (is_gift): محصول مستقل که از اول همراه باکس فروخته می‌شود، فقط در صفحه‌ی /gift است و
     *    فقط اگر ادمین «نمایش در فروشگاه» را بزند در فروشگاه هم می‌آید. باکس جداگانه ندارد.
     *  - «محصول فروشگاه»: همیشه در فروشگاه است و می‌تواند باکس‌های هدیه‌ی انتخابی داشته باشد.
     * نوع محصول فقط هنگام ساخت تعیین می‌شود و بعداً عوض نمی‌شود (محصول فروشگاه را به صفحه‌ی هدیه نمی‌آوریم).
     */
    private function applyGiftFields(Request $request, Product $product, bool $creating = false): void
    {
        if ($creating) {
            $product->is_gift = $request->input('product_type') === 'gift';
        }

        if ($product->is_gift) {
            $product->gift_boxes_enabled = false;
            $product->show_in_shop = ($creating || $request->has('gift_form')) ? $request->boolean('show_in_shop') : (bool) $product->show_in_shop;

            return;
        }

        $product->show_in_shop = true;

        if ($request->has('gift_form')) {
            $product->gift_boxes_enabled = $request->boolean('gift_boxes_enabled');
        } elseif ($creating) {
            $product->gift_boxes_enabled = true;
        }
    }

    /**
     * باکس‌های انتخاب‌شده‌ی این محصول (و قیمت اختصاصی اختیاری هر کدام) را ذخیره می‌کند.
     * شناسه‌ی باکس باید واقعاً وجود داشته باشد؛ قیمت اختصاصی خالی = همان قیمت پایه‌ی باکس.
     */
    private function syncGiftBoxes(Request $request, Product $product): void
    {
        // محصول هدیه باکس انتخابی ندارد: هر اتصال قبلی پاک می‌شود
        if ($product->is_gift) {
            $product->giftBoxes()->sync([]);

            return;
        }

        if (! $request->has('gift_form')) {
            return;
        }

        $rows = (array) $request->input('gift_boxes', []);
        $validIds = GiftBox::pluck('id')->all();
        $sync = [];

        foreach ($rows as $boxId => $row) {
            $boxId = (int) $boxId;

            if (! in_array($boxId, $validIds, true) || ! is_array($row) || empty($row['enabled'])) {
                continue;
            }

            $price = preg_replace('/[^0-9]/', '', \App\Support\Digits::toLatin($row['price'] ?? '')) ?? '';

            $sync[$boxId] = ['price_override' => $price !== '' ? min((int) substr($price, 0, 12), 100000000000) : null];
        }

        $product->giftBoxes()->sync($sync);
    }

    private function fillProduct(Product $product, array $data)
    {
        $product->name        = $data['name'];
        $product->price       = $data['price'];
        $product->quantity    = $data['quantity'];
        $product->category_id = $data['category_id'];
        $product->status      = $data['status'];
        $product->in_stock    = $data['quantity'] > 0;
        $product->description = $data['description'] ?? null;
 
        $this->applySale($product, $data);
 
        // فاصله‌های اضافه‌ی ابتدا/انتها حذف می‌شود و متن خالی به‌صورت null ذخیره می‌شود،
        // تا صفحه‌ی محصول بتواند تشخیص دهد «روایتی نوشته نشده» و متن عمومی را نشان دهد
        $storyTitle = trim((string) ($data['story_title'] ?? ''));
        $storyText  = trim((string) ($data['story_text'] ?? ''));
        $product->story_title = $storyTitle !== '' ? $storyTitle : null;
        $product->story_text  = $storyText !== '' ? $storyText : null;
    }
 
    /**
     * تخفیف را روی محصول می‌گذارد (یا برمی‌دارد).
     * اگر هم قیمت تخفیف‌خورده و هم درصد داده شود، قیمت تخفیف‌خورده ملاک است.
     * قیمت تخفیف‌خورده باید بیشتر از صفر و کمتر از قیمت اصلی باشد، و پایان تخفیف باید در آینده باشد
     * (زمان ورودی به وقت ایران است و به UTC تبدیل و ذخیره می‌شود).
     */
    private function applySale(Product $product, array $data): void
    {
        $price = (int) round((float) $product->price);
        $sale = null;
 
        if (! empty($data['sale_price'])) {
            $sale = (int) $data['sale_price'];
        } elseif (! empty($data['discount_percent']) && (float) $data['discount_percent'] > 0) {
            $sale = (int) round($price * (1 - ((float) $data['discount_percent']) / 100));
        }
 
        if ($sale === null) {
            $product->sale_price = null;
            $product->sale_ends_at = null;
 
            return;
        }
 
        if ($sale <= 0 || $sale >= $price) {
            throw ValidationException::withMessages([
                'sale_price' => 'قیمت پس از تخفیف باید کمتر از قیمت اصلی (' . number_format($price) . ' تومان) باشد.',
            ]);
        }
 
        $ends = null;
 
        if (! empty($data['sale_ends_at'])) {
            try {
                $ends = Carbon::parse($data['sale_ends_at'], 'Asia/Tehran')->utc();
            } catch (\Throwable $e) {
                throw ValidationException::withMessages(['sale_ends_at' => 'تاریخ پایان معتبر نیست.']);
            }
 
            if ($ends->isPast()) {
                throw ValidationException::withMessages(['sale_ends_at' => 'پایان تخفیف باید در آینده باشد.']);
            }
        }
 
        $product->sale_price = $sale;
        $product->sale_ends_at = $ends ? $ends->format('Y-m-d H:i:s') : null;
    }
 
    /**
     * اسلاگ رو با حفظ حروف فارسی می‌سازه (برخلاف Str::slug() که فقط انگلیسیه)
     */
    private function toPersianSlug(string $name): string
    {
        $slug = trim($name);
        $slug = preg_replace('/\s+/u', '-', $slug);           // فاصله‌ها -> خط‌تیره
        $slug = preg_replace('/[^\p{L}\p{N}\-]/u', '', $slug); // فقط حروف/عدد/خط‌تیره نگه‌دار (فارسی هم شامل میشه)
        $slug = preg_replace('/-+/', '-', $slug);              // چند خط‌تیره‌ی پشت‌سرهم -> یکی
        return trim($slug, '-');
    }
 
    private function generateUniqueSlug(string $name, $ignoreId = null): string
    {
        $slug = $this->toPersianSlug($name) ?: 'product';
        $original = $slug;
        $i = 2;
 
        while (Product::where('slug', $slug)->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original . '-' . $i++;
        }
 
        return $slug;
    }
 
    /**
     * سه بخش عکس محصول رو مدیریت می‌کنه:
     * - عکس اصلی و عکس دوم بر اساس «موقعیت» (نه شماره‌ی دقیق order) پیدا و
     *   جایگزین می‌شن — یعنی حتی اگه داده‌ی قدیمی order=0 داشته باشه، درست کار می‌کنه.
     * - عکس‌های تیک‌خورده برای حذف، پاک می‌شن (هم فایل هم ردیف دیتابیس).
     * - عکس‌های جدیدِ «سایر عکس‌ها» به انتهای لیست اضافه می‌شن.
     * - در آخر همه‌ی عکس‌های باقی‌مونده دوباره شماره‌گذاری می‌شن
     *   (اصلی=۱، دوم=۲، بقیه=۳،۴،...) تا داده همیشه تمیز و قابل‌اعتماد بمونه.
     */
    private function handleImageUpload(Request $request, Product $product)
    {
        $current = $product->images()->orderBy('order')->get();
        $primarySlot   = $current->get(0);
        $secondarySlot = $current->get(1);
        $otherSlots    = $current->slice(2)->values();
 
        // ---------- جایگزینی عکس اصلی ----------
        if ($request->hasFile('primary_image')) {
            $path = $this->storeUploadedImage($request->file('primary_image'), $product);
            if ($primarySlot) {
                $this->deleteImageFile($primarySlot);
                $primarySlot->update(['image_path' => $path]);
            } else {
                $primarySlot = $product->images()->create([
                    'image_path' => $path,
                    'is_primary' => false, // پایین‌تر توی renumbering درست می‌شه
                    'order'      => 0,
                ]);
            }
        }
 
        // ---------- جایگزینی عکس دوم (هاور) ----------
        if ($request->hasFile('secondary_image')) {
            $path = $this->storeUploadedImage($request->file('secondary_image'), $product);
            if ($secondarySlot) {
                $this->deleteImageFile($secondarySlot);
                $secondarySlot->update(['image_path' => $path]);
            } else {
                $secondarySlot = $product->images()->create([
                    'image_path' => $path,
                    'is_primary' => false,
                    'order'      => 0,
                ]);
            }
        }
 
        // ---------- حذف عکس‌های تیک‌خورده (فقط از بین «سایر عکس‌ها») ----------
        $deleteIds = array_map('intval', $request->input('delete_images', []));
        if (! empty($deleteIds)) {
            $otherSlots = $otherSlots->reject(function ($image) use ($deleteIds) {
                if (in_array($image->id, $deleteIds, true)) {
                    $this->deleteImageFile($image);
                    $image->delete();
                    return true;
                }
                return false;
            })->values();
        }
 
        // ---------- اضافه‌کردن سایر عکس‌های جدید ----------
        if ($request->hasFile('other_images')) {
            foreach ($request->file('other_images') as $file) {
                $path = $this->storeUploadedImage($file, $product);
                $otherSlots->push($product->images()->create([
                    'image_path' => $path,
                    'is_primary' => false,
                    'order'      => 0,
                ]));
            }
        }
 
        // ---------- شماره‌گذاری نهایی ----------
        $order = 1;
 
        if ($primarySlot) {
            $primarySlot->update(['order' => $order, 'is_primary' => true]);
            $order++;
        }
 
        if ($secondarySlot) {
            $secondarySlot->update(['order' => $order, 'is_primary' => false]);
            $order++;
        }
 
        foreach ($otherSlots as $image) {
            $image->update(['order' => $order, 'is_primary' => false]);
            $order++;
        }
    }
 
    private function storeUploadedImage($file, Product $product): string
    {
        // عکس به WebP تبدیل می‌شود و لوگوی فروشگاه (public/images/watermark.png) پایین سمت چپ
        // داخل خودِ فایل چسبانده می‌شود، بعد نسخه‌های کوچک از روی همین فایل ساخته می‌شوند.
        $baseName = $product->slug . '-' . time() . '-' . uniqid();
        $relative = ImageProcessor::storeAsWebp($file, 'images/products', $baseName);
 
        // نسخه‌های کوچک‌شده‌ی WebP (کارت‌ها، گالری، زوم و ...). اگه ساخته نشد (مثلاً GD فعال نبود)،
        // مشکلی نیست: سایت خودکار با عکس اصلی ادامه می‌ده و آپلود شکست نمی‌خوره.
        try {
            ImageThumbnail::makeAll($relative);
        } catch (\Throwable $e) {
            report($e);
        }
 
        return $relative;
    }
 
    private function deleteImageFile($image): void
    {
        // نسخه‌ی کوچک‌شده هم همراه عکس اصلی پاک بشه
        ImageThumbnail::delete($image->image_path);
 
        $path = public_path($image->image_path);
        if (file_exists($path)) {
            @unlink($path);
        }
    }
 
    /**
     * ردیف‌های ویژگی که از فرم اومدن رو با ویژگی‌های واقعی محصول هماهنگ می‌کنه.
     * ساده‌ترین روش: همه‌ی ویژگی‌های قبلی رو پاک می‌کنیم و از نو می‌سازیم،
     * و ردیف‌های خالی (بدون اسم یا بدون مقدار) رو نادیده می‌گیریم.
     */
    private function syncAttributes(Request $request, Product $product): void
    {
        $product->attributes()->delete();
 
        $rows = $request->input('attributes', []);
        $order = 0;
 
        foreach ($rows as $row) {
            $label = trim($row['label'] ?? '');
            $value = trim($row['value'] ?? '');
 
            if ($label === '' || $value === '') {
                continue;
            }
 
            $product->attributes()->create([
                'label'      => $label,
                'value'      => $value,
                'sort_order' => $order++,
            ]);
        }
    }
}
