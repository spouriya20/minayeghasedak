<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\StoreSetting;
use App\Support\AboutContent;
use Illuminate\Http\Request;
 
class AboutPageController extends Controller
{
    public function edit()
    {
        // دسته‌ی فعلیِ لینک هر هنر (انتخاب ادمین، یا دسته‌ی پیش‌فرض) برای انتخاب‌شده بودن در لیست کشویی
        $craftCategoryIds = [];
        foreach (AboutContent::CRAFT_FAMILIES as $family) {
            $category = AboutContent::craftCategory($family);
            $craftCategoryIds[$family] = $category ? $category->id : null;
        }
 
        return view('admin.apps.app-ecommerce-settings-about', [
            'stored'           => AboutContent::storedValues(),
            'about'            => AboutContent::get(),
            'defaults'         => AboutContent::defaults(),
            // فرض: دسته‌ی اصلی (سطح ۱) یعنی parent_id خالی
            'categories'       => Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name']),
            'craftCategoryIds' => $craftCategoryIds,
        ]);
    }
 
    public function update(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());
 
        // فیلدهای متنی: خالی ذخیره می‌شود تا صفحه به متن پیش‌فرض برگردد
        foreach (AboutContent::TEXT_FIELDS as $field) {
            $key = 'about_' . $field;
            $this->put($key, trim((string) ($validated[$key] ?? '')));
        }
 
        // دسته‌ی لینک هر هنر
        foreach (AboutContent::CRAFT_FAMILIES as $family) {
            $key = 'about_craft_' . $family . '_category_id';
            $id = $validated[$key] ?? null;
            $this->put($key, $id ? (string) $id : '');
        }
 
        // روشن/خاموش بودن بخش‌ها (چک‌باکس تیک‌نخورده = خاموش)
        foreach (AboutContent::TOGGLES as $toggle) {
            $this->put('about_' . $toggle, $request->boolean('about_' . $toggle) ? '1' : '0');
        }
 
        $this->put('about_values', $this->encodeValues($validated['values'] ?? []));
 
        $this->handleIntroImage($request);
 
        return back()->with('success', 'محتوای صفحه‌ی درباره ما با موفقیت ذخیره شد.');
    }
 
    /* -----------------------------------------------------------------
     |  قوانین اعتبارسنجی
     | -----------------------------------------------------------------
     */
 
    private function rules(): array
    {
        $rules = [
            'about_meta_description'    => 'nullable|string|max:300',
            'about_hero_eyebrow'        => 'nullable|string|max:80',
            'about_hero_title'          => 'nullable|string|max:80',
            'about_hero_title_accent'   => 'nullable|string|max:60',
            'about_hero_subtitle'       => 'nullable|string|max:200',
 
            'about_intro_title'         => 'nullable|string|max:150',
            'about_intro_text'          => 'nullable|string|max:3000',
            'about_art_seal'            => 'nullable|string|max:3',
            'about_art_caption'         => 'nullable|string|max:60',
            'about_intro_image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_intro_image'        => 'nullable|boolean',
 
            'about_crafts_eyebrow'      => 'nullable|string|max:80',
            'about_crafts_title'        => 'nullable|string|max:150',
 
            'about_story_eyebrow'       => 'nullable|string|max:80',
            'about_story_title'         => 'nullable|string|max:150',
 
            'about_cta_title'           => 'nullable|string|max:150',
            'about_cta_text'            => 'nullable|string|max:300',
            'about_cta_primary_text'    => 'nullable|string|max:40',
            'about_cta_secondary_text'  => 'nullable|string|max:40',
 
            'values'                    => 'nullable|array|max:' . AboutContent::MAX_VALUES,
            'values.*.title'            => 'nullable|string|max:80',
            'values.*.text'             => 'nullable|string|max:300',
        ];
 
        foreach (AboutContent::CRAFT_FAMILIES as $family) {
            $rules['about_craft_' . $family . '_title']       = 'nullable|string|max:60';
            $rules['about_craft_' . $family . '_text']        = 'nullable|string|max:600';
            $rules['about_craft_' . $family . '_category_id'] = 'nullable|integer|exists:categories,id';
        }
 
        return $rules;
    }
 
    private function messages(): array
    {
        return [
            'about_intro_image.image' => 'فایل انتخاب‌شده تصویر نیست.',
            'about_intro_image.mimes' => 'عکس باید با فرمت jpg، png یا webp باشد.',
            'about_intro_image.max'   => 'حجم عکس نباید بیشتر از ۲ مگابایت باشد.',
            'values.max'              => 'حداکثر ' . AboutContent::MAX_VALUES . ' ردیف برای ویژگی‌ها مجاز است.',
            '*.max'                   => 'یکی از متن‌ها از حد مجاز طولانی‌تر است.',
        ];
    }
 
    /* -----------------------------------------------------------------
     |  هلپرها
     | -----------------------------------------------------------------
     */
 
    /**
     * ردیف‌های «ویژگی‌ها» را به JSON تبدیل می‌کند؛ ردیف کاملاً خالی نادیده گرفته می‌شود
     */
    private function encodeValues(array $rows): string
    {
        $clean = [];
 
        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
 
            if ($title === '' && $text === '') {
                continue;
            }
 
            $clean[] = ['title' => $title, 'text' => $text];
        }
 
        $clean = array_slice($clean, 0, AboutContent::MAX_VALUES);
 
        return $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : '';
    }
 
    private function handleIntroImage(Request $request): void
    {
        $key = 'about_intro_image';
        $current = (string) StoreSetting::where('key', $key)->value('value');
 
        if ($request->hasFile($key)) {
            $file = $request->file($key);
            // پسوند از روی محتوای واقعی فایل می‌آید (نه از اسمی که کاربر فرستاده)
            $filename = 'about-intro-' . time() . '.' . $file->extension();
            $file->move(public_path('images/about'), $filename);
 
            $this->deleteImageFile($current);
            $this->put($key, 'images/about/' . $filename);
        } elseif ($request->boolean('remove_intro_image')) {
            $this->deleteImageFile($current);
            $this->put($key, '');
        }
    }
 
    private function deleteImageFile(string $path): void
    {
        // فقط فایل‌های همین پوشه پاک می‌شوند، تا یک مقدار دستکاری‌شده نتواند فایل دیگری را حذف کند
        if ($path !== ''
            && strpos($path, 'images/about/') === 0
            && strpos($path, '..') === false
            && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }
 
    private function put(string $key, string $value): void
    {
        StoreSetting::updateOrCreate(
            ['key' => $key],
            ['group' => AboutContent::GROUP, 'value' => $value]
        );
    }
}
 