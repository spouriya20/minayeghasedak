<?php

namespace App\Services\Payments;

/**
 * توابع خالص ساخت داده‌ی درخواست برای درگاه‌های اقساطی (بدون شبکه و دیتابیس؛ راحت تست می‌شوند).
 * مبلغ‌های برنامه «تومان» هستند و موقع ارسال به درگاه در ضریب (پیش‌فرض ۱۰ = ریال) ضرب می‌شوند.
 */
class BnplPayload
{
    public static function money(int $toman, int $multiplier = 10): int
    {
        return max(0, $toman) * $multiplier;
    }

    /** 09121234567 → +989121234567 */
    public static function mobile(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (preg_match('/^09[0-9]{9}$/', $digits)) {
            return '+98' . substr($digits, 1);
        }

        return null;
    }

    /**
     * اقلام سبد به شکل مورد انتظار درگاه.
     *
     * @param  array<int, array{id:int|string, name:string, quantity:int, price:int}>  $items  price = قیمت واحد (تومان)
     * @return array<int, array<string, mixed>>
     */
    public static function cartItems(array $items, int $multiplier, int $commissionType, string $category): array
    {
        $result = [];

        foreach ($items as $item) {
            $result[] = [
                'id'             => (string) $item['id'],
                'name'           => mb_substr(trim((string) $item['name']), 0, 120),
                'count'          => (int) $item['quantity'],
                'amount'         => self::money((int) $item['price'], $multiplier),
                'category'       => $category,
                'commissionType' => $commissionType,
            ];
        }

        return $result;
    }

    /**
     * پخش تخفیف روی قیمت واحد اقلام (برای درگاهی که فیلد جدا برای تخفیف ندارد)،
     * به‌طوری که جمع «تعداد × قیمت» دقیقاً برابر (جمع اقلام − تخفیف) شود. ورودی و خروجی: تومان.
     *
     * @param  array<int, array{id:int|string, name:string, quantity:int, price:int}>  $items
     * @return array<int, array{id:int|string, name:string, quantity:int, price:int}>
     */
    public static function spreadDiscount(array $items, int $discountToman): array
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }

        if ($discountToman <= 0 || $subtotal <= 0 || $discountToman > $subtotal) {
            return $items;
        }

        $target = $subtotal - $discountToman;
        $assigned = 0;
        $lastIndex = count($items) - 1;

        foreach ($items as $index => $item) {
            $lineTotal = $item['price'] * $item['quantity'];

            if ($index === $lastIndex) {
                $newLine = $target - $assigned;
            } else {
                $newLine = (int) round($lineTotal * $target / $subtotal);
            }

            // قیمت واحد باید صحیح باشد؛ اگر تقسیم‌پذیر نبود، تعداد را ۱ و کل خط را قیمت واحد می‌کنیم
            if ($item['quantity'] > 1 && $newLine % $item['quantity'] !== 0) {
                $items[$index]['name'] = $item['name'] . ' (×' . $item['quantity'] . ')';
                $items[$index]['price'] = $newLine;
                $items[$index]['quantity'] = 1;
            } else {
                $items[$index]['price'] = intdiv($newLine, max(1, $item['quantity']));
            }

            $assigned += $newLine;
        }

        return $items;
    }
}