<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\GiftBox;
use App\Models\GiftBoxImage;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** تست‌های پنل ادمین برای باکس هدیه. اجرا: php artisan test --filter=GiftBoxAdminTest */
class GiftBoxAdminTest extends TestCase
{
    use RefreshDatabase;

    private Category $sub;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::create(['name' => 'مدیر', 'email' => 'a@a.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin');

        $parent = Category::create(['name' => 'فیروزه‌کوبی', 'slug' => 'turq']);
        $this->sub = Category::create(['name' => 'گلدان', 'slug' => 'vase', 'parent_id' => $parent->id]);
    }

    private function product(string $slug = 'p1'): Product
    {
        return Product::create([
            'category_id' => $this->sub->id, 'name' => 'محصول ' . $slug, 'slug' => $slug, 'price' => 500000,
            'quantity' => 3, 'in_stock' => true, 'status' => 'active', 'sku' => strtoupper($slug),
        ]);
    }

    private function png(string $name = 'a.png', int $w = 900, int $h = 700): UploadedFile
    {
        return UploadedFile::fake()->image($name, $w, $h);
    }

    protected function tearDown(): void
    {
        // عکس‌های تستی که روی public ذخیره شده‌اند پاک شوند
        foreach (glob(public_path('images/gift-boxes/box-*')) ?: [] as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_pages_render(): void
    {
        $box = GiftBox::create(['name' => 'باکس', 'price' => 1000, 'is_active' => true]);

        $this->get(route('admin.ecommerce.gift-box.list'))->assertOk()->assertSee('باکس');
        $this->get(route('admin.ecommerce.gift-box.create'))->assertOk();
        $this->get(route('admin.ecommerce.gift-box.edit', $box))->assertOk()->assertSee('گلدان')
            ->assertDontSee('قیمت تمام‌شده‌ی باکس');   // فیلد هزینه پنهان است
        $this->get(route('admin.ecommerce.settings.gift'))->assertOk();
        $this->get(route('admin.ecommerce.product.add'))->assertOk()->assertSee('نوع محصول و باکس هدیه')->assertSee('محصول فروشگاه');
        $this->get(route('admin.ecommerce.product.add', ['type' => 'gift']))->assertOk()->assertSee('در فروشگاه هم نمایش داده شود');
    }

    public function test_guests_cannot_reach_admin_pages(): void
    {
        auth('admin')->logout();
        $this->get(route('admin.ecommerce.gift-box.list'))->assertRedirect();
        $this->post(route('admin.ecommerce.gift-box.store'), ['name' => 'x', 'price' => 1])->assertRedirect();
        $this->assertSame(0, GiftBox::count());
    }

    public function test_create_box_with_multiple_images_persian_digits_and_sanitizing(): void
    {
        $this->post(route('admin.ecommerce.gift-box.store'), [
            'name'        => '<script>alert(1)</script>باکس مخمل',
            'description' => 'توضیح <b>کوتاه</b>',
            'price'       => '۲۵۰,۰۰۰',
            'cost_price'  => '۸۰۰۰۰',
            'sort_order'  => '۲',
            'is_active'   => '1',
            'images'      => [$this->png('1.png'), $this->png('2.png', 600, 800)],
        ])->assertRedirect();

        $box = GiftBox::first();
        $this->assertNotNull($box);
        $this->assertStringNotContainsString('<script', $box->name);
        $this->assertStringNotContainsString('<b>', (string) $box->description);
        $this->assertSame(250000, (int) $box->price);
        $this->assertSame(80000, (int) $box->cost_price);
        $this->assertSame(2, (int) $box->sort_order);
        $this->assertTrue($box->is_active);

        $images = $box->images;
        $this->assertCount(2, $images);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        foreach ($images as $image) {
            $this->assertFileExists(public_path($image->path));
            $this->assertFileExists(public_path($image->thumb_path));
            $this->assertStringEndsWith('.webp', $image->path);
        }
    }

    public function test_validation_rejects_bad_input(): void
    {
        $this->post(route('admin.ecommerce.gift-box.store'), ['name' => '', 'price' => ''])->assertSessionHasErrors(['name', 'price']);

        $this->post(route('admin.ecommerce.gift-box.store'), [
            'name' => 'باکس', 'price' => '100',
            'images' => [UploadedFile::fake()->create('evil.php', 10, 'text/x-php')],
        ])->assertSessionHasErrors('images.0');

        $this->assertSame(0, GiftBox::count());
    }

    public function test_max_images_limit_and_main_image_and_delete(): void
    {
        $this->post(route('admin.ecommerce.gift-box.store'), [
            'name' => 'باکس', 'price' => '100', 'is_active' => '1',
            'images' => [$this->png('1.png'), $this->png('2.png'), $this->png('3.png')],
        ])->assertRedirect();

        $box = GiftBox::first();
        [$i1, $i2, $i3] = $box->images->all();

        // عکس سوم اصلی شود و عکس دوم حذف
        $this->put(route('admin.ecommerce.gift-box.update', $box), [
            'name' => 'باکس', 'price' => '100', 'is_active' => '1',
            'main_image' => $i3->id, 'delete_images' => [$i2->id],
        ])->assertRedirect();

        $box->refresh();
        $this->assertCount(2, $box->images);
        $this->assertSame($i3->id, $box->images->first()->id);
        $this->assertSame([1, 2], $box->images->pluck('sort_order')->all());
        $this->assertFileDoesNotExist(public_path($i2->path));
        $this->assertFileDoesNotExist(public_path($i2->thumb_path));

        // سقف ۸ عکس
        $many = [];
        for ($n = 0; $n < 8; $n++) {
            $many[] = $this->png("m{$n}.png", 300, 300);
        }
        // ۲ عکس هست و ۸ تای دیگر فرستاده شد: فقط ۶ تا جا دارد؛ بقیه با هشدار ذخیره نمی‌شوند
        $this->put(route('admin.ecommerce.gift-box.update', $box), ['name' => 'باکس', 'price' => '100', 'is_active' => '1', 'images' => $many])
            ->assertSessionHas('warning');
        $this->assertCount(8, $box->fresh()->images);

        // بیش از ۸ فایل در یک درخواست: خطای اعتبارسنجی
        $this->put(route('admin.ecommerce.gift-box.update', $box), ['name' => 'باکس', 'price' => '100', 'is_active' => '1', 'images' => array_merge($many, [$this->png('x.png', 300, 300)])])
            ->assertSessionHasErrors('images');
    }

    public function test_delete_box_removes_files_and_pivot(): void
    {
        $p = $this->product();
        $this->post(route('admin.ecommerce.gift-box.store'), ['name' => 'باکس', 'price' => '100', 'is_active' => '1', 'images' => [$this->png()]]);
        $box = GiftBox::first();
        $p->giftBoxes()->attach($box->id);
        $path = public_path($box->images->first()->path);

        $this->delete(route('admin.ecommerce.gift-box.destroy', $box))->assertRedirect();

        $this->assertSame(0, GiftBox::count());
        $this->assertSame(0, GiftBoxImage::count());
        $this->assertSame(0, $p->giftBoxes()->count());
        $this->assertFileDoesNotExist($path);
    }

    public function test_toggle_and_bulk_attach_by_category(): void
    {
        $a = $this->product('pa');
        $b = $this->product('pb');
        $box = GiftBox::create(['name' => 'باکس', 'price' => 1000, 'is_active' => true]);
        $a->giftBoxes()->attach($box->id, ['price_override' => 777]);

        $this->patch(route('admin.ecommerce.gift-box.toggle', $box))->assertRedirect();
        $this->assertFalse($box->fresh()->is_active);

        $this->post(route('admin.ecommerce.gift-box.attach', $box), ['categories' => [$this->sub->id]])->assertRedirect();

        $this->assertSame(2, $box->products()->count());
        // قیمت اختصاصی قبلی دست‌نخورده می‌ماند
        $this->assertSame(777, (int) $box->products()->where('products.id', $a->id)->first()->pivot->price_override);

        // دسته‌ی اصلی (بدون والد) پذیرفته نمی‌شود
        $this->post(route('admin.ecommerce.gift-box.attach', $box), ['categories' => [$this->sub->parent_id]])->assertSessionHasErrors('categories.0');

        $this->delete(route('admin.ecommerce.gift-box.detach-all', $box))->assertRedirect();
        $this->assertSame(0, $box->products()->count());
    }

    public function test_shop_product_form_syncs_boxes_and_cannot_become_gift(): void
    {
        $p = $this->product();
        $b1 = GiftBox::create(['name' => 'یک', 'price' => 1000, 'is_active' => true]);
        $b2 = GiftBox::create(['name' => 'دو', 'price' => 2000, 'is_active' => true]);

        $payload = fn (array $extra) => $extra + [
            'name' => 'محصول p1', 'price' => 500000, 'quantity' => 3, 'category_id' => $this->sub->id, 'status' => 'active',
        ];

        $this->put(route('admin.ecommerce.product.update', $p), $payload([
            'gift_form' => 1, 'gift_boxes_enabled' => 1,
            'product_type' => 'gift',          // تلاش برای تبدیل محصول فروشگاه به هدیه: نادیده گرفته می‌شود
            'show_in_shop' => 0,
            'gift_boxes' => [
                $b1->id => ['enabled' => 1, 'price' => '۱,۵۰۰'],
                $b2->id => ['price' => '999'],           // تیک نخورده: وصل نمی‌شود
                99999   => ['enabled' => 1],             // شناسه‌ی جعلی: نادیده گرفته می‌شود
            ],
        ]))->assertRedirect();

        $p->refresh();
        $this->assertFalse($p->is_gift);
        $this->assertTrue($p->show_in_shop);
        $this->assertTrue($p->gift_boxes_enabled);
        $this->assertSame([$b1->id], $p->giftBoxes()->pluck('gift_boxes.id')->all());
        $this->assertSame(1500, (int) $p->giftBoxes()->first()->pivot->price_override);

        // فرمی که بخش هدیه را نفرستاده، هیچ‌چیز را پاک نمی‌کند
        $this->put(route('admin.ecommerce.product.update', $p), $payload([]))->assertRedirect();
        $this->assertSame(1, $p->giftBoxes()->count());

        // خاموش‌کردن باکس‌ها
        $this->put(route('admin.ecommerce.product.update', $p), $payload(['gift_form' => 1]))->assertRedirect();
        $p->refresh();
        $this->assertFalse($p->gift_boxes_enabled);
        $this->assertSame(0, $p->giftBoxes()->count());
    }

    public function test_gift_product_is_created_as_its_own_product_without_boxes(): void
    {
        $box = GiftBox::create(['name' => 'باکس', 'price' => 1000, 'is_active' => true]);

        $this->post(route('admin.ecommerce.product.store'), [
            'name' => 'ست هدیه ویژه', 'price' => 3000000, 'quantity' => 4, 'category_id' => $this->sub->id, 'status' => 'active',
            'product_type' => 'gift', 'gift_form' => 1, 'show_in_shop' => 0,
            'gift_boxes' => [$box->id => ['enabled' => 1]], // حتی اگر فرستاده شود، برای محصول هدیه ذخیره نمی‌شود
            'primary_image' => $this->png('p.png'),
        ])->assertRedirect();

        $p = Product::where('name', 'ست هدیه ویژه')->first();
        $this->assertNotNull($p);
        $this->assertTrue($p->is_gift);
        $this->assertFalse($p->show_in_shop);
        $this->assertFalse($p->gift_boxes_enabled);
        $this->assertSame(0, $p->giftBoxes()->count());

        // ویرایش: نوع عوض نمی‌شود و نمایش در فروشگاه قابل تغییر است
        $this->put(route('admin.ecommerce.product.update', $p), [
            'name' => 'ست هدیه ویژه', 'price' => 3000000, 'quantity' => 4, 'category_id' => $this->sub->id, 'status' => 'active',
            'gift_form' => 1, 'product_type' => 'shop', 'show_in_shop' => 1,
            'gift_boxes' => [$box->id => ['enabled' => 1]],
        ])->assertRedirect();

        $p->refresh();
        $this->assertTrue($p->is_gift);
        $this->assertTrue($p->show_in_shop);
        $this->assertSame(0, $p->giftBoxes()->count());
    }

    public function test_bulk_attach_skips_gift_products(): void
    {
        $shop = $this->product('ps');
        $gift = $this->product('pg');
        $gift->update(['is_gift' => true]);
        $box = GiftBox::create(['name' => 'باکس', 'price' => 1000, 'is_active' => true]);

        $this->post(route('admin.ecommerce.gift-box.attach', $box), ['categories' => [$this->sub->id]])->assertRedirect();

        $this->assertSame([$shop->id], $box->products()->pluck('products.id')->all());
    }

    public function test_gift_settings_save_sanitize_and_apply(): void
    {
        $this->post(route('admin.ecommerce.settings.gift.update'), [
            'page_enabled' => '1',
            'title'        => '<b>هدیه‌های ویژه</b>',
            'nav_label'    => 'کادو',
            'picker_title' => '',
        ])->assertRedirect();

        $this->assertSame('هدیه‌های ویژه', StoreSetting::where('key', 'gift_title')->value('value'));

        $this->get('/gift')->assertOk()->assertSee('هدیه‌های ویژه')->assertSee('کادو');

        // خاموش‌کردن صفحه
        $this->post(route('admin.ecommerce.settings.gift.update'), ['title' => 'x'])->assertRedirect();
        $this->get('/gift')->assertNotFound();
    }

    public function test_hidden_cost_price_is_preserved_when_editing_a_box(): void
    {
        $box = GiftBox::create(['name' => 'باکس', 'price' => 1000, 'cost_price' => 55000, 'is_active' => true]);

        $this->get(route('admin.ecommerce.gift-box.edit', $box))->assertOk()
            ->assertSee('name="cost_price" value="55000"', false);

        // ذخیره‌ی فرم (که همان مقدار پنهان را می‌فرستد) هزینه را صفر نمی‌کند
        $this->put(route('admin.ecommerce.gift-box.update', $box), ['name' => 'باکس', 'price' => '2000', 'cost_price' => '55000', 'is_active' => '1'])->assertRedirect();
        $this->assertSame(55000, (int) $box->fresh()->cost_price);
    }
}
