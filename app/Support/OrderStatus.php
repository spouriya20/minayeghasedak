<?php

namespace App\Support;

use App\Models\Order;
use Carbon\CarbonInterface;

/**
 * وضعیت سفارش به زبان فارسی و قابل‌فهم برای مشتری:
 * برچسب کوتاه، رنگ، توضیح کامل «چه اتفاقی برای سفارش افتاده» و مراحل پیشرفت.
 * همه‌ی جاها (پنل مشتری، صفحه‌ی نتیجه، ادمین) باید از همین کلاس استفاده کنند تا متن‌ها یکسان باشد.
 */
class OrderStatus
{
    /** مراحل یک سفارش موفق */
    private const STEPS = ['ثبت سفارش', 'پرداخت', 'آماده‌سازی', 'ارسال', 'تحویل'];

    /** از روی خود سفارش (یک کوئری کوچک برای خواندن دلیل لغو) */
    public static function for(Order $order): array
    {
        $reason = null;

        if ($order->payment_status !== 'paid') {
            $event = $order->events()->where('type', 'released')->latest('id')->first();

            if ($event && preg_match('/\(([a-z_]+)\)\s*$/', (string) $event->message, $m)) {
                $reason = $m[1];
            }
        }

        return self::describe([
            'status'         => (string) $order->status,
            'payment_status' => (string) $order->payment_status,
            'released'       => $order->stock_released_at !== null,
            'expires_at'     => $order->expires_at,
            'reason'         => $reason,
            'tracking_code'  => $order->tracking_code,
            'withdrawal'     => ShopSettings::withdrawalDays(),
            'reservation'    => ShopSettings::reservationMinutes(),
        ]);
    }

    /**
     * تابع خالص (بدون دیتابیس) تا راحت تست شود.
     *
     * @param array{status:string,payment_status:string,released:bool,expires_at:?CarbonInterface,reason:?string,tracking_code:?string,withdrawal:int,reservation:int} $f
     */
    public static function describe(array $f): array
    {
        $tracking = ! empty($f['tracking_code']) ? (string) $f['tracking_code'] : null;

        /* ---------------- پرداخت‌شده ---------------- */
        if ($f['payment_status'] === 'paid') {
            switch ($f['status']) {
                case 'shipped':
                    return self::result('shipped', 'ارسال شده', 'info', 'ri-truck-line',
                        'سفارش شما ارسال شد',
                        'سفارش شما تحویل پست شد و در مسیر رسیدن به شماست.' . ($tracking ? ' با کد رهگیری زیر می‌توانید مرسوله را در سایت پست پیگیری کنید.' : ''),
                        self::steps(['done', 'done', 'done', 'current', 'todo']), $tracking, true);

                case 'delivered':
                    return self::result('delivered', 'تحویل داده شد', 'success', 'ri-checkbox-circle-line',
                        'سفارش شما تحویل داده شد',
                        'سفارش شما تحویل داده شده است. اگر از خرید راضی نیستید، تا ' . $f['withdrawal'] . ' روز پس از تحویل می‌توانید از بخش «درخواست انصراف/مرجوعی» اقدام کنید.',
                        self::steps(['done', 'done', 'done', 'done', 'done']), $tracking, true);

                case 'cancelled':
                    return self::result('cancelled_paid', 'لغو شد (پس از پرداخت)', 'danger', 'ri-close-circle-line',
                        'این سفارش پس از پرداخت لغو شده است',
                        'سفارش شما بعد از پرداخت لغو شد. برای پیگیری بازگشت مبلغ پرداختی با پشتیبانی فروشگاه تماس بگیرید و شماره‌ی سفارش را اعلام کنید.',
                        self::steps(['done', 'done', 'failed', 'todo', 'todo']), $tracking, true);

                default:
                    return self::result('processing', 'پرداخت شد - در حال آماده‌سازی', 'info', 'ri-gift-line',
                        'پرداخت شما تأیید شد و سفارش در حال آماده‌سازی است',
                        'اثر شما در حال آماده‌سازی و بسته‌بندی است. بعد از تحویل به پست، کد رهگیری در همین صفحه نمایش داده می‌شود.',
                        self::steps(['done', 'done', 'current', 'todo', 'todo']), null, true);
            }
        }

        /* ---------------- منتظر پرداخت ---------------- */
        if ($f['payment_status'] === 'pending' && ! $f['released']) {
            $until = $f['expires_at'];

            if ($until && $until->isFuture()) {
                $text = 'سفارش شما ثبت شده و اثر برایتان نگه داشته شده است، اما پرداخت هنوز تأیید نشده. تا ساعت ' . Jalali::time($until)
                    . ' فرصت دارید پرداخت را کامل کنید؛ بعد از آن سفارش خودکار لغو و اثر دوباره برای فروش آزاد می‌شود.';
            } else {
                $text = 'مهلت پرداخت این سفارش رو به پایان است و نتیجه‌ی آن در حال بررسی نهایی است.';
            }

            $text .= ' اگر پرداخت کرده‌اید و مبلغ از حساب شما کسر شده، چند دقیقه صبر کنید؛ نتیجه خودکار بررسی می‌شود و در صورت عدم تأیید، مبلغ طبق قوانین درگاه به حساب شما برمی‌گردد.';

            return self::result('awaiting_payment', 'در انتظار پرداخت', 'warning', 'ri-time-line',
                'پرداخت این سفارش هنوز تأیید نشده است', $text, self::steps(['done', 'current', 'todo', 'todo', 'todo']), null, false);
        }

        /* ---------------- لغو‌شده/ناموفق (پرداخت‌نشده) ---------------- */
        $reasons = [
            'expired' => [
                'لغو شد - مهلت پرداخت تمام شد', 'پرداخت در مهلت مقرر انجام نشد',
                'پرداخت این سفارش تا پایان مهلت ' . $f['reservation'] . ' دقیقه‌ای تأیید نشد، بنابراین سفارش لغو و اثر دوباره برای فروش آزاد شد. پرداختی ثبت نشده است؛ اگر مبلغی از حساب شما کسر شده، طبق قوانین درگاه به حساب شما برمی‌گردد.',
            ],
            'gateway_cancelled' => [
                'لغو شد - پرداخت کامل نشد', 'پرداخت در درگاه کامل نشد',
                'پرداخت در صفحه‌ی درگاه کامل نشد (انصراف دادید یا پرداخت ناموفق بود)، بنابراین سفارش لغو شد. مبلغی بابت این سفارش دریافت نشده است. هر زمان خواستید می‌توانید دوباره سفارش بدهید.',
            ],
            'replaced_by_new_checkout' => [
                'لغو شد - جایگزین سفارش جدید', 'این سفارش با سفارش جدید جایگزین شد',
                'این سفارش پرداخت نشده بود و وقتی سفارش جدیدی ثبت کردید، خودکار لغو شد. مبلغی بابت آن دریافت نشده است.',
            ],
            'verify_failed' => [
                'لغو شد - پرداخت تأیید نشد', 'درگاه پرداخت را تأیید نکرد',
                'درگاه پرداخت این سفارش را تأیید نکرد، بنابراین سفارش لغو شد. اگر مبلغی از حساب شما کسر شده، طبق قوانین درگاه به حساب شما برمی‌گردد.',
            ],
            'gateway_request_failed' => [
                'لغو شد - اتصال به درگاه برقرار نشد', 'اتصال به درگاه پرداخت برقرار نشد',
                'ارتباط با درگاه پرداخت برقرار نشد و سفارش ثبت نهایی نشد. مبلغی از شما کسر نشده است؛ لطفاً دوباره تلاش کنید.',
            ],
        ];

        $reason = isset($f['reason']) && isset($reasons[$f['reason']]) ? $reasons[$f['reason']] : [
            'لغو شد', 'این سفارش لغو شده است',
            'این سفارش ثبت نهایی نشد و لغو شده است. مبلغی بابت آن دریافت نشده است. اگر مبلغی از حساب شما کسر شده، طبق قوانین درگاه برمی‌گردد یا با پشتیبانی تماس بگیرید.',
        ];

        return self::result('cancelled', $reason[0], 'danger', 'ri-close-circle-line', $reason[1], $reason[2],
            self::steps(['done', 'failed', 'todo', 'todo', 'todo']), null, false);
    }

    /**
     * @param string[] $states حالت هر یک از ۵ مرحله: done | current | failed | todo
     */
    private static function steps(array $states): array
    {
        $steps = [];

        foreach (self::STEPS as $i => $label) {
            $steps[] = ['label' => $label, 'state' => $states[$i]];
        }

        return $steps;
    }

    private static function result(string $key, string $label, string $tone, string $icon, string $headline, string $text, array $steps, ?string $tracking, bool $paid): array
    {
        return [
            'key'      => $key,
            'label'    => $label,
            'tone'     => $tone,
            'icon'     => $icon,
            'headline' => $headline,
            'text'     => $text,
            'steps'    => $steps,
            'tracking' => $tracking,
            'paid'     => $paid,
        ];
    }
}
