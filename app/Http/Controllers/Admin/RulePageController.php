<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Support\RuleContent;
use Illuminate\Http\Request;
 
class RulePageController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-rule', [
            'rule' => RuleContent::get(),
        ]);
    }
 
    public function update(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());
 
        // فیلدهای متنی: خالی ذخیره می‌شود تا صفحه به متن پیش‌فرض برگردد
        foreach (RuleContent::TEXT_FIELDS as $field) {
            $key = 'rule_' . $field;
            $this->put($key, trim((string) ($validated[$key] ?? '')));
        }
 
        // روشن/خاموش بودن بخش‌ها (چک‌باکس تیک‌نخورده = خاموش)
        foreach (RuleContent::TOGGLES as $toggle) {
            $this->put('rule_' . $toggle, $request->boolean('rule_' . $toggle) ? '1' : '0');
        }
 
        $this->put('rule_sections', $this->encodeSections($validated['sections'] ?? []));
 
        return back()->with('success', 'محتوای صفحه‌ی قوانین خرید با موفقیت ذخیره شد.');
    }
 
    /* -----------------------------------------------------------------
     |  قوانین اعتبارسنجی
     | -----------------------------------------------------------------
     */
 
    private function rules(): array
    {
        return [
            'rule_meta_description'   => 'nullable|string|max:300',
 
            'rule_hero_eyebrow'       => 'nullable|string|max:80',
            'rule_hero_title'         => 'nullable|string|max:80',
            'rule_hero_title_accent'  => 'nullable|string|max:60',
            'rule_hero_subtitle'      => 'nullable|string|max:200',
 
            'rule_updated_at_text'    => 'nullable|string|max:60',
            'rule_intro_text'         => 'nullable|string|max:500',
 
            'rule_toc_title'          => 'nullable|string|max:60',
            'rule_facts_title'        => 'nullable|string|max:80',
            'rule_seller_title'       => 'nullable|string|max:80',
 
            'rule_cta_title'          => 'nullable|string|max:150',
            'rule_cta_text'           => 'nullable|string|max:300',
            'rule_cta_button'         => 'nullable|string|max:40',
 
            'sections'                => 'nullable|array|max:' . RuleContent::MAX_SECTIONS,
            'sections.*.title'        => 'nullable|string|max:120',
            'sections.*.text'         => 'nullable|string|max:4000',
        ];
    }
 
    private function messages(): array
    {
        return [
            'sections.max' => 'حداکثر ' . RuleContent::MAX_SECTIONS . ' بخش مجاز است.',
            '*.max'        => 'یکی از متن‌ها از حد مجاز طولانی‌تر است.',
        ];
    }
 
    /* -----------------------------------------------------------------
     |  هلپرها
     | -----------------------------------------------------------------
     */
 
    /**
     * بخش‌ها را به JSON تبدیل می‌کند؛ بخشِ بدون عنوان نادیده گرفته می‌شود
     */
    private function encodeSections(array $rows): string
    {
        $clean = [];
 
        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
 
            if ($title === '') {
                continue;
            }
 
            $clean[] = ['title' => $title, 'text' => $text];
        }
 
        $clean = array_slice($clean, 0, RuleContent::MAX_SECTIONS);
 
        return $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : '';
    }
 
    private function put(string $key, string $value): void
    {
        StoreSetting::updateOrCreate(
            ['key' => $key],
            ['group' => RuleContent::GROUP, 'value' => $value]
        );
    }
}
 