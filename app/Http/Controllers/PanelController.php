<?php
 
namespace App\Http\Controllers;
 
use App\Models\ContactMessage;
use App\Models\CustomerProductList;
use App\Models\Product;
use Illuminate\Http\Request;
 
/**
 * صفحه‌های پنل کاربری که با داده‌ی واقعی کار می‌کنند.
 * (پروفایل و آدرس همچنان در PanelProfileController و PanelAddressController‌اند.)
 *
 * همه‌ی مسیرهای این کنترلر در routes/web.php پشت middleware «auth:web» هستند،
 * پس auth('web')->user() همیشه یک مشتری واقعی است.
 */
class PanelController extends Controller
{
    /** دلیل‌های درخواست انصراف/مرجوعی؛ کلید در فرم می‌رود، برچسب در پیام ادمین */
    private const RETURN_REASONS = [
        'withdrawal' => 'انصراف از خرید (ظرف مهلت قانونی)',
        'damaged'    => 'اثر آسیب‌دیده رسیده است',
        'mismatch'   => 'اثر با توضیح صفحه‌اش تفاوت اساسی دارد',
        'other'      => 'سایر',
    ];
 
    private const RETURN_RESOLUTIONS = [
        'refund'   => 'بازگشت وجه',
        'exchange' => 'تعویض اثر',
    ];
 
    public function dashboard()
    {
        $customer = auth('web')->user();
 
        return view('dashboard', [
            'customer'       => $customer,
            'ordersCount'    => $customer->orders()->where('payment_status', 'paid')->count(),
            'favoritesCount' => CustomerProductList::where('type', 'favorite')
                ->where('customer_id', $customer->id)
                ->count(),
            'reviewsCount'   => $customer->reviews()->count(),
            'hasName'        => filled($customer->name),
            'hasAddress'     => filled($customer->address),
        ]);
    }
 
    public function orders()
    {
        $customer = auth('web')->user();

        $orders = $customer->orders()
            ->with('items.product')
            ->latest('id')
            ->get();

        // سفارش‌های «فعال»: پرداخت‌شده یا در انتظار پرداخت. لغوشده/ناموفق جدا و جمع‌شده نمایش داده می‌شوند
        // تا تلاش‌های پرداخت ناموفق، لیست سفارش‌های واقعی را شلوغ نکنند.
        [$active, $closed] = $orders->partition(function ($order) {
            return $order->payment_status === 'paid'
                || ($order->payment_status === 'pending' && $order->stock_released_at === null);
        });

        return view('panel-order', [
            'orders' => $orders,
            'active' => $active->values(),
            'closed' => $closed->values(),
        ]);
    }
 
    public function comments()
    {
        $customer = auth('web')->user();
 
        $reviews = $customer->reviews()->latest()->get();
 
        // محصول هر دیدگاه با یک query برای همه‌ی دیدگاه‌ها (نه یک query برای هر دیدگاه)
        $products = Product::whereIn('id', $reviews->pluck('product_id')->unique())
            ->with(['images' => fn ($query) => $query->orderBy('order')])
            ->get()
            ->keyBy('id');
 
        return view('panel-comment', [
            'reviews'  => $reviews,
            'products' => $products,
        ]);
    }
 
    public function returns()
    {
        return view('panel-return', [
            'reasons'     => self::RETURN_REASONS,
            'resolutions' => self::RETURN_RESOLUTIONS,
        ]);
    }
 
    /**
     * درخواست انصراف/مرجوعی: فعلاً مدل جداگانه‌ای برای آن نداریم؛ درخواست در همان
     * «پیام‌های تماس» پنل ادمین (با موضوع مشخص) می‌نشیند و با نشان عددی منو دیده می‌شود.
     */
    public function storeReturn(Request $request)
    {
        $customer = auth('web')->user();
 
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'reason'       => ['required', 'in:' . implode(',', array_keys(self::RETURN_REASONS))],
            'resolution'   => ['required', 'in:' . implode(',', array_keys(self::RETURN_RESOLUTIONS))],
            'description'  => ['required', 'string', 'min:10', 'max:1500'],
            'accept_rules' => ['accepted'],
        ], [
            'order_number.required' => 'شماره‌ی سفارش را بنویسید.',
            'reason.required'       => 'دلیل درخواست را انتخاب کنید.',
            'reason.in'             => 'دلیل انتخاب‌شده معتبر نیست.',
            'resolution.required'   => 'روش مورد نظرتان را انتخاب کنید.',
            'resolution.in'         => 'روش انتخاب‌شده معتبر نیست.',
            'description.required'  => 'توضیحات را بنویسید.',
            'description.min'       => 'توضیحات باید حداقل ۱۰ کاراکتر باشد.',
            'description.max'       => 'توضیحات نباید بیشتر از ۱۵۰۰ کاراکتر باشد.',
            'accept_rules.accepted' => 'برای ثبت درخواست، تیک مطالعه‌ی قوانین را بزنید.',
            '*.max'                 => 'یکی از فیلدها از حد مجاز طولانی‌تر است.',
        ]);
 
        ContactMessage::create([
            'name'    => $customer->name ?: 'مشتری',
            'phone'   => $customer->phone,
            'email'   => $customer->email,
            'subject' => 'درخواست انصراف/مرجوعی — سفارش ' . trim($data['order_number']),
            'message' => implode("\n", [
                'شماره‌ی سفارش: ' . trim($data['order_number']),
                'دلیل: ' . self::RETURN_REASONS[$data['reason']],
                'روش مورد نظر: ' . self::RETURN_RESOLUTIONS[$data['resolution']],
                '',
                'توضیحات مشتری:',
                trim($data['description']),
            ]),
        ]);
 
        return redirect()->route('panel-return')
            ->with('panel_success', 'درخواست شما ثبت شد. در اولین فرصت با شما تماس می‌گیریم.');
    }
}
