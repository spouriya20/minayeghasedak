<?php
 
namespace App\Http\Controllers\Admin;
 
use App\Http\Controllers\Controller;
use App\Models\Customer;
 
class CustomerController extends Controller
{
    public function index()
    {
        return view('admin.apps.app-ecommerce-customer-all');
    }
 
    public function data()
    {
        $customers = Customer::withCount(['orders' => function ($query) {
                $query->where('payment_status', 'paid');
            }])
            ->withSum(['orders' => function ($query) {
                $query->where('payment_status', 'paid');
            }], 'total_price')
            ->orderByDesc('created_at')
            ->get();
 
        $data = $customers->map(function ($customer) {
            // مشتری‌ای که با کد پیامکی ثبت‌نام خودکار شده «نام»، «شهر» و «ایمیل» ندارد (null).
            // اینجا همه‌چیز رشته‌ی امن می‌شود تا جدول در مرورگر روی null خطا نگیرد و خالی نماند.
            $name     = trim((string) $customer->name);
            $location = collect([$customer->city, $customer->province])
                ->filter(function ($part) {
                    return filled($part);
                })
                ->implode('، ');
 
            return [
                'id'          => $customer->id,
                'name'        => $name !== '' ? $name : 'بدون نام',
                'initial'     => $name !== '' ? mb_substr($name, 0, 1) : '؟',
                'phone'       => (string) $customer->phone,
                'email'       => (string) $customer->email,
                'location'    => $location !== '' ? $location : '—',
                'orders'      => (int) $customer->orders_count,
                'total_spent' => number_format((int) ($customer->orders_sum_total_price ?? 0)) . ' تومان',
            ];
        });
 
        return response()->json(['data' => $data]);
    }
 
    public function show(Customer $customer)
    {
        $customer->load(['orders' => function ($query) {
            $query->orderByDesc('created_at');
        }]);
 
        $paidOrdersCount = $customer->orders->where('payment_status', 'paid')->count();
        $totalSpent      = $customer->orders->where('payment_status', 'paid')->sum('total_price');
        $reviewsCount    = $customer->reviews()->count();
 
        return view('admin.apps.app-ecommerce-customer-details-overview', [
            'customer'        => $customer,
            'paidOrdersCount' => $paidOrdersCount,
            'totalSpent'      => $totalSpent,
            'reviewsCount'    => $reviewsCount,
        ]);
    }
}
 