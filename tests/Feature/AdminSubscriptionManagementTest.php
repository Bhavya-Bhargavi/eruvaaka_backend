<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Coupon;
use App\Models\User;
use App\Services\CouponService;
use App\Services\MagazinePlanCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSubscriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_subscription_pricing_and_duration(): void
    {
        config(['services.razorpay.test_mode' => false]);
        $admin = $this->createAdmin();
        $catalog = app(MagazinePlanCatalog::class);
        $plans = [];
        foreach ($catalog->adminPlans() as $plan) {
            $plans[$plan['key']] = [
                'amount' => $plan['amount'],
                'duration_months' => $plan['duration_months'],
            ];
        }
        $plans['emagazine_monthly']['amount'] = '125';
        $plans['emagazine_monthly']['duration_months'] = 2;

        $this->actingAs($admin, 'admin')
            ->put(route('admin.subscriptions.plans.update'), ['plans' => $plans])
            ->assertRedirect(route('admin.subscriptions.index'));

        $updatedPlan = $catalog->get('emagazine_monthly');
        $this->assertSame(12500, $updatedPlan['amount']);
        $this->assertSame(2, $updatedPlan['months']);
        $this->assertSame(125, $catalog->publicPlans()[0]['price']);
        $this->assertSame(2, $catalog->publicPlans()[0]['months']);
    }

    public function test_admin_created_festival_offer_is_available_to_checkout_and_offer_api(): void
    {
        config(['services.razorpay.test_mode' => false]);
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.subscriptions.offers.store'), [
                'code' => 'HARVEST25',
                'offer_title' => 'Harvest Festival',
                'offer_message' => 'A special offer for the harvest season.',
                'discount_type' => 'percentage',
                'discount_value' => 25,
                'starts_at' => now()->toDateString(),
                'expires_at' => now()->addWeek()->toDateString(),
                'eligible_plans' => ['emagazine_monthly'],
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.subscriptions.index'));

        $offer = Coupon::where('code', 'HARVEST25')->firstOrFail();
        $this->assertTrue($offer->is_active);
        $this->assertSame(['emagazine_monthly'], $offer->eligible_plans);
        $this->getJson('/api/offers/active')
            ->assertOk()
            ->assertJsonFragment([
                'coupon_code' => 'HARVEST25',
                'title' => 'Harvest Festival',
                'eligible_plans' => ['emagazine_monthly'],
            ]);

        $amountPaise = app(MagazinePlanCatalog::class)->amountFor(
            app(MagazinePlanCatalog::class)->get('emagazine_monthly')
        );
        $this->assertNotNull($amountPaise);
        $quote = app(CouponService::class)->quote('harvest25', User::factory()->create()->id, (int) $amountPaise, 'emagazine_monthly');
        $this->assertTrue($quote['valid']);
        $this->assertSame((int) round($amountPaise * 0.75), $quote['final_amount']);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('correct horse battery staple'),
            'role' => 'content_manager',
            'is_active' => true,
        ]);
    }
}
