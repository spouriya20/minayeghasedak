<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending';

    protected $description = 'سفارش‌های پرداخت‌نشده‌ی منقضی را بررسی می‌کند (پرداخت تأییدشده نهایی، بقیه لغو و موجودی آزاد می‌شود) و سبدهای مهمانِ قدیمی را پاک می‌کند';

    public function handle(OrderService $orders): int
    {
        $count = $orders->reconcileExpired(200);

        // سبد مهمان‌هایی که ۱۴ روز دست نخورده‌اند
        Cart::whereNull('customer_id')->where('updated_at', '<', now()->subDays(14))->delete();

        $this->info("{$count} سفارش منقضی بررسی شد.");

        return self::SUCCESS;
    }
}
