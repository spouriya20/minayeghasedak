<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\GiftBox;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * تست‌های باکس هدیه: قیمت سمت سرور، اعتبار باکس، سقف موجودی، کد تخفیف، سفارش و صفحه‌ها.
 * اجرا: php artisan test --filter=GiftBoxTest
 */
class GiftBoxTest extends TestCase
{
    use RefreshDatabase;

    private Category $sub;

    protected function setUp(): void
    {
        parent::setUp();

        $parent = Category::create(['name' => 'میناکاری', 'slug' => 'enamel']);
        $this->sub = Category::create(['name' => 'بشقاب', 'slug' => 'plate', 'parent_id' => $parent->id]);
    }

    private function product(int $price = 1000000, int $qty = 5, array $extra = []): Product
    {
        static $n = 0;
        $n++;

        return Product::create($extra + [
            'category_id' => $this->sub->id,
            'name'        => 'بشقاب ' . $n,
            'slug'        => 'plate-' . $n,
            'price'       => $price,
            'cost_price'  => 400000,
            'quantity'    => $qty,
            'in_stock'    => $qty > 0,
            'status'      => 'active',
            'sku'         => 'PRD-' . $n,
        ]);
    }

    private function box(Product $product = null, int $price = 250000, array $extra = [], $override = null): GiftBox
    {
        $box = GiftBox::create($extra + ['name' => 'باکس چوبی', 'price' => $price, 'cost_price' => 80000, 'is_active' => true]);

        if ($product) {
            $product->giftBoxes()->attach($box->id, ['price_override' => $override]);
        }

        return $box;
    }

    private function add(Product $p, int $qty = 1, $boxId = null)
    {
        return $this->postJson('/cart/items', array_filter([
            'product_id'  => $p->id,
            'quantity'    => $qty,
            'gift_box_id' => $boxId,
        ]));
    }

    public function test_price_is_product_plus_box_and_computed_on_server(): void
    {
        $p = $this->product(1000000);
        $box = $this->box($p, 250000);

        // مرورگر هر چه «price» بفرستد نادیده گرفته می‌شود
        $this->postJson('/cart/items', ['product_id' => $p->id, 'quantity' => 2, 'gift_box_id' => $box->id, 'price' => 1, 'box_price' => 1])
            ->assertOk()
            ->assertJsonPath('lines.0.price', 1250000)
            ->assertJsonPath('lines.0.box_price', 250000)
            ->assertJsonPath('lines.0.line_total', 2500000)
            ->assertJsonPath('subtotal', 2500000);
    }

    public function test_per_product_override_price_wins(): void
    {
        $p = $this->product(1000000);
        $box = $this->box($p, 250000, [], 400000);

        $this->add($p, 1, $box->id)->assertJsonPath('lines.0.box_price', 400000)->assertJsonPath('subtotal', 1400000);
    }

    public function test_sale_price_plus_box(): void
    {
        $p = $this->product(1000000, 5, ['sale_price' => 800000]);
        $box = $this->box($p, 100000);

        $this->add($p, 1, $box->id)
            ->assertJsonPath('lines.0.price', 900000)
            ->assertJsonPath('lines.0.old_price', 1100000);
    }

    public function test_box_cannot_be_bought_alone_or_for_wrong_product(): void
    {
        $a = $this->product();
        $b = $this->product();
        $boxOfA = $this->box($a);

        // برای محصولی که این باکس به آن وصل نیست
        $this->add($b, 1, $boxOfA->id)->assertStatus(422);
        // شناسه‌ی ناموجود
        $this->add($a, 1, 99999)->assertStatus(422);
        // بدون محصول (فقط باکس): هیچ‌وقت پذیرفته نمی‌شود
        $this->assertGreaterThanOrEqual(300, $this->postJson('/cart/items', ['gift_box_id' => $boxOfA->id])->getStatusCode());

        $this->assertSame(0, CartItem::count());
    }

    public function test_inactive_box_or_disabled_product_switch_rejected(): void
    {
        $p = $this->product();
        $off = $this->box($p, 1000, ['name' => 'خاموش', 'is_active' => false]);
        $this->add($p, 1, $off->id)->assertStatus(422);

        $on = $this->box($p, 1000, ['name' => 'روشن']);
        $p->update(['gift_boxes_enabled' => false]);
        $this->add($p, 1, $on->id)->assertStatus(422);

        $this->assertSame(0, CartItem::count());
    }

    public function test_same_product_with_different_boxes_makes_separate_lines_and_total_stock_is_enforced(): void
    {
        $p = $this->product(1000000, 3);
        $box = $this->box($p);

        $this->add($p, 2)->assertOk();
        $this->add($p, 1, $box->id)->assertOk();
        $this->assertSame(2, CartItem::count());

        // کل موجودی (۳) در دو ردیف مصرف شده؛ ردیف سوم یا افزایش، رد می‌شود
        $this->add($p, 1, $box->id)->assertStatus(422);
        $this->add($p, 1)->assertStatus(422);

        $summary = $this->getJson('/cart/summary')->assertOk()->json();
        $this->assertSame(3, $summary['count']);
        $this->assertCount(2, $summary['lines']);
    }

    public function test_adding_same_variant_twice_merges_into_one_line(): void
    {
        $p = $this->product(1000000, 10);
        $box = $this->box($p);

        $this->add($p, 1, $box->id)->assertOk();
        $this->add($p, 2, $box->id)->assertOk();

        $this->assertSame(1, CartItem::count());
        $this->assertSame(3, (int) CartItem::first()->quantity);
    }

    public function test_line_endpoints_only_touch_own_cart(): void
    {
        $p = $this->product();
        $this->add($p)->assertOk();
        $id = CartItem::first()->id;

        // مشتری دیگر (سشن دیگر) نمی‌تواند ردیف را عوض کند
        $this->flushSession();
        $this->patchJson('/cart/items/' . $id, ['quantity' => 5])->assertStatus(404);
        $this->deleteJson('/cart/items/' . $id)->assertOk();
        $this->assertSame(1, CartItem::count());
    }

    public function test_set_quantity_and_remove_by_line_id(): void
    {
        $p = $this->product(1000000, 4);
        $box = $this->box($p);

        $this->add($p, 1)->assertOk();
        $this->add($p, 1, $box->id)->assertOk();
        $boxed = CartItem::where('gift_box_id', $box->id)->first();

        $this->patchJson('/cart/items/' . $boxed->id, ['quantity' => 3])->assertOk();
        $this->assertSame(3, (int) $boxed->fresh()->quantity);

        // بیشتر از موجودی کل (۴ - ۱ ردیف ساده = ۳) نمی‌شود
        $this->patchJson('/cart/items/' . $boxed->id, ['quantity' => 4])->assertStatus(422);
        $this->assertSame(3, (int) $boxed->fresh()->quantity);

        $this->deleteJson('/cart/items/' . $boxed->id)->assertOk();
        $this->assertSame(1, CartItem::count());
    }

    public function test_box_removed_or_deactivated_repairs_cart_and_merges_with_plain_line(): void
    {
        $p = $this->product(1000000, 10);
        $box = $this->box($p, 250000);

        $this->add($p, 2)->assertOk();
        $this->add($p, 1, $box->id)->assertOk();

        $box->update(['is_active' => false]);

        $s = $this->getJson('/cart/summary')->assertOk()->json();
        $this->assertCount(1, $s['lines']);
        $this->assertSame(3, $s['lines'][0]['qty']);
        $this->assertNull($s['lines'][0]['box_id']);
        $this->assertSame(3000000, $s['subtotal']);
        $this->assertNotEmpty($s['notices']);
        $this->assertSame(1, CartItem::count());
    }

    public function test_box_deleted_without_plain_line_just_drops_the_box(): void
    {
        $p = $this->product(1000000, 10);
        $box = $this->box($p, 250000);
        $this->add($p, 2, $box->id)->assertOk();

        $box->delete();

        $s = $this->getJson('/cart/summary')->assertOk()->json();
        $this->assertCount(1, $s['lines']);
        $this->assertNull($s['lines'][0]['box_id']);
        $this->assertSame(2000000, $s['subtotal']);
    }

    public function test_box_price_change_is_reflected_live(): void
    {
        $p = $this->product(1000000);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $box->update(['price' => 300000]);

        $this->getJson('/cart/summary')->assertJsonPath('subtotal', 1300000);
    }

    public function test_coupon_percentage_applies_to_box_too(): void
    {
        $p = $this->product(1000000);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        Coupon::create(['code' => 'TEN', 'type' => 'percentage', 'value' => 10, 'is_active' => true]);
        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);

        $quote = app(OrderService::class)->quote($customer, 'TEN');

        $this->assertSame(1250000, $quote['subtotal']);
        $this->assertSame(125000, $quote['discount']);   // ۱۰٪ از «محصول + باکس»
    }

    private function placeOrderFor(Customer $customer, int $expectedTotal): Order
    {
        $service = app(OrderService::class);
        $quote = $service->quote($customer, null);

        $ref = new \ReflectionMethod($service, 'createPendingOrder');
        $ref->setAccessible(true);

        $address = [
            'name' => 'علی رضایی', 'province' => 'فارس', 'city' => 'شیراز',
            'address' => 'خیابان نمونه، پلاک ۱', 'postal_code' => '7134567890', 'phone' => '09120000000',
        ];

        return $ref->invoke($service, $customer, $address, null, $quote['method'], 'zarinpal', true, $expectedTotal ?: $quote['total'], '127.0.0.1');
    }

    public function test_order_snapshots_box_and_totals_include_box(): void
    {
        $p = $this->product(1000000, 5);
        $box = $this->box($p, 250000);
        $this->add($p, 2, $box->id)->assertOk();

        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');

        $order = $this->placeOrderFor($customer, 0);

        $item = OrderItem::where('order_id', $order->id)->first();
        $this->assertSame(1000000, (int) $item->price);          // قیمت محصول
        $this->assertSame($box->id, (int) $item->gift_box_id);
        $this->assertSame('باکس چوبی', $item->gift_box_name);
        $this->assertSame(250000, (int) $item->gift_box_price);
        $this->assertSame(80000, (int) $item->gift_box_cost);
        $this->assertSame(1250000, $item->unit_total);
        $this->assertSame(2500000, $item->line_total);

        // موجودی فقط به‌اندازه‌ی محصول کم می‌شود (باکس موجودی ندارد)
        $this->assertSame(3, (int) $p->fresh()->quantity);

        // بعداً با تغییر یا حذف باکس، اسنپ‌شات فاکتور ثابت می‌ماند
        $box->update(['price' => 999, 'name' => 'عوض شد']);
        $box->delete();
        $item = $item->fresh();
        $this->assertSame(250000, (int) $item->gift_box_price);
        $this->assertSame('باکس چوبی', $item->gift_box_name);
    }

    public function test_stale_expected_total_is_rejected_when_box_price_changes(): void
    {
        $p = $this->product(1000000, 5);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');

        $quote = app(OrderService::class)->quote($customer, null);
        $box->update(['price' => 500000]); // بعد از دیدن مبلغ توسط مشتری، قیمت عوض شد

        $this->expectException(\App\Exceptions\CheckoutException::class);
        $this->placeOrderFor($customer, (int) $quote['total']);
    }

    public function test_mark_paid_removes_only_purchased_variant_from_cart(): void
    {
        $p = $this->product(1000000, 10);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');

        $order = $this->placeOrderFor($customer, 0);

        // بعد از ثبت سفارش، همان محصول بدون باکس هم به سبد اضافه می‌شود
        $this->add($p, 2)->assertOk();

        $this->assertTrue(app(OrderService::class)->markPaid($order, ['ref_id' => '1', 'code' => 100, 'card_pan' => '6037']));

        $cart = Cart::where('customer_id', $customer->id)->first();
        $left = $cart->items()->get();
        $this->assertCount(1, $left);
        $this->assertSame(0, (int) $left[0]->box_key);
        $this->assertSame(2, (int) $left[0]->quantity);
    }

    /* ---------------- صفحه‌ی محصول و صفحه‌ی هدیه ---------------- */

    public function test_product_page_shows_picker_only_when_boxes_exist(): void
    {
        $with = $this->product();
        $without = $this->product();
        $this->box($with, 250000);

        $this->get('/product/' . $with->slug)->assertOk()
            ->assertSee('pd-gift', false)->assertSee('باکس چوبی')->assertSee('بدون باکس هدیه');
        $this->get('/product/' . $without->slug)->assertOk()->assertDontSee('id="pd-gift"', false);

        $with->update(['gift_boxes_enabled' => false]);
        $this->get('/product/' . $with->slug)->assertOk()->assertDontSee('id="pd-gift"', false);
    }

    public function test_gift_page_lists_only_gift_products_and_can_be_disabled(): void
    {
        $gift = $this->product(1000000, 5, ['is_gift' => true, 'name' => 'ظرف هدیه']);
        $this->product(1000000, 5, ['name' => 'ظرف معمولی']);

        $this->get('/gift')->assertOk()->assertSee('ظرف هدیه')->assertDontSee('ظرف معمولی')->assertSee('مناسب هدیه');
        $this->get('/shop')->assertOk()->assertSee('ظرف معمولی');

        // نسخه‌ی AJAX اسکرول بی‌نهایت
        $this->getJson('/gift?page=1')->assertOk()->assertJsonStructure(['html', 'hasMore']);

        StoreSetting::create(['key' => 'gift_page_enabled', 'group' => 'gift', 'value' => '0']);
        $this->get('/gift')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee(route('gift'), false);
    }

    public function test_gift_page_texts_come_from_settings_with_safe_fallback(): void
    {
        $this->product(1000000, 5, ['is_gift' => true]);

        $this->get('/gift')->assertOk()->assertSee('هدیه‌های مینای قاصدک');

        StoreSetting::create(['key' => 'gift_title', 'group' => 'gift', 'value' => 'عنوان سفارشی من']);
        StoreSetting::create(['key' => 'gift_subtitle', 'group' => 'gift', 'value' => '']);
        $this->get('/gift')->assertOk()->assertSee('عنوان سفارشی من')->assertSee('بسته‌بندی زیبا');
    }

    public function test_cart_page_and_invoice_render_with_box(): void
    {
        $p = $this->product(1000000, 5);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $this->get('/cart')->assertOk()->assertSee('باکس چوبی');

        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');
        $order = $this->placeOrderFor($customer, 0);
        $order->forceFill(['payment_status' => 'paid', 'status' => 'processing'])->save();

        $this->get($order->publicInvoiceUrl())->assertOk()->assertSee('باکس هدیه: باکس چوبی');
    }

    public function test_checkout_page_shows_box_and_order_result_page_too(): void
    {
        $p = $this->product(1000000, 5);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');

        $this->get('/checkout')->assertOk()->assertSee('باکس هدیه: باکس چوبی');

        $order = $this->placeOrderFor($customer, 0);
        $this->get('/order/' . $order->order_number . '/result')->assertOk()->assertSee('باکس هدیه: باکس چوبی');
    }

    /* ---------------- محصول هدیه = محصول مستقل با باکس همراه ---------------- */

    public function test_gift_product_cannot_take_a_separate_box_even_if_attached(): void
    {
        $gift = $this->product(2000000, 5, ['is_gift' => true, 'name' => 'ست هدیه']);
        $box = $this->box($gift, 250000); // اتصال دستی/قدیمی در دیتابیس

        $this->add($gift, 1, $box->id)->assertStatus(422);
        $this->assertSame(0, CartItem::count());

        // بدون باکس عادی اضافه می‌شود و قیمتش همان قیمت خودش است (باکس داخل قیمت است)
        $this->add($gift, 1)->assertOk()->assertJsonPath('subtotal', 2000000);
    }

    public function test_existing_box_line_of_a_gift_product_is_dropped_from_cart(): void
    {
        $p = $this->product(1000000, 5);
        $box = $this->box($p, 250000);
        $this->add($p, 1, $box->id)->assertOk();

        $p->update(['is_gift' => true]); // مثلاً ادمین نوع را عوض کرده / داده‌ی قدیمی

        $s = $this->getJson('/cart/summary')->assertOk()->json();
        $this->assertNull($s['lines'][0]['box_id']);
        $this->assertSame(1000000, $s['subtotal']);
    }

    public function test_gift_product_page_has_no_picker_but_shows_included_box_note(): void
    {
        $gift = $this->product(2000000, 5, ['is_gift' => true]);
        $this->box($gift, 250000);

        $this->get('/product/' . $gift->slug)->assertOk()
            ->assertDontSee('id="pd-gift"', false)
            ->assertDontSee('بدون باکس هدیه')
            ->assertSee('همراه با باکس هدیه');
    }

    public function test_show_in_shop_controls_gift_product_visibility_in_shop_but_not_in_gift_page(): void
    {
        $hidden = $this->product(1000000, 5, ['is_gift' => true, 'show_in_shop' => false, 'name' => 'فقط هدیه']);
        $both   = $this->product(1000000, 5, ['is_gift' => true, 'show_in_shop' => true, 'name' => 'هدیه و فروشگاه']);
        $plain  = $this->product(1000000, 5, ['name' => 'فقط فروشگاه']);

        // فروشگاه
        $this->get('/shop')->assertOk()->assertDontSee('فقط هدیه')->assertSee('هدیه و فروشگاه')->assertSee('فقط فروشگاه');
        $this->get('/category/' . $this->sub->slug)->assertOk()->assertDontSee('فقط هدیه')->assertSee('فقط فروشگاه');
        $this->getJson('/search/suggest?q=هدیه')->assertOk()->assertDontSee('فقط هدیه');

        // صفحه‌ی هدیه: هر دو محصول هدیه؛ هرگز محصول عادی
        $this->get('/gift')->assertOk()->assertSee('فقط هدیه')->assertSee('هدیه و فروشگاه')->assertDontSee('فقط فروشگاه');

        // صفحه‌ی خود محصول هدیه‌ی پنهان از فروشگاه باز می‌شود (لینک مستقیم از صفحه‌ی هدیه)
        $this->get('/product/' . $hidden->slug)->assertOk();
    }

    public function test_no_new_badge_anywhere_on_cards(): void
    {
        $this->product(1000000, 5, ['is_gift' => true, 'show_in_shop' => true, 'name' => 'تازه هدیه']);
        $this->product(1000000, 5, ['name' => 'تازه فروشگاه']);

        // محصولی که تازه اضافه شده؛ هیچ‌جا نشان «جدید» نمی‌گیرد
        foreach (['/gift', '/shop', '/'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('is-new', false);
        }
    }

    public function test_new_category_with_gift_product_appears_in_gift_sidebar_and_filters(): void
    {
        // ادمین بعداً یک دسته‌ی کاملاً جدید می‌سازد و یک محصول هدیه در آن می‌گذارد
        $newParent = Category::create(['name' => 'سفالینه', 'slug' => 'pottery']);
        $newSub = Category::create(['name' => 'کاسه‌ی سفالی', 'slug' => 'bowl', 'parent_id' => $newParent->id]);
        $this->product(1000000, 5, ['is_gift' => true, 'category_id' => $newSub->id, 'name' => 'کاسه‌ی هدیه']);
        $this->product(1000000, 5, ['is_gift' => true, 'name' => 'بشقاب هدیه']);

        $this->get('/gift')->assertOk()
            ->assertSee('سفالینه')->assertSee('کاسه‌ی سفالی')
            ->assertSee('کاسه‌ی هدیه')->assertSee('بشقاب هدیه');

        // فیلتر با همان دسته فقط محصول همان دسته را نشان می‌دهد
        $this->get('/gift?categories[]=' . $newSub->id)->assertOk()->assertSee('کاسه‌ی هدیه')->assertDontSee('بشقاب هدیه');
        $this->get('/gift?categories[]=' . $newParent->id)->assertOk()->assertSee('کاسه‌ی هدیه')->assertDontSee('بشقاب هدیه');

        // دسته‌ای که هیچ محصول هدیه‌ای ندارد در منوی صفحه‌ی هدیه نمی‌آید
        $empty = Category::create(['name' => 'دسته‌ی خالی', 'slug' => 'empty-parent']);
        Category::create(['name' => 'زیردسته‌ی خالی', 'slug' => 'empty-sub', 'parent_id' => $empty->id]);
        // (منوی اصلی سایت همه‌ی دسته‌ها را دارد؛ فیلتر کناری صفحه‌ی هدیه همان لیستی است که کنترلر می‌فرستد)
        $sidebar = $this->get('/gift')->assertOk()->viewData('categories')->pluck('name')->all();
        $this->assertContains('سفالینه', $sidebar);
        $this->assertContains('میناکاری', $sidebar);
        $this->assertNotContains('دسته‌ی خالی', $sidebar);
    }
}
