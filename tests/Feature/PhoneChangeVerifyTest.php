<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\OtpCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** مرحله‌ی دوم تغییر شماره‌ی موبایل (صفحه‌ی وارد کردن کد). اجرا: php artisan test --filter=PhoneChangeVerifyTest */
class PhoneChangeVerifyTest extends TestCase
{
    use RefreshDatabase;

    private function login(): Customer
    {
        $customer = Customer::create(['name' => 'علی', 'phone' => '09120000000']);
        $this->actingAs($customer, 'web');

        return $customer;
    }

    private function code(string $phone, string $code = '12345', bool $used = false, ?\DateTimeInterface $expires = null): void
    {
        OtpCode::create(['phone' => $phone, 'code' => $code, 'expires_at' => $expires ?: now()->addMinutes(5), 'is_used' => $used]);
    }

    public function test_verify_page_renders_when_a_new_phone_is_pending(): void
    {
        $this->login();

        $this->withSession(['phone_change_new_phone' => '09351112233'])
            ->get(route('panel-user-info.phone.verify.form'))
            ->assertOk()
            ->assertSee('09351112233')
            ->assertSee('تأیید و تغییر شماره');
    }

    public function test_verify_page_redirects_back_without_pending_phone(): void
    {
        $this->login();

        $this->get(route('panel-user-info.phone.verify.form'))->assertRedirect(route('panel-user-info'));
    }

    public function test_correct_code_changes_the_phone(): void
    {
        $customer = $this->login();
        $this->code('09351112233');

        $this->withSession(['phone_change_new_phone' => '09351112233'])
            ->post(route('panel-user-info.phone.verify'), ['code' => '۱۲۳۴۵'])   // ارقام فارسی هم پذیرفته می‌شود
            ->assertRedirect(route('panel-user-info'))
            ->assertSessionHas('success');

        $this->assertSame('09351112233', $customer->fresh()->phone);
        $this->assertTrue((bool) OtpCode::first()->is_used);
    }

    public function test_wrong_used_or_expired_code_is_rejected(): void
    {
        $customer = $this->login();
        $this->code('09351112233', '11111');
        $this->code('09351112233', '22222', true);
        $this->code('09351112233', '33333', false, now()->subMinute());

        foreach (['99999', '22222', '33333'] as $bad) {
            $this->withSession(['phone_change_new_phone' => '09351112233'])
                ->post(route('panel-user-info.phone.verify'), ['code' => $bad])
                ->assertSessionHasErrors('code');
        }

        $this->assertSame('09120000000', $customer->fresh()->phone);
    }

    public function test_number_taken_by_someone_else_in_between_is_refused(): void
    {
        $customer = $this->login();
        Customer::create(['name' => 'دیگری', 'phone' => '09351112233']);
        $this->code('09351112233');

        $this->withSession(['phone_change_new_phone' => '09351112233'])
            ->post(route('panel-user-info.phone.verify'), ['code' => '12345'])
            ->assertRedirect(route('panel-user-info'));

        $this->assertSame('09120000000', $customer->fresh()->phone);
    }

    public function test_guess_attempts_are_limited(): void
    {
        $customer = $this->login();
        $this->code('09351112233', '12345');

        for ($i = 0; $i < 5; $i++) {
            $this->withSession(['phone_change_new_phone' => '09351112233'])
                ->post(route('panel-user-info.phone.verify'), ['code' => '00000'])
                ->assertSessionHasErrors('code');
        }

        // ششمین تلاش: حتی با کد درست پذیرفته نمی‌شود
        $this->withSession(['phone_change_new_phone' => '09351112233'])
            ->post(route('panel-user-info.phone.verify'), ['code' => '12345'])
            ->assertRedirect(route('panel-user-info'));

        $this->assertSame('09120000000', $customer->fresh()->phone);
    }
}
