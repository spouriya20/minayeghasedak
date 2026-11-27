<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Support\ContactContent;
use Illuminate\Http\Request;
 
class ContactPageController extends Controller
{
    public function edit()
    {
        return view('admin.apps.app-ecommerce-settings-contact', [
            'contact' => ContactContent::get(),
        ]);
    }
 
    public function update(Request $request)
    {
        $validated = $request->validate($this->rules(), $this->messages());
 
        // فیلدهای متنی: خالی ذخیره می‌شود تا صفحه به متن پیش‌فرض برگردد
        foreach (ContactContent::TEXT_FIELDS as $field) {
            $key = 'contact_' . $field;
            $this->put($key, trim((string) ($validated[$key] ?? '')));
        }
 
        // روشن/خاموش بودن بخش‌ها (چک‌باکس تیک‌نخورده = خاموش)
        foreach (ContactContent::TOGGLES as $toggle) {
            $this->put('contact_' . $toggle, $request->boolean('contact_' . $toggle) ? '1' : '0');
        }
 
        $this->put('contact_faq', $this->encodeFaq($validated['faq'] ?? []));
 
        return back()->with('success', 'محتوای صفحه‌ی تماس با ما با موفقیت ذخیره شد.');
    }
 
    /* -----------------------------------------------------------------
     |  قوانین اعتبارسنجی
     | -----------------------------------------------------------------
     */
 
    private function rules(): array
    {
        return [
            'contact_meta_description'     => 'nullable|string|max:300',
 
            'contact_hero_eyebrow'         => 'nullable|string|max:80',
            'contact_hero_title'           => 'nullable|string|max:80',
            'contact_hero_title_accent'    => 'nullable|string|max:60',
            'contact_hero_subtitle'        => 'nullable|string|max:200',
 
            'contact_info_title'           => 'nullable|string|max:80',
            'contact_info_text'            => 'nullable|string|max:300',
            'contact_map_label'            => 'nullable|string|max:60',
 
            'contact_form_title'           => 'nullable|string|max:100',
            'contact_form_sub'             => 'nullable|string|max:300',
            'contact_form_submit_text'     => 'nullable|string|max:30',
            'contact_form_success_message' => 'nullable|string|max:200',
 
            'contact_faq_eyebrow'          => 'nullable|string|max:80',
            'contact_faq_title'            => 'nullable|string|max:150',
 
            'faq'                          => 'nullable|array|max:' . ContactContent::MAX_FAQ,
            'faq.*.question'               => 'nullable|string|max:200',
            'faq.*.answer'                 => 'nullable|string|max:1500',
        ];
    }
 
    private function messages(): array
    {
        return [
            'faq.max' => 'حداکثر ' . ContactContent::MAX_FAQ . ' پرسش مجاز است.',
            '*.max'   => 'یکی از متن‌ها از حد مجاز طولانی‌تر است.',
        ];
    }
 
    /* -----------------------------------------------------------------
     |  هلپرها
     | -----------------------------------------------------------------
     */
 
    /**
     * پرسش‌ها را به JSON تبدیل می‌کند؛ ردیفِ بدون پرسش نادیده گرفته می‌شود
     */
    private function encodeFaq(array $rows): string
    {
        $clean = [];
 
        foreach ($rows as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));
 
            if ($question === '') {
                continue;
            }
 
            $clean[] = ['question' => $question, 'answer' => $answer];
        }
 
        $clean = array_slice($clean, 0, ContactContent::MAX_FAQ);
 
        return $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : '';
    }
 
    private function put(string $key, string $value): void
    {
        StoreSetting::updateOrCreate(
            ['key' => $key],
            ['group' => ContactContent::GROUP, 'value' => $value]
        );
    }
}
 