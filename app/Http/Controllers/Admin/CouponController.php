<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Support\Digits;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * مدیریت کدهای تخفیف. اعمال کد روی سبد در OrderService انجام می‌شود (همه‌ی شرط‌ها سمت سرور بررسی می‌شوند):
 * فعال بودن، بازه‌ی زمانی، ظرفیت کل، سقف هر مشتری، حداقل مبلغ سفارش و سقف مبلغ تخفیف.
 */
class CouponController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $now = now();

        $query = Coupon::query()
            // تعداد استفاده‌ی «واقعی» (سفارش‌های پرداخت‌شده و لغو‌نشده)؛ used_count رزروهای در انتظار پرداخت را هم می‌شمارد
            ->withCount(['usages as paid_usages_count' => function ($usage) {
                $usage->whereHas('order', fn ($order) => $order->where('payment_status', 'paid')->where('status', '!=', 'cancelled'));
            }])
            ->latest('id');

        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('description', 'like', $like));
        }

        switch ($status) {
            case 'inactive':
                $query->where('is_active', false);
                break;
            case 'scheduled':
                $query->where('is_active', true)->where('starts_at', '>', $now);
                break;
            case 'expired':
                $query->where('is_active', true)->where('expires_at', '<', $now);
                break;
            case 'exhausted':
                $query->where('is_active', true)->whereNotNull('usage_limit')->whereColumn('used_count', '>=', 'usage_limit');
                break;
            case 'active':
                $query->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
                    ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
                break;
        }

        return view('admin.apps.app-ecommerce-coupon-list', [
            'coupons' => $query->paginate(15)->withQueryString(),
            'search'  => $search,
            'status'  => $status,
        ]);
    }

    public function create()
    {
        return view('admin.apps.app-ecommerce-coupon-form', ['coupon' => null, 'recentUsages' => collect()]);
    }

    public function store(Request $request)
    {
        $coupon = Coupon::create($this->validated($request, null));

        return redirect()->route('admin.ecommerce.coupon.edit', $coupon)->with('success', 'کد تخفیف «' . $coupon->code . '» ساخته شد.');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.apps.app-ecommerce-coupon-form', [
            'coupon'       => $coupon,
            'recentUsages' => $coupon->usages()->with(['order', 'customer'])->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return back()->with('success', 'تغییرات کد تخفیف ذخیره شد.');
    }

    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', $coupon->is_active ? 'کد «' . $coupon->code . '» فعال شد.' : 'کد «' . $coupon->code . '» غیرفعال شد.');
    }

    public function destroy(Coupon $coupon)
    {
        // کدی که قبلاً روی سفارشی استفاده شده، برای حفظ سابقه حذف نمی‌شود؛ فقط غیرفعال می‌شود
        if ($coupon->usages()->exists()) {
            $coupon->update(['is_active' => false]);

            return back()->with('success', 'این کد قبلاً استفاده شده و برای حفظ سابقه حذف نمی‌شود؛ غیرفعال شد.');
        }

        $coupon->delete();

        return redirect()->route('admin.ecommerce.coupon.list')->with('success', 'کد تخفیف حذف شد.');
    }

    /* -----------------------------------------------------------------
     |  اعتبارسنجی مشترک ساخت و ویرایش
     | -----------------------------------------------------------------
     */

    private function validated(Request $request, ?Coupon $coupon): array
    {
        $request->merge([
            'code'                     => strtoupper(Digits::toLatin(trim((string) $request->input('code')))),
            'description'              => Digits::text($request->input('description'), 255),
            'value'                    => Digits::onlyDigits($request->input('value')),
            'max_discount_amount'      => Digits::onlyDigits($request->input('max_discount_amount')),
            'min_order_amount'         => Digits::onlyDigits($request->input('min_order_amount')),
            'usage_limit'              => Digits::onlyDigits($request->input('usage_limit')),
            'usage_limit_per_customer' => Digits::onlyDigits($request->input('usage_limit_per_customer')),
        ]);

        $isPercentage = $request->input('type') === 'percentage';

        $data = $request->validate([
            'code'                     => ['required', 'regex:/^[A-Z0-9_\-]{3,30}$/'],
            'description'              => ['nullable', 'string', 'max:255'],
            'type'                     => ['required', 'in:percentage,fixed'],
            'value'                    => ['required', 'integer', 'min:1', $isPercentage ? 'max:100' : 'max:100000000000'],
            'max_discount_amount'      => ['nullable', 'integer', 'min:1', 'max:100000000000'],
            'min_order_amount'         => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'usage_limit'              => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'usage_limit_per_customer' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ], [
            'code.required'  => 'کد تخفیف را وارد کنید.',
            'code.regex'     => 'کد فقط حرف انگلیسی، عدد، خط تیره و زیرخط باشد (۳ تا ۳۰ کاراکتر).',
            'type.required'  => 'نوع تخفیف را انتخاب کنید.',
            'value.required' => 'مقدار تخفیف را وارد کنید.',
            'value.max'      => $isPercentage ? 'درصد تخفیف حداکثر ۱۰۰ است.' : 'مبلغ تخفیف بیش از حد بزرگ است.',
            '*.integer'      => 'این فیلد فقط عدد (بدون حرف و جداکننده) باشد.',
            '*.min'          => 'مقدار واردشده کمتر از حد مجاز است.',
        ]);

        // یکتایی کد (بدون حساسیت به بزرگی و کوچکی حروف)
        $exists = Coupon::whereRaw('lower(code) = ?', [strtolower($data['code'])])
            ->when($coupon, fn ($q) => $q->where('id', '!=', $coupon->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['code' => 'این کد قبلاً ساخته شده است.']);
        }

        // تاریخ‌های شمسی
        $starts = null;
        $expires = null;

        if (filled($request->input('starts_at'))) {
            $starts = Jalali::parse($request->input('starts_at'));
            if (! $starts) {
                throw ValidationException::withMessages(['starts_at' => 'تاریخ شروع معتبر نیست؛ مثل 1405/09/01 یا 1405/09/01 14:30 بنویسید.']);
            }
        }

        if (filled($request->input('expires_at'))) {
            $expires = Jalali::parse($request->input('expires_at'), true);
            if (! $expires) {
                throw ValidationException::withMessages(['expires_at' => 'تاریخ پایان معتبر نیست؛ مثل 1405/09/30 یا 1405/09/30 23:59 بنویسید.']);
            }
        }

        if ($starts && $expires && $expires->lte($starts)) {
            throw ValidationException::withMessages(['expires_at' => 'تاریخ پایان باید بعد از تاریخ شروع باشد.']);
        }

        return [
            'code'                     => $data['code'],
            'description'              => $data['description'] ?? null,
            'type'                     => $data['type'],
            'value'                    => (int) $data['value'],
            // سقف مبلغ تخفیف فقط برای کد درصدی معنی دارد
            'max_discount_amount'      => $isPercentage && filled($data['max_discount_amount'] ?? null) ? (int) $data['max_discount_amount'] : null,
            'min_order_amount'         => filled($data['min_order_amount'] ?? null) ? (int) $data['min_order_amount'] : null,
            'usage_limit'              => filled($data['usage_limit'] ?? null) ? (int) $data['usage_limit'] : null,
            'usage_limit_per_customer' => filled($data['usage_limit_per_customer'] ?? null) ? (int) $data['usage_limit_per_customer'] : null,
            'starts_at'                => $starts,
            'expires_at'               => $expires,
            'is_active'                => $request->boolean('is_active'),
        ];
    }
}