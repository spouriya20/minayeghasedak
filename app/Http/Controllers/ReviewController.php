<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Support\Clean;
use App\Support\Digits;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class ReviewController extends Controller
{
    /** هر مشتری در یک ساعت حداکثر ۵ نظر (جلوگیری از اسپم) */
    private const MAX_PER_HOUR = 5;

    public function store(Request $request, Product $product)
    {
        // برای محصول غیرفعال نظر ثبت نمی‌شود (صفحه‌ی آن هم ۴۰۴ است)
        abort_if($product->status !== 'active', 404);

        // تگ HTML و کاراکترهای مخفی از نظر حذف می‌شوند؛ امتیاز فقط رقم لاتین
        $request->merge([
            'comment' => Clean::multiline($request->input('comment'), 2000),
            'rating'  => Digits::onlyDigits($request->input('rating')),
        ]);

        $validated = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:5|max:2000',
        ], [
            'rating.required'  => 'لطفاً امتیاز خود را انتخاب کنید.',
            'comment.required' => 'لطفاً متن نظر خود را بنویسید.',
            'comment.min'      => 'متن نظر خیلی کوتاه است.',
        ]);

        $customerId = auth('web')->id();
        $limiterKey = 'review-store:' . $customerId;

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            return back()->withErrors(['comment' => 'تعداد نظرهای ثبت‌شده در این ساعت زیاد بود. کمی بعد دوباره تلاش کنید.']);
        }

        $alreadyReviewed = Review::where('product_id', $product->id)
            ->where('customer_id', $customerId)
            ->exists();

        if ($alreadyReviewed) {
            return back()->withErrors(['comment' => 'شما قبلاً برای این محصول نظر ثبت کرده‌اید.']);
        }

        try {
            Review::create([
                'product_id'  => $product->id,
                'customer_id' => $customerId,
                'rating'      => $validated['rating'],
                'comment'     => $validated['comment'],
                'status'      => 'pending',
            ]);
        } catch (QueryException $e) {
            // دو درخواست هم‌زمان: ستون‌های product_id و customer_id یکتا هستند و دیگری زودتر ثبت شد
            return back()->withErrors(['comment' => 'شما قبلاً برای این محصول نظر ثبت کرده‌اید.']);
        }

        RateLimiter::hit($limiterKey, 3600);

        return back()->with('success', 'نظر شما با موفقیت ثبت شد و پس از بررسی نمایش داده خواهد شد.');
    }
}